{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/admin/parking.blade.php
Blade view name in PHP: view('admin.parking')
No view() or @include caller was found. The view name may be dynamic, or this file is used only through @extends.
Layout this view extends (@extends): layouts.portal
Partials included by this view:
  partials.parking-management  →  resources/views/partials/parking-management.blade.php


How to follow this screen
This is the HTML for view('admin.parking'). It is not a PHP class.
A controller returns this view. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.portal')
@section('title', 'Parking Management')
@section('content')
    @include('partials.parking-management')
@endsection
