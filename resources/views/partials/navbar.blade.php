@php
  $isDetalle = request()->routeIs('detalle', 'recurso.detalle');
  $isTienda = request()->routeIs('tienda');
  $isComunidad = request()->routeIs('comunidad');
  $isContactos = request()->routeIs('contactos');
@endphp

<header class="site-header" id="mainHeader">
  <a class="brand" href="{{ route('home') }}" aria-label="Recursos Pachabol Inicio">
    <img src="{{ asset('images/Logo moderno de Recursos Pachabol.png') }}" alt="Recursos Pachabol">
  </a>

  <nav class="nav" aria-label="Navegación principal">
    <a class="{{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">
      <i data-lucide="home" aria-hidden="true"></i> <span>Inicio</span>
    </a>

    <a href="{{ route('home') }}#por-que-elegir">Quiénes Somos</a>

    <div class="nav-dropdown-item">
      <a href="{{ route('tienda') }}" class="nav-dropdown-trigger {{ ($isTienda || $isDetalle || $isComunidad) ? 'is-active' : '' }}">
        <span>Recursos</span> <i data-lucide="chevron-down" class="chevron-icon" aria-hidden="true"></i>
      </a>
      <div class="nav-dropdown-menu">
        <a class="nav-dropdown-store-btn" href="{{ route('tienda') }}">
          <span class="store-btn-left">
            <i data-lucide="store" aria-hidden="true"></i>
            <span>Ver Tienda Completa</span>
          </span>
          <i data-lucide="arrow-right" aria-hidden="true"></i>
        </a>

        <a class="nav-dropdown-link nav-dropdown-link--community" href="{{ route('comunidad') }}">
          <span class="nav-dropdown-icon"><i data-lucide="gift" aria-hidden="true"></i></span>
          <span class="nav-dropdown-text">
            <strong>Aportes de la Comunidad</strong>
            <small>Recursos gratuitos compartidos</small>
          </span>
        </a>

        <div class="nav-dropdown-divider"></div>
        <div class="nav-dropdown-caption">Categorías</div>

        <a class="nav-dropdown-link" href="{{ route('tienda', ['categoria' => 'syso']) }}">
          <span class="nav-dropdown-icon"><i data-lucide="hard-hat" aria-hidden="true"></i></span>
          <span class="nav-dropdown-text">
            <strong>SYSO · Seguridad Industrial</strong>
            <small>Manuales SST, IPER y Emergencias</small>
          </span>
        </a>
        <a class="nav-dropdown-link" href="{{ route('tienda', ['categoria' => 'medio-ambiente']) }}">
          <span class="nav-dropdown-icon"><i data-lucide="trees" aria-hidden="true"></i></span>
          <span class="nav-dropdown-text">
            <strong>Medio Ambiente</strong>
            <small>Estudios EIA, Monitoreo e ISO 14001</small>
          </span>
        </a>
        <a class="nav-dropdown-link" href="{{ route('tienda', ['categoria' => 'inocuidad-alimentaria']) }}">
          <span class="nav-dropdown-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
          <span class="nav-dropdown-text">
            <strong>Inocuidad Alimentaria</strong>
            <small>BPM, POES, HACCP e ISO 22000</small>
          </span>
        </a>
        <a class="nav-dropdown-link" href="{{ route('tienda', ['categoria' => 'gestion-empresarial']) }}">
          <span class="nav-dropdown-icon"><i data-lucide="briefcase" aria-hidden="true"></i></span>
          <span class="nav-dropdown-text">
            <strong>Gestión Empresarial</strong>
            <small>Sistema Gerencial 360°™ y KPIs</small>
          </span>
        </a>
      </div>
    </div>

    <a href="{{ request()->routeIs('home') ? '#faq' : route('home') . '#faq' }}">FAQs</a>
    <a class="{{ $isContactos ? 'is-active' : '' }}" href="{{ route('contactos') }}">Contactos</a>
  </nav>

  <div class="header-actions">
    <button type="button" class="currency js-currency-toggle" id="currencyToggle" data-currency="BOB" title="Cambiar moneda en todo el sitio" aria-label="Cambiar moneda">
      <i data-lucide="coins" aria-hidden="true"></i>
      <span id="currencyLabel" class="js-currency-label">BOB / USD</span>
      <i data-lucide="chevron-down" aria-hidden="true"></i>
    </button>

    <div id="authHeaderSlot" data-perfil-url="{{ route('perfil') }}" data-is-perfil="{{ request()->routeIs('perfil') ? '1' : '0' }}">
      @auth
        <a href="{{ route('perfil') }}"
           class="btn btn-outline btn-sm header-profile-btn {{ request()->routeIs('perfil') ? 'is-active' : '' }}"
           id="navProfileBtn">
          <i data-lucide="user-circle" aria-hidden="true"></i>
          <span>Mi Perfil</span>
        </a>
      @else
        <x-button variant="secondary" size="sm" id="loginBtn" icon="user">
          Iniciar Sesión
        </x-button>
      @endauth
    </div>

    <button type="button" class="nav-toggle" id="navToggle" aria-label="Abrir menú" aria-expanded="false" aria-controls="navDrawer">
      <span class="nav-toggle-bar"></span>
      <span class="nav-toggle-bar"></span>
      <span class="nav-toggle-bar"></span>
    </button>
  </div>
</header>

<div class="nav-backdrop" id="navBackdrop" aria-hidden="true"></div>
<aside class="nav-drawer" id="navDrawer" aria-label="Menú móvil" aria-hidden="true">
  <div class="nav-drawer-header">
    <a class="brand" href="{{ route('home') }}">
      <img src="{{ asset('images/Logo moderno de Recursos Pachabol.png') }}" alt="Recursos Pachabol">
    </a>
    <button type="button" class="nav-drawer-close" id="navDrawerClose" aria-label="Cerrar menú">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
  </div>
  <div class="nav-drawer-links">
    <a class="drawer-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}"><i data-lucide="home" aria-hidden="true"></i> Inicio</a>
    @auth
      <a class="drawer-link {{ request()->routeIs('perfil') ? 'is-active' : '' }}" href="{{ route('perfil') }}"><i data-lucide="user-circle" aria-hidden="true"></i> Mi Perfil</a>
    @else
      <button type="button" class="drawer-link" id="drawerLoginBtn"><i data-lucide="log-in" aria-hidden="true"></i> Iniciar Sesión</button>
    @endauth
    <a class="drawer-link drawer-link--highlight {{ $isTienda ? 'is-active' : '' }}" href="{{ route('tienda') }}"><i data-lucide="store" aria-hidden="true"></i> Ver Tienda</a>
    <a class="drawer-link drawer-link--community {{ $isComunidad ? 'is-active' : '' }}" href="{{ route('comunidad') }}">
      <i data-lucide="gift" aria-hidden="true"></i>
      <span>Aportes de la Comunidad</span>
      <span class="drawer-free-badge">Gratis</span>
    </a>
    <a class="drawer-link" href="{{ route('home') }}#por-que-elegir"><i data-lucide="award" aria-hidden="true"></i> Quiénes Somos</a>
    <a class="drawer-link" href="{{ route('home') }}#faq"><i data-lucide="help-circle" aria-hidden="true"></i> FAQs</a>
    <a class="drawer-link {{ $isContactos ? 'is-active' : '' }}" href="{{ route('contactos') }}"><i data-lucide="mail" aria-hidden="true"></i> Contactos</a>
  </div>
</aside>
