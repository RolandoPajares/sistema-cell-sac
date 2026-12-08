<?php

namespace App\Models\Comercio;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ReclamacionRespuesta extends Model
{
    protected $table = 'reclamacion_respuestas';

    public $timestamps = false;

    protected $fillable = ['reclamacion_id', 'usuario_id', 'respuesta', 'acciones_adoptadas', 'respondida_en', 'comunicada_en', 'evidencia_comunicacion'];

    protected function casts(): array
    {
        return ['respondida_en' => 'datetime', 'comunicada_en' => 'datetime'];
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
