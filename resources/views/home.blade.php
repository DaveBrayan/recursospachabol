@extends('layouts.app')

@section('title', 'Recursos Pachabol')
@section('body_class', 'page-home')

@section('content')
<section class="hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="hero-copy">
    <span class="tag"><i data-lucide="graduation-cap" aria-hidden="true"></i> Aprende · Trabaja · Crece</span>
    <h1>Recursos Digitales Especializados para Ingenieros</h1>
    <p>Plantillas editables, normativas y herramientas técnicas listas para impulsar tu desarrollo profesional.</p>

    {{-- Buscador AJAX en el Hero (dropdown por encima de stats) --}}
    <div class="hero-search-wrap">
      <x-search-bar formId="heroSearchForm"
                    inputId="heroSearchInput"
                    inputName="q"
                    clearId="heroSearchClear"
                    placeholder="Buscar manuales, matrices IPER, EIA, BPM..."
                    ariaLabel="Buscar recursos digitales"
                    ariaControls="heroSearchSuggestions"
                    btnClass="hero-search-btn" />

      <div class="hero-search-dropdown is-hidden" id="heroSearchSuggestions" role="listbox" aria-label="Sugerencias de búsqueda"></div>
    </div>

    <div class="benefits">
      <span class="benefit"><b><i data-lucide="zap" aria-hidden="true"></i></b> Descarga<br>Inmediata</span>
      <span class="benefit"><b><i data-lucide="file-spreadsheet" aria-hidden="true"></i></b> Formatos<br>Editables</span>
      <span class="benefit"><b><i data-lucide="credit-card" aria-hidden="true"></i></b> Pago QR y<br>Tarjeta</span>
    </div>
  </div>

  {{-- Imagen 3D ocupando todo el lado derecho del Hero con degradado lateral --}}
  <div class="hero-visual">
    <div class="hero-scene" id="heroScene">
      <img class="hero-art--full"
           src="{{ asset('images/hero-recursos-pro.jpg') }}"
           alt="Recursos técnicos 3D para ingenieros: planos, matrices Excel, casco y normativa">

      <div class="hero-float hero-float--kpi" data-depth="16">
        <div class="float-kpi-head">
          <span class="kpi-dot"></span>
          <strong>Matrices & KPIs</strong>
        </div>
        <div class="float-kpi-bars" aria-hidden="true">
          <span></span>
          <span></span>
          <span></span>
          <span></span>
          <span></span>
        </div>
      </div>

      <div class="hero-float hero-float--cloud" data-depth="20">
        <span class="float-cloud-badge">
          <i data-lucide="cloud-download" aria-hidden="true"></i>
        </span>
        <div>
          <strong>11.5 GB</strong>
          <small>Descarga 24/7</small>
        </div>
      </div>

      <div class="hero-float hero-float--files" data-depth="22">
        <div class="float-files-icon">
          <i data-lucide="folder-check" aria-hidden="true"></i>
        </div>
        <div class="float-files-text">
          <strong>+1,800 Archivos</strong>
          <small>Word · Excel · PDF</small>
        </div>
      </div>

      <div class="hero-float hero-float--badge" data-depth="14">
        <i data-lucide="shield-check" aria-hidden="true"></i>
        <span>SST · EIA · BPM</span>
      </div>
    </div>
  </div>
</section>

<section class="stats anim-up" id="statsBar">
  <div class="stat">
    <span class="stat-icon"><i data-lucide="package" aria-hidden="true"></i></span>
    <div><strong data-count="{{ $totalCatalogo ?? 33 }}" data-prefix="+">+{{ $totalCatalogo ?? 33 }}</strong><small>Recursos Especializados</small></div>
  </div>
  <div class="stat">
    <span class="stat-icon"><i data-lucide="files" aria-hidden="true"></i></span>
    <div><strong data-count="1800" data-prefix="+" data-comma="true">+1,800</strong><small>Archivos Disponibles</small></div>
  </div>
  <div class="stat">
    <span class="stat-icon"><i data-lucide="star" aria-hidden="true"></i></span>
    <div><strong data-count="4">4</strong><small>Categorías Técnicas</small></div>
  </div>
  <div class="stat">
    <span class="stat-icon"><i data-lucide="headphones" aria-hidden="true"></i></span>
    <div><strong>Soporte 24/7</strong><small>Atención Profesional</small></div>
  </div>
</section>

