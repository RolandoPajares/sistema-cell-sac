{{--
    Formulario de edición de una cotización existente.
    Se mantienen los identificadores de las líneas para que el servidor revalide
    y reconstruya los detalles dentro de una transacción sin crear otra cotización.
--}}
@extends('layouts.panel.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Editar cotización')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-cotizaciones')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
<main class="cotizaciones-page">
    <header class="cotizaciones-hero">
        <div>
            <nav class="cotizaciones-breadcrumb" aria-label="Ruta de navegación">
                <a href="{{ route('management.quotations') }}">Cotizaciones</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">Editar cotización</span>
            </nav>
            <h1>Editar cotización COT-{{ $quotation->id }}</h1>
            <p>Solo se editan cotizaciones activas en borrador o pendientes.</p>
        </div>
    </header>

    {{-- El formulario conserva cliente, líneas y observaciones cargados desde MariaDB. --}}
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
    <form method="POST" action="{{ route('management.quotations.update', $quotation) }}" class="cotizaciones-form" data-quotation-form>
{{-- proteccion CSRF que valida el origen del formulario. --}}
        @csrf
{{-- metodo HTTP que permite simular PUT, PATCH o DELETE desde el formulario. --}}
        @method('PUT')

        {{-- Cliente seleccionado; el servicio vuelve a comprobar empresa, tipo y estado. --}}
        <fieldset class="cotizaciones-form-section">
            <legend>1. Datos del cliente</legend>
            <label for="cliente_id">Cliente</label>
            <select id="cliente_id" name="cliente_id" required>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected((int) old('cliente_id', $quotation->cliente_id) === (int) $customer->id)>
                        {{ $customer->nombre_contacto ?: $customer->razon_social }} · {{ $customer->documento }}
                    </option>
                @endforeach
            </select>
{{-- mensaje de validacion para el campo que contiene errores. --}}
            @error('cliente_id')<small class="form-error">{{ $message }}</small>@enderror
        </fieldset>

        @include('gestion.comercial.cotizaciones.lineas', [
            'lineasIniciales' => $quotation->details->map->only(['producto_id', 'cantidad'])->all(),
        ])

        {{-- Notas persistidas de la cotización, sin reglas comerciales dentro de Blade. --}}
        <fieldset class="cotizaciones-form-section">
            <legend>3. Condiciones y observaciones</legend>
            <label for="notas">Observaciones</label>
            <textarea id="notas" name="notas" maxlength="500" rows="4">{{ old('notas', $quotation->notas) }}</textarea>
{{-- mensaje de validacion para el campo que contiene errores. --}}
            @error('notas')<small class="form-error">{{ $message }}</small>@enderror
        </fieldset>

        {{-- Acciones HTTP: PUT actualiza la cotización original y no crea otra. --}}
        <footer class="cotizaciones-form-actions">
            <a class="cotizaciones-secondary-button" href="{{ route('management.quotations') }}">Cancelar</a>
            <button class="cotizaciones-primary-button" type="submit">Guardar cambios</button>
        </footer>
    </form>
</main>
@endsection

{{-- bloque de estilos o scripts para el lugar reservado por la plantilla. --}}
@push('scripts')
    @vite('resources/js/gestion/comercial/cotizaciones/formulario.js')
@endpush
