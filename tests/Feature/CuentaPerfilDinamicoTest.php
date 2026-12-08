<?php

use App\Models\Cuenta\PerfilCampo;
use App\Models\Seguridad\Rol;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\SpanishAccessFixture;

it('sirve la fotografía de la sesión desde la cuenta y muestra los errores de carga', function (): void {
    Storage::fake('public');
    $usuario = SpanishAccessFixture::user('cliente_mayorista');
    $otraCuenta = SpanishAccessFixture::user('cliente_minorista');
    $this->actingAs($usuario);

    $this->post(route('management.account.avatar'), [
        '_method' => 'PUT', 'foto_perfil' => UploadedFile::fake()->create('no-es-imagen.txt', 1),
    ])->assertSessionHasErrors('foto_perfil');
    expect($usuario->fresh()->foto_perfil)->toBeNull();

    $this->post(route('management.account.avatar'), [
        '_method' => 'PUT', 'foto_perfil' => UploadedFile::fake()->image('avatar.png', 80, 80),
    ])->assertRedirect()->assertSessionHasNoErrors();

    Storage::disk('public')->assertExists($ruta = $usuario->fresh()->foto_perfil);
    $this->actingAs($usuario->fresh())->get(route('account.profile.show'))->assertOk()->assertSee(route('account.avatar.show'));
    $imagen = $this->get(route('account.avatar.show'))->assertOk()->assertHeader('Content-Type', 'image/png');
    expect($imagen->headers->hasCacheControlDirective('no-store'))->toBeTrue()
        ->and($imagen->streamedContent())->toBe(Storage::disk('public')->get($ruta));

    $this->actingAs($otraCuenta)->get(route('account.avatar.show'))->assertNotFound();
    Storage::disk('public')->delete($ruta);
    $this->actingAs($usuario)->get(route('account.profile.show'))->assertOk()->assertDontSee(route('account.avatar.show'));
});

it('muestra y actualiza campos de perfil habilitados por el rol vigente', function (): void {
    $role = Rol::query()->create([
        'codigo' => 'perfil_dinamico',
        'nombre' => 'Perfil dinámico',
        'alcance_permitido' => 'propio',
        'activo' => true,
    ]);
    $user = User::query()->create([
        'nombre' => 'Usuario de prueba',
        'correo' => 'perfil-dinamico@example.test',
        'password' => 'ClaveSegura123',
        'rol' => $role->codigo,
        'activo' => true,
    ]);
    DB::table('usuarios_roles')->insert([
        'usuario_id' => $user->getKey(),
        'rol_id' => $role->getKey(),
        'asignado_en' => now(),
        'activo' => true,
    ]);
    $field = PerfilCampo::query()->create([
        'codigo' => 'cargo',
        'etiqueta' => 'Cargo',
        'tipo' => 'text',
        'activo' => true,
    ]);
    DB::table('roles_perfil_campos')->insert([
        'rol_id' => $role->getKey(),
        'perfil_campo_id' => $field->getKey(),
        'visible' => true,
        'editable' => true,
        'requerido' => false,
        'creado_en' => now(),
        'actualizado_en' => now(),
    ]);

    $this->withoutVite()->actingAs($user)
        ->get(route('account.profile.show'))
        ->assertOk()
        ->assertSee('Información adicional')
        ->assertSee('Cargo');

    $this->actingAs($user)->put(route('account.profile'), [
        'nombre' => 'Usuario actualizado',
        'correo' => $user->correo,
        'perfil' => [$field->getKey() => 'Responsable de pruebas'],
        'telefono' => '+51 987 654 321',
        'documento' => '12345678',
        'rol' => 'administrador',
        'activo' => false,
    ])->assertRedirect();

    expect($user->fresh()->nombre)->toBe('Usuario actualizado')
        ->and($user->fresh()->rol)->toBe($role->codigo)
        ->and(DB::table('usuarios_perfiles')->where('usuario_id', $user->getKey())->value('telefono'))->toBe('+51 987 654 321')
        ->and(DB::table('usuarios_perfiles')->where('usuario_id', $user->getKey())->value('documento'))->toBe('12345678')
        ->and(DB::table('usuarios_perfil_campos')->where('usuario_id', $user->getKey())->where('perfil_campo_id', $field->getKey())->value('valor'))
        ->toBe('Responsable de pruebas');
});

it('elimina la fotografía propia sin tocar archivos fuera del directorio de avatares', function (): void {
    Storage::fake('public');
    $user = User::query()->create([
        'nombre' => 'Usuario con fotografía',
        'correo' => 'fotografia@example.test',
        'password' => 'ClaveSegura123',
        'activo' => true,
        'foto_perfil' => 'avatars/fotografia.jpg',
    ]);
    Storage::disk('public')->put('avatars/fotografia.jpg', 'imagen');

    $this->actingAs($user)
        ->delete(route('management.account.avatar.delete'))
        ->assertRedirect();

    expect($user->fresh()->foto_perfil)->toBeNull();
    Storage::disk('public')->assertMissing('avatars/fotografia.jpg');
});
