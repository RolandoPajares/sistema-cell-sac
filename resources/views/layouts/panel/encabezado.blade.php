
<header class="admin-topbar">
    <a class="admin-topbar-brand" href="{{ route($panelBrandRoute) }}" title="MD Technology Digital Cell">
            <img class="admin-topbar-logo" src="{{ asset('assets/cell-legacy/img/marca/logoadmin.webp') }}" alt="TECHNOLOGY CELL">
    </a>
    <button class="icon-btn admin-menu-toggle" type="button" aria-label="Abrir menú del panel" aria-controls="adminSidebar" aria-expanded="false" data-admin-sidebar-toggle>
        <i class="bi bi-list"></i>
    </button>
    @if ($panelIsAdministrator)
        <label class="admin-global-search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" data-admin-global-search placeholder="Buscar productos, clientes, campañas..." aria-label="Buscar productos, clientes o campañas">
        </label>
    @else
        <form class="admin-global-search" method="get" action="{{ route('catalog.index') }}" role="search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="q" maxlength="160" placeholder="Buscar en el catálogo" aria-label="Buscar productos en el catálogo">
        </form>
    @endif
    <a class="admin-ai-button" href="{{ route('assistant.private') }}" aria-label="Asistente IA"><i class="bi bi-stars" aria-hidden="true"></i><span>Asistente IA</span></a>
{{-- vista parcial reutilizada con los datos necesarios para este bloque. --}}
    @include('layouts.panel.notificaciones')
    <a class="admin-topbar-icon" href="{{ route('pages.faq') }}" aria-label="Ayuda"><i class="bi bi-question-circle" aria-hidden="true"></i></a>
    <details class="admin-user-menu">
        <summary class="admin-user" aria-label="Abrir menú de usuario">
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
            @if ($panelPhotoUrl = $panelUser?->urlFotografia())
                <img class="admin-avatar admin-avatar--photo" src="{{ $panelPhotoUrl }}" alt="">
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
            @else
                <span class="admin-avatar">{{ $panelUserInitials }}</span>
            @endif
            <span class="admin-user-copy"><b>{{ $panelUser->nombre }}</b><small>Cuenta activa</small></span>
            <i class="bi bi-chevron-down admin-user-chevron" aria-hidden="true"></i>
        </summary>
        <div class="admin-user-menu-panel">
            <a href="{{ route($panelAccountRoute) }}"><i class="bi bi-person-circle" aria-hidden="true"></i><span>Mi perfil</span></a>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
            @if ($panelIsAdministrator)
                <a href="{{ route('management.account.preferences') }}"><i class="bi bi-sliders" aria-hidden="true"></i><span>Preferencias</span></a>
                <a href="{{ route('management.account.security') }}"><i class="bi bi-shield-lock" aria-hidden="true"></i><span>Seguridad de la cuenta</span></a>
                <a href="{{ route('management.account.sessions') }}"><i class="bi bi-pc-display-horizontal" aria-hidden="true"></i><span>Sesiones y dispositivos</span></a>
                <a href="{{ route('management.account.notifications') }}"><i class="bi bi-bell" aria-hidden="true"></i><span>Mis notificaciones</span></a>
                <a href="{{ route('management.account.activity') }}"><i class="bi bi-clock-history" aria-hidden="true"></i><span>Mi actividad reciente</span></a>
            @endif
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
            <form method="post" action="{{ route('logout') }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                @csrf
                <button type="submit"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span>Cerrar sesión</span></button>
            </form>
        </div>
    </details>
</header>
