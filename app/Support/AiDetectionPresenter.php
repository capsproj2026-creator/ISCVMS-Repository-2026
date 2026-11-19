<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/AiDetectionPresenter.php
| Class    : App\Support\AiDetectionPresenter
| Other files that mention this class (2 of 2):
|   resources/views/guard/ai-parking-monitor.blade.php
|   tests/Unit/AiDetectionPresenterTest.php
|
|
| How to follow this file
| Class: App\Support\AiDetectionPresenter.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

/**
 * Shared labels for AI parking detections across Live Cameras / monitor UIs.
 */
class AiDetectionPresenter
{
    /**
     * Class: App\Support\AiDetectionPresenter.
     *
     * unresolvedPlateLabel — Unresolved Plate Label.
     * label.
     *
     * Used by: ai-parking-monitor.blade.php, AiDetectionPresenterTest.php.
     */
    public static function unresolvedPlateLabel(?array $det): string
    {
        $status = strtolower((string) ($det['plate_status'] ?? ''));
        $attempts = (int) ($det['ocr_attempts'] ?? 0);
        $max = (int) ($det['ocr_max_attempts'] ?? 10);
        if ($max < 1) {
            $max = 10;
        }

        if ($attempts > 0 && ! in_array($status, ['ok', 'not_read', 'unreadable'], true)) {
            $shown = min(max($attempts, 1), $max);

            return 'Scanning... '.$shown.'/'.$max;
        }

        if ($status === 'pending') {
            return 'Scanning...';
        }

        return '—';
    }

    /**
     * Class: App\Support\AiDetectionPresenter.
     *
     * plateLine — Plate Line.
     *
     * Used by: ai-parking-monitor.blade.php, AiDetectionPresenterTest.php.
     */
    public static function plateLine(?array $det): string
    {
        if ($det === null) {
            return '—';
        }

        $bits = [];
        if (isset($det['track_id']) && $det['track_id'] !== null && $det['track_id'] !== '') {
            $bits[] = '#'.$det['track_id'];
        }

        if (! empty($det['class']) && $det['class'] !== 'vehicle') {
            $bits[] = ucfirst((string) $det['class']);
        }

        if (($det['motion_state'] ?? '') === 'parked') {
            $bits[] = 'Parked';
        } elseif (! empty($det['motion_label'])) {
            $ml = strtolower((string) $det['motion_label']);
            if (! str_contains($ml, 'moving') && ! str_contains($ml, 'waiting') && ! str_contains($ml, 'settling')) {
                $bits[] = (string) $det['motion_label'];
            }
        }

        if (($det['plate_status'] ?? '') === 'unreadable') {
            $bits[] = 'Plate Unreadable';
        } elseif (($det['plate_status'] ?? '') === 'not_read') {
            $bits[] = 'Plate Not Read';
        } elseif (! empty($det['registered']) && ! empty($det['owner_name'])) {
            $parts = [];
            if (! empty($det['is_visitor']) || strcasecmp((string) ($det['role'] ?? ''), 'Visitor') === 0) {
                $parts[] = 'Visitor';
            }
            $parts[] = (string) $det['owner_name'];
            $parts[] = (string) ($det['plate'] ?? '');
            if (! empty($det['purpose'])) {
                $parts[] = (string) $det['purpose'];
            } elseif (! empty($det['vehicle_details'])) {
                $parts[] = (string) $det['vehicle_details'];
            }
            if (! empty($det['registration_status']) && (! empty($det['is_visitor']) || strcasecmp((string) ($det['role'] ?? ''), 'Visitor') === 0)) {
                $parts[] = (string) $det['registration_status'];
            }
            $bits[] = implode(' · ', array_values(array_filter($parts, fn ($p) => trim($p) !== '')));
        } elseif (! empty($det['plate'])) {
            $bits[] = (string) $det['plate'];
            $bits[] = 'Unknown Vehicle';
        } else {
            $bits[] = self::unresolvedPlateLabel($det);
        }

        if (in_array(($det['plate_status'] ?? ''), ['unreadable', 'not_read'], true)) {
            $bits[] = 'Unknown';
        }

        if (! empty($det['violation_status']) || ! empty($det['violation_flag'])) {
            $bits[] = '⚠ '.((string) ($det['violation_status'] ?? 'Wrong Parking'));
            if (! empty($det['violation_reason']) && ($det['violation_reason'] !== ($det['violation_status'] ?? ''))) {
                $bits[] = (string) $det['violation_reason'];
            }
        }

        return implode(' · ', $bits);
    }
}
