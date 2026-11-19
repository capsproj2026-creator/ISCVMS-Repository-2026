{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/components/auth/input.blade.php
Blade view name in PHP: view('components.auth.input')
Blade component. Used as <x-auth.input> by:
  resources/views/admin/create-guard.blade.php
  resources/views/admin/create-vpaf.blade.php
  resources/views/auth/forgot-password.blade.php
  resources/views/auth/login.blade.php
  resources/views/auth/register.blade.php
  resources/views/auth/resend-verification.blade.php
  resources/views/auth/reset-password.blade.php
  resources/views/profile/edit.blade.php
  resources/views/partials/admin/settings-guard.blade.php
  resources/views/partials/admin/settings-vpaf.blade.php


How to follow this screen
This is the HTML for view('components.auth.input'). It is not a PHP class.
A controller returns this view. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@props([
    'label',
    'name',
    'type' => 'text',
    'required' => false,
    'placeholder' => '',
    'value' => '',
])

@php
    $isTextbox = in_array(strtolower((string) $type), ['text', 'search', 'email', 'tel', 'url', 'number'], true);
@endphp

<div {{ $attributes->merge(['class' => 'w-full min-w-0']) }}>
    <label for="{{ $name }}" class="mb-1.5 block text-sm font-medium text-gray-700">
        {{ $label }}
        @if ($required)
            <span class="text-red-500">*</span>
        @endif
    </label>
    <div @class(['relative' => $isTextbox])>
        <input
            type="{{ $type }}"
            name="{{ $name }}"
            id="{{ $name }}"
            value="{{ old($name, $value) }}"
            @if($required) required @endif
            placeholder="{{ $placeholder }}"
            @class([
                'w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20',
                'pr-10' => $isTextbox,
                'border-red-500 focus:border-red-500 focus:ring-red-500/20' => $errors->has($name),
            ])
        >
    </div>
    @error($name)
        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
    @enderror
</div>
