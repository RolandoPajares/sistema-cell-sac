<?php

namespace App\Models\Comercio;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Define la responsabilidad de la clase EventoEnvioPedido dentro de su módulo.
 *
 * La clase mantiene la responsabilidad que le corresponde dentro de la arquitectura actual.
 */
final class EventoEnvioPedido extends Model
{
    // Usa la tabla 'eventos_envios_pedidos' como origen de los registros de este modelo.
    protected $table = 'eventos_envios_pedidos';

    // Define los campos que pueden asignarse de forma masiva desde formularios o servicios.
    protected $fillable = [
        'envio_pedido_id', 'estado', 'descripcion', 'fuente', 'identificador_externo',
        'ocurrido_en', 'registrado_en', 'datos_seguros',
    ];

    public $timestamps = false;

    /**
     * Ejecuta la operación casts definida por la clase EventoEnvioPedido.
     *
     * @return array Resultado de la operación.
     */
    protected function casts(): array
    {
        return [
            'ocurrido_en' => 'datetime',
            'registrado_en' => 'datetime',
            'datos_seguros' => 'array',
        ];
    }

    public function descripcionPublica(): string
    {
        if (in_array($this->descripcion, ['Datos del transportista actualizados.', 'Dirección confirmada por la tienda.', 'La tienda necesita confirmar los datos de entrega.'], true)) {
            return $this->descripcion;
        }

        return match ($this->estado) {
            'preparando' => 'El pedido está en preparación.',
            'despachado' => 'La tienda despachó el pedido.',
            'en_transito' => 'El envío está en camino.',
            'incidencia' => 'La tienda está revisando una incidencia con el envío.',
            'entregado' => 'Entrega confirmada por la tienda.',
            'cancelado' => 'El envío fue cancelado.',
            default => 'El seguimiento del envío se actualizó.',
        };
    }

    /**
     * Ejecuta la operación envio definida por la clase EventoEnvioPedido.
     *
     * @return BelongsTo Resultado de la operación.
     */
    public function envio(): BelongsTo
    {
        return $this->belongsTo(EnvioPedido::class, 'envio_pedido_id');
    }
}
