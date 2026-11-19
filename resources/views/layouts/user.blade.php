{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/layouts/user.blade.php
Blade view name in PHP: view('layouts.user')
Opened or included by:
  resources/views/user/dashboard.blade.php
  resources/views/user/entry-exit.blade.php
  resources/views/user/notifications.blade.php
  resources/views/user/overnight-parking.blade.php
  resources/views/user/overnight.blade.php
  resources/views/user/parking.blade.php
  resources/views/user/policy.blade.php
  resources/views/user/registration-resubmit.blade.php
  resources/views/user/violations.blade.php
Layout this view extends (@extends): layouts.app
Partials included by this view:
  layouts.partials.sidebar-nav  →  resources/views/layouts/partials/sidebar-nav.blade.php


How to follow this screen
This is the HTML for view('layouts.user'). It is not a PHP class.
Opened by resources/views/user/dashboard.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.app')

@section('portal_title', 'Smart Campus VMS')
@section('portal_subtitle', 'Vehicle and Parking Management')
@section('portal_icon', 'users')
@section('brand_bg', 'bg-[var(--cspc-navy)]')
@section('nav_active_class', 'portal-nav-item--active')
@section('profile_accent', 'bg-indigo-600')

@section('navigation')
    @include('layouts.partials.sidebar-nav')
@endsection
