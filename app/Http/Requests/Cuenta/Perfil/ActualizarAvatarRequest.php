<?php

namespace App\Http\Requests\Cuenta\Perfil;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Define la responsabilidad de la clase ActualizarAvatarRequest dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
class ActualizarAvatarRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    // Comprueba si el usuario actual tiene autorizacion para enviar esta solicitud.
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    // Define las reglas que validan todos los campos recibidos por este formulario.
    public function rules(): array
    {
        return [
            // Valida el campo 'foto_perfil' con las reglas definidas en la instruccion siguiente.
            'foto_perfil' => ['bail', 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4096,max_height=4096'],
        ];
    }

    public function messages(): array
    {
        return [
            'foto_perfil.required' => 'Selecciona una fotografía.',
            'foto_perfil.image' => 'Selecciona una imagen JPG, PNG o WebP.',
            'foto_perfil.mimes' => 'Selecciona una imagen JPG, PNG o WebP.',
            'foto_perfil.max' => 'La fotografía puede pesar hasta 2 MB.',
            'foto_perfil.dimensions' => 'La fotografía puede medir hasta 4096 × 4096 píxeles.',
            'foto_perfil.uploaded' => 'No se pudo subir la fotografía. Verifica que pese hasta 2 MB.',
        ];
    }
}
