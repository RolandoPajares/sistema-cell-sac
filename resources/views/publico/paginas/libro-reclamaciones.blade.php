@extends('layouts.tienda.principal')

@section('title', 'Libro de reclamaciones | Technology Cell')
@section('body_class', 'modulo-libro-reclamaciones')

@section('content')
<section class="claims-page container py-4">
    <div class="claims-banner"><div class="claims-banner-icon"><i class="bi bi-headset"></i></div><div><h1>Libro de Reclamaciones</h1><p>Registra tu reclamo o queja de forma rápida</p></div></div>
    @if ($errors->any()) <div class="alert alert-danger" role="alert">Revisa los campos señalados.</div> @endif
    @if ($claimConfirmation)
        <div class="claims-success" role="status"><i class="bi bi-check-circle-fill"></i><div><h2>Tu reclamación ha sido registrada correctamente</h2><p>Código: <strong>{{ $claimConfirmation['numero'] }}</strong> · Registrada: {{ $claimConfirmation['fecha'] }}</p><p>Plazo máximo de respuesta: <strong>{{ $claimConfirmation['vence'] }}</strong></p><a class="btn btn-primary" href="{{ route('pages.claims.receipt', [$claimConfirmation['numero'], $claimConfirmation['token']]) }}"><i class="bi bi-printer"></i> Ver e imprimir constancia</a></div></div>
    @endif
    @if ($reclamacionesDisponibles)
    @php
        $valorAnterior = static function (string $campo, ?string $predeterminado = null): string {
            $valor = old($campo);
            return is_scalar($valor) ? (string) $valor : ($predeterminado ?? '');
        };
        $esMenor = in_array(old('es_menor_edad'), [true, 1, '1'], true);
    @endphp
    <form class="claims-card" method="POST" action="{{ route('pages.claims.store') }}">
        @csrf
        <div class="claims-grid">
            <div>
                <label for="nombres_apellidos">Nombres y apellidos</label>
                <input id="nombres_apellidos" name="nombres_apellidos" value="{{ $valorAnterior('nombres_apellidos', $claimsDefaults['nombre']) }}" maxlength="180" autocomplete="name" pattern="{{ \App\Rules\NombreCompleto::PATRON }}" title="{{ \App\Rules\NombreCompleto::MENSAJE }}" required>
                @error('nombres_apellidos') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div class="claims-inline">
                <div>
                    <label for="tipo_documento">Documento</label>
                    <select id="tipo_documento" name="tipo_documento" required>
                        <option value="DNI" @selected($valorAnterior('tipo_documento', $claimsDefaults['tipo_documento']) === 'DNI')>DNI</option>
                        <option value="CE" @selected($valorAnterior('tipo_documento', $claimsDefaults['tipo_documento']) === 'CE')>CE</option>
                    </select>
                    @error('tipo_documento') <span class="claims-error">{{ $message }}</span> @enderror
                </div>
                <div>
                    <label for="numero_documento">N.° de documento</label>
                    <input id="numero_documento" name="numero_documento" value="{{ $valorAnterior('numero_documento', $claimsDefaults['documento']) }}" maxlength="11" inputmode="numeric" required>
                    @error('numero_documento') <span class="claims-error">{{ $message }}</span> @enderror
                </div>
            </div>
            <div>
                <label for="celular">Celular</label>
                <input id="celular" type="tel" name="celular" value="{{ $valorAnterior('celular', $claimsDefaults['telefono']) }}" maxlength="21" autocomplete="tel" inputmode="tel" pattern="{{ \App\Rules\CelularPeruano::PATRON }}" title="{{ \App\Rules\CelularPeruano::MENSAJE }}" placeholder="9XX XXX XXX" required>
                @error('celular') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="correo_electronico">Correo electrónico</label>
                <input id="correo_electronico" type="email" name="correo_electronico" value="{{ $valorAnterior('correo_electronico', $claimsDefaults['correo']) }}" maxlength="180" autocomplete="email" pattern="[^.\s@]+(?:\.[^.\s@]+)*@[^.\s@]+(?:\.[^.\s@]+)+" required>
                @error('correo_electronico') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div class="claims-full">
                <label for="domicilio">Domicilio</label>
                <input id="domicilio" name="domicilio" value="{{ $valorAnterior('domicilio', $claimsDefaults['domicilio']) }}" maxlength="255" autocomplete="street-address" required>
                @error('domicilio') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <strong id="reclamacion-tipo">Tipo</strong>
                <div class="claims-options" role="group" aria-labelledby="reclamacion-tipo">
                    <label><input type="radio" name="tipo" value="reclamo" @checked($valorAnterior('tipo', 'reclamo') === 'reclamo') required> Reclamo</label>
                    <label><input type="radio" name="tipo" value="queja" @checked($valorAnterior('tipo') === 'queja')> Queja</label>
                </div>
                @error('tipo') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <strong id="reclamacion-bien">Bien</strong>
                <div class="claims-options" role="group" aria-labelledby="reclamacion-bien">
                    <label><input type="radio" name="bien_tipo" value="producto" @checked($valorAnterior('bien_tipo', 'producto') === 'producto') required> Producto</label>
                    <label><input type="radio" name="bien_tipo" value="servicio" @checked($valorAnterior('bien_tipo') === 'servicio')> Servicio</label>
                </div>
                @error('bien_tipo') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="bien_descripcion">Descripción del bien o servicio</label>
                <input id="bien_descripcion" name="bien_descripcion" value="{{ $valorAnterior('bien_descripcion') }}" maxlength="255" required>
                @error('bien_descripcion') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="monto_reclamado">Monto reclamado (S/)</label>
                <input id="monto_reclamado" type="number" step="0.01" min="0" max="9999999999.99" name="monto_reclamado" value="{{ $valorAnterior('monto_reclamado') }}">
                @error('monto_reclamado') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="detalle">¿Qué sucedió?</label>
                <textarea id="detalle" name="detalle" rows="4" maxlength="5000" required>{{ $valorAnterior('detalle') }}</textarea>
                @error('detalle') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="solucion_solicitada">¿Qué solución solicitas?</label>
                <textarea id="solucion_solicitada" name="solucion_solicitada" rows="4" maxlength="3000" required>{{ $valorAnterior('solucion_solicitada') }}</textarea>
                @error('solucion_solicitada') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div class="claims-full claims-minor">
                <label><input type="checkbox" name="es_menor_edad" value="1" data-minor-toggle @checked($esMenor)> Soy menor de edad</label>
                @error('es_menor_edad') <span class="claims-error">{{ $message }}</span> @enderror
                <fieldset data-minor-fields>
                    <legend>Representante del menor</legend>
                    <div class="claims-inline">
                        <div>
                            <label for="representante_nombres">Nombres y apellidos</label>
                            <input id="representante_nombres" name="representante_nombres" value="{{ $valorAnterior('representante_nombres') }}" maxlength="180" pattern="{{ \App\Rules\NombreCompleto::PATRON }}" title="{{ \App\Rules\NombreCompleto::MENSAJE }}" @required($esMenor)>
                            @error('representante_nombres') <span class="claims-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="representante_tipo_documento">Tipo de documento</label>
                            <select id="representante_tipo_documento" name="representante_tipo_documento" @required($esMenor)>
                                <option value="DNI" @selected($valorAnterior('representante_tipo_documento', 'DNI') === 'DNI')>DNI</option>
                                <option value="CE" @selected($valorAnterior('representante_tipo_documento') === 'CE')>CE</option>
                            </select>
                            @error('representante_tipo_documento') <span class="claims-error">{{ $message }}</span> @enderror
                        </div>
                        <div>
                            <label for="representante_numero_documento">N.° de documento</label>
                            <input id="representante_numero_documento" name="representante_numero_documento" value="{{ $valorAnterior('representante_numero_documento') }}" maxlength="11" inputmode="numeric" @required($esMenor)>
                            @error('representante_numero_documento') <span class="claims-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </fieldset>
            </div>
            <div class="claims-full claims-confirm">
                <label><input type="checkbox" name="conformidad" value="1" @checked($valorAnterior('conformidad') === '1') required> Confirmo que los datos son correctos y autorizo su tratamiento conforme a la <a href="{{ route('pages.privacy') }}">política de privacidad</a>.</label>
                @error('conformidad') <span class="claims-error">{{ $message }}</span> @enderror
                <label><input type="checkbox" name="enviar_copia" value="1" @checked($valorAnterior('enviar_copia') === '1')> Deseo recibir un acuse por correo electrónico</label>
                @error('enviar_copia') <span class="claims-error">{{ $message }}</span> @enderror
            </div>
            <div class="claims-full claims-submit"><span>Respuesta en un máximo de 15 días hábiles</span><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar reclamación</button></div>
        </div>
    </form>
    @else
        <p class="alert alert-warning" role="status">El registro de reclamaciones no está disponible en este momento.</p>
    @endif
