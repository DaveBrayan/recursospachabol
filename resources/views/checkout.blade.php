@extends('layouts.app')

@section('title', 'Finalizar Compra y Realizar Pago | Recursos Pachabol')
@section('body_class', 'page-checkout')

@section('content')
@php
  $fullName = trim((string) ($user->name ?? ''));
  $parts = preg_split('/\s+/', $fullName, 2) ?: [];
  $defaultFirst = $user?->first_name ?: ($parts[0] ?? '');
  $defaultLast = $user?->last_name ?: ($parts[1] ?? '');
@endphp

<!-- MISMO ENCABEZADO QUE TIENDA / MI PERFIL -->
<section class="store-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="store-hero-inner">
    <x-breadcrumb current="Finalizar Compra y Pago" class="breadcrumb--store" />

    <div class="store-hero-top store-hero-top--checkout">
      <div class="store-hero-copy">
        <span class="tag"><i data-lucide="shield-check" aria-hidden="true"></i> Pago Seguro · Libélula Bolivia</span>
        <h1>Finalizar Compra y Realizar Pago</h1>
        <p>Inicia sesión, confirma tus datos y realiza tu pago por QR o tarjeta al instante para descargar tus recursos en <strong>Mi Perfil</strong>.</p>
      </div>

      <div class="checkout-stepper" aria-label="Pasos de compra">
        <div class="checkout-stepper-item {{ $user ? 'is-done' : 'is-active' }}" id="chkStepper1">
          <span class="checkout-stepper-dot">1</span>
          <div>
            <strong>Cuenta</strong>
            <small>{{ $user ? 'Sesión activa' : 'Inicia sesión' }}</small>
          </div>
        </div>
        <div class="checkout-stepper-item {{ $user ? 'is-active' : '' }}" id="chkStepper2">
          <span class="checkout-stepper-dot">2</span>
          <div>
            <strong>Datos</strong>
            <small>Nombre y correo</small>
          </div>
        </div>
        <div class="checkout-stepper-item" id="chkStepper3">
          <span class="checkout-stepper-dot">3</span>
          <div>
            <strong>Pago</strong>
            <small>Descarga inmediata</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- CONTENIDO CENTRADO CON ANCHO ESTÁNDAR DE LA WEB (1320px) -->
