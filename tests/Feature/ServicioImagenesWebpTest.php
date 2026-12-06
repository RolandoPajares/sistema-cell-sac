<?php

use App\Servicios\Compartidos\Imagenes\ServicioImagenesWebp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

it('convierte una imagen PNG valida a WebP y conserva el archivo en el disco publico', function (): void {
    if (! function_exists('imagewebp')) {
        $this->markTestSkipped('La extensión GD con soporte WebP no está habilitada en este runtime.');
    }

    Storage::fake('public');
    $canvas = imagecreatetruecolor(1, 1);
    ob_start();
    imagepng($canvas);
    $contenido = ob_get_clean();
    imagedestroy($canvas);
    $imagen = UploadedFile::fake()->createWithContent('producto.png', is_string($contenido) ? $contenido : '');

    $ruta = (new ServicioImagenesWebp)->guardarProducto($imagen);

    expect($ruta)->toMatch('/^productos\/[0-9a-f-]+\.webp$/');
    Storage::disk('public')->assertExists($ruta);
    expect(Storage::disk('public')->get($ruta))->toStartWith('RIFF');
});

it('mantiene el flujo de almacenamiento cuando GD no está disponible', function (): void {
    if (function_exists('imagewebp')) {
        $this->markTestSkipped('Este caso solo aplica a runtimes sin soporte GD WebP.');
    }

    Storage::fake('public');
    $imagen = UploadedFile::fake()->create('producto.png', 10, 'image/png');

    $ruta = (new ServicioImagenesWebp)->guardarProducto($imagen);

    expect($ruta)->toStartWith('productos/');
    Storage::disk('public')->assertExists($ruta);
});

it('rejects the image fallback in production without WebP support', function (): void {
    if (function_exists('imagewebp')) {
        $this->markTestSkipped('This case only applies to runtimes without GD WebP support.');
    }

    Config::set('app.env', 'production');
    Storage::fake('public');
    $imagen = UploadedFile::fake()->create('producto.png', 10, 'image/png');

    expect(fn (): string => (new ServicioImagenesWebp)->guardarProducto($imagen))
        ->toThrow(RuntimeException::class, 'La producción requiere GD con soporte WebP');
});
