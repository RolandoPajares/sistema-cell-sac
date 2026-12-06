<?php

use App\Http\Requests\Auth\RegistroRequest;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;

it('applies the security headers without changing the health response', function (): void {
    $response = $this->get('/up');

    $response
        ->assertOk()
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
        ->assertHeader('X-Download-Options', 'noopen');

    expect($response->headers->get('Content-Security-Policy'))->not->toContain("script-src 'self' 'unsafe-inline'");
});

it('requires twelve characters for newly registered passwords', function (): void {
    $rules = (new RegistroRequest)->rules();
    $passwordRule = $rules['password'][2];

    expect(validator(['password' => 'Abcdef12345'], ['password' => [$passwordRule]])->fails())->toBeTrue()
        ->and(validator(['password' => 'Abcdef123456'], ['password' => [$passwordRule]])->passes())->toBeTrue();
});

it('does not enumerate accounts when requesting a password reset', function (): void {
    Notification::fake();
    $user = User::factory()->create(['correo' => 'reset@example.test']);

    $existingResponse = $this->post(route('password.email'), ['correo' => $user->correo]);
    $missingResponse = $this->post(route('password.email'), ['correo' => 'missing@example.test']);

    $existingResponse->assertSessionHas('status', 'Si la cuenta existe, recibirás instrucciones para restablecer tu contraseña.');
    $missingResponse->assertSessionHas('status', 'Si la cuenta existe, recibirás instrucciones para restablecer tu contraseña.');
    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertCount(1);
});

it('hashes, expires, consumes, and revokes password reset tokens', function (): void {
    Notification::fake();
    $user = User::factory()->create(['correo' => 'reset-flow@example.test']);
    $this->post(route('password.email'), ['correo' => $user->correo])->assertSessionHas('status');

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    expect($token)->toBeString()
        ->and(DB::table('password_reset_tokens')->where('email', $user->correo)->value('token'))->not->toBe($token);

    $sessionTableExists = false;
    if (Schema::hasTable('sesiones_usuarios')) {
        $sessionTableExists = true;
        DB::table('sesiones_usuarios')->insert([
            'usuario_id' => $user->getKey(),
            'resumen_identificador' => str_repeat('a', 64),
            'agente_usuario' => 'security-test',
            'direccion_ip' => '127.0.0.1',
            'creado_en' => now(),
            'ultimo_acceso' => now(),
            'revocada_en' => null,
            'actualizado_en' => now(),
        ]);
    }

    $this->post(route('password.update'), [
        'correo' => $user->correo,
        'token' => $token,
        'password' => 'NuevaClaveSegura123',
        'password_confirmation' => 'NuevaClaveSegura123',
    ])->assertRedirect(route('login'));

    expect(DB::table('password_reset_tokens')->where('email', $user->correo)->exists())->toBeFalse()
        ->and(Hash::check('NuevaClaveSegura123', $user->refresh()->resumen_contrasena))->toBeTrue();

    if ($sessionTableExists) {
        expect(DB::table('sesiones_usuarios')->where('usuario_id', $user->getKey())->whereNull('revocada_en')->exists())->toBeFalse();
    }

    $this->post(route('password.update'), [
        'correo' => $user->correo,
        'token' => $token,
        'password' => 'OtraClaveSegura123',
        'password_confirmation' => 'OtraClaveSegura123',
    ])->assertSessionHasErrors('correo');
});

it('rejects an expired password reset token', function (): void {
    Notification::fake();
    $user = User::factory()->create(['correo' => 'expired-reset@example.test']);
    $this->post(route('password.email'), ['correo' => $user->correo]);

    $token = null;
    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });
    DB::table('password_reset_tokens')->where('email', $user->correo)->update([
        'created_at' => Carbon::now()->subMinutes(61),
    ]);

    $this->post(route('password.update'), [
        'correo' => $user->correo,
        'token' => $token,
        'password' => 'NuevaClaveSegura123',
        'password_confirmation' => 'NuevaClaveSegura123',
    ])->assertSessionHasErrors('correo');
});
