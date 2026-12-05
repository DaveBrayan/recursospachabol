@php
  $footerWaDigits = preg_replace('/\D+/', '', (string) ($cms['recContactWhatsapp'] ?? '59176767729')) ?: '59176767729';
  $footerEmail = $cms['recContactEmail'] ?? 'contacto@pachabol.com';
  $footerCopy = $cms['recFooterCopy'] ?? 'Pachabol. Todos los derechos reservados.';
@endphp
<footer class="site-footer" id="contacto">
  <div class="footer-brand anim-up">
    <img src="{{ asset('images/Logo moderno de Recursos Pachabol.png') }}" alt="{{ $cms['recBrandName'] ?? 'Recursos Pachabol' }}">
    <p>{{ $cms['recFooterDesc'] ?? 'Tu aliado en el acceso a recursos técnicos, normativas y herramientas especializadas para profesionales.' }}</p>
    <div class="social" aria-label="Redes sociales">
      <a href="https://www.facebook.com/pachaconsultingbolivia" target="_blank" rel="noopener" aria-label="Facebook"><i data-lucide="facebook" aria-hidden="true"></i></a>
      <a href="{{ route('home') }}#recursos" aria-label="Catálogo"><i data-lucide="layout-grid" aria-hidden="true"></i></a>
      <a href="https://wa.me/{{ $footerWaDigits }}" target="_blank" rel="noopener" aria-label="WhatsApp"><i data-lucide="message-circle" aria-hidden="true"></i></a>
      <a href="mailto:{{ $footerEmail }}" aria-label="Correo"><i data-lucide="mail" aria-hidden="true"></i></a>
    </div>
  </div>

  <div class="footer-col anim-up">
    <h4>Enlaces Rápidos</h4>
    <a href="{{ route('home') }}"><i data-lucide="home" aria-hidden="true"></i> Inicio</a>
    <a href="{{ route('home') }}#recursos"><i data-lucide="folder-kanban" aria-hidden="true"></i> Recursos</a>
    <a href="{{ route('home') }}#categorias"><i data-lucide="layout-grid" aria-hidden="true"></i> Categorías</a>
    <a href="#faq"><i data-lucide="help-circle" aria-hidden="true"></i> FAQs</a>
  </div>

  <div class="footer-col anim-up">
    <h4>Categorías</h4>
    <a href="{{ route('tienda', ['categoria' => 'medio-ambiente']) }}"><i data-lucide="leaf" aria-hidden="true"></i> Medio Ambiente</a>
    <a href="{{ route('tienda', ['categoria' => 'syso']) }}"><i data-lucide="hard-hat" aria-hidden="true"></i> SYSO</a>
    <a href="{{ route('tienda', ['categoria' => 'inocuidad-alimentaria']) }}"><i data-lucide="shield-check" aria-hidden="true"></i> Inocuidad</a>
    <a href="{{ route('detalle', 'sistema-gerencial-360') }}"><i data-lucide="sparkles" aria-hidden="true"></i> Gerencial 360°™</a>
  </div>

  <div class="footer-col anim-up">
    <h4>Soporte</h4>
    <a href="{{ route('contactos') }}"><i data-lucide="mail" aria-hidden="true"></i> Contactos</a>
    <a href="{{ route('contactos') }}"><i data-lucide="headphones" aria-hidden="true"></i> Soporte 24/7</a>
    <a href="{{ route('home') }}#faq"><i data-lucide="file-check" aria-hidden="true"></i> Términos y Condiciones</a>
  </div>

  <div class="copyright">
    <span>{{ str_contains($footerCopy, '©') ? $footerCopy : ('© ' . date('Y') . ' ' . $footerCopy) }}</span>
    <span>Innovación y conocimiento para un futuro mejor <i data-lucide="leaf" aria-hidden="true"></i></span>
  </div>
</footer>
