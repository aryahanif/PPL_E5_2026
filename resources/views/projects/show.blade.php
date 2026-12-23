@extends('layouts.app')

@section('title', 'Detail')

@section('content')
    @php
        $base = '/projects/'.$project->projectId;
        $pm = $members->first(fn ($person) => $person?->role === App\Enums\Role::PM);
    @endphp

    <a class="back" href="/projects">&larr; Proyek</a>

    <section class="hero">
        <div>
            <x-project-status :project="$project" />
            <h1 style="margin-top:10px">{{ $project->name }}</h1>
            <p><span class="mono">{{ $project->projectId }}</span> · Sumber data: D-1 ({{ config('e5.modes.d1') }})</p>
        </div>
    </section>

    @if (! $project->active)
        <div class="alert info">
            <x-icon name="info" />
            <div>Proyek belum diregistrasi di D-1. Rapat, risiko, dan change request belum dapat dicatat.</div>
        </div>
    @endif

    <div @class(['split' => $reading])>
        <div class="stack">
            <div class="card">
                <div class="card-head">
                    <h2 class="card-title"><span class="step">01</span> Data proyek (D-1)</h2>
                </div>
                <dl class="kv cols">
                    <div><dt>Status D-1</dt><dd>{{ $project->d1Status !== '' ? $project->d1Status : '—' }}</dd></div>
                    <div><dt>Aktif</dt><dd>{{ $project->active ? 'Ya' : 'Tidak' }}</dd></div>
                    <div><dt>PM</dt><dd>{{ $pm?->displayName ?? '—' }}</dd></div>
                    <div><dt>Jumlah anggota</dt><dd>{{ $members->count() }}</dd></div>
                </dl>
                <ul class="people" style="margin-top:14px; border-top:1px solid var(--line)">
                    @foreach ($members as $accountId => $person)
                        <li>
                            @if ($person)
                                <x-avatar :name="$person->displayName" size="32" />
                                <div class="who"><strong>{{ $person->displayName }}</strong></div>
                                <span class="role">{{ $person->role->value }}</span>
                            @else
                                <div class="who"><span class="mono">{{ $accountId }}</span><div class="sub">Akun tidak aktif atau tidak dikenal di F-1</div></div>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>

            @if ($summary)
                @php
                    $next = $summary['nextMeeting'];
                    $moms = $summary['moms'];
                    $changes = $summary['changeRequests'];
                @endphp
                <div class="card">
                    <div class="card-head">
                        <h2 class="card-title"><span class="step">02</span> Ringkasan pengawasan</h2>
                    </div>
                    <dl class="kv cols">
                        <div>
                            <dt>Rapat</dt>
                            <dd>{{ $summary['meetings'] }} rapat
                                <div class="sub">Berikutnya: {{ $next ? $next->scheduled_at->timezone(config('e5.display_timezone'))->locale('id')->translatedFormat('d M Y H:i').' WIB' : '—' }}</div>
                            </dd>
                        </div>
                        <div>
                            <dt>MoM</dt>
                            <dd>{{ $moms->sum() }} MoM
                                <div class="sub">Draf {{ $moms['DRAFT'] ?? 0 }} · Direview {{ $moms['IN_REVIEW'] ?? 0 }} · Revisi {{ $moms['REVISION'] ?? 0 }} · Final {{ $moms['FINAL'] ?? 0 }}</div>
                            </dd>
                        </div>
                        <div>
                            <dt>Risiko &amp; isu</dt>
                            <dd>{{ $summary['openRisks'] }} terbuka
                                <div class="sub">Belum berstatus CLOSED</div>
                            </dd>
                        </div>
                        <div>
                            <dt>Action item{{ $summary['ownItemsOnly'] ? ' milik Anda' : '' }}</dt>
                            <dd>{{ $summary['openItems'] }} terbuka
                                <div class="sub">{{ $summary['overdueItems'] }} terlambat</div>
                            </dd>
                        </div>
                        <div>
                            <dt>Change request</dt>
                            <dd>
                                <div>Menunggu analisis: {{ $changes['PENDING_ANALYSIS'] ?? 0 }}</div>
                                <div>Menunggu keputusan: {{ $changes['ANALYZED'] ?? 0 }}</div>
                                <div>Disetujui: {{ $changes['APPROVED'] ?? 0 }}</div>
                                <div>Ditolak: {{ $changes['REJECTED'] ?? 0 }}</div>
                            </dd>
                        </div>
                    </dl>
                    <div class="card-foot" style="justify-content:flex-start; flex-wrap:wrap">
                        <a class="btn" href="{{ $base }}/meetings"><x-icon name="calendar" size="16" /> Rapat</a>
                        <a class="btn" href="{{ $base }}/moms"><x-icon name="file" size="16" /> MoM</a>
                        <a class="btn" href="{{ $base }}/action-items"><x-icon name="check-square" size="16" /> Action Items</a>
                        <a class="btn" href="{{ $base }}/change-requests"><x-icon name="change" size="16" /> Change Request</a>
                        <a class="btn" href="{{ $base }}/risk-issues"><x-icon name="alert" size="16" /> Risiko &amp; Isu</a>
                        @can('viewAny', App\Models\AuditEvent::class)
                            <a class="btn" href="{{ $base }}/audit"><x-icon name="clock" size="16" /> Jejak Audit</a>
                        @endcan
                    </div>
                </div>
            @endif
        </div>

        @if ($reading)
            @include('projects._indicator')
        @endif
    </div>
@endsection
