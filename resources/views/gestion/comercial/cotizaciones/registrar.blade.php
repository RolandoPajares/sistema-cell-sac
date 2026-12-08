
{{--
    Formulario de registro de cotizaciones.
    Esta vista solo presenta datos entregados por el controlador; la autorización,
    validación, cálculo definitivo y persistencia se ejecutan en el servidor.
--}}
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
<form method="POST" action="{{ route('quotations.store') }}" class="cotizaciones-form" data-quotation-form>
{{-- proteccion CSRF que valida el origen del formulario. --}}
    @csrf

    {{-- Selección del cliente existente dentro del alcance empresarial autorizado. --}}
    <fieldset class="cotizaciones-form-section">
        <legend>1. Datos del cliente</legend>
        <fieldset class="cotizaciones-client-origin">
            <legend>Origen del cliente</legend>
            <label>
                <input type="radio" name="cliente_origen" value="registrado" checked>
                Cliente registrado
            </label>
            @can('gestion.clientes.crear')
                <label>
                    <input type="radio" name="cliente_origen" value="nuevo">
                    Nuevo cliente
                </label>
                <p>
                    ¿El cliente todavía no existe?
                    <a href="{{ route('management.customers') }}" data-new-customer-link>Ir al módulo de clientes para registrarlo</a>.
                </p>
            @endcan
        </fieldset>
        <label for="cliente_id">Cliente</label>
        <select id="cliente_id" name="cliente_id" required data-quotation-customer>
            <option value="">Seleccionar cliente</option>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" data-company="{{ $customer->empresa_id }}" @selected((string) old('cliente_id', $customers->count() === 1 ? $customer->id : '') === (string) $customer->id)>
                    {{ $customer->nombre_contacto ?: $customer->razon_social }} · {{ $customer->documento }}
                </option>
            @endforeach
        </select>
{{-- mensaje de validacion para el campo que contiene errores. --}}
        @error('cliente_id')<small class="form-error">{{ $message }}</small>@enderror
    </fieldset>

    @include('gestion.comercial.cotizaciones.lineas')

    {{-- Observaciones comerciales almacenadas junto con la cotización. --}}
    <fieldset class="cotizaciones-form-section">
        <legend>3. Condiciones y observaciones</legend>
        <label for="notas">Observaciones</label>
        <textarea id="notas" name="notas" maxlength="500" rows="4">{{ old('notas') }}</textarea>
{{-- mensaje de validacion para el campo que contiene errores. --}}
        @error('notas')<small class="form-error">{{ $message }}</small>@enderror
    </fieldset>

    {{-- Acciones del formulario; el estado inicial lo define el servicio de cotizaciones. --}}
    <footer class="cotizaciones-form-actions">
        <a class="cotizaciones-secondary-button" href="{{ route('quotations.index') }}">Cancelar</a>
        <button class="cotizaciones-primary-button" type="submit">{{ ($consultaPersonal ?? false) ? 'Enviar solicitud' : 'Guardar cotización' }}</button>
    </footer>
</form>

{{-- bloque de estilos o scripts para el lugar reservado por la plantilla. --}}
@push('scripts')
    @vite('resources/js/gestion/comercial/cotizaciones/formulario.js')
@endpush
