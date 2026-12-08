<?php

namespace App\Http\Requests\Cuenta\Perfil;

use App\Servicios\Cuenta\Perfil\ServicioDireccionEntrega;
use Illuminate\Foundation\Http\FormRequest;

final class ActualizarDireccionEntregaRequest extends FormRequest
{
    protected $errorBag = 'direccionEntrega';

    protected $redirectRoute = 'account.profile.show';

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ServicioDireccionEntrega::reglas(true);
    }

    public function attributes(): array
    {
        return ServicioDireccionEntrega::atributos();
    }
}
