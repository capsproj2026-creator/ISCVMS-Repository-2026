<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Models/ParkingArea.php
| Class    : App\Models\ParkingArea
| Other files that mention this class (14 of 21):
|   app/Console/Commands/AiParkingCheckCommand.php
|   app/Console/Commands/ImportMysqlToMongo.php
|   app/Http/Controllers/LiveCameraController.php
|   app/Http/Controllers/ParkingController.php
|   app/Http/Controllers/User/OvernightParkingController.php
|   app/Http/Controllers/User/ParkingController.php
|   app/Models/ParkingSlot.php
|   app/Services/AiCameraRegistry.php
|   app/Services/AiParkingOccupancyService.php
|   app/Services/AiParkingViolationService.php
|   app/Services/DashboardStatsService.php
|   app/Services/ParkingLayoutService.php
|   app/Services/ReportExportService.php
|   app/Services/RfidAccessService.php
|   … +7 more files (search the project for this class name)
| Public methods on this class: slots, isVisibleToUsers, isOpenToEveryone, getAllowedRoles, isVisibleToUser, displayOrder, isAccessibleByRole, getAllowedVehicleClasses, allowsVehicleClass, allowsOccupantRole
|
|
| How to follow this file
| Class: App\Models\ParkingArea.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class ParkingArea extends MongoModel
{
    protected $collection = 'parking_areas';

    public $timestamps = false;

    protected $fillable = [
        'id',
        'area_name',
        'capacity',
        'designation_notes',
        'is_visible',
        'allowed_roles',
        'slot_prefix',
    ];

    /**
     * Class: App\Models\ParkingArea.
     *
     * casts — Tells Laravel how to read these saved fields.
     */
    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'is_visible' => 'boolean',
            'allowed_roles' => 'array',
        ];
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * slots — Links this record to its ParkingSlot rows.
     *
     * Use it when you need that list.
     */
    public function slots(): HasMany
    {
        return $this->hasMany(ParkingSlot::class, 'area_id');
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * isVisibleToUsers — Answers whether this is a visible to users check-ai-parking-propagation.
     *
     * Php.
     *
     * Used by: ParkingController.php, zone-access-settings.blade.php,
     * check-ai-parking-propagation.php.
     */
    public function isVisibleToUsers(): bool
    {
        return ($this->is_visible ?? true) === true;
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * isOpenToEveryone — True when Student, Staff, and Visitor may all use this lot.
     *
     * (campus-open bays). Unknown unregistered plates are not treated as Wrong Parking in open
     * lots.
     *
     * Used by: AiParkingViolationService.php.
     */
    public function isOpenToEveryone(): bool
    {
        $roles = array_map('strval', $this->getAllowedRoles());
        $needed = ['Student', 'Staff', 'Visitor'];
        foreach ($needed as $role) {
            if (! in_array($role, $roles, true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * GetAllowedRoles — Uses the stored allowed_roles when present; otherwise infers from legacy
     *
     * designation notes. @return list<string> and 3 more.
     *
     * Used by: ParkingController.php, AiParkingViolationService.php, RfidAccessService.php, and 3
     * more.
     */
    public function getAllowedRoles(): array
    {
        if (is_array($this->allowed_roles) && $this->allowed_roles !== []) {
            return array_values(array_unique($this->allowed_roles));
        }

        return self::inferRolesFromDesignation($this->designation_notes ?? '');
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * isVisibleToUser — Portal rule: zone.
     *
     * IsVisible && allowedRoles.includes(userRole).
     *
     * Used by: check-ai-parking-propagation.php.
     */
    public function isVisibleToUser(string $roleName): bool
    {
        return $this->isVisibleToUsers()
            && in_array($roleName, $this->getAllowedRoles(), true);
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * displayOrder — Stable UI order: keep campus ids, but pin Acad 1 Front 1/2.
     *
     * Immediately after Duran Front 1/2 (ids 3–4).
     */
    public function displayOrder(): int
    {
        $id = (int) $this->id;

        return match ($id) {
            19 => 45, // Acad 1 Front 1 — after Duran Front 2 (40)
            20 => 50, // Acad 1 Front 2
            default => $id <= 4 ? $id * 10 : ($id * 10) + 20,
        };
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * inDisplayOrder — In display order.
     *
     * Used by: ParkingController.php, AiParkingOccupancyService.php, RfidAccessService.php, and 1
     * more.
     */
    public static function inDisplayOrder(): \Illuminate\Support\Collection
    {
        return static::query()
            ->orderBy('id')
            ->get()
            ->sortBy(fn (self $area) => [$area->displayOrder(), (int) $area->id])
            ->values();
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * visibleToRole — Visible to role.
     *
     * Used by: OvernightParkingController.php.
     */
    public static function visibleToRole(string $roleName): \Illuminate\Support\Collection
    {
        return static::inDisplayOrder()
            ->filter(fn (self $area) => $area->isVisibleToUser($roleName))
            ->values();
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * inferRolesFromDesignation — Infer roles from designation.
     *
     * Used by: CapstoneSeeder.php.
     */
    public static function inferRolesFromDesignation(string $notes): array
    {
        $normalized = strtolower($notes);
        $roles = [];

        if (str_contains($normalized, 'student')) {
            $roles[] = 'Student';
        }

        if (
            str_contains($normalized, 'employee')
            || str_contains($normalized, 'official')
        ) {
            $roles[] = 'Staff';
        }

        if (str_contains($normalized, 'visitor')) {
            $roles[] = 'Visitor';
        }

        if ($roles === [] && str_contains($normalized, 'car')) {
            $roles[] = 'Staff';
        }

        if ($roles === []) {
            $roles = ['Student', 'Staff'];
        }

        return array_values(array_unique($roles));
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * isAccessibleByRole — Answers whether this is a accessible by role.
     *
     */
    public function isAccessibleByRole(string $roleName): bool
    {
        if (! $this->isVisibleToUsers()) {
            return false;
        }

        return in_array($roleName, $this->getAllowedRoles(), true);
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * getAllowedVehicleClasses — Vehicle classes allowed in this lot, or null when any vehicle is
     * OK.
     *
     * OK.
     *
     * Inferred from designation notes (Car Motorcycle mixed). @return list<string>|null.
     *
     * Used by: AiParkingViolationService.php.
     */
    public function getAllowedVehicleClasses(): ?array
    {
        $notes = strtolower((string) ($this->designation_notes ?? ''));
        if ($notes === '') {
            return null;
        }

        $hasMoto = str_contains($notes, 'motorcycle')
            || str_contains($notes, 'motor ')
            || str_contains($notes, 'mc/');
        $hasCar = str_contains($notes, 'car')
            || str_contains($notes, 'automobile')
            || str_contains($notes, 'suv')
            || str_contains($notes, 'van');

        if ($hasMoto && $hasCar) {
            return null;
        }
        if ($hasMoto) {
            return ['motorcycle'];
        }
        if ($hasCar || str_contains($notes, 'official') || str_contains($notes, 'reserved')) {
            return ['car', 'suv', 'van', 'bus', 'truck'];
        }

        return null;
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * normalizeVehicleClass — Normalize a YOLO registry vehicle label into a class family.
     *
     * Used by: AiParkingViolationService.php.
     */
    public static function normalizeVehicleClass(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }
        $key = strtolower(trim($raw));
        $key = str_replace(['-', '_'], ' ', $key);
        if (str_contains($key, 'motor') || str_contains($key, 'tricycle') || str_contains($key, 'trike') || in_array($key, ['mc', 'bike'], true)) {
            return 'motorcycle';
        }
        if (str_contains($key, 'suv')) {
            return 'suv';
        }
        if (str_contains($key, 'van')) {
            return 'van';
        }
        if (str_contains($key, 'truck') || str_contains($key, 'lorry')) {
            return 'truck';
        }
        if (str_contains($key, 'bus')) {
            return 'bus';
        }
        if (str_contains($key, 'car') || str_contains($key, 'sedan') || str_contains($key, 'auto')) {
            return 'car';
        }

        return $key;
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * allowsVehicleClass — Allows vehicle class.
     *
     * Used by: AiParkingViolationService.php.
     */
    public function allowsVehicleClass(?string $vehicleClass): bool
    {
        $allowed = $this->getAllowedVehicleClasses();
        if ($allowed === null) {
            return true;
        }
        $normalized = self::normalizeVehicleClass($vehicleClass);
        if ($normalized === null) {
            return true;
        }
        if (in_array($normalized, $allowed, true)) {
            return true;
        }
        // Car-family slots accept suv/van/truck/bus interchangeably.
        $carFamily = ['car', 'suv', 'van', 'bus', 'truck'];
        if (in_array($normalized, $carFamily, true) && array_intersect($allowed, $carFamily) !== []) {
            return true;
        }

        return false;
    }

    /**
     * Class: App\Models\ParkingArea.
     *
     * allowsOccupantRole — Map display roles (Faculty) onto stored allowed_roles (Staff).
     *
     * Used by: AiParkingViolationService.php.
     */
    public function allowsOccupantRole(?string $roleName): bool
    {
        if ($roleName === null || trim($roleName) === '') {
            return true;
        }
        $role = trim($roleName);
        $aliases = [$role];
        if (strcasecmp($role, 'Faculty') === 0 || strcasecmp($role, User::STAFF_DISPLAY_LABEL) === 0) {
            $aliases[] = 'Staff';
        }
        if (strcasecmp($role, 'Staff') === 0) {
            $aliases[] = 'Faculty';
            $aliases[] = User::STAFF_DISPLAY_LABEL;
        }
        if (strcasecmp($role, 'Student / Faculty') === 0) {
            $aliases[] = 'Student';
            $aliases[] = 'Staff';
            $aliases[] = 'Faculty';
        }
        foreach ($aliases as $candidate) {
            if ($this->isAccessibleByRole($candidate)) {
                return true;
            }
        }

        return false;
    }
}
