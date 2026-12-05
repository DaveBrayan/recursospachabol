@extends('layouts.app')

@section('title', 'Tienda de Recursos Digitales | Recursos Pachabol')
@section('body_class', 'page-tienda')

@section('content')
<section class="store-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
  </div>

  <div class="store-hero-inner">
    <x-breadcrumb current="Tienda de Recursos" class="breadcrumb--store" />

    <div class="store-hero-top">
      <div class="store-hero-copy">
        <span class="tag"><i data-lucide="store" aria-hidden="true"></i> {{ $cms['recStoreTag'] ?? 'Catálogo Técnico Completo' }}</span>
        <h1>{{ $cms['recStoreTitle'] ?? 'Tienda de Recursos Digitales' }}</h1>
        <p>{{ $cms['recStoreDesc'] ?? ('Explora nuestros ' . $totalProductos . ' packs digitales especializados organizados en mosaico con su categoría distintiva.') }}</p>
      </div>

      <div class="store-search-box">
        <x-search-bar formId="storeSearchForm"
                      inputId="storeSearchInput"
                      clearId="storeSearchClear"
                      placeholder="Buscar en la tienda (ej. IPER, HACCP, ISO, 360)..."
                      ariaLabel="Buscar en la tienda" />
      </div>
    </div>

    <div class="store-tabs" id="storeCategoryTabs" role="group" aria-label="Filtrar categorías de tienda">
      <button type="button"
              class="filter {{ ($categoriaActiva === 'todos' || $categoriaActiva === '') ? 'active' : '' }}"
              data-store-filter="todos"
              aria-pressed="{{ ($categoriaActiva === 'todos' || $categoriaActiva === '') ? 'true' : 'false' }}">
        <i data-lucide="layout-grid" aria-hidden="true"></i> Todos ({{ $totalProductos }})
      </button>
      @foreach ($categoriasMeta as $slug => $meta)
        <button type="button"
                class="filter {{ $categoriaActiva === $slug ? 'active' : '' }}"
                data-store-filter="{{ $slug }}"
                aria-pressed="{{ $categoriaActiva === $slug ? 'true' : 'false' }}">
          <i data-lucide="{{ $meta['icon'] }}" aria-hidden="true"></i> {{ $meta['short'] }}
        </button>
      @endforeach
    </div>
  </div>
</section>

<section class="store-catalog" id="storeCatalog" data-search-url="{{ route('api.recursos.buscar') }}">
  <div class="catalog-status is-hidden" id="storeStatusBar" role="status" aria-live="polite">
    <span id="storeStatusText"></span>
    <button type="button" class="catalog-reset-link" id="storeResetLink">Ver todos</button>
  </div>

  {{-- Mosaico unificado 3x3 paginado de 9 en 9 --}}
  <div class="cards cards--mosaic" id="storeMosaicGrid" data-per-page="{{ $perPage }}" aria-busy="false">
    @foreach ($productos as $recurso)
      <div class="mosaic-slot" data-store-item="{{ $recurso['store_category'] }}">
        <x-resource-card :recurso="$recurso" />
      </div>
    @endforeach
  </div>

  <nav class="store-pagination {{ $totalFiltrados === 0 ? 'is-hidden' : '' }}"
       id="storePagination"
       data-current-page="{{ $currentPage }}"
       data-last-page="{{ $lastPage }}"
       aria-label="Paginación de productos de la tienda">
    <span class="pagination-info" id="storePaginationInfo">
      Mostrando {{ $fromItem }}–{{ $toItem }} de {{ $totalFiltrados }} recursos
    </span>

    @if ($lastPage > 1)
      <div class="pagination-list" id="storePaginationList">
        @php
          $baseQuery = ($categoriaActiva !== '' && $categoriaActiva !== 'todos')
              ? ['categoria' => $categoriaActiva]
              : [];
        @endphp

        <a href="{{ route('tienda', array_merge($baseQuery, ['page' => max(1, $currentPage - 1)])) }}"
           class="page-btn page-btn--nav {{ $currentPage <= 1 ? 'is-disabled' : '' }}"
           data-page="{{ max(1, $currentPage - 1) }}"
           aria-disabled="{{ $currentPage <= 1 ? 'true' : 'false' }}"
           aria-label="Página anterior">
          <i data-lucide="chevron-left" aria-hidden="true"></i>
          <span>Anterior</span>
        </a>

        @for ($p = 1; $p <= $lastPage; $p++)
          <a href="{{ route('tienda', array_merge($baseQuery, ['page' => $p])) }}"
             class="page-btn {{ $p === $currentPage ? 'active' : '' }}"
             data-page="{{ $p }}"
             @if ($p === $currentPage) aria-current="page" @endif>
            {{ $p }}
          </a>
        @endfor

        <a href="{{ route('tienda', array_merge($baseQuery, ['page' => min($lastPage, $currentPage + 1)])) }}"
           class="page-btn page-btn--nav {{ $currentPage >= $lastPage ? 'is-disabled' : '' }}"
           data-page="{{ min($lastPage, $currentPage + 1) }}"
           aria-disabled="{{ $currentPage >= $lastPage ? 'true' : 'false' }}"
           aria-label="Página siguiente">
          <span>Siguiente</span>
          <i data-lucide="chevron-right" aria-hidden="true"></i>
        </a>
      </div>
    @else
      <div class="pagination-list is-hidden" id="storePaginationList"></div>
    @endif
  </nav>

  <div class="empty-catalog is-hidden" id="storeEmptyCatalog">
    <i data-lucide="search-x" aria-hidden="true"></i>
    <h3>No encontramos recursos para esa búsqueda</h3>
    <p>Intenta con términos como <strong>SYSO</strong>, <strong>ISO 14001</strong>, <strong>HACCP</strong> o <strong>Excel</strong>.</p>
    <x-button variant="outline" size="sm" id="storeEmptyResetBtn" icon="rotate-ccw">
      Ver todos los recursos
    </x-button>
  </div>
</section>
@endsection
