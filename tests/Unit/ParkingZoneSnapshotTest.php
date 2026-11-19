<?php
/*
|
|
| How to follow this file
| Class: Tests\Unit\ParkingZoneSnapshotTest.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace Tests\Unit;

use App\Services\ParkingZoneSnapshot;
use PHPUnit\Framework\TestCase;

class ParkingZoneSnapshotTest extends TestCase
{
    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest.
     *
     * service — Service.
     */
    private function service(): ParkingZoneSnapshot
    {
        $root = dirname(__DIR__, 2);

        return new ParkingZoneSnapshot(
            $root.DIRECTORY_SEPARATOR.'hardware'.DIRECTORY_SEPARATOR.'ai_parking',
            $root.DIRECTORY_SEPARATOR.'public'.DIRECTORY_SEPARATOR.'images'.DIRECTORY_SEPARATOR.'parking',
        );
    }

    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest.
     *
     * lotProfile — Lot Profile.
     */
    private function lotProfile(string $key): array
    {
        $path = dirname(__DIR__, 2).DIRECTORY_SEPARATOR.'hardware'.DIRECTORY_SEPARATOR.'ai_parking'.DIRECTORY_SEPARATOR.'lot_profiles.json';
        $data = json_decode((string) file_get_contents($path), true);
        $this->assertIsArray($data['lots'][$key] ?? null, $key);

        return $data['lots'][$key];
    }

    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest test_acad1_and_duran_snapshots_are_calibrated —
     * Test acad1 and duran snapshots are calibrated.
     *
     * test_acad1_and_duran_snapshots_are_calibrated — Test acad1 and duran snapshots are
     * calibrated.
     */
    public function test_acad1_and_duran_snapshots_are_calibrated(): void
    {
        $service = $this->service();

        $front1 = $service->forAreaId(19);
        $this->assertNotNull($front1);
        $this->assertSame('images/parking/snapshot_acad1_front1.jpg', $front1['path']);
        $this->assertSame('Acad 1 Front 1', $front1['label']);
        $this->assertSame('1–5', $front1['bays']);

        $front2 = $service->forAreaId(20);
        $this->assertNotNull($front2);
        $this->assertSame('images/parking/snapshot_acad1_front2.jpg', $front2['path']);
        $this->assertSame('Acad 1 Front 2', $front2['label']);
        $this->assertSame('6–10', $front2['bays']);

        $duran = $service->forAreaId(3);
        $this->assertNotNull($duran);
        $this->assertSame('images/parking/snapshot_duran.jpg', $duran['path']);
        $this->assertSame('Duran Front 1', $duran['label']);
        $this->assertSame(3, $this->lotProfile('duran1')['area_id']);
        $this->assertSame(19, $this->lotProfile('acad1_front1')['area_id']);
        $this->assertSame(4, $this->lotProfile('duran2')['area_id']);
        $this->assertSame(20, $this->lotProfile('acad1_front2')['area_id']);

        $this->assertSame(1, $this->lotProfile('duran1')['camera']);
        $this->assertSame(3, $this->lotProfile('acad1_front1')['camera']);
        $this->assertSame(2, $this->lotProfile('acad1_front2')['camera']);
        $this->assertNull($this->lotProfile('duran2')['camera'] ?? null);
    }

    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest
     * test_snapshot_photos_are_numbered_from_the_nearest_stall — Test snapshot photos are
     * numbered from the nearest stall.
     *
     * numbered from the nearest stall.
     */
    public function test_snapshot_photos_are_numbered_from_the_nearest_stall(): void
    {
        $duran = ParkingZoneSnapshot::photoMarkers(3);
        $front1 = ParkingZoneSnapshot::photoMarkers(19);
        $front2 = ParkingZoneSnapshot::photoMarkers(20);

        $this->assertCount(5, $duran);
        $this->assertCount(5, $front1);
        $this->assertCount(5, $front2);
        $this->assertSame('D1-1', $duran[0]['title']);
        $this->assertSame('1', $duran[0]['label']);
        $this->assertSame('1', $front1[0]['label']);
        $this->assertSame('5', $front1[4]['label']);
        $this->assertSame('6', $front2[0]['label']);
        $this->assertSame('10', $front2[4]['label']);
        $this->assertSame([], ParkingZoneSnapshot::photoMarkers(99));
    }

    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest.
     *
     * test_unknown_area_has_no_snapshot — Test unknown area has no snapshot.
     * area has no snapshot.
     *
     */
    public function test_unknown_area_has_no_snapshot(): void
    {
        $this->assertNull($this->service()->forAreaId(99));
        $this->assertNull($this->service()->forAreaId(null));
    }

    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest test_all_returns_only_lots_with_public_photos —
     * Test all returns only lots with public photos.
     *
     * test_all_returns_only_lots_with_public_photos — Test all returns only lots with public
     * photos.
     */
    public function test_all_returns_only_lots_with_public_photos(): void
    {
        $all = $this->service()->all();
        $paths = array_column($all, 'path');

        $this->assertContains('images/parking/snapshot_acad1_front1.jpg', $paths);
        $this->assertContains('images/parking/snapshot_acad1_front2.jpg', $paths);
        $this->assertContains('images/parking/snapshot_duran.jpg', $paths);
        $this->assertCount(4, $all);
    }

    /**
     * Class: Tests\Unit\ParkingZoneSnapshotTest
     * test_drawn_bays_fit_inside_their_calibration_frame — Test drawn bays fit inside their
     * calibration frame.
     *
     * calibration frame.
     */
    public function test_drawn_bays_fit_inside_their_calibration_frame(): void
    {
        $root = dirname(__DIR__, 2);
        $dir = $root.DIRECTORY_SEPARATOR.'hardware'.DIRECTORY_SEPARATOR.'ai_parking';

        foreach (['zones_acad1.json', 'zones_duran.json'] as $file) {
            $data = json_decode((string) file_get_contents($dir.DIRECTORY_SEPARATOR.$file), true);
            $this->assertIsArray($data, $file);
            $this->assertTrue($data['calibrated']);

            $width = (int) $data['image_width'];
            $height = (int) $data['image_height'];
            $this->assertGreaterThan(0, $width, $file);
            $this->assertGreaterThan(0, $height, $file);

            $slots = array_values(array_filter(
                $data['zones'] ?? [],
                static fn ($zone) => ($zone['type'] ?? '') === 'slot'
            ));
            $this->assertCount(10, $slots, $file);

            $drawn = array_values(array_filter($slots, static fn ($slot) => ! empty($slot['points'])));
            $this->assertNotEmpty($drawn, $file.' should have at least one drawn bay');

            foreach ($drawn as $slot) {
                $label = $file.' '.($slot['id'] ?? '?');
                $this->assertGreaterThanOrEqual(3, count($slot['points']), $label);
                foreach ($slot['points'] as [$x, $y]) {
                    $this->assertTrue($x >= 0 && $x <= $width, $label.' x outside the calibration frame');
                    $this->assertTrue($y >= 0 && $y <= $height, $label.' y outside the calibration frame');
                }
            }
        }
    }
}
