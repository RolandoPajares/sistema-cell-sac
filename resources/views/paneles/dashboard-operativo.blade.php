@extends('layouts.panel.principal')

@section('title', $dashboardTitle)
@section('body_class', $dashboardBodyClass)

@section('content')
<section class="dashboard-page" aria-label="{{ $dashboardTitle }}">
    <header class="dashboard-hero">
        <div>
            <span class="dashboard-eyebrow">Panel operativo</span>
            <h1>{{ $dashboardTitle }}</h1>
            <p>Indicadores de los módulos que puedes consultar dentro de tu alcance autorizado.</p>
        </div>
        <time class="dashboard-date-card" datetime="{{ $dashboardNow->toDateString() }}">
            <span class="dashboard-date-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
            <span><small>Hoy</small><strong>{{ $dashboardNow->format('d/m/Y') }}</strong></span>
        </time>
    </header>

    @if ($indicadores !== [])
        <div class="dashboard-kpi-grid">
            @foreach ($indicadores as $indicador)
                <article class="dashboard-kpi dashboard-kpi--{{ $loop->iteration % 2 === 0 ? 'orders' : 'products' }}">
                    <span class="dashboard-kpi-icon"><i class="bi {{ $indicador['icon'] }}" aria-hidden="true"></i></span>
                    <div><small>{{ $indicador['title'] }}</small><strong>{{ number_format($indicador['value']) }}</strong><span class="dashboard-trend is-neutral">{{ $indicador['label'] }}</span></div>
                </article>
            @endforeach
        </div>
    @endif

    <div class="dashboard-grid dashboard-grid--bottom">
        @forelse ($secciones as $seccion)
            <section class="dashboard-card">
                <header class="dashboard-card-header">
                    <div class="dashboard-card-title"><i class="bi {{ $seccion['icon'] }}" aria-hidden="true"></i>
                        <div><h2>{{ $seccion['title'] }}</h2><p>Resumen de los registros que puedes consultar.</p></div>
                    </div>
                    @if ($seccion['route'])<a href="{{ route($seccion['route']) }}">Ver módulo</a>@endif
                </header>
                <ul class="dashboard-task-list">
                    @foreach ($seccion['metrics'] as $metrica)
                        <li class="dashboard-task dashboard-task--info">
                            <span class="dashboard-task-icon"><i class="bi bi-bar-chart" aria-hidden="true"></i></span>
                            <div><b>{{ number_format($metrica['value']) }}</b><small>{{ $metrica['label'] }}</small></div>
                        </li>
                    @endforeach
                </ul>
                @if ($seccion['recent'] !== [])
                    <div class="dashboard-activity-list">
                        @foreach ($seccion['recent'] as $registro)
                            <article><span class="dashboard-activity-dot"><i class="bi {{ $seccion['icon'] }}" aria-hidden="true"></i></span>
                                <div><b>{{ $registro['label'] }}</b><small>{{ $registro['detail'] }}</small></div>
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>
        @empty
            <section class="dashboard-card">
                <div class="dashboard-empty-state"><i class="bi bi-shield-lock" aria-hidden="true"></i>
                    <strong>No hay indicadores disponibles</strong><span>Consulta el menú para acceder a tus funciones autorizadas.</span>
                </div>
            </section>
        @endforelse
    </div>

    @if ($enlaces !== [])
        <section class="dashboard-card">
            <header class="dashboard-card-header">
                <div class="dashboard-card-title"><i class="bi bi-grid" aria-hidden="true"></i>
                    <div><h2>Accesos rápidos</h2><p>Opciones habilitadas para tu cuenta.</p></div>
                </div>
            </header>
            <div class="dashboard-quick-grid">
                @foreach ($enlaces as $enlace)
                    <a href="{{ route($enlace['route']) }}"><span><i class="bi {{ $enlace['icon'] }}" aria-hidden="true"></i></span><b>{{ $enlace['label'] }}</b></a>
                @endforeach
            </div>
        </section>
    @endif
</section>
@endsection

@push('scripts')
<script src="{{ asset('assets/panel-operativo-inicio.js') }}" defer></script>
@endpush
