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

    <div class="profile-header-grid">
      <div class="profile-identity-card spotlight-card">
        <div class="profile-identity-top">
          <div class="profile-avatar" aria-hidden="true">{{ $initials }}</div>
          <div class="profile-identity-meta">
            <div class="profile-badges-row">
              <span class="profile-verified-badge">
                <i data-lucide="badge-check" aria-hidden="true"></i>
                <span>Comprador Verificado</span>
              </span>
              <span class="profile-username-badge" id="profileDisplayUsernameBadge">
                <i data-lucide="at-sign" aria-hidden="true"></i>
                <span>{{ $profile['username'] }}</span>
              </span>
              <span class="profile-member-since">Miembro desde {{ $profile['member_since'] }}</span>
            </div>
            <h1 id="profileDisplayName">{{ $profile['name'] }}</h1>
            <p class="profile-email-line">
              <i data-lucide="mail" aria-hidden="true"></i>
              <span id="profileDisplayEmail">{{ $profile['email'] }}</span>
            </p>
          </div>
          @auth
            <div class="profile-identity-top-actions">
              <button type="button" class="btn btn-secondary btn-sm" id="editProfileToggleBtn" aria-expanded="false" aria-controls="profileEditFormWrap">
                <i data-lucide="pencil" aria-hidden="true"></i>
                <span>Editar Perfil</span>
              </button>
              <button type="button" class="btn btn-outline btn-sm" id="changePasswordToggleBtn" aria-expanded="false" aria-controls="profilePasswordFormWrap">
                <i data-lucide="key-round" aria-hidden="true"></i>
                <span>Cambiar Contraseña</span>
              </button>
              <button type="button" class="btn btn-outline btn-sm js-logout-btn" id="profileLogoutBtn">
                <i data-lucide="log-out" aria-hidden="true"></i>
                <span>Cerrar Sesión</span>
              </button>
            </div>
          @endauth
        </div>

        <div class="profile-details-chips">
          <div class="profile-detail-chip">
            <i data-lucide="at-sign" aria-hidden="true"></i>
            <div>
              <small>Usuario (Fijo)</small>
              <strong id="profileDisplayUsername">{{ $profile['username'] }}</strong>
            </div>
          </div>
          <div class="profile-detail-chip">
            <i data-lucide="file-badge-2" aria-hidden="true"></i>
            <div>
              <small>Razón Social / Titular</small>
              <strong id="profileDisplayCompany">{{ $profile['razon_social'] }}</strong>
            </div>
          </div>
          <div class="profile-detail-chip">
            <i data-lucide="file-text" aria-hidden="true"></i>
            <div>
              <small id="profileDisplayDocLabel">Documento ({{ $profile['doc_type_label'] }})</small>
              <strong id="profileDisplayNit">{{ $profile['nit_display'] }}</strong>
            </div>
          </div>
          <div class="profile-detail-chip">
            <i data-lucide="phone" aria-hidden="true"></i>
            <div>
              <small>Teléfono / WhatsApp</small>
              <strong id="profileDisplayPhone">{{ $profile['phone_display'] }}</strong>
            </div>
          </div>
        </div>

        <div class="profile-card-actions" role="tablist" aria-label="Secciones de Mi Perfil">
          <button type="button"
                  class="btn {{ $activeTab === 'recursos' ? 'btn-primary is-active' : 'btn-outline' }} btn-sm profile-view-tab"
                  id="tabBtnRecursos"
                  role="tab"
                  aria-selected="{{ $activeTab === 'recursos' ? 'true' : 'false' }}"
                  aria-controls="tabPanelRecursos"
                  data-profile-tab="recursos">
            <i data-lucide="layout-grid" aria-hidden="true"></i>
            <span>Mis Recursos</span>
            <span class="profile-inline-count">{{ $stats['total_packs'] }}</span>
          </button>
          <button type="button"
                  class="btn {{ $activeTab === 'facturas' ? 'btn-primary is-active' : 'btn-outline' }} btn-sm profile-view-tab"
                  id="tabBtnFacturas"
                  role="tab"
                  aria-selected="{{ $activeTab === 'facturas' ? 'true' : 'false' }}"
                  aria-controls="tabPanelFacturas"
                  data-profile-tab="facturas">
            <i data-lucide="receipt" aria-hidden="true"></i>
            <span>Recibos</span>
            <span class="profile-inline-count">{{ $stats['total_invoices'] }}</span>
          </button>
          <button type="button"
                  class="btn {{ $activeTab === 'aportar' ? 'btn-primary is-active' : 'btn-outline' }} btn-sm profile-view-tab"
                  id="tabBtnAportar"
                  role="tab"
                  aria-selected="{{ $activeTab === 'aportar' ? 'true' : 'false' }}"
                  aria-controls="tabPanelAportar"
                  data-profile-tab="aportar">
            <i data-lucide="upload-cloud" aria-hidden="true"></i>
            <span>Aportar a Comunidad</span>
            <span class="profile-inline-count" id="userContributionsCount">{{ $userContributions->count() }}</span>
          </button>
        </div>

        @auth
          <div class="profile-edit-wrap is-hidden" id="profileEditFormWrap">
            <form id="profileEditForm" action="{{ route('api.perfil.actualizar') }}" class="profile-edit-form" novalidate>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profUsername">Usuario <small>(no se puede cambiar)</small></label>
                  <input type="text" id="profUsername" class="input-readonly" value="{{ $profile['username'] }}" readonly disabled>
                </div>
                <div class="form-field">
                  <label for="profEmail">Correo electrónico *</label>
                  <input type="email" id="profEmail" name="email" value="{{ $profile['email'] }}" required>
                  <small class="field-availability is-hidden" id="profEmailStatus"></small>
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profFirstName">Nombre(s) *</label>
                  <input type="text" id="profFirstName" name="first_name" value="{{ $profile['first_name'] }}" required>
                </div>
                <div class="form-field">
                  <label for="profLastName">Apellido(s) *</label>
                  <input type="text" id="profLastName" name="last_name" value="{{ $profile['last_name'] }}" required>
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profPhone">Teléfono / WhatsApp</label>
                  <input type="text" id="profPhone" name="phone" value="{{ $profile['phone'] }}" placeholder="+591 7XXXXXXX">
                </div>
                <div class="form-field">
                  <label for="profDocType">Documento *</label>
                  <select id="profDocType" name="doc_type" required>
                    <option value="1" {{ $profile['doc_type'] === '1' ? 'selected' : '' }}>CI — Cédula de Identidad</option>
                    <option value="5" {{ $profile['doc_type'] === '5' ? 'selected' : '' }}>NIT — Tributario</option>
                    <option value="2" {{ $profile['doc_type'] === '2' ? 'selected' : '' }}>CIX — Extranjero</option>
                    <option value="3" {{ $profile['doc_type'] === '3' ? 'selected' : '' }}>PAS — Pasaporte</option>
                    <option value="4" {{ $profile['doc_type'] === '4' ? 'selected' : '' }}>OD — Otro</option>
                  </select>
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profNit">Número de CI / NIT *</label>
                  <input type="text" id="profNit" name="nit" value="{{ $profile['nit'] }}" placeholder="Ej. 9210292" required>
                </div>
                <div class="form-field">
                  <label for="profDocComplement">Complemento CI (opcional)</label>
                  <input type="text" id="profDocComplement" name="doc_complement" value="{{ $profile['doc_complement'] }}" placeholder="Opcional (Ej. LP)">
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profRazonSocial">Razón Social / Nombre Completo *</label>
                  <input type="text" id="profRazonSocial" name="razon_social" value="{{ $profile['razon_social'] }}" required>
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

          <div class="profile-edit-wrap is-hidden" id="profilePasswordFormWrap">
            <form id="profilePasswordForm" action="{{ route('api.perfil.password') }}" class="profile-edit-form" novalidate>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profCurrPass">Contraseña actual *</label>
                  <div class="input-icon-wrap">
                    <i data-lucide="lock" aria-hidden="true"></i>
                    <input type="password" id="profCurrPass" name="current_password" placeholder="Tu contraseña actual" required autocomplete="current-password">
                    <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="profCurrPass" aria-label="Mostrar u ocultar contraseña">
                      <i data-lucide="eye" aria-hidden="true"></i>
                    </button>
                  </div>
                </div>
                <div class="form-field">
                  <label for="profNewPass">Nueva contraseña (mín. 6 caracteres) *</label>
                  <div class="input-icon-wrap">
                    <i data-lucide="key-round" aria-hidden="true"></i>
                    <input type="password" id="profNewPass" name="password" placeholder="Mínimo 6 caracteres" required autocomplete="new-password">
                    <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="profNewPass" aria-label="Mostrar u ocultar nueva contraseña">
                      <i data-lucide="eye" aria-hidden="true"></i>
                    </button>
                  </div>
                </div>
              </div>
              <div class="form-row-2">
                <div class="form-field">
                  <label for="profConfirmPass">Confirmar nueva contraseña *</label>
                  <div class="input-icon-wrap">
                    <i data-lucide="shield-check" aria-hidden="true"></i>
                    <input type="password" id="profConfirmPass" name="password_confirmation" placeholder="Repite la nueva contraseña" required autocomplete="new-password">
                    <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="profConfirmPass" aria-label="Mostrar u ocultar confirmación">
                      <i data-lucide="eye" aria-hidden="true"></i>
                    </button>
                  </div>
                </div>
                <div class="form-field profile-edit-submit-col">
                  <button type="submit" class="btn btn-primary btn-sm" id="profilePasswordSaveBtn">
                    <i data-lucide="shield-check" aria-hidden="true"></i>
                    <span>Actualizar Contraseña</span>
                  </button>
                </div>
              </div>
              <div class="contact-form-feedback is-hidden" id="profilePasswordFeedback" role="status" aria-live="polite"></div>
            </form>
          </div>

          <div id="forcePasswordFlag" data-required="{{ !empty($mustChangePassword) ? '1' : '0' }}"></div>
        @endauth
      </div>

      <div class="profile-stats-panel profile-stats-panel--compact">
        <div class="profile-stat-card profile-stat-card--row">
          <div class="profile-stat-row-left">
            <span class="stat-icon"><i data-lucide="package-check" aria-hidden="true"></i></span>
            <div>
              <small>Recursos Comprados</small>
              <span class="profile-stat-sub">En tu biblioteca personal</span>
            </div>
          </div>
          <strong>{{ $stats['total_packs'] }}</strong>
        </div>
        <div class="profile-stat-card profile-stat-card--row">
          <div class="profile-stat-row-left">
            <span class="stat-icon"><i data-lucide="files" aria-hidden="true"></i></span>
            <div>
              <small>Archivos en Carpetas</small>
              <span class="profile-stat-sub">Listos para descargar 24/7</span>
            </div>
          </div>
          <strong>{{ $stats['total_files'] }}</strong>
        </div>
        <div class="profile-stat-card profile-stat-card--row">
          <div class="profile-stat-row-left">
            <span class="stat-icon"><i data-lucide="receipt" aria-hidden="true"></i></span>
            <div>
              <small>Recibos</small>
              <span class="profile-stat-sub">Comprobantes emitidos</span>
            </div>
          </div>
          <strong>{{ $stats['total_invoices'] }}</strong>
        </div>
      </div>
    </div>
  </div>
