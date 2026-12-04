{{--
Reusable previous-violations dropdown for VPAF case views.
Expects: $citations (collection of ViolationLog)
--}}
@php
    $citationCount = $citations->count();
@endphp

@if ($citationCount > 0)
    <details class="overflow-hidden rounded-lg border border-gray-200 bg-gray-50 group" {{ ! empty($open) ? 'open' : '' }}>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-4 py-3 text-sm font-medium text-gray-800 select-none hover:bg-gray-100/80 [&::-webkit-details-marker]:hidden">
            <span class="inline-flex items-center gap-2">
                <i data-lucide="chevron-right" class="h-4 w-4 text-gray-500 transition-transform group-open:rotate-90"></i>
                Previous violations
                <span class="rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-gray-600 ring-1 ring-gray-200">{{ $citationCount }}</span>
            </span>
            <span class="text-xs font-normal text-gray-500">Click to expand</span>
        </summary>
        <ol class="space-y-3 border-t border-gray-200 px-4 py-3">
            @foreach ($citations as $i => $citation)
                <li class="rounded-lg border border-gray-200 bg-white px-3 py-3">
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900">
                            <strong>{{ $i + 1 }}.</strong> {{ $citation->typeLabel() ?: ($citation->violation_type ?: 'Violation') }}
                        </p>
                        <p class="mt-0.5 text-xs text-gray-500">
                            {{ ph_datetime($citation->created_at, 'M j, Y g:i A') }}
                            @if ($citation->plate_number)
                                · <code class="text-gray-700">{{ $citation->plate_number }}</code>
                            @endif
                        </p>
                    </div>
                    <div class="mt-2">
                        <x-violation.evidence-panel :log="$citation" route-name="vpaf.violations.evidence" compact />
                    </div>
                </li>
            @endforeach
        </ol>
    </details>
@else
    <p class="text-xs italic text-gray-400">No prior citations found for this person.</p>
@endif
