{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/partials/shell/page-header.blade.php
Blade view name in PHP: view('partials.shell.page-header')
Opened or included by:
  resources/views/admin/create-guard.blade.php
  resources/views/admin/create-vpaf.blade.php
  resources/views/admin/dashboard.blade.php
  resources/views/admin/endorsements.blade.php
  resources/views/admin/notifications.blade.php
  resources/views/admin/overnight.blade.php
  resources/views/admin/parking-layout.blade.php
  resources/views/admin/parking-zone-access.blade.php
  resources/views/admin/registrations.blade.php
  resources/views/admin/reports.blade.php
  resources/views/admin/rfid-assignment.blade.php
  resources/views/admin/settings.blade.php
  … +32 more files (search the project for this class name)
Partials included by this view:
  partials.shell.flash  →  resources/views/partials/shell/flash.blade.php


How to follow this screen
This is the HTML for view('partials.shell.page-header'). It is not a PHP class.
Opened by resources/views/admin/create-guard.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
<div class="mb-6">
    <h1 class="portal-heading text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
    @if ($subtitle)
        <p class="portal-muted mt-1 text-sm sm:text-base">{{ $subtitle }}</p>
    @endif
</div>

@if ($showFlash ?? true)
    @include('partials.shell.flash')
@endif
