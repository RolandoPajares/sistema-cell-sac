<?php

namespace App\Servicios\Compartidos\Imagenes;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

final class ServicioImagenesWebp
{
    /**
     * Stores a product image as WebP when the GD WebP driver is available.
     *
     * The original upload remains a compatibility fallback for local runtimes
     * that do not have GD enabled yet.
     */
    public function guardarProducto(UploadedFile $imagen): string
    {
        return $this->guardar($imagen, 'productos');
    }

    public function guardarVariante(UploadedFile $imagen): string
    {
        return $this->guardar($imagen, 'variantes');
    }

    public function guardarCampania(UploadedFile $imagen): string
    {
        return $this->guardar($imagen, 'campanas');
    }

    private function guardar(UploadedFile $imagen, string $directorio): string
    {
        if (! function_exists('imagewebp')) {
            if (config('app.env') === 'production') {
                throw new RuntimeException('La producción requiere GD con soporte WebP para cargar imágenes comerciales.');
            }

            $path = $imagen->store($directorio, 'public');

            if (! is_string($path) || $path === '') {
                throw new RuntimeException('No se pudo guardar la imagen del producto.');
            }

            return $path;
        }

        try {
            $source = $this->decodificar($imagen);
        } catch (RuntimeException) {
            return $this->guardarOriginal($imagen, $directorio);
        }

        try {
            imagealphablending($source, false);
            imagesavealpha($source, true);

            ob_start();
            $encoded = imagewebp($source, null, 100);
            $output = ob_get_clean();

            if (! $encoded || ! is_string($output) || $output === '') {
                throw new RuntimeException('No se pudo convertir la imagen del producto a WebP.');
            }

            $path = $directorio.'/'.Str::uuid().'.webp';
            if (! Storage::disk('public')->put($path, $output)) {
                throw new RuntimeException('No se pudo guardar la imagen WebP del producto.');
            }

            return $path;
        } finally {
            imagedestroy($source);
        }
    }

    private function decodificar(UploadedFile $imagen): \GdImage
    {
        $decoder = match ((string) $imagen->getMimeType()) {
            'image/jpeg' => 'imagecreatefromjpeg',
            'image/png' => 'imagecreatefrompng',
            'image/webp' => 'imagecreatefromwebp',
            default => match (strtolower($imagen->getClientOriginalExtension())) {
                'jpg', 'jpeg' => 'imagecreatefromjpeg',
                'png' => 'imagecreatefrompng',
                'webp' => 'imagecreatefromwebp',
                default => null,
            },
        };

        if ($decoder === null || ! function_exists($decoder)) {
            throw new RuntimeException('El formato de imagen no puede convertirse a WebP en este entorno.');
        }

        $source = @$decoder($imagen->getPathname());
        if (! $source instanceof \GdImage) {
            throw new RuntimeException('No se pudo leer la imagen del producto.');
        }

        return $source;
    }

    private function guardarOriginal(UploadedFile $imagen, string $directorio): string
    {
        $path = $imagen->store($directorio, 'public');

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('No se pudo guardar la imagen del producto.');
        }

        return $path;
    }
}
