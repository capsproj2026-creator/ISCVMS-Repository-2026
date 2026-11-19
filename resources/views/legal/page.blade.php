{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/legal/page.blade.php
Blade view name in PHP: view('legal.page')
Opened or included by:
  app/Http/Controllers/LegalPageController.php
Layout this view extends (@extends): layouts.guest


How to follow this screen
This is the HTML for view('legal.page'). It is not a PHP class.
Opened by app/Http/Controllers/LegalPageController.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.guest')

@section('title', $title.' - Smart Campus VMS')

@section('use_campus_bg', '1')

@section('guest_align', 'start')

@section('card_width')
    max-w-2xl
@endsection

@section('content')
    <article class="guest-card w-full overflow-hidden rounded-2xl border border-white/30 bg-white/95 shadow-2xl backdrop-blur-sm">
        <div class="bg-gradient-to-br from-[#1A365D] via-[#122844] to-slate-900 px-6 py-6 text-white sm:px-8">
            <a href="{{ route('home') }}"
               id="legal-back"
               class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-sm font-medium text-white no-underline ring-1 ring-white/20 transition hover:bg-white/20">
                <i data-lucide="arrow-left" class="h-4 w-4"></i>
                Back
            </a>
            <p class="mt-4 text-[11px] font-semibold tracking-[0.14em] text-blue-200 uppercase">Camarines Sur Polytechnic Colleges</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">{{ $title }}</h1>
            <p class="mt-2 text-sm text-blue-100">{{ $intro }}</p>
        </div>
        <div class="space-y-5 px-6 py-6 sm:px-8">
            @foreach ($sections as $section)
                <section>
                    <h2 class="text-sm font-semibold text-gray-900">{{ $section['heading'] }}</h2>
                    @foreach ($section['paragraphs'] as $paragraph)
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $paragraph }}</p>
                    @endforeach
                </section>
            @endforeach
        </div>
    </article>
@endsection

@push('scripts')
<script>
    (function () {
        var link = document.getElementById('legal-back');
        if (!link) return;
        link.addEventListener('click', function (event) {
            try {
                if (!document.referrer) return;
                var previous = new URL(document.referrer);
                if (previous.origin !== location.origin || previous.pathname === location.pathname) return;
                event.preventDefault();
                window.history.back();
            } catch (e) { /* fall through to home */ }
        });
    })();
</script>
@endpush
