{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/user/registration-resubmit.blade.php
Blade view name in PHP: view('user.registration-resubmit')
Opened or included by:
  app/Http/Controllers/User/RegistrationResubmitController.php
Layout this view extends (@extends): layouts.user
Partials included by this view:
  partials.shell.page-header  →  resources/views/partials/shell/page-header.blade.php


How to follow this screen
This is the HTML for view('user.registration-resubmit'). It is not a PHP class.
Opened by app/Http/Controllers/User/RegistrationResubmitController.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.user')

@section('title', 'Fix Registration Documents')

@section('content')
    @include('partials.shell.page-header', [
        'title' => 'Fix Registration Documents',
        'subtitle' => 'Upload clear copies of your license, OR, CR, and valid ID',
    ])

    <div class="mb-6 rounded-2xl border border-amber-200 bg-amber-50 px-5 py-4 text-sm text-amber-950">
        <p class="font-semibold">Your registration needs correction</p>
        @if ($user->declineCategoryLabel())
            <p class="mt-1">Issue: {{ $user->declineCategoryLabel() }}</p>
        @endif
        @if (filled($user->decline_remarks))
            <p class="mt-1">{{ $user->decline_remarks }}</p>
        @endif
        @if ($user->remedial_expires_at && ! $user->remedialAccessExpired())
            <p class="mt-2 text-xs text-amber-800">
                Temporary gate access until {{ $user->remedial_expires_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}.
            </p>
        @endif
    </div>

    @if ($errors->any())
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('user.registration.resubmit') }}" enctype="multipart/form-data" class="max-w-2xl space-y-5 rounded-2xl border border-gray-200 bg-white p-6 shadow-sm">
        @csrf

        <x-auth.file-input name="driver_license" id="driver_license" label="Driver's License" required accept="image/*" />

        <x-auth.file-input name="lto_or_photo" id="lto_or_photo" label="LTO Official Receipt (OR)" required accept="image/*,application/pdf" />

        <x-auth.file-input name="lto_cr_photo" id="lto_cr_photo" label="LTO Certificate of Registration (CR)" required accept="image/*,application/pdf" />

        <x-auth.file-input name="id_document" id="id_document" label="Valid ID / School ID" required accept="image/*,application/pdf" />

        <div class="flex flex-wrap gap-3 pt-2">
            <button type="submit" class="rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                Submit for Review
            </button>
            <a href="{{ route('user.dashboard') }}" class="rounded-lg border border-gray-200 px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50">
                Back to Dashboard
            </a>
        </div>
    </form>
@endsection
