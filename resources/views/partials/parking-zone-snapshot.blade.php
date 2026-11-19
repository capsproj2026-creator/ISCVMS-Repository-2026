{{--
FILE MAP — where this file lives and which classes it connects to
Location : resources/views/partials/parking-zone-snapshot.blade.php
Blade view name in PHP: view('partials.parking-zone-snapshot')
Opened or included by:
  resources/views/admin/parking-layout.blade.php
  resources/views/partials/parking-management.blade.php


How to follow this screen
This is the HTML for view('partials.parking-zone-snapshot'). It is not a PHP class.
Opened by resources/views/admin/parking-layout.blade.php. The variables used below are the ones that controller passes in.
The @extends line is the shared layout. @include lines pull in smaller partials.
--}}
@php
    $snapshot = $snapshot ?? null;
    $compact = ! empty($compact);
@endphp
@if (is_array($snapshot) && ! empty($snapshot['path']))
    <figure @class(['parking-zone-snapshot', 'parking-zone-snapshot--compact' => $compact])>
        <img
            src="{{ asset($snapshot['path']) }}"
            alt="{{ $snapshot['label'] }} parking snapshot"
            width="767"
            height="1024"
        >
        <figcaption>
            <span class="parking-zone-snapshot__title">{{ $snapshot['label'] }}@if (! empty($snapshot['bays'])) · bays {{ $snapshot['bays'] }}@endif</span>
            <span @class([
                'parking-zone-snapshot__badge',
                'parking-zone-snapshot__badge--ready' => ! empty($snapshot['calibrated']),
                'parking-zone-snapshot__badge--pending' => empty($snapshot['calibrated']),
            ])>
                {{ ! empty($snapshot['calibrated']) ? 'Calibrated' : 'Needs calibration' }}
            </span>
        </figcaption>
    </figure>
@endif
