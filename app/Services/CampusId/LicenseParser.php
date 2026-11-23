<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/CampusId/LicenseParser.php
| Class    : App\Services\CampusId\LicenseParser
| Other files that mention this class (2 of 2):
|   app/Services/CampusId/LicenseOcrService.php
|   tests/Unit/LicenseParserTest.php
| Public methods on this class: parse
|
|
| How to follow this file
| Class: App\Services\CampusId\LicenseParser.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services\CampusId;

/**
 * Parse Philippine Driver's License OCR text into registration fields.
 */
class LicenseParser
{
    /** @var list<string> */
    private const SKIP_LINE_PATTERNS = [
        '/republic\s*of\s*the\s*philippines/i',
        '/department\s*of\s*transportation/i',
        '/land\s*transportation/i',
        '/\blto\b/i',
        '/driver\'?s?\s*license/i',
        '/\bnon[- ]professional\b/i',
        '/\bprofessional\b/i',
        '/\bnationality\b/i',
        '/\bsex\b/i',
        '/\bweight\b/i',
        '/\bheight\b/i',
        '/\beyes\b/i',
        '/\bblood\b/i',
        '/date of birth/i',
        '/\bexpiration\b/i',
        '/\bagency\s*code\b/i',
        '/\brestriction\b/i',
        '/\bconditions?\b/i',
        '/\bsignature\b/i',
        '/\bdl codes?\b/i',
        '/\blicense no\b/i',
        '/\blicenseno\b/i',
        '/\blicense\s*number\b/i',
        '/\blic\.?\s*no\b/i',
        '/\bdl\s*no\b/i',
        '/last name,\s*first name/i',
        '/organ donation/i',
        '/in case of emergency/i',
        '/i will not donate/i',
        '/same as above/i',
        '/serial number/i',
        '/^\s*phl\s*$/i',
        '/^\s*back\s*$/i',
        '/lto\s*[•·]\s*driver/i',
    ];

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * parse — Reads the this.
     *
     */
    public function parse(array $lines): array
    {
        $normalized = $this->collapseOcrVariants($lines);

        $rawText = implode("\n", $normalized);

        $licenseNumber = $this->extractLicenseNumber($rawText);
        $phoneNumber = $this->extractPhoneNumber($rawText);
        $fullName = $this->extractFullName($normalized);
        $address = $this->extractAddress($normalized, $fullName);
        $plateNumber = $this->extractPlateNumber($rawText, $licenseNumber);

        $warnings = [];
        if ($fullName === null) {
            $warnings[] = 'Could not read the full name. Please enter it manually.';
        }
        if ($address === null) {
            $warnings[] = 'Could not read the address. Please enter it manually.';
        }
        if ($licenseNumber === null) {
            $warnings[] = 'Could not read the driver\'s license number. Please enter it manually.';
        }

        return [
            'full_name' => $fullName,
            'address' => $address,
            'phone_number' => $phoneNumber,
            'driver_license_number' => $licenseNumber,
            'plate_number' => $plateNumber,
            'warnings' => $warnings,
        ];
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * collapseOcrVariants — Collapse Ocr Variants.
     * variants.
     */
    private function collapseOcrVariants(array $lines): array
    {
        $kept = [];

        foreach ($lines as $line) {
            $text = trim(preg_replace('/\s+/u', ' ', (string) ($line['text'] ?? '')) ?? '');
            if ($text === '') {
                continue;
            }

            $row = [
                'text' => $text,
                'key' => strtr(strtoupper(preg_replace('/[^A-Za-z0-9]/u', '', $text) ?? ''), ['0' => 'O']),
                'y' => isset($line['center_y']) && is_numeric($line['center_y']) ? (float) $line['center_y'] : null,
            ];

            $match = null;
            foreach ($kept as $index => $existing) {
                if ($this->isSameOcrLine($row, $existing)) {
                    $match = $index;
                    break;
                }
            }

            if ($match === null) {
                $kept[] = $row;
            } elseif ($this->isBetterOcrVariant($row, $kept[$match])) {
                $kept[$match] = $row;
            }
        }

        return array_map(fn (array $row) => $row['text'], $kept);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * isSameOcrLine — Answers whether this is a same
     * ocr line.
     *
     */
    private function isSameOcrLine(array $a, array $b): bool
    {
        if ($a['key'] === '' || $b['key'] === '') {
            return false;
        }

        if ($a['key'] === $b['key']) {
            return true;
        }

        if ($a['y'] === null || $b['y'] === null || abs($a['y'] - $b['y']) > 0.012) {
            return false;
        }

        $short = strlen($a['key']) <= strlen($b['key']) ? $a['key'] : $b['key'];
        $long = $short === $a['key'] ? $b['key'] : $a['key'];
        if (strlen($short) >= 3 && str_contains($long, $short)) {
            return true;
        }

        similar_text($a['key'], $b['key'], $percent);

        return $percent >= 60;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * isBetterOcrVariant — Answers whether this is a better ocr variant.
     * better ocr variant.
     *
     */
    private function isBetterOcrVariant(array $candidate, array $current): bool
    {
        $candidateLength = strlen($candidate['key']);
        $currentLength = strlen($current['key']);

        if ($candidateLength > $currentLength * 1.15) {
            return true;
        }
        if ($currentLength > $candidateLength * 1.15) {
            return false;
        }

        return substr_count($candidate['text'], ' ') > substr_count($current['text'], ' ');
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * extractLicenseNumber — Extract License Number.
     * number.
     */
    private function extractLicenseNumber(string $rawText): ?string
    {
        $text = $this->normalizeLicenseOcrText($rawText);

        $fromLabel = $this->extractLabeledLicenseNumber($text);
        if ($fromLabel !== null) {
            return $fromLabel;
        }

        return $this->findLicenseNumberInText($text);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * normalizeLicenseOcrText — Cleans the license
     * ocr text.
     *
     */
    private function normalizeLicenseOcrText(string $rawText): string
    {
        $text = str_replace(["\u{2013}", "\u{2014}", "\u{2212}", '_'], '-', $rawText);
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;

        return trim($text);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * extractLabeledLicenseNumber — Extract Labeled License Number.
     * labeled license number.
     */
    private function extractLabeledLicenseNumber(string $text): ?string
    {
        $label = '(?:license\s*no\.?|licenseno|lic\.?\s*no\.?|license\s*number|dl\s*no\.?)';
        $lines = preg_split('/\R/u', $text) ?: [];

        foreach ($lines as $index => $line) {
            if (! preg_match('/'.$label.'/i', $line)) {
                continue;
            }

            $rest = trim((string) preg_replace('/^.*?(?:'.$label.')\s*[:#.\-]*/i', '', $line));
            $candidate = $this->findLicenseNumberInText($rest);
            if ($candidate !== null) {
                return $candidate;
            }

            for ($j = $index + 1; $j < count($lines) && $j <= $index + 2; $j++) {
                $next = trim($lines[$j]);
                if ($next === '' || preg_match('/'.$label.'/i', $next)) {
                    continue;
                }

                $candidate = $this->findLicenseNumberInText($next);
                if ($candidate !== null) {
                    return $candidate;
                }
            }
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * findLicenseNumberInText — Finds the license number in text.
     * number in text.
     *
     */
    private function findLicenseNumberInText(string $text): ?string
    {
        if ($text === '') {
            return null;
        }

        if (preg_match_all('/(?<![A-Z0-9])([A-Z][\dOI]{2}[\s.\-]*[\dOI]{2}[\s.\-]*[\dOI]{5,8})(?![\dOI])/i', $text, $matches)) {
            foreach ($matches[1] as $candidate) {
                $normalized = $this->normalizeLicenseNumber((string) $candidate);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        if (preg_match_all('/(?<![A-Z0-9])([A-Z][\dOI]{9,12})(?![\dOI])/i', $text, $matches)) {
            foreach ($matches[1] as $candidate) {
                $normalized = $this->normalizeLicenseNumber((string) $candidate);
                if ($normalized !== null) {
                    return $normalized;
                }
            }
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * normalizeLicenseNumber — Cleans the license
     * number.
     *
     */
    private function normalizeLicenseNumber(string $raw): ?string
    {
        $value = strtoupper(trim($raw));
        if ($value === '' || ! preg_match('/^[A-Z]/', $value)) {
            return null;
        }

        $letter = $value[0];
        $rest = substr($value, 1);
        $rest = strtr($rest, ['O' => '0', 'I' => '1', 'L' => '1']);
        $digits = preg_replace('/\D+/', '', $rest) ?? '';

        if (strlen($digits) < 9 || strlen($digits) > 12) {
            return null;
        }

        return $letter.substr($digits, 0, 2).'-'.substr($digits, 2, 2).'-'.substr($digits, 4);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * extractPlateNumber — Extract Plate Number.
     * number.
     */
    private function extractPlateNumber(string $rawText, ?string $licenseNumber): ?string
    {
        if (preg_match('/(?:plate|plate\s*no\.?)\s*[:#]?\s*([A-Z]{1,3}[-\s]?\d{3,4}[A-Z]?)/i', $rawText, $match)) {
            $candidate = strtoupper(trim($match[1]));
            if ($this->isLicenseNumberLookalike($candidate, $licenseNumber)) {
                return null;
            }

            return $candidate;
        }

        if (preg_match('/\b([A-Z]{3}[-\s]\d{3,4})\b/', $rawText, $match)) {
            $candidate = strtoupper(trim($match[1]));
            if ($this->isLicenseNumberLookalike($candidate, $licenseNumber)) {
                return null;
            }

            return $candidate;
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * isLicenseNumberLookalike — Answers whether this is a license number lookalike.
     * is a license number lookalike.
     *
     */
    private function isLicenseNumberLookalike(string $candidate, ?string $licenseNumber): bool
    {
        $compact = strtoupper(preg_replace('/[\s\-]/', '', $candidate) ?? '');
        $licenseCompact = strtoupper(preg_replace('/[\s\-]/', '', (string) $licenseNumber) ?? '');

        if ($licenseCompact !== '' && $compact === $licenseCompact) {
            return true;
        }

        return (bool) preg_match('/^[A-Z]\d{2}\d{2}\d{5,8}$/', $compact);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * extractPhoneNumber — Extract Phone Number.
     * number.
     */
    private function extractPhoneNumber(string $rawText): ?string
    {
        if (preg_match('/\b(09\d{9})\b/', $rawText, $match)) {
            return $match[1];
        }

        if (preg_match('/\b(?:\+?63)9(\d{9})\b/', $rawText, $match)) {
            return '09'.$match[1];
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * extractFullName — Extract Full Name.
     */
    private function extractFullName(array $lines): ?string
    {
        foreach ($lines as $line) {
            $commaName = $this->parseCommaPersonalName($line);
            if ($commaName !== null) {
                return $commaName;
            }
        }

        foreach ($lines as $line) {
            if (! $this->looksLikeNameLine($line)) {
                continue;
            }

            $words = preg_split('/\s+/u', $line) ?: [];
            if (count($words) < 2) {
                continue;
            }

            $name = OcrSpacing::humanizeName($line);

            return $name !== '' ? $name : null;
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * extractAddress — Extract Address.
     */
    private function extractAddress(array $lines, ?string $fullName): ?string
    {
        $parts = $this->collectLabeledAddressParts($lines);

        if (! $this->addressPartsAreUseful($parts)) {
            $parts = $this->collectStrongAddressLines($lines);
        }

        if (! $this->addressPartsAreUseful($parts)) {
            $parts = $this->collectAddressAfterName($lines, $fullName);
        }

        if (! $this->addressPartsAreUseful($parts)) {
            $parts = $this->collectStrongAddressLines($lines);
        }

        return $this->composeAddress($parts);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * collectLabeledAddressParts — Collect Labeled Address Parts.
     * labeled address parts.
     */
    private function collectLabeledAddressParts(array $lines): array
    {
        $parts = [];

        foreach ($lines as $index => $line) {
            if (! preg_match('/^add?r+e+s+s?\s*[:.\-]?\s*(.*)$/i', $line, $match)) {
                continue;
            }

            $rest = trim((string) ($match[1] ?? ''));
            if ($rest !== '' && ! $this->isAddressStopLine($rest) && ! $this->isLastFirstNameLine($rest)) {
                $parts[] = $rest;
            }

            for ($j = $index + 1; $j < count($lines) && $j <= $index + 4; $j++) {
                $next = $this->stripAddressLabel($lines[$j]);
                if ($next === '' || $this->isAddressStopLine($next) || $this->isLastFirstNameLine($next)) {
                    break;
                }
                if ($this->looksLikeAddressLine($next) || $this->looksLikePlaceLine($next)) {
                    $parts[] = $next;
                }
            }

            if ($parts !== []) {
                return $parts;
            }
        }

        return $parts;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * collectAddressAfterName — Collect Address After Name.
     * address after name.
     */
    private function collectAddressAfterName(array $lines, ?string $fullName): array
    {
        $nameIndex = $this->findNameLineIndex($lines, $fullName);
        if ($nameIndex < 0) {
            return [];
        }

        $parts = [];
        $started = false;

        for ($i = $nameIndex + 1; $i < count($lines); $i++) {
            $line = $this->stripAddressLabel($lines[$i]);
            if ($line === '' || $this->isLastFirstNameLine($line)) {
                continue;
            }
            if ($this->isAddressStopLine($line)) {
                if ($started) {
                    break;
                }
                continue;
            }
            if ($this->looksLikeAddressLine($line) || ($started && $this->looksLikePlaceLine($line))) {
                $parts[] = $line;
                $started = true;
                continue;
            }
            if ($started) {
                break;
            }
        }

        return $parts;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * composeAddress — Compose Address.
     */
    private function composeAddress(array $parts): ?string
    {
        $parts = $this->dedupeRawAddressLines($parts);
        $fragments = [];

        foreach ($parts as $part) {
            foreach ($this->splitAddressFragments($part) as $fragment) {
                $fragments[] = $fragment;
            }
        }

        $fragments = $this->dedupeAddressFragments($fragments);
        if ($fragments === []) {
            return null;
        }

        return mb_strtoupper(implode(', ', $fragments), 'UTF-8');
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * dedupeRawAddressLines — Dedupe Raw Address Lines.
     * address lines.
     */
    private function dedupeRawAddressLines(array $lines): array
    {
        $kept = [];

        foreach ($lines as $line) {
            $compact = $this->compactAddressToken($this->normalizeOcrAddressFragment($line));
            if (strlen($compact) < 4) {
                $kept[] = $line;
                continue;
            }

            $replaced = false;
            foreach ($kept as $index => $existing) {
                $existingCompact = $this->compactAddressToken($this->normalizeOcrAddressFragment($existing));
                if ($this->isOverlappingAddressToken($compact, $existingCompact)) {
                    if (strlen($compact) > strlen($existingCompact)) {
                        $kept[$index] = $line;
                    }
                    $replaced = true;
                    break;
                }
            }

            if (! $replaced) {
                $kept[] = $line;
            }
        }

        return $kept;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * splitAddressFragments — Split Address Fragments.
     * fragments.
     */
    private function splitAddressFragments(string $line): array
    {
        $normalized = $this->normalizeOcrAddressFragment($line);
        $chunks = preg_split('/\s*,\s*/u', $normalized) ?: [];
        $fragments = [];

        foreach ($chunks as $chunk) {
            $chunk = trim($chunk, " \t-");
            if ($chunk === '') {
                continue;
            }
            foreach ($this->splitTrailingPlace($chunk) as $piece) {
                $fragments[] = $piece;
            }
        }

        return $fragments;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * splitTrailingPlace — Split Trailing Place.
     * place.
     */
    private function splitTrailingPlace(string $chunk): array
    {
        if (preg_match('/^(.*?)[\s,]+(\d{4})$/u', $chunk, $zipMatch)) {
            $head = trim((string) $zipMatch[1]);
            $zip = (string) $zipMatch[2];
            $split = $head !== '' ? $this->splitTrailingPlace($head) : [];
            $split[] = $zip;

            return $split;
        }

        $places = [
            'CAMARINES SUR', 'CAMARINES NORTE', 'CATANDUANES', 'MASBATE', 'SORSOGON', 'ALBAY',
            'NAGA CITY', 'LOURDES YOUNG', 'NABUA', 'IRIGA', 'PILI', 'BATO', 'BUHI', 'BAAO', 'BULA', 'NAGA',
        ];

        $upper = mb_strtoupper($chunk, 'UTF-8');
        foreach ($places as $place) {
            if ($upper === $place) {
                return [$place];
            }
            $suffix = ' '.$place;
            if (str_ends_with($upper, $suffix) && strlen($upper) > strlen($suffix)) {
                $head = trim(substr($chunk, 0, strlen($chunk) - strlen($suffix)));
                if ($head === '') {
                    return [$place];
                }

                return array_merge($this->splitTrailingPlace($head), [$place]);
            }
        }

        return [$chunk];
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * dedupeAddressFragments — Dedupe Address Fragments.
     * fragments.
     */
    private function dedupeAddressFragments(array $fragments): array
    {
        $kept = [];

        foreach ($fragments as $fragment) {
            $fragment = trim($fragment, " \t,.");
            if ($fragment === '') {
                continue;
            }

            $compact = $this->compactAddressToken($fragment);
            if ($compact === '') {
                continue;
            }

            $replaced = false;
            foreach ($kept as $index => $existing) {
                $existingCompact = $this->compactAddressToken($existing);
                if ($this->isOverlappingAddressToken($compact, $existingCompact)) {
                    if (strlen($compact) > strlen($existingCompact)) {
                        $kept[$index] = $fragment;
                    }
                    $replaced = true;
                    break;
                }
            }

            if (! $replaced) {
                $kept[] = $fragment;
            }
        }

        return $kept;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * isOverlappingAddressToken — Answers whether this is a overlapping address token.
     * this is a overlapping address token.
     *
     */
    private function isOverlappingAddressToken(string $a, string $b): bool
    {
        if ($a === $b) {
            return true;
        }

        $short = strlen($a) <= strlen($b) ? $a : $b;
        $long = $short === $a ? $b : $a;
        if (strlen($short) >= 8 && (str_starts_with($long, $short) || str_ends_with($long, $short))) {
            $ratio = strlen($short) / max(strlen($long), 1);

            return $ratio >= 0.72;
        }

        similar_text($a, $b, $percent);

        return $percent >= 86 && (min(strlen($a), strlen($b)) / max(strlen($a), strlen($b), 1)) >= 0.72;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * normalizeOcrAddressFragment — Cleans the ocr address fragment.
     * address fragment.
     *
     */
    private function normalizeOcrAddressFragment(string $line): string
    {
        return OcrSpacing::humanizeAddress($line);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * compactAddressToken — Compact Address Token.
     * token.
     */
    private function compactAddressToken(string $value): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/u', '', $value) ?? '');
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * findNameLineIndex — Finds the name line index.
     *
     */
    private function findNameLineIndex(array $lines, ?string $fullName): int
    {
        foreach ($lines as $index => $line) {
            if ($this->isLastFirstNameLine($line)) {
                return $index;
            }
        }

        if ($fullName === null) {
            return -1;
        }

        $compact = mb_strtolower($this->compactName($fullName), 'UTF-8');
        foreach ($lines as $index => $line) {
            if (mb_strtolower($this->compactName($line), 'UTF-8') === $compact) {
                return $index;
            }
        }

        return -1;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * stripAddressLabel — Strip Address Label.
     * label.
     */
    private function stripAddressLabel(string $line): string
    {
        $stripped = preg_replace('/^add?r+e+s+s?\s*[:.\-]?\s*/i', '', $line) ?? $line;

        return trim($stripped);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * parseCommaPersonalName — Philippine licenses print "Last, First Middle" or "Last,.
     * print "Last, First Middle" or "Last,.
     *
     * First, Middle".
     */
    private function parseCommaPersonalName(string $line): ?string
    {
        if (! $this->isLastFirstNameLine($line)) {
            return null;
        }

        $parts = preg_split('/\s*,\s*/u', trim($line)) ?: [];
        $parts = array_values(array_filter(array_map('trim', $parts), fn (string $part): bool => $part !== ''));
        if (count($parts) < 2) {
            return null;
        }

        $last = OcrSpacing::humanizeName((string) array_shift($parts));
        $rest = OcrSpacing::humanizeName(implode(' ', $parts));
        $name = trim($rest.' '.$last);

        return $name !== '' ? $name : null;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * isLastFirstNameLine — Answers whether this is a last first name line.
     * last first name line.
     *
     */
    private function isLastFirstNameLine(string $line): bool
    {
        if (! preg_match('/^[A-Za-z][A-Za-z\'.\- ]*(,\s*[A-Za-z][A-Za-z\'.\- ]*)+$/u', $line)) {
            return false;
        }

        if (preg_match('/\b(last|first|middle)\s+name\b/i', $line)) {
            return false;
        }

        return ! preg_match('/\b(brgy|barangay|zone|city|province|street|purok|sitio|camarines|albay|sorsogon|nabua|naga|iriga|pili|bato|buhi|baao|bula)\b/i', $line);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * looksLikeAddressLine — Looks Like Address Line.
     * address line.
     */
    private function looksLikeAddressLine(string $line): bool
    {
        if ($this->isAddressStopLine($line) || $this->isFieldLabelFragment($line)) {
            return false;
        }

        if (preg_match('/\b(brgy|barangay|bgy|street|st\.|ave|avenue|road|rd\.|city|province|zone|purok|sitio|blk|block|lot|subd|subdivision|village|poblacion|municipal)\b/i', $line)) {
            return true;
        }

        if (preg_match('/\b(camarines|albay|sorsogon|catanduanes|masbate|nabua|naga|iriga|pili|bato|buhi|baao|bula)\b/i', $line)) {
            return true;
        }

        if (preg_match('/\d/', $line) && preg_match('/[A-Za-z]{3,}/', $line)) {
            return true;
        }

        return substr_count($line, ',') >= 2 && str_word_count($line) >= 3;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * looksLikePlaceLine — Looks Like Place Line.
     * line.
     */
    private function looksLikePlaceLine(string $line): bool
    {
        if ($this->isAddressStopLine($line) || $this->isFieldLabelFragment($line) || preg_match('/\d{2}[\/\-]\d{2}/', $line)) {
            return false;
        }

        $words = str_word_count($line);

        return $words >= 1 && $words <= 8 && (bool) preg_match('/^[A-Za-z][A-Za-z\s.,\'-]{2,}$/u', $line);
    }

    /**
     * Field captions on a Philippine license ("Last Name", "Nationality", "License")
     * are not an address, even when OCR keeps only part of the word.
     */
    private function isFieldLabelFragment(string $line): bool
    {
        $compact = strtoupper(preg_replace('/[^A-Za-z]/u', '', $line) ?? '');
        if ($compact === '') {
            return false;
        }

        $labels = [
            'LASTNAME', 'FIRSTNAME', 'MIDDLENAME', 'NATIONALITY', 'NATION', 'LICENSE',
            'LICENSENO', 'LICENSEE', 'ADDRESS', 'SEX', 'EYECOLOR', 'EYESCOLOR',
            'BLOODTYPE', 'CONDITIONS', 'CONDITION', 'AGENCYCODE', 'WEIGHT', 'HEIGHT',
            'EXPIRATION', 'SIGNATURE', 'ASSISTANT', 'SECRETARY', 'NONE', 'BLACK',
            'DATEOFBIRTH',
        ];
        if (in_array($compact, $labels, true)) {
            return true;
        }

        foreach (['LASTNAME', 'FIRSTNAME', 'MIDDLENAME', 'NATIONALITY', 'LICENSENO', 'LICENSE', 'EXPIRATION', 'SIGNATURE', 'AGENCYCODE', 'DATEOFBIRTH'] as $label) {
            if (strlen($compact) >= 4 && strlen($compact) < strlen($label) && str_starts_with($label, $compact)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $parts
     */
    private function addressPartsAreUseful(array $parts): bool
    {
        if ($parts === []) {
            return false;
        }

        $joined = strtoupper(implode(' ', $parts));

        return (bool) preg_match('/\d|NABUA|CAMARINES|NAGA|IRIGA|PILI|STREET|PUROK|BARANGAY|MAGNOLIA|LOURDES|VILLAGE|ZONE/i', $joined);
    }

    /**
     * @param  list<string>  $lines
     * @return list<string>
     */
    private function collectStrongAddressLines(array $lines): array
    {
        $picked = [];

        foreach ($lines as $line) {
            $stripped = $this->stripAddressLabel($line);
            if ($stripped === '' || $this->isLastFirstNameLine($stripped) || $this->isAddressStopLine($stripped) || $this->isFieldLabelFragment($stripped)) {
                continue;
            }

            $human = $this->normalizeOcrAddressFragment($stripped);
            if ($human === '' || $this->isFieldLabelFragment($human)) {
                continue;
            }

            if (! $this->looksLikeAddressLine($stripped) && ! $this->looksLikeAddressLine($human)) {
                continue;
            }

            $picked[] = [
                'text' => $human,
                'number' => $this->leadingHouseNumber($human),
                'score' => $this->addressClarity($human),
            ];
        }

        $kept = [];
        foreach ($picked as $index => $row) {
            $worseDuplicate = false;
            foreach ($picked as $otherIndex => $other) {
                if ($index === $otherIndex || $row['number'] === null || $row['number'] !== $other['number']) {
                    continue;
                }
                if ($other['score'] > $row['score']) {
                    $worseDuplicate = true;
                    break;
                }
            }
            if (! $worseDuplicate) {
                $kept[] = $row;
            }
        }

        $texts = array_map(fn (array $row) => $row['text'], $kept);
        $blob = strtoupper(implode(' ', $texts));
        $salvaged = [];
        foreach ($picked as $row) {
            if (in_array($row['text'], $texts, true)) {
                continue;
            }
            foreach (preg_split('/[^A-Za-z0-9]+/u', strtoupper($row['text'])) ?: [] as $word) {
                if ($word === '' || ! in_array($word, ['YOUNG', 'NABUA', 'LOURDES', 'MAGNOLIA'], true)) {
                    continue;
                }
                if (! str_contains($blob, $word)) {
                    $salvaged[] = $word;
                    $blob .= ' '.$word;
                }
            }
        }

        if ($salvaged !== []) {
            $insertAt = count($texts);
            foreach ($texts as $index => $text) {
                if (preg_match('/CAMARINES|\b\d{4}\b/i', $text)) {
                    $insertAt = $index;
                    break;
                }
            }
            array_splice($texts, $insertAt, 0, $salvaged);
        }

        return $texts;
    }

    private function leadingHouseNumber(string $line): ?string
    {
        if (preg_match('/\b(\d{1,5})\b/u', $line, $match) && ! preg_match('/^\d{4}$/', $match[1])) {
            return $match[1];
        }

        return null;
    }

    private function addressClarity(string $line): int
    {
        $score = 0;
        $upper = strtoupper($line);
        foreach (['MAGNOLIA', 'LOURDES', 'YOUNG', 'NABUA', 'CAMARINES', 'NAGA', 'IRIGA', 'PILI', 'STREET', 'PUROK', 'BARANGAY', 'VILLAGE'] as $token) {
            if (str_contains($upper, $token)) {
                $score += 3;
            }
        }
        if (preg_match('/\b\d{4}\b/', $line)) {
            $score += 2;
        }

        foreach (preg_split('/[^A-Za-z]+/u', $upper) ?: [] as $word) {
            if (strlen($word) < 4) {
                continue;
            }
            $known = ['MAGNOLIA', 'LOURDES', 'YOUNG', 'NABUA', 'CAMARINES', 'NAGA', 'IRIGA', 'PILI', 'STREET', 'PUROK', 'BARANGAY', 'VILLAGE', 'SUR', 'CITY', 'ZONE'];
            if (! in_array($word, $known, true)) {
                $score -= 4;
            }
        }

        return $score;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * isAddressStopLine — Answers whether this is a address stop line.
     * address stop line.
     *
     */
    private function isAddressStopLine(string $line): bool
    {
        if ($this->extractLicenseNumber($line) !== null) {
            return true;
        }

        if ($this->extractPhoneNumber($line) !== null && ! preg_match('/[A-Za-z]{4,}/', $line)) {
            return true;
        }

        if (preg_match('/\b\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4}\b/', $line)) {
            return true;
        }

        if (preg_match('/\b\d{4}\/\d{2}\/\d{2}\b/', $line)) {
            return true;
        }

        foreach (self::SKIP_LINE_PATTERNS as $pattern) {
            if (preg_match($pattern, $line)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * compactName — Compact Name.
     */
    private function compactName(string $value): string
    {
        return preg_replace('/[\s,]+/u', ' ', trim($value)) ?? trim($value);
    }

    /**
     * Class: App\Services\CampusId\LicenseParser.
     *
     * looksLikeNameLine — Looks Like Name Line.
     * line.
     */
    private function looksLikeNameLine(string $text): bool
    {
        if (! preg_match('/^[A-Za-z][A-Za-z\s\'.-]+$/u', $text)) {
            return false;
        }

        foreach (self::SKIP_LINE_PATTERNS as $pattern) {
            if (preg_match($pattern, $text)) {
                return false;
            }
        }

        if (preg_match('/\d/', $text)) {
            return false;
        }

        return str_word_count($text) >= 2;
    }

}
