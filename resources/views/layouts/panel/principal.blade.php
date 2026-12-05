
<!doctype html>
<html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', 'Panel CELL SAC')</title>
        <link rel="icon" type="image/webp" sizes="64x64" href="{{ asset('assets/cell-legacy/img/marca/favicon-technology-cell.webp') }}">
        <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon_technology_cell.ico') }}">
        <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/cell-legacy/img/marca/apple-touch-icon-technology-cell.webp') }}">
        @vite(['resources/css/layouts/panel/principal.css', 'resources/css/paneles/dashboard.css', 'resources/js/layouts/panel/principal.js', 'resources/js/gestion/index.js', 'resources/js/gestion/comercial/pedidos/index.js', 'resources/js/gestion/finanzas/index.js', 'resources/js/gestion/administracion/organizacion/organizacion.js'])
        <link rel="stylesheet" href="{{ asset('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') }}">
        @stack('styles')
    </head>
    <body class="admin-body admin-theme {{ $panelRoleClass ?? '' }} @yield('body_class')">
        <div class="admin-layout admin-app" data-admin-app data-user-compact-menu="{{ array_key_exists('menu_compacto', $panelUserPreferences) ? ($panelUserPreferences['menu_compacto'] ? '1' : '0') : '' }}">
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
            @include('layouts.panel.menu-dinamico', ['links' => $sidebarLinks ?? []])
            <div class="admin-shell admin-content-shell">
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
                @include('layouts.panel.encabezado')
                <main class="admin-main">
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                    @include('layouts.tienda.mensaje-emergente')
                    @yield('content')
                </main>
            </div>
        </div>
        <div class="sidebar-overlay admin-sidebar-backdrop" data-sidebar-close data-admin-sidebar-close></div>
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
        @include('inteligente.asistente.flotante', ['assistantPage' => route('assistant.private')])

        @stack('scripts')
    </body>
</html>
