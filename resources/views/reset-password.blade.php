@extends('layouts.app')

@section('title', 'Restablecer Contraseña | Recursos Pachabol')
@section('body_class', 'page-perfil')

@section('content')
<section class="store-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>
  <div class="store-hero-inner">
    <x-breadcrumb current="Restablecer Contraseña" class="breadcrumb--store" />
    <div class="store-hero-top">
      <div class="store-hero-copy">
        <span class="tag"><i data-lucide="shield-check" aria-hidden="true"></i> Seguridad de Cuenta</span>
        <h1>Restablecer tu Contraseña</h1>
        <p>Crea una nueva contraseña personal para acceder a tu biblioteca y comprobantes en Recursos Pachabol.</p>
      </div>
    </div>
  </div>
</section>

<section class="store-catalog" style="max-width:560px; margin:0 auto; padding-bottom:64px;">
  <div class="card spotlight-card" style="padding:28px;">
    @if (!$valid)
      <div class="auth-alert is-error" role="alert">
        El enlace de restablecimiento es inválido o ha expirado. Vuelve a solicitar la recuperación desde <strong>Iniciar Sesión → ¿Olvidaste tu contraseña?</strong>.
      </div>
      <div style="margin-top:16px;">
        <a href="{{ route('home') }}" class="btn btn-primary btn-md btn-block">Volver al Inicio</a>
      </div>
    @else
      <div class="auth-alert is-hidden" id="resetPassPageFeedback" role="alert"></div>

      <form id="resetPassPageForm" action="{{ route('api.auth.reset') }}" novalidate>
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">

        <div class="form-field">
          <label>Cuenta a restablecer</label>
          <input type="text" class="input-readonly" value="{{ $email }}" readonly disabled>
        </div>

        <div class="form-field">
          <label for="resetNewPass">Nueva contraseña (mín. 6 caracteres) *</label>
          <div class="input-icon-wrap">
            <i data-lucide="lock" aria-hidden="true"></i>
            <input type="password" id="resetNewPass" name="password" placeholder="Mínimo 6 caracteres" required autocomplete="new-password">
            <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="resetNewPass" aria-label="Mostrar u ocultar contraseña">
              <i data-lucide="eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <div class="form-field">
          <label for="resetConfirmPass">Confirmar nueva contraseña *</label>
          <div class="input-icon-wrap">
            <i data-lucide="shield-check" aria-hidden="true"></i>
            <input type="password" id="resetConfirmPass" name="password_confirmation" placeholder="Repite tu contraseña" required autocomplete="new-password">
            <button type="button" class="toggle-pass-btn js-toggle-pass" data-target="resetConfirmPass" aria-label="Mostrar u ocultar confirmación">
              <i data-lucide="eye" aria-hidden="true"></i>
            </button>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg btn-block" id="resetPassPageBtn">
          <i data-lucide="check-circle-2" aria-hidden="true"></i>
          <span>Guardar Nueva Contraseña</span>
        </button>
      </form>
    @endif
  </div>
</section>
@endsection
