@extends('layouts.app')

@section('title', 'Mi Perfil y Mis Recursos | Recursos Pachabol')
@section('body_class', 'page-perfil')

@section('content')
<section class="store-hero profile-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="store-hero-inner">
    <x-breadcrumb current="Mi Perfil" class="breadcrumb--store" />

    @if ($isGuestPreview)
      <div class="profile-guest-banner" id="profileGuestBanner">
        <div class="profile-guest-copy">
          <span class="profile-guest-pill"><i data-lucide="sparkles" aria-hidden="true"></i> Vista Previa de Comprador</span>
          <p>Estás explorando una demostración completa de <strong>Mi Perfil</strong>. Inicia sesión con tu cuenta o entra en un clic como cliente comprador para gestionar tus propios recursos y facturas.</p>
        </div>
        <div class="profile-guest-actions">
          <button type="button" class="btn btn-secondary btn-sm" id="profileOpenLoginBtn">
            <i data-lucide="log-in" aria-hidden="true"></i>
            <span>Iniciar Sesión</span>
          </button>
          <form method="POST" action="{{ route('perfil.demo') }}" class="inline-form">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm" id="profileDemoLoginBtn">
              <i data-lucide="user-check" aria-hidden="true"></i>
              <span>Entrar como Cliente Demo</span>
            </button>
          </form>
        </div>
      </div>
    @endif

    <div class="profile-header-grid">
      <div class="profile-identity-card spotlight-card">
        <div class="profile-identity-top">
          <div class="profile-avatar" aria-hidden="true">{{ $initials }}</div>
          <div class="profile-identity-meta">
            <div class="profile-badges-row">
              <span class="profile-verified-badge">
                <i data-lucide="badge-check" aria-hidden="true"></i>
                <span>{{ $isGuestPreview ? 'Perfil Demo Verificado' : 'Comprador Verificado' }}</span>
              </span>
              <span class="profile-member-since">Miembro desde {{ $profile['member_since'] }}</span>
            </div>
            <h1 id="profileDisplayName">{{ $profile['name'] }}</h1>
            <p class="profile-email-line">
              <i data-lucide="mail" aria-hidden="true"></i>
              <span>{{ $profile['email'] }}</span>
            </p>
          </div>
        </div>

        <div class="profile-details-chips">
          <div class="profile-detail-chip">
            <i data-lucide="building-2" aria-hidden="true"></i>
            <div>
              <small>Empresa / Institución</small>
              <strong id="profileDisplayCompany">{{ $profile['company'] }}</strong>
            </div>
          </div>
          <div class="profile-detail-chip">
            <i data-lucide="file-text" aria-hidden="true"></i>
            <div>
              <small>NIT / CI Facturación</small>
              <strong id="profileDisplayNit">{{ $profile['nit'] }}</strong>
            </div>
          </div>
          <div class="profile-detail-chip">
            <i data-lucide="phone" aria-hidden="true"></i>
            <div>
              <small>Teléfono / WhatsApp</small>
              <strong id="profileDisplayPhone">{{ $profile['phone'] }}</strong>
            </div>
          </div>
          <div class="profile-detail-chip">
            <i data-lucide="map-pin" aria-hidden="true"></i>
            <div>
              <small>Ciudad</small>
              <strong id="profileDisplayCity">{{ $profile['city'] }}</strong>
            </div>
          </div>
        </div>

        <div class="profile-card-actions" role="tablist" aria-label="Secciones de Mi Perfil">
          <button type="button"
                  class="btn btn-primary btn-sm profile-view-tab is-active"
                  id="tabBtnRecursos"
                  role="tab"
                  aria-selected="true"
                  aria-controls="tabPanelRecursos"
                  data-profile-tab="recursos">
            <i data-lucide="layout-grid" aria-hidden="true"></i>
            <span>Mis Recursos</span>
            <span class="profile-inline-count">{{ $stats['total_packs'] }}</span>
          </button>
          <button type="button"
                  class="btn btn-outline btn-sm profile-view-tab"
                  id="tabBtnFacturas"
                  role="tab"
                  aria-selected="false"
                  aria-controls="tabPanelFacturas"
                  data-profile-tab="facturas">
            <i data-lucide="receipt" aria-hidden="true"></i>
            <span>Facturas y Recibos</span>
            <span class="profile-inline-count">{{ $stats['total_invoices'] }}</span>
          </button>
          @auth
            <button type="button" class="btn btn-secondary btn-sm" id="editProfileToggleBtn" aria-expanded="false" aria-controls="profileEditFormWrap">
              <i data-lucide="pencil" aria-hidden="true"></i>
              <span>Editar Perfil</span>
            </button>
          @endauth
        </div>

        @auth
          <div class="profile-edit-wrap is-hidden" id="profileEditFormWrap">
            <form id="profileEditForm" action="{{ route('api.perfil.actualizar') }}" class="profile-edit-form" novalidate>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profName">Nombre completo</label>
                  <input type="text" id="profName" name="name" value="{{ $profile['name'] }}" required>
                </div>
                <div class="form-field">
                  <label for="profCompany">Empresa / Institución</label>
                  <input type="text" id="profCompany" name="company" value="{{ $profile['company'] }}">
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profNit">NIT / CI</label>
                  <input type="text" id="profNit" name="nit" value="{{ $profile['nit'] === 'Sin registrar' ? '' : $profile['nit'] }}">
                </div>
                <div class="form-field">
                  <label for="profPhone">WhatsApp / Teléfono</label>
                  <input type="text" id="profPhone" name="phone" value="{{ $profile['phone'] }}">
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profCity">Ciudad</label>
                  <input type="text" id="profCity" name="city" value="{{ $profile['city'] }}">
                </div>
                <div class="form-field profile-edit-submit-col">
                  <button type="submit" class="btn btn-primary btn-sm" id="profileSaveBtn">
                    <i data-lucide="save" aria-hidden="true"></i>
                    <span>Guardar Cambios</span>
                  </button>
                </div>
              </div>
              <div class="contact-form-feedback is-hidden" id="profileEditFeedback" role="status" aria-live="polite"></div>
            </form>
          </div>
        @endauth
      </div>

      <div class="profile-stats-panel">
        <div class="profile-stat-card">
          <span class="stat-icon"><i data-lucide="package-check" aria-hidden="true"></i></span>
          <div>
            <strong>{{ $stats['total_packs'] }}</strong>
            <small>Recursos Comprados</small>
          </div>
        </div>
        <div class="profile-stat-card">
          <span class="stat-icon"><i data-lucide="files" aria-hidden="true"></i></span>
          <div>
            <strong>{{ $stats['total_files'] }}</strong>
            <small>Archivos en Carpetas</small>
          </div>
        </div>
        <div class="profile-stat-card">
          <span class="stat-icon"><i data-lucide="receipt" aria-hidden="true"></i></span>
          <div>
            <strong>{{ $stats['total_invoices'] }}</strong>
            <small>Facturas / Recibos</small>
          </div>
        </div>
        <div class="profile-stat-card">
          <span class="stat-icon"><i data-lucide="wallet" aria-hidden="true"></i></span>
          <div>
            <strong class="js-price-bob" data-bob="{{ $stats['total_spent_bob'] }}">Bs. {{ $stats['total_spent_bob'] }}</strong>
            <small>Total en Compras</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- PESTAÑA 1: MIS RECURSOS (CARDS ESTILO HOME + EXPLORADOR DE CARPETAS AL HACER CLIC EN REVISAR) --}}
