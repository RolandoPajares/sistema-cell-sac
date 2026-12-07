<p>Hemos registrado tu {{ $reclamacion->tipo }}.</p>
<p>Código: <strong>{{ $reclamacion->codigo }}</strong></p>
<p>Fecha de registro: {{ $reclamacion->registrado_en?->format('d/m/Y H:i') }}</p>
<p>Plazo máximo de respuesta: {{ $reclamacion->fecha_limite_respuesta?->format('d/m/Y') }}</p>
