{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/layouts/admin.blade.php
Blade view name in PHP: view('layouts.admin')
Opened or included by:
  resources/views/admin/access-logs.blade.php
  resources/views/admin/dashboard.blade.php
  resources/views/admin/endorsements.blade.php
  resources/views/admin/notifications.blade.php
  resources/views/admin/overnight.blade.php
  resources/views/admin/reports.blade.php
  resources/views/admin/rfid-assignment.blade.php
  resources/views/admin/settings.blade.php
  resources/views/admin/system-health.blade.php
  resources/views/admin/violations.blade.php
Layout this view extends (@extends): layouts.app
Partials included by this view:
  layouts.partials.sidebar-nav  →  resources/views/layouts/partials/sidebar-nav.blade.php


How to follow this screen
This is the HTML for view('layouts.admin'). It is not a PHP class.
Opened by resources/views/admin/access-logs.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.app')

@section('portal_title', 'Smart Campus VMS')
@section('portal_subtitle', 'Admin · Vehicle Management System')
@section('portal_icon', 'parking-square')
@section('brand_bg', 'bg-[var(--cspc-navy)]')
@section('nav_active_class', 'portal-nav-item--active')
@section('profile_accent', 'bg-[var(--cspc-navy)]')

@section('navigation')
    @include('layouts.partials.sidebar-nav')
@endsection
