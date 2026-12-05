
<header class="site-header">
    <nav class="navbar container">
        <a class="brand" href="{{ route('home') }}">
            <img src="{{ asset('assets/cell-legacy/img/marca/logo.webp') }}" alt="MD Technology Digital Cell">
        </a>
        <button
            class="menu-toggle"
            type="button"
            aria-label="Abrir menú"
            aria-controls="navegacionPrincipal"
            aria-expanded="false"
        >
            <i class="bi bi-list" aria-hidden="true"></i>
        </button>
        <button class="catalog-menu-launcher" type="button" data-catalog-menu-open aria-controls="catalog-menu-drawer" aria-expanded="false">
            <i class="bi bi-grid-3x3-gap" aria-hidden="true"></i><span>Explorar</span>
        </button>
        <div class="navlinks" id="navegacionPrincipal">
            <a class="{{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Inicio</a>
            <a class="{{ request()->routeIs('catalog.*') ? 'active' : '' }}" href="{{ route('catalog.index') }}">Catálogo</a>
            <a class="{{ request()->routeIs('recommendations') ? 'active' : '' }}" href="{{ route('recommendations') }}">SmartMatch</a>
            <a class="{{ request()->routeIs('pages.about') ? 'active' : '' }}" href="{{ route('pages.about') }}">Nosotros</a>
            <a class="{{ request()->routeIs('pages.contact*') ? 'active' : '' }}" href="{{ route('pages.contact') }}">Contacto</a>
            <div class="navlinks__account-actions">
                @if ($headerAuthenticated)
                    <a href="{{ route('dashboard') }}">Mi cuenta</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="navlinks__sign-out" type="submit">Cerrar sesión</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Ingresar</a>
                    <a href="{{ route('register') }}">Registrarme</a>
                @endif
            </div>
        </div>
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
        <form class="header-search" method="get" action="{{ route('catalog.index') }}" role="search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="Buscar productos, marcas..."
                aria-label="Buscar productos o marcas"
            >
        </form>
        <div class="nav-actions">
            <a class="icon-btn" href="{{ route('cart.index') }}" title="Carrito" aria-label="Ver carrito">
                <i class="bi bi-cart3" aria-hidden="true"></i>
                <sup>{{ collect((array) session('cart', []))->sum(fn (mixed $linea): int => is_array($linea) ? (int) ($linea['cantidad'] ?? 0) : (int) $linea) }}</sup>
            </a>
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
            @if ($headerAuthenticated)
                <a class="header-account" href="{{ route('dashboard') }}">
{{-- condicional que muestra este bloque solo cuando se cumple la condicion. --}}
                    @if ($headerUserPhotoUrl)
                        <img class="header-account-avatar" src="{{ $headerUserPhotoUrl }}" alt="">
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
                    @else
                        <i class="bi bi-person-circle" aria-hidden="true"></i>
                    @endif
                    <span><b>Mi cuenta</b><small>{{ $headerUser->nombre }}</small></span>
                </a>
{{-- formulario que recopila datos y los envia a la ruta indicada. --}}
                <form method="post" action="{{ route('logout') }}">
{{-- proteccion CSRF que valida el origen del formulario. --}}
                    @csrf
                    <button
                        class="icon-btn"
                        type="submit"
                        title="Salir"
                        aria-label="Cerrar sesión"
                    >
                        <i class="bi bi-box-arrow-right" aria-hidden="true"></i>
                    </button>
                </form>
{{-- alternativa del condicional cuando la condicion anterior no se cumple. --}}
            @else
                <a class="btn btn-ghost" href="{{ route('login') }}">Ingresar</a>
                <a class="btn btn-primary" href="{{ route('register') }}">Registrarme</a>
            @endif
        </div>
    </nav>
</header>
