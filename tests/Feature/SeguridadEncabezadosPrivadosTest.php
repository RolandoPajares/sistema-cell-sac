<?php

use Tests\SpanishAccessFixture;

it('conserva las políticas privadas que declara una respuesta', function (): void {
    Route::get('/prueba-politicas-privadas', fn () => response('Contenido de prueba', headers: [
        'Referrer-Policy' => 'no-referrer',
        'X-Robots-Tag' => 'noindex, nofollow',
        'Cache-Control' => 'private, no-store',
    ]));

    $this->get('/prueba-politicas-privadas')
        ->assertOk()
        ->assertHeader('Referrer-Policy', 'no-referrer')
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('excluye la contraseña actual de la sesión tras un error de validación', function (): void {
    $usuario = SpanishAccessFixture::user('cliente_minorista');

    $this->actingAs($usuario)->from(route('account.profile.show'))->put(route('account.password'), [
        'password_actual' => 'Contraseña ficticia incorrecta',
        'password' => 'ClaveNuevaDePrueba123',
        'password_confirmation' => 'ClaveNuevaDePrueba123',
    ])->assertSessionHasErrors('password_actual')
        ->assertSessionMissing('_old_input.password_actual');
});
