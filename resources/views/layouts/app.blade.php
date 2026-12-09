<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#05b66c">
  <title>@yield('title', $cms['recSiteTitle'] ?? 'Recursos Pachabol')</title>
  <link rel="icon" type="image/png" href="{{ asset('images/Logo moderno de Recursos Pachabol.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/recursos.css') }}?v={{ @filemtime(public_path('css/recursos.css')) ?: 1 }}">
  @stack('styles')
</head>

<body class="@yield('body_class', 'page-home')"
      data-home-url="{{ route('home') }}"
      data-coupon-url="{{ route('api.cupon.validar') }}"
      data-logout-url="{{ route('api.auth.logout') }}"
      data-checkout-url="{{ route('checkout') }}"
      data-default-currency="{{ $currencyCfg['default_currency'] ?? 'BOB' }}"
      data-usd-rate="{{ number_format((float) ($currencyCfg['usd_exchange_rate'] ?? 6.96), 2, '.', '') }}"
      data-bob-enabled="{{ ($currencyCfg['bob_enabled'] ?? true) ? '1' : '0' }}"
      data-usd-enabled="{{ ($currencyCfg['usd_enabled'] ?? true) ? '1' : '0' }}">
  <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

  @include('partials.navbar')

  <main>
    @yield('content')
  </main>

  @include('partials.footer')
  @include('partials.cart-drawer')
  @include('partials.auth-modal')
  @include('partials.floating-cart')
  @include('partials.whatsapp-bubble')

  <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/split-type@0.3.4/umd/index.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/vanilla-tilt@1.8.1/dist/vanilla-tilt.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/tsparticles-slim@2.12.0/tsparticles.slim.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
  <script src="{{ asset('js/recursos.js') }}?v={{ @filemtime(public_path('js/recursos.js')) ?: 1 }}"></script>
  @stack('scripts')
</body>

</html>
