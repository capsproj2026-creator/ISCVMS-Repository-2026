{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/vpaf/endorsements.blade.php
Blade view name in PHP: view('vpaf.endorsements')
Opened or included by:
  app/Http/Controllers/Vpaf/EndorsementController.php
Layout this view extends (@extends): layouts.vpaf
--}}
@extends('layouts.vpaf')

@section('title', 'Endorsements')

@section('content')
    @include('partials.shell.page-header', [
        'title' => 'Pending endorsements',
        'subtitle' => 'Open a case to review citations, evidence, and decide.',
    ])

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('vpaf.endorsements.history') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
            <i data-lucide="archive" class="h-4 w-4"></i>
            Decision history
        </a>
    </div>

    <div class="space-y-4">
        @forelse ($pending as $endorsement)
            @php
                $owner = $endorsement->user;
                $ownerCitations = $citations->get((int) $endorsement->user_id, collect());
                $citationCount = $ownerCitations->count();
                $ownerName = $owner?->displayName() ?? 'Unknown';
            @endphp
            <article class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-semibold text-gray-900">{{ $ownerName }}</h2>
                        <p class="mt-1 text-sm text-gray-600">{{ $endorsement->sanctionLabel() }} · {{ $endorsement->plate_number }}</p>
                        <p class="mt-2 text-sm text-gray-700">{{ $endorsement->gsu_remarks ?: 'GSU endorsed this third offense for your decision.' }}</p>
                        <p class="mt-1 text-xs text-gray-500">{{ $citationCount }} citation(s) on record · Endorsed {{ ph_datetime($endorsement->created_at, 'M j, Y g:i A') }}</p>
                    </div>
                    <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-xs font-semibold text-amber-700">Waiting for VPAF</span>
                </div>

                <div class="mt-4">
                    @include('partials.vpaf.citations-dropdown', ['citations' => $ownerCitations])
                </div>

                <div class="mt-4 border-t border-gray-100 pt-4">
                    <a href="{{ route('vpaf.endorsements.show', $endorsement->id) }}"
                       class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--cspc-navy)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">
                        <i data-lucide="file-search" class="h-4 w-4"></i>
                        Open case &amp; decide
                    </a>
                </div>
            </article>
        @empty
            <div class="rounded-xl border border-gray-200 bg-white px-6 py-12 text-center text-sm text-gray-500">
                Nothing is waiting for your decision.
            </div>
        @endforelse
    </div>
@endsection
