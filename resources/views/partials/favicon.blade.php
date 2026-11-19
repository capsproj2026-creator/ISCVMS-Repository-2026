{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/partials/favicon.blade.php
Blade view name in PHP: view('partials.favicon')
Opened or included by:
  resources/views/home.blade.php
  resources/views/errors/database-unavailable.blade.php
  resources/views/layouts/app.blade.php
  resources/views/layouts/guest.blade.php


How to follow this screen
This is the HTML for view('partials.favicon'). It is not a PHP class.
Opened by resources/views/home.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@php
    $faviconPng = is_file(public_path('favicon-32x32.png'));
    $faviconIco = is_file(public_path('favicon.ico'));
    $appleIcon = is_file(public_path('apple-touch-icon.png'));
    $logoPng = is_file(public_path('images/cspc-logo.png'));
@endphp
@if ($faviconPng)
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
@elseif ($logoPng)
    <link rel="icon" type="image/png" href="{{ asset('images/cspc-logo.png') }}">
@endif
@if ($faviconIco)
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}">
@endif
@if ($appleIcon)
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
@endif
<meta name="theme-color" content="#1A365D">
