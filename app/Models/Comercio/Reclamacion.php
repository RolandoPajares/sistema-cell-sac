<?php

namespace App\Models\Comercio;

use App\Models\Clientes\Cliente;
use App\Models\Organizacion\Empresa;
use App\Models\Organizacion\Sede;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Reclamacion extends Model
{
    protected $table = 'reclamaciones';

    protected $fillable = [
        'empresa_id', 'sede_id', 'cliente_id', 'numero_correlativo', 'codigo', 'token_acceso_publico', 'nombres_apellidos',
        'tipo_documento', 'numero_documento', 'celular', 'correo_electronico', 'domicilio', 'es_menor_edad',
        'representante_nombres', 'representante_tipo_documento', 'representante_numero_documento', 'tipo', 'bien_tipo',
        'bien_descripcion', 'monto_reclamado', 'detalle', 'solucion_solicitada', 'conformidad', 'conformidad_registrada_en',
        'proveedor_razon_social', 'proveedor_ruc', 'proveedor_domicilio', 'registrado_en', 'fecha_limite_respuesta', 'estado',
        'correo_confirmacion_solicitado', 'correo_confirmacion_enviado',
    ];

    public function getRouteKeyName(): string
    {
        return 'codigo';
    }

    protected function casts(): array
    {
        return [
            'es_menor_edad' => 'boolean', 'conformidad' => 'boolean', 'conformidad_registrada_en' => 'datetime',
            'registrado_en' => 'datetime', 'fecha_limite_respuesta' => 'date', 'monto_reclamado' => 'decimal:2',
            'correo_confirmacion_solicitado' => 'boolean', 'correo_confirmacion_enviado' => 'boolean',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(ReclamacionRespuesta::class);
    }

    public function historial(): HasMany
    {
        return $this->hasMany(ReclamacionHistorial::class)->latest('creado_en');
    }
}