<section class="checkout-section"
         id="checkoutWorkspace"
         data-authenticated="{{ $user ? '1' : '0' }}"
         data-register-url="{{ route('api.checkout.registrar') }}"
         data-verify-url="{{ route('api.checkout.verificar') }}"
         data-paypal-enabled="{{ !empty($paypalReady) ? '1' : '0' }}"
         data-paypal-client-id="{{ $paypalClientId ?? '' }}"
         data-paypal-create-url="{{ route('api.checkout.paypal.create') }}"
         data-paypal-capture-url="{{ route('api.checkout.paypal.capture') }}"
         data-login-url="{{ route('api.auth.login') }}"
         data-signup-url="{{ route('api.auth.register') }}"
         data-perfil-url="{{ route('perfil') }}"
         data-tienda-url="{{ route('tienda') }}">

  <!-- ESTADO CARRITO VACÍO -->
  <div class="checkout-empty-state is-hidden" id="checkoutEmptyState">
    <div class="checkout-empty-icon"><i data-lucide="shopping-bag" aria-hidden="true"></i></div>
    <h2>Tu carrito está vacío</h2>
    <p>Agrega uno o más packs técnicos desde nuestra tienda antes de generar tu QR de pago.</p>
    <a href="{{ route('tienda') }}" class="btn btn-primary btn-lg">
      <i data-lucide="store" aria-hidden="true"></i>
      <span>Explorar Recursos en Tienda</span>
    </a>
  </div>

  <!-- WORKSPACE EN 2 COLUMNAS -->
  <div class="checkout-grid" id="checkoutMainGrid">

    <!-- COLUMNA IZQUIERDA: PASOS -->
    <div class="checkout-steps-col">

      <!-- PASO 1: TU CUENTA -->
      <article class="card spotlight-card checkout-card {{ $user ? 'is-compact-done' : '' }}" id="chkAccountCard">
        <div class="checkout-step-head">
          <span class="checkout-step-num">1</span>
          <div>
            <h2>Tu Cuenta Pachabol</h2>
            <small>Donde quedarán guardados tus packs y comprobantes para descargar 24/7</small>
          </div>
          <span class="checkout-step-badge {{ $user ? 'is-done' : '' }}" id="chkAccountBadge">
            {{ $user ? 'Sesión activa' : 'Requerido' }}
          </span>
        </div>

        <div id="chkLoggedInBox" class="{{ $user ? '' : 'is-hidden' }}">
          <div class="checkout-user-connected">
            <div class="checkout-user-avatar" id="chkUserAvatar">
              {{ $user ? mb_strtoupper(mb_substr($user->name, 0, 2)) : 'RP' }}
            </div>
            <div class="checkout-user-meta">
              <strong id="chkUserNameDisplay">{{ $user->name ?? '' }}</strong>
              <span id="chkUserEmailDisplay">{{ $user->email ?? '' }}</span>
            </div>
            <button type="button" class="btn btn-outline btn-sm" id="chkSwitchAccountBtn">
              <i data-lucide="repeat" aria-hidden="true"></i>
              <span>Cambiar cuenta</span>
            </button>
          </div>
        </div>

        <div id="chkGuestAuthBox" class="{{ $user ? 'is-hidden' : '' }}">
          <div class="checkout-guest-modal-prompt">
            <p>Para continuar con tu compra y guardar tus descargas en <strong>Mi Perfil</strong>, accede o crea tu cuenta Pachabol desde la ventana de acceso.</p>
            <div class="checkout-guest-modal-actions">
              <button type="button" class="btn btn-primary btn-md" id="chkOpenLoginModalBtn">
                <i data-lucide="log-in" aria-hidden="true"></i>
                <span>Iniciar Sesión</span>
              </button>
              <button type="button" class="btn btn-outline btn-md" id="chkOpenRegisterModalBtn">
                <i data-lucide="user-plus" aria-hidden="true"></i>
                <span>Crear Cuenta Nueva</span>
              </button>
            </div>
          </div>
        </div>
      </article>

      <!-- PASO 2: DATOS DEL TITULAR -->
      <article class="card spotlight-card checkout-card" id="chkBillingCard">
        <div class="checkout-step-head">
          <span class="checkout-step-num">2</span>
          <div>
            <h2>Datos para Pago y Notificación</h2>
            <small>Necesarios para procesar tu orden y enviarte el acceso a tus recursos</small>
          </div>
        </div>

        <form id="chkBillingForm" class="checkout-billing-form" novalidate>
          <div class="checkout-form-grid">
            <div class="form-field">
              <label for="chkFirstName">Nombre(s) *</label>
              <input type="text" id="chkFirstName" value="{{ $defaultFirst }}" placeholder="Ej. Carlos" required>
            </div>
            <div class="form-field">
              <label for="chkLastName">Apellido(s) *</label>
              <input type="text" id="chkLastName" value="{{ $defaultLast }}" placeholder="Ej. Mendoza" required>
            </div>
            <div class="form-field">
              <label for="chkEmail">Correo para notificación *</label>
              <input type="email" id="chkEmail" value="{{ $user->email ?? '' }}" placeholder="tu@correo.com" required>
              <small class="field-availability is-hidden" id="chkBillingEmailStatus"></small>
            </div>
            <div class="form-field">
              <label for="chkPhone">Teléfono / WhatsApp</label>
              <input type="text" id="chkPhone" value="{{ $user->phone ?? '' }}" placeholder="+591 7XXXXXXX">
            </div>
          </div>
        </form>
      </article>

      <!-- PASO 3: PAGO LIBÉLULA (QR SIMPLE O TARJETA) -->
      <article class="card spotlight-card checkout-card checkout-card-pay" id="chkPayStepCard">
        <div class="checkout-step-head">
          <span class="checkout-step-num">3</span>
          <div>
            <h2 id="chkPayStepHeading">Método de Pago (Libélula o Tarjeta)</h2>
            <small id="chkPayStepSub">Elige pago por QR Simple en Bolivianos o paga con Tarjeta Visa / Mastercard</small>
          </div>
        </div>

        @if(!$gatewayReady)
          <div class="checkout-alert-warn">
            <i data-lucide="alert-triangle" aria-hidden="true"></i>
            <span>Aún falta configurar el AppKey de Libélula en <strong>PachaDash &rarr; Ajustes Generales</strong>.</span>
          </div>
        @endif

        <div class="checkout-pay-methods {{ !empty($paypalReady) ? 'is-3-methods' : '' }}" id="chkMethodSelector" role="radiogroup" aria-label="Elegir método de pago">
          <button type="button" class="checkout-pay-method-btn is-active" id="chkMethodQrBtn" data-pay-method="qr" aria-pressed="true">
            <span class="checkout-pm-icon"><i data-lucide="qr-code" aria-hidden="true"></i></span>
            <span class="checkout-pm-text">
              <strong>Pago Libélula (QR)</strong>
              <small>QR Simple · En Bolivianos (Bs.)</small>
            </span>
          </button>
          <button type="button" class="checkout-pay-method-btn" id="chkMethodCardBtn" data-pay-method="tarjeta" aria-pressed="false">
            <span class="checkout-pm-icon"><i data-lucide="credit-card" aria-hidden="true"></i></span>
            <span class="checkout-pm-text">
              <strong>Pago con Tarjeta</strong>
              <small>Visa / Mastercard · BOB o USD</small>
            </span>
          </button>
          @if(!empty($paypalReady))
            <button type="button" class="checkout-pay-method-btn" id="chkMethodPaypalBtn" data-pay-method="paypal" aria-pressed="false">
              <span class="checkout-pm-icon checkout-pm-icon--paypal"><i data-lucide="wallet" aria-hidden="true"></i></span>
              <span class="checkout-pm-text">
                <strong>PayPal</strong>
                <small>Saldo PayPal o tarjeta (USD)</small>
              </span>
            </button>
          @endif
        </div>

        <div class="checkout-usd-note is-hidden" id="chkUsdCardNotice" role="status">
          <i data-lucide="globe" aria-hidden="true"></i>
          <span>Moneda activa en <strong>Dólares (USD)</strong>: el cobro se procesará mediante <strong>Pago con Tarjeta</strong>.</span>
        </div>

        <div class="auth-alert is-hidden" id="chkPayFeedback" role="alert"></div>

        <button type="button" class="btn btn-primary btn-lg btn-block checkout-pay-cta" id="chkGeneratePayBtn">
          <span id="chkGeneratePayBtnIcon"><i data-lucide="qr-code" aria-hidden="true"></i></span>
          <span id="chkGeneratePayBtnLabel">Generar QR</span>
        </button>

        @if(!empty($paypalReady))
          <div class="checkout-paypal-stage is-hidden" id="chkPayPalContainer">
            <div class="checkout-paypal-head">
              <div>
                <strong><i data-lucide="wallet" aria-hidden="true"></i> Pagar de forma segura con PayPal</strong>
                <small>Se abrirá la ventana oficial de PayPal en Dólares Estadounidenses (USD)</small>
              </div>
              <span class="checkout-card-charge-pill" id="chkPayPalUsdAmount">$us 0.00 USD</span>
            </div>
            <div id="paypal-button-container" class="checkout-paypal-btn-wrap"></div>
            <small class="checkout-paypal-status is-hidden" id="chkPayPalLoadingNote">Cargando botones oficiales de PayPal...</small>
          </div>
        @endif

        <!-- RESULTADO: QR SIMPLE O RESUMEN + MODAL DE TARJETA -->
        <div class="checkout-qr-stage is-hidden" id="chkPaymentResultBox">
          <div class="checkout-qr-status-bar" id="chkQrStatusBar">
            <span class="checkout-pulse-dot" aria-hidden="true"></span>
            <span id="chkQrStatusText">QR generado. Escanea desde tu App Bancaria para completar el pago.</span>
            <span class="checkout-poll-chip">Auto-verificación 6s</span>
          </div>

          <div class="checkout-qr-grid" id="chkPaymentGrid">
            <!-- VISOR 1: QR SIMPLE -->
            <div class="checkout-qr-frame is-hidden" id="chkQrImageWrap">
              <div class="checkout-qr-paper">
                <img id="chkQrImage" src="" alt="Código QR Simple Libélula">
              </div>
              <small>Escanea con tu App Bancaria (QR Simple Bolivia)</small>

              <a href="#" download="QR-Pachabol.png" class="btn btn-primary btn-md btn-block checkout-qr-download-btn" id="chkDownloadQrBtn">
                <i data-lucide="download" aria-hidden="true"></i>
                <span>Descargar Imagen QR</span>
              </a>
            </div>

            <!-- VISOR 2: ACCESO AL MODAL DE TARJETA -->
            <div class="checkout-card-frame is-hidden" id="chkCardGatewayWrap">
              <div class="checkout-card-frame-head">
                <div>
                  <strong><i data-lucide="credit-card" aria-hidden="true"></i> Pasarela de Tarjeta Activa</strong>
                  <small>Completa tu pago en la ventana segura de Libélula</small>
                </div>
                <span class="checkout-card-charge-pill" id="chkCardSummaryChargeBadge">$us 0.00</span>
              </div>
              <button type="button" class="btn btn-primary btn-md btn-block" id="chkOpenCardModalBtn">
                <i data-lucide="credit-card" aria-hidden="true"></i>
                <span>Abrir Ventana de Pago con Tarjeta</span>
              </button>
            </div>

            <!-- DETALLES DE ORDEN Y BOTONES -->
            <div class="checkout-qr-meta-col">
              <div class="checkout-order-meta-list">
                <div class="checkout-meta-row">
                  <span>Orden / Identificador</span>
                  <strong id="chkOrderIdentificador">—</strong>
                </div>
                <div class="checkout-meta-row">
                  <span>Código de Recaudación</span>
                  <strong id="chkCodigoRecaudacion">—</strong>
                </div>
                <div class="checkout-meta-row is-total">
                  <span>Total a Pagar</span>
                  <strong id="chkGeneratedTotal">Bs. 0.00</strong>
                </div>
              </div>

              <div class="checkout-qr-actions">
                <button type="button" class="btn btn-secondary btn-md btn-block" id="chkVerifyPaymentBtn">
                  <i data-lucide="refresh-cw" aria-hidden="true"></i>
                  <span>Ya pagué · Verificar confirmación ahora</span>
                </button>

                <a href="#" target="_blank" rel="noopener" class="btn btn-outline btn-md btn-block is-hidden" id="chkLibelulaPayLink">
                  <i data-lucide="credit-card" aria-hidden="true"></i>
                  <span>Pagar en Pasarela Libélula (Alternativa)</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </article>
    </div>

    <!-- COLUMNA DERECHA: RESUMEN ESTILO CARD DEL HOME -->
    <aside class="checkout-summary-col">
      <div class="card spotlight-card checkout-summary-card">
        <div class="checkout-summary-banner">
          <div class="checkout-summary-banner-top">
            <span class="bento-tag"><i data-lucide="shopping-bag" aria-hidden="true"></i> Resumen de Compra</span>
            <span class="checkout-count-pill" id="chkItemsCountBadge">0 packs</span>
          </div>
          <h3>Tu Pedido Pachabol</h3>
          <div class="checkout-summary-total-badge">
            <small id="chkHeroCurrencyTag">Total ({{ $moneda }})</small>
            <strong id="chkSummaryHeroTotal">Bs. 0.00</strong>
          </div>
        </div>

        <div class="card-body checkout-summary-body">
          <div class="checkout-items-list" id="chkCartItems"></div>

          <form class="checkout-coupon-form" id="chkCouponForm" novalidate>
            <input type="text" id="chkCouponInput" placeholder="Código de cupón (ej. PACHABOL10)" aria-label="Cupón">
            <button type="submit" class="btn btn-secondary btn-sm">Aplicar</button>
          </form>
          <div class="coupon-feedback is-hidden" id="chkCouponFeedback"></div>

          <div class="checkout-totals">
            <div class="checkout-total-row">
              <span>Subtotal</span>
              <strong id="chkSubtotalDisplay">Bs. 0.00</strong>
            </div>
            <div class="checkout-total-row is-discount is-hidden" id="chkDiscountRow">
              <span id="chkDiscountLabel">Descuento</span>
              <strong id="chkDiscountAmount">- Bs. 0.00</strong>
            </div>
            <div class="checkout-total-row is-grand">
              <span id="chkGrandCurrencyTag">Total a Pagar ({{ $moneda }})</span>
              <strong id="chkTotalDisplay">Bs. 0.00</strong>
            </div>
          </div>

          <div class="bento-promo-bar checkout-summary-promo">
            <i data-lucide="zap" aria-hidden="true"></i>
            <span>Desbloqueo inmediato · Word, Excel, PDF y más</span>
          </div>
        </div>
      </div>
    </aside>
  </div>
