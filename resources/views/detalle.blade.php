@extends('layouts.app')

@section('title', $producto['page_title'])
@section('body_class', 'page-detalle')

@section('content')
<x-breadcrumb :current="$producto['breadcrumb']" middleLabel="Tienda" :middleHref="route('tienda')" />

<section class="product-hero">
  <div class="gallery">
    <h1 class="product-title">{{ $producto['full_title'] }}</h1>
    <p class="subtitle">{{ $producto['subtitle'] }}</p>

    {{-- Galería más grande con Zoom interactivo al cursor + botón de Zoom Lightbox --}}
    <div class="hero-image-stage" id="heroImageStage" title="Mueve el cursor para hacer zoom o haz clic para ampliar">
      <img class="hero-image"
           id="heroProductImage"
           src="{{ asset($producto['gallery'][0]['src']) }}"
           alt="{{ $producto['gallery'][0]['alt'] }}">

      <button type="button" class="stage-zoom-btn" id="openZoomModalBtn" aria-label="Ampliar imagen">
        <i data-lucide="zoom-in" aria-hidden="true"></i>
        <span>Zoom</span>
      </button>
    </div>

    <div class="thumbs">
      @foreach ($producto['gallery'] as $index => $img)
        <button type="button"
                class="thumb {{ $index === 0 ? 'active' : '' }}"
                data-image="{{ $index }}"
                data-src="{{ asset($img['src']) }}"
                data-alt="{{ $img['alt'] }}"
                aria-label="Ver imagen {{ $index + 1 }}">
          <img src="{{ asset($img['src']) }}" alt="{{ $img['alt'] }}">
        </button>
      @endforeach
      <button type="button" class="next" id="nextThumbBtn" aria-label="Siguiente imagen">
        <i data-lucide="chevron-right" aria-hidden="true"></i>
      </button>
    </div>
  </div>

  <aside class="offer spotlight-card" data-price-bob="{{ $producto['price_bob'] }}" data-old-bob="{{ $producto['old_price_bob'] }}">
    <div class="offer-price-head">
      <p class="old-price js-price-bob" id="oldPriceDisplay" data-bob="{{ number_format($producto['old_price_bob'], 2, '.', '') }}">
        Bs. {{ number_format($producto['old_price_bob'], 2, '.', '') }}
      </p>
      @if (!empty($producto['discount_label']))
        <span class="discount discount--animated" aria-label="En descuento {{ $producto['discount_label'] }}">
          <i data-lucide="tag" aria-hidden="true"></i>
          <span>{{ $producto['discount_label'] }}</span>
        </span>
      @endif
    </div>
    <div class="price-line">
      <span class="price js-price-bob" id="priceDisplay" data-bob="{{ number_format($producto['price_bob'], 2, '.', '') }}">
        Bs. {{ number_format($producto['price_bob'], 2, '.', '') }}
      </span>
    </div>
    <hr>
    <ul>
      @foreach ($producto['features'] as $feat)
        <li>{{ $feat }}</li>
      @endforeach
    </ul>
    <x-button variant="primary"
              size="lg"
              class="btn-block js-add-cart"
              icon="shopping-cart"
              data-slug="{{ $producto['slug'] }}"
              data-title="{{ $producto['full_title'] }}"
              data-category="{{ $producto['category'] }}"
              data-img="{{ asset($producto['gallery'][0]['src']) }}"
              data-price="{{ number_format($producto['price_bob'], 2, '.', '') }}">
      Quiero Esta Oferta
    </x-button>
    <x-button variant="whatsapp"
              size="md"
              class="btn-block js-whatsapp-btn"
              icon="message-circle"
              data-title="{{ $producto['full_title'] }}">
      Consultar por WhatsApp
    </x-button>
    <hr>
    <div class="secure-payments-box">
      <div class="secure">
        <span class="secure-title">
          <i data-lucide="shield-check" aria-hidden="true"></i>
          Compra 100% Segura
        </span>
        <small>Tus datos y descarga están protegidos</small>
      </div>
      <div class="payment-badges" aria-label="Métodos de pago disponibles: QR Simple, Visa, Mastercard y PayPal">
        <span class="pay-pill pay-pill--qr" title="Pago con QR Simple">
          <i data-lucide="qr-code" aria-hidden="true"></i>
          <span>QR Simple</span>
        </span>
        <span class="pay-pill pay-pill--visa" title="Visa">
          <svg viewBox="0 0 64 22" width="46" height="16" aria-hidden="true" focusable="false">
            <text x="32" y="17" text-anchor="middle" fill="#1A1F71" font-family="Arial, sans-serif" font-weight="900" font-style="italic" font-size="18" letter-spacing="1">VISA</text>
          </svg>
        </span>
        <span class="pay-pill pay-pill--mc" title="Mastercard">
          <svg viewBox="0 0 42 26" width="32" height="20" aria-hidden="true" focusable="false">
            <circle cx="15" cy="13" r="10" fill="#EB001B"/>
            <circle cx="27" cy="13" r="10" fill="#F79E1B" fill-opacity="0.92"/>
          </svg>
          <span class="pay-mc-label">Mastercard</span>
        </span>
        <span class="pay-pill pay-pill--paypal" title="PayPal">
          <svg viewBox="0 0 88 24" width="68" height="18" aria-hidden="true" focusable="false">
            <text x="44" y="17" text-anchor="middle" font-family="Arial, sans-serif" font-weight="900" font-style="italic" font-size="15.5">
              <tspan fill="#003087">Pay</tspan><tspan fill="#0079C1">Pal</tspan>
            </text>
          </svg>
        </span>
      </div>
    </div>
  </aside>