<section class="featured" id="recursos">
  <div class="section-heading">
    <div class="ornament anim-up">— ◇ —</div>
    <h2 class="split-heading">Recursos Más Vendidos</h2>
    <p class="anim-up">Los 3 packs favoritos y más descargados por ingenieros y especialistas para implementar de inmediato.</p>
  </div>

  <div class="filters anim-up" id="categorias" role="group" aria-label="Filtrar por categoría">
    @foreach ($categorias as $index => $cat)
      <button type="button"
              class="filter {{ $index === 0 ? 'active' : '' }}"
              data-filter="{{ $cat['slug'] }}"
              aria-pressed="{{ $index === 0 ? 'true' : 'false' }}">
        {{ $cat['label'] }}
      </button>
    @endforeach
  </div>

  <div class="catalog-status is-hidden" id="catalogStatus" role="status" aria-live="polite">
    <span id="catalogStatusText"></span>
    <button type="button" class="catalog-reset-link" id="catalogResetLink">Mostrar todos</button>
  </div>

  <div class="cards cards--bestsellers" id="catalogCards" data-search-url="{{ route('api.recursos.buscar') }}" data-scope="home" aria-busy="false">
    @foreach ($recursos as $recurso)
      <x-resource-card :recurso="$recurso" :bestseller="true" />
    @endforeach
  </div>

  <div class="empty-catalog is-hidden" id="emptyCatalog">
    <i data-lucide="search-x" aria-hidden="true"></i>
    <h3>Sin coincidencias encontradas</h3>
    <p>Prueba con otra palabra clave como <strong>SYSO</strong>, <strong>Ambiental</strong>, <strong>BPM</strong> o <strong>Gerencial</strong>.</p>
    <x-button variant="outline" size="sm" id="emptyResetBtn" icon="rotate-ccw">
      Restablecer filtros
    </x-button>
  </div>

  <div class="featured-store-cta anim-up">
    <x-button variant="outline" size="md" :href="route('tienda')" icon="store" iconRight="arrow-right">
      Ver catálogo completo en la Tienda
    </x-button>
  </div>
</section>

{{-- Banner oscuro Glassmorphism Navy + Esmeralda estilo PachaLab --}}
<section class="why-banner-wrap">
  <div class="why-banner" id="por-que-elegir">
    <div class="why-particles" id="whyParticles" aria-hidden="true"></div>

    <div class="why-banner-copy anim-left">
      <span class="why-pill"><i data-lucide="sparkles" aria-hidden="true"></i> Respaldo Profesional</span>
      <h2 class="split-heading">¿Por qué elegir Pachabol?</h2>
      <p>Recursos técnicos actualizados, editables y verificados para elevar la calidad de tus proyectos de ingeniería y gestión.</p>
      <x-button variant="primary" size="md" :href="route('tienda')" iconRight="arrow-right">
        Explorar Tienda
      </x-button>
    </div>

    <div class="why-pillars">
      <div class="why-pillar spotlight-card tilt-card anim-card">
        <div class="why-pillar-ico"><i data-lucide="award" aria-hidden="true"></i></div>
        <strong>Contenido de calidad</strong>
        <small>Normativa técnica actualizada</small>
      </div>
      <div class="why-pillar spotlight-card tilt-card anim-card">
        <div class="why-pillar-ico"><i data-lucide="zap" aria-hidden="true"></i></div>
        <strong>Descarga inmediata</strong>
        <small>Acceso directo 24/7</small>
      </div>
      <div class="why-pillar spotlight-card tilt-card anim-card">
        <div class="why-pillar-ico"><i data-lucide="headphones" aria-hidden="true"></i></div>
        <strong>Soporte especializado</strong>
        <small>Asesoría directa por WhatsApp</small>
      </div>
      <div class="why-pillar spotlight-card tilt-card anim-card">
        <div class="why-pillar-ico"><i data-lucide="badge-percent" aria-hidden="true"></i></div>
        <strong>Precios competitivos</strong>
        <small>Cupones y packs con ahorro</small>
      </div>
    </div>

    <div class="why-banner-visual anim-right">
      <div class="why-portrait-frame">
        <img src="{{ asset('images/why-engineer-pro.jpg') }}" alt="Ingeniero profesional con herramientas digitales Pachabol" loading="lazy">
        <div class="why-portrait-badge">
          <span class="why-live-dot" aria-hidden="true"></span>
          <span>+1,800 Plantillas Editables</span>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="faq" id="faq">
  <div class="faq-showcase faq-showcase--full anim-left">
    <img class="faq-art--full" src="{{ asset('images/faq-download-pro.jpg') }}" alt="Ilustración de descarga digital inmediata" loading="lazy">
    <div class="faq-showcase-overlay" aria-hidden="true"></div>
    <div class="faq-showcase-badges">
      <span><i data-lucide="zap" aria-hidden="true"></i> Entrega Inmediata</span>
      <span><i data-lucide="shield-check" aria-hidden="true"></i> Pago Protegido</span>
    </div>
  </div>

  <div class="anim-right">
    <div class="faq-head">
      <h2><span class="faq-dot" aria-hidden="true"></span> Preguntas Frecuentes</h2>
      <p>Resuelve tus dudas antes de comprar</p>
    </div>
    <x-faq-list :faqs="$faqs" icon="plus" />
  </div>
</section>
@endsection
