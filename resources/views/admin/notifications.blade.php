{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/admin/notifications.blade.php
Blade view name in PHP: view('admin.notifications')
No view() or @include caller was found. The view name may be dynamic, or this file is used only through @extends.
Layout this view extends (@extends): layouts.admin
Partials included by this view:
  partials.shell.page-header  →  resources/views/partials/shell/page-header.blade.php
  partials.notifications.inbox  →  resources/views/partials/notifications/inbox.blade.php
  partials.notifications.mark-read-script  →  resources/views/partials/notifications/mark-read-script.blade.php


How to follow this screen
This is the HTML for view('admin.notifications'). It is not a PHP class.
A controller returns this view. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.admin')

@section('title', 'Notifications')

@section('content')
    @include('partials.shell.page-header', [
        'title' => 'Notifications',
        'subtitle' => 'New registrations, overnight requests, and sanction updates',
    ])

    @include('partials.notifications.inbox')
@endsection

@push('scripts')
    @include('partials.notifications.mark-read-script')
@endpush
