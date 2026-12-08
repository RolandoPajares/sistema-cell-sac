
<section class="tc-profile-summary" aria-label="Resumen del perfil">
    <div class="tc-profile-identity">
        <button type="button" class="tc-profile-avatar-button" data-profile-photo-open aria-label="Ver foto de perfil">
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
            @if ($photoUrl)
                <img class="tc-profile-avatar tc-profile-avatar--image" src="{{ $photoUrl }}" alt="Fotografía de {{ $user->nombre }}">
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
            @else
                <span class="tc-profile-avatar">{{ $initials ?: 'U' }}</span>
            @endif
        </button>
        <div class="tc-profile-identity-copy">
            <h2>{{ $user->nombre }}</h2>
            <p><i class="bi bi-envelope" aria-hidden="true"></i>{{ $user->correo }}</p>
            <div class="tc-profile-badges"><span class="tc-profile-role"><i class="bi bi-award" aria-hidden="true"></i>{{ $roleLabel }}</span><span class="tc-profile-active"><i class="bi bi-check-circle" aria-hidden="true"></i>{{ $user->activo ? 'Cuenta activa' : 'Cuenta inactiva' }}</span></div>
        </div>
    </div>
    <div class="tc-profile-last-access"><i class="bi bi-shield-check" aria-hidden="true"></i><span><strong>Sesión actual</strong><small>Cuenta autenticada</small></span></div>
    <div class="tc-profile-completion"><div><strong>Perfil completo <i class="bi bi-info-circle" aria-hidden="true"></i></strong><b>{{ $profileCompletion }}%</b></div><span><i style="width: {{ $profileCompletion }}%"></i></span></div>
    <div class="tc-profile-photo-actions">
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
        <form method="post" action="{{ route($avatarRoute) }}" enctype="multipart/form-data" class="tc-profile-photo-form">
{{-- proteccion CSRF que valida el origen del formulario. --}}
            @csrf @method('PUT')
            <label class="tc-profile-photo-button"><i class="bi bi-camera" aria-hidden="true"></i> Cambiar fotografía<input type="file" name="foto_perfil" accept="image/jpeg,image/png,image/webp" data-profile-photo-input aria-describedby="perfil-foto-ayuda perfil-foto-error" @error('foto_perfil') aria-invalid="true" @enderror required></label>
            <small id="perfil-foto-ayuda">JPG, PNG o WebP de hasta 2 MB.</small>
            <span data-profile-photo-name aria-live="polite"></span>
            <small class="text-danger" id="perfil-foto-error" role="alert" data-profile-photo-error @unless ($errors->has('foto_perfil')) hidden @endunless>{{ $errors->first('foto_perfil') }}</small>
            <button class="tc-profile-primary" type="submit" data-profile-photo-submit>Guardar foto</button>
        </form>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
        @if ($photoUrl)
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
            <form method="post" action="{{ route($avatarDeleteRoute) }}" class="tc-profile-photo-delete-form">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                @csrf @method('DELETE')
                <button class="tc-profile-secondary" type="submit">Quitar foto</button>
            </form>
        @endif
    </div>
</section>

<dialog class="tc-profile-photo-dialog" data-profile-photo-dialog aria-labelledby="tc-profile-photo-title">
    <div class="tc-profile-photo-dialog-card">
        <header><h2 id="tc-profile-photo-title">Foto de perfil</h2><button type="button" data-profile-photo-close aria-label="Cerrar"><i class="bi bi-x-lg" aria-hidden="true"></i></button></header>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
        @if ($photoUrl)
            <img src="{{ $photoUrl }}" alt="Foto de {{ $user->nombre }}">
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
        @else
            <div class="tc-profile-photo-dialog-placeholder"><span class="tc-profile-avatar">{{ $initials ?: 'U' }}</span><p>Aún no has cargado una foto de perfil.</p></div>
        @endif
        <footer><button type="button" class="tc-profile-secondary" data-profile-photo-close>Cerrar</button></footer>
    </div>
</dialog>
