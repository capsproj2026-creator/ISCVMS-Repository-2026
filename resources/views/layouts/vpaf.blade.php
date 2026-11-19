{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/layouts/vpaf.blade.php
Blade view name in PHP: view('layouts.vpaf')
Opened or included by:
  resources/views/vpaf/dashboard.blade.php
  resources/views/vpaf/endorsements.blade.php
  resources/views/vpaf/notifications.blade.php
Layout this view extends (@extends): layouts.app
Partials included by this view:
  layouts.partials.sidebar-nav  →  resources/views/layouts/partials/sidebar-nav.blade.php


How to follow this screen
This is the HTML for view('layouts.vpaf'). It is not a PHP class.
Opened by resources/views/vpaf/dashboard.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.app')

@section('portal_title', 'Smart Campus VMS')
@section('portal_subtitle', 'VPAF · Parking Approvals')
@section('portal_icon', 'file-text')
@section('brand_bg', 'bg-[var(--cspc-navy)]')
@section('nav_active_class', 'portal-nav-item--active')
@section('profile_accent', 'bg-[var(--cspc-navy)]')

@section('navigation')
    @include('layouts.partials.sidebar-nav')
@endsection
