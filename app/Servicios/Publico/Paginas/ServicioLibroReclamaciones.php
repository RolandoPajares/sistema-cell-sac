<?php

namespace App\Servicios\Publico\Paginas;

use App\Models\Comercio\Reclamacion;
use App\Models\Comercio\ReclamacionHistorial;
use App\Models\Organizacion\Empresa;
use App\Models\Organizacion\Sede;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class ServicioLibroReclamaciones
{
    public function disponible(): bool
    {
        return Schema::hasTable('reclamaciones')
            && Schema::hasTable('reclamacion_historial')
            && Empresa::query()->where('activo', true)->exists();
    }

    /** @param array<string,mixed> $datos */
    public function registrar(array $datos, ?int $clienteId = null): Reclamacion
    {
        return DB::transaction(function () use ($datos, $clienteId): Reclamacion {
            $empresa = Empresa::query()->where('activo', true)->orderBy('id')->lockForUpdate()->first();
            abort_if($empresa === null, 503, 'El registro de reclamaciones no está disponible en este momento.');
            $sede = Sede::query()->where('empresa_id', $empresa->id)->where('activa', true)->orderBy('id')->first();
            $numero = ((int) Reclamacion::query()->where('empresa_id', $empresa->id)->max('numero_correlativo')) + 1;
            $registrado = CarbonImmutable::now(config('app.timezone', 'America/Lima'));
            $reclamacion = Reclamacion::query()->create([
                'empresa_id' => $empresa->id, 'sede_id' => $sede?->id, 'cliente_id' => $clienteId,
                'numero_correlativo' => $numero, 'codigo' => sprintf('LR-%s-%06d', $registrado->format('Y'), $numero),
                'token_acceso_publico' => hash('sha256', Str::random(80)), 'nombres_apellidos' => $datos['nombres_apellidos'],
                'tipo_documento' => $datos['tipo_documento'], 'numero_documento' => $datos['numero_documento'], 'celular' => $datos['celular'],
                'correo_electronico' => $datos['correo_electronico'], 'domicilio' => $datos['domicilio'], 'es_menor_edad' => $datos['es_menor_edad'] ?? false,
                'representante_nombres' => $datos['representante_nombres'] ?? null, 'representante_tipo_documento' => $datos['representante_tipo_documento'] ?? null,
                'representante_numero_documento' => $datos['representante_numero_documento'] ?? null, 'tipo' => $datos['tipo'], 'bien_tipo' => $datos['bien_tipo'],
                'bien_descripcion' => $datos['bien_descripcion'], 'monto_reclamado' => $datos['monto_reclamado'] ?? null, 'detalle' => $datos['detalle'],
                'solucion_solicitada' => $datos['solucion_solicitada'], 'conformidad' => true, 'conformidad_registrada_en' => $registrado,
                'proveedor_razon_social' => $empresa->razon_social ?: $empresa->nombre_comercial, 'proveedor_ruc' => $empresa->ruc,
                'proveedor_domicilio' => $sede?->direccion, 'registrado_en' => $registrado, 'fecha_limite_respuesta' => $this->fechaLimite($registrado),
                'estado' => 'pendiente', 'correo_confirmacion_solicitado' => (bool) ($datos['enviar_copia'] ?? false),
            ]);
            ReclamacionHistorial::query()->create(['reclamacion_id' => $reclamacion->id, 'accion' => 'creada', 'estado_nuevo' => 'pendiente', 'detalle' => 'Registro público de reclamación.']);

            return $reclamacion->fresh(['empresa', 'sede']);
        }, 3);
    }

    public function fechaLimite(CarbonImmutable $inicio): string
    {
        $fecha = $inicio->startOfDay();
        $dias = 0;
        while ($dias < 15) {
            $fecha = $fecha->addDay();
            if ($fecha->isWeekday()) {
                $dias++;
            }
        }

        return $fecha->toDateString();
    }
}
