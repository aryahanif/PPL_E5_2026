@extends('layouts.app')

@section('title', 'Kesalahan')

@section('content')
    <div class="page-head">
        <div>
            <h1>Permintaan tidak dapat diproses</h1>
            <p class="muted">Status HTTP {{ $status }}</p>
        </div>
    </div>

    <div class="card">
        <p>{{ $message }}</p>
        <p class="muted mono">Request ID: {{ $requestId }}</p>
    </div>
@endsection
