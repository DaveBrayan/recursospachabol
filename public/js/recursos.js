(function () {
  'use strict';

  function refreshIcons() {
    if (window.lucide) {
      lucide.createIcons();
    }
  }
  refreshIcons();

  const WA_PHONE = '59176767729';
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)').matches;

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function getCsrfToken() {
    return (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  }

  async function postJson(url, payload) {
    const res = await fetch(url, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': getCsrfToken()
      },
      body: payload !== undefined ? JSON.stringify(payload) : undefined
    });
    const data = await res.json().catch(function () { return {}; });
    return { ok: res.ok, status: res.status, data: data };
  }

  function openWhatsAppMessage(text) {
    const isMobile = /iPhone|Android|iPad/i.test(navigator.userAgent);
    const baseUrl = isMobile ? 'https://api.whatsapp.com/send?phone=' : 'https://web.whatsapp.com/send?phone=';
    window.open(baseUrl + WA_PHONE + '&text=' + encodeURIComponent(text), '_blank', 'noopener');
  }

  function animateCardsIn(elements, opts) {
    if (reduceMotion || !window.gsap || !elements || !elements.length) return;
    const o = opts || {};
    gsap.fromTo(elements,
      { autoAlpha: 0, y: o.y ?? 18, scale: o.scale ?? 0.96 },
      {
        autoAlpha: 1,
        y: 0,
        scale: 1,
        duration: o.duration ?? 0.44,
        delay: o.delay ?? 0,
        stagger: { each: o.stagger ?? 0.055, from: 'start', grid: 'auto' },
        ease: o.ease ?? 'back.out(1.2)',
        clearProps: 'transform,opacity,visibility'
      }
    );
  }

  function revealOnScroll(selector, fromVars, toVars) {
    if (reduceMotion || !window.gsap || !window.ScrollTrigger) return;
    const els = document.querySelectorAll(selector);
    if (!els.length) return;
    gsap.set(els, Object.assign({ autoAlpha: 0 }, fromVars));
    ScrollTrigger.batch(els, {
      start: 'top 95%',
      once: true,
      onEnter: function (batch) {
        gsap.to(batch, Object.assign({
          autoAlpha: 1,
          duration: 0.55,
          stagger: 0.06,
          ease: 'power2.out',
          clearProps: 'transform,opacity,visibility'
        }, toVars));
      }
    });
  }

  function hydrateDynamicGrid(container) {
    refreshIcons();
    initTiltCards(container);
    bindCartButtons(container);
    syncCartButtonStates(container);
  }

  function initTiltCards(scope) {
    if (reduceMotion || !finePointer || !window.VanillaTilt) return;
    (scope || document).querySelectorAll('.tilt-card').forEach(function (el) {
      if (el.vanillaTilt) return;
      VanillaTilt.init(el, {
        max: 4,
        speed: 550,
        glare: true,
        'max-glare': 0.12,
        scale: 1.012,
        gyroscope: false
      });
    });
  }

  // 1. Spotlight & Tilt
  if (!reduceMotion && finePointer) {
    let spotlightRaf = null;
    document.addEventListener('pointermove', function (e) {
      if (spotlightRaf) return;
      spotlightRaf = requestAnimationFrame(function () {
        spotlightRaf = null;
        const card = e.target.closest('.spotlight-card');
        if (card) {
          const rect = card.getBoundingClientRect();
          card.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
          card.style.setProperty('--my', (e.clientY - rect.top) + 'px');
        }
      });
    }, { passive: true });

    initTiltCards(document);
  }

  // 2. Scroll Progress & Sticky Header
  const progressBar = document.getElementById('scrollProgress');
  const mainHeader = document.getElementById('mainHeader');
  let ticking = false;

  function updateScrollUI() {
    const scrollTop = window.scrollY;
    if (progressBar) {
      const maxScroll = Math.max(document.documentElement.scrollHeight - window.innerHeight, 1);
      const ratio = Math.min(Math.max(scrollTop / maxScroll, 0), 1);
      progressBar.style.transform = 'scaleX(' + ratio + ')';
    }
    if (mainHeader) {
      mainHeader.classList.toggle('is-sticky', scrollTop > 30);
    }
    ticking = false;
  }

  // 3. GSAP + Lenis + Hero Floating Layers
  let lenisInstance = null;

  if (!reduceMotion && window.gsap && window.ScrollTrigger) {
    gsap.registerPlugin(ScrollTrigger);

    if (window.Lenis) {
      lenisInstance = new Lenis({
        duration: 1.0,
        easing: function (t) { return Math.min(1, 1.001 - Math.pow(2, -10 * t)); },
        smoothWheel: true,
        touchMultiplier: 1.4
      });

      lenisInstance.on('scroll', function () {
        ScrollTrigger.update();
        if (!ticking) {
          requestAnimationFrame(updateScrollUI);
          ticking = true;
        }
      });

      gsap.ticker.add(function (time) {
        lenisInstance.raf(time * 1000);
      });
      gsap.ticker.lagSmoothing(0);
    } else {
      window.addEventListener('scroll', function () {
        if (!ticking) {
          requestAnimationFrame(updateScrollUI);
          ticking = true;
        }
      }, { passive: true });
    }

    const entryTl = gsap.timeline({ defaults: { ease: 'power3.out' } });

    if (document.body.classList.contains('page-home')) {
      entryTl
        .from('.site-header .brand', { y: -12, autoAlpha: 0, duration: 0.45, clearProps: 'transform,opacity,visibility' })
        .from('.site-header .nav > *', { y: -10, autoAlpha: 0, duration: 0.4, stagger: 0.04, clearProps: 'transform,opacity,visibility' }, '-=0.35')
        .from('.hero-copy .tag', { y: 14, autoAlpha: 0, duration: 0.42, clearProps: 'transform,opacity,visibility' }, '-=0.3')
        .from('.hero-copy h1', { y: 22, autoAlpha: 0, duration: 0.52, clearProps: 'transform,opacity,visibility' }, '-=0.3')
        .from('.hero-copy > p', { y: 14, autoAlpha: 0, duration: 0.42, clearProps: 'transform,opacity,visibility' }, '-=0.35')
        .from('.hero-search-wrap', { y: 16, autoAlpha: 0, duration: 0.45, clearProps: 'transform,opacity,visibility' }, '-=0.3')
        .from('.hero-copy .benefit', { y: 12, autoAlpha: 0, duration: 0.35, stagger: 0.06, clearProps: 'transform,opacity,visibility' }, '-=0.25')
        .from('.hero-art--full', { scale: 1.04, autoAlpha: 0, duration: 0.7, clearProps: 'transform,opacity,visibility' }, '-=0.55')
        .from('.hero-float', { scale: 0.82, y: 18, autoAlpha: 0, duration: 0.48, stagger: 0.08, ease: 'back.out(1.4)', clearProps: 'transform,opacity,visibility' }, '-=0.4');

      const heroScene = document.getElementById('heroScene');
      if (heroScene) {
        const floatTweens = [];
        heroScene.querySelectorAll('.hero-float').forEach(function (el, idx) {
          const tween = gsap.to(el, {
            y: idx % 2 === 0 ? -8 : 8,
            duration: 2.6 + idx * 0.35,
            ease: 'sine.inOut',
            yoyo: true,
            repeat: -1
          });
          floatTweens.push(tween);
        });

        let sceneVisible = true;
        const syncFloatState = function () {
          const shouldPlay = sceneVisible && !document.hidden;
          floatTweens.forEach(function (t) { shouldPlay ? t.play() : t.pause(); });
        };

        if ('IntersectionObserver' in window) {
          const obs = new IntersectionObserver(function (entries) {
            sceneVisible = entries[0].isIntersecting;
            syncFloatState();
          });
          obs.observe(heroScene);
        }
        document.addEventListener('visibilitychange', syncFloatState);

        if (finePointer) {
          heroScene.addEventListener('pointermove', function (e) {
            const rect = heroScene.getBoundingClientRect();
            const nx = (e.clientX - rect.left) / rect.width - 0.5;
            heroScene.querySelectorAll('[data-depth]').forEach(function (layer) {
              const depth = Number(layer.dataset.depth || 16);
              gsap.to(layer, { x: nx * depth, duration: 0.45, ease: 'power2.out', overwrite: 'auto' });
            });
          });
          heroScene.addEventListener('pointerleave', function () {
            heroScene.querySelectorAll('[data-depth]').forEach(function (layer) {
              gsap.to(layer, { x: 0, duration: 0.55, ease: 'power2.out', overwrite: 'auto' });
            });
          });
        }
      }

      animateCardsIn(document.querySelectorAll('#catalogCards .anim-card'), { y: 24, scale: 0.95, duration: 0.55, delay: 0.22, stagger: 0.08, ease: 'back.out(1.25)' });
    } else if (document.body.classList.contains('page-tienda')) {
      entryTl
        .from('.store-hero-copy .tag', { y: 14, autoAlpha: 0, duration: 0.4, clearProps: 'transform,opacity,visibility' })
        .from('.store-hero-copy h1', { y: 20, autoAlpha: 0, duration: 0.5, clearProps: 'transform,opacity,visibility' }, '-=0.25')
        .from('.store-search-box', { y: 16, autoAlpha: 0, duration: 0.45, clearProps: 'transform,opacity,visibility' }, '-=0.3')
        .from('.store-tabs .filter', { y: 12, autoAlpha: 0, duration: 0.35, stagger: 0.05, clearProps: 'transform,opacity,visibility' }, '-=0.25');

      animateCardsIn(document.querySelectorAll('#storeMosaicGrid .mosaic-slot:not(.is-hidden) .anim-card'), { y: 22, scale: 0.96, duration: 0.5, delay: 0.18, stagger: 0.06 });
    } else {
      entryTl
        .from('.gallery .product-title', { y: 20, autoAlpha: 0, duration: 0.48, clearProps: 'transform,opacity,visibility' })
        .from('.gallery .subtitle', { y: 14, autoAlpha: 0, duration: 0.42, clearProps: 'transform,opacity,visibility' }, '-=0.3')
        .from('.gallery .hero-image-stage', { scale: 0.96, autoAlpha: 0, duration: 0.55, clearProps: 'transform,opacity,visibility' }, '-=0.32')
        .from('.gallery .thumbs', { y: 12, autoAlpha: 0, duration: 0.4, clearProps: 'transform,opacity,visibility' }, '-=0.32')
        .from('.offer', { x: 22, autoAlpha: 0, duration: 0.55, clearProps: 'transform,opacity,visibility' }, '-=0.45');

      revealOnScroll('.modules--pro .anim-card', { y: 22, scale: 0.96 }, { y: 0, scale: 1, duration: 0.5, stagger: { each: 0.07, from: 'start', grid: 'auto' }, ease: 'back.out(1.2)' });
    }

    if (window.SplitType) {
      document.querySelectorAll('.split-heading').forEach(function (heading) {
        const split = new SplitType(heading, { types: 'words' });
        if (split.words && split.words.length) {
          gsap.set(split.words, { autoAlpha: 0, y: 18 });
          ScrollTrigger.create({
            trigger: heading,
            start: 'top 93%',
            once: true,
            onEnter: function () {
              gsap.to(split.words, { autoAlpha: 1, y: 0, duration: 0.55, stagger: 0.04, ease: 'power3.out', clearProps: 'transform,opacity,visibility' });
            }
          });
        }
      });
    }

    revealOnScroll('.anim-up', { y: 20 }, { y: 0 });
    revealOnScroll('.anim-left', { x: -24 }, { x: 0, duration: 0.6, stagger: 0.08 });
    revealOnScroll('.anim-right', { x: 24 }, { x: 0, duration: 0.6, stagger: 0.08 });

    const statsBar = document.getElementById('statsBar');
    if (statsBar) {
      ScrollTrigger.create({
        trigger: statsBar,
        start: 'top 92%',
        once: true,
        onEnter: function () {
          statsBar.querySelectorAll('[data-count]').forEach(function (el) {
            const target = Number(el.dataset.count || 0);
            const decimals = Number(el.dataset.decimals || 0);
            const prefix = el.dataset.prefix || '';
            const suffix = el.dataset.suffix || '';
            const useComma = el.dataset.comma === 'true';
            const counter = { val: 0 };
            gsap.to(counter, {
              val: target,
              duration: 1.15,
              ease: 'power2.out',
              onUpdate: function () {
                let formatted = decimals > 0 ? counter.val.toFixed(decimals) : Math.round(counter.val).toString();
                if (useComma) formatted = Number(formatted).toLocaleString('en-US');
                el.textContent = prefix + formatted + suffix;
              }
            });
          });
        }
      });
    }

    window.addEventListener('load', function () { ScrollTrigger.refresh(); });
  } else {
    window.addEventListener('scroll', function () {
      if (!ticking) {
        requestAnimationFrame(updateScrollUI);
        ticking = true;
      }
    }, { passive: true });
  }

  updateScrollUI();

  // tsParticles para el banner oscuro "¿Por qué elegir Pachabol?" (estilo PachaLab)
  if (!reduceMotion && document.getElementById('whyParticles') && window.tsParticles) {
    (async function () {
      try {
        await tsParticles.load('whyParticles', {
          fullScreen: { enable: false },
          fpsLimit: 60,
          pauseOnBlur: true,
          background: { color: 'transparent' },
          interactivity: {
            events: { onHover: { enable: finePointer, mode: 'grab' } },
            modes: { grab: { distance: 110, links: { opacity: 0.35 } } }
          },
          particles: {
            number: { value: 24, density: { enable: true } },
            color: { value: ['#49e69f', '#05b66c', '#9fd6ff'] },
            links: { enable: true, color: '#49e69f', distance: 110, opacity: 0.18, width: 1 },
            move: { enable: true, speed: 0.6, outModes: { default: 'out' } },
            opacity: { value: { min: 0.22, max: 0.58 } },
            size: { value: { min: 1.4, max: 2.8 } }
          },
          detectRetina: false
        });
      } catch (err) {}
    })();
  }

  // 4. GLOBAL CURRENCY CONVERSION
  const CURRENCY_KEY = 'pachabol_currency';
  const USD_RATE = 6.96;
  const currencyToggle = document.getElementById('currencyToggle');
  const currencyLabel = document.getElementById('currencyLabel');

  function getCurrency() {
    try { return localStorage.getItem(CURRENCY_KEY) === 'USD' ? 'USD' : 'BOB'; } catch (e) { return 'BOB'; }
  }

  function formatMoney(bobAmount, currencyOverride) {
    const curr = currencyOverride || getCurrency();
    const num = Number(bobAmount || 0);
    return curr === 'USD' ? '$us ' + (num / USD_RATE).toFixed(2) : 'Bs. ' + num.toFixed(2);
  }

  function applyGlobalCurrency(scope) {
    const curr = getCurrency();
    if (currencyToggle) currencyToggle.dataset.currency = curr;
    if (currencyLabel) currencyLabel.textContent = curr === 'USD' ? 'USD / BOB' : 'BOB / USD';

    (scope || document).querySelectorAll('.js-price-bob[data-bob]').forEach(function (el) {
      el.textContent = formatMoney(el.dataset.bob, curr);
    });
  }

  applyGlobalCurrency(document);

  if (currencyToggle) {
    currencyToggle.addEventListener('click', function () {
      const next = getCurrency() === 'BOB' ? 'USD' : 'BOB';
      try { localStorage.setItem(CURRENCY_KEY, next); } catch (e) {}
      applyGlobalCurrency(document);
      renderCartDrawer();
    });
  }

  // 5. CARD HTML BUILDER (matching resource-card.blade.php with distinctive category pill)
  const CATEGORY_THEME_MAP = {
    'syso': { cls: 'cat-syso', icon: 'hard-hat' },
    'medio-ambiente': { cls: 'cat-ambiente', icon: 'trees' },
    'inocuidad-alimentaria': { cls: 'cat-inocuidad', icon: 'shield-check' },
    'gestion-empresarial': { cls: 'cat-gestion', icon: 'briefcase' }
  };

  function buildCardHtml(item, wrapInMosaicSlot) {
    const curr = getCurrency();
    const storeCat = item.store_category || 'syso';
    const theme = CATEGORY_THEME_MAP[storeCat] || { cls: 'cat-syso', icon: 'layers' };
    const isBestseller = !wrapInMosaicSlot;
    const isTopSeller = isBestseller && Boolean(item.seller_highlight);

    const oldPriceHtml = item.old_price_bob
      ? '<span class="card-old-price js-price-bob" data-bob="' + escapeHtml(item.old_price_bob) + '">' + formatMoney(item.old_price_bob, curr) + '</span>'
      : '';
    const discountText = item.discount_label
      || (item.discount ? String(item.discount).replace(/\s*OFF/i, '').trim() + ' DESCUENTO' : '');

    if (isBestseller) {
      const bentoDiscount = discountText
        ? '<span class="card-discount discount--animated bento-discount"><i data-lucide="tag" aria-hidden="true"></i><span>' + escapeHtml(discountText) + '</span></span>'
        : '';

      return (
        '<article class="card spotlight-card tilt-card anim-card ' + theme.cls + ' card--bestseller showcase-card' + (isTopSeller ? ' is-top-seller' : '') + '" data-slug="' + escapeHtml(item.slug) + '">' +
          '<div class="bento-media-wrap">' +
            '<div class="bento-price-cutout">' +
              '<div class="bento-price-pill">' +
                '<span class="price js-price-bob" data-bob="' + escapeHtml(item.price_bob) + '">' + formatMoney(item.price_bob, curr) + '</span>' +
                oldPriceHtml +
              '</div>' +
            '</div>' +
            bentoDiscount +
            '<a href="' + escapeHtml(item.detail_url) + '" class="bento-img-link" aria-label="Ver detalles de ' + escapeHtml(item.full_title) + '">' +
              '<img src="' + escapeHtml(item.card_img) + '" alt="' + escapeHtml(item.card_alt) + '" loading="lazy">' +
            '</a>' +
            '<div class="bento-promo-bar">' +
              '<i data-lucide="zap" aria-hidden="true"></i>' +
              '<span>Descarga Inmediata · 100% Editable</span>' +
            '</div>' +
          '</div>' +
          '<div class="bento-body">' +
            '<div class="bento-tags">' +
              '<span class="bento-tag">' + escapeHtml(item.category) + '</span>' +
              '<span class="bento-tag">' + escapeHtml(item.files_count) + '</span>' +
            '</div>' +
            '<div class="bento-actions">' +
              '<a href="' + escapeHtml(item.detail_url) + '" class="btn btn-outline btn-sm">' +
                '<i data-lucide="eye" aria-hidden="true"></i><span>Ver Detalles</span>' +
              '</a>' +
              '<button type="button" class="btn btn-primary btn-sm js-add-cart" data-slug="' + escapeHtml(item.slug) + '" data-title="' + escapeHtml(item.full_title) + '" data-category="' + escapeHtml(item.category) + '" data-img="' + escapeHtml(item.card_img) + '" data-price="' + escapeHtml(item.price_bob) + '">' +
                '<i data-lucide="shopping-cart" aria-hidden="true"></i><span>Agregar al carrito</span>' +
              '</button>' +
            '</div>' +
          '</div>' +
        '</article>'
      );
    }

    const discountHtml = discountText
      ? '<span class="card-discount discount--animated"><i data-lucide="tag" aria-hidden="true"></i><span>' + escapeHtml(discountText) + '</span></span>'
      : '';

    const cardHtml =
      '<article class="card spotlight-card tilt-card anim-card ' + theme.cls + '" data-slug="' + escapeHtml(item.slug) + '">' +
        '<div class="card-media">' +
          '<img src="' + escapeHtml(item.card_img) + '" alt="' + escapeHtml(item.card_alt) + '" loading="lazy">' +
          discountHtml +
        '</div>' +
        '<div class="card-body">' +
          '<div class="card-cat-row">' +
            '<span class="card-cat-pill ' + theme.cls + '">' +
              '<i data-lucide="' + theme.icon + '" aria-hidden="true"></i>' +
              '<span>' + escapeHtml(item.category) + '</span>' +
            '</span>' +
          '</div>' +
          '<h3>' + escapeHtml(item.full_title) + '</h3>' +
          '<p class="card-subtitle">' + escapeHtml(item.subtitle) + '</p>' +
          '<div class="card-meta">' +
            '<span class="meta-pill"><i data-lucide="files" aria-hidden="true"></i> ' + escapeHtml(item.files_count) + '</span>' +
            '<span class="meta-pill"><i data-lucide="hard-drive" aria-hidden="true"></i> ' + escapeHtml(item.size) + '</span>' +
            '<span class="meta-pill"><i data-lucide="file-check-2" aria-hidden="true"></i> ' + escapeHtml(item.format_label || 'Editable') + '</span>' +
          '</div>' +
        '</div>' +
        '<div class="card-footer">' +
          '<div class="card-pricing">' +
            oldPriceHtml +
            '<span class="price js-price-bob" data-bob="' + escapeHtml(item.price_bob) + '">' + formatMoney(item.price_bob, curr) + '</span>' +
          '</div>' +
          '<div class="card-actions">' +
            '<a href="' + escapeHtml(item.detail_url) + '" class="btn btn-outline btn-sm">' +
              '<i data-lucide="eye" aria-hidden="true"></i><span>Ver Detalles</span>' +
            '</a>' +
            '<button type="button" class="btn btn-primary btn-sm js-add-cart" data-slug="' + escapeHtml(item.slug) + '" data-title="' + escapeHtml(item.full_title) + '" data-category="' + escapeHtml(item.category) + '" data-img="' + escapeHtml(item.card_img) + '" data-price="' + escapeHtml(item.price_bob) + '">' +
              '<i data-lucide="shopping-cart" aria-hidden="true"></i><span>Agregar al carrito</span>' +
            '</button>' +
          '</div>' +
        '</div>' +
      '</article>';

    if (wrapInMosaicSlot) {
      return '<div class="mosaic-slot" data-store-item="' + escapeHtml(storeCat) + '">' + cardHtml + '</div>';
    }
    return cardHtml;
  }

  // 6. HOME HERO AJAX SEARCH + FILTERS
  const catalogCards = document.getElementById('catalogCards');
  const heroSearchForm = document.getElementById('heroSearchForm');
  const heroSearchInput = document.getElementById('heroSearchInput');
  const heroSearchClear = document.getElementById('heroSearchClear');
  const heroSearchDropdown = document.getElementById('heroSearchSuggestions');
  const catalogStatus = document.getElementById('catalogStatus');
  const catalogStatusText = document.getElementById('catalogStatusText');
  const catalogResetLink = document.getElementById('catalogResetLink');
  const emptyCatalog = document.getElementById('emptyCatalog');
  const emptyResetBtn = document.getElementById('emptyResetBtn');
  const filterBtns = document.querySelectorAll('#categorias .filter[data-filter]');

  let activeCategoria = 'todos';
  let activeController = null;
  let searchDebounce = null;

  function renderSuggestions(items, query) {
    if (!heroSearchDropdown) return;
    if (!query) { hideSuggestions(); return; }

    if (!items.length) {
      heroSearchDropdown.innerHTML = '<div class="search-dropdown-empty">No hay coincidencias para "<strong>' + escapeHtml(query) + '</strong>"</div>';
      heroSearchDropdown.classList.remove('is-hidden');
      return;
    }

    const curr = getCurrency();
    heroSearchDropdown.innerHTML = items.map(function (item) {
      return (
        '<a href="' + escapeHtml(item.detail_url) + '" class="search-suggestion" role="option">' +
          '<img src="' + escapeHtml(item.card_img) + '" alt="' + escapeHtml(item.card_alt) + '">' +
          '<div class="search-suggestion-info">' +
            '<strong>' + escapeHtml(item.full_title) + '</strong>' +
            '<small>' + escapeHtml(item.category) + ' · ' + escapeHtml(item.files_count) + '</small>' +
          '</div>' +
          '<span class="search-suggestion-price">' + formatMoney(item.price_bob, curr) + '</span>' +
        '</a>'
      );
    }).join('');
    heroSearchDropdown.classList.remove('is-hidden');
  }

  function hideSuggestions() {
    if (heroSearchDropdown) heroSearchDropdown.classList.add('is-hidden');
  }

  async function runAjaxCatalogSearch(options) {
    if (!catalogCards) return;
    const opts = options || {};
    const searchUrl = catalogCards.dataset.searchUrl;
    const query = heroSearchInput ? heroSearchInput.value.trim() : '';

    if (activeController) activeController.abort();
    activeController = new AbortController();
    catalogCards.setAttribute('aria-busy', 'true');

    try {
      const url = new URL(searchUrl, window.location.origin);
      url.searchParams.set('scope', 'home');
      if (query) url.searchParams.set('q', query);
      if (activeCategoria) url.searchParams.set('categoria', activeCategoria);

      const response = await fetch(url.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        signal: activeController.signal
      });
      if (!response.ok) throw new Error('HTTP ' + response.status);
      const data = await response.json();

      const items = data.items || [];
      catalogCards.innerHTML = items.map(function (i) { return buildCardHtml(i, false); }).join('');
      hydrateDynamicGrid(catalogCards);

      if (emptyCatalog) emptyCatalog.classList.toggle('is-hidden', items.length > 0);
      if (catalogStatus && catalogStatusText) {
        const hasFilter = query !== '' || activeCategoria !== 'todos';
        catalogStatus.classList.toggle('is-hidden', !hasFilter);
        if (hasFilter) {
          catalogStatusText.textContent = items.length === 1
            ? 'Mostrando 1 recurso encontrado'
            : 'Mostrando ' + items.length + ' recursos encontrados';
        }
      }

      if (opts.showDropdown) renderSuggestions(items, query);
      if (items.length) animateCardsIn(catalogCards.querySelectorAll('.card'), { stagger: 0.06 });

      if (opts.scrollToCatalog) {
        const target = document.getElementById('recursos');
        if (target) {
          hideSuggestions();
          if (lenisInstance) lenisInstance.scrollTo(target, { offset: -86 });
          else target.scrollIntoView({ behavior: 'smooth' });
        }
      }
    } catch (err) {
      if (err.name !== 'AbortError') console.warn('Error en búsqueda AJAX:', err);
    } finally {
      catalogCards.setAttribute('aria-busy', 'false');
    }
  }

  function resetCatalogFilters() {
    if (heroSearchInput) heroSearchInput.value = '';
    if (heroSearchClear) heroSearchClear.classList.add('is-hidden');
    activeCategoria = 'todos';
    filterBtns.forEach(function (b) {
      const isAll = b.dataset.filter === 'todos';
      b.classList.toggle('active', isAll);
      b.setAttribute('aria-pressed', isAll ? 'true' : 'false');
    });
    hideSuggestions();
    runAjaxCatalogSearch({ showDropdown: false });
  }

  if (heroSearchInput) {
    heroSearchInput.addEventListener('input', function () {
      const val = heroSearchInput.value.trim();
      if (heroSearchClear) heroSearchClear.classList.toggle('is-hidden', !val);
      clearTimeout(searchDebounce);
      searchDebounce = setTimeout(function () { runAjaxCatalogSearch({ showDropdown: true }); }, 220);
    });
    heroSearchInput.addEventListener('focus', function () {
      if (heroSearchInput.value.trim() && heroSearchDropdown && heroSearchDropdown.innerHTML.trim()) {
        heroSearchDropdown.classList.remove('is-hidden');
      }
    });
  }

  if (heroSearchForm) {
    heroSearchForm.addEventListener('submit', function (e) {
      e.preventDefault();
      runAjaxCatalogSearch({ showDropdown: false, scrollToCatalog: true });
    });
  }

  if (heroSearchClear) {
    heroSearchClear.addEventListener('click', function () {
      resetCatalogFilters();
      if (heroSearchInput) heroSearchInput.focus();
    });
  }
  if (catalogResetLink) catalogResetLink.addEventListener('click', resetCatalogFilters);
  if (emptyResetBtn) emptyResetBtn.addEventListener('click', resetCatalogFilters);

  document.addEventListener('click', function (e) {
    if (!e.target.closest('.hero-search-wrap')) hideSuggestions();
  });

  filterBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      filterBtns.forEach(function (b) { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
      btn.classList.add('active');
      btn.setAttribute('aria-pressed', 'true');
      activeCategoria = btn.dataset.filter || 'todos';
      runAjaxCatalogSearch({ showDropdown: false });
    });
  });

  // 7. TIENDA PAGE: UNIFIED 3x3 MOSAIC + PAGINATION (9/PAGE) + CATEGORY FILTER + AJAX SEARCH
  const storeCatalog = document.getElementById('storeCatalog');
  const storeMosaicGrid = document.getElementById('storeMosaicGrid');
  const storeSearchForm = document.getElementById('storeSearchForm');
  const storeSearchInput = document.getElementById('storeSearchInput');
  const storeSearchClear = document.getElementById('storeSearchClear');
  const storeTabs = document.querySelectorAll('[data-store-filter]');
  const storeStatusBar = document.getElementById('storeStatusBar');
  const storeStatusText = document.getElementById('storeStatusText');
  const storeResetLink = document.getElementById('storeResetLink');
  const storeEmptyCatalog = document.getElementById('storeEmptyCatalog');
  const storeEmptyResetBtn = document.getElementById('storeEmptyResetBtn');
  const storePagination = document.getElementById('storePagination');
  const storePaginationInfo = document.getElementById('storePaginationInfo');
  const storePaginationList = document.getElementById('storePaginationList');

  const STORE_PER_PAGE = Number((storeMosaicGrid && storeMosaicGrid.dataset.perPage) || 9);
  let storeDebounce = null;
  let storeController = null;
  let storeActiveFilter = (document.querySelector('[data-store-filter].active') || {}).dataset?.storeFilter || 'todos';
  let storeCurrentPage = Number((storePagination && storePagination.dataset.currentPage) || 1);
  let storeCachedItems = null;

  function buildStorePageHref(page) {
    const params = new URLSearchParams();
    if (storeActiveFilter && storeActiveFilter !== 'todos') params.set('categoria', storeActiveFilter);
    if (page > 1) params.set('page', String(page));
    const qs = params.toString();
    return window.location.pathname + (qs ? '?' + qs : '');
  }

  function renderStorePagination(totalItems, currentPage, lastPage, fromItem, toItem) {
    if (!storePagination) return;
    storePagination.classList.toggle('is-hidden', totalItems === 0);
    storePagination.dataset.currentPage = String(currentPage);
    storePagination.dataset.lastPage = String(lastPage);

    if (storePaginationInfo) {
      storePaginationInfo.textContent = 'Mostrando ' + fromItem + '–' + toItem + ' de ' + totalItems + ' recursos';
    }

    if (!storePaginationList) return;
    if (lastPage <= 1) {
      storePaginationList.innerHTML = '';
      storePaginationList.classList.add('is-hidden');
      return;
    }

    storePaginationList.classList.remove('is-hidden');
    const prevPage = Math.max(1, currentPage - 1);
    const nextPage = Math.min(lastPage, currentPage + 1);
    let html =
      '<a href="' + escapeHtml(buildStorePageHref(prevPage)) + '" class="page-btn page-btn--nav' + (currentPage <= 1 ? ' is-disabled' : '') + '" data-page="' + prevPage + '" aria-disabled="' + (currentPage <= 1 ? 'true' : 'false') + '" aria-label="Página anterior">' +
        '<i data-lucide="chevron-left" aria-hidden="true"></i><span>Anterior</span>' +
      '</a>';

    for (let p = 1; p <= lastPage; p += 1) {
      html +=
        '<a href="' + escapeHtml(buildStorePageHref(p)) + '" class="page-btn' + (p === currentPage ? ' active' : '') + '" data-page="' + p + '"' + (p === currentPage ? ' aria-current="page"' : '') + '>' +
          p +
        '</a>';
    }

    html +=
      '<a href="' + escapeHtml(buildStorePageHref(nextPage)) + '" class="page-btn page-btn--nav' + (currentPage >= lastPage ? ' is-disabled' : '') + '" data-page="' + nextPage + '" aria-disabled="' + (currentPage >= lastPage ? 'true' : 'false') + '" aria-label="Página siguiente">' +
        '<span>Siguiente</span><i data-lucide="chevron-right" aria-hidden="true"></i>' +
      '</a>';

    storePaginationList.innerHTML = html;
  }

  function renderStorePage(items, page, opts) {
    if (!storeMosaicGrid) return;
    const options = opts || {};
    const total = items.length;
    const lastPage = Math.max(1, Math.ceil(total / STORE_PER_PAGE));
    const safePage = Math.min(lastPage, Math.max(1, page));
    storeCurrentPage = safePage;

    const offset = (safePage - 1) * STORE_PER_PAGE;
    const pageItems = items.slice(offset, offset + STORE_PER_PAGE);
    const fromItem = total > 0 ? offset + 1 : 0;
    const toItem = Math.min(total, offset + pageItems.length);

    storeMosaicGrid.innerHTML = pageItems.map(function (i) { return buildCardHtml(i, true); }).join('');
    renderStorePagination(total, safePage, lastPage, fromItem, toItem);
    hydrateDynamicGrid(storeMosaicGrid);

    const query = storeSearchInput ? storeSearchInput.value.trim() : '';
    if (storeEmptyCatalog) storeEmptyCatalog.classList.toggle('is-hidden', total > 0);
    if (storeStatusBar && storeStatusText) {
      const hasFilter = query !== '' || storeActiveFilter !== 'todos';
      storeStatusBar.classList.toggle('is-hidden', !hasFilter);
      if (hasFilter) {
        storeStatusText.textContent = total === 1
          ? 'Mostrando 1 recurso'
          : 'Mostrando ' + total + ' recursos';
      }
    }

    if (window.history && window.history.replaceState && !query) {
      window.history.replaceState(null, '', buildStorePageHref(safePage));
    }

    if (options.scrollTop && storeCatalog) {
      storeCatalog.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    if (pageItems.length) animateCardsIn(storeMosaicGrid.querySelectorAll('.card'), { stagger: 0.05 });
  }

  async function runStoreMosaicAjax(targetPage, opts) {
    if (!storeCatalog || !storeMosaicGrid) return;
    const pageToRender = targetPage || 1;
    const options = opts || {};

    if (options.useCache && Array.isArray(storeCachedItems)) {
      renderStorePage(storeCachedItems, pageToRender, options);
      return;
    }

    const query = storeSearchInput ? storeSearchInput.value.trim() : '';
    if (storeController) storeController.abort();
    storeController = new AbortController();
    storeMosaicGrid.setAttribute('aria-busy', 'true');

    try {
      const url = new URL(storeCatalog.dataset.searchUrl, window.location.origin);
      url.searchParams.set('scope', 'tienda');
      if (query) url.searchParams.set('q', query);
      if (storeActiveFilter) url.searchParams.set('categoria', storeActiveFilter);

      const res = await fetch(url.toString(), {
        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        signal: storeController.signal
      });
      const data = await res.json();
      storeCachedItems = data.items || [];
      renderStorePage(storeCachedItems, pageToRender, options);
    } catch (err) {
      if (err.name !== 'AbortError') console.warn(err);
    } finally {
      storeMosaicGrid.setAttribute('aria-busy', 'false');
    }
  }

  function resetStoreFilters() {
    if (storeSearchInput) storeSearchInput.value = '';
    if (storeSearchClear) storeSearchClear.classList.add('is-hidden');
    storeActiveFilter = 'todos';
    storeCachedItems = null;
    storeTabs.forEach(function (t) {
      const isAll = t.dataset.storeFilter === 'todos';
      t.classList.toggle('active', isAll);
      t.setAttribute('aria-pressed', isAll ? 'true' : 'false');
    });
    runStoreMosaicAjax(1);
  }

  storeTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
      storeActiveFilter = tab.dataset.storeFilter || 'todos';
      storeCachedItems = null;
      storeTabs.forEach(function (t) {
        const active = t === tab;
        t.classList.toggle('active', active);
        t.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      runStoreMosaicAjax(1);
    });
  });

  if (storePagination) {
    storePagination.addEventListener('click', function (e) {
      const link = e.target.closest('a.page-btn[data-page]');
      if (!link || link.classList.contains('is-disabled') || link.classList.contains('active')) return;
      e.preventDefault();
      const targetPage = Number(link.dataset.page || 1);
      runStoreMosaicAjax(targetPage, { useCache: true, scrollTop: true });
    });
  }

  if (storeSearchInput) {
    storeSearchInput.addEventListener('input', function () {
      if (storeSearchClear) storeSearchClear.classList.toggle('is-hidden', !storeSearchInput.value.trim());
      storeCachedItems = null;
      clearTimeout(storeDebounce);
      storeDebounce = setTimeout(function () { runStoreMosaicAjax(1); }, 220);
    });
  }
  if (storeSearchForm) {
    storeSearchForm.addEventListener('submit', function (e) { e.preventDefault(); storeCachedItems = null; runStoreMosaicAjax(1); });
  }
  if (storeSearchClear) storeSearchClear.addEventListener('click', resetStoreFilters);
  if (storeResetLink) storeResetLink.addEventListener('click', resetStoreFilters);
  if (storeEmptyResetBtn) storeEmptyResetBtn.addEventListener('click', resetStoreFilters);

  // 8. DETALLE: THUMBNAILS + HOVER ZOOM + LIGHTBOX MODAL
  const heroImageStage = document.getElementById('heroImageStage');
  const heroProductImage = document.getElementById('heroProductImage');
  const thumbs = [...document.querySelectorAll('.thumb[data-src]')];
  const nextThumbBtn = document.getElementById('nextThumbBtn');
  const openZoomModalBtn = document.getElementById('openZoomModalBtn');
  const imageZoomModal = document.getElementById('imageZoomModal');
  const zoomModalImg = document.getElementById('zoomModalImg');
  const zoomModalClose = document.getElementById('zoomModalClose');
  const zoomModalBackdrop = document.getElementById('zoomModalBackdrop');

  if (heroProductImage && thumbs.length) {
    thumbs.forEach(function (thumb) {
      thumb.addEventListener('click', function () {
        if (thumb.classList.contains('active')) return;
        document.querySelector('.thumb.active')?.classList.remove('active');
        thumb.classList.add('active');

        const newSrc = thumb.dataset.src;
        const newAlt = thumb.dataset.alt || '';

        if (!reduceMotion && window.gsap) {
          gsap.to(heroProductImage, {
            opacity: 0, scale: 0.97, duration: 0.14,
            onComplete: function () {
              heroProductImage.src = newSrc;
              heroProductImage.alt = newAlt;
              if (zoomModalImg) { zoomModalImg.src = newSrc; zoomModalImg.alt = newAlt; }
              gsap.to(heroProductImage, { opacity: 1, scale: 1, duration: 0.24, ease: 'power2.out', clearProps: 'transform,opacity' });
            }
          });
        } else {
          heroProductImage.src = newSrc;
          heroProductImage.alt = newAlt;
          if (zoomModalImg) { zoomModalImg.src = newSrc; zoomModalImg.alt = newAlt; }
        }
      });
    });

    if (nextThumbBtn) {
      nextThumbBtn.addEventListener('click', function () {
        const activeIdx = thumbs.findIndex(function (t) { return t.classList.contains('active'); });
        thumbs[(activeIdx + 1) % thumbs.length].click();
      });
    }
  }

  if (heroImageStage && heroProductImage && finePointer) {
    heroImageStage.addEventListener('pointermove', function (e) {
      if (e.target.closest('.stage-zoom-btn')) return;
      const rect = heroImageStage.getBoundingClientRect();
      const x = ((e.clientX - rect.left) / rect.width) * 100;
      const y = ((e.clientY - rect.top) / rect.height) * 100;
      heroProductImage.style.transformOrigin = x.toFixed(1) + '% ' + y.toFixed(1) + '%';
      heroImageStage.classList.add('is-zooming');
    });
    heroImageStage.addEventListener('pointerleave', function () {
      heroImageStage.classList.remove('is-zooming');
      heroProductImage.style.transformOrigin = '50% 50%';
    });
  }

  function openZoomModal() {
    if (!imageZoomModal || !heroProductImage) return;
    if (zoomModalImg) { zoomModalImg.src = heroProductImage.src; zoomModalImg.alt = heroProductImage.alt; }
    imageZoomModal.classList.remove('is-hidden');
    document.body.classList.add('menu-open');
  }

  function closeZoomModal() {
    if (!imageZoomModal) return;
    imageZoomModal.classList.add('is-hidden');
    document.body.classList.remove('menu-open');
  }

  if (openZoomModalBtn) openZoomModalBtn.addEventListener('click', function (e) { e.stopPropagation(); openZoomModal(); });
  if (heroImageStage) heroImageStage.addEventListener('click', openZoomModal);
  if (zoomModalClose) zoomModalClose.addEventListener('click', closeZoomModal);
  if (zoomModalBackdrop) zoomModalBackdrop.addEventListener('click', closeZoomModal);

  // 9. MOBILE NAV DRAWER & FAQ ACCORDION
  const navToggle = document.getElementById('navToggle');
  const navDrawer = document.getElementById('navDrawer');
  const navBackdrop = document.getElementById('navBackdrop');
  const navDrawerClose = document.getElementById('navDrawerClose');

  function openNavDrawer() {
    if (!navDrawer || !navBackdrop) return;
    navDrawer.classList.add('is-open');
    navBackdrop.classList.add('is-open');
    if (navToggle) { navToggle.classList.add('is-active'); navToggle.setAttribute('aria-expanded', 'true'); }
    navDrawer.setAttribute('aria-hidden', 'false');
    document.body.classList.add('menu-open');
  }

  function closeNavDrawer() {
    if (!navDrawer || !navBackdrop) return;
    navDrawer.classList.remove('is-open');
    navBackdrop.classList.remove('is-open');
    if (navToggle) { navToggle.classList.remove('is-active'); navToggle.setAttribute('aria-expanded', 'false'); }
    navDrawer.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('menu-open');
  }

  if (navToggle) navToggle.addEventListener('click', function () { navDrawer.classList.contains('is-open') ? closeNavDrawer() : openNavDrawer(); });
  if (navDrawerClose) navDrawerClose.addEventListener('click', closeNavDrawer);
  if (navBackdrop) navBackdrop.addEventListener('click', closeNavDrawer);

  document.querySelectorAll('a[href^="#"]').forEach(function (anchor) {
    anchor.addEventListener('click', function (e) {
      const href = anchor.getAttribute('href');
      if (!href || href === '#') return;
      const targetEl = document.querySelector(href);
      if (targetEl) {
        closeNavDrawer();
        if (lenisInstance) { e.preventDefault(); lenisInstance.scrollTo(targetEl, { offset: -86 }); }
      }
    });
  });

  document.querySelectorAll('.faq .question').forEach(function (q) {
    q.addEventListener('click', function () {
      const isOpen = q.classList.toggle('open');
      q.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });
  });

  // 10. RIGHT-SIDE SLIDE-OVER CART DRAWER + COLLAPSIBLE COUPON + WHATSAPP
  const CART_KEY = 'pachabol_recursos_cart';
  const COUPON_KEY = 'pachabol_recursos_coupon';

  const cartBtn = document.getElementById('cartBtn');
  const cartCountEl = document.getElementById('cartCount');
  const floatingCartBtn = document.getElementById('floatingCartBtn');
  const floatingCartCount = document.getElementById('floatingCartCount');
  const cartDrawer = document.getElementById('cartDrawer');
  const cartBackdrop = document.getElementById('cartBackdrop');
  const cartDrawerClose = document.getElementById('cartDrawerClose');
  const cartDrawerSubtitle = document.getElementById('cartDrawerSubtitle');
  const cartItemsContainer = document.getElementById('cartItemsContainer');
  const cartSubtotalDisplay = document.getElementById('cartSubtotalDisplay');
  const cartDiscountRow = document.getElementById('cartDiscountRow');
  const cartDiscountLabel = document.getElementById('cartDiscountLabel');
  const cartDiscountAmount = document.getElementById('cartDiscountAmount');
  const cartTotalDisplay = document.getElementById('cartTotalDisplay');
  const cartCheckoutBtn = document.getElementById('cartCheckoutBtn');
  const cartClearBtn = document.getElementById('cartClearBtn');

  const couponToggleBtn = document.getElementById('couponToggleBtn');
  const couponToggleText = document.getElementById('couponToggleText');
  const couponBody = document.getElementById('couponBody');
  const couponForm = document.getElementById('couponForm');
  const couponInput = document.getElementById('couponInput');
  const couponFeedback = document.getElementById('couponFeedback');
  const removeCouponBtn = document.getElementById('removeCouponBtn');

  function getCart() {
    try { return JSON.parse(localStorage.getItem(CART_KEY) || '[]'); } catch (e) { return []; }
  }

  function syncCartButtonStates(scope) {
    const inCartSlugs = new Set(getCart().map(function (i) { return i.slug; }));
    let iconUpdated = false;

    (scope || document).querySelectorAll('.js-add-cart').forEach(function (btn) {
      const slug = btn.dataset.slug;
      if (!slug) return;

      const labelSpan = btn.querySelector('span');
      if (!btn.dataset.defaultLabel) {
        btn.dataset.defaultLabel = labelSpan ? labelSpan.textContent.trim() : btn.textContent.trim();
      }
      if (!btn.dataset.defaultIcon) {
        let detectedIcon = 'shopping-cart';
        const iconEl = btn.querySelector('[data-lucide], svg');
        if (iconEl) {
          if (iconEl.getAttribute('data-lucide')) {
            detectedIcon = iconEl.getAttribute('data-lucide');
          } else {
            const cls = Array.from(iconEl.classList || []).find(function (c) { return c.startsWith('lucide-') && c !== 'lucide'; });
            if (cls) detectedIcon = cls.replace('lucide-', '');
          }
        }
        btn.dataset.defaultIcon = detectedIcon;
      }

      const isInCart = inCartSlugs.has(slug);
      const prevState = btn.dataset.inCartState === '1';
      btn.classList.toggle('is-in-cart', isInCart);
      btn.setAttribute('aria-pressed', isInCart ? 'true' : 'false');
      btn.title = isInCart ? 'Este recurso ya está en tu carrito (clic para abrir)' : '';

      const card = btn.closest('.card');
      if (card) card.classList.toggle('is-in-cart', isInCart);

      if (labelSpan) {
        labelSpan.textContent = isInCart ? 'En tu carrito' : btn.dataset.defaultLabel;
      }

      if (isInCart !== prevState) {
        btn.dataset.inCartState = isInCart ? '1' : '0';
        const firstIcon = btn.querySelector('svg, i[data-lucide]');
        if (firstIcon) {
          const newIcon = document.createElement('i');
          newIcon.setAttribute('data-lucide', isInCart ? 'check-circle-2' : btn.dataset.defaultIcon);
          newIcon.setAttribute('aria-hidden', 'true');
          firstIcon.replaceWith(newIcon);
          iconUpdated = true;
        }
      }
    });

    if (iconUpdated) refreshIcons();
  }

  function saveCart(items) {
    try { localStorage.setItem(CART_KEY, JSON.stringify(items)); } catch (e) {}
    renderCartDrawer();
    syncCartButtonStates(document);
  }

  function getCoupon() {
    try { return JSON.parse(localStorage.getItem(COUPON_KEY) || 'null'); } catch (e) { return null; }
  }

  function saveCoupon(coupon) {
    try {
      if (coupon) localStorage.setItem(COUPON_KEY, JSON.stringify(coupon));
      else localStorage.removeItem(COUPON_KEY);
    } catch (e) {}
    renderCartDrawer();
  }

  function setCouponExpanded(open) {
    if (!couponToggleBtn || !couponBody) return;
    couponToggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    couponBody.classList.toggle('is-hidden', !open);
    if (open && couponInput) {
      setTimeout(function () { couponInput.focus(); }, 60);
    }
  }

  if (couponToggleBtn && couponBody) {
    couponToggleBtn.addEventListener('click', function () {
      const isOpen = couponToggleBtn.getAttribute('aria-expanded') === 'true';
      setCouponExpanded(!isOpen);
    });
  }

  function openCartDrawer() {
    if (!cartDrawer || !cartBackdrop) return;
    closeNavDrawer();
    renderCartDrawer();
    cartDrawer.classList.add('is-open');
    cartBackdrop.classList.add('is-open');
    cartDrawer.setAttribute('aria-hidden', 'false');
    if (cartBtn) cartBtn.setAttribute('aria-expanded', 'true');
    if (floatingCartBtn) floatingCartBtn.setAttribute('aria-expanded', 'true');
    document.body.classList.add('menu-open');
  }

  function closeCartDrawer() {
    if (!cartDrawer || !cartBackdrop) return;
    cartDrawer.classList.remove('is-open');
    cartBackdrop.classList.remove('is-open');
    cartDrawer.setAttribute('aria-hidden', 'true');
    if (cartBtn) cartBtn.setAttribute('aria-expanded', 'false');
    if (floatingCartBtn) floatingCartBtn.setAttribute('aria-expanded', 'false');
    document.body.classList.remove('menu-open');
  }

  function renderCartDrawer() {
    const items = getCart();
    const coupon = getCoupon();
    const curr = getCurrency();

    if (cartCountEl) cartCountEl.textContent = items.length;
    if (floatingCartCount) floatingCartCount.textContent = items.length;
    if (floatingCartBtn) floatingCartBtn.classList.toggle('has-items', items.length > 0);
    if (cartDrawerSubtitle) {
      cartDrawerSubtitle.textContent = items.length === 1
        ? '1 recurso seleccionado'
        : items.length + ' recursos seleccionados';
    }

    if (cartItemsContainer) {
      if (!items.length) {
        cartItemsContainer.innerHTML =
          '<div class="cart-empty-state">' +
            '<i data-lucide="shopping-bag" aria-hidden="true"></i>' +
            '<h4>Tu carrito está vacío</h4>' +
            '<p>Agrega tus plantillas y manuales técnicos para verlos aquí y aplicar tu descuento.</p>' +
          '</div>';
      } else {
        cartItemsContainer.innerHTML = items.map(function (item) {
          const img = item.img || '/images/card-syso-pro.jpg';
          return (
            '<div class="cart-item">' +
              '<img src="' + escapeHtml(img) + '" alt="' + escapeHtml(item.title) + '">' +
              '<div class="cart-item-info">' +
                '<span class="cart-item-cat">' + escapeHtml(item.category || 'Recurso') + '</span>' +
                '<h4>' + escapeHtml(item.title) + '</h4>' +
                '<span class="cart-item-price">' + formatMoney(item.price, curr) + '</span>' +
              '</div>' +
              '<button type="button" class="cart-item-remove js-remove-cart" data-slug="' + escapeHtml(item.slug) + '" aria-label="Quitar recurso">' +
                '<i data-lucide="trash-2" aria-hidden="true"></i>' +
              '</button>' +
            '</div>'
          );
        }).join('');

        cartItemsContainer.querySelectorAll('.js-remove-cart').forEach(function (btn) {
          btn.addEventListener('click', function () {
            const slug = btn.dataset.slug;
            saveCart(getCart().filter(function (i) { return i.slug !== slug; }));
          });
        });
      }
      refreshIcons();
    }

    const subtotalBob = items.reduce(function (sum, i) { return sum + Number(i.price || 0); }, 0);
    const discountPct = coupon && coupon.percent ? Number(coupon.percent) : 0;
    const discountBob = subtotalBob * (discountPct / 100);
    const totalBob = Math.max(0, subtotalBob - discountBob);

    if (cartSubtotalDisplay) cartSubtotalDisplay.textContent = formatMoney(subtotalBob, curr);
    if (cartTotalDisplay) cartTotalDisplay.textContent = formatMoney(totalBob, curr);

    if (couponToggleText) {
      couponToggleText.textContent = discountPct > 0
        ? 'Cupón ' + coupon.code + ' (-' + discountPct + '%) aplicado'
        : '¿Tienes un código de descuento?';
    }

    if (cartDiscountRow && cartDiscountLabel && cartDiscountAmount) {
      if (discountPct > 0 && subtotalBob > 0) {
        cartDiscountRow.classList.remove('is-hidden');
        cartDiscountLabel.textContent = 'Cupón ' + coupon.code + ' (-' + discountPct + '%)';
        cartDiscountAmount.textContent = '- ' + formatMoney(discountBob, curr);
      } else {
        cartDiscountRow.classList.add('is-hidden');
      }
    }
  }

  renderCartDrawer();

  if (cartBtn) cartBtn.addEventListener('click', openCartDrawer);
  if (floatingCartBtn) floatingCartBtn.addEventListener('click', openCartDrawer);
  if (cartDrawerClose) cartDrawerClose.addEventListener('click', closeCartDrawer);
  if (cartBackdrop) cartBackdrop.addEventListener('click', closeCartDrawer);

  const cartContinueBtn = document.getElementById('cartContinueBtn');
  if (cartContinueBtn) {
    cartContinueBtn.addEventListener('click', function (e) {
      if (document.body.classList.contains('page-tienda')) {
        e.preventDefault();
        closeCartDrawer();
      }
    });
  }

  if (removeCouponBtn) {
    removeCouponBtn.addEventListener('click', function () {
      saveCoupon(null);
      if (couponInput) couponInput.value = '';
      if (couponFeedback) couponFeedback.classList.add('is-hidden');
    });
  }

  if (cartClearBtn) {
    cartClearBtn.addEventListener('click', function () {
      saveCart([]);
      saveCoupon(null);
      if (couponInput) couponInput.value = '';
      if (couponFeedback) couponFeedback.classList.add('is-hidden');
      setCouponExpanded(false);
    });
  }

  if (couponForm && couponInput && couponFeedback) {
    couponForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const code = couponInput.value.trim().toUpperCase();
      if (!code) {
        couponFeedback.textContent = 'Ingresa un código de descuento (ej. PACHABOL10).';
        couponFeedback.className = 'coupon-feedback is-error';
        return;
      }

      const couponUrl = document.body.dataset.couponUrl || '/api/cupon/validar';

      try {
        const result = await postJson(couponUrl, { code: code });
        const data = result.data;

        if (!result.ok || !data.ok) {
          saveCoupon(null);
          couponFeedback.textContent = data.message || 'Código no válido.';
          couponFeedback.className = 'coupon-feedback is-error';
          return;
        }

        saveCoupon({ code: data.code, percent: data.percent, label: data.label });
        couponFeedback.textContent = '¡Cupón ' + data.code + ' aplicado! (' + data.label + ')';
        couponFeedback.className = 'coupon-feedback is-success';
        setTimeout(function () { setCouponExpanded(false); }, 900);
      } catch (err) {
        couponFeedback.textContent = 'No se pudo validar el cupón. Intenta nuevamente.';
        couponFeedback.className = 'coupon-feedback is-error';
      }
    });
  }

  function openWhatsAppPurchase(items) {
    if (!items.length) return;
    const curr = getCurrency();
    const coupon = getCoupon();
    const subtotal = items.reduce(function (sum, i) { return sum + Number(i.price || 0); }, 0);
    const pct = coupon && coupon.percent ? Number(coupon.percent) : 0;
    const total = Math.max(0, subtotal - subtotal * (pct / 100));

    const listText = items.map(function (item, idx) {
      return (idx + 1) + '. ' + item.title + ' (' + formatMoney(item.price, curr) + ')';
    }).join('\n');

    let summary = '\n\nSubtotal: ' + formatMoney(subtotal, curr);
    if (pct > 0) summary += '\nCupón aplicado: ' + coupon.code + ' (-' + pct + '%)';
    summary += '\nTotal a pagar: ' + formatMoney(total, curr);

    openWhatsAppMessage('Hola Pachabol, quiero adquirir los siguientes recursos digitales:\n\n' + listText + summary);
  }

  if (cartCheckoutBtn) {
    cartCheckoutBtn.addEventListener('click', function () {
      const items = getCart();
      if (!items.length) {
        if (window.Swal) {
          Swal.fire({ icon: 'info', title: 'Tu carrito está vacío', text: 'Agrega al menos un recurso antes de finalizar tu compra.', confirmButtonColor: '#05b66c' });
        }
        return;
      }
      openWhatsAppPurchase(items);
    });
  }

  function triggerFloatingCartPop() {
    const target = floatingCartBtn || cartBtn;
    if (!target) return;
    target.classList.remove('is-popping');
    void target.offsetWidth;
    target.classList.add('is-popping');
    setTimeout(function () { target.classList.remove('is-popping'); }, 650);
  }

  function animateFlyToCart(sourceBtn, fallbackImg) {
    const target = floatingCartBtn || cartBtn;
    if (!target) return;

    if (reduceMotion) {
      triggerFloatingCartPop();
      return;
    }

    const card = sourceBtn.closest('.card');
    const sourceEl = (card && card.querySelector('.bento-img-link img, .card-media img'))
      || document.getElementById('heroProductImage')
      || sourceBtn;
    const srcRect = sourceEl.getBoundingClientRect();
    const dstRect = target.getBoundingClientRect();

    const imgSrc = (sourceEl.tagName === 'IMG' ? sourceEl.currentSrc || sourceEl.src : '') || fallbackImg;
    if (!imgSrc || !srcRect.width || !dstRect.width) {
      triggerFloatingCartPop();
      return;
    }

    const startW = Math.min(140, Math.max(72, srcRect.width * 0.55));
    const startH = Math.min(110, Math.max(60, srcRect.height * 0.55));
    const startX = srcRect.left + (srcRect.width - startW) / 2;
    const startY = srcRect.top + (srcRect.height - startH) / 2;
    const endX = dstRect.left + dstRect.width / 2 - startW / 2;
    const endY = dstRect.top + dstRect.height / 2 - startH / 2;

    const ghost = document.createElement('img');
    ghost.src = imgSrc;
    ghost.alt = '';
    ghost.className = 'fly-to-cart-ghost';
    ghost.style.left = startX + 'px';
    ghost.style.top = startY + 'px';
    ghost.style.width = startW + 'px';
    ghost.style.height = startH + 'px';
    document.body.appendChild(ghost);

    if (window.gsap) {
      const dx = endX - startX;
      const dy = endY - startY;
      const arcY = Math.min(-42, dy * 0.28 - 40);

      gsap.timeline({
        onComplete: function () {
          ghost.remove();
          triggerFloatingCartPop();
        }
      })
        .to(ghost, {
          x: dx * 0.42,
          y: arcY,
          scale: 0.88,
          rotation: -8,
          duration: 0.24,
          ease: 'power2.out'
        })
        .to(ghost, {
          x: dx,
          y: dy,
          scale: 0.22,
          rotation: 12,
          opacity: 0.35,
          duration: 0.36,
          ease: 'power2.in'
        });
    } else if (ghost.animate) {
      const anim = ghost.animate([
        { transform: 'translate(0, 0) scale(1) rotate(0deg)', opacity: 1 },
        { transform: 'translate(' + ((endX - startX) * 0.45) + 'px, -48px) scale(0.85) rotate(-8deg)', opacity: 0.95, offset: 0.42 },
        { transform: 'translate(' + (endX - startX) + 'px, ' + (endY - startY) + 'px) scale(0.22) rotate(12deg)', opacity: 0.3 }
      ], { duration: 560, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' });
      anim.onfinish = function () {
        ghost.remove();
        triggerFloatingCartPop();
      };
    } else {
      ghost.remove();
      triggerFloatingCartPop();
    }
  }

  function bindCartButtons(scope) {
    (scope || document).querySelectorAll('.js-add-cart').forEach(function (btn) {
      if (btn.dataset.cartBound === '1') return;
      btn.dataset.cartBound = '1';
      btn.addEventListener('click', function (e) {
        e.preventDefault();
        const slug = btn.dataset.slug;
        const title = btn.dataset.title || 'Recurso Digital';
        const category = btn.dataset.category || 'Recurso';
        const img = btn.dataset.img || '';
        const price = parseFloat(btn.dataset.price || '0');
        const cart = getCart();
        const alreadyInCart = cart.some(function (item) { return item.slug === slug; });

        if (!alreadyInCart) {
          cart.push({ slug: slug, title: title, category: category, img: img, price: price });
          saveCart(cart);
          animateFlyToCart(btn, img);
        } else {
          openCartDrawer();
        }
      });
    });
    syncCartButtonStates(scope);
  }

  bindCartButtons(document);

  document.querySelectorAll('.js-whatsapp-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const title = btn.dataset.title || 'Sistema Gerencial 360°™';
      openWhatsAppMessage('Hola Pachabol, quiero consultar sobre el recurso: ' + title);
    });
  });

  // 11. FLOATING WHATSAPP BUBBLE
  const waBubbleBtn = document.getElementById('waBubbleBtn');
  const waPopover = document.getElementById('waPopover');
  const waPopoverClose = document.getElementById('waPopoverClose');

  if (waBubbleBtn && waPopover) {
    waBubbleBtn.addEventListener('click', function () {
      const hidden = waPopover.classList.toggle('is-hidden');
      waBubbleBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    });
    if (waPopoverClose) {
      waPopoverClose.addEventListener('click', function () {
        waPopover.classList.add('is-hidden');
        waBubbleBtn.setAttribute('aria-expanded', 'false');
      });
    }
    document.addEventListener('click', function (e) {
      if (!e.target.closest('#waFloatWrap')) {
        waPopover.classList.add('is-hidden');
        waBubbleBtn.setAttribute('aria-expanded', 'false');
      }
    });
  }

  window.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeNavDrawer();
      closeCartDrawer();
      closeZoomModal();
      closeAuthModal();
      hideSuggestions();
      if (waPopover) waPopover.classList.add('is-hidden');
    }
  });

  // 12. AUTH MODAL (LOGIN & CREAR CUENTA)
  const authModal = document.getElementById('authModal');
  const authModalBackdrop = document.getElementById('authModalBackdrop');
  const authModalClose = document.getElementById('authModalClose');
  const tabLoginBtn = document.getElementById('tabLoginBtn');
  const tabRegisterBtn = document.getElementById('tabRegisterBtn');
  const authLoginForm = document.getElementById('authLoginForm');
  const authRegisterForm = document.getElementById('authRegisterForm');
  const authModalTitle = document.getElementById('authModalTitle');
  const authModalSubtitle = document.getElementById('authModalSubtitle');
  const authFeedback = document.getElementById('authFeedback');
  const authHeaderSlot = document.getElementById('authHeaderSlot');

  function setAuthMode(mode) {
    const isRegister = mode === 'register';
    if (tabLoginBtn) {
      tabLoginBtn.classList.toggle('is-active', !isRegister);
      tabLoginBtn.setAttribute('aria-selected', !isRegister ? 'true' : 'false');
    }
    if (tabRegisterBtn) {
      tabRegisterBtn.classList.toggle('is-active', isRegister);
      tabRegisterBtn.setAttribute('aria-selected', isRegister ? 'true' : 'false');
    }
    if (authLoginForm) authLoginForm.classList.toggle('is-hidden', isRegister);
    if (authRegisterForm) authRegisterForm.classList.toggle('is-hidden', !isRegister);
    if (authFeedback) authFeedback.classList.add('is-hidden');

    if (authModalTitle) {
      authModalTitle.textContent = isRegister ? 'Crea tu cuenta en Pachabol' : 'Bienvenido de nuevo';
    }
    if (authModalSubtitle) {
      authModalSubtitle.textContent = isRegister
        ? 'Regístrate en segundos para gestionar tus recursos digitales.'
        : 'Ingresa tus credenciales para continuar.';
    }
  }

  function openAuthModal(defaultMode) {
    if (!authModal) return;
    setAuthMode(defaultMode || 'login');
    authModal.classList.remove('is-hidden');
    authModal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('menu-open');
    const firstInput = authModal.querySelector('form:not(.is-hidden) input');
    if (firstInput) setTimeout(function () { firstInput.focus(); }, 60);
  }

  function closeAuthModal() {
    if (!authModal) return;
    authModal.classList.add('is-hidden');
    authModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('menu-open');
  }

  function bindAuthHeaderButtons() {
    const loginTrigger = document.getElementById('loginBtn');
    if (loginTrigger) {
      loginTrigger.addEventListener('click', function () {
        openAuthModal('login');
      });
    }

    document.querySelectorAll('.js-logout-btn').forEach(function (btn) {
      btn.addEventListener('click', async function () {
        const logoutUrl = document.body.dataset.logoutUrl || '/api/auth/logout';
        try {
          await postJson(logoutUrl);
        } catch (e) {}

        if (authHeaderSlot) {
          authHeaderSlot.innerHTML =
            '<button type="button" class="btn btn-secondary btn-sm" id="loginBtn">' +
              '<i data-lucide="user" aria-hidden="true"></i><span>Iniciar Sesión</span>' +
            '</button>';
          refreshIcons();
          bindAuthHeaderButtons();
        }
        if (document.body.classList.contains('page-perfil')) {
          window.location.reload();
        }
      });
    });
  }

  bindAuthHeaderButtons();

  if (authModalBackdrop) authModalBackdrop.addEventListener('click', closeAuthModal);
  if (authModalClose) authModalClose.addEventListener('click', closeAuthModal);
  if (tabLoginBtn) tabLoginBtn.addEventListener('click', function () { setAuthMode('login'); });
  if (tabRegisterBtn) tabRegisterBtn.addEventListener('click', function () { setAuthMode('register'); });

  document.querySelectorAll('[data-switch-auth]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      setAuthMode(btn.dataset.switchAuth);
    });
  });

  document.querySelectorAll('.js-toggle-pass').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = document.getElementById(btn.dataset.target);
      if (!target) return;
      target.type = target.type === 'password' ? 'text' : 'password';
    });
  });

  function renderAuthenticatedUserHeader(user) {
    if (!authHeaderSlot || !user) return;
    const shortName = String(user.name || 'Cliente').split(' ').slice(0, 2).join(' ');
    authHeaderSlot.innerHTML =
      '<div class="user-pill-wrap">' +
        '<span class="user-pill" title="' + escapeHtml(user.email || '') + '">' +
          '<i data-lucide="user-check" aria-hidden="true"></i>' +
          '<span>' + escapeHtml(shortName) + '</span>' +
        '</span>' +
        '<button type="button" class="user-logout-btn js-logout-btn" aria-label="Cerrar sesión" title="Cerrar sesión">' +
          '<i data-lucide="log-out" aria-hidden="true"></i>' +
        '</button>' +
      '</div>';
    refreshIcons();
    bindAuthHeaderButtons();
  }

  function handleAuthSubmit(formEl) {
    if (!formEl) return;
    formEl.addEventListener('submit', async function (e) {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(formEl).entries());

      if (authFeedback) authFeedback.classList.add('is-hidden');

      try {
        const result = await postJson(formEl.action, payload);
        const data = result.data;

        if (!result.ok || !data.ok) {
          const firstError = data.errors ? Object.values(data.errors).flat()[0] : null;
          if (authFeedback) {
            authFeedback.textContent = firstError || data.message || 'Verifica tus datos e intenta nuevamente.';
            authFeedback.className = 'auth-alert is-error';
          }
          return;
        }

        if (authFeedback) {
          authFeedback.textContent = data.message;
          authFeedback.className = 'auth-alert is-success';
        }
        renderAuthenticatedUserHeader(data.user);
        if (document.body.classList.contains('page-perfil')) {
          setTimeout(function () { window.location.reload(); }, 450);
          return;
        }
        setTimeout(closeAuthModal, 750);
      } catch (err) {
        if (authFeedback) {
          authFeedback.textContent = 'Error de conexión. Intenta nuevamente.';
          authFeedback.className = 'auth-alert is-error';
        }
      }
    });
  }

  handleAuthSubmit(authLoginForm);
  handleAuthSubmit(authRegisterForm);

  // 13. CONTACTOS PAGE FORM (AJAX + WHATSAPP DIRECTO)
  const contactForm = document.getElementById('contactForm');
  const contactFeedback = document.getElementById('contactFeedback');
  const contactWaDirectBtn = document.getElementById('contactWaDirectBtn');

  if (contactForm) {
    contactForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(contactForm).entries());

      contactForm.querySelectorAll('.field-error').forEach(function (el) {
        el.textContent = '';
        el.classList.add('is-hidden');
      });
      if (contactFeedback) contactFeedback.classList.add('is-hidden');

      try {
        const result = await postJson(contactForm.action, payload);
        const data = result.data;

        if (!result.ok || !data.ok) {
          if (data.errors) {
            Object.keys(data.errors).forEach(function (key) {
              const errEl = document.getElementById('error-' + key);
              if (errEl) {
                errEl.textContent = data.errors[key][0];
                errEl.classList.remove('is-hidden');
              }
            });
          }
          if (contactFeedback) {
            contactFeedback.textContent = 'Por favor corrige los campos marcados.';
            contactFeedback.className = 'contact-form-feedback is-error';
          }
          return;
        }

        if (contactFeedback) {
          contactFeedback.textContent = data.message;
          contactFeedback.className = 'contact-form-feedback is-success';
        }
        contactForm.reset();
      } catch (err) {
        if (contactFeedback) {
          contactFeedback.textContent = 'No pudimos enviar tu mensaje ahora. Escríbenos por WhatsApp.';
          contactFeedback.className = 'contact-form-feedback is-error';
        }
      }
    });
  }

  if (contactWaDirectBtn && contactForm) {
    contactWaDirectBtn.addEventListener('click', function () {
      const nombre = (document.getElementById('contactNombre') || {}).value || 'Cliente';
      const asunto = (document.getElementById('contactAsunto') || {}).value || 'Consulta';
      const mensaje = (document.getElementById('contactMensaje') || {}).value || 'Hola, necesito información sobre los recursos de Pachabol.';
      openWhatsAppMessage('Hola Pachabol, soy ' + nombre + '.\nMotivo: ' + asunto + '\n\n' + mensaje);
    });
  }

  // 14. MI PERFIL: EDICIÓN, EXPLORADOR POR CARPETAS Y DETALLE DE FACTURAS
  const profileOpenLoginBtn = document.getElementById('profileOpenLoginBtn');
  if (profileOpenLoginBtn) {
    profileOpenLoginBtn.addEventListener('click', function () {
      openAuthModal('login');
    });
  }

  const editProfileToggleBtn = document.getElementById('editProfileToggleBtn');
  const profileEditFormWrap = document.getElementById('profileEditFormWrap');
  const profileEditForm = document.getElementById('profileEditForm');
  const profileEditFeedback = document.getElementById('profileEditFeedback');

  if (editProfileToggleBtn && profileEditFormWrap) {
    editProfileToggleBtn.addEventListener('click', function () {
      const hidden = profileEditFormWrap.classList.toggle('is-hidden');
      editProfileToggleBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    });
  }

  if (profileEditForm) {
    profileEditForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      const payload = Object.fromEntries(new FormData(profileEditForm).entries());
      if (profileEditFeedback) profileEditFeedback.classList.add('is-hidden');

      try {
        const result = await postJson(profileEditForm.action, payload);
        const data = result.data;

        if (!result.ok || !data.ok) {
          if (profileEditFeedback) {
            profileEditFeedback.textContent = data.message || 'No se pudo actualizar el perfil.';
            profileEditFeedback.className = 'contact-form-feedback is-error';
          }
          return;
        }

        const prof = data.profile || {};
        const nameEl = document.getElementById('profileDisplayName');
        const compEl = document.getElementById('profileDisplayCompany');
        const nitEl = document.getElementById('profileDisplayNit');
        const phoneEl = document.getElementById('profileDisplayPhone');
        const cityEl = document.getElementById('profileDisplayCity');

        if (nameEl && prof.name) nameEl.textContent = prof.name;
        if (compEl) compEl.textContent = prof.company || 'Profesional Independiente';
        if (nitEl) nitEl.textContent = prof.nit || 'Sin registrar';
        if (phoneEl) phoneEl.textContent = prof.phone || '+591 76767729';
        if (cityEl) cityEl.textContent = prof.city || 'Bolivia';

        if (profileEditFeedback) {
          profileEditFeedback.textContent = data.message;
          profileEditFeedback.className = 'contact-form-feedback is-success';
        }
      } catch (err) {
        if (profileEditFeedback) {
          profileEditFeedback.textContent = 'Error de conexión al guardar.';
          profileEditFeedback.className = 'contact-form-feedback is-error';
        }
      }
    });
  }

  // Pestañas de Mi Perfil (Mis Recursos / Facturas y Recibos)
  const profileTabBtns = document.querySelectorAll('[data-profile-tab]');
  const tabPanelRecursos = document.getElementById('tabPanelRecursos');
  const tabPanelFacturas = document.getElementById('tabPanelFacturas');
  const profileMosaicView = document.getElementById('profileMosaicView');
  const profileFolderView = document.getElementById('profileFolderView');
  const backToMosaicBtn = document.getElementById('backToMosaicBtn');
  const explorerActivePackTitle = document.getElementById('explorerActivePackTitle');

  function switchProfileTab(tabName) {
    const isFacturas = tabName === 'facturas';
    profileTabBtns.forEach(function (btn) {
      const active = btn.dataset.profileTab === tabName;
      btn.classList.toggle('is-active', active);
      btn.classList.toggle('btn-primary', active);
      btn.classList.toggle('btn-outline', !active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    if (tabPanelRecursos) tabPanelRecursos.classList.toggle('is-hidden', isFacturas);
    if (tabPanelFacturas) tabPanelFacturas.classList.toggle('is-hidden', !isFacturas);
  }

  profileTabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      switchProfileTab(btn.dataset.profileTab);
      const targetPanel = btn.dataset.profileTab === 'facturas' ? tabPanelFacturas : tabPanelRecursos;
      if (targetPanel) targetPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  function showMosaicView() {
    if (profileFolderView) profileFolderView.classList.add('is-hidden');
    if (profileMosaicView) profileMosaicView.classList.remove('is-hidden');
  }

  if (backToMosaicBtn) {
    backToMosaicBtn.addEventListener('click', showMosaicView);
  }

  // Explorador interactivo por carpetas
  const folderExplorerApp = document.getElementById('folderExplorerApp');
  const folderTreesDataEl = document.getElementById('folderTreesData');
  let openPackBySlug = function () {};

  if (folderExplorerApp && folderTreesDataEl) {
    let rootPacks = [];
    try {
      rootPacks = JSON.parse(folderTreesDataEl.textContent || '[]');
    } catch (e) {
      rootPacks = [];
    }

    const downloadBase = folderExplorerApp.dataset.downloadBase || '/mi-perfil/descargar';
    const explorerBreadcrumb = document.getElementById('explorerBreadcrumb');
    const explorerTreeSidebar = document.getElementById('explorerTreeSidebar');
    const explorerMainItems = document.getElementById('explorerMainItems');
    const explorerFolderSummary = document.getElementById('explorerFolderSummary');
    const explorerEmptySearch = document.getElementById('explorerEmptySearch');
    const explorerUpBtn = document.getElementById('explorerUpBtn');
    const explorerHomeBtn = document.getElementById('explorerHomeBtn');
    const explorerSearchInput = document.getElementById('explorerSearchInput');
    const explorerFileInspector = document.getElementById('explorerFileInspector');
    const inspectorFileBadge = document.getElementById('inspectorFileBadge');
    const inspectorFileName = document.getElementById('inspectorFileName');
    const inspectorFileDesc = document.getElementById('inspectorFileDesc');
    const inspectorFileMeta = document.getElementById('inspectorFileMeta');
    const inspectorDownloadBtn = document.getElementById('inspectorDownloadBtn');
    const viewSwitchBtns = folderExplorerApp.querySelectorAll('[data-view-mode]');

    let activePack = rootPacks[0] || null;
    let currentPath = activePack ? [activePack] : [];
    let currentViewMode = 'grid';
    let currentSearch = '';
    let selectedFileId = null;

    function getCurrentPackSlug() {
      if (activePack) return activePack.slug || activePack.id;
      return currentPath.length > 0 ? (currentPath[0].slug || currentPath[0].id) : '';
    }

    function getScopedRoots() {
      return activePack ? [activePack] : rootPacks;
    }

    function getCurrentItems() {
      if (currentPath.length === 0) return getScopedRoots();
      const active = currentPath[currentPath.length - 1];
      return active.children || [];
    }

    function findPathById(nodes, targetId, trail) {
      for (let i = 0; i < nodes.length; i++) {
        const node = nodes[i];
        if (node.type !== 'folder') continue;
        const nextTrail = trail.concat([node]);
        if (node.id === targetId) return nextTrail;
        if (node.children && node.children.length) {
          const found = findPathById(node.children, targetId, nextTrail);
          if (found) return found;
        }
      }
      return null;
    }

    function openFolderByPath(newPath) {
      currentPath = newPath;
      selectedFileId = null;
      if (explorerFileInspector) explorerFileInspector.classList.add('is-hidden');
      renderExplorer();
    }

    openPackBySlug = function (slug) {
      const pack = rootPacks.find(function (p) { return p.slug === slug || p.id === slug; });
      if (!pack) return;
      activePack = pack;
      currentSearch = '';
      if (explorerSearchInput) explorerSearchInput.value = '';
      if (explorerActivePackTitle) explorerActivePackTitle.textContent = pack.name;
      switchProfileTab('recursos');
      if (profileMosaicView) profileMosaicView.classList.add('is-hidden');
      if (profileFolderView) profileFolderView.classList.remove('is-hidden');
      openFolderByPath([pack]);
    };

    function countChildrenStats(children) {
      let folders = 0;
      let files = 0;
      (children || []).forEach(function (c) {
        if (c.type === 'folder') folders += 1;
        else files += 1;
      });
      return { folders: folders, files: files };
    }

    function getFileIcon(ext) {
      if (ext === 'xlsx') return 'file-spreadsheet';
      if (ext === 'docx') return 'file-text';
      if (ext === 'pptx') return 'presentation';
      return 'file-check-2';
    }

    function renderSidebarTree(nodes, depth) {
      if (!nodes || !nodes.length) return '';
      const activeId = currentPath.length ? currentPath[currentPath.length - 1].id : '';
      let html = '';

      nodes.forEach(function (node) {
        if (node.type !== 'folder') return;
        const isActive = node.id === activeId;
        const isInTrail = currentPath.some(function (p) { return p.id === node.id; });
        const folderChildren = (node.children || []).filter(function (c) { return c.type === 'folder'; });

        html += '<div class="tree-node-wrap">';
        html += '<button type="button" class="tree-node-btn' + (isActive ? ' is-active' : '') + '" data-tree-id="' + escapeHtml(node.id) + '">';
        html += '<i data-lucide="' + (isInTrail ? 'folder-open' : 'folder') + '" aria-hidden="true"></i>';
        html += '<span class="tree-node-label">' + escapeHtml(node.name) + '</span>';
        html += '</button>';

        if (folderChildren.length && (isInTrail || depth === 0)) {
          html += '<div class="tree-node-children">' + renderSidebarTree(folderChildren, depth + 1) + '</div>';
        }
        html += '</div>';
      });

      return html;
    }

    function renderBreadcrumb() {
      if (!explorerBreadcrumb) return;
      let html = '';
      currentPath.forEach(function (node, idx) {
        const isLast = idx === currentPath.length - 1;
        if (idx > 0) html += '<span class="explorer-crumb-sep">/</span>';
        html += '<button type="button" class="explorer-crumb-btn' + (isLast ? ' is-current' : '') + '" data-crumb-idx="' + idx + '">' +
          (idx === 0 ? '<i data-lucide="folder-open" aria-hidden="true"></i> ' : '') +
          escapeHtml(node.name) + '</button>';
      });

      explorerBreadcrumb.innerHTML = html;
      explorerBreadcrumb.querySelectorAll('[data-crumb-idx]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          const idx = Number(btn.dataset.crumbIdx);
          openFolderByPath(currentPath.slice(0, idx + 1));
        });
      });
    }

    function selectFileNode(fileNode, packSlug) {
      selectedFileId = fileNode.id;
      const ext = String(fileNode.ext || 'pdf').toLowerCase();
      const dlUrl = downloadBase + '/' + encodeURIComponent(packSlug) + '/' + encodeURIComponent(fileNode.id);

      if (explorerFileInspector) {
        explorerFileInspector.classList.remove('is-hidden');
        if (inspectorFileBadge) inspectorFileBadge.textContent = ext.toUpperCase();
        if (inspectorFileName) inspectorFileName.textContent = fileNode.name;
        if (inspectorFileDesc) inspectorFileDesc.textContent = fileNode.description || 'Archivo técnico editable incluido en tu compra.';
        if (inspectorFileMeta) inspectorFileMeta.textContent = (fileNode.size || '1.0 MB') + ' · Actualizado ' + (fileNode.updated_at || '2026');
        if (inspectorDownloadBtn) inspectorDownloadBtn.href = dlUrl;
      }

      explorerMainItems.querySelectorAll('.explorer-node-card[data-file-id]').forEach(function (card) {
        card.classList.toggle('is-selected', card.dataset.fileId === fileNode.id);
      });
    }

    function renderExplorer() {
      const minDepth = activePack ? 1 : 0;
      if (explorerUpBtn) explorerUpBtn.disabled = currentPath.length <= minDepth;
      renderBreadcrumb();

      const scopedRoots = getScopedRoots();
      if (explorerTreeSidebar) {
        explorerTreeSidebar.innerHTML = renderSidebarTree(scopedRoots, 0);
        explorerTreeSidebar.querySelectorAll('[data-tree-id]').forEach(function (btn) {
          btn.addEventListener('click', function () {
            const path = findPathById(scopedRoots, btn.dataset.treeId, []);
            if (path) openFolderByPath(path);
          });
        });
      }

      const rawItems = getCurrentItems();
      const q = currentSearch.trim().toLowerCase();
      const filtered = rawItems.filter(function (item) {
        if (!q) return true;
        return String(item.name || '').toLowerCase().includes(q)
          || String(item.description || '').toLowerCase().includes(q);
      });

      const sorted = filtered.slice().sort(function (a, b) {
        if (a.type === b.type) return 0;
        return a.type === 'folder' ? -1 : 1;
      });

      const stats = countChildrenStats(sorted);
      if (explorerFolderSummary) {
        const locationName = currentPath.length ? currentPath[currentPath.length - 1].name : 'Mis Recursos';
        explorerFolderSummary.textContent = locationName + ' — ' + stats.folders + ' carpeta(s), ' + stats.files + ' archivo(s)';
      }

      if (explorerEmptySearch) {
        explorerEmptySearch.classList.toggle('is-hidden', sorted.length > 0);
      }

      if (explorerMainItems) {
        explorerMainItems.className = 'explorer-items ' + (currentViewMode === 'list' ? 'is-list' : 'is-grid');
        const activePackSlug = getCurrentPackSlug();

        explorerMainItems.innerHTML = sorted.map(function (item) {
          if (item.type === 'folder') {
            const cStats = countChildrenStats(item.children || []);
            const countText = (cStats.folders ? cStats.folders + ' carp. ' : '') + (cStats.files ? cStats.files + ' arch.' : (cStats.folders ? '' : 'Vacía'));
            return (
              '<div class="explorer-node-card" role="button" tabindex="0" data-folder-id="' + escapeHtml(item.id) + '">' +
                '<div class="explorer-node-top">' +
                  '<span class="explorer-node-icon is-folder"><i data-lucide="folder" aria-hidden="true"></i></span>' +
                  '<span class="explorer-ext-pill">CARPETA</span>' +
                '</div>' +
                '<div class="explorer-node-title">' + escapeHtml(item.name) + '</div>' +
                '<div class="explorer-node-meta"><span>' + escapeHtml(countText.trim()) + '</span><span>' + escapeHtml(item.updated_at || '') + '</span></div>' +
              '</div>'
            );
          }

          const ext = String(item.ext || 'pdf').toLowerCase();
          const packSlug = activePackSlug || item.slug || '';
          const dlUrl = downloadBase + '/' + encodeURIComponent(packSlug) + '/' + encodeURIComponent(item.id);

          return (
            '<div class="explorer-node-card' + (selectedFileId === item.id ? ' is-selected' : '') + '" role="button" tabindex="0" data-file-id="' + escapeHtml(item.id) + '">' +
              '<div class="explorer-node-top">' +
                '<span class="explorer-node-icon ext-' + escapeHtml(ext) + '"><i data-lucide="' + getFileIcon(ext) + '" aria-hidden="true"></i></span>' +
                '<span class="explorer-ext-pill">' + escapeHtml(ext.toUpperCase()) + '</span>' +
              '</div>' +
              '<div class="explorer-node-title">' + escapeHtml(item.name) + '</div>' +
              '<div class="explorer-node-meta"><span>' + escapeHtml(item.size || '1.0 MB') + '</span><span>' + escapeHtml(item.updated_at || '') + '</span></div>' +
              '<div class="explorer-node-actions">' +
                '<a href="' + dlUrl + '" class="explorer-mini-dl js-explorer-dl"><i data-lucide="download" aria-hidden="true"></i> Descargar</a>' +
              '</div>' +
            '</div>'
          );
        }).join('');

        explorerMainItems.querySelectorAll('[data-folder-id]').forEach(function (card) {
          function enterFolder() {
            const targetId = card.dataset.folderId;
            const nextNode = sorted.find(function (n) { return n.id === targetId; });
            if (nextNode) {
              openFolderByPath(currentPath.concat([nextNode]));
            }
          }
          card.addEventListener('click', enterFolder);
          card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              enterFolder();
            }
          });
        });

        explorerMainItems.querySelectorAll('[data-file-id]').forEach(function (card) {
          function inspectFile() {
            const targetId = card.dataset.fileId;
            const fileNode = sorted.find(function (n) { return n.id === targetId; });
            if (fileNode) {
              selectFileNode(fileNode, activePackSlug || fileNode.slug || '');
            }
          }
          card.addEventListener('click', function (e) {
            if (e.target.closest('.js-explorer-dl')) return;
            inspectFile();
          });
          card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              inspectFile();
            }
          });
        });
      }

      refreshIcons();
    }

    if (explorerHomeBtn) {
      explorerHomeBtn.addEventListener('click', function () {
        openFolderByPath(activePack ? [activePack] : []);
      });
    }

    if (explorerUpBtn) {
      explorerUpBtn.addEventListener('click', function () {
        const minDepth = activePack ? 1 : 0;
        if (currentPath.length > minDepth) {
          openFolderByPath(currentPath.slice(0, currentPath.length - 1));
        }
      });
    }

    if (explorerSearchInput) {
      explorerSearchInput.addEventListener('input', function () {
        currentSearch = explorerSearchInput.value || '';
        renderExplorer();
      });
    }

    viewSwitchBtns.forEach(function (btn) {
      btn.addEventListener('click', function () {
        currentViewMode = btn.dataset.viewMode || 'grid';
        viewSwitchBtns.forEach(function (b) {
          const active = b === btn;
          b.classList.toggle('is-active', active);
          b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        renderExplorer();
      });
    });

    document.querySelectorAll('.js-open-explorer-pack').forEach(function (btn) {
      btn.addEventListener('click', function () {
        const slug = btn.dataset.slug;
        if (slug) openPackBySlug(slug);
        const section = document.getElementById('tabPanelRecursos');
        if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    });

    renderExplorer();
  }

  // Modal de detalle de Factura / Recibo
  const invoiceModal = document.getElementById('invoiceModal');
  if (invoiceModal) {
    const invoiceModalBackdrop = document.getElementById('invoiceModalBackdrop');
    const invoiceModalClose = document.getElementById('invoiceModalClose');
    const invoiceModalPrintBtn = document.getElementById('invoiceModalPrintBtn');
    const invoiceModalExploreBtn = document.getElementById('invoiceModalExploreBtn');
    let activeInvoiceSlug = '';

    function closeInvoiceModal() {
      invoiceModal.classList.add('is-hidden');
      invoiceModal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('menu-open');
    }

    function openInvoiceModal(inv) {
      if (!inv) return;
      const curr = getCurrency();

      document.getElementById('invoiceModalTitle').textContent = inv.invoice_number || '';
      document.getElementById('invoiceModalAuth').textContent = 'Autorización: ' + (inv.authorization_code || '');
      document.getElementById('invoiceModalClient').textContent = inv.billing_name || '';
      document.getElementById('invoiceModalCompany').textContent = inv.billing_company || '';
      document.getElementById('invoiceModalNit').textContent = 'NIT/CI: ' + (inv.billing_nit || 'S/N');
      document.getElementById('invoiceModalEmail').textContent = inv.billing_email || '';
      document.getElementById('invoiceModalDate').textContent = inv.purchased_at || '';
      document.getElementById('invoiceModalPayment').textContent = 'Pago: ' + (inv.payment_method || '');

      const tbody = document.getElementById('invoiceModalItems');
      const items = inv.items || [];
      activeInvoiceSlug = items.length ? (items[0].slug || '') : '';

      if (tbody) {
        tbody.innerHTML = items.map(function (it, idx) {
          return (
            '<tr>' +
              '<td>' + (idx + 1) + '</td>' +
              '<td><strong>' + escapeHtml(it.title || '') + '</strong></td>' +
              '<td>' + escapeHtml(it.category || '') + '</td>' +
              '<td class="text-right">' + formatMoney(it.unit_price_bob, curr) + '</td>' +
              '<td class="text-right"><strong>' + formatMoney(it.subtotal_bob, curr) + '</strong></td>' +
            '</tr>'
          );
        }).join('');
      }

      document.getElementById('invoiceModalSubtotal').textContent = formatMoney(inv.subtotal_bob, curr);
      const discRow = document.getElementById('invoiceModalDiscountRow');
      if (Number(inv.discount_bob || 0) > 0 && discRow) {
        discRow.classList.remove('is-hidden');
        document.getElementById('invoiceModalDiscountLabel').textContent =
          'Descuento' + (inv.coupon_code ? ' (' + inv.coupon_code + ' -' + inv.discount_percent + '%)' : '');
        document.getElementById('invoiceModalDiscount').textContent = '- ' + formatMoney(inv.discount_bob, curr);
      } else if (discRow) {
        discRow.classList.add('is-hidden');
      }
      document.getElementById('invoiceModalTotal').textContent = formatMoney(inv.total_bob, curr);

      invoiceModal.classList.remove('is-hidden');
      invoiceModal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('menu-open');
    }

    document.querySelectorAll('.js-open-invoice-modal').forEach(function (btn) {
      btn.addEventListener('click', function () {
        try {
          const inv = JSON.parse(btn.dataset.invoice || '{}');
          openInvoiceModal(inv);
        } catch (e) {}
      });
    });

    if (invoiceModalBackdrop) invoiceModalBackdrop.addEventListener('click', closeInvoiceModal);
    if (invoiceModalClose) invoiceModalClose.addEventListener('click', closeInvoiceModal);

    if (invoiceModalPrintBtn) {
      invoiceModalPrintBtn.addEventListener('click', function () {
        document.body.classList.add('printing-invoice');
        window.print();
        setTimeout(function () { document.body.classList.remove('printing-invoice'); }, 400);
      });
    }

    if (invoiceModalExploreBtn) {
      invoiceModalExploreBtn.addEventListener('click', function () {
        closeInvoiceModal();
        if (activeInvoiceSlug) openPackBySlug(activeInvoiceSlug);
        const section = document.getElementById('tabPanelRecursos');
        if (section) section.scrollIntoView({ behavior: 'smooth', block: 'start' });
      });
    }

    window.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') closeInvoiceModal();
    });
  }
})();
