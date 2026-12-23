{{-- BL-12 panel: result, E-3 target and E-4 progress with their source and time. Needs $reading. --}}
@php
    $percent = fn (float $value) => rtrim(rtrim(number_format($value, 1), '0'), '.').'%';
    $time = fn (string $at) => \Illuminate\Support\Carbon::parse($at)->timezone(config('e5.display_timezone'))->locale('id')->translatedFormat('d M Y H:i').' WIB';
    $target = $reading->sources['target'];
    $actual = $reading->sources['actual'];
@endphp

<div class="card">
    <div class="card-head">
        <h2>Indikator</h2>
        <x-indicator-badge :reading="$reading" />
    </div>
    <p class="muted" style="margin:0 0 14px">
        @if ($reading->indicator)
            progres {{ $percent($reading->actualProgress) }} dari target {{ $percent($reading->targetProgress) }}
        @elseif (isset($target['error']) || isset($actual['error']))
            data sumber belum lengkap
        @else
            belum ada target atau tugas
        @endif
    </p>
    <dl class="kv">
        <div>
            <dt>Target</dt>
            <dd>
                @if (isset($target['error']))
                    Target E-3 tidak tersedia ({{ $target['error']['status'] }}) · mode {{ $target['mode'] }}
                @else
                    Target: E-3 ({{ $target['mode'] }}) · {{ $reading->targetProgress === null ? 'belum tersedia' : $percent($reading->targetProgress) }}
                @endif
                <div class="sub">diperbarui {{ $time($target['fetchedAt']) }}</div>
            </dd>
        </div>
        <div>
            <dt>Progres</dt>
            <dd>
                @if (isset($actual['error']))
                    Progres E-4 tidak tersedia ({{ $actual['error']['status'] }}) · mode {{ $actual['mode'] }}
                @else
                    Progres: E-4 ({{ $actual['mode'] }}) · {{ $reading->actualProgress === null ? 'belum tersedia' : $percent($reading->actualProgress) }}
                @endif
                <div class="sub">diperbarui {{ $time($actual['fetchedAt']) }}</div>
            </dd>
        </div>
    </dl>
</div>
