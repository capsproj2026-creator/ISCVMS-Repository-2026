<?php
/*
|--------------------------------------------------------------------------
| FILE MAP — where this file lives and which classes it connects to
|--------------------------------------------------------------------------
| Location : app/Support/SearchHelper.php
| Class    : App\Support\SearchHelper
| Other files that mention this class (8 of 8):
|   app/Http/Controllers/AccessLogController.php
|   app/Http/Controllers/Admin/NotificationController.php
|   app/Http/Controllers/Admin/RegistrationController.php
|   app/Http/Controllers/Admin/UserManagementController.php
|   app/Http/Controllers/Admin/ViolationController.php
|   app/Http/Controllers/Guard/NotificationController.php
|   app/Http/Controllers/Guard/UserMonitorController.php
|   app/Http/Controllers/User/NotificationController.php
|
|
| How to follow this file
| Class: App\Support\SearchHelper.
| Each method note below names the class, says what the method does, and lists who calls it.
| The lines of code under that note are the exact steps.
*/

namespace App\Support;

class SearchHelper
{
    /**
     * Class: App\Support\SearchHelper.
     *
     * escapeLike — Escape LIKE wildcards for user-supplied
     * search terms.
     *
     * UserManagementController.php and 4 more.
     *
     * Used by: AccessLogController.php, NotificationController.php,
     * UserManagementController.php, and 4 more.
     */
    public static function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\%', '\_'], $value);
    }
}
