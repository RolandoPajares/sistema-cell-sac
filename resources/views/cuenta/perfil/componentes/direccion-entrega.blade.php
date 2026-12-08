<form method="post" action="{{ route('account.address.update') }}" class="tc-profile-card">
    @csrf @method('PUT')
    <header class="tc-profile-card-heading">
        <i class="bi bi-geo-alt" aria-hidden="true"></i>
        <div>
            <h2>Dirección de entrega</h2>
            <p>Se completará automáticamente en tus próximas compras. Podrás cambiarla para un pedido desde el checkout.</p>
        </div>
    </header>
    @if ($errors->direccionEntrega->has('direccion_entrega'))
        <p class="tc-profile-form-error" role="alert">{{ $errors->direccionEntrega->first('direccion_entrega') }}</p>
    @endif
    <div class="tc-profile-fields">
        @include('cuenta.perfil.componentes.campos-direccion', [
            'direccion' => $direccionEntrega,
            'direccionRequerida' => true,
            'erroresDireccion' => $errors->direccionEntrega,
        ])
    </div>
    <footer class="tc-profile-card-actions">
        <button class="tc-profile-primary" type="submit"><i class="bi bi-save" aria-hidden="true"></i> Guardar dirección</button>
    </footer>
</form>