</section>

<section class="trust anim-up">
  <div class="trust-item">
    <span class="trust-icon"><i data-lucide="award" aria-hidden="true"></i></span>
    <div><strong>Calidad Profesional</strong><small>Recursos confiables</small></div>
  </div>
  <div class="trust-item">
    <span class="trust-icon"><i data-lucide="zap" aria-hidden="true"></i></span>
    <div><strong>Acceso Inmediato</strong><small>Descarga al instante</small></div>
  </div>
  <div class="trust-item">
    <span class="trust-icon"><i data-lucide="file-spreadsheet" aria-hidden="true"></i></span>
    <div><strong>Formatos Editables</strong><small>Excel, Word y más</small></div>
  </div>
  <div class="trust-item">
    <span class="trust-icon"><i data-lucide="shield-check" aria-hidden="true"></i></span>
    <div><strong>Compra 100% Segura</strong><small>Tu compra protegida</small></div>
  </div>
</section>

{{-- Sección "¿Qué incluye este producto?" sin imágenes raster: diseño moderno con acentos verdes e iconos vectoriales --}}
<section class="includes includes--pro">
  <div class="section-heading">
    <div class="ornament anim-up">— ◇ —</div>
    <h2 class="split-heading">¿Qué incluye este producto?</h2>
    <p class="anim-up">Una solución integral con módulos esenciales para tu desarrollo profesional.</p>
  </div>

  <div class="modules modules--pro">
    @foreach ($producto['modules'] as $mod)
      <article class="module-pro spotlight-card tilt-card anim-card">
        <div class="module-pro-top">
          <span class="module-pro-icon" aria-hidden="true">
            <i data-lucide="{{ $mod['icon'] ?? 'layers' }}"></i>
          </span>
          <span class="module-pro-num">Módulo {{ $mod['num'] }}</span>
        </div>
        <h3>{{ $mod['title'] }}</h3>
        <ul>
          @foreach ($mod['items'] as $item)
            <li>{{ $item }}</li>
          @endforeach
        </ul>
      </article>
    @endforeach
  </div>

  <div class="bonus bonus--pro spotlight-card anim-up">
    <div class="bonus-icon-badge" aria-hidden="true">
      <i data-lucide="gift"></i>
    </div>
    <div>
      <h3>{{ $producto['bonus']['title'] }}</h3>
      <strong>{{ $producto['bonus']['subtitle'] }}</strong>
    </div>
    <p>{{ $producto['bonus']['desc'] }}</p>
    <span class="bonus-badge"><i data-lucide="star" aria-hidden="true"></i> {{ $producto['bonus']['badge'] }}</span>
  </div>
</section>

<section class="faq faq--detalle" id="faq">
  <div class="section-heading anim-up">
    <div class="ornament">— ◇ —</div>
    <h2 class="split-heading">Preguntas Frecuentes</h2>
    <p>Resolvemos tus dudas</p>
  </div>
  <x-faq-list :faqs="$faqs" icon="chevron-down" itemClass="anim-up" />
</section>

<section class="cta anim-up">
  <div class="cta-inner spotlight-card">
    <div class="cta-icon-badge" aria-hidden="true">
      <i data-lucide="rocket"></i>
    </div>
    <div>
      <h2>¡Potencia tu trabajo con Pachabol!</h2>
      <p>Recursos de calidad para ingenieros y profesionales.</p>
    </div>
    <x-button variant="primary"
              size="md"
              href="#"
              class="js-add-cart"
              icon="shopping-cart"
              iconRight="arrow-right"
              data-slug="{{ $producto['slug'] }}"
              data-title="{{ $producto['full_title'] }}"
              data-category="{{ $producto['category'] }}"
              data-img="{{ asset($producto['gallery'][0]['src']) }}"
              data-price="{{ number_format($producto['price_bob'], 2, '.', '') }}">
      Comprar Ahora
    </x-button>
  </div>
</section>

{{-- Modal Lightbox de Zoom --}}
<div class="zoom-modal is-hidden" id="imageZoomModal" role="dialog" aria-modal="true" aria-label="Vista ampliada del recurso">
  <div class="zoom-modal-backdrop" id="zoomModalBackdrop"></div>
  <div class="zoom-modal-content">
    <button type="button" class="zoom-modal-close" id="zoomModalClose" aria-label="Cerrar vista ampliada">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>
    <img id="zoomModalImg" src="{{ asset($producto['gallery'][0]['src']) }}" alt="{{ $producto['gallery'][0]['alt'] }}">
  </div>
</div>
@endsection
