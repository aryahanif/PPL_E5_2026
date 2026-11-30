@extends('layouts.app')

@section('title', 'Jejak Audit')

@section('content')
    @php
        $actionLabels = [
            'MOM_FINALIZED' => 'MoM difinalkan',
            'CHANGE_REQUEST_DECIDED' => 'Keputusan CR dicatat',
        ];
        $formatSnapshot = fn (?array $snapshot) => collect($snapshot ?? [])
            ->map(fn ($value, $key) => \Illuminate\Support\Str::headline($key).': '.(is_scalar($value) || $value === null
                ? (string) $value
                : json_encode($value, JSON_UNESCAPED_UNICODE)))
            ->implode(', ');
    @endphp

    <div class="hero">
        <div>
            <span class="tag"><i></i> Audit proyek</span>
            <h1>Jejak Audit · {{ $project->name }}</h1>
            <p>Catatan keputusan, perubahan, pelaku, dan request terkait proyek.</p>
        </div>
    </div>

    <form method="GET" action="/projects/{{ $project->projectId }}/audit" class="card">
        <div class="field">
            <label for="entityType">Jenis objek</label>
            <select id="entityType" name="entityType">
                <option value="">Semua objek</option>
                @foreach ($entityTypes as $value => $label)
                    <option value="{{ $value }}" @selected($entityType === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($entityId)
                <input type="hidden" name="entityId" value="{{ $entityId }}">
            @endif
        </div>
        <div class="card-foot">
            <button type="submit" class="primary"><x-icon name="search" size="16" /> Terapkan filter</button>
        </div>
    </form>

    @if ($events->isEmpty())
        <div class="card" style="margin-top:16px"><p class="muted" style="margin:0">Belum ada jejak audit.</p></div>
    @else
        <div class="table-card" style="margin-top:16px">
            <table>
                <thead>
                    <tr>
                        <th>Waktu (WIB)</th>
                        <th>Pelaku</th>
                        <th>Aksi</th>
                        <th>Objek</th>
                        <th>Sebelum → Sesudah</th>
                        <th>Catatan</th>
                        <th>Request ID</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($events as $event)
                        @php
                            $actor = $people->get($event->actor_account_id);
                            $mom = $event->entity_type === 'MOM' ? $moms->get($event->entity_id) : null;
                            $changeRequest = $event->entity_type === 'CHANGE_REQUEST' ? $changeRequests->get($event->entity_id) : null;
                        @endphp
                        <tr>
                            <td>{{ $event->occurred_at->timezone(config('e5.display_timezone'))->format('d M Y H:i') }}</td>
                            <td>
                                <strong>{{ $actor?->displayName ?? $event->actor_account_id }}</strong>
                                <div class="sub">{{ $event->actor_role }}</div>
                            </td>
                            <td>{{ $actionLabels[$event->action] ?? $event->action }}</td>
                            <td>
                                @if ($event->entity_type === 'MOM')
                                    <a href="/moms/{{ $event->entity_id }}">{{ $mom?->meeting?->title ?? 'MoM · '.substr($event->entity_id, 0, 8) }}</a>
                                @elseif ($event->entity_type === 'CHANGE_REQUEST')
                                    <a href="/change-requests/{{ $event->entity_id }}">CR · {{ \Illuminate\Support\Str::limit($changeRequest?->change_description ?? $event->entity_id, 40) }}</a>
                                @else
                                    {{ $event->entity_type }} · {{ $event->entity_id }}
                                @endif
                            </td>
                            <td>
                                {{ $formatSnapshot($event->before) ?: '—' }}
                                <div class="sub">→ {{ $formatSnapshot($event->after) ?: '—' }}</div>
                            </td>
                            <td>{{ $event->reason ?? '—' }}</td>
                            <td class="mono">{{ $event->request_id ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($events->hasPages())
            <nav class="actions" aria-label="Navigasi jejak audit" style="justify-content:space-between; margin-top:16px">
                @if ($events->previousPageUrl())
                    <a class="badge" href="{{ $events->previousPageUrl() }}">← Lebih baru</a>
                @else
                    <span></span>
                @endif
                @if ($events->nextPageUrl())
                    <a class="badge" href="{{ $events->nextPageUrl() }}">Lebih lama →</a>
                @endif
            </nav>
        @endif
    @endif
@endsection
