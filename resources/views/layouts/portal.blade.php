{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/layouts/portal.blade.php
Blade view name in PHP: view('layouts.portal')
Opened or included by:
  resources/views/admin/create-guard.blade.php
  resources/views/admin/create-vpaf.blade.php
  resources/views/admin/parking-layout.blade.php
  resources/views/admin/parking-zone-access.blade.php
  resources/views/admin/parking.blade.php
  resources/views/admin/registered-plates.blade.php
  resources/views/admin/registrations.blade.php
  resources/views/admin/user-management.blade.php
  resources/views/admin/view-user.blade.php
  resources/views/cameras/clips.blade.php
  resources/views/cameras/live.blade.php
  resources/views/guard/parking.blade.php
  … +4 more files (search the project for this class name)


How to follow this screen
This is the HTML for view('layouts.portal'). It is not a PHP class.
Opened by resources/views/admin/create-guard.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@php
    $roleLayout = match (strtolower(auth()->user()?->roleName() ?? '')) {
        'admin' => 'layouts.admin',
        'guard' => 'layouts.guard',
        'vpaf' => 'layouts.vpaf',
        default => 'layouts.user',
    };
@endphp

@extends($roleLayout)
