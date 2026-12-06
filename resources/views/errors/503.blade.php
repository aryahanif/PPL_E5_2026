@extends('layouts.app')

@section('title', 'Layanan tidak tersedia')

@section('content')
    <div class="page-head">
        <div>
            <h1>Layanan tidak tersedia</h1>
            <p class="muted">Status HTTP {{ $status }}</p>
        </div>
    </div>

    <div class="card">
        <p>{{ $message }}</p>
        <p class="muted">Layanan yang gagal: {{ preg_match('/(D-1|F-1|E-3|E-4)/', $message, $matches) ? $matches[1] : 'Tidak teridentifikasi' }}</p>
        <p class="muted mono">Request ID: {{ $requestId }}</p>
    </div>
@endsection
