{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/guard/access-logs.blade.php
Blade view name in PHP: view('guard.access-logs')
No view() or @include caller was found. The view name may be dynamic, or this file is used only through @extends.
Layout this view extends (@extends): layouts.guard
Partials included by this view:
  partials.access-logs-page  →  resources/views/partials/access-logs-page.blade.php


How to follow this screen
This is the HTML for view('guard.access-logs'). It is not a PHP class.
A controller returns this view. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.guard')

@section('title', 'Access Logs')

@section('content')
    @include('partials.access-logs-page')
@endsection
