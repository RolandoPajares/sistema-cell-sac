@extends('layouts.auth.principal')


{{-- Configuración general del layout de autenticación --}}
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-autenticacion')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Crear cuenta')

{{-- Recursos CSS exclusivos del formulario de registro --}}
{{-- bloque de estilos o scripts para el lugar reservado por la plantilla. --}}
@push('styles')
    @vite('resources/css/auth/register.css')
@endpush

{{-- Recursos JavaScript para los campos dinámicos del registro --}}
{{-- bloque de estilos o scripts para el lugar reservado por la plantilla. --}}
@push('scripts')
    @vite('resources/js/auth/register.js')
@endpush

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
{{-- Contenedor principal de la página de registro --}}
<div class="auth-register-page">
    <div class="auth-wrap panel">
        
        <h1>Crear cuenta</h1>
        <p>El registro público crea una cuenta de cliente. El acceso administrativo se concede según el rol autorizado.</p>

        {{-- Alerta general de errores de validación enviados por el servidor --}}
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
        @if ($errors->any())
            <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
        @endif

        {{-- Formulario público para la creación de cuenta con protección CSRF --}}
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
        <form method="POST" action="{{ route('register.store') }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
            @csrf

            {{-- Selector del tipo de cliente (determina si se solicita el RUC) --}}
            <div class="form-group">
                <label for="tipo_cliente">Tipo de cliente</label>
                <select class="input" id="tipo_cliente" name="tipo_cliente" data-customer-type required>
                    <option value="minorista" @selected(old('tipo_cliente', 'minorista') === 'minorista')>Cliente minorista</option>
                    <option value="mayorista" @selected(old('tipo_cliente') === 'mayorista')>Cliente mayorista</option>
                </select>
                @error('tipo_cliente') <span class="text-danger">{{ $message }}</span> @enderror
            </div>

            {{-- Campo para el nombre completo del usuario --}}
            <div class="form-group">
                <label for="nombre">Nombres y apellidos</label>
                <input id="nombre" class="input" type="text" name="nombre" value="{{ is_string(old('nombre')) ? old('nombre') : '' }}" maxlength="120" required pattern="{{ \App\Rules\NombreCompleto::PATRON }}" title="{{ \App\Rules\NombreCompleto::MENSAJE }}" autocomplete="name" placeholder="Ej. María Pérez">
                @error('nombre') <span class="text-danger">{{ $message }}</span> @enderror
            </div>

            {{-- Campo para el correo electrónico --}}
            <div class="form-group">
                <label for="correo">Correo</label>
                <input id="correo" class="input" type="email" name="correo" value="{{ is_string(old('correo')) ? old('correo') : '' }}" maxlength="160" required pattern="[^.\s@]+(?:\.[^.\s@]+)*@[^.\s@]+(?:\.[^.\s@]+)+" autocomplete="email" inputmode="email" placeholder="ejemplo@correo.com">
                @error('correo') <span class="text-danger">{{ $message }}</span> @enderror
            </div>

            {{-- Campo condicional de RUC (se muestra únicamente para clientes mayoristas) --}}
            <div class="form-group" data-wholesale-field @if(old('tipo_cliente', 'minorista') !== 'mayorista') hidden @endif>
                <label for="ruc">RUC</label>
                <input id="ruc" class="input" type="text" name="ruc" value="{{ is_string(old('ruc')) ? old('ruc') : '' }}" pattern="[0-9]{11}" maxlength="11" inputmode="numeric" autocomplete="off" placeholder="Número de RUC" @required(old('tipo_cliente') === 'mayorista')>
                <small>La tienda debe habilitar tu perfil para que accedas a precios y cotizaciones mayoristas.</small>
                @error('ruc') <span class="text-danger">{{ $message }}</span> @enderror
            </div>

            <details class="auth-register-address" @if ($errors->has('direccion_entrega') || $errors->has('direccion_entrega.*') || filled(old('direccion_entrega.direccion'))) open @endif>
                <summary>Dirección de entrega <small>(opcional)</small></summary>
                <p>Guárdala para tus próximas compras. Si decides agregarla, completa la dirección, la ubicación y el celular.</p>
                @error('direccion_entrega')<p class="text-danger" role="alert">{{ $message }}</p>@enderror
                <div class="auth-register-address-fields">
                    @include('cuenta.perfil.componentes.campos-direccion', [
                        'direccion' => [],
                        'direccionRequerida' => false,
                        'erroresDireccion' => $errors->getBag('default'),
                    ])
                </div>
            </details>

            {{-- Campo de contraseña de seguridad --}}
            <div class="form-group">
                <label for="password">Contraseña</label>
                <div class="admin-password-input auth-password-field">
                    <input id="password" class="input" type="password" name="password" minlength="12" maxlength="4096" required autocomplete="new-password" aria-describedby="registro-password-ayuda" placeholder="••••••••••••">
                    <button type="button" data-password-toggle aria-label="Mostrar u ocultar contraseña">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <small id="registro-password-ayuda">Usa al menos 12 caracteres, con letras y números.</small>
                @error('password') <span class="text-danger">{{ $message }}</span> @enderror
            </div>

            {{-- Campo de confirmación de contraseña --}}
            <div class="form-group">
                <label for="password_confirmation">Confirmar contraseña</label>
                <div class="admin-password-input auth-password-field">
                    <input id="password_confirmation" class="input" type="password" name="password_confirmation" minlength="12" maxlength="4096" required autocomplete="new-password" placeholder="••••••••••••">
                    <button type="button" data-password-toggle aria-label="Mostrar u ocultar contraseña">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                @error('password_confirmation') <span class="text-danger">{{ $message }}</span> @enderror
            </div>

            {{-- Botón para enviar el formulario de registro --}}
            <button type="submit" class="btn btn-primary auth-submit">Registrarme</button>
        </form>

        {{-- Enlace de redirección si el usuario ya posee una cuenta --}}
        <p>¿Ya tienes cuenta? <a class="auth-register-link" href="{{ route('login') }}">Inicia sesión</a>.</p>
        
    </div>
</div>
@endsection
