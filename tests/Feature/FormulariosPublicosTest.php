<?php

use App\Mail\ConfirmacionReclamacion;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Tests\SpanishAccessFixture;

function datosReclamacionPublica(array $cambios = []): array
{
    return array_replace([
        'nombres_apellidos' => 'Cliente de pruebas',
        'tipo_documento' => 'DNI',
        'numero_documento' => '01234567',
        'celular' => '+51 900 000 000',
        'correo_electronico' => 'reclamacion@example.test',
        'domicilio' => 'Avenida de prueba 123',
        'tipo' => 'queja',
        'bien_tipo' => 'servicio',
        'bien_descripcion' => 'Entrega de prueba',
        'monto_reclamado' => '21.95',
        'detalle' => 'La entrega se programó para una fecha diferente.',
        'solucion_solicitada' => 'Actualizar la fecha de entrega.',
        'conformidad' => '1',
    ], $cambios);
}

function prepararReclamacionesPublicas(): void
{
    $scope = SpanishAccessFixture::organization();
    DB::table('empresas')->where('id', $scope['empresa_id'])->update(['ruc' => '20000000000']);

    Schema::create('reclamaciones', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('empresa_id')->constrained('empresas');
        $table->foreignId('sede_id')->nullable()->constrained('sedes');
        $table->foreignId('cliente_id')->nullable()->constrained('clientes');
        $table->unsignedBigInteger('numero_correlativo');
        $table->unique(['empresa_id', 'numero_correlativo']);
        $table->string('codigo', 40)->unique();
        $table->char('token_acceso_publico', 64)->unique();
        $table->string('nombres_apellidos', 180);
        $table->string('tipo_documento', 5);
        $table->string('numero_documento', 30);
        $table->string('celular', 30);
        $table->string('correo_electronico', 180);
        $table->string('domicilio', 255);
        $table->boolean('es_menor_edad')->default(false);
        $table->string('representante_nombres', 180)->nullable();
        $table->string('representante_tipo_documento', 5)->nullable();
        $table->string('representante_numero_documento', 30)->nullable();
        $table->string('tipo', 20);
        $table->string('bien_tipo', 20);
        $table->string('bien_descripcion', 255);
        $table->decimal('monto_reclamado', 12, 2)->nullable();
        $table->text('detalle');
        $table->text('solucion_solicitada');
        $table->boolean('conformidad');
        $table->dateTime('conformidad_registrada_en');
        $table->string('proveedor_razon_social', 180);
        $table->string('proveedor_ruc', 20)->nullable();
        $table->string('proveedor_domicilio', 255)->nullable();
        $table->dateTime('registrado_en');
        $table->date('fecha_limite_respuesta');
        $table->string('estado', 20);
        $table->boolean('correo_confirmacion_solicitado')->default(false);
        $table->boolean('correo_confirmacion_enviado')->default(false);
        $table->timestamps();
    });

    Schema::create('reclamacion_historial', function (Blueprint $table): void {
        $table->id();
        $table->foreignId('reclamacion_id')->constrained('reclamaciones');
        $table->string('accion', 80);
        $table->string('estado_nuevo', 20);
        $table->string('detalle', 500);
        $table->dateTime('creado_en')->useCurrent();
    });
}

it('rechaza contactos sin un canal válido y mensajes que superan el límite', function (): void {
    Mail::fake();

    $this->postJson(route('pages.contact.store'), [
        'nombre' => 'Cliente de pruebas',
        'contacto' => 'Sin contacto',
        'mensaje' => str_repeat('a', 2001),
    ])->assertUnprocessable()->assertJsonValidationErrors(['contacto', 'mensaje']);

    $this->from(route('pages.contact'))->followingRedirects()->post(route('pages.contact.store'), [
        'contacto' => ['cliente@example.test'],
    ])->assertOk()->assertSee('id="contact-email-error"', false);

    $this->assertDatabaseEmpty('mensajes_contacto');
    Mail::assertNothingQueued();
});

it('rechaza un nombre de una sola palabra y un celular con longitud incorrecta en contacto', function (): void {
    Mail::fake();

    $this->postJson(route('pages.contact.store'), [
        'nombre' => 'María', 'contacto' => '98765432', 'mensaje' => 'Consulta de prueba',
    ])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'contacto']);

    $this->assertDatabaseEmpty('mensajes_contacto');
});

it('valida el nombre del reclamante, su celular y el de su representante cuando corresponde', function (): void {
    $this->postJson(route('pages.claims.store'), datosReclamacionPublica([
        'nombres_apellidos' => 'Carla 123', 'celular' => '+51 9876543210',
        'correo_electronico' => 'cliente@ejemplo', 'es_menor_edad' => '1',
        'representante_nombres' => '98765', 'representante_tipo_documento' => 'DNI', 'representante_numero_documento' => '12345678',
    ]))->assertUnprocessable()->assertJsonValidationErrors(['nombres_apellidos', 'celular', 'correo_electronico', 'representante_nombres']);
});

it('rechaza el registro con un nombre numérico y un correo sin dominio completo', function (): void {
    $this->postJson(route('register.store'), [
        'nombre' => '3455', 'correo' => 'cliente@ejemplo', 'tipo_cliente' => 'minorista',
        'password' => 'PruebaSegura123', 'password_confirmation' => 'PruebaSegura123',
    ])->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'correo']);

    $this->assertDatabaseEmpty('usuarios');
});

