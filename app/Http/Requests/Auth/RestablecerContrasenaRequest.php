<?php

namespace App\Http\Requests\Auth;

use App\Rules\Auth\ContrasenaCompatibleConHash;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rules\Password;

class RestablecerContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'correo' => ['required', 'email', 'max:160'],
            'token' => ['required', 'string', 'max:255'],
            'password' => ['bail', 'required', 'string', 'max:4096', new ContrasenaCompatibleConHash, 'confirmed', Password::min(12)->letters()->numbers()],
            'password_confirmation' => ['required', 'string', 'max:4096'],
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        if (! $this->expectsJson()) {
            $correo = $this->input('correo');

            throw new HttpResponseException(
                redirect($this->getRedirectUrl())
                    ->withErrors($validator, $this->errorBag)
                    ->withInput(['correo' => is_string($correo) ? $correo : ''])
            );
        }

        parent::failedValidation($validator);
    }
}