</section>

{{-- PESTAÑA 1: MIS RECURSOS (CARDS ESTILO HOME + EXPLORADOR DE CARPETAS AL HACER CLIC EN REVISAR) --}}
<section class="profile-section {{ $activeTab === 'recursos' ? '' : 'is-hidden' }}" id="tabPanelRecursos" role="tabpanel" aria-labelledby="tabBtnRecursos">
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
        <p>Explora nuestra tienda digital para adquirir tus packs y acceder a tus descargas.</p>
        <div class="profile-empty-actions">
          <a href="{{ route('tienda') }}" class="btn btn-primary btn-md">
            <i data-lucide="store" aria-hidden="true"></i>
            <span>Ir a la Tienda</span>
          </a>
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

      <div class="profile-resources-list" id="purchasedMosaicGrid">
        @foreach ($purchasedResources as $recurso)
          @php
            $storeCat = $recurso['store_category'] ?? 'syso';
            $catStyle = $themeMap[$storeCat] ?? ['class' => 'cat-syso', 'icon' => 'layers'];
          @endphp
          <article class="profile-resource-row spotlight-card {{ $catStyle['class'] }}" data-slug="{{ $recurso['slug'] }}">
            <button type="button"
                    class="profile-resource-thumb js-open-explorer-pack"
                    data-slug="{{ $recurso['slug'] }}"
                    aria-label="Revisar material de {{ $recurso['full_title'] }}">
              <img src="{{ asset($recurso['card_img']) }}" alt="{{ $recurso['card_alt'] }}" loading="lazy">
            </button>

            <div class="profile-resource-info">
              <div class="profile-resource-badges">
                <span class="card-cat-pill {{ $catStyle['class'] }}">
                  <i data-lucide="{{ $catStyle['icon'] }}" aria-hidden="true"></i>
                  <span>{{ $recurso['category'] }}</span>
                </span>
                <span class="profile-res-files-chip">{{ $recurso['files_total'] }} archivos</span>
                @if (!empty($recurso['total_size_label']))
                  <span class="profile-res-size-chip" title="Peso total descargable">{{ $recurso['total_size_label'] }}</span>
                @endif
                <span class="profile-res-date-chip">Adquirido {{ $recurso['purchased_at'] }}</span>
                @if (!empty($recurso['is_updated']))
                  <span class="profile-res-updated-chip" title="Normativa y documentos revisados">
                    <i data-lucide="refresh-cw" aria-hidden="true"></i>
                    <span>Actualizado</span>
                  </span>
                @endif
              </div>
              <h3>{{ $recurso['full_title'] }}</h3>
            </div>

            <div class="profile-resource-actions">
              <a href="{{ route('perfil.descargar-pack', $recurso['slug']) }}"
                 class="btn btn-outline btn-sm js-fast-pack-dl"
                 data-slug="{{ $recurso['slug'] }}"
                 data-fast-cdn="{{ !empty($fastCdnEnabled) ? '1' : '0' }}"
                 data-prepare-pack-url="{{ route('perfil.preparar-pack') }}"
                 title="Descargar todo el recurso en ZIP">
                <i data-lucide="package" aria-hidden="true"></i>
                <span>Descargar Todo</span>
              </a>
              <button type="button"
                      class="btn btn-primary btn-sm js-open-explorer-pack"
                      data-slug="{{ $recurso['slug'] }}">
                <i data-lucide="folder-open" aria-hidden="true"></i>
                <span>Revisar</span>
              </button>
            </div>
          </article>
        @endforeach
      </div>
    @endif

    {{-- SUGERENCIAS DE TEMAS RELACIONADOS DEBAJO DE MIS RECURSOS --}}
    @if (!empty($relatedSuggestions))
      <div class="profile-suggestions-block" id="profileSuggestionsSection">
        <div class="profile-section-head profile-suggestions-head">
          <div>
            <span class="tag"><i data-lucide="sparkles" aria-hidden="true"></i> Recomendaciones para ti</span>
            <h3>Sugerencias y Temas Relacionados</h3>
            <p>Complementa tu biblioteca técnica con recursos relacionados.</p>
          </div>
          <a href="{{ route('tienda') }}" class="btn btn-outline btn-sm">
            <span>Ver Catálogo</span>
            <i data-lucide="arrow-right" aria-hidden="true"></i>
          </a>
        </div>

        <div class="profile-suggestions-grid">
          @foreach ($relatedSuggestions as $sug)
            @php
              $sugCat = $sug['store_category'] ?? 'syso';
              $sugStyle = $themeMap[$sugCat] ?? ['class' => 'cat-syso', 'icon' => 'layers'];
            @endphp
            <article class="card spotlight-card profile-suggestion-card {{ $sugStyle['class'] }}">
              <div class="profile-suggestion-top">
                <img src="{{ asset($sug['card_img']) }}" alt="{{ $sug['card_alt'] }}" loading="lazy">
                <div>
                  <span class="card-cat-pill {{ $sugStyle['class'] }}">{{ $sug['category'] }}</span>
                  <strong class="profile-suggestion-price js-price-bob" data-bob="{{ number_format($sug['price_bob'], 2, '.', '') }}">
                    Bs. {{ number_format($sug['price_bob'], 2, '.', '') }}
                  </strong>
                </div>
              </div>
              <h4>{{ $sug['full_title'] }}</h4>
              <div class="profile-suggestion-actions">
                <a href="{{ route('detalle', $sug['slug']) }}" class="btn btn-outline btn-sm">Ver Detalles</a>
                <button type="button"
                        class="btn btn-primary btn-sm js-add-cart"
                        data-slug="{{ $sug['slug'] }}"
                        data-title="{{ $sug['full_title'] }}"
                        data-category="{{ $sug['category'] }}"
                        data-img="{{ asset($sug['card_img']) }}"
                        data-price="{{ number_format($sug['price_bob'], 2, '.', '') }}">
                  <i data-lucide="shopping-cart" aria-hidden="true"></i>
                  <span>Agregar</span>
                </button>
              </div>
            </article>
          @endforeach
        </div>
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
           data-download-base="{{ url('/mi-perfil/descargar') }}"
           data-pack-zip-base="{{ url('/mi-perfil/descargar-pack') }}"
           data-selected-zip-url="{{ route('perfil.descargar-seleccion') }}"
           data-prepare-pack-url="{{ route('perfil.preparar-pack') }}"
           data-fast-cdn="{{ !empty($fastCdnEnabled) ? '1' : '0' }}">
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
            <a href="#" class="btn btn-primary btn-sm" id="explorerDownloadAllBtn" title="Descargar todo el recurso en ZIP">
              <i data-lucide="package" aria-hidden="true"></i>
              <span>Descargar Todo</span>
            </a>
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

        <div class="explorer-selection-bar" id="explorerSelectionBar">
          <label class="explorer-select-all-label">
            <input type="checkbox" id="explorerSelectAllCheckbox">
            <span>Seleccionar carpetas y archivos visibles</span>
          </label>
          <div class="explorer-selection-actions">
            <span class="explorer-selected-count" id="explorerSelectedCount">0 seleccionado(s)</span>
            <button type="button" class="btn btn-outline btn-sm is-hidden" id="explorerClearSelBtn">Limpiar</button>
            <button type="button" class="btn btn-secondary btn-sm" id="explorerDownloadSelectedBtn" disabled>
              <i data-lucide="download" aria-hidden="true"></i>
              <span>Descargar Seleccionados (.zip)</span>
            </button>
          </div>
        </div>

        <form method="POST" action="{{ route('perfil.descargar-seleccion') }}" id="explorerZipForm" class="is-hidden">
          @csrf
        </form>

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

