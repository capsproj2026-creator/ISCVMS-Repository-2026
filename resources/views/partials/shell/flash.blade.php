{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/partials/shell/flash.blade.php
Blade view name in PHP: view('partials.shell.flash')
Opened or included by:
  resources/views/cameras/clips.blade.php
  resources/views/guard/gate-monitor.blade.php
  resources/views/partials/shell/page-header.blade.php


How to follow this screen
This is the HTML for view('partials.shell.flash'). It is not a PHP class.
Opened by resources/views/cameras/clips.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@if (session('success'))
    <div class="mb-4 flex gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
        <i data-lucide="circle-check" class="h-4 w-4 shrink-0"></i>
        {{ session('success') }}
    </div>
@endif
@if (session('error'))
    <div class="mb-4 flex gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
        <i data-lucide="circle-alert" class="h-4 w-4 shrink-0"></i>
        {{ session('error') }}
    </div>
@endif
