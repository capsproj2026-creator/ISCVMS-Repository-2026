<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/ParkingSlot.php
| Class    : App\Models\ParkingSlot
| Other files that mention this class (14 of 19):
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Console/Commands/PurgeUserDataCommand.php
|   app/Http/Controllers/ParkingController.php
|   app/Http/Controllers/User/ParkingController.php
|   app/Models/ParkingArea.php
|   app/Services/AiParkingOccupancyService.php
|   app/Services/DashboardStatsService.php
|   app/Services/GateLogService.php
|   app/Services/ParkingLayoutService.php
|   app/Services/ReportExportService.php
|   app/Services/RfidAccessService.php
|   app/Services/VisitorService.php
|   database/seeders/CapstoneSeeder.php
|   scripts/check-ai-parking-propagation.php
|   … +5 more files (search the project for this class name)
| Public methods on this class: area, parkedUser, parkedVisitor, isOccupied
|
|
| How to follow this file
| Class: App\Models\ParkingSlot.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParkingSlot extends MongoModel
{
    protected $collection = 'parking_slots';

    public $timestamps = false;

    protected $fillable = [
        'area_id',
        'slot_number',
        'status',
        'parked_user_id',
        'parked_visitor_id',
    ];

    /**
     * Class: App\Models\ParkingSlot.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'area_id' => 'integer',
            'parked_user_id' => 'integer',
            'parked_visitor_id' => 'integer',
        ];
    }

    /**
     * Class: App\Models\ParkingSlot.
     *
     * area — Links this record to its ParkingArea.
     *
     * Use it when you need that related record.
     */
    public function area(): BelongsTo
    {
        return $this->belongsTo(ParkingArea::class, 'area_id');
    }

    /**
     * Class: App\Models\ParkingSlot.
     *
     * parkedUser — Links this record to its User.
     *
     * Use it when you need that related record.
     */
    public function parkedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parked_user_id');
    }

    /**
     * Class: App\Models\ParkingSlot.
     *
     * parkedVisitor — Links this record to its Visitor.
     *
     * Use it when you need that related record.
     */
    public function parkedVisitor(): BelongsTo
    {
        return $this->belongsTo(Visitor::class, 'parked_visitor_id');
    }

    /**
     * Class: App\Models\ParkingSlot.
     *
     * isOccupied — Answers whether this is a occupied.
     *
     * Used by: ParkingLayoutService.php, parking-layout.blade.php.
     */
    public function isOccupied(): bool
    {
        if (($this->status ?? '') === 'Occupied') {
            return true;
        }

        return (int) ($this->parked_user_id ?? 0) > 0
            || (int) ($this->parked_visitor_id ?? 0) > 0;
    }

    /**
     * Class: App\Models\ParkingSlot.
     *
     * naturalSortKey — Sort key so FO-2 comes before FO-10 (numeric, not lexicographic).
     *
     * Used by: ParkingSlotSortTest.php.
     */
    public static function naturalSortKey(?string $slotNumber): array
    {
        $label = trim((string) $slotNumber);
        if (preg_match('/^(.*?)(\d+)$/', $label, $m)) {
            return [strtoupper($m[1]), (int) $m[2]];
        }

        return [strtoupper($label), 0];
    }

    /**
     * Class: App\Models\ParkingSlot.
     *
     * SortNaturally — ParkingLayoutService.php and 2 more.
     *
     * Used by: ParkingController.php, AiParkingOccupancyService.php, ParkingLayoutService.php, and
     * 2 more.
     */
    public static function sortNaturally($slots)
    {
        return $slots->sort(function (self $left, self $right) {
            $area = ((int) $left->area_id) <=> ((int) $right->area_id);
            if ($area !== 0) {
                return $area;
            }

            return self::naturalSortKey((string) $left->slot_number)
                <=> self::naturalSortKey((string) $right->slot_number);
        })->values();
    }
}
