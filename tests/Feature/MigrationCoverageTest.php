<?php

use App\Mail\ConfirmacionMensajeContacto;
use App\Models\Catalogo\Categoria;
use App\Models\Catalogo\Producto;
use App\Models\Comunicacion\MensajeContacto;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\SpanishAccessFixture;

it('exposes the public modules migrated from the legacy application', function () {
    $this->withoutExceptionHandling();

    foreach ([
        'home',
        'pages.about',
        'pages.contact',
        'pages.claims',
        'pages.privacy',
        'pages.terms',
        'pages.faq',
        'catalog.index',
        'catalog.menu',
        'recommendations',
        'smart.optimizer',
        'assistant',
        'seo.robots',
        'seo.sitemap',
        'seo.merchant-feed',
        'login',
        'register',
        'password.request',
    ] as $route) {
        $this->get(route($route))->assertOk();
    }
});

it('stores contact requests through the Laravel service flow', function () {
    $this->post(route('pages.contact.store'), [
        'nombre' => 'Cliente de prueba',
        'contacto' => 'cliente@example.test',
        'mensaje' => '¿Tienen disponibilidad de un equipo?',
    ])->assertRedirect();

    expect(MensajeContacto::query()->count())->toBe(1);
    $this->assertDatabaseHas('mensajes_contacto', [
        'contacto' => 'cliente@example.test',
        'estado' => 'Nuevo',
    ]);
});

it('queues contact confirmation only for email contacts', function (): void {
    Mail::fake();

    $this->post(route('pages.contact.store'), [
        'nombre' => 'Cliente con correo',
        'contacto' => 'correo@example.test',
        'mensaje' => 'Consulta con confirmación.',
    ])->assertRedirect();

    Mail::assertQueued(ConfirmacionMensajeContacto::class, fn (ConfirmacionMensajeContacto $mail): bool => $mail->hasTo('correo@example.test'));

    $this->post(route('pages.contact.store'), [
        'nombre' => 'Cliente telefónico',
        'contacto' => '+51999999999',
        'mensaje' => 'Consulta sin correo.',
    ])->assertRedirect();

    Mail::assertQueuedCount(1);
});

it('calculates an optimizer proposal from active catalog stock', function () {
    $category = Categoria::factory()->create(['nombre' => 'Celulares']);
    Producto::factory()->create([
        'categoria_id' => $category->id,
        'categoria' => 'Celulares',
        'precio' => 500,
        'existencias' => 2,
        'nombre' => 'Equipo optimizador',
    ]);

    $this->get(route('smart.optimizer', ['presupuesto' => 500]))
        ->assertOk()
        ->assertSee('Equipo optimizador');
});

it('protects administrative catalog modules by role', function () {
    $admin = SpanishAccessFixture::user('administrador');
    $marketing = SpanishAccessFixture::user('marketing');

    $this->actingAs($admin)->get(route('management.categories'))->assertOk();
    $this->actingAs($marketing)->get(route('management.categories'))->assertForbidden();
});

it('exports authorized report data as an Excel-compatible CSV', function () {
    $admin = SpanishAccessFixture::user('administrador');

    $response = $this->actingAs($admin)->get(route('management.reports.export'));

    $response
        ->assertOk()
        ->assertDownload('reporte-pedidos.csv')
        ->assertStreamed();

    expect($response->streamedContent())->toContain('id,usuario_id,subtotal,descuento,total,estado,creado_en');
});

it('forbids customer roles from exporting internal reports', function () {
    $customer = User::factory()->create(['rol' => 'cliente_minorista']);

    $this->actingAs($customer)
        ->get(route('management.reports.export'))
        ->assertForbidden();
});
