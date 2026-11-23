<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/CampusId/OrCrDocumentParser.php
| Class    : App\Services\CampusId\OrCrDocumentParser
| Other files that mention this class (2 of 2):
|   app/Services/CampusId/OrCrOcrService.php
|   tests/Unit/OrCrDocumentParserTest.php
| Public methods on this class: parse, extractOwnerName, extractPlateNumber
|
|
| How to follow this file
| Class: App\Services\CampusId\OrCrDocumentParser.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services\CampusId;

/**
 * assistive — results are warnings for the applicant to review, not hard failures.
 *
 * Keyword sanity checks for LTO Official Receipt (OR) and Certificate of Registration (CR).
 * OCR is.
 */
class OrCrDocumentParser
{
    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * parse — Reads the this.
     *
     */
    public function parse(array $lines, string $kind, ?string $expectedPlate = null): array
    {
        $normalized = [];
        foreach ($lines as $line) {
            $text = is_array($line) ? (string) ($line['text'] ?? '') : (string) $line;
            $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
            if ($text !== '') {
                $normalized[] = $text;
            }
        }

        $raw = implode("\n", $normalized);
        $kind = strtolower(trim($kind)) === 'cr' ? 'cr' : 'or';

        // OCR often drops spaces between words ("LANDTRANSPORTATION OFFICE", "OFFICIALRECEIPT").
        $hasLto = (bool) preg_match('/\blto\b/i', $raw)
            || (bool) preg_match('/land\s*transportation/i', $raw);

        $hasDocumentKeyword = $kind === 'or'
            ? ((bool) preg_match('/official\s*receipt/i', $raw) || (bool) preg_match('/\bO\.?\s*R\.?\b/', $raw))
            : ((bool) preg_match('/certificate\s*of\s*registration/i', $raw)
                || (bool) preg_match('/\bC\.?\s*R\.?\b/', $raw)
                || (bool) preg_match('/cert(?:ificate)?\s*of\s*reg/i', $raw));

        $ownerName = $this->extractOwnerName($raw);
        $cr = $kind === 'cr' ? $this->extractCrVehicle($normalized) : [];
        $plate = $cr['plate'] ?? $this->extractPlateFromLines($normalized);
        $make = $cr['make'] ?? null;
        $series = $cr['series'] ?? null;
        $body = $cr['body'] ?? null;
        $model = $this->composeVehicleModel($make, $series, $body);
        $color = $cr['color'] ?? $this->extractDocumentColor($normalized);
        $warnings = [];

        if (! $hasLto) {
            $warnings[] = 'Could not confirm “LTO” on this file. Please review before submitting.';
        }

        if (! $hasDocumentKeyword) {
            $warnings[] = $kind === 'or'
                ? 'Could not find “OFFICIAL RECEIPT” on this file. Confirm it is the LTO OR.'
                : 'Could not find “CERTIFICATE OF REGISTRATION” on this file. Confirm it is the LTO CR.';
        }

        $expected = $this->normalizePlate((string) $expectedPlate);
        $found = $this->normalizePlate((string) $plate);
        if ($expected !== '' && $found !== '' && $expected !== $found) {
            $warnings[] = 'Plate on this document ('.$plate.') does not match the form ('.$expectedPlate.'). Please review.';
        }

        return [
            'plate_number' => $plate,
            'owner_name' => $ownerName,
            'vehicle_model' => $model,
            'vehicle_color' => $color,
            'has_lto' => $hasLto,
            'has_document_keyword' => $hasDocumentKeyword,
            'warnings' => $warnings,
        ];
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * extractOwnerName — Extract Owner Name.
     * name.
     */
    public function extractOwnerName(string $rawText): ?string
    {
        if (preg_match('/owner\'?s?\s*name\s*[:.\-]?\s*([A-Za-z][A-Za-z\s,.\']{4,80})/i', $rawText, $match)) {
            $name = $this->cleanOwnerName($match[1]);
            if ($name !== null) {
                return $name;
            }
        }

        if (preg_match('/\b([A-Z]{2,}(?:\s+[A-Z]{2,}){0,2}),\s*([A-Z][A-Z\s.]{3,60})/', $rawText, $match)) {
            $name = $this->cleanOwnerName($match[1].', '.$match[2]);
            if ($name !== null) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * cleanOwnerName — Clean Owner Name.
     */
    private function cleanOwnerName(string $raw): ?string
    {
        $name = trim((string) preg_replace('/\s+/u', ' ', $raw));
        $name = trim($name, " :.-");
        $name = preg_replace('/\b(address|plate|engine|chassis|file|make|series)\b.*$/i', '', $name) ?? $name;
        $name = trim($name, " :,-");
        if (strlen($name) < 5 || ! preg_match('/[A-Za-z]{2,}/', $name)) {
            return null;
        }

        if (preg_match('/\b(city|metro|manila|address|street|st\.?|barangay|quezon|camarines|village|west)\b/i', $name)) {
            return null;
        }

        return $name;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * extractCrVehicle — Extract Cr Vehicle.
     * vehicle.
     */
    private function extractCrVehicle(array $lines): array
    {
        $norm = [];
        foreach ($lines as $line) {
            $text = $this->normalizeCrLine($line);
            if ($text !== '') {
                $norm[] = $text;
            }
        }

        $fields = ['plate' => null, 'make' => null, 'series' => null, 'body' => null, 'color' => null];

        foreach ($norm as $index => $line) {
            foreach ($this->crLabeledValues($line) as $key => $value) {
                if ($fields[$key] === null && $value !== null) {
                    $fields[$key] = $value;
                }
            }

            $label = $this->crLabelKey($line);
            if ($label === null || $fields[$label] !== null) {
                continue;
            }

            for ($j = $index + 1; $j < count($norm) && $j <= $index + 6; $j++) {
                $next = $norm[$j];
                if ($this->crLabelKey($next) !== null || $this->isCrNoiseToken($next)) {
                    continue;
                }
                $value = $this->cleanCrField($label, $next);
                if ($value !== null) {
                    $fields[$label] = $value;
                    break;
                }
            }
        }

        // Values often appear in a block after all labels. Classify orphans.
        foreach ($norm as $line) {
            if ($fields['plate'] === null) {
                $fields['plate'] = $this->plateFromText($line);
            }
            if ($fields['body'] === null) {
                $fields['body'] = $this->cleanBodyType($line);
            }
            if ($fields['color'] === null) {
                $fields['color'] = $this->cleanColor($line);
            }
            if ($fields['make'] === null) {
                $fields['make'] = $this->cleanMake($line);
            }
            if ($fields['series'] === null) {
                $fields['series'] = $this->cleanSeries($line);
            }
        }

        return $fields;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * composeVehicleModel — Compose Vehicle Model.
     * vehicle model.
     */
    private function composeVehicleModel(?string $make, ?string $series, ?string $body): ?string
    {
        $parts = [];
        if ($make !== null && $make !== '') {
            $parts[] = $make;
        }
        if ($series !== null && $series !== '') {
            $parts[] = $series;
        }
        if ($body !== null && $body !== '') {
            $alreadyPresent = false;
            foreach ($parts as $part) {
                if (preg_match('/\b'.preg_quote($body, '/').'\b/u', $part) === 1) {
                    $alreadyPresent = true;
                    break;
                }
            }
            if (! $alreadyPresent) {
                $parts[] = $body;
            }
        }

        if ($parts === []) {
            return null;
        }

        return implode(' ', $parts);
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * normalizeCrLine — Cleans the cr line.
     *
     */
    private function normalizeCrLine(string $line): string
    {
        $text = strtr($line, ['：' => ':', '․' => '.', '–' => '-', '—' => '-']);
        $text = strtoupper(trim((string) preg_replace('/\s+/u', ' ', $text)));
        $text = preg_replace('/\bPLATE\s*NO\b/u', 'PLATE NO', $text) ?? $text;
        $text = preg_replace('/\bBODY\s*[IY]*TYPE\b/u', 'BODY TYPE', $text) ?? $text;
        $text = preg_replace('/\bFUEL\s*TYP[EI]?\b/u', 'FUEL TYPE', $text) ?? $text;
        $text = preg_replace('/\bYEAR\s*MOD(?:EL)?\b/u', 'YEAR MODEL', $text) ?? $text;
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));

        return trim($text, " :.-#");
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * crLabeledValues — Cr Labeled Values.
     * values.
     */
    private function crLabeledValues(string $line): array
    {
        $out = [];
        if (preg_match('/\bPLATE\s*NO\.?\s*[:#.\-]*\s*(.+)$/u', $line, $match)) {
            $out['plate'] = $this->plateFromText($match[1]);
        }
        if (preg_match('/\bMAKE\s*[:#.\-]*\s*(.+)$/u', $line, $match)) {
            $out['make'] = $this->cleanMake($match[1]);
        }
        if (preg_match('/\bSERIES\s*[:#.\-]*\s*(.+)$/u', $line, $match)) {
            $out['series'] = $this->cleanSeries($match[1]);
        }
        if (preg_match('/\bBODY\s*TYPE\s*[:#.\-]*\s*(.+)$/u', $line, $match)) {
            $out['body'] = $this->cleanBodyType($match[1]);
        }
        if (preg_match('/\bCOLOU?R\s*[:#.\-]*\s*(.+)$/u', $line, $match)) {
            $out['color'] = $this->cleanColor($match[1]);
        }

        return $out;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * crLabelKey — Cr Label Key.
     */
    private function crLabelKey(string $line): ?string
    {
        $compact = preg_replace('/[^A-Z]/u', '', $line) ?? '';
        $map = [
            'PLATENO' => 'plate',
            'MAKE' => 'make',
            'SERIES' => 'series',
            'BODYTYPE' => 'body',
            'TYPEOFBODY' => 'body',
            'COLOR' => 'color',
            'COLOUR' => 'color',
        ];

        return $map[$compact] ?? null;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * isCrNoiseToken — Answers whether this is a cr noise token.
     * cr noise token.
     *
     */
    private function isCrNoiseToken(string $line): bool
    {
        $compact = preg_replace('/[^A-Z0-9]/u', '', $line) ?? '';
        if ($compact === '') {
            return true;
        }

        $noise = [
            'FUELTYPE', 'FUELTYPI', 'YEARMODEL', 'YEARMOD', 'MAKE', 'ENGINE', 'ENGINENO',
            'CHASSIS', 'CHASSISNO', 'FILENO', 'MVFILENO', 'OWNER', 'OWNERSNAME', 'OWNERSADDRESS',
            'CLASSIFICATION', 'TYPEDFICATION', 'TYPEOFVEHICLE', 'TYPEOF', 'VALIDUNTIL',
            'DATEOFREGISTRATION', 'REGISTRATION', 'GASOLINE', 'DIESEL', 'ELECTRIC', 'PRIVATE',
            'PUBLIC', 'AUTOMOBILES', 'AUTOMOBI', 'LTO', 'CERTIFICATEOFREGISTRATION',
            'PLATENO', 'PLATE', 'SERIES', 'COLOR', 'COLOUR', 'BODYTYPE', 'BODYIYPE', 'TYPEOFBODY',
        ];

        if (in_array($compact, $noise, true)) {
            return true;
        }

        // OCR leftovers from the SERIES label itself ("IES", "RIES").
        if (strlen($compact) <= 4 && str_ends_with('SERIES', $compact)) {
            return true;
        }

        // Misread field labels should never become the vehicle series.
        if (str_starts_with($compact, 'BODY') || str_starts_with($compact, 'FUEL') || str_starts_with($compact, 'YEAR')) {
            return true;
        }

        return false;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * cleanCrField — Clean Cr Field.
     */
    private function cleanCrField(string $key, string $line): ?string
    {
        return match ($key) {
            'plate' => $this->plateFromText($line),
            'make' => $this->cleanMake($line),
            'series' => $this->cleanSeries($line),
            'body' => $this->cleanBodyType($line),
            'color' => $this->cleanColor($line),
            default => null,
        };
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * knownMakes — Known Makes.
     */
    private function knownMakes(): array
    {
        return [
            'TOYOTA', 'HONDA', 'MITSUBISHI', 'NISSAN', 'FORD', 'HYUNDAI', 'SUZUKI', 'ISUZU',
            'KIA', 'MAZDA', 'CHEVROLET', 'BMW', 'MERCEDES', 'MG', 'GEELY', 'BYD', 'FOTON',
            'HINO', 'YAMAHA', 'KAWASAKI', 'SKYGO', 'VESPA', 'TRIUMPH',
        ];
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * cleanMake — Clean Make.
     */
    private function cleanMake(string $value): ?string
    {
        $value = preg_replace('/\b(SERIES|BODY\s*TYPE|BODYTYPE|YEAR\s*MODEL|YEARMODEL|COLOU?R|PLATE\s*NO|PLATENO|FUEL\s*TYPE|FUELTYPE|ENGINE|CHASSIS).*$/i', '', $value) ?? $value;
        $value = strtoupper(trim((string) preg_replace('/[^A-Z\s-]/', ' ', $value)));
        $value = trim((string) preg_replace('/\s+/', ' ', $value));
        if ($value === '') {
            return null;
        }

        foreach ($this->knownMakes() as $make) {
            if ($value === $make || str_starts_with($value, $make.' ') || preg_match('/\b'.preg_quote($make, '/').'\b/u', $value) === 1) {
                return $make;
            }
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * cleanSeries — Clean Series.
     */
    private function cleanSeries(string $value): ?string
    {
        // Glued OCR often continues as BODYTYPEMOTORCYCLE / COLORRED with no word break.
        $value = preg_replace('/\b(BODY\s*TYPE|BODYTYPE|YEAR\s*MODEL|YEARMODEL|COLOU?R|MAKE|PLATE\s*NO|PLATENO|CLASSIFICATION|FUEL\s*TYPE|FUELTYPE|ENGINE|CHASSIS|TYPE|YEAR|MODEL|PLATE|FUEL).*$/i', '', $value) ?? $value;
        $value = strtoupper(trim((string) preg_replace('/\s+/u', ' ', $value)));
        $value = trim($value, " :.-");
        if ($value === '' || preg_match('/^(19|20)\d{2}$/', $value) || ! preg_match('/[A-Z]/', $value)) {
            return null;
        }
        if ($this->isCrNoiseToken($value) || $this->cleanColor($value) !== null || $this->cleanBodyType($value) !== null) {
            return null;
        }
        $asPlate = $this->plateFromText($value);
        if ($asPlate !== null && $this->normalizePlate($value) === $this->normalizePlate($asPlate)) {
            return null;
        }
        if (strlen($value) < 2 || strlen($value) > 30) {
            return null;
        }

        // Reject car makes used as the series by mistake.
        if (in_array($value, $this->knownMakes(), true)) {
            return null;
        }

        return $value;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * cleanBodyType — Clean Body Type.
     */
    private function cleanBodyType(string $value): ?string
    {
        $value = strtoupper(trim((string) preg_replace('/[^A-Z\s-]/', ' ', $value)));
        $value = trim((string) preg_replace('/\s+/', ' ', $value));
        $types = [
            'SPORTS UTILITY VEHICLE',
            'SPORT UTILITY',
            'UTILITY VEHICLE',
            'PICK-UP',
            'PICK UP',
            'PICKUP',
            'HATCHBACK',
            'MOTORCYCLE',
            'MOTORYCLE',
            'MOPED',
            'SCOOTER',
            'JEEPNEY',
            'CONVERTIBLE',
            'SEDAN',
            'WAGON',
            'COUPE',
            'SUV',
            'AUV',
            'VAN',
            'BUS',
            'TRUCK',
            'TRAILER',
        ];
        foreach ($types as $type) {
            if ($value === $type || str_starts_with($value, $type.' ')) {
                return match ($type) {
                    'PICK UP', 'PICKUP' => 'PICK-UP',
                    'MOTORYCLE' => 'MOTORCYCLE',
                    default => $type,
                };
            }
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * cleanColor — Clean Color.
     */
    private function cleanColor(string $value): ?string
    {
        if ($this->isCrNoiseToken($value)) {
            return null;
        }

        $value = preg_replace('/\b(CLASSIFICATION|FUEL(?:TYPE)?|MAKE|SERIES|BODY|YEAR|MODEL|OWNER|ADDRESS|PRIVATE|PUBLIC|GASOLINE|DIESEL)\b.*$/i', '', $value) ?? $value;
        $value = strtoupper(trim((string) preg_replace('/[^A-Za-z\s-]/', ' ', $value)));
        $words = array_values(array_filter(preg_split('/\s+/', $value) ?: []));
        $words = array_values(array_filter($words, fn (string $word) => ! $this->isCrNoiseToken($word)));
        if ($words === []) {
            return null;
        }

        $known = [
            'PEARL WHITE', 'SILVER METALLIC', 'GRAY METALLIC', 'GREY METALLIC', 'DARK BLUE',
            'LIGHT BLUE', 'DARK GREEN', 'DARK GRAY', 'DARK GREY', 'DARK RED',
            'WHITE', 'BLACK', 'SILVER', 'GRAY', 'GREY', 'BLUE', 'RED', 'GREEN',
            'YELLOW', 'ORANGE', 'BROWN', 'GOLD', 'BEIGE', 'CREAM', 'MAROON', 'PURPLE', 'PINK',
        ];
        $joined = implode(' ', $words);
        foreach ($known as $color) {
            if ($joined === $color || preg_match('/\b'.preg_quote($color, '/').'\b/u', $joined) === 1) {
                return $color;
            }
        }

        return null;
    }

    /**
     * Official receipts print Color on its own line, and OCR often glues
     * "MATTE ORANGE/BLACK" into one word.
     *
     * @param  list<string>  $lines
     */
    private function extractDocumentColor(array $lines): ?string
    {
        $best = null;
        foreach ($lines as $line) {
            $phrase = $this->colorPhrase($line);
            if ($phrase !== null && ($best === null || strlen($phrase) > strlen($best))) {
                $best = $phrase;
            }
        }

        return $best;
    }

    private function colorPhrase(string $line): ?string
    {
        $compact = strtoupper(preg_replace('/[^A-Za-z]/', '', $line) ?? '');
        $compact = preg_replace('/^COLOU?R/', '', $compact) ?? $compact;
        if ($compact === '') {
            return null;
        }

        $parts = [];
        $guard = 0;
        while ($compact !== '' && $guard++ < 8) {
            $token = $this->takeColorToken($compact);
            if ($token === null) {
                return null;
            }
            $parts[] = $token;
            $compact = substr($compact, strlen($token));
        }

        $colors = array_values(array_filter(
            $parts,
            fn (string $part): bool => ! in_array($part, ['MATTE', 'METALLIC', 'PEARL'], true)
        ));
        if ($colors === []) {
            return null;
        }

        $prefix = [];
        foreach ($parts as $part) {
            if (! in_array($part, ['MATTE', 'METALLIC', 'PEARL'], true)) {
                break;
            }
            $prefix[] = $part;
        }

        $body = count($colors) > 1 ? implode('/', $colors) : $colors[0];

        return trim(implode(' ', [...$prefix, $body]));
    }

    private function takeColorToken(string $compact): ?string
    {
        foreach (['METALLIC', 'MATTE', 'PEARL', 'ORANGE', 'BLACK', 'WHITE', 'SILVER', 'YELLOW', 'BROWN', 'GREEN', 'MAROON', 'PURPLE', 'BEIGE', 'CREAM', 'GRAY', 'GREY', 'BLUE', 'GOLD', 'PINK', 'RED'] as $token) {
            if (str_starts_with($compact, $token)) {
                return $token;
            }
        }

        return null;
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * plateFromText — Plate From Text.
     */
    private function plateFromText(string $value): ?string
    {
        $value = strtoupper($value);
        // Ignore long MV/file numbers that are digits only.
        $patterns = [
            '/(?<![\dA-Z])([A-Z]{3})\s*-?\s*(\d{3,4})(?![\dA-Z])/',
            '/(?<![\dA-Z])(\d{3,4})\s*-?\s*([A-Z]{2,3})(?![\dA-Z])/',
            '/(?<![\dA-Z])([A-Z]{2})\s*-?\s*(\d{4})(?![\dA-Z])/',
        ];
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $value, $match) && ! $this->isFalsePlateToken($match[1], $match[2])) {
                return $match[1].' '.$match[2];
            }
        }

        return null;
    }

    /**
     * "GAS 2019" is the fuel type and year model, not a plate.
     */
    private function isFalsePlateToken(string $left, string $right): bool
    {
        $letters = preg_match('/[A-Z]/', $left) ? $left : $right;
        $blocked = [
            'GAS', 'GASOLINE', 'DIESEL', 'PETROL', 'FUEL', 'YEAR', 'MODEL', 'COLOR', 'COLOUR',
            'MATTE', 'ORANGE', 'BLACK', 'WHITE', 'PRIVATE', 'MOTOR', 'FILE', 'OFFICE', 'CASH',
            'PESO', 'PHP', 'LTO', 'TIN', 'TYPE', 'MAKE', 'SERIES', 'BODY', 'GREEN', 'BLUE', 'RED',
            'NO', 'MV', 'CR', 'OR', 'OF', 'ID',
        ];

        return in_array($letters, $blocked, true);
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * extractPlateNumber — Extract Plate Number.
     * number.
     */
    public function extractPlateNumber(string $rawText): ?string
    {
        return $this->extractPlateFromLines([$rawText]);
    }

    /**
     * Official receipts print "PLATE NO" or "PLATE NUMBER" on one line and the
     * plate on the next, and OCR often glues them together as PLATENOABC1234.
     *
     * @param  list<string>  $lines
     */
    private function extractPlateFromLines(array $lines): ?string
    {
        $norm = [];
        foreach ($lines as $line) {
            $text = $this->preparePlateText($line);
            if ($text !== '') {
                $norm[] = $text;
            }
        }

        foreach ($norm as $index => $line) {
            if (! preg_match('/\bPLATE\s*NO\b[:#.\-\s]*(.*)$/u', $line, $match)) {
                continue;
            }

            $inline = $this->plateFromText((string) ($match[1] ?? ''));
            if ($inline !== null) {
                return $inline;
            }

            for ($j = $index + 1; $j < count($norm) && $j <= $index + 6; $j++) {
                if (preg_match('/\bPLATE\s*NO\b|\bFILE\s*NO\b/u', $norm[$j])) {
                    continue;
                }
                $plate = $this->plateFromText($norm[$j]) ?? $this->numericPlateOnLine($norm[$j], $norm);
                if ($plate !== null) {
                    return $plate;
                }
            }
        }

        if ($this->linesMentionPlate($norm)) {
            $numeric = $this->bestNumericPlate($norm);
            if ($numeric !== null) {
                return $numeric;
            }
        }

        return $this->plateFromText(implode("\n", $norm));
    }

    /**
     * Motorcycle official receipts use a 5- or 6-digit plate such as 050110.
     * The photo is often sideways, so that number is not on the line under "Plate No."
     *
     * @param  list<string>  $lines
     */
    private function bestNumericPlate(array $lines): ?string
    {
        $best = null;
        $bestScore = 0;

        foreach ($lines as $index => $line) {
            $number = $this->numericPlateOnLine($line, $lines);
            if ($number === null) {
                continue;
            }

            $window = implode(' ', array_slice($lines, max(0, $index - 2), 5));
            $score = 1;
            if (preg_match('/\bPLATE\s*NO\b/u', $line)) {
                $score += 8;
            }
            if (preg_match('/PRIVATE|\bPVT\b|MOTORCYCLE|CLASSIFICATION|\bPLATE\b/u', $window)) {
                $score += 4;
            }
            if (preg_match('/TRANSACTION|PAYMENT|\bTIN\b|CASHIER|AMOUNT|\bPHP\b|OFFICE\s*CODE/u', $window)) {
                $score -= 3;
            }

            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $number;
            }
        }

        return $best;
    }

    /**
     * @param  list<string>  $lines
     */
    private function numericPlateOnLine(string $line, array $lines = []): ?string
    {
        if (preg_match('/\bFILE\s*NO\b/u', $line)) {
            return null;
        }

        if (! preg_match('/(?<!\d)(\d{5,6})(?!\d)/', $line, $match)) {
            return null;
        }

        $rest = trim((string) preg_replace('/(?<!\d)'.$match[1].'(?!\d)/', ' ', $line, 1));
        if (preg_match('/\d/', $rest)) {
            return null;
        }

        if ($this->isFileNumberFragment($match[1], $lines)) {
            return null;
        }

        return $match[1];
    }

    /**
     * A CR often prints the MV file number beside an empty Plate No. box.
     * OCR then offers the tail of 0501-00000401328 as if it were plate 401328.
     *
     * @param  list<string>  $lines
     */
    private function isFileNumberFragment(string $number, array $lines): bool
    {
        $blob = implode("\n", $lines);
        $runs = [];
        if (preg_match_all('/\b\d{3,4}\s*-\s*\d{6,}\b/', $blob, $matches)) {
            foreach ($matches[0] as $match) {
                $runs[] = preg_replace('/\D/', '', $match) ?? '';
            }
        }
        foreach ($lines as $line) {
            if (preg_match_all('/(?<!\d)(\d{12,})(?!\d)/', $line, $matches)) {
                foreach ($matches[1] as $match) {
                    $runs[] = $match;
                }
            }
        }

        foreach ($runs as $run) {
            if ($run !== '' && $run !== $number && str_contains($run, $number)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $lines
     */
    private function linesMentionPlate(array $lines): bool
    {
        foreach ($lines as $line) {
            if (preg_match('/\bPLATE\s*NO\b/u', $line)) {
                return true;
            }
        }

        return false;
    }

    private function preparePlateText(string $rawText): string
    {
        $text = $this->normalizeCrLine($rawText);
        $text = preg_replace('/PLATE\s*NUM(?:BER)?/u', 'PLATE NO ', $text) ?? $text;
        $text = preg_replace('/\bPLATE\s*NO\.?/u', 'PLATE NO ', $text) ?? $text;

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Class: App\Services\CampusId\OrCrDocumentParser.
     *
     * normalizePlate — Cleans the plate.
     *
     */
    private function normalizePlate(string $plate): string
    {
        return strtoupper(preg_replace('/[\s\-]/', '', trim($plate)) ?? '');
    }
}
