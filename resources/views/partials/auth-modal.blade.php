<div class="auth-modal is-hidden" id="authModal" role="dialog" aria-modal="true" aria-labelledby="authModalTitle" aria-hidden="true">
  <div class="auth-modal-backdrop" id="authModalBackdrop"></div>

  <div class="auth-modal-dialog">
    <button type="button" class="auth-modal-close" id="authModalClose" aria-label="Cerrar ventana de acceso">
      <i data-lucide="x" aria-hidden="true"></i>
    </button>

    <div class="auth-modal-aside">
      <div class="auth-aside-badge">
        <i data-lucide="sparkles" aria-hidden="true"></i> Ecosistema Pachabol
      </div>
      <h2>Accede a tus recursos digitales 24/7</h2>
      <p>Guarda tus descargas, aplica cupones exclusivos y recibe actualizaciones técnicas directamente en tu cuenta.</p>
      <ul class="auth-aside-list">
        <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Acceso inmediato a tus compras</li>
        <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Cupones de descuento exclusivos</li>
        <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Soporte prioritario con asesores</li>
      </ul>
    </div>

    <div class="auth-modal-main">
      <div class="auth-tabs" role="tablist" aria-label="Modo de acceso">
        <button type="button"
                class="auth-tab is-active"
                id="tabLoginBtn"
                role="tab"
                aria-selected="true"
                aria-controls="panelLogin"
                data-auth-tab="login">
          Iniciar Sesión
        </button>
        <button type="button"
                class="auth-tab"
                id="tabRegisterBtn"
                role="tab"
                aria-selected="false"
                aria-controls="panelRegister"
                data-auth-tab="register">
          Crear Cuenta
        </button>
      </div>

      <h3 class="auth-modal-heading" id="authModalTitle">Bienvenido de nuevo</h3>
      <p class="auth-modal-sub" id="authModalSubtitle">Ingresa tus credenciales para continuar.</p>

      <div class="auth-alert is-hidden" id="authFeedback" role="alert" aria-live="polite"></div>

      {{-- MODALIDAD 1: LOGIN --}}
      <form id="authLoginForm" class="auth-form" action="{{ route('api.auth.login') }}" novalidate>
        <div class="form-field">
          <label for="loginEmail">Correo electrónico</label>
          <div class="input-icon-wrap">
            <i data-lucide="mail" aria-hidden="true"></i>
            <input type="email" id="loginEmail" name="email" placeholder="nombre@correo.com" required autocomplete="email">
          </div>
        </div>

        <div class="form-field">
          <label for="loginPassword">Contraseña</label>
          <div class="input-icon-wrap">
            <i data-lucide="lock" aria-hidden="true"></i>
            <input type="password" id="loginPassword" name="password" placeholder="••••••••" required autocomplete="current-password">
            <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="loginPassword" aria-label="Mostrar u ocultar contraseña">
              <i data-lucide="eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <label class="auth-remember">
          <input type="checkbox" name="remember" value="1" checked>
          <span>Mantener mi sesión iniciada</span>
        </label>

        <x-button type="submit" variant="primary" size="lg" class="btn-block" id="authLoginSubmit" icon="log-in">
          Iniciar Sesión
        </x-button>

        <p class="auth-switch-hint">
          ¿Aún no tienes cuenta?
          <button type="button" class="auth-switch-link" data-switch-auth="register">Crear cuenta gratis</button>
        </p>
      </form>

      {{-- MODALIDAD 2: CREAR CUENTA --}}
      <form id="authRegisterForm" class="auth-form is-hidden" action="{{ route('api.auth.register') }}" novalidate>
        <div class="form-field">
          <label for="regUsername">Usuario *</label>
          <div class="input-icon-wrap">
            <i data-lucide="at-sign" aria-hidden="true"></i>
            <input type="text" id="regUsername" name="username" placeholder="Ej. laura.rojas" required autocomplete="username" pattern="[^\s]+">
          </div>
          <small class="field-availability is-hidden" id="regUsernameStatus"></small>
        </div>

        <div class="form-field">
          <label for="regName">Nombre completo *</label>
          <div class="input-icon-wrap">
            <i data-lucide="user" aria-hidden="true"></i>
            <input type="text" id="regName" name="name" placeholder="Ej. Ing. Laura Rojas" required autocomplete="name">
          </div>
        </div>

        <div class="form-field">
          <label for="regEmail">Correo electrónico *</label>
          <div class="input-icon-wrap">
            <i data-lucide="mail" aria-hidden="true"></i>
            <input type="email" id="regEmail" name="email" placeholder="nombre@correo.com" required autocomplete="email">
          </div>
          <small class="field-availability is-hidden" id="regEmailStatus"></small>
        </div>

        <div class="form-field">
          <label for="regPassword">Contraseña (mín. 6 caracteres)</label>
          <div class="input-icon-wrap">
            <i data-lucide="lock" aria-hidden="true"></i>
            <input type="password" id="regPassword" name="password" placeholder="Mínimo 6 caracteres" required autocomplete="new-password">
            <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="regPassword" aria-label="Mostrar u ocultar contraseña">
              <i data-lucide="eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <div class="form-field">
          <label for="regPasswordConfirm">Confirmar contraseña</label>
          <div class="input-icon-wrap">
            <i data-lucide="shield-check" aria-hidden="true"></i>
            <input type="password" id="regPasswordConfirm" name="password_confirmation" placeholder="Repite tu contraseña" required autocomplete="new-password">
            <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="regPasswordConfirm" aria-label="Mostrar u ocultar confirmación de contraseña">
              <i data-lucide="eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <x-button type="submit" variant="primary" size="lg" class="btn-block" id="authRegisterSubmit" icon="user-plus">
          Crear Cuenta
        </x-button>

        <p class="auth-switch-hint">
          ¿Ya tienes una cuenta?
          <button type="button" class="auth-switch-link" data-switch-auth="login">Inicia sesión aquí</button>
        </p>
      </form>
    </div>
  </div>
</div>
