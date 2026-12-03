@extends('layouts.app')

@section('title', 'Contactos y Soporte 24/7 | Recursos Pachabol')
@section('body_class', 'page-contactos')

@section('content')
<section class="store-hero contact-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="store-hero-inner">
    <x-breadcrumb current="Contactos" class="breadcrumb--store" />

    <div class="contact-hero-copy">
      <span class="tag"><i data-lucide="headphones" aria-hidden="true"></i> Atención Profesional 24/7</span>
      <h1>¿Necesitas asesoría técnica o ayuda con tu compra?</h1>
      <p>Nuestro equipo de especialistas en ingeniería, normativa y soporte digital está listo para atenderte por el canal que prefieras.</p>
    </div>
  </div>
</section>

<section class="contact-section">
  <div class="contact-channels">
    @foreach ($canales as $canal)
      <article class="contact-card spotlight-card tilt-card anim-card">
        <div class="contact-card-ico" aria-hidden="true">
          <i data-lucide="{{ $canal['icon'] }}"></i>
        </div>
        <h3>{{ $canal['title'] }}</h3>
        <strong class="contact-card-val">{{ $canal['value'] }}</strong>
        <p>{{ $canal['desc'] }}</p>
        <x-button variant="outline"
                  size="sm"
                  :href="$canal['href']"
                  target="{{ $canal['external'] ? '_blank' : null }}"
                  rel="{{ $canal['external'] ? 'noopener' : null }}"
                  iconRight="arrow-right">
          {{ $canal['cta'] }}
        </x-button>
      </article>
    @endforeach
  </div>

  <div class="contact-grid">
    <div class="contact-form-card spotlight-card anim-left" id="contactFormCard">
      <div class="contact-form-head">
        <span class="contact-badge"><i data-lucide="send" aria-hidden="true"></i> Escríbenos</span>
        <h2>Envíanos un mensaje directo</h2>
        <p>Completa el formulario y recibirás respuesta en tu correo o WhatsApp en pocos minutos.</p>
      </div>

      <form id="contactForm" class="contact-form" action="{{ route('api.contactos.enviar') }}" novalidate>
        <div class="form-row-2">
          <div class="form-field">
            <label for="contactNombre">Nombre completo <span class="req">*</span></label>
            <input type="text" id="contactNombre" name="nombre" placeholder="Ej. Ing. Carlos Mendoza" required autocomplete="name">
            <p class="field-error is-hidden" id="error-nombre"></p>
          </div>
          <div class="form-field">
            <label for="contactEmail">Correo electrónico <span class="req">*</span></label>
            <input type="email" id="contactEmail" name="email" placeholder="nombre@empresa.com" required autocomplete="email">
            <p class="field-error is-hidden" id="error-email"></p>
          </div>
        </div>

        <div class="form-row-2">
          <div class="form-field">
            <label for="contactTelefono">WhatsApp / Teléfono</label>
            <input type="tel" id="contactTelefono" name="telefono" placeholder="Ej. +591 76767729" autocomplete="tel">
            <p class="field-error is-hidden" id="error-telefono"></p>
          </div>
          <div class="form-field">
            <label for="contactAsunto">Motivo de consulta <span class="req">*</span></label>
            <select id="contactAsunto" name="asunto" required>
              <option value="Consulta sobre recursos y plantillas">Consulta sobre recursos y plantillas</option>
              <option value="Cotización corporativa o pack personalizado">Cotización corporativa o pack personalizado</option>
              <option value="Soporte con descarga o acceso">Soporte con descarga o acceso</option>
              <option value="Métodos de pago QR / Tarjeta">Métodos de pago QR / Tarjeta</option>
            </select>
            <p class="field-error is-hidden" id="error-asunto"></p>
          </div>
        </div>

        <div class="form-field">
          <label for="contactMensaje">Mensaje <span class="req">*</span></label>
          <textarea id="contactMensaje" name="mensaje" rows="4" placeholder="Cuéntanos qué recurso o normativa necesitas..." required></textarea>
          <p class="field-error is-hidden" id="error-mensaje"></p>
        </div>

        <div class="contact-form-feedback is-hidden" id="contactFeedback" role="status" aria-live="polite"></div>

        <div class="contact-form-actions">
          <x-button type="submit" variant="primary" size="lg" id="contactSubmitBtn" icon="send">
            Enviar Mensaje
          </x-button>
          <x-button type="button" variant="whatsapp" size="lg" id="contactWaDirectBtn" icon="message-circle">
            Enviar por WhatsApp
          </x-button>
        </div>
      </form>
    </div>

    <aside class="contact-info-panel anim-right">
      <div class="contact-panel-dark">
        <span class="why-pill"><i data-lucide="shield-check" aria-hidden="true"></i> PACHABOL SRL</span>
        <h3>Respaldo técnico garantizado</h3>
        <p>Más de 1,800 archivos técnicos, matrices en Excel y manuales editables respaldados por especialistas en ingeniería ambiental, seguridad industrial e inocuidad.</p>

        <ul class="contact-checklist">
          <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Descarga inmediata tras confirmar pago</li>
          <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Asistencia personalizada por WhatsApp</li>
          <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Facturación y licencias corporativas</li>
          <li><i data-lucide="check-circle-2" aria-hidden="true"></i> Pagos por QR, Tarjeta o PayPal</li>
        </ul>

        <div class="contact-office-box">
          <i data-lucide="building-2" aria-hidden="true"></i>
          <div>
            <strong>Oficina La Paz, Bolivia</strong>
            <small>Av. Raúl Salmón #26, Edif. Victoria, P. Baja Of. 7</small>
          </div>
        </div>
      </div>
    </aside>
  </div>
</section>
@endsection
