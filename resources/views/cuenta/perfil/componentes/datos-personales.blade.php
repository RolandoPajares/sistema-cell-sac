
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
@php
    $valorPerfil = static function (string $campo, ?string $actual): string {
        $valor = old($campo, $actual);

        return is_string($valor) ? $valor : '';
    };
@endphp
<form method="post" action="{{ route($profileRoute) }}" class="tc-profile-card tc-profile-card--personal">
{{-- proteccion CSRF que valida el origen del formulario. --}}
    @csrf @method('PUT')
    <header class="tc-profile-card-heading"><i class="bi bi-person" aria-hidden="true"></i><div><h2>Datos personales</h2><p>Actualiza únicamente los datos personales autorizados para tu cuenta.</p></div></header>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
    @if ($errors->hasAny(['nombre', 'correo', 'telefono', 'documento', 'perfil', 'perfil.*']))
        <div class="tc-profile-form-error" role="alert">
            <strong>No se pudieron guardar los cambios.</strong>
            <ul>
{{-- ciclo que recorre los datos recibidos para generar elementos repetidos. --}}
                @foreach ($errors->getMessages() as $campo => $mensajes)
                    @continue(! in_array($campo, ['nombre', 'correo', 'telefono', 'documento', 'perfil'], true) && ! str_starts_with($campo, 'perfil.'))
                    @foreach ($mensajes as $error)
                    <li>{{ $error }}</li>
                    @endforeach
                @endforeach
            </ul>
        </div>
    @endif
    <div class="tc-profile-fields">
        <label><span><i class="bi bi-person" aria-hidden="true"></i>Nombres y apellidos <b>*</b></span><input name="nombre" value="{{ is_string(old('nombre')) ? old('nombre') : $user->nombre }}" maxlength="120" required autocomplete="name" pattern="{{ \App\Rules\NombreCompleto::PATRON }}" title="{{ \App\Rules\NombreCompleto::MENSAJE }}" @error('nombre') aria-invalid="true" @enderror>@error('nombre')<small class="tc-profile-field-error">{{ $message }}</small>@enderror</label>
        <label><span><i class="bi bi-envelope" aria-hidden="true"></i>Correo electrónico <b>*</b></span><input type="email" name="correo" value="{{ is_string(old('correo')) ? old('correo') : $user->correo }}" maxlength="160" required pattern="[^.\s@]+(?:\.[^.\s@]+)*@[^.\s@]+(?:\.[^.\s@]+)+" inputmode="email" autocomplete="email" @error('correo') aria-invalid="true" @enderror>@error('correo')<small class="tc-profile-field-error">{{ $message }}</small>@enderror</label>
        <label><span><i class="bi bi-telephone" aria-hidden="true"></i>Celular</span><input type="tel" name="telefono" value="{{ $valorPerfil('telefono', $phone === 'No registrado' ? '' : $phone) }}" maxlength="21" autocomplete="tel" inputmode="tel" pattern="{{ \App\Rules\CelularPeruano::PATRON }}" title="{{ \App\Rules\CelularPeruano::MENSAJE }}" placeholder="9XX XXX XXX" @error('telefono') aria-invalid="true" @enderror>@error('telefono')<small class="tc-profile-field-error">{{ $message }}</small>@enderror</label>
        <label><span><i class="bi bi-card-text" aria-hidden="true"></i>Documento</span><input name="documento" value="{{ old('documento', $document === 'No registrado' ? '' : $document) }}" maxlength="20" placeholder="Ingresa tu documento" @error('documento') aria-invalid="true" @enderror>@error('documento')<small class="tc-profile-field-error">{{ $message }}</small>@enderror</label>
        @if ($isAdministrator)
            <label class="tc-profile-field--full"><span><i class="bi bi-building" aria-hidden="true"></i>Sede principal</span><input value="{{ $primarySite }}" readonly></label>
        @endif
    </div>
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
    @include('cuenta.perfil.componentes.campos-dinamicos')
    <footer class="tc-profile-card-actions"><button class="tc-profile-primary" type="submit"><i class="bi bi-save" aria-hidden="true"></i> Guardar cambios</button><a class="tc-profile-secondary" href="{{ route($accountHomeRoute) }}">Cancelar</a></footer>
</form>