{{-- PESTAÑA 2: RECIBOS DE COMPRA CON DETALLES --}}
<section class="profile-section {{ $activeTab === 'facturas' ? '' : 'is-hidden' }}" id="tabPanelFacturas" role="tabpanel" aria-labelledby="tabBtnFacturas">
  <div class="profile-section-head">
    <div>
      <span class="tag"><i data-lucide="receipt" aria-hidden="true"></i> Comprobantes de Pago</span>
      <h2>Recibos de Compra</h2>
      <p>Consulta el detalle de cada compra, métodos de pago, cupones aplicados y descarga o imprime tus recibos.</p>
    </div>
  </div>

  @if (empty($invoices))
    <div class="profile-empty-state profile-empty-state--compact">
      <i data-lucide="receipt" aria-hidden="true"></i>
      <p>Aún no tienes recibos emitidos.</p>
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
              <span>Emitido a: <strong>{{ $inv['billing_name'] }} (NIT/CI: {{ $inv['billing_nit'] }})</strong></span>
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

{{-- PESTAÑA 3: APORTAR MATERIAL A LA COMUNIDAD (SIN IMAGEN) --}}
<section class="profile-section {{ $activeTab === 'aportar' ? '' : 'is-hidden' }}" id="tabPanelAportar" role="tabpanel" aria-labelledby="tabBtnAportar">
  <div class="profile-section-head">
    <div>
      <span class="tag"><i data-lucide="gift" aria-hidden="true"></i> Comunidad Pachabol</span>
      <h2>Enviar Aporte a la Comunidad</h2>
      <p>Comparte guías, formatos o planillas gratuitas. Tu archivo pasará por revisión del administrador y se publicará con tu nombre una vez aprobado.</p>
    </div>
    <a href="{{ route('comunidad') }}" class="btn btn-outline btn-sm">
      <i data-lucide="external-link" aria-hidden="true"></i>
      <span>Ver Aportes Publicados</span>
    </a>
  </div>

  <div class="contrib-workspace">
      <form class="card spotlight-card contrib-form-card"
            id="communityUploadForm"
            action="{{ route('api.perfil.aportes.store') }}"
            enctype="multipart/form-data"
            novalidate>
        <div class="contrib-form-head">
          <span class="tag"><i data-lucide="file-plus-2" aria-hidden="true"></i> Revisión del Administrador · Sin Imagen</span>
          <h3>Crear Aporte Gratuito</h3>
        </div>

        <div class="auth-alert is-hidden" id="contribFeedback" role="alert"></div>

        <div class="form-field">
          <label for="contribTitle">Título del aporte / recurso *</label>
          <input type="text" id="contribTitle" name="title" placeholder="Ej. Matriz Básica de Evaluación Ergonómica" required>
        </div>

        <div class="form-row-2">
          <div class="form-field">
            <label for="contribArea">Categoría / Área *</label>
            <select id="contribArea" name="area" required>
              <option value="syso">SYSO · Seguridad</option>
              <option value="medio-ambiente">Medio Ambiente</option>
              <option value="inocuidad">Inocuidad Alimentaria</option>
              <option value="gestion">Gestión Empresarial</option>
            </select>
          </div>
          <div class="form-field">
            <label for="contribFormat">Formato / Software *</label>
            <select id="contribFormat" name="format_label" required>
              <option value="Excel (.xlsx)">Excel (.xlsx)</option>
              <option value="Word (.docx)">Word (.docx)</option>
              <option value="PDF">PDF</option>
              <option value="CSV / Excel">CSV / Excel</option>
              <option value="AutoCAD (.dwg)">AutoCAD (.dwg)</option>
              <option value="ZIP / WinRAR">ZIP / WinRAR</option>
              <option value="PowerPoint (.pptx)">PowerPoint (.pptx)</option>
            </select>
          </div>
        </div>

        <div class="form-field">
          <label for="contribAuthor">Nombre público (aparecerá como "Subido por") *</label>
          <input type="text" id="contribAuthor" name="author_name" value="{{ auth()->user()->name }}" required>
        </div>

        <div class="form-field">
          <label for="contribDescription">Descripción breve del aporte *</label>
          <textarea id="contribDescription" name="description" rows="3" placeholder="Describe qué incluye el documento y en qué ayuda..." required></textarea>
        </div>

        <div class="form-field">
          <label for="contribFile">Archivo a compartir * <small>(PDF, Word, Excel, CSV, ZIP, PPT, DWG — máx. 25 MB, sin imagen)</small></label>
          <label class="contrib-file-drop" for="contribFile">
            <i data-lucide="upload-cloud" aria-hidden="true"></i>
            <span id="contribFileLabel">Haz clic para seleccionar el archivo desde tu dispositivo</span>
            <input type="file" id="contribFile" name="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.csv,.zip,.rar,.ppt,.pptx,.txt,.dwg,.dxf,.odt,.ods" required>
          </label>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block" id="contribSubmitBtn">
          <i data-lucide="send" aria-hidden="true"></i>
          <span>Publicar Aporte en la Comunidad</span>
        </button>
      </form>

      <div class="card spotlight-card contrib-list-card">
        <div class="contrib-form-head">
          <span class="tag"><i data-lucide="folder-heart" aria-hidden="true"></i> Tus Publicaciones</span>
          <h3>Mis Aportes Enviados</h3>
        </div>

        <div class="contrib-empty {{ $userContributions->isEmpty() ? '' : 'is-hidden' }}" id="myContributionsEmpty">
          <i data-lucide="inbox" aria-hidden="true"></i>
          <p>Aún no publicaste aportes en la comunidad. Completa el formulario para compartir el primero.</p>
        </div>

        <div class="contrib-list" id="myContributionsList">
          @foreach ($userContributions as $contrib)
            @php
              $cStatus = $contrib->status ?? ($contrib->is_active ? 'aprobado' : 'pendiente');
              $statusBadge = match($cStatus) {
                'aprobado' => ['label' => 'Aprobado y publicado', 'class' => 'contrib-badge--approved'],
                'rechazado' => ['label' => 'Rechazado', 'class' => 'contrib-badge--rejected'],
                default => ['label' => 'Pendiente de aprobación', 'class' => 'contrib-badge--pending'],
              };
            @endphp
            <article class="contrib-item" data-contrib-id="{{ $contrib->id }}">
              <div class="contrib-item-main">
                <div class="contrib-item-badges">
                  <span class="contrib-badge">{{ $contrib->area_label }}</span>
                  <span class="contrib-badge contrib-badge--fmt">{{ $contrib->format_label }}</span>
                  <span class="contrib-badge {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                </div>
                <strong>{{ $contrib->title }}</strong>
                <small>Subido por: {{ $contrib->author_name }} · {{ $contrib->original_filename }}</small>
                @if ($cStatus === 'rechazado' && !empty($contrib->moderation_note))
                  <small class="contrib-note">Motivo: {{ $contrib->moderation_note }}</small>
                @endif
              </div>
              <div class="contrib-item-actions">
                @if ($cStatus === 'aprobado')
                  <a href="{{ route('comunidad.descargar', $contrib->slug) }}" class="btn btn-outline btn-sm" title="Descargar">
                    <i data-lucide="download" aria-hidden="true"></i>
                  </a>
                @endif
                <button type="button"
                        class="btn btn-outline btn-sm js-delete-contrib"
                        data-url="{{ route('api.perfil.aportes.destroy', $contrib->id) }}"
                        data-id="{{ $contrib->id }}"
                        title="Eliminar aporte">
                  <i data-lucide="trash-2" aria-hidden="true"></i>
                </button>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </div>
</section>

{{-- MODAL DETALLE DE RECIBO --}}
<div class="invoice-modal is-hidden" id="invoiceModal" role="dialog" aria-modal="true" aria-labelledby="invoiceModalTitle" aria-hidden="true">
  <div class="invoice-modal-backdrop" id="invoiceModalBackdrop"></div>
  <div class="invoice-modal-dialog" id="printableInvoiceArea">
    <button type="button" class="invoice-modal-close" id="invoiceModalClose" aria-label="Cerrar detalle de recibo">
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
        <span class="invoice-doc-label">RECIBO DIGITAL</span>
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
