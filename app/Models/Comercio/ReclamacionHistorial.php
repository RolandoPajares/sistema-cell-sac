<?php

namespace App\Models\Comercio;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ReclamacionHistorial extends Model
{
    protected $table = 'reclamacion_historial';

    public $timestamps = false;

    protected $fillable = ['reclamacion_id', 'usuario_id', 'accion', 'estado_anterior', 'estado_nuevo', 'detalle', 'creado_en'];

    protected function casts(): array
    {
        return ['creado_en' => 'datetime'];
    }

    public function reclamacion(): BelongsTo
    {
        return $this->belongsTo(Reclamacion::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