<section class="profile-section" id="tabPanelRecursos" role="tabpanel" aria-labelledby="tabBtnRecursos">
  <div id="profileMosaicView">
    <div class="profile-section-head">
      <div>
        <span class="tag"><i data-lucide="layout-grid" aria-hidden="true"></i> Biblioteca Personal</span>
        <h2>Mis Recursos</h2>
        <p>Haz clic en <strong>Revisar</strong> para entrar a las carpetas de tu recurso.</p>
      </div>
      <a href="{{ route('tienda') }}" class="btn btn-outline btn-sm">
        <i data-lucide="store" aria-hidden="true"></i>
        <span>Ir a la Tienda</span>
      </a>
    </div>

    @if (empty($purchasedResources))
      <div class="profile-empty-state">
        <i data-lucide="folder-plus" aria-hidden="true"></i>
        <h3>Aún no tienes recursos comprados en esta cuenta</h3>
        <p>Explora nuestra tienda digital para adquirir tus packs o carga recursos de muestra para probar el explorador por carpetas.</p>
        <div class="profile-empty-actions">
          <a href="{{ route('tienda') }}" class="btn btn-primary btn-md">
            <i data-lucide="store" aria-hidden="true"></i>
            <span>Ir a la Tienda</span>
          </a>
          @auth
            <form method="POST" action="{{ route('api.perfil.cargar-demo') }}">
              @csrf
              <button type="submit" class="btn btn-outline btn-md" id="loadDemoPurchasesBtn">
                <i data-lucide="sparkles" aria-hidden="true"></i>
                <span>Cargar Compras de Muestra</span>
              </button>
            </form>
          @endauth
        </div>
      </div>
    @else
      @php
        $themeMap = [
            'syso' => ['class' => 'cat-syso', 'icon' => 'hard-hat'],
            'medio-ambiente' => ['class' => 'cat-ambiente', 'icon' => 'trees'],
            'inocuidad-alimentaria' => ['class' => 'cat-inocuidad', 'icon' => 'shield-check'],
            'gestion-empresarial' => ['class' => 'cat-gestion', 'icon' => 'briefcase'],
        ];
      @endphp

      <div class="cards cards--bestsellers" id="purchasedMosaicGrid">
        @foreach ($purchasedResources as $recurso)
          @php
            $storeCat = $recurso['store_category'] ?? 'syso';
            $catStyle = $themeMap[$storeCat] ?? ['class' => 'cat-syso', 'icon' => 'layers'];
          @endphp
          <article class="card spotlight-card tilt-card anim-card {{ $catStyle['class'] }} card--bestseller showcase-card profile-simple-card"
                   data-slug="{{ $recurso['slug'] }}">
            <div class="bento-media-wrap">
              <div class="bento-price-cutout">
                <div class="bento-price-pill">
                  <span class="price">{{ $recurso['files_total'] }} arch.</span>
                </div>
              </div>

              <span class="card-discount bento-discount card-purchased-badge">
                <i data-lucide="check-circle-2" aria-hidden="true"></i>
                <span>ADQUIRIDO</span>
              </span>

              <button type="button"
                      class="bento-img-link bento-img-trigger js-open-explorer-pack"
                      data-slug="{{ $recurso['slug'] }}"
                      aria-label="Revisar carpetas de {{ $recurso['full_title'] }}">
                <img src="{{ asset($recurso['card_img']) }}" alt="{{ $recurso['card_alt'] }}" loading="lazy">
              </button>

              <div class="bento-promo-bar">
                <i data-lucide="zap" aria-hidden="true"></i>
                <span>Acceso 24/7 · Carpetas Listas</span>
              </div>
            </div>

            <div class="bento-body">
              <div class="bento-tags">
                <span class="bento-tag">{{ $recurso['category'] }}</span>
                <span class="bento-tag">{{ $recurso['files_count'] }}</span>
              </div>

              <h3 class="bento-profile-title">{{ $recurso['full_title'] }}</h3>

              <div class="bento-actions bento-actions--single">
                <button type="button"
                        class="btn btn-primary btn-sm btn-block js-open-explorer-pack"
                        data-slug="{{ $recurso['slug'] }}">
                  <i data-lucide="folder-open" aria-hidden="true"></i>
                  <span>Revisar</span>
                </button>
              </div>
            </div>
          </article>
        @endforeach
      </div>
    @endif
  </div>

  {{-- VISTA INTERNA DE CARPETAS DEL RECURSO SELECCIONADO --}}
  <div id="profileFolderView" class="is-hidden">
    <div class="profile-folder-topbar">
      <button type="button" class="btn btn-outline btn-sm" id="backToMosaicBtn">
        <i data-lucide="arrow-left" aria-hidden="true"></i>
        <span>Volver a Mis Recursos</span>
      </button>
      <div class="profile-folder-heading">
        <span class="tag"><i data-lucide="folder-tree" aria-hidden="true"></i> Carpetas del Recurso</span>
        <h2 id="explorerActivePackTitle">Carpetas</h2>
      </div>
    </div>

    @if (!empty($folderTrees))
      <div class="folder-explorer-shell"
           id="folderExplorerApp"
           data-download-base="{{ url('/mi-perfil/descargar') }}">
        <div class="explorer-toolbar">
          <div class="explorer-nav-controls">
            <button type="button" class="explorer-tool-btn" id="explorerHomeBtn" title="Ir a la carpeta raíz del recurso">
              <i data-lucide="folder-root" aria-hidden="true"></i>
              <span>Inicio del Pack</span>
            </button>
            <button type="button" class="explorer-tool-btn" id="explorerUpBtn" title="Subir un nivel" disabled>
              <i data-lucide="arrow-up" aria-hidden="true"></i>
              <span>Subir nivel</span>
            </button>
          </div>

          <nav class="explorer-breadcrumb" id="explorerBreadcrumb" aria-label="Ruta de carpeta actual"></nav>

          <div class="explorer-right-tools">
            <div class="explorer-search-wrap">
              <i data-lucide="search" aria-hidden="true"></i>
              <input type="search" id="explorerSearchInput" placeholder="Buscar archivo o carpeta..." aria-label="Buscar dentro del explorador">
            </div>
            <div class="explorer-view-switch" role="group" aria-label="Modo de visualización">
              <button type="button" class="explorer-view-btn is-active" data-view-mode="grid" title="Vista en cuadrícula" aria-pressed="true">
                <i data-lucide="layout-grid" aria-hidden="true"></i>
              </button>
              <button type="button" class="explorer-view-btn" data-view-mode="list" title="Vista en lista" aria-pressed="false">
                <i data-lucide="list" aria-hidden="true"></i>
              </button>
            </div>
          </div>
        </div>

        <div class="explorer-workspace">
          <aside class="explorer-sidebar" aria-label="Árbol de carpetas">
            <div class="explorer-sidebar-head">
              <i data-lucide="folder-git-2" aria-hidden="true"></i>
              <span>Estructura de Carpetas</span>
            </div>
            <div class="explorer-tree" id="explorerTreeSidebar"></div>
          </aside>

          <div class="explorer-main">
            <div class="explorer-status-bar">
              <span id="explorerFolderSummary">Cargando carpetas...</span>
              <span class="explorer-hint">Haz clic en una carpeta para abrirla</span>
            </div>

            <div class="explorer-items is-grid" id="explorerMainItems"></div>

            <div class="explorer-empty is-hidden" id="explorerEmptySearch">
              <i data-lucide="folder-search" aria-hidden="true"></i>
              <p>No se encontraron carpetas o archivos con ese criterio.</p>
            </div>

            <div class="explorer-file-inspector is-hidden" id="explorerFileInspector">
              <div class="inspector-file-info">
                <span class="inspector-file-badge" id="inspectorFileBadge">PDF</span>
                <div>
                  <strong id="inspectorFileName">Archivo</strong>
                  <p id="inspectorFileDesc">Descripción del archivo seleccionado.</p>
                  <small id="inspectorFileMeta">Tamaño · Actualizado</small>
                </div>
              </div>
              <a href="#" class="btn btn-primary btn-sm" id="inspectorDownloadBtn">
                <i data-lucide="download" aria-hidden="true"></i>
                <span>Descargar Archivo</span>
              </a>
            </div>
          </div>
        </div>
      </div>

      <script type="application/json" id="folderTreesData">@json($folderTrees)</script>
    @endif
  </div>
