<?php

use App\Http\Requests\Auth\RegistroRequest;

it('applies the security headers without changing the health response', function (): void {
    $this->get('/up')
        ->assertOk()
        ->assertHeader('Content-Security-Policy')
        ->assertHeader('X-Permitted-Cross-Domain-Policies', 'none')
        ->assertHeader('X-Download-Options', 'noopen');
});

it('requires twelve characters for newly registered passwords', function (): void {
    $rules = (new RegistroRequest)->rules();
    $passwordRule = $rules['password'][2];

    expect(validator(['password' => 'Abcdef12345'], ['password' => [$passwordRule]])->fails())->toBeTrue()
        ->and(validator(['password' => 'Abcdef123456'], ['password' => [$passwordRule]])->passes())->toBeTrue();
});
