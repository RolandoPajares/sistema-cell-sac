@extends('layouts.tienda.principal')


{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('body_class', 'modulo-asistente')
{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('title', 'MD Assistant')

{{-- seccion Blade que la plantilla principal mostrara en esta vista. --}}
@section('content')
<section class="smart-page">
    <div class="container narrow">
        <div class="smart-hero">
            <span class="eyebrow">{{ $privado ? 'Asistente del panel' : 'Asistente virtual del catálogo' }}</span>
            <h1><i class="bi bi-robot" aria-hidden="true"></i> MD Assistant</h1>
            <p>Pregunta por un modelo o pide recomendaciones según tu presupuesto. @if($consultarPedidos)También puedes consultar tus pedidos.@endif @if($consultarVentas)Puedes consultar Ventas del mes.@endif</p>
        </div>
        {{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
        @include('inteligente.asistente.chat', ['assistantEndpoint' => $assistantEndpoint ?? route('assistant.ask')])

    </div>
</section>



@endsection

{{-- script del chat: envia las preguntas con fetch sin recargar la pagina. --}}
@push('scripts')
    @vite('resources/js/inteligente/asistente/chat.js')
@endpush
