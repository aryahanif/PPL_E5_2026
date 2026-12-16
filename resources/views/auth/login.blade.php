@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
    <div class="guest-card" style="width:min(440px, 100%)">
        <div class="brand" style="justify-content:center; margin-bottom:18px">
            <span class="brand-mark"><x-icon name="layers" size="18" /></span>
            <div>ProjectFlow<small>E-5 Pengawasan, Rapat, Risiko &amp; Perubahan</small></div>
        </div>

        <form method="POST" action="/login" class="card" novalidate>
            @csrf
            <div class="card-head">
                <div>
                    <h1>Masuk</h1>
                    <p class="muted" style="margin:6px 0 0">Masuk memakai akun F-1.</p>
                </div>
            </div>

            @error('login')
                <div class="alert danger" role="alert"><x-icon name="alert" /> <div>{{ $message }}</div></div>
            @enderror

            <div class="field @error('emailOrUsername') invalid @enderror">
                <label for="emailOrUsername">Email atau username <span class="req">*</span></label>
                <div class="input">
                    <x-icon name="user" size="16" />
                    <input id="emailOrUsername" name="emailOrUsername" type="text" maxlength="255" autocomplete="username"
                           value="{{ old('emailOrUsername') }}" required autofocus>
                </div>
                @error('emailOrUsername') <div class="field-error"><x-icon name="alert" size="14" /> {{ $message }}</div> @enderror
            </div>

            <div class="field @error('password') invalid @enderror">
                <label for="password">Password <span class="req">*</span></label>
                <div class="input">
                    <x-icon name="lock" size="16" />
                    <input id="password" name="password" type="password" maxlength="255" autocomplete="current-password" required>
                </div>
                @error('password') <div class="field-error"><x-icon name="alert" size="14" /> {{ $message }}</div> @enderror
            </div>

            <div class="card-foot">
                <button class="primary" type="submit">Masuk <x-icon name="arrow-right" size="16" /></button>
            </div>
        </form>
    </div>
@endsection
