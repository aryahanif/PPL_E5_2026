@props(['name', 'size' => 32])

{{-- Initials on a colour picked from the name, so the same person always gets the same colour.
     Muted pairs [background, text]: soft tint with dark initials of the same hue (contrast >= 6.3:1, WCAG AA). --}}
@php
    $palette = [
        ['#dbeafe', '#1e3a8a'], // blue
        ['#cffafe', '#155e75'], // cyan
        ['#dcfce7', '#166534'], // green
        ['#fef3c7', '#92400e'], // amber
        ['#ffe4e6', '#9f1239'], // rose
        ['#e2e8f0', '#334155'], // slate
    ];
    [$background, $colour] = $palette[crc32($name) % count($palette)];
    $initials = collect(preg_split('/\s+/', trim($name)))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
@endphp

<span {{ $attributes->merge(['class' => 'avatar']) }} title="{{ $name }}"
      style="--size: {{ $size }}px; background: {{ $background }}; color: {{ $colour }}">{{ mb_strtoupper($initials) }}</span>
