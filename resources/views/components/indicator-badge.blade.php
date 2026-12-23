@props(['reading'])

{{-- BL-12 result of one project. A source that could not be read gives "Belum lengkap", never a guess. --}}
@if (isset($reading->sources['target']['error']) || isset($reading->sources['actual']['error']))
    <span class="badge warning"><i></i>Belum lengkap</span>
@else
    <x-status-badge :value="$reading->indicator?->value ?? '—'" />
@endif
