{{--
Location : resources/views/vpaf/endorsement-history.blade.php
Blade view name in PHP: view('vpaf.endorsement-history')
--}}
@extends('layouts.vpaf')

@section('title', 'Decision history')

@section('content')
    @include('partials.shell.page-header', [
        'title' => 'Decision history',
        'subtitle' => 'Search and export decided 3rd-offense cases. Open any row to review evidence or reopen.',
    ])

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif

    <form method="GET" action="{{ route('vpaf.endorsements.history') }}" class="mb-4 grid gap-3 rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:grid-cols-2 lg:grid-cols-5">
        <div class="lg:col-span-2">
            <label class="mb-1 block text-xs font-medium text-gray-500" for="q">Search</label>
            <input id="q" type="search" name="q" value="{{ $q }}" placeholder="Name, plate, memo, email"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500" for="status">Decision</label>
            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <option value="all" @selected($status === 'all')>All</option>
                <option value="approved" @selected($status === 'approved')>Approved</option>
                <option value="rejected" @selected($status === 'rejected')>Rejected</option>
            </select>
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500" for="from">From</label>
            <input id="from" type="date" name="from" value="{{ $from }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div>
            <label class="mb-1 block text-xs font-medium text-gray-500" for="to">To</label>
            <input id="to" type="date" name="to" value="{{ $to }}" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
        </div>
        <div class="flex flex-wrap items-end gap-2 sm:col-span-2 lg:col-span-5">
            <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg bg-[var(--cspc-navy)] px-4 py-2 text-sm font-semibold text-white hover:opacity-90">
                <i data-lucide="search" class="h-4 w-4"></i>
                Filter
            </button>
            <a href="{{ route('vpaf.endorsements.history') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">Clear</a>
            <a href="{{ route('vpaf.endorsements.export', request()->query()) }}"
               class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                <i data-lucide="download" class="h-4 w-4"></i>
                Export CSV
            </a>
            <a href="{{ route('vpaf.endorsements') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                Pending queue
            </a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-gray-200 bg-gray-50 text-gray-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Person</th>
                    <th class="px-4 py-3 font-medium">Plate</th>
                    <th class="px-4 py-3 font-medium">Decision</th>
                    <th class="px-4 py-3 font-medium">Memo / note</th>
                    <th class="px-4 py-3 font-medium">Decided</th>
                    <th class="px-4 py-3 font-medium"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($endorsements as $endorsement)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 font-medium text-gray-900">{{ $endorsement->user?->displayName() ?? 'Unknown' }}</td>
                        <td class="px-4 py-3"><code>{{ $endorsement->plate_number ?: '—' }}</code></td>
                        <td class="px-4 py-3">{{ $endorsement->statusLabel() }}</td>
                        <td class="max-w-[16rem] truncate px-4 py-3 text-gray-600">{{ $endorsement->vpaf_remarks ?: '—' }}</td>
                        <td class="px-4 py-3 text-gray-600">{{ ph_datetime($endorsement->closed_at, 'M j, Y g:i A') }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('vpaf.endorsements.show', $endorsement->id) }}" class="font-semibold text-blue-700 hover:underline">Open</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-12 text-center text-gray-500">No decided cases match these filters.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($endorsements->hasPages())
        <div class="mt-4 rounded-xl border border-gray-200 bg-white px-4 py-3">{{ $endorsements->links() }}</div>
    @endif
@endsection
