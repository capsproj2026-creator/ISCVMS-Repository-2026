{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/components/portal/avatar.blade.php
Blade view name in PHP: view('components.portal.avatar')
Blade component. Used as <x-portal.avatar> by:
  resources/views/admin/registrations.blade.php
  resources/views/admin/rfid-assignment.blade.php
  resources/views/admin/user-management.blade.php
  resources/views/layouts/app.blade.php
  resources/views/partials/access-logs-table.blade.php
  resources/views/profile/edit.blade.php
  resources/views/user/dashboard.blade.php


How to follow this screen
This is the HTML for view('components.portal.avatar'). It is not a PHP class.
A controller returns this view. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@props([
    'user' => null,
    'size' => 'md',
    'accent' => 'bg-blue-500',
])

@php
    $user ??= auth()->user();
        $initials = strtoupper(
            collect(explode(' ', $user?->displayName() ?? $user?->name ?? 'U'))->filter()->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->join('') ?: 'U'
        );
    $sizeClasses = match ($size) {
        'sm' => 'h-8 w-8 text-xs',
        'lg' => 'h-12 w-12 text-base',
        'xl' => 'h-16 w-16 text-lg',
        default => 'h-10 w-10 text-sm',
    };
    $showPhoto = $user?->hasUploadedProfilePicture() ?? false;
    $uid = 'avatar-'.($user?->id ?? 'guest').'-'.uniqid();
@endphp

<div {{ $attributes->merge(['class' => "{$sizeClasses} relative shrink-0 overflow-hidden rounded-full ring-2 ring-white"]) }}>
    @if ($showPhoto)
        <img
            src="{{ $user->profilePictureUrl() }}"
            alt="{{ $user->displayName() }}"
            class="h-full w-full object-cover"
            loading="lazy"
            onerror="this.classList.add('hidden'); document.getElementById('{{ $uid }}').classList.remove('hidden');"
        >
    @endif
    <div
        id="{{ $uid }}"
        @class([
            'absolute inset-0 flex items-center justify-center text-white',
            $accent,
            'hidden' => $showPhoto,
        ])
    >
        {{ $initials }}
    </div>
</div>