</section>

{{-- PESTAÑA 2: FACTURAS Y RECIBOS CON DETALLES --}}
<section class="profile-section is-hidden" id="tabPanelFacturas" role="tabpanel" aria-labelledby="tabBtnFacturas">
  <div class="profile-section-head">
    <div>
      <span class="tag"><i data-lucide="receipt" aria-hidden="true"></i> Comprobantes de Pago</span>
      <h2>Facturas y Recibos Detallados</h2>
      <p>Consulta el detalle de cada compra, métodos de pago, cupones aplicados y descarga o imprime tus comprobantes.</p>
    </div>
  </div>

  @if (empty($invoices))
    <div class="profile-empty-state profile-empty-state--compact">
      <i data-lucide="receipt" aria-hidden="true"></i>
      <p>Aún no tienes facturas ni recibos emitidos.</p>
    </div>
  @else
    <div class="invoices-list" id="invoicesList">
      @foreach ($invoices as $inv)
        <article class="invoice-card spotlight-card" data-invoice-id="{{ $inv['invoice_number'] }}">
          <div class="invoice-card-head">
            <div class="invoice-id-block">
              <span class="invoice-icon-box" aria-hidden="true">
                <i data-lucide="file-check-2"></i>
              </span>
              <div>
                <div class="invoice-num-row">
                  <h3>{{ $inv['invoice_number'] }}</h3>
                  <span class="invoice-status-pill">{{ $inv['status'] }}</span>
                  @if (!empty($inv['coupon_code']))
                    <span class="invoice-coupon-pill">
                      <i data-lucide="ticket-percent" aria-hidden="true"></i>
                      {{ $inv['coupon_code'] }} (-{{ $inv['discount_percent'] }}%)
                    </span>
                  @endif
                </div>
                <p class="invoice-meta-sub">
                  <span><i data-lucide="calendar" aria-hidden="true"></i> {{ $inv['purchased_at'] }}</span>
                  <span><i data-lucide="credit-card" aria-hidden="true"></i> {{ $inv['payment_method'] }}</span>
                  <span><i data-lucide="shield-check" aria-hidden="true"></i> Cód: {{ $inv['authorization_code'] }}</span>
                </p>
              </div>
            </div>

            <div class="invoice-total-block">
              <small>Total Pagado</small>
              <strong class="js-price-bob" data-bob="{{ $inv['total_bob'] }}">Bs. {{ $inv['total_bob'] }}</strong>
            </div>
          </div>

          <div class="invoice-items-preview">
            <table class="invoice-mini-table">
              <thead>
                <tr>
                  <th>Recurso Adquirido</th>
                  <th>Categoría</th>
                  <th>Cant.</th>
                  <th class="text-right">Importe</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($inv['items'] as $item)
                  <tr>
                    <td>
                      <strong>{{ $item['title'] }}</strong>
                    </td>
                    <td><span class="invoice-cat-tag">{{ $item['category'] }}</span></td>
                    <td>{{ $item['quantity'] }}</td>
                    <td class="text-right">
                      <span class="js-price-bob" data-bob="{{ $item['subtotal_bob'] }}">Bs. {{ $item['subtotal_bob'] }}</span>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>

          <div class="invoice-card-footer">
            <div class="invoice-breakdown-pills">
              <span>Subtotal: <strong class="js-price-bob" data-bob="{{ $inv['subtotal_bob'] }}">Bs. {{ $inv['subtotal_bob'] }}</strong></span>
              @if ((float) $inv['discount_bob'] > 0)
                <span class="discount-txt">Descuento: <strong class="js-price-bob" data-bob="{{ $inv['discount_bob'] }}">- Bs. {{ $inv['discount_bob'] }}</strong></span>
              @endif
              <span>Facturado a: <strong>{{ $inv['billing_name'] }} (NIT/CI: {{ $inv['billing_nit'] }})</strong></span>
            </div>

            <div class="invoice-actions">
              <button type="button"
                      class="btn btn-outline btn-sm js-open-invoice-modal"
                      data-invoice='@json($inv)'>
                <i data-lucide="file-text" aria-hidden="true"></i>
                <span>Ver Detalle Completo</span>
              </button>
              @if (!empty($inv['items'][0]['slug']))
                <button type="button"
                        class="btn btn-primary btn-sm js-open-explorer-pack"
                        data-slug="{{ $inv['items'][0]['slug'] }}">
                  <i data-lucide="folder-open" aria-hidden="true"></i>
                  <span>Ir a Carpetas</span>
                </button>
              @endif
            </div>
          </div>
        </article>
      @endforeach
    </div>
  @endif
