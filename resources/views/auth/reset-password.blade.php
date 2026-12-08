@extends('layouts.auth.principal')

@section('body_class', 'modulo-autenticacion')
@section('title', 'Restablecer contraseña')

@push('styles')
    @vite('resources/css/auth/login.css')
@endpush

@section('content')
<div class="auth-reference">
    <div class="auth-reference__inner container">
        <div class="auth-intro">
            <span class="auth-reference__badge"><i class="bi bi-stars"></i> MD SmartCommerce</span>
            <h1>Define una nueva<br>contraseña <span>segura</span></h1>
        </div>

        <div class="auth-wrap panel">
            <div class="auth-brand">
                <img src="{{ asset('assets/cell-legacy/img/marca/logo.webp') }}" alt="Logo Technology Cell">
            </div>

            <h2>Restablecer contraseña</h2>

            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="form-group">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" class="input" type="email" name="correo" value="{{ is_string(old('correo')) ? old('correo') : $correo }}" maxlength="160" required autocomplete="email" inputmode="email">
                    @error('correo') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label for="password">Nueva contraseña</label>
                    <div class="admin-password-input auth-password-field">
                        <input id="password" class="input" type="password" name="password" minlength="12" maxlength="4096" required autocomplete="new-password">
                        <button type="button" data-password-toggle aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label for="password_confirmation">Confirmar contraseña</label>
                    <div class="admin-password-input auth-password-field">
                        <input id="password_confirmation" class="input" type="password" name="password_confirmation" minlength="12" maxlength="4096" required autocomplete="new-password">
                        <button type="button" data-password-toggle aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye" aria-hidden="true"></i></button>
                    </div>
                    @error('password_confirmation') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="btn btn-primary auth-submit">Restablecer contraseña</button>
            </form>
        </div>
    </div>
</div>
@endsection
