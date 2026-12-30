@props(['project'])

{{-- Is the project active in D-1, followed by D-1's own status: "ACTIVE · REGISTERED", "BELUM AKTIF · DRAFT". --}}
<span @class(['badge', 'success' => $project->active])><i></i>{{ $project->active ? 'ACTIVE' : 'BELUM AKTIF' }}{{ $project->d1Status !== '' ? ' · '.$project->d1Status : '' }}</span>
