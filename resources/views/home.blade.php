@extends('layouts.app')

@section('title', 'Recursos Pachabol')
@section('body_class', 'page-home')

@section('content')
@php
  $heroImgPath = $cms['recHeroImg'] ?? 'images/hero-recursos-pro.jpg';
  $heroImgUrl = str_starts_with($heroImgPath, 'http') ? $heroImgPath : asset(ltrim($heroImgPath, '/'));
  $whyImgPath = $cms['recWhyImg'] ?? 'images/why-corporate-pachabol.jpg';
  $whyImgUrl = str_starts_with($whyImgPath, 'http') ? $whyImgPath : asset(ltrim($whyImgPath, '/'));
  $statRecRaw = $cms['recStatTotalRecursos'] ?? ('+' . ($totalCatalogo ?? 33));
  $statRecNum = (int) (preg_replace('/\D+/', '', $statRecRaw) ?: ($totalCatalogo ?? 33));
  $statArchRaw = $cms['recStatTotalArchivos'] ?? '+1,800';
  $statArchNum = (int) (preg_replace('/\D+/', '', $statArchRaw) ?: 1800);
  $statCatRaw = $cms['recStatTotalCategorias'] ?? '4';
  $statCatNum = (int) (preg_replace('/\D+/', '', $statCatRaw) ?: 4);
@endphp
<section class="hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="hero-copy">
    <span class="tag"><i data-lucide="graduation-cap" aria-hidden="true"></i> {{ $cms['recHeroTag'] ?? 'Aprende · Trabaja · Crece' }}</span>
    <h1>{{ $cms['recHeroTitle'] ?? 'Recursos Digitales Especializados' }}</h1>
    <p>{{ $cms['recHeroDesc'] ?? 'Plantillas editables, normativas y herramientas técnicas listas para impulsar tu desarrollo profesional.' }}</p>

    {{-- Buscador AJAX en el Hero (dropdown por encima de stats) --}}
    <div class="hero-search-wrap">
      <x-search-bar formId="heroSearchForm"
                    inputId="heroSearchInput"
                    inputName="q"
                    clearId="heroSearchClear"
                    :placeholder="$cms['recHeroSearchPlaceholder'] ?? 'Buscar manuales, matrices IPER, EIA, BPM...'"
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
           src="{{ $heroImgUrl }}"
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
          <strong>{{ $statArchRaw }} Archivos</strong>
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
    <div><strong data-count="{{ $statRecNum }}" data-prefix="+">{{ $statRecRaw }}</strong><small>Recursos Especializados</small></div>
  </div>
  <div class="stat">
    <span class="stat-icon"><i data-lucide="files" aria-hidden="true"></i></span>
    <div><strong data-count="{{ $statArchNum }}" data-prefix="+" data-comma="true">{{ $statArchRaw }}</strong><small>Archivos Disponibles</small></div>
  </div>
  <div class="stat">
    <span class="stat-icon"><i data-lucide="star" aria-hidden="true"></i></span>
    <div><strong data-count="{{ $statCatNum }}">{{ $statCatRaw }}</strong><small>Categorías Técnicas</small></div>
  </div>
  <div class="stat">
    <span class="stat-icon"><i data-lucide="headphones" aria-hidden="true"></i></span>
    <div><strong>{{ $cms['recStatSoporte'] ?? 'Soporte 24/7' }}</strong><small>Atención Profesional</small></div>
  </div>
</section>

<section class="featured" id="recursos">
  <div class="section-heading">
    <div class="ornament anim-up">— ◇ —</div>
    <h2 class="split-heading">{{ $cms['recFeaturedTitle'] ?? 'Recursos Más Vendidos' }}</h2>
    <p class="anim-up">{{ $cms['recFeaturedSubtitle'] ?? 'Los 3 packs favoritos y más descargados por especialistas para implementar de inmediato.' }}</p>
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
      <span class="why-pill"><i data-lucide="shield-check" aria-hidden="true"></i> {{ $cms['recWhyPill'] ?? 'Respaldo Profesional' }}</span>
      <h2 class="split-heading">{{ $cms['recWhyTitle'] ?? 'Recursos Pachabol' }}</h2>
      <p>{{ $cms['recWhyDesc'] ?? 'Respaldado por los profesionales de la empresa Pachabol. Recursos técnicos actualizados y verificados para elevar la calidad de tus proyectos.' }}</p>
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
        <div class="why-portrait-logo-chip">
          <img src="{{ asset('images/Logo moderno de Recursos Pachabol.png') }}" alt="Logo Pachabol">
        </div>
        <img class="why-portrait-photo" src="{{ $whyImgUrl }}" alt="Profesional de la empresa Pachabol con traje corporativo" loading="lazy">
        <div class="why-portrait-badge">
          <span class="why-live-dot" aria-hidden="true"></span>
          <span>Profesionales Pachabol</span>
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
