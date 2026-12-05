@props(['recurso', 'bestseller' => false])

@php
  $themeMap = [
      'syso' => ['class' => 'cat-syso', 'icon' => 'hard-hat'],
      'medio-ambiente' => ['class' => 'cat-ambiente', 'icon' => 'trees'],
      'inocuidad-alimentaria' => ['class' => 'cat-inocuidad', 'icon' => 'shield-check'],
      'gestion-empresarial' => ['class' => 'cat-gestion', 'icon' => 'briefcase'],
  ];
  $storeCat = $recurso['store_category'] ?? 'syso';
  $catStyle = $themeMap[$storeCat] ?? ['class' => 'cat-syso', 'icon' => 'layers'];
  $isTopSeller = $bestseller && !empty($recurso['seller_highlight']);
@endphp

@if ($bestseller)
<article class="card spotlight-card tilt-card anim-card {{ $catStyle['class'] }} card--bestseller showcase-card {{ $isTopSeller ? 'is-top-seller' : '' }}"
         data-slug="{{ $recurso['slug'] }}"
         data-store-category="{{ $storeCat }}"
         data-categories="{{ implode(',', $recurso['filter_tags'] ?? ['todos']) }}"
         data-title="{{ mb_strtolower($recurso['full_title'] . ' ' . $recurso['category']) }}">
  <div class="bento-media-wrap">
    <div class="bento-price-cutout">
      <div class="bento-price-pill">
        <span class="price js-price-bob" data-bob="{{ number_format($recurso['price_bob'], 2, '.', '') }}">
          Bs. {{ number_format($recurso['price_bob'], 2, '.', '') }}
        </span>
        @if (!empty($recurso['old_price_bob']))
          <span class="card-old-price js-price-bob" data-bob="{{ number_format($recurso['old_price_bob'], 2, '.', '') }}">
            Bs. {{ number_format($recurso['old_price_bob'], 2, '.', '') }}
          </span>
        @endif
      </div>
    </div>

    @if (!empty($recurso['discount_label']))
      <span class="card-discount discount--animated bento-discount">
        <i data-lucide="tag" aria-hidden="true"></i>
        <span>{{ $recurso['discount_label'] }}</span>
      </span>
    @endif

    <a href="{{ route('detalle', $recurso['slug']) }}" class="bento-img-link" aria-label="Ver detalles de {{ $recurso['full_title'] }}">
      <img src="{{ asset($recurso['card_img']) }}" alt="{{ $recurso['card_alt'] }}" loading="lazy">
    </a>

    <div class="bento-promo-bar">
      <i data-lucide="zap" aria-hidden="true"></i>
      <span>Descarga Inmediata · Material Verificado</span>
    </div>
  </div>

  <div class="bento-body">
    <div class="bento-tags">
      <span class="bento-tag">{{ $recurso['category'] }}</span>
      <span class="bento-tag">{{ $recurso['files_count'] }}</span>
    </div>

    <div class="bento-actions">
      <x-button variant="outline" size="sm" :href="route('detalle', $recurso['slug'])" icon="eye">
        Ver Detalles
      </x-button>
      <x-button variant="primary"
                size="sm"
                class="js-add-cart"
                icon="shopping-cart"
                data-slug="{{ $recurso['slug'] }}"
                data-title="{{ $recurso['full_title'] }}"
                data-category="{{ $recurso['category'] }}"
                data-img="{{ asset($recurso['card_img']) }}"
                data-price="{{ number_format($recurso['price_bob'], 2, '.', '') }}">
        Agregar al carrito
      </x-button>
    </div>
  </div>
</article>
@else
<article class="card spotlight-card tilt-card anim-card {{ $catStyle['class'] }}"
         data-slug="{{ $recurso['slug'] }}"
         data-store-category="{{ $storeCat }}"
         data-categories="{{ implode(',', $recurso['filter_tags'] ?? ['todos']) }}"
         data-title="{{ mb_strtolower($recurso['full_title'] . ' ' . $recurso['category']) }}">
  <div class="card-media">
    <img src="{{ asset($recurso['card_img']) }}" alt="{{ $recurso['card_alt'] }}" loading="lazy">
    @if (!empty($recurso['discount_label']))
      <span class="card-discount discount--animated">
        <i data-lucide="tag" aria-hidden="true"></i>
        <span>{{ $recurso['discount_label'] }}</span>
      </span>
    @endif
  </div>

  <div class="card-body">
    <div class="card-cat-row">
      <span class="card-cat-pill {{ $catStyle['class'] }}">
        <i data-lucide="{{ $catStyle['icon'] }}" aria-hidden="true"></i>
        <span>{{ $recurso['category'] }}</span>
      </span>
    </div>

    <h3>{{ $recurso['full_title'] }}</h3>
    <p class="card-subtitle">{{ $recurso['subtitle'] }}</p>

    <div class="card-meta">
      <span class="meta-pill"><i data-lucide="files" aria-hidden="true"></i> {{ $recurso['files_count'] }}</span>
      <span class="meta-pill"><i data-lucide="hard-drive" aria-hidden="true"></i> {{ $recurso['size'] }}</span>
      <span class="meta-pill"><i data-lucide="file-check-2" aria-hidden="true"></i> {{ $recurso['format_label'] ?? 'Editable' }}</span>
    </div>
  </div>

  <div class="card-footer">
    <div class="card-pricing">
      @if (!empty($recurso['old_price_bob']))
        <span class="card-old-price js-price-bob" data-bob="{{ number_format($recurso['old_price_bob'], 2, '.', '') }}">
          Bs. {{ number_format($recurso['old_price_bob'], 2, '.', '') }}
        </span>
      @endif
      <span class="price js-price-bob" data-bob="{{ number_format($recurso['price_bob'], 2, '.', '') }}">
        Bs. {{ number_format($recurso['price_bob'], 2, '.', '') }}
      </span>
    </div>

    <div class="card-actions">
      <x-button variant="outline" size="sm" :href="route('detalle', $recurso['slug'])" icon="eye">
        Ver Detalles
      </x-button>
      <x-button variant="primary"
                size="sm"
                class="js-add-cart"
                icon="shopping-cart"
                data-slug="{{ $recurso['slug'] }}"
                data-title="{{ $recurso['full_title'] }}"
                data-category="{{ $recurso['category'] }}"
                data-img="{{ asset($recurso['card_img']) }}"
                data-price="{{ number_format($recurso['price_bob'], 2, '.', '') }}">
        Agregar al carrito
      </x-button>
    </div>
  </div>
</article>
@endif
