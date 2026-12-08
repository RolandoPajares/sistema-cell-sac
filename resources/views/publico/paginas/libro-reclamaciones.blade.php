@extends('layouts.tienda.principal')

@section('title', 'Libro de reclamaciones | Technology Cell')
@section('body_class', 'modulo-libro-reclamaciones')

@section('content')
<section class="claims-page container py-4">
    <div class="claims-banner"><div class="claims-banner-icon"><i class="bi bi-headset"></i></div><div><h1>Libro de Reclamaciones</h1><p>Registra tu reclamo o queja de forma rápida</p></div></div>
    @if ($errors->any()) <div class="alert alert-danger" role="alert"><strong>Revisa el formulario.</strong><ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    @if (session('reclamacion_constancia'))
        @php($constancia = session('reclamacion_constancia'))
        <div class="claims-success" role="status"><i class="bi bi-check-circle-fill"></i><div><h2>Tu reclamación ha sido registrada correctamente</h2><p>Código: <strong>{{ $constancia['numero'] }}</strong> · Registrada: {{ $constancia['fecha'] }}</p><p>Plazo máximo de respuesta: <strong>{{ $constancia['vence'] }}</strong></p><a class="btn btn-primary" href="{{ route('pages.claims.receipt', [$constancia['numero'], $constancia['token']]) }}"><i class="bi bi-printer"></i> Ver e imprimir constancia</a></div></div>
    @endif
    <form class="claims-card" method="POST" action="{{ route('pages.claims.store') }}" novalidate>
        @csrf
        <div class="claims-grid">
            <div><label>Nombres y apellidos</label><input name="nombres_apellidos" value="{{ old('nombres_apellidos', $claimsDefaults['nombre']) }}" required></div>
            <div class="claims-inline"><div><label>Documento</label><select name="tipo_documento"><option>DNI</option><option>CE</option></select></div><div><label>N.° de documento</label><input name="numero_documento" value="{{ old('numero_documento', $claimsDefaults['documento']) }}" required></div></div>
            <div><label>Celular</label><input name="celular" value="{{ old('celular', $claimsDefaults['telefono']) }}" required></div>
            <div><label>Correo electrónico</label><input type="email" name="correo_electronico" value="{{ old('correo_electronico', $claimsDefaults['correo']) }}" required></div>
            <div class="claims-full"><label>Domicilio</label><input name="domicilio" value="{{ old('domicilio', $claimsDefaults['domicilio']) }}" required></div>
            <div><label>Tipo</label><div class="claims-options"><label><input type="radio" name="tipo" value="reclamo" checked> Reclamo</label><label><input type="radio" name="tipo" value="queja"> Queja</label></div></div>
            <div><label>Bien</label><div class="claims-options"><label><input type="radio" name="bien_tipo" value="producto" checked> Producto</label><label><input type="radio" name="bien_tipo" value="servicio"> Servicio</label></div></div>
            <div><label>Descripción del bien o servicio</label><input name="bien_descripcion" value="{{ old('bien_descripcion') }}" required></div>
            <div><label>Monto reclamado (S/)</label><input type="number" step="0.01" min="0" name="monto_reclamado" value="{{ old('monto_reclamado') }}"></div>
            <div><label>¿Qué sucedió?</label><textarea name="detalle" rows="4" required>{{ old('detalle') }}</textarea></div>
            <div><label>¿Qué solución solicitas?</label><textarea name="solucion_solicitada" rows="4" required>{{ old('solucion_solicitada') }}</textarea></div>
            <div class="claims-full claims-minor"><label><input type="checkbox" name="es_menor_edad" value="1" data-minor-toggle> Soy menor de edad</label><div data-minor-fields hidden class="claims-inline"><input name="representante_nombres" placeholder="Nombre del representante"><select name="representante_tipo_documento"><option value="DNI">DNI</option><option value="CE">CE</option></select><input name="representante_numero_documento" placeholder="Documento"></div></div>
            <div class="claims-full claims-confirm"><label><input type="checkbox" name="conformidad" value="1" required> Confirmo que los datos son correctos y autorizo su tratamiento conforme a la <a href="{{ route('pages.privacy') }}">política de privacidad</a>.</label><label><input type="checkbox" name="enviar_copia" value="1"> Deseo recibir una copia por correo electrónico</label></div>
            <div class="claims-full claims-submit"><span>Respuesta en un máximo de 15 días hábiles</span><button class="btn btn-primary" type="submit"><i class="bi bi-send"></i> Enviar reclamación</button></div>
        </div>
    </form>
</section>
@endsection

@push('styles')
<style>
.claims-page{max-width:1240px}.claims-banner{display:flex;align-items:center;gap:24px;padding:24px 34px;margin-bottom:24px;color:#fff;border-radius:28px;background:linear-gradient(105deg,#1167ed,#08cfe2);box-shadow:0 12px 28px #1269ed25}.claims-banner-icon{width:84px;height:84px;display:grid;place-items:center;border-radius:50%;background:#fff;color:#1761d8;font-size:2.2rem}.claims-banner h1{margin:0;font-size:clamp(1.7rem,3vw,2.8rem)}.claims-banner p{margin:4px 0 0;font-size:1.05rem}.claims-card{padding:30px;border:1px solid #dce6f5;border-radius:28px;background:#fff;box-shadow:0 14px 35px #12396d12}.claims-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.claims-full{grid-column:1/-1}.claims-card label{display:block;color:#142750;font-weight:600;margin-bottom:7px}.claims-card input:not([type=radio]):not([type=checkbox]),.claims-card select,.claims-card textarea{width:100%;border:1px solid #a5b8d4;border-radius:12px;padding:11px 14px;color:#1b2d52;background:#f9fbff}.claims-inline{display:flex;gap:10px}.claims-inline>*{flex:1}.claims-options{display:flex;gap:10px}.claims-options label{padding:10px 16px;border:1px solid #a5b8d4;border-radius:999px;font-weight:500}.claims-confirm{display:grid;gap:8px}.claims-submit{display:flex;justify-content:space-between;align-items:center;padding-top:18px;border-top:1px solid #dce6f5}.claims-submit span{color:#35618e}.claims-success{display:flex;gap:16px;align-items:flex-start;padding:20px;margin-bottom:18px;border-radius:18px;background:#eafaf2;color:#155d3d}.claims-success>i{font-size:2rem}.claims-success h2{margin:0;font-size:1.25rem}.claims-success p{margin:5px 0}.claims-minor [data-minor-fields]{margin-top:10px}.claims-minor [data-minor-fields][hidden]{display:none}@media(max-width:720px){.claims-grid{grid-template-columns:1fr}.claims-full{grid-column:auto}.claims-submit{align-items:stretch;flex-direction:column;gap:14px}.claims-banner{padding:20px}.claims-banner-icon{width:60px;height:60px;font-size:1.6rem}.claims-inline{flex-direction:column}}
</style>
@endpush
@push('scripts')
<script>document.querySelector('[data-minor-toggle]')?.addEventListener('change',e=>{const box=document.querySelector('[data-minor-fields]');box.hidden=!e.target.checked;box.querySelectorAll('input,select').forEach(el=>el.required=e.target.checked)});</script>
@endpush
