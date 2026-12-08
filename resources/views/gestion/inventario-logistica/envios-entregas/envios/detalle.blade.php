@extends('layouts.panel.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'Detalle de envío '.$envio->codigo)
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-inventario-logistica')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
<section class="tc-il tc-il--detalle-envio">
    <header class="tc-il__header">
        <div>
            <span class="tc-il__breadcrumb"><a href="{{ route($desdePedidos ? 'management.orders' : 'management.inventory.preview.shipments') }}">{{ $desdePedidos ? 'Pedidos online' : 'Envíos y entregas' }}</a> <i class="bi bi-chevron-right" aria-hidden="true"></i> Detalle</span>
            <h1><i class="bi bi-truck" aria-hidden="true"></i> {{ $envio->codigo }}</h1>
        </div>
    </header>

    @php
        $entregaHistorica = $envio->pedido?->estado === 'Entregado' && $envio->entregado_en === null;
        $etiquetasEstado = [
            'pendiente' => 'Pendiente',
            'preparando' => 'En preparación',
            'despachado' => 'Despachado',
            'en_transito' => 'En tránsito',
            'entregado' => 'Entregado',
            'incidencia' => 'Incidencia de entrega',
            'cancelado' => 'Cancelado',
        ];
    @endphp
    <div class="tc-il__metrics">
        <article class="tc-il__metric"><span class="tc-il__metric-icon"><i class="bi bi-box-seam" aria-hidden="true"></i></span><div><small>Pedido</small><strong>{{ $envio->pedido?->numeroPublico() ?? '#'.$envio->pedido_id }}</strong>@if ($envio->pedido)<span>{{ $envio->pedido->estado }}</span>@endif</div></article>
        <article class="tc-il__metric tc-il__metric--verde"><span class="tc-il__metric-icon"><i class="bi bi-signpost-split" aria-hidden="true"></i></span><div><small>Estado logístico</small><strong>{{ $entregaHistorica ? 'Entrega histórica' : ($etiquetasEstado[$envio->estado] ?? $envio->estado) }}</strong><span>{{ $envio->modalidad }}</span></div></article>
        <article class="tc-il__metric tc-il__metric--violeta"><span class="tc-il__metric-icon"><i class="bi bi-upc" aria-hidden="true"></i></span><div><small>Seguimiento</small><strong>{{ $envio->numero_seguimiento ?: '—' }}</strong><span>{{ $envio->transportista ?: 'Transportista no registrado' }}</span></div></article>
        <article class="tc-il__metric tc-il__metric--ambar"><span class="tc-il__metric-icon"><i class="bi bi-calendar-event" aria-hidden="true"></i></span><div><small>Entrega estimada</small><strong>{{ $envio->estimado_entrega_en?->format('d/m/Y') ?: '—' }}</strong><span>{{ $envio->almacen?->nombre ?: 'Almacén no registrado' }}</span></div></article>
    </div>

    @if (session('status'))
        <div class="alert alert-success py-2" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger py-2" role="alert">{{ $errors->first() }}</div>
    @endif
    @if ($entregaHistorica)
        <p class="alert alert-info py-2">El pedido figura entregado en el registro anterior. La fecha de entrega no está disponible.</p>
    @endif

    @if ($puedeEditar)
        <section class="tc-il__card tc-il__quick-form tc-il__envio-panel" aria-labelledby="datos-transporte">
            <h2 id="datos-transporte"><i class="bi bi-truck" aria-hidden="true"></i> Transportista y guía</h2>
            <p>Puedes guardar el transportista ahora y completar la guía cuando la recibas.</p>
            <form method="post" action="{{ route($desdePedidos ? 'management.orders.shipment.update' : 'management.inventory.shipments.details.adjust', $envio) }}">
                @csrf
                @method('PATCH')
                <div class="tc-il__form-grid">
                    <label>Transportista
                        <input type="text" name="transportista" value="{{ old('transportista', $envio->transportista) }}" class="form-control" maxlength="120" placeholder="Nombre de la empresa o reparto propio" required>
                        @error('transportista') <span role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Guía del transportista
                        <input type="text" name="numero_seguimiento" value="{{ old('numero_seguimiento', $envio->numero_seguimiento) }}" class="form-control" maxlength="160" placeholder="Número que entrega el transportista">
                        @error('numero_seguimiento') <span role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Servicio
                        <input type="text" name="servicio" value="{{ old('servicio', $envio->servicio) }}" class="form-control" maxlength="120" placeholder="Ej. Entrega a domicilio">
                        @error('servicio') <span role="alert">{{ $message }}</span> @enderror
                    </label>
                    <label>Fecha estimada de entrega
                        <input type="date" name="estimado_entrega_en" value="{{ old('estimado_entrega_en', $envio->estimado_entrega_en?->toDateString()) }}" class="form-control">
                        @error('estimado_entrega_en') <span role="alert">{{ $message }}</span> @enderror
                    </label>
                </div>
                <div class="tc-il__envio-acciones">
                    <button type="submit" class="tc-il__button tc-il__button--primary">Guardar datos de envío</button>
                </div>
            </form>
        </section>
    @endif

    <section class="tc-il__card tc-il__quick-form tc-il__envio-panel" aria-labelledby="destino-envio">
        <h2 id="destino-envio"><i class="bi bi-geo-alt" aria-hidden="true"></i> Dirección de entrega</h2>
        @php($revisionDireccion = data_get($envio->destino_historico, 'revision_direccion'))
        @php($correoCompra = $envio->pedido?->cliente_invitado_correo ?: $envio->pedido?->user?->correo)
        @if ($correoCompra)
            <p>Correo de la compra: <strong>{{ $correoCompra }}</strong></p>
        @endif
        @if ($revisionDireccion === 'confirmada')
            <p>La tienda confirmó el destino.</p>
        @elseif ($revisionDireccion === 'por_corregir')
            <p>Dirección por corregir. Contacta al comprador para confirmar los datos.</p>
        @elseif ($puedeRevisarDireccion)
            <p>Confirma el destino antes de despachar. Si hay dudas, marca la dirección para corregir y contacta al comprador.</p>
        @endif
        @if ($puedeRevisarDireccion)
            <form method="post" action="{{ route($desdePedidos ? 'management.orders.shipment.address.update' : 'management.inventory.shipments.address.adjust', $envio) }}">
                @csrf
                @method('PATCH')
                <div class="tc-il__form-grid">
                    @foreach (['direccion' => ['Dirección', 255], 'departamento' => ['Departamento', 100],
                        'provincia' => ['Provincia', 100], 'distrito' => ['Distrito o localidad', 100],
                        'telefono' => ['Celular de entrega', 21], 'referencia' => ['Referencia', 500]] as $campo => [$etiqueta, $maximo])
                        @php($regla = match ($campo) {
                            'direccion' => \App\Rules\DireccionEntrega::class,
                            'departamento', 'provincia', 'distrito' => \App\Rules\UbicacionEntrega::class,
                            'telefono' => \App\Rules\CelularPeruano::class,
                            default => null,
                        })
                        <label>{{ $etiqueta }}
                            <input type="{{ $campo === 'telefono' ? 'tel' : 'text' }}" name="{{ $campo }}" value="{{ is_string(old($campo, $direccion[$campo] ?? '')) ? old($campo, $direccion[$campo] ?? '') : '' }}" maxlength="{{ $maximo }}" class="form-control" @if ($campo === 'telefono') inputmode="tel" @endif @if ($regla !== null) pattern="{{ $regla::PATRON }}" title="{{ $regla::MENSAJE }}" @endif @error($campo) aria-invalid="true" aria-describedby="destino-error-{{ $campo }}" @enderror>
                            @error($campo) <small id="destino-error-{{ $campo }}" class="text-danger">{{ $message }}</small> @enderror
                        </label>
                    @endforeach
                </div>
                <div class="tc-il__envio-acciones">
                    <button class="tc-il__button tc-il__button--primary" name="revision_direccion" value="confirmada" type="submit">Confirmar dirección</button>
                    <button class="tc-il__button" name="revision_direccion" value="por_corregir" type="submit" formnovalidate>Marcar dirección por corregir</button>
                </div>
            </form>
        @else
            <dl class="tc-il__detail-list">
                <div><dt>Dirección</dt><dd>{{ $direccion['direccion'] ?? 'No registrada' }}</dd></div>
                <div><dt>Ubicación</dt><dd>{{ implode(', ', array_filter([$direccion['distrito'] ?? null, $direccion['provincia'] ?? null, $direccion['departamento'] ?? null])) ?: 'No registrada' }}</dd></div>
                <div><dt>Teléfono de entrega</dt><dd>{{ $direccion['telefono'] ?? 'No registrado' }}</dd></div>
                @if (filled($direccion['referencia'] ?? null))
                    <div><dt>Referencia</dt><dd>{{ $direccion['referencia'] }}</dd></div>
                @endif
            </dl>
        @endif
    </section>

    @if ($estadosOperativos !== [])
        <section class="tc-il__card tc-il__quick-form tc-il__envio-panel" aria-labelledby="avance-envio">
            <h2 id="avance-envio"><i class="bi bi-signpost-split" aria-hidden="true"></i> Registrar movimiento</h2>
            <p>Actualiza el estado cuando el transportista confirme el movimiento.</p>
            <form method="post" action="{{ route($desdePedidos ? 'management.orders.shipment.status.update' : 'management.inventory.shipments.status.update', $envio) }}">
                @csrf
                @method('PATCH')
                <div class="tc-il__form-grid">
                    <label>Estado
                        <select name="estado" class="form-select" required @error('estado') aria-invalid="true" aria-describedby="movimiento-error-estado" @enderror>
                            <option value="">Selecciona un movimiento</option>
                            @foreach (array_intersect_key($etiquetasEstado, array_flip($estadosOperativos)) as $valor => $etiqueta)
                                <option value="{{ $valor }}" @selected(old('estado') === $valor)>{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('estado') <small id="movimiento-error-estado" class="text-danger">{{ $message }}</small> @enderror
                    </label>
                    @if (in_array('entregado', $estadosOperativos, true))
                        <label>Constancia de entrega
                            <input name="constancia_entrega" value="{{ old('constancia_entrega') }}" minlength="5" maxlength="160" class="form-control" placeholder="Referencia del comprobante del transportista" @error('constancia_entrega') aria-invalid="true" aria-describedby="movimiento-error-constancia" @enderror>
                            @error('constancia_entrega') <small id="movimiento-error-constancia" class="text-danger">{{ $message }}</small> @enderror
                        </label>
                    @endif
                    <label class="tc-il__form-full">Nota interna
                        <textarea name="descripcion" maxlength="500" class="form-control" rows="2" placeholder="Ej. El transportista reprogramó la visita" aria-describedby="nota-movimiento-ayuda @error('descripcion') movimiento-error-descripcion @enderror" @error('descripcion') aria-invalid="true" @enderror>{{ old('descripcion') }}</textarea>
                        <small id="nota-movimiento-ayuda">Completa la nota si registras una incidencia.</small>
                        @error('descripcion') <small id="movimiento-error-descripcion" class="text-danger">{{ $message }}</small> @enderror
                    </label>
                </div>
                <div class="tc-il__envio-acciones">
                    <button type="submit" class="tc-il__button tc-il__button--primary">Registrar movimiento</button>
                </div>
            </form>
        </section>
    @endif

    <div class="tc-il__envio-grid">
        <article class="tc-il__card tc-il__envio-panel" aria-labelledby="informacion-envio">
            <div class="tc-il__card-heading"><h2 id="informacion-envio"><i class="bi bi-info-circle" aria-hidden="true"></i> Información del envío</h2></div>
            <dl class="tc-il__detail-list">
                <div><dt>Código</dt><dd>{{ $envio->codigo }}</dd></div>
                <div><dt>Sede</dt><dd>{{ $envio->almacen?->sede?->nombre ?: '—' }}</dd></div>
                <div><dt>Almacén</dt><dd>{{ $envio->almacen?->nombre ?: '—' }}</dd></div>
                <div><dt>Servicio</dt><dd>{{ $envio->servicio ?: '—' }}</dd></div>
                <div><dt>Despachado</dt><dd>{{ $envio->despachado_en?->format('d/m/Y H:i') ?: 'No registrado' }}</dd></div>
                <div><dt>Entregado</dt><dd>{{ $envio->entregado_en?->format('d/m/Y H:i') ?: 'No registrado' }}</dd></div>
            </dl>
        </article>
        <article class="tc-il__card tc-il__envio-panel" aria-labelledby="trazabilidad-envio">
            <div class="tc-il__card-heading">
                <h2 id="trazabilidad-envio"><i class="bi bi-clock-history" aria-hidden="true"></i> Trazabilidad</h2>
                <small>{{ trans_choice('{1} :count evento|[0,*] :count eventos', $envio->eventos->count()) }}</small>
            </div>
            @if ($envio->eventos->isNotEmpty())
                <ol class="tc-il__envio-eventos" role="list">
                    @foreach ($envio->eventos as $evento)
                        @php($constancia = data_get($evento->datos_seguros, 'constancia_entrega'))
                        <li>
                            <div class="tc-il__envio-evento-cabecera">
                                <strong>{{ $etiquetasEstado[$evento->estado] ?? $evento->estado }}</strong>
                                @if ($evento->ocurrido_en)
                                    <time datetime="{{ $evento->ocurrido_en->toIso8601String() }}">{{ $evento->ocurrido_en->format('d/m/Y H:i') }}</time>
                                @endif
                            </div>
                            @if (filled($evento->descripcion))
                                <p>{{ $evento->descripcion }}</p>
                            @endif
                            @if (filled($constancia))
                                <p><strong>Constancia de entrega</strong> {{ $constancia }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="tc-il__empty">No hay eventos registrados para este envío.</p>
            @endif
        </article>
    </div>
</section>
@endsection
