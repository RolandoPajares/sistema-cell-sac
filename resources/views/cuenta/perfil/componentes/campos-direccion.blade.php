@php
    $camposDireccion = [
        'direccion' => ['Dirección', 'street-address', 'Av. Principal 123 o Mz. A Lt. 3', 255, \App\Rules\DireccionEntrega::class],
        'departamento' => ['Departamento', 'address-level1', 'Amazonas', 100, \App\Rules\UbicacionEntrega::class],
        'provincia' => ['Provincia', 'address-level2', 'Bagua', 100, \App\Rules\UbicacionEntrega::class],
        'distrito' => ['Distrito o localidad', 'address-level3', 'Bagua', 100, \App\Rules\UbicacionEntrega::class],
        'telefono' => ['Celular para la entrega', 'tel', '9XX XXX XXX', 21, \App\Rules\CelularPeruano::class],
    ];
@endphp
@foreach ($camposDireccion as $campo => [$etiqueta, $autocompletar, $ejemplo, $maximo, $regla])
    @php
        $clave = 'direccion_entrega.'.$campo;
        $valor = old($clave, $direccion[$campo] ?? '');
        $error = $erroresDireccion->first($clave);
    @endphp
    <label @class(['tc-address-field--wide' => $campo === 'direccion'])>
        <span>{{ $etiqueta }} @if ($direccionRequerida)<b aria-hidden="true">*</b>@endif</span>
        <input type="{{ $campo === 'telefono' ? 'tel' : 'text' }}" name="direccion_entrega[{{ $campo }}]" value="{{ is_string($valor) ? $valor : '' }}"
            autocomplete="{{ $autocompletar }}" placeholder="{{ $ejemplo }}" maxlength="{{ $maximo }}"
            pattern="{{ $regla::PATRON }}" title="{{ $regla::MENSAJE }}" @required($direccionRequerida)
            @if ($campo === 'telefono') inputmode="tel" @endif
            @if ($error) aria-invalid="true" aria-describedby="direccion-error-{{ $campo }}" @endif>
        @if ($error)<small class="text-danger" id="direccion-error-{{ $campo }}" role="alert">{{ $error }}</small>@endif
    </label>
@endforeach
@php($referencia = old('direccion_entrega.referencia', $direccion['referencia'] ?? ''))
<label class="tc-address-field--wide">
    <span>Referencia <small>(opcional)</small></span>
    <textarea name="direccion_entrega[referencia]" rows="2" maxlength="500" placeholder="Piso, urbanización u otra indicación" @if ($erroresDireccion->has('direccion_entrega.referencia')) aria-invalid="true" aria-describedby="direccion-error-referencia" @endif>{{ is_string($referencia) ? $referencia : '' }}</textarea>
    @if ($erroresDireccion->has('direccion_entrega.referencia'))<small class="text-danger" id="direccion-error-referencia" role="alert">{{ $erroresDireccion->first('direccion_entrega.referencia') }}</small>@endif
</label>
