{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/visitors/history.blade.php
Blade view name in PHP: view('visitors.history')
Opened or included by:
  app/Http/Controllers/VisitorController.php
Layout this view extends (@extends): layouts.portal
Partials included by this view:
  partials.shell.page-header  →  resources/views/partials/shell/page-header.blade.php


How to follow this screen
This is the HTML for view('visitors.history'). It is not a PHP class.
Opened by app/Http/Controllers/VisitorController.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@extends('layouts.portal')

@section('title', 'Visitor History')

@section('content')
    @php
        $queryParams = array_filter([
            'search' => $search !== '' ? $search : null,
            'from' => $from !== '' ? $from : null,
            'to' => $to !== '' ? $to : null,
        ], fn ($value) => $value !== null);
        $hasFilters = $hasFilters ?? ($search !== '' || $from !== '' || $to !== '');
        $todayCount = $todayCount ?? 0;
        $deliveryCount = $deliveryCount ?? 0;
        $qrCount = $qrCount ?? 0;
    @endphp

    @include('partials.shell.page-header', [
        'title' => 'Visitor History',
        'subtitle' => 'Completed visits after exit or RFID return',
    ])

    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route($routePrefix.'.visitors.active') }}"
                class="rounded-full bg-white px-3 py-1.5 text-sm font-semibold text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50">
                Active visitors
            </a>
            <span class="rounded-full bg-gray-900 px-3 py-1.5 text-sm font-semibold text-white">History</span>
        </div>
        <p class="text-sm text-gray-500">
            <span class="font-semibold text-gray-800">{{ number_format($total) }}</span> completed
            · <span class="font-semibold text-gray-800">{{ number_format($todayCount) }}</span> today
            · <span class="font-semibold text-gray-800">{{ number_format($qrCount) }}</span> QR
            · <span class="font-semibold text-gray-800">{{ number_format($deliveryCount) }}</span> delivery
        </p>
    </div>

    <form method="GET" class="mb-5 rounded-xl border border-gray-200 bg-white p-4 shadow-sm">
        <div class="grid grid-cols-1 gap-3 lg:grid-cols-12 lg:items-end">
            <div class="lg:col-span-5">
                <label for="history-search" class="mb-1.5 block text-xs font-medium text-gray-600">Search</label>
                <div class="relative">
                    <i data-lucide="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"></i>
                    <input id="history-search" type="search" name="search" value="{{ $search }}"
                        placeholder="Name, plate, purpose, office, RFID, ref code"
                        class="w-full rounded-xl border border-gray-200 bg-white py-2.5 pl-11 pr-4 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
                </div>
            </div>
            <div class="lg:col-span-2">
                <label for="history-from" class="mb-1.5 block text-xs font-medium text-gray-600">From</label>
                <input id="history-from" type="date" name="from" value="{{ $from }}"
                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>
            <div class="lg:col-span-2">
                <label for="history-to" class="mb-1.5 block text-xs font-medium text-gray-600">To</label>
                <input id="history-to" type="date" name="to" value="{{ $to }}"
                    class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2.5 text-sm text-gray-900 shadow-sm focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-500/20">
            </div>
            <div class="flex flex-wrap gap-2 lg:col-span-3 lg:justify-end">
                <button type="submit" class="inline-flex flex-1 items-center justify-center gap-2 rounded-xl bg-gray-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-gray-800 lg:flex-none">
                    <i data-lucide="filter" class="h-4 w-4"></i>
                    Apply
                </button>
                <a href="{{ route($routePrefix.'.visitors.history') }}"
                    class="inline-flex flex-1 items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 lg:flex-none">
                    Clear
                </a>
            </div>
        </div>
        @if ($hasFilters)
            <p class="mt-3 text-xs text-gray-500">
                Showing filtered results
                @if ($search !== '')
                    for “{{ $search }}”
                @endif
                @if ($from !== '' || $to !== '')
                    · {{ $from !== '' ? $from : '…' }} to {{ $to !== '' ? $to : '…' }}
                @endif
            </p>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[68rem] table-fixed border-collapse text-left text-sm">
                <colgroup>
                    <col class="w-[18%]">
                    <col class="w-[10%]">
                    <col class="w-[14%]">
                    <col class="w-[14%]">
                    <col class="w-[9%]">
                    <col class="w-[13%]">
                    <col class="w-[12%]">
                    <col class="w-[10%]">
                </colgroup>
                <thead>
                    <tr class="border-b border-gray-100 bg-gray-50 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                        <th class="px-4 py-3">Visitor</th>
                        <th class="px-3 py-3">Plate</th>
                        <th class="px-3 py-3">Time in</th>
                        <th class="px-3 py-3">Time out</th>
                        <th class="px-3 py-3">Duration</th>
                        <th class="px-3 py-3">Purpose</th>
                        <th class="px-3 py-3">Office</th>
                        <th class="px-4 py-3">RFID</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($visitors as $v)
                        <tr class="align-middle hover:bg-gray-50/60">
                            <td class="min-w-0 px-4 py-3">
                                <p class="truncate font-semibold text-gray-900" title="{{ $v->displayName() }}">{{ $v->displayName() }}</p>
                                @if ($v->contact_number)
                                    <p class="truncate text-xs text-gray-500">{{ $v->contact_number }}</p>
                                @endif
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if ($v->isDelivery())
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-amber-800">Delivery</span>
                                    @elseif ($v->isSelfPreRegistered())
                                        <span class="inline-flex rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-indigo-700">QR code</span>
                                    @else
                                        <span class="inline-flex rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-slate-600">Gate</span>
                                    @endif
                                    @if ($v->confirmation_code)
                                        <span class="font-mono text-[10px] text-gray-400">{{ $v->confirmation_code }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="px-3 py-3 font-medium text-gray-800">{{ $v->plate_number ?: '—' }}</td>
                            <td class="whitespace-nowrap px-3 py-3 text-gray-600">
                                {{ $v->time_in ? $v->time_in->format('M j, g:i A') : '—' }}
                            </td>
                            <td class="whitespace-nowrap px-3 py-3 text-gray-600">
                                {{ $v->time_out ? $v->time_out->format('M j, g:i A') : '—' }}
                            </td>
                            <td class="px-3 py-3">
                                <span class="inline-flex rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-800">{{ $v->durationLabel() }}</span>
                            </td>
                            <td class="min-w-0 px-3 py-3">
                                <p class="truncate text-gray-600" title="{{ $v->purpose }}">{{ $v->purpose ?: '—' }}</p>
                            </td>
                            <td class="min-w-0 px-3 py-3">
                                <p class="truncate text-gray-600" title="{{ $v->office_to_visit }}">{{ $v->office_to_visit ?: '—' }}</p>
                            </td>
                            <td class="px-4 py-3">
                                @if ($v->rfid_uid)
                                    <span class="font-mono text-xs font-semibold text-gray-800">{{ $v->rfid_uid }}</span>
                                @else
                                    <span class="text-xs text-gray-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-6 py-16 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500">
                                    <i data-lucide="history" class="h-5 w-5"></i>
                                </div>
                                <p class="mt-4 text-sm font-semibold text-gray-900">No completed visits yet</p>
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $hasFilters ? 'Try clearing the search or date range.' : 'Finished visits will show up here after exit or RFID return.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($total > 0)
            <div class="flex flex-col gap-3 border-t border-gray-100 px-4 py-3 text-sm text-gray-600 sm:flex-row sm:items-center sm:justify-between">
                <span>
                    Page {{ $page }} of {{ $lastPage }}
                    · {{ number_format($total) }} total
                </span>
                <div class="flex gap-2">
                    @if ($page > 1)
                        <a href="{{ route($routePrefix.'.visitors.history', array_merge($queryParams, ['page' => $page - 1])) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">
                            <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            Prev
                        </a>
                    @endif
                    @if ($page < $lastPage)
                        <a href="{{ route($routePrefix.'.visitors.history', array_merge($queryParams, ['page' => $page + 1])) }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 font-medium text-gray-700 hover:bg-gray-50">
                            Next
                            <i data-lucide="chevron-right" class="h-4 w-4"></i>
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </div>
@endsection
