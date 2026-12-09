@extends('layouts.app')

@section('title', 'Finalizar Compra y Generar QR | Recursos Pachabol')
@section('body_class', 'page-checkout')

@section('content')
@php
  $fullName = trim((string) ($user->name ?? ''));
  $parts = preg_split('/\s+/', $fullName, 2) ?: [];
  $defaultFirst = $user?->first_name ?: ($parts[0] ?? '');
  $defaultLast = $user?->last_name ?: ($parts[1] ?? '');
  $defaultDocType = (string) ($user?->doc_type ?: '1');
@endphp

<!-- MISMO ENCABEZADO QUE TIENDA / MI PERFIL -->
<section class="store-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="store-hero-inner">
    <x-breadcrumb current="Finalizar Compra y QR" class="breadcrumb--store" />

    <div class="store-hero-top store-hero-top--checkout">
      <div class="store-hero-copy">
        <span class="tag"><i data-lucide="qr-code" aria-hidden="true"></i> Pago Seguro · Libélula Bolivia</span>
        <h1>Finalizar Compra y Pagar con QR</h1>
        <p>Inicia sesión, confirma tus datos y genera tu código QR al instante para descargar tus recursos en <strong>Mi Perfil</strong>.</p>
      </div>

      <div class="checkout-stepper" aria-label="Pasos de compra">
        <div class="checkout-stepper-item {{ $user ? 'is-done' : 'is-active' }}" id="chkStepper1">
          <span class="checkout-stepper-dot">1</span>
          <div>
            <strong>Cuenta</strong>
            <small>{{ $user ? 'Sesión activa' : 'Ingresa o regístrate' }}</small>
          </div>
        </div>
        <div class="checkout-stepper-item {{ $user ? 'is-active' : '' }}" id="chkStepper2">
          <span class="checkout-stepper-dot">2</span>
          <div>
            <strong>Comprobante</strong>
            <small>CI / NIT y correo</small>
          </div>
        </div>
        <div class="checkout-stepper-item" id="chkStepper3">
          <span class="checkout-stepper-dot">3</span>
          <div>
            <strong>Pago QR</strong>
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
          <div class="checkout-auth-tabs" role="tablist">
            <button type="button" class="checkout-auth-tab is-active" id="chkTabLoginBtn" data-chk-auth="login">
              Iniciar Sesión
            </button>
            <button type="button" class="checkout-auth-tab" id="chkTabRegisterBtn" data-chk-auth="register">
              Crear Cuenta Nueva
            </button>
          </div>

          <div class="auth-alert is-hidden" id="chkAuthFeedback" role="alert"></div>

          <form id="chkLoginForm" class="checkout-auth-form">
            <div class="checkout-form-grid">
              <div class="form-field">
                <label for="chkLoginEmail">Usuario o correo electrónico *</label>
                <input type="text" id="chkLoginEmail" name="email" placeholder="usuario o nombre@correo.com" required autocomplete="username">
              </div>
              <div class="form-field">
                <label for="chkLoginPassword">Contraseña *</label>
                <div class="input-icon-wrap">
                  <i data-lucide="lock" aria-hidden="true"></i>
                  <input type="password" id="chkLoginPassword" name="password" placeholder="••••••••" required autocomplete="current-password">
                  <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="chkLoginPassword" aria-label="Mostrar u ocultar contraseña">
                    <i data-lucide="eye" aria-hidden="true"></i>
                  </button>
                </div>
              </div>
            </div>
            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap;">
              <button type="submit" class="btn btn-primary btn-md" id="chkLoginSubmitBtn">
                <i data-lucide="log-in" aria-hidden="true"></i>
                <span>Iniciar Sesión y Continuar</span>
              </button>
              <button type="button" class="auth-switch-link" id="chkOpenForgotPassBtn" style="font-size:12.5px;">
                ¿Olvidaste tu contraseña?
              </button>
            </div>
          </form>

          <form id="chkRegisterForm" class="checkout-auth-form is-hidden">
            <div class="checkout-form-grid">
              <div class="form-field">
                <label for="chkRegUsername">Usuario *</label>
                <input type="text"
                       id="chkRegUsername"
                       name="username"
                       placeholder="Ej. laura.rojas"
                       required
                       pattern="[A-Za-z0-9._-]+"
                       onkeydown="if(event.key===' '||event.code==='Space'||event.keyCode===32){event.preventDefault();return false;}"
                       oninput="this.value=this.value.replace(/[^a-zA-Z0-9._-]/g,'');">
                <small class="field-availability is-hidden" id="chkRegUsernameStatus"></small>
              </div>
              <div class="form-field">
                <label for="chkRegName">Nombre completo *</label>
                <input type="text" id="chkRegName" name="name" placeholder="Ej. Ing. Laura Rojas" required>
              </div>
              <div class="form-field">
                <label for="chkRegEmail">Correo electrónico *</label>
                <input type="email" id="chkRegEmail" name="email" placeholder="nombre@correo.com" required>
                <small class="field-availability is-hidden" id="chkRegEmailStatus"></small>
              </div>
              <div class="form-field">
                <label for="chkRegPassword">Contraseña (mín. 6 caracteres) *</label>
                <div class="input-icon-wrap">
                  <i data-lucide="lock" aria-hidden="true"></i>
                  <input type="password" id="chkRegPassword" name="password" placeholder="Mínimo 6 caracteres" required>
                  <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="chkRegPassword" aria-label="Mostrar u ocultar contraseña">
                    <i data-lucide="eye" aria-hidden="true"></i>
                  </button>
                </div>
              </div>
              <div class="form-field">
                <label for="chkRegPasswordConfirm">Confirmar contraseña *</label>
                <div class="input-icon-wrap">
                  <i data-lucide="shield-check" aria-hidden="true"></i>
                  <input type="password" id="chkRegPasswordConfirm" name="password_confirmation" placeholder="Repite tu contraseña" required>
                  <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="chkRegPasswordConfirm" aria-label="Mostrar u ocultar confirmación de contraseña">
                    <i data-lucide="eye" aria-hidden="true"></i>
                  </button>
                </div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary btn-md" id="chkRegisterSubmitBtn">
              <i data-lucide="user-plus" aria-hidden="true"></i>
              <span>Crear Cuenta y Continuar</span>
            </button>
          </form>
        </div>
      </article>

      <!-- PASO 2: DATOS DEL TITULAR -->
      <article class="card spotlight-card checkout-card" id="chkBillingCard">
        <div class="checkout-step-head">
          <span class="checkout-step-num">2</span>
          <div>
            <h2>Datos para Pago y Comprobante</h2>
            <small>Necesarios para generar el código QR Simple y enviarte tu acceso</small>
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

          <div class="checkout-form-grid checkout-form-grid-3">
            <div class="form-field">
              <label for="chkDocType">Documento *</label>
              <select id="chkDocType">
                <option value="1" {{ $defaultDocType === '1' ? 'selected' : '' }}>CI — Cédula de Identidad</option>
                <option value="5" {{ $defaultDocType === '5' ? 'selected' : '' }}>NIT — Tributario</option>
                <option value="2" {{ $defaultDocType === '2' ? 'selected' : '' }}>CIX — Extranjero</option>
                <option value="3" {{ $defaultDocType === '3' ? 'selected' : '' }}>PAS — Pasaporte</option>
                <option value="4" {{ $defaultDocType === '4' ? 'selected' : '' }}>OD — Otro</option>
              </select>
            </div>
            <div class="form-field">
              <label for="chkDocNumber">Número de CI / NIT *</label>
              <input type="text" id="chkDocNumber" value="{{ $user->nit ?? '' }}" placeholder="Ej. 4829103018" required>
            </div>
            <div class="form-field">
              <label for="chkDocComplement">Complemento CI</label>
              <input type="text" id="chkDocComplement" value="{{ $user->doc_complement ?? '' }}" placeholder="Opcional (Ej. LP)">
            </div>
          </div>

          <div class="form-field">
            <label for="chkCompany">Razón Social / Nombre Completo *</label>
            <input type="text" id="chkCompany" value="{{ $user?->company ?: ($user?->name ?? '') }}" placeholder="Ej. Consultora / Tu Nombre" required>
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

        <div class="checkout-pay-methods" id="chkMethodSelector" role="radiogroup" aria-label="Elegir método de pago">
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
        </div>

        <div class="checkout-usd-note is-hidden" id="chkUsdCardNotice" role="status">
          <i data-lucide="globe" aria-hidden="true"></i>
          <span>Moneda activa en <strong>Dólares (USD)</strong>: el cobro se procesará mediante <strong>Pago con Tarjeta</strong> al tipo de cambio configurado (<strong>Bs. {{ number_format((float) ($currencyCfg['usd_exchange_rate'] ?? 6.96), 2) }}</strong>).</span>
        </div>

        <div class="auth-alert is-hidden" id="chkPayFeedback" role="alert"></div>

        <button type="button" class="btn btn-primary btn-lg btn-block checkout-pay-cta" id="chkGeneratePayBtn">
          <i data-lucide="qr-code" aria-hidden="true"></i>
          <span id="chkGeneratePayBtnLabel">Generar Código QR de Pago (Libélula)</span>
        </button>

        <!-- RESULTADO: QR SIMPLE O PASARELA DE TARJETA (SEGÚN MÉTODO ELEGIDO) -->
        <div class="checkout-qr-stage is-hidden" id="chkPaymentResultBox">
          <div class="checkout-qr-status-bar" id="chkQrStatusBar">
            <span class="checkout-pulse-dot" aria-hidden="true"></span>
            <span id="chkQrStatusText">QR generado. Escanea desde tu App Bancaria para completar el pago.</span>
            <span class="checkout-poll-chip">Auto-verificación 6s</span>
          </div>

          <div class="checkout-qr-grid">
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

            <!-- VISOR 2: TARJETA (EN LUGAR DEL QR) -->
            <div class="checkout-card-frame is-hidden" id="chkCardGatewayWrap">
              <div class="checkout-card-frame-head">
                <div>
                  <strong><i data-lucide="credit-card" aria-hidden="true"></i> Pago con Tarjeta (Visa / Mastercard)</strong>
                  <small>Completa tu pago de forma segura en la pasarela</small>
                </div>
                <span class="checkout-card-charge-pill" id="chkCardChargeBadge">$us 0.00</span>
              </div>
              <div class="checkout-card-iframe-wrap">
                <iframe id="chkCardPasarelaIframe"
                        class="checkout-card-iframe"
                        title="Pasarela Segura Libélula Tarjeta"
                        src=""
                        loading="lazy"></iframe>
              </div>
              <a href="#" target="_blank" rel="noopener" class="btn btn-outline btn-sm btn-block" id="chkCardExternalLink">
                <i data-lucide="external-link" aria-hidden="true"></i>
                <span>Abrir pasarela de tarjeta en pestaña nueva</span>
              </a>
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
@endsection
