{{--
Location : resources/views/vpaf/endorsement-show.blade.php
Blade view name in PHP: view('vpaf.endorsement-show')
--}}
@extends('layouts.vpaf')

@section('title', 'Case detail')

@section('content')
    @php
        $owner = $endorsement->user;
        $ownerName = $owner?->displayName() ?? 'Unknown';
        $isPending = $endorsement->status === \App\Models\SanctionEndorsement::STATUS_PENDING_VPAF;
        $isDecided = in_array($endorsement->status, [
            \App\Models\SanctionEndorsement::STATUS_APPROVED,
            \App\Models\SanctionEndorsement::STATUS_REJECTED,
        ], true);
    @endphp

    @include('partials.shell.page-header', [
        'title' => $ownerName,
        'subtitle' => '3rd-offense case · '.$endorsement->sanctionLabel(),
    ])

    @if (session('success'))
        <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('vpaf.endorsements') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
            <i data-lucide="arrow-left" class="h-4 w-4"></i>
            Pending
        </a>
        <a href="{{ route('vpaf.endorsements.history') }}" class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50">
            <i data-lucide="archive" class="h-4 w-4"></i>
            History
        </a>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <section class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm lg:col-span-1">
            <h2 class="text-sm font-semibold text-gray-900">Person</h2>
            <dl class="mt-3 space-y-2 text-sm text-gray-700">
                <div>
                    <dt class="text-xs text-gray-500">Name</dt>
                    <dd class="font-medium text-gray-900">{{ $ownerName }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Email</dt>
                    <dd>{{ $owner?->email ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">ID number</dt>
                    <dd>{{ $owner?->id_number ?: '—' }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Department</dt>
                    <dd>{{ $owner?->department?->departmentname ?? ($owner?->department_code ?: '—') }}</dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Plate</dt>
                    <dd><code class="text-gray-900">{{ $endorsement->plate_number ?: ($owner?->plate_number ?: '—') }}</code></dd>
                </div>
                <div>
                    <dt class="text-xs text-gray-500">Citations on record</dt>
                    <dd>{{ (int) ($owner->strike_count ?? $citations->count()) }}</dd>
                </div>
            </dl>

            <div class="mt-4 border-t border-gray-100 pt-4 text-sm">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Case status</p>
                <p class="mt-1 font-medium text-gray-900">{{ $endorsement->statusLabel() }}</p>
                <p class="mt-2 text-xs text-gray-500">Endorsed {{ ph_datetime($endorsement->created_at, 'M j, Y g:i A') }}</p>
                @if ($endorsement->gsu_reviewed_at)
                    <p class="mt-1 text-xs text-gray-500">
                        GSU: {{ $reviewers[(int) $endorsement->gsu_reviewed_by] ?? 'Admin' }},
                        {{ ph_datetime($endorsement->gsu_reviewed_at, 'M j, Y g:i A') }}
                    </p>
                @endif
                @if ($endorsement->gsu_remarks)
                    <p class="mt-2 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-700">{{ $endorsement->gsu_remarks }}</p>
                @endif
                @if ($endorsement->vpaf_reviewed_at)
                    <p class="mt-2 text-xs text-gray-500">
                        VPAF: {{ $reviewers[(int) $endorsement->vpaf_reviewed_by] ?? 'VPAF' }},
                        {{ ph_datetime($endorsement->vpaf_reviewed_at, 'M j, Y g:i A') }}
                    </p>
                @endif
                @if ($endorsement->vpaf_remarks)
                    <p class="mt-2 rounded-lg bg-blue-50 px-3 py-2 text-xs text-blue-800">{{ $endorsement->vpaf_remarks }}</p>
                @endif
            </div>
        </section>

        <section class="space-y-4 lg:col-span-2">
            <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                <h2 class="text-sm font-semibold text-gray-900">Citations &amp; evidence</h2>
                <div class="mt-3">
                    @include('partials.vpaf.citations-dropdown', ['citations' => $citations, 'open' => true])
                </div>
            </div>

            @if ($isPending)
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Your decision</h2>
                    <p class="mt-1 text-xs text-gray-500">Reject keeps the citation and does not revoke privileges. A note is required for either decision.</p>
                    <form method="POST" action="{{ route('vpaf.endorsements.decide', $endorsement->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500" for="note">Note <span class="text-red-600">*</span></label>
                            <input id="note" type="text" name="note" maxlength="500" value="{{ old('note') }}" required
                                   placeholder="Required note for this decision"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm @error('note') border-red-400 @enderror">
                            @error('note')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <button
                                type="submit"
                                name="decision"
                                value="approve"
                                data-confirm="Approve this endorsement for {{ $ownerName }}? Parking privileges will be revoked."
                                data-confirm-title="Approve endorsement"
                                data-confirm-action="Approve"
                                data-confirm-tone="success"
                                class="inline-flex items-center justify-center rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700"
                            >Approve (revoke)</button>
                            <button
                                type="submit"
                                name="decision"
                                value="reject"
                                data-confirm="Reject this endorsement for {{ $ownerName }}? The citation stays on record and no sanction is applied."
                                data-confirm-title="Reject endorsement"
                                data-confirm-action="Reject"
                                data-confirm-tone="danger"
                                class="inline-flex items-center justify-center rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700"
                            >Reject</button>
                        </div>
                    </form>
                </div>
            @elseif ($isDecided)
                <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-semibold text-gray-900">Reopen for another review</h2>
                    <p class="mt-1 text-xs text-gray-500">Moves this case back to pending. If it was approved, the linked revocation is lifted.</p>
                    <form method="POST" action="{{ route('vpaf.endorsements.reopen', $endorsement->id) }}" class="mt-4 space-y-3">
                        @csrf
                        <div>
                            <label class="mb-1 block text-xs font-medium text-gray-500" for="reopen-note">Reason (optional)</label>
                            <input id="reopen-note" type="text" name="note" maxlength="500" placeholder="Why this case is being reopened"
                                   class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <button
                            type="submit"
                            data-confirm="Reopen this case for {{ $ownerName }} and move it back to pending?"
                            data-confirm-title="Reopen case"
                            data-confirm-action="Reopen"
                            data-confirm-tone="warning"
                            class="inline-flex items-center justify-center rounded-lg border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-semibold text-amber-800 hover:bg-amber-100"
                        >Reopen case</button>
                    </form>
                </div>
            @endif
        </section>
    </div>
@endsection