</section>

<!-- MODAL DEDICADO: PASARELA DE TARJETA LIBÉLULA -->
<div class="auth-modal chk-card-modal is-hidden" id="chkCardModal" role="dialog" aria-modal="true" aria-labelledby="chkCardModalTitle" aria-hidden="true">
  <div class="auth-modal-backdrop" id="chkCardModalBackdrop"></div>
  <div class="chk-card-modal-dialog">
    <div class="chk-card-modal-head">
      <div class="chk-card-modal-title-wrap">
        <span class="chk-card-modal-icon"><i data-lucide="credit-card" aria-hidden="true"></i></span>
        <div>
          <h3 id="chkCardModalTitle">Pago con Tarjeta (Visa / Mastercard)</h3>
          <small>Orden <strong id="chkCardModalOrderBadge">—</strong> · Confirmación automática cada 6s</small>
        </div>
      </div>
      <div class="chk-card-modal-head-right">
        <span class="checkout-card-charge-pill" id="chkCardChargeBadge">$us 0.00</span>
        <button type="button" class="btn btn-secondary btn-sm" id="chkModalVerifyBtn">
          <i data-lucide="refresh-cw" aria-hidden="true"></i>
          <span>Ya pagué</span>
        </button>
        <button type="button" class="chk-card-modal-close" id="chkCardModalClose" aria-label="Cerrar ventana de tarjeta">
          <i data-lucide="x" aria-hidden="true"></i>
        </button>
      </div>
    </div>
    <div class="chk-card-modal-body">
      <iframe id="chkCardPasarelaIframe"
              class="chk-card-modal-iframe"
              title="Pasarela Segura Libélula Tarjeta"
              src=""></iframe>
    </div>
  </div>
</div>
@endsection
