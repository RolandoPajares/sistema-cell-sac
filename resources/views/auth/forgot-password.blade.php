@extends('layouts.auth.principal')

@section('body_class', 'modulo-autenticacion')
@section('title', 'Recuperar contraseña')

@push('styles')
    @vite('resources/css/auth/login.css')
@endpush

@section('content')
<div class="auth-reference">
    <div class="auth-reference__inner container">
        <div class="auth-intro">
            <span class="auth-reference__badge"><i class="bi bi-stars"></i> MD SmartCommerce</span>
            <h1>Recupera tu<br>acceso a <span>CELL</span></h1>
        </div>

        <div class="auth-wrap panel">
            <div class="auth-brand">
                <img src="{{ asset('assets/cell-legacy/img/marca/logo.webp') }}" alt="Logo Technology Cell">
            </div>

            <h2>Recuperar contraseña</h2>

            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <p>Ingresa tu correo y, si existe una cuenta asociada, recibirás instrucciones para recuperar el acceso.</p>

            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <div class="form-group">
                    <label for="correo">Correo electrónico</label>
                    <input id="correo" class="input" type="email" name="correo" value="{{ is_string(old('correo')) ? old('correo') : '' }}" maxlength="160" required autocomplete="email" inputmode="email" placeholder="ejemplo@correo.com">
                    @error('correo') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <button type="submit" class="btn btn-primary auth-submit">Enviar instrucciones</button>
            </form>

            <a class="auth-reference__register" href="{{ route('login') }}">
                <i class="bi bi-arrow-left"></i> Volver a iniciar sesión
            </a>
        </div>
    </div>
</div>
@endsection
