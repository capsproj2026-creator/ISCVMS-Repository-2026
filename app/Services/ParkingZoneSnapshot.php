<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Services/ParkingZoneSnapshot.php
| Class    : App\Services\ParkingZoneSnapshot
| Other files that mention this class (4 of 4):
|   resources/views/admin/parking-layout.blade.php
|   resources/views/partials/parking-management.blade.php
|   resources/views/user/parking.blade.php
|   tests/Unit/ParkingZoneSnapshotTest.php
| Public methods on this class: forAreaId, all
|
|
| How to follow this file
| Class: App\Services\ParkingZoneSnapshot.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Services;

class ParkingZoneSnapshot
{
    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * __construct — Sets up a new ParkingZoneSnapshot object with the values passed in.
     */
    public function __construct(
        private readonly string $hardwareDir,
        private readonly string $publicParkingDir,
        private readonly string $publicUrlPrefix = 'images/parking',
    ) {
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * fromApp — From App.
     *
     * Used by: parking-layout.blade.php, parking-management.blade.php, parking.blade.php.
     */
    public static function fromApp(): self
    {
        return new self(
            base_path('hardware/ai_parking'),
            public_path('images/parking'),
        );
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * forAreaId — @return array{area_id: int, path: string, filename: string, label:.
     * string, filename: string, label:.
     *
     * String, calibrated: bool}|null.
     *
     * Used by: parking-management.blade.php, ParkingZoneSnapshotTest.php.
     */
    public function forAreaId(?int $areaId): ?array
    {
        if ($areaId === null || $areaId < 1) {
            return null;
        }

        foreach ($this->lots() as $lot) {
            if ((int) ($lot['area_id'] ?? 0) !== $areaId) {
                continue;
            }

            return $this->toSnapshot($lot);
        }

        return null;
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * all — @return list<array{area_id: int, path: string, filename: string, label:.
     * string, filename: string, label:.
     *
     * String, calibrated: bool}>.
     */
    public function all(): array
    {
        $out = [];

        foreach ($this->lots() as $lot) {
            $snapshot = $this->toSnapshot($lot);
            if ($snapshot) {
                $out[] = $snapshot;
            }
        }

        return $out;
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * lots — Lots.
     */
    private function lots(): array
    {
        $path = $this->hardwareDir.DIRECTORY_SEPARATOR.'lot_profiles.json';
        if (! is_file($path)) {
            return [];
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            return [];
        }

        $lots = $data['lots'] ?? [];
        $order = $data['order'] ?? array_keys($lots);
        $ordered = [];

        foreach ($order as $key) {
            if (isset($lots[$key]) && is_array($lots[$key])) {
                $ordered[] = $lots[$key];
            }
        }

        return $ordered;
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * toSnapshot — To Snapshot.
     */
    private function toSnapshot(array $lot): ?array
    {
        $file = trim((string) ($lot['snapshot'] ?? ''));
        if ($file === '' || str_contains($file, '/') || str_contains($file, '\\') || str_contains($file, '..')) {
            return null;
        }

        $publicFile = $this->publicParkingDir.DIRECTORY_SEPARATOR.$file;
        if (! is_file($publicFile)) {
            return null;
        }

        $areaId = (int) ($lot['area_id'] ?? 0);
        if ($areaId < 1) {
            return null;
        }

        return [
            'area_id' => $areaId,
            'path' => $this->publicUrlPrefix.'/'.$file,
            'filename' => $file,
            'label' => (string) ($lot['name'] ?? 'Parking zone'),
            'bays' => trim((string) ($lot['bays'] ?? '')),
            'calibrated' => $this->isCalibrated($lot),
            'markers' => self::photoMarkers($areaId),
        ];
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * photoMarkers — Slot numbers painted on the public
     * snapshot.
     *
     * Percentages are of the. 767×1024 photo. 1 is the stall nearest the camera. @return
     * list<array{label: string, title: string, x: float, y: float}>.
     *
     * Used by: ParkingZoneSnapshotTest.php.
     */
    public static function photoMarkers(int $areaId): array
    {
        $spots = match ($areaId) {
            3 => [ // Duran Front 1 — five bays (CAM-1). D1-1 nearest the camera.
                ['D1-1', 44.0, 87.0],
                ['D1-2', 43.0, 76.0],
                ['D1-3', 43.0, 68.7],
                ['D1-4', 42.0, 63.3],
                ['D1-5', 42.0, 59.1],
            ],
            4 => [ // Duran Front 2 — five bays (no dedicated camera yet).
                ['D2-1', 44.0, 56.5],
                ['D2-2', 43.0, 50.2],
                ['D2-3', 44.0, 47.6],
                ['D2-4', 45.0, 45.2],
                ['D2-5', 46.0, 43.2],
            ],
            19 => [ // Acad 1 Front 1 — painted bays 1–5 (CAM-3). 1 is nearest the entrance.
                ['1', 18.0, 84.0],
                ['2', 40.0, 70.0],
                ['3', 55.0, 58.0],
                ['4', 66.0, 48.0],
                ['5', 76.0, 36.0],
            ],
            20 => [ // Acad 1 Front 2 — painted bays 6–10 (CAM-2). 6 is nearest the camera.
                ['6', 20.0, 80.0],
                ['7', 36.0, 64.0],
                ['8', 50.0, 50.0],
                ['9', 60.0, 40.0],
                ['10', 70.0, 30.0],
            ],
            default => [],
        };

        $markers = [];
        foreach ($spots as [$title, $x, $y]) {
            $number = preg_replace('/^.*-/', '', $title) ?: $title;
            $markers[] = [
                'label' => $number,
                'title' => $title,
                'x' => $x,
                'y' => $y,
            ];
        }

        return $markers;
    }

    /**
     * Class: App\Services\ParkingZoneSnapshot.
     *
     * isCalibrated — Answers whether this is a
     * calibrated.
     *
     */
    private function isCalibrated(array $lot): bool
    {
        $zonesFile = trim((string) ($lot['zones_file'] ?? ''));
        if ($zonesFile === '' || str_contains($zonesFile, '/') || str_contains($zonesFile, '\\') || str_contains($zonesFile, '..')) {
            return false;
        }

        $path = $this->hardwareDir.DIRECTORY_SEPARATOR.$zonesFile;
        if (! is_file($path)) {
            return false;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data) || empty($data['calibrated'])) {
            return false;
        }

        foreach ($data['zones'] ?? [] as $zone) {
            if (($zone['type'] ?? '') === 'slot' && count($zone['points'] ?? []) >= 3) {
                return true;
            }
        }

        return false;
    }
}