</section>

{{-- MODAL DETALLE DE FACTURA / RECIBO --}}
<div class="invoice-modal is-hidden" id="invoiceModal" role="dialog" aria-modal="true" aria-labelledby="invoiceModalTitle" aria-hidden="true">
  <div class="invoice-modal-backdrop" id="invoiceModalBackdrop"></div>
  <div class="invoice-modal-dialog" id="printableInvoiceArea">
    <button type="button" class="invoice-modal-close" id="invoiceModalClose" aria-label="Cerrar detalle de factura">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>

    <div class="invoice-doc-header">
      <div class="invoice-doc-brand">
        <img src="{{ asset('images/Logo moderno de Recursos Pachabol.png') }}" alt="Recursos Pachabol">
        <div>
          <strong>PACHABOL SRL · Recursos Pachabol</strong>
          <small>Av. Raúl Salmón #26, Edif. Victoria P. Baja Of. 7 · La Paz, Bolivia</small>
          <small>contacto@pachabol.com · +591 76767729</small>
        </div>
      </div>
      <div class="invoice-doc-number">
        <span class="invoice-doc-label">COMPROBANTE DIGITAL</span>
        <h3 id="invoiceModalTitle">REC-2026-00000</h3>
        <small id="invoiceModalAuth">Autorización: AUTH-PB-000000</small>
      </div>
    </div>

    <div class="invoice-doc-meta-grid">
      <div>
        <small>Cliente / Razón Social</small>
        <strong id="invoiceModalClient">-</strong>
        <span id="invoiceModalCompany">-</span>
      </div>
      <div>
        <small>NIT / CI</small>
        <strong id="invoiceModalNit">-</strong>
        <span id="invoiceModalEmail">-</span>
      </div>
      <div>
        <small>Fecha y Método de Pago</small>
        <strong id="invoiceModalDate">-</strong>
        <span id="invoiceModalPayment">-</span>
      </div>
    </div>

    <div class="invoice-doc-table-wrap">
      <table class="invoice-doc-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Descripción del Recurso</th>
            <th>Categoría</th>
            <th class="text-right">P. Unit.</th>
            <th class="text-right">Subtotal</th>
          </tr>
        </thead>
        <tbody id="invoiceModalItems"></tbody>
      </table>
    </div>

    <div class="invoice-doc-totals">
      <div class="invoice-doc-totals-row">
        <span>Subtotal</span>
        <strong id="invoiceModalSubtotal">Bs. 0.00</strong>
      </div>
      <div class="invoice-doc-totals-row is-hidden" id="invoiceModalDiscountRow">
        <span id="invoiceModalDiscountLabel">Descuento</span>
        <strong id="invoiceModalDiscount">- Bs. 0.00</strong>
      </div>
      <div class="invoice-doc-totals-row is-total">
        <span>Total Pagado</span>
        <strong id="invoiceModalTotal">Bs. 0.00</strong>
      </div>
    </div>

    <div class="invoice-doc-actions">
      <button type="button" class="btn btn-outline btn-sm" id="invoiceModalPrintBtn">
        <i data-lucide="printer" aria-hidden="true"></i>
        <span>Imprimir / Guardar PDF</span>
      </button>
      <button type="button" class="btn btn-primary btn-sm" id="invoiceModalExploreBtn">
        <i data-lucide="folder-open" aria-hidden="true"></i>
        <span>Explorar Archivos de esta Compra</span>
      </button>
    </div>
  </div>
</div>
@endsection
