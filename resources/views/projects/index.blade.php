@extends('layouts.app')

@section('title', 'Proyek')

@section('content')
    @php
        $tz = config('e5.display_timezone');
        $url = fn (string $s) => '/projects'.(($query = http_build_query(array_filter(['status' => $s, 'q' => $search], fn ($v) => $v !== ''))) ? '?'.$query : '');
        $tabs = ['' => 'Semua', 'active' => 'Aktif', 'inactive' => 'Belum aktif'];
    @endphp

    <div class="page-head">
        <div>
            <h1>Proyek</h1>
            <p class="muted">Pantau proyek tempat Anda menjadi anggota.</p>
        </div>
    </div>

    <div class="card-head" style="flex-wrap:wrap">
        <nav class="tabs" aria-label="Filter status proyek">
            @foreach ($tabs as $value => $label)
                <a href="{{ $url($value) }}" @class(['active' => ($status ?? '') === $value])>{{ $label }} <span class="count">{{ $counts[$value] }}</span></a>
            @endforeach
        </nav>
        <form method="GET" action="/projects" class="actions" role="search">
            @if ($status)
                <input type="hidden" name="status" value="{{ $status }}">
            @endif
            <div class="input">
                <x-icon name="search" size="16" />
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama atau ID proyek" aria-label="Cari nama atau ID proyek">
            </div>
            <button type="submit">Cari</button>
        </form>
    </div>

    @if ($inactiveUnavailable && $status !== 'active')
        <p class="sub" style="margin:0 0 12px"><x-icon name="info" size="14" /> Data proyek belum aktif dari D-1 tidak tersedia</p>
    @endif

    @if ($items->isEmpty())
        <div class="card empty">
            <span class="ring"><x-icon name="folder" size="24" /></span>
            @if ($search !== '')
                <h2>Tidak ada proyek yang cocok</h2>
                <p class="muted">Tidak ada nama atau ID proyek yang memuat "{{ $search }}".</p>
            @elseif ($status === 'inactive' && $inactiveUnavailable)
                <h2>Daftar tidak dapat dimuat</h2>
                <p class="muted">Coba muat ulang halaman beberapa saat lagi.</p>
            @elseif ($status === 'inactive')
                <h2>Tidak ada proyek belum aktif</h2>
                <p class="muted">Semua proyek Anda sudah aktif di D-1.</p>
            @elseif ($status === 'active')
                <h2>Tidak ada proyek aktif</h2>
                <p class="muted">Tidak ada proyek aktif untuk akun ini.</p>
            @else
                <h2>Belum ada proyek</h2>
                <p class="muted">Akun ini belum menjadi anggota proyek mana pun.</p>
            @endif
        </div>
    @else
        <div class="table-card">
            <table class="stacked">
                <thead>
                    <tr><th>Proyek</th><th>Status D-1</th><th>Indikator</th><th>Rapat berikutnya (WIB)</th><th>Anggota</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($items as $item)
                        @php
                            $team = $members[$item->projectId];
                            $next = $nextMeetings[$item->projectId] ?? null;
                            $reading = $indicators[$item->projectId] ?? null;
                        @endphp
                        <tr class="row-link">
                            <td>
                                <strong>{{ $item->name }}</strong>
                                <div class="sub"><span class="mono" title="{{ $item->projectId }}">…{{ substr($item->projectId, -12) }}</span> · D-1 ({{ config('e5.modes.d1') }})</div>
                            </td>
                            <td data-label="Status D-1"><x-project-status :project="$item" /></td>
                            <td data-label="Indikator">
                                @if ($reading)
                                    <x-indicator-badge :reading="$reading" />
                                @else
                                    —
                                @endif
                            </td>
                            <td data-label="Rapat berikutnya (WIB)">{{ $next ? $next->scheduled_at->timezone($tz)->locale('id')->translatedFormat('d M Y H:i') : '—' }}</td>
                            <td data-label="Anggota">
                                @if ($team->isEmpty())
                                    —
                                @else
                                    <div class="stack-avatars">
                                        @foreach ($team->take(4) as $person)
                                            <x-avatar :name="$person->displayName" size="28" />
                                        @endforeach
                                        @if ($team->count() > 4)
                                            <span class="more">+{{ $team->count() - 4 }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td><a class="stretched" href="/projects/{{ $item->projectId }}" aria-label="Lihat {{ $item->name }}" style="white-space:nowrap">Lihat &rarr;</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection
