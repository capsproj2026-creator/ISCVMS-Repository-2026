{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/layouts/guard.blade.php
Blade view name in PHP: view('layouts.guard')
Opened or included by:
  resources/views/guard/access-logs.blade.php
  resources/views/guard/ai-parking-monitor.blade.php
  resources/views/guard/dashboard.blade.php
  resources/views/guard/gate-monitor.blade.php
  resources/views/guard/notifications.blade.php
  resources/views/guard/plate-lookup.blade.php
  resources/views/guard/user-monitor.blade.php
  resources/views/guard/violations.blade.php
Layout this view extends (@extends): layouts.app
Partials included by this view:
  layouts.partials.sidebar-nav  →  resources/views/layouts/partials/sidebar-nav.blade.php


How to follow this screen
This is the HTML for view('layouts.guard'). It is not a PHP class.
Opened by resources/views/guard/access-logs.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.app')

@section('portal_title', 'Smart Campus VMS')
@section('portal_subtitle', 'Access Control and Monitoring')
@section('portal_icon', 'shield')
@section('brand_bg', 'bg-[var(--cspc-navy)]')
@section('nav_active_class', 'portal-nav-item--active')
@section('profile_accent', 'bg-emerald-600')

@section('navigation')
    @include('layouts.partials.sidebar-nav')
@endsection