it('conserva el correo y excluye las credenciales de los datos anteriores del restablecimiento', function (): void {
    $usuario = User::factory()->create();
    $token = Password::broker()->createToken($usuario);
    $ruta = route('password.reset', ['token' => $token, 'email' => $usuario->correo]);

    $pagina = $this->get($ruta)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer');
    expect($pagina->headers->hasCacheControlDirective('no-store'))->toBeTrue();

    $this->from($ruta)->post(route('password.update'), [
        'correo' => $usuario->correo,
        'token' => $token,
        'password' => 'breve',
        'password_confirmation' => 'breve',
    ])->assertRedirect($ruta)
        ->assertSessionHasErrors('password')
        ->assertSessionHas('_old_input.correo', $usuario->correo)
        ->assertSessionMissing('_old_input.token')
        ->assertSessionMissing('_old_input.password')
        ->assertSessionMissing('_old_input.password_confirmation');
});

it('crea una cuenta funcional con el perfil mayorista pendiente de habilitación', function (): void {
    $organizacion = SpanishAccessFixture::organization();

    $this->post(route('register.store'), [
        'nombre' => 'Comercio de pruebas',
        'correo' => 'Mayorista@Example.test',
        'tipo_cliente' => 'mayorista',
        'ruc' => '20000000001',
        'password' => 'PruebaSegura123',
        'password_confirmation' => 'PruebaSegura123',
        'empresa_id' => $organizacion['empresa_id'] + 1,
    ])->assertRedirect(route('dashboard'))->assertSessionHas('status');

    $this->assertAuthenticated();
    $this->assertDatabaseHas('usuarios', ['correo' => 'mayorista@example.test', 'rol' => 'cliente_mayorista', 'activo' => true]);
    $this->assertDatabaseHas('clientes', [
        'empresa_id' => $organizacion['empresa_id'],
        'tipo' => 'mayorista',
        'tipo_documento' => 'ruc',
        'activo' => false,
        'documento' => '20000000001',
    ]);
});

it('rechaza una contraseña que excede el límite en bytes de bcrypt antes de guardar', function (): void {
    SpanishAccessFixture::organization();
    config()->set('hashing.driver', 'bcrypt');
    $password = str_repeat('á', 36).'1';

    $this->postJson(route('register.store'), [
        'nombre' => 'Cliente de pruebas',
        'correo' => 'longitud@example.test',
        'tipo_cliente' => 'minorista',
        'password' => $password,
        'password_confirmation' => $password,
    ])->assertUnprocessable()->assertJsonValidationErrors('password');

    $this->assertDatabaseMissing('usuarios', ['correo' => 'longitud@example.test']);
});

it('informa cuando el libro está sin habilitar y valida los campos incompatibles', function (): void {
    $this->get(route('pages.claims'))->assertOk()->assertSee('El registro de reclamaciones no está disponible en este momento.');
    $this->post(route('pages.claims.store'), datosReclamacionPublica())->assertServiceUnavailable();

    $this->postJson(route('pages.claims.store'), datosReclamacionPublica([
        'numero_documento' => '1234567',
        'monto_reclamado' => '21.995',
        'es_menor_edad' => '1',
    ]))->assertUnprocessable()->assertJsonValidationErrors([
        'numero_documento', 'monto_reclamado', 'representante_nombres',
        'representante_tipo_documento', 'representante_numero_documento',
    ]);
});

it('registra la reclamación, su primer evento y la constancia privada', function (): void {
    prepararReclamacionesPublicas();
    Mail::fake();

    $this->from(route('pages.claims'))->followingRedirects()->post(route('pages.claims.store'), datosReclamacionPublica([
        'es_menor_edad' => '1',
        'representante_tipo_documento' => 'CE',
    ]))->assertOk()->assertSee('Revisa los campos señalados.')
        ->assertSee('value="queja" checked', false)
        ->assertSee('value="servicio" checked', false)
        ->assertSee('value="CE" selected', false);
    $this->assertDatabaseEmpty('reclamaciones');

    $this->post(route('pages.claims.store'), datosReclamacionPublica([
        'representante_nombres' => 'Campo no aplicable',
        'enviar_copia' => '1',
    ]))->assertRedirect(route('pages.claims'))->assertSessionHas('reclamacion_constancia');

    $constancia = session('reclamacion_constancia');
    $this->assertDatabaseHas('reclamaciones', [
        'codigo' => $constancia['numero'],
        'numero_documento' => '01234567',
        'representante_nombres' => null,
        'correo_confirmacion_enviado' => true,
    ]);
    $this->assertDatabaseHas('reclamacion_historial', ['accion' => 'creada', 'estado_nuevo' => 'pendiente']);
    Mail::assertSent(ConfirmacionReclamacion::class, fn (ConfirmacionReclamacion $mail): bool => $mail->hasTo('reclamacion@example.test'));

    $respuesta = $this->get(route('pages.claims.receipt', [$constancia['numero'], $constancia['token']]))
        ->assertOk()
        ->assertSee($constancia['numero'])
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow');

    expect($respuesta->headers->hasCacheControlDirective('no-store'))->toBeTrue();
});