</section>
@endsection

@push('styles')
<style>
.claims-error{display:block;margin-top:5px;color:#982428}
.claims-page{max-width:1240px}.claims-banner{display:flex;align-items:center;gap:24px;padding:24px 34px;margin-bottom:24px;color:#fff;border-radius:28px;background:linear-gradient(105deg,#1167ed,#08cfe2);box-shadow:0 12px 28px #1269ed25}.claims-banner-icon{width:84px;height:84px;display:grid;place-items:center;border-radius:50%;background:#fff;color:#1761d8;font-size:2.2rem}.claims-banner h1{margin:0;font-size:clamp(1.7rem,3vw,2.8rem)}.claims-banner p{margin:4px 0 0;font-size:1.05rem}.claims-card{padding:30px;border:1px solid #dce6f5;border-radius:28px;background:#fff;box-shadow:0 14px 35px #12396d12}.claims-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.claims-full{grid-column:1/-1}.claims-card label{display:block;color:#142750;font-weight:600;margin-bottom:7px}.claims-card input:not([type=radio]):not([type=checkbox]),.claims-card select,.claims-card textarea{width:100%;border:1px solid #a5b8d4;border-radius:12px;padding:11px 14px;color:#1b2d52;background:#f9fbff}.claims-inline{display:flex;gap:10px}.claims-inline>*{flex:1}.claims-options{display:flex;gap:10px}.claims-options label{padding:10px 16px;border:1px solid #a5b8d4;border-radius:999px;font-weight:500}.claims-confirm{display:grid;gap:8px}.claims-submit{display:flex;justify-content:space-between;align-items:center;padding-top:18px;border-top:1px solid #dce6f5}.claims-submit span{color:#35618e}.claims-success{display:flex;gap:16px;align-items:flex-start;padding:20px;margin-bottom:18px;border-radius:18px;background:#eafaf2;color:#155d3d}.claims-success>i{font-size:2rem}.claims-success h2{margin:0;font-size:1.25rem}.claims-success p{margin:5px 0}.claims-minor [data-minor-fields]{margin-top:10px}.claims-minor [data-minor-fields][hidden]{display:none}@media(max-width:720px){.claims-grid{grid-template-columns:1fr}.claims-full{grid-column:auto}.claims-submit{align-items:stretch;flex-direction:column;gap:14px}.claims-banner{padding:20px}.claims-banner-icon{width:60px;height:60px;font-size:1.6rem}.claims-inline{flex-direction:column}}
</style>
@endpush
@push('scripts')
<script>
    const controlMenor = document.querySelector('[data-minor-toggle]');
    const camposRepresentante = document.querySelector('[data-minor-fields]');

    if (controlMenor && camposRepresentante) {
        const actualizarRepresentante = () => {
            const visible = controlMenor.checked;
            camposRepresentante.hidden = !visible;
            camposRepresentante.disabled = !visible;
            camposRepresentante.querySelectorAll('input, select').forEach((campo) => {
                campo.required = visible;
            });
        };

        controlMenor.addEventListener('change', actualizarRepresentante);
        actualizarRepresentante();
    }
</script>
@endpush
