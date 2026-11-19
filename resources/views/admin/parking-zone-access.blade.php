{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/admin/parking-zone-access.blade.php
Blade view name in PHP: view('admin.parking-zone-access')
Opened or included by:
  app/Http/Controllers/ParkingController.php
Layout this view extends (@extends): layouts.portal
Partials included by this view:
  partials.shell.page-header  →  resources/views/partials/shell/page-header.blade.php
  partials.admin.parking-nav  →  resources/views/partials/admin/parking-nav.blade.php
  partials.admin.zone-access-settings  →  resources/views/partials/admin/zone-access-settings.blade.php


How to follow this screen
This is the HTML for view('admin.parking-zone-access'). It is not a PHP class.
Opened by app/Http/Controllers/ParkingController.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.portal')

@section('title', 'Zone Access')

@section('content')
    @include('partials.shell.page-header', [
        'title' => 'Parking — Zone Access',
        'subtitle' => 'Control which parking zones are visible to students and staff in the user portal.',
    ])

    @include('partials.admin.parking-nav', ['active' => 'zone-access'])
    @include('partials.admin.zone-access-settings')
@endsection
