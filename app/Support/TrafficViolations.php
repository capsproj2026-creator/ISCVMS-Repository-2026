<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/TrafficViolations.php
| Class    : App\Support\TrafficViolations
| Other project classes used by this file:
|   App\Models\ViolationType  →  app/Models/ViolationType.php
|   App\Services\SequenceService  →  app/Services/SequenceService.php
| Other files that mention this class (7 of 7):
|   app/Http/Controllers/Admin/SettingsController.php
|   app/Http/Controllers/Guard/ViolationController.php
|   app/Models/ViolationLog.php
|   app/Services/DashboardStatsService.php
|   database/seeders/CapstoneSeeder.php
|   resources/views/partials/admin/settings-violations.blade.php
|   tests/Feature/AdminOverhaulTest.php
|
|
| How to follow this file
| Class: App\Support\TrafficViolations.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

use App\Models\ViolationType;
use App\Services\SequenceService;

/**
 * Canonical campus traffic violations (CSPC Ref. No. 2026-021).
 * The system must expose exactly these four types.
 */
class TrafficViolations
{
    /**
     * Class: App\Support\TrafficViolations.
     *
     * definitions — @return list<array{violation_name: string, description: string,.
     * string, description: string,.
     *
     * Status: string}>.
     */
    public static function definitions(): array
    {
        return [
            [
                'violation_name' => 'Wrong Parking',
                'description' => 'Vehicles are not parked at the designated parking area.',
                'status' => 'Active',
            ],
            [
                'violation_name' => 'Over Speeding',
                'description' => 'The driver has violated the approved speed limit within the College premises, which is 15 kph.',
                'status' => 'Active',
            ],
            [
                'violation_name' => 'Use of Motorcycle Mufflers',
                'description' => 'Mufflers are strictly prohibited inside the College premises.',
                'status' => 'Active',
            ],
            [
                'violation_name' => 'Explicit disrespect to Security Personnel implementing the Policy',
                'description' => 'Explicit disrespect to Security Personnel implementing the Policy.',
                'status' => 'Active',
            ],
        ];
    }

    /**
     * Class: App\Support\TrafficViolations.
     *
     * names — Names.
     *
     * Used by: SettingsController.php, ViolationController.php, DashboardStatsService.php, and 1
     * more.
     */
    public static function names(): array
    {
        return array_column(self::definitions(), 'violation_name');
    }

    /**
     * Class: App\Support\TrafficViolations.
     *
     * syncToDatabase — Upsert the official entries.
     *
     * Extra types added in System Settings are kept more.
     *
     * Used by: SettingsController.php, ViolationController.php, CapstoneSeeder.php.
     */
    public static function syncToDatabase(): void
    {
        foreach (self::definitions() as $index => $type) {
            ViolationType::query()->updateOrCreate(['id' => $index + 1], $type);
        }
    }

    /**
     * Class: App\Support\TrafficViolations.
     *
     * displayLabel — Shows the label.
     *
     * Used by: ViolationController.php, ViolationLog.php.
     */
    public static function displayLabel(array|string|null $types): string
    {
        if (is_string($types)) {
            return trim($types);
        }

        if (! is_array($types) || $types === []) {
            return '';
        }

        return implode(' · ', array_values(array_filter(array_map(
            static fn ($t) => trim((string) $t),
            $types
        ))));
    }
}
