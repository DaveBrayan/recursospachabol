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
    } else if (document.querySelector('.gallery .product-title')) {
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

  // 4. GLOBAL CURRENCY CONVERSION (sincronizada con PachaDash)
  const CURRENCY_KEY = 'pachabol_currency';
  const DEFAULT_SEEN_KEY = 'pachabol_default_currency_seen';
  const BODY_DS = document.body ? document.body.dataset : {};
  const USD_RATE = Math.max(0.1, Number(String(BODY_DS.usdRate || '6.96').replace(',', '.')) || 6.96);
  const BOB_ENABLED = BODY_DS.bobEnabled !== '0';
  const USD_ENABLED = BODY_DS.usdEnabled !== '0';
  const DEFAULT_CURRENCY = (BODY_DS.defaultCurrency === 'USD' && USD_ENABLED)
    ? 'USD'
    : (BOB_ENABLED ? 'BOB' : 'USD');
  try {
    const prevDefault = localStorage.getItem(DEFAULT_SEEN_KEY);
    if (prevDefault !== DEFAULT_CURRENCY) {
      localStorage.setItem(DEFAULT_SEEN_KEY, DEFAULT_CURRENCY);
      localStorage.setItem(CURRENCY_KEY, DEFAULT_CURRENCY);
    }
  } catch (e) {}
  const currencyToggles = document.querySelectorAll('.js-currency-toggle');
  const currencyLabels = document.querySelectorAll('.js-currency-label');

  function getCurrency() {
    try {
      const saved = localStorage.getItem(CURRENCY_KEY);
      if (saved === 'USD' && USD_ENABLED) return 'USD';
      if (saved === 'BOB' && BOB_ENABLED) return 'BOB';
    } catch (e) {}
    return DEFAULT_CURRENCY;
  }

  function formatMoney(bobAmount, currencyOverride) {
    const curr = currencyOverride || getCurrency();
    const num = Number(bobAmount || 0);
    return curr === 'USD' ? '$us ' + (num / USD_RATE).toFixed(2) : 'Bs. ' + num.toFixed(2);
  }

  function applyGlobalCurrency(scope) {
    const curr = getCurrency();
    const canToggle = BOB_ENABLED && USD_ENABLED;
    currencyToggles.forEach(function (btn) {
      btn.dataset.currency = curr;
      btn.classList.toggle('is-hidden', !canToggle);
      btn.title = 'Cambiar moneda · TC: Bs. ' + USD_RATE.toFixed(2) + ' / USD';
    });
    currencyLabels.forEach(function (lbl) { lbl.textContent = curr === 'USD' ? 'USD / BOB' : 'BOB / USD'; });

    (scope || document).querySelectorAll('.js-price-bob[data-bob]').forEach(function (el) {
      el.textContent = formatMoney(el.dataset.bob, curr);
    });
  }

  applyGlobalCurrency(document);

  currencyToggles.forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (!(BOB_ENABLED && USD_ENABLED)) return;
      const next = getCurrency() === 'BOB' ? 'USD' : 'BOB';
      try { localStorage.setItem(CURRENCY_KEY, next); } catch (e) {}
      applyGlobalCurrency(document);
      renderCartDrawer();
      if (typeof window.renderCheckoutSummary === 'function') {
        window.renderCheckoutSummary();
      }
    });
  });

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
  const cartWhatsappBtn = document.getElementById('cartWhatsappBtn');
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

  function saveCart(items, opts) {
    try { localStorage.setItem(CART_KEY, JSON.stringify(items)); } catch (e) {}
    renderCartDrawer(opts);
    syncCartButtonStates(document);
    if (typeof window.renderCheckoutSummary === 'function') window.renderCheckoutSummary();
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
    if (typeof window.renderCheckoutSummary === 'function') window.renderCheckoutSummary();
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

  function syncFloatingCartBadge(items) {
    const list = Array.isArray(items) ? items : getCart();
    if (cartCountEl) cartCountEl.textContent = list.length;
    if (floatingCartCount) floatingCartCount.textContent = list.length;
    if (floatingCartBtn) floatingCartBtn.classList.toggle('has-items', list.length > 0);
  }

  function renderCartDrawer(opts) {
    const items = getCart();
    const coupon = getCoupon();
    const curr = getCurrency();

    if (!(opts && opts.deferBadge)) {
      syncFloatingCartBadge(items);
    }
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
          Swal.fire({ icon: 'info', title: 'Tu carrito está vacío', text: 'Agrega al menos un recurso antes de ir a pagar.', confirmButtonColor: '#05b66c' });
        }
        return;
      }
      closeCartDrawer();
      window.location.href = document.body.dataset.checkoutUrl || '/checkout';
    });
  }

  if (cartWhatsappBtn) {
    cartWhatsappBtn.addEventListener('click', function () {
      const items = getCart();
      if (!items.length) {
        if (window.Swal) {
          Swal.fire({ icon: 'info', title: 'Tu carrito está vacío', text: 'Agrega al menos un recurso antes de consultar.', confirmButtonColor: '#05b66c' });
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

  function animateFlyToCart(sourceBtn, fallbackImg, onArrive) {
    const finishArrival = function () {
      if (typeof onArrive === 'function') onArrive();
      triggerFloatingCartPop();
    };

    const target = floatingCartBtn || cartBtn;
    if (!target) {
      finishArrival();
      return;
    }

    if (reduceMotion) {
      finishArrival();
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
      finishArrival();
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
          finishArrival();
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
        finishArrival();
      };
    } else {
      ghost.remove();
      finishArrival();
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
          saveCart(cart, { deferBadge: true });
          animateFlyToCart(btn, img, function () {
            syncFloatingCartBadge(cart);
          });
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
  const authForgotForm = document.getElementById('authForgotForm');
  const authForcePassForm = document.getElementById('authForcePassForm');
  const authTabsWrap = authModal ? authModal.querySelector('.auth-tabs') : null;
  const authModalTitle = document.getElementById('authModalTitle');
  const authModalSubtitle = document.getElementById('authModalSubtitle');
  const authFeedback = document.getElementById('authFeedback');
  const authHeaderSlot = document.getElementById('authHeaderSlot');
  let isForcePasswordMode = false;

  function setAuthMode(mode) {
    const targetMode = ['login', 'register', 'forgot', 'force'].includes(mode) ? mode : 'login';
    const isRegister = targetMode === 'register';
    const isLogin = targetMode === 'login';
    const isForgot = targetMode === 'forgot';
    const isForce = targetMode === 'force';
    isForcePasswordMode = isForce;

    if (authTabsWrap) authTabsWrap.classList.toggle('is-hidden', isForgot || isForce);
    if (authModalClose) authModalClose.classList.toggle('is-hidden', isForce);

    if (tabLoginBtn) {
      tabLoginBtn.classList.toggle('is-active', isLogin);
      tabLoginBtn.setAttribute('aria-selected', isLogin ? 'true' : 'false');
    }
    if (tabRegisterBtn) {
      tabRegisterBtn.classList.toggle('is-active', isRegister);
      tabRegisterBtn.setAttribute('aria-selected', isRegister ? 'true' : 'false');
    }
    if (authLoginForm) authLoginForm.classList.toggle('is-hidden', !isLogin);
    if (authRegisterForm) authRegisterForm.classList.toggle('is-hidden', !isRegister);
    if (authForgotForm) authForgotForm.classList.toggle('is-hidden', !isForgot);
    if (authForcePassForm) authForcePassForm.classList.toggle('is-hidden', !isForce);
    if (authFeedback && !isForce) authFeedback.classList.add('is-hidden');

    if (authModalTitle) {
      authModalTitle.textContent = isRegister
        ? 'Crea tu cuenta en Pachabol'
        : (isForgot
          ? 'Recuperar Contraseña'
          : (isForce ? 'Cambia tu contraseña provisional' : 'Bienvenido de nuevo'));
    }
    if (authModalSubtitle) {
      authModalSubtitle.textContent = isRegister
        ? 'Regístrate en segundos para gestionar tus recursos digitales.'
        : (isForgot
          ? 'Ingresa tu correo para verificar tu perfil y enviarte un enlace desde Notificaciones Pachabol.'
          : (isForce
            ? 'Ingresaste con una clave provisional. Crea tu nueva contraseña personal para continuar.'
            : 'Ingresa tu usuario o correo electrónico para continuar.'));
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
    if (!authModal || isForcePasswordMode) return;
    authModal.classList.add('is-hidden');
    authModal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('menu-open');
  }

  function renderGuestHeader() {
    if (!authHeaderSlot) return;
    authHeaderSlot.innerHTML =
      '<button type="button" class="btn btn-secondary btn-sm" id="loginBtn">' +
        '<i data-lucide="user" aria-hidden="true"></i><span>Iniciar Sesión</span>' +
      '</button>';
    refreshIcons();
    bindAuthHeaderButtons();
  }

  function bindAuthHeaderButtons() {
    const loginTrigger = document.getElementById('loginBtn');
    if (loginTrigger) {
      loginTrigger.addEventListener('click', function () {
        openAuthModal('login');
      });
    }

    const drawerLoginBtn = document.getElementById('drawerLoginBtn');
    if (drawerLoginBtn && drawerLoginBtn.dataset.loginBound !== '1') {
      drawerLoginBtn.dataset.loginBound = '1';
      drawerLoginBtn.addEventListener('click', function () {
        if (typeof closeNavDrawer === 'function') closeNavDrawer();
        openAuthModal('login');
      });
    }

    document.querySelectorAll('.js-logout-btn').forEach(function (btn) {
      if (btn.dataset.logoutBound === '1') return;
      btn.dataset.logoutBound = '1';
      btn.addEventListener('click', async function () {
        const logoutUrl = document.body.dataset.logoutUrl || '/api/auth/logout';
        const homeUrl = document.body.dataset.homeUrl || '/';
        try {
          await postJson(logoutUrl);
        } catch (e) {}

        renderGuestHeader();
        window.location.href = homeUrl;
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
    const perfilUrl = authHeaderSlot.dataset.perfilUrl || '/mi-perfil';
    const isPerfil = authHeaderSlot.dataset.isPerfil === '1' ? ' is-active' : '';
    authHeaderSlot.innerHTML =
      '<a href="' + escapeHtml(perfilUrl) + '" class="btn btn-outline btn-sm header-profile-btn' + isPerfil + '" id="navProfileBtn">' +
        '<i data-lucide="user-circle" aria-hidden="true"></i>' +
        '<span>Mi Perfil</span>' +
      '</a>';
    refreshIcons();
    bindAuthHeaderButtons();
  }

  window.updateHeaderAuthState = function (user) {
    if (user) {
      renderAuthenticatedUserHeader(user);
    } else {
      renderGuestHeader();
    }
  };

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

        if (data.csrf_token) {
          const meta = document.querySelector('meta[name="csrf-token"]');
          if (meta) meta.setAttribute('content', data.csrf_token);
        }

        if (formEl === authForgotForm) {
          return;
        }

        if (data.must_change_password) {
          renderAuthenticatedUserHeader(data.user);
          if (authFeedback) {
            authFeedback.textContent = data.message || 'Debes cambiar tu contraseña provisional antes de continuar.';
            authFeedback.className = 'auth-alert is-error';
          }
          setAuthMode('force');
          return;
        }

        isForcePasswordMode = false;
        renderAuthenticatedUserHeader(data.user);
        if (window.__postAuthRedirectUrl) {
          const dest = window.__postAuthRedirectUrl;
          window.__postAuthRedirectUrl = null;
          setTimeout(function () { window.location.href = dest; }, 350);
          return;
        }
        if (document.body.classList.contains('page-perfil') || document.body.classList.contains('page-checkout')) {
          setTimeout(function () { window.location.reload(); }, 350);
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
  handleAuthSubmit(authForgotForm);
  handleAuthSubmit(authForcePassForm);

  const forcePasswordFlag = document.getElementById('forcePasswordFlag');
  if (forcePasswordFlag && forcePasswordFlag.dataset.required === '1') {
    setTimeout(function () {
      openAuthModal('force');
      if (authFeedback) {
        authFeedback.textContent = 'Por seguridad, cambia tu contraseña provisional antes de usar tu cuenta.';
        authFeedback.className = 'auth-alert is-error';
      }
    }, 120);
  }

  const resetPassPageForm = document.getElementById('resetPassPageForm');
  const resetPassPageFeedback = document.getElementById('resetPassPageFeedback');
  if (resetPassPageForm) {
    resetPassPageForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (resetPassPageFeedback) resetPassPageFeedback.className = 'auth-alert is-hidden';
      const payload = Object.fromEntries(new FormData(resetPassPageForm).entries());
      try {
        const res = await postJson(resetPassPageForm.action, payload);
        const data = res.data || {};
        if (!res.ok || !data.ok) {
          const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
          if (resetPassPageFeedback) {
            resetPassPageFeedback.textContent = firstErr || data.message || 'No se pudo restablecer la contraseña.';
            resetPassPageFeedback.className = 'auth-alert is-error';
          }
          return;
        }
        if (resetPassPageFeedback) {
          resetPassPageFeedback.textContent = data.message || '¡Contraseña restablecida!';
          resetPassPageFeedback.className = 'auth-alert is-success';
        }
        setTimeout(function () {
          window.location.href = data.redirect_url || '/mi-perfil';
        }, 650);
      } catch (err) {
        if (resetPassPageFeedback) {
          resetPassPageFeedback.textContent = 'Error de conexión al guardar la nueva contraseña.';
          resetPassPageFeedback.className = 'auth-alert is-error';
        }
      }
    });
  }

  // Verificación en tiempo real de usuario único/similar y correo único
  function bindLiveAvailability(inputId, statusId, fieldKey) {
    const input = document.getElementById(inputId);
    const statusEl = document.getElementById(statusId);
    if (!input || !statusEl) return;

    let timer = null;
    async function runCheck() {
      const val = (input.value || '').trim();
      if (!val || (fieldKey === 'username' && val.length < 3) || (fieldKey === 'email' && !val.includes('@'))) {
        statusEl.className = 'field-availability is-hidden';
        statusEl.textContent = '';
        return;
      }
      try {
        const body = {};
        body[fieldKey] = val;
        const res = await postJson('/api/auth/check-availability', body);
        const data = res.data || {};
        if (!res.ok || !data.ok) return;
        const available = fieldKey === 'username' ? data.username_available : data.email_available;
        const msg = fieldKey === 'username' ? data.username_message : data.email_message;
        if (!msg) {
          statusEl.className = 'field-availability is-hidden';
          return;
        }
        statusEl.textContent = (available ? '✓ ' : '✕ ') + msg;
        statusEl.className = 'field-availability ' + (available ? 'is-ok' : 'is-taken');
      } catch (e) {}
    }

    if (fieldKey === 'username') {
      input.addEventListener('keydown', function (e) {
        if (e.key === ' ' || e.code === 'Space' || e.keyCode === 32) {
          e.preventDefault();
          return false;
        }
      });
      input.addEventListener('beforeinput', function (e) {
        if (e.data && /\s/.test(e.data)) {
          e.preventDefault();
        }
      });
      input.addEventListener('paste', function () {
        setTimeout(function () {
          input.value = input.value.replace(/[^a-zA-Z0-9._-]/g, '');
        }, 0);
      });
    }

    input.addEventListener('input', function () {
      if (fieldKey === 'username') {
        const cleaned = input.value.replace(/[^a-zA-Z0-9._-]/g, '');
        if (input.value !== cleaned) input.value = cleaned;
      }
      clearTimeout(timer);
      timer = setTimeout(runCheck, 350);
    });
    input.addEventListener('blur', runCheck);
  }

  bindLiveAvailability('regUsername', 'regUsernameStatus', 'username');
  bindLiveAvailability('regEmail', 'regEmailStatus', 'email');
  bindLiveAvailability('chkRegUsername', 'chkRegUsernameStatus', 'username');
  bindLiveAvailability('chkRegEmail', 'chkRegEmailStatus', 'email');
  bindLiveAvailability('chkEmail', 'chkBillingEmailStatus', 'email');
  bindLiveAvailability('profEmail', 'profEmailStatus', 'email');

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
      if (profilePasswordFormWrap) profilePasswordFormWrap.classList.add('is-hidden');
      const hidden = profileEditFormWrap.classList.toggle('is-hidden');
      editProfileToggleBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    });
  }

  const changePasswordToggleBtn = document.getElementById('changePasswordToggleBtn');
  const profilePasswordFormWrap = document.getElementById('profilePasswordFormWrap');
  const profilePasswordForm = document.getElementById('profilePasswordForm');
  const profilePasswordFeedback = document.getElementById('profilePasswordFeedback');

  if (changePasswordToggleBtn && profilePasswordFormWrap) {
    changePasswordToggleBtn.addEventListener('click', function () {
      if (profileEditFormWrap) profileEditFormWrap.classList.add('is-hidden');
      const hidden = profilePasswordFormWrap.classList.toggle('is-hidden');
      changePasswordToggleBtn.setAttribute('aria-expanded', hidden ? 'false' : 'true');
    });
  }

  if (profilePasswordForm) {
    profilePasswordForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (profilePasswordFeedback) profilePasswordFeedback.className = 'contact-form-feedback is-hidden';
      const payload = Object.fromEntries(new FormData(profilePasswordForm).entries());
      try {
        const res = await postJson(profilePasswordForm.action, payload);
        const data = res.data || {};
        if (!res.ok || !data.ok) {
          const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
          if (profilePasswordFeedback) {
            profilePasswordFeedback.textContent = firstErr || data.message || 'No se pudo cambiar la contraseña.';
            profilePasswordFeedback.className = 'contact-form-feedback is-error';
          }
          return;
        }
        profilePasswordForm.reset();
        if (profilePasswordFeedback) {
          profilePasswordFeedback.textContent = data.message || '¡Contraseña actualizada!';
          profilePasswordFeedback.className = 'contact-form-feedback is-success';
        }
      } catch (err) {
        if (profilePasswordFeedback) {
          profilePasswordFeedback.textContent = 'Error de conexión al cambiar la contraseña.';
          profilePasswordFeedback.className = 'contact-form-feedback is-error';
        }
      }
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
          const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
          if (profileEditFeedback) {
            profileEditFeedback.textContent = firstErr || data.message || 'No se pudo actualizar el perfil.';
            profileEditFeedback.className = 'contact-form-feedback is-error';
          }
          return;
        }

        const prof = data.profile || {};
        const nameEl = document.getElementById('profileDisplayName');
        const emailEl = document.getElementById('profileDisplayEmail');
        const compEl = document.getElementById('profileDisplayCompany');
        const docLabelEl = document.getElementById('profileDisplayDocLabel');
        const nitEl = document.getElementById('profileDisplayNit');
        const phoneEl = document.getElementById('profileDisplayPhone');

        if (nameEl && prof.name) nameEl.textContent = prof.name;
        if (emailEl && prof.email) emailEl.textContent = prof.email;
        if (compEl) compEl.textContent = prof.razon_social || prof.name || 'Particular';
        if (docLabelEl && prof.doc_type_label) docLabelEl.textContent = 'Documento (' + prof.doc_type_label + ')';
        if (nitEl) nitEl.textContent = prof.nit_display || 'Sin registrar';
        if (phoneEl) phoneEl.textContent = prof.phone_display || 'Sin registrar';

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

  // Pestañas de Mi Perfil (Mis Recursos / Facturas y Recibos / Aportar a Comunidad)
  const profileTabBtns = document.querySelectorAll('[data-profile-tab]');
  const tabPanelRecursos = document.getElementById('tabPanelRecursos');
  const tabPanelFacturas = document.getElementById('tabPanelFacturas');
  const tabPanelAportar = document.getElementById('tabPanelAportar');
  const profileMosaicView = document.getElementById('profileMosaicView');
  const profileFolderView = document.getElementById('profileFolderView');
  const backToMosaicBtn = document.getElementById('backToMosaicBtn');
  const explorerActivePackTitle = document.getElementById('explorerActivePackTitle');

  function switchProfileTab(tabName) {
    profileTabBtns.forEach(function (btn) {
      const active = btn.dataset.profileTab === tabName;
      btn.classList.toggle('is-active', active);
      btn.classList.toggle('btn-primary', active);
      btn.classList.toggle('btn-outline', !active);
      btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    if (tabPanelRecursos) tabPanelRecursos.classList.toggle('is-hidden', tabName !== 'recursos');
    if (tabPanelFacturas) tabPanelFacturas.classList.toggle('is-hidden', tabName !== 'facturas');
    if (tabPanelAportar) tabPanelAportar.classList.toggle('is-hidden', tabName !== 'aportar');
  }

  profileTabBtns.forEach(function (btn) {
    btn.addEventListener('click', function () {
      const tab = btn.dataset.profileTab;
      switchProfileTab(tab);
      const targetPanel = tab === 'facturas' ? tabPanelFacturas : (tab === 'aportar' ? tabPanelAportar : tabPanelRecursos);
      if (targetPanel) targetPanel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
  });

  // Botón "Enviar Aporte" en /aportes-comunidad (pide login/registro si no hay sesión)
  const communityContributeBtn = document.getElementById('communityContributeBtn');
  if (communityContributeBtn) {
    communityContributeBtn.addEventListener('click', function (e) {
      if (communityContributeBtn.dataset.authenticated !== '1') {
        e.preventDefault();
        window.__postAuthRedirectUrl = communityContributeBtn.dataset.aporteUrl || '/mi-perfil?tab=aportar';
        if (authModalSubtitle) {
          authModalSubtitle.textContent = 'Inicia sesión o crea tu cuenta gratis para subir tu aporte desde Mi Perfil.';
        }
        openAuthModal('login');
      }
    });
  }

  const profileOpenLoginAportarBtn = document.getElementById('profileOpenLoginAportarBtn');
  if (profileOpenLoginAportarBtn) {
    profileOpenLoginAportarBtn.addEventListener('click', function () {
      window.__postAuthRedirectUrl = '/mi-perfil?tab=aportar';
      openAuthModal('login');
    });
  }

  // Formulario de envío de aporte comunitario desde Mi Perfil (multipart/form-data sin imagen)
  const communityUploadForm = document.getElementById('communityUploadForm');
  const contribFeedback = document.getElementById('contribFeedback');
  const contribFileInput = document.getElementById('contribFile');
  const contribFileLabel = document.getElementById('contribFileLabel');
  const contribSubmitBtn = document.getElementById('contribSubmitBtn');
  const myContributionsList = document.getElementById('myContributionsList');
  const myContributionsEmpty = document.getElementById('myContributionsEmpty');
  const userContributionsCount = document.getElementById('userContributionsCount');

  if (contribFileInput && contribFileLabel) {
    contribFileInput.addEventListener('change', function () {
      const file = contribFileInput.files && contribFileInput.files[0];
      if (!file) {
        contribFileLabel.textContent = 'Haz clic para seleccionar el archivo desde tu dispositivo';
        return;
      }
      const sizeKb = Math.max(1, Math.round(file.size / 1024));
      const sizeTxt = sizeKb >= 1024 ? (sizeKb / 1024).toFixed(2) + ' MB' : sizeKb + ' KB';
      contribFileLabel.textContent = file.name + ' (' + sizeTxt + ')';
    });
  }

  function bindDeleteContribButtons() {
    document.querySelectorAll('.js-delete-contrib').forEach(function (btn) {
      if (btn.dataset.bound === '1') return;
      btn.dataset.bound = '1';
      btn.addEventListener('click', async function () {
        const url = btn.dataset.url;
        if (!url) return;
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(url, {
          method: 'DELETE',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
          credentials: 'same-origin'
        });
        if (res.ok) {
          btn.closest('.contrib-item')?.remove();
          const remaining = document.querySelectorAll('#myContributionsList .contrib-item').length;
          if (userContributionsCount) userContributionsCount.textContent = String(remaining);
          if (myContributionsEmpty) myContributionsEmpty.classList.toggle('is-hidden', remaining > 0);
        }
      });
    });
  }
  bindDeleteContribButtons();

  if (communityUploadForm) {
    communityUploadForm.addEventListener('submit', async function (e) {
      e.preventDefault();
      if (contribFeedback) {
        contribFeedback.className = 'auth-alert is-hidden';
        contribFeedback.textContent = '';
      }
      const fd = new FormData(communityUploadForm);
      const origHtml = contribSubmitBtn ? contribSubmitBtn.innerHTML : '';
      if (contribSubmitBtn) {
        contribSubmitBtn.disabled = true;
        contribSubmitBtn.innerHTML = '<span>Enviando a revisión...</span>';
      }
      try {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const response = await fetch(communityUploadForm.action, {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
          credentials: 'same-origin',
          body: fd
        });
        const data = await response.json().catch(function () { return {}; });
        if (!response.ok || !data.ok) {
          const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
          if (contribFeedback) {
            contribFeedback.textContent = firstErr || data.message || 'Verifica los campos y el archivo.';
            contribFeedback.className = 'auth-alert is-error';
          }
          return;
        }
        if (contribFeedback) {
          contribFeedback.textContent = data.message || '¡Tu aporte fue enviado para aprobación del administrador!';
          contribFeedback.className = 'auth-alert is-success';
        }
        const c = data.contribution;
        if (c && myContributionsList) {
          const isApproved = c.status === 'aprobado';
          const statusClass = isApproved ? 'contrib-badge--approved' : (c.status === 'rechazado' ? 'contrib-badge--rejected' : 'contrib-badge--pending');
          const statusLabel = isApproved ? 'Aprobado y publicado' : (c.status === 'rechazado' ? 'Rechazado' : 'Pendiente de aprobación');
          const downloadBtnHtml = isApproved
            ? '<a href="' + escapeHtml(c.download_url) + '" class="btn btn-outline btn-sm" title="Descargar"><i data-lucide="download" aria-hidden="true"></i></a>'
            : '';
          const cardHtml =
            '<article class="contrib-item" data-contrib-id="' + escapeHtml(String(c.id)) + '">' +
              '<div class="contrib-item-main">' +
                '<div class="contrib-item-badges">' +
                  '<span class="contrib-badge">' + escapeHtml(c.area_label) + '</span>' +
                  '<span class="contrib-badge contrib-badge--fmt">' + escapeHtml(c.format_label) + '</span>' +
                  '<span class="contrib-badge ' + statusClass + '">' + statusLabel + '</span>' +
                '</div>' +
                '<strong>' + escapeHtml(c.title) + '</strong>' +
                '<small>Subido por: ' + escapeHtml(c.author_name) + ' · ' + escapeHtml(c.original_filename) + '</small>' +
              '</div>' +
              '<div class="contrib-item-actions">' +
                downloadBtnHtml +
                '<button type="button" class="btn btn-outline btn-sm js-delete-contrib" data-url="' + escapeHtml(c.destroy_url) + '" data-id="' + escapeHtml(String(c.id)) + '" title="Eliminar aporte"><i data-lucide="trash-2" aria-hidden="true"></i></button>' +
              '</div>' +
            '</article>';
          myContributionsList.insertAdjacentHTML('afterbegin', cardHtml);
          if (myContributionsEmpty) myContributionsEmpty.classList.add('is-hidden');
          if (userContributionsCount) {
            userContributionsCount.textContent = String(document.querySelectorAll('#myContributionsList .contrib-item').length);
          }
          bindDeleteContribButtons();
          refreshIcons();
        }
        communityUploadForm.reset();
        const authName = document.getElementById('profileDisplayName')?.textContent?.trim();
        const authorInput = document.getElementById('contribAuthor');
        if (authorInput && authName) authorInput.value = authName;
        if (contribFileLabel) contribFileLabel.textContent = 'Haz clic para seleccionar el archivo desde tu dispositivo';
      } catch (err) {
        if (contribFeedback) {
          contribFeedback.textContent = 'Error de conexión al publicar el aporte.';
          contribFeedback.className = 'auth-alert is-error';
        }
      } finally {
        if (contribSubmitBtn) {
          contribSubmitBtn.disabled = false;
          contribSubmitBtn.innerHTML = origHtml;
          refreshIcons();
        }
      }
    });
  }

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
    const packZipBase = folderExplorerApp.dataset.packZipBase || '/mi-perfil/descargar-pack';
    const explorerBreadcrumb = document.getElementById('explorerBreadcrumb');
    const explorerTreeSidebar = document.getElementById('explorerTreeSidebar');
    const explorerMainItems = document.getElementById('explorerMainItems');
    const explorerFolderSummary = document.getElementById('explorerFolderSummary');
    const explorerEmptySearch = document.getElementById('explorerEmptySearch');
    const explorerUpBtn = document.getElementById('explorerUpBtn');
    const explorerHomeBtn = document.getElementById('explorerHomeBtn');
    const explorerDownloadAllBtn = document.getElementById('explorerDownloadAllBtn');
    const explorerSelectAllCheckbox = document.getElementById('explorerSelectAllCheckbox');
    const explorerSelectedCount = document.getElementById('explorerSelectedCount');
    const explorerClearSelBtn = document.getElementById('explorerClearSelBtn');
    const explorerDownloadSelectedBtn = document.getElementById('explorerDownloadSelectedBtn');
    const explorerZipForm = document.getElementById('explorerZipForm');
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
    const selectedNodeIds = new Set();

    function syncSelectionUI(visibleNodes) {
      const count = selectedNodeIds.size;
      if (explorerSelectedCount) {
        explorerSelectedCount.textContent = count + (count === 1 ? ' seleccionado' : ' seleccionados');
      }
      if (explorerDownloadSelectedBtn) explorerDownloadSelectedBtn.disabled = count === 0;
      if (explorerClearSelBtn) explorerClearSelBtn.classList.toggle('is-hidden', count === 0);
      if (explorerSelectAllCheckbox && Array.isArray(visibleNodes)) {
        const visIds = visibleNodes.map(function (n) { return String(n.id); });
        const allChecked = visIds.length > 0 && visIds.every(function (id) { return selectedNodeIds.has(id); });
        explorerSelectAllCheckbox.checked = allChecked;
      }
    }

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
      selectedNodeIds.clear();
      if (explorerSearchInput) explorerSearchInput.value = '';
      if (explorerActivePackTitle) explorerActivePackTitle.textContent = pack.name;
      switchProfileTab('recursos');
      if (profileMosaicView) profileMosaicView.classList.add('is-hidden');
      if (profileFolderView) profileFolderView.classList.remove('is-hidden');
      openFolderByPath([pack]);
    };

    function parseNodeSizeBytes(node) {
      if (!node) return 0;
      if (node.type === 'file') {
        if (Number(node.size_bytes) > 0) return Number(node.size_bytes);
        const m = String(node.size || '').toUpperCase().match(/([\d.,]+)\s*(TB|GB|MB|KB|B)?/);
        if (!m) return 0;
        const n = parseFloat(m[1].replace(',', '.')) || 0;
        const u = m[2] || 'B';
        const mult = u === 'TB' ? 1099511627776 : u === 'GB' ? 1073741824 : u === 'MB' ? 1048576 : u === 'KB' ? 1024 : 1;
        return Math.round(n * mult);
      }
      if (Number(node.total_bytes) > 0) return Number(node.total_bytes);
      return (node.children || []).reduce(function (acc, c) { return acc + parseNodeSizeBytes(c); }, 0);
    }

    function formatBytesClient(bytes) {
      if (!bytes || bytes <= 0) return '';
      if (bytes < 1024) return bytes + ' B';
      if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
      if (bytes < 1073741824) return (bytes / 1048576).toFixed(2) + ' MB';
      return (bytes / 1073741824).toFixed(2) + ' GB';
    }

    function countChildrenStats(children) {
      let folders = 0;
      let files = 0;
      let bytes = 0;
      (children || []).forEach(function (c) {
        if (c.type === 'folder') folders += 1;
        else files += 1;
        bytes += parseNodeSizeBytes(c);
      });
      return { folders: folders, files: files, bytes: bytes, sizeLabel: formatBytesClient(bytes) };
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
        const sizeSuffix = stats.sizeLabel ? ' · ' + stats.sizeLabel : '';
        explorerFolderSummary.textContent = locationName + ' — ' + stats.folders + ' carpeta(s), ' + stats.files + ' archivo(s)' + sizeSuffix;
      }

      if (explorerEmptySearch) {
        explorerEmptySearch.classList.toggle('is-hidden', sorted.length > 0);
      }

      if (explorerMainItems) {
        explorerMainItems.className = 'explorer-items ' + (currentViewMode === 'list' ? 'is-list' : 'is-grid');
        const activePackSlug = getCurrentPackSlug();
        if (explorerDownloadAllBtn && activePackSlug) {
          explorerDownloadAllBtn.href = packZipBase + '/' + encodeURIComponent(activePackSlug);
        }

        explorerMainItems.innerHTML = sorted.map(function (item) {
          const isChecked = selectedNodeIds.has(String(item.id));
          const checkHtml =
            '<label class="explorer-check-pill" title="Seleccionar para descargar en ZIP">' +
              '<input type="checkbox" class="explorer-node-check" data-check-id="' + escapeHtml(item.id) + '"' + (isChecked ? ' checked' : '') + '>' +
            '</label>';

          if (item.type === 'folder') {
            const cStats = countChildrenStats(item.children || []);
            const countText = (cStats.folders ? cStats.folders + ' carp. ' : '') + (cStats.files ? cStats.files + ' arch.' : (cStats.folders ? '' : 'Vacía'));
            return (
              '<div class="explorer-node-card' + (isChecked ? ' is-checked-node' : '') + '" role="button" tabindex="0" data-folder-id="' + escapeHtml(item.id) + '">' +
                '<div class="explorer-node-top">' +
                  '<span class="explorer-node-icon is-folder"><i data-lucide="folder" aria-hidden="true"></i></span>' +
                  '<div class="explorer-node-top-right"><span class="explorer-ext-pill">CARPETA</span>' + checkHtml + '</div>' +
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
            '<div class="explorer-node-card' + (selectedFileId === item.id ? ' is-selected' : '') + (isChecked ? ' is-checked-node' : '') + '" role="button" tabindex="0" data-file-id="' + escapeHtml(item.id) + '">' +
              '<div class="explorer-node-top">' +
                '<span class="explorer-node-icon ext-' + escapeHtml(ext) + '"><i data-lucide="' + getFileIcon(ext) + '" aria-hidden="true"></i></span>' +
                '<div class="explorer-node-top-right"><span class="explorer-ext-pill">' + escapeHtml(ext.toUpperCase()) + '</span>' + checkHtml + '</div>' +
              '</div>' +
              '<div class="explorer-node-title">' + escapeHtml(item.name) + '</div>' +
              '<div class="explorer-node-meta"><span>' + escapeHtml(item.size || '1.0 MB') + '</span><span>' + escapeHtml(item.updated_at || '') + '</span></div>' +
              '<div class="explorer-node-actions">' +
                '<a href="' + dlUrl + '" class="explorer-mini-dl js-explorer-dl"><i data-lucide="download" aria-hidden="true"></i> Descargar</a>' +
              '</div>' +
            '</div>'
          );
        }).join('');

        explorerMainItems.querySelectorAll('.explorer-check-pill').forEach(function (lbl) {
          lbl.addEventListener('click', function (e) { e.stopPropagation(); });
        });
        explorerMainItems.querySelectorAll('.explorer-node-check').forEach(function (chk) {
          chk.addEventListener('change', function (e) {
            e.stopPropagation();
            const nid = String(chk.dataset.checkId || '');
            if (!nid) return;
            if (chk.checked) selectedNodeIds.add(nid);
            else selectedNodeIds.delete(nid);
            chk.closest('.explorer-node-card')?.classList.toggle('is-checked-node', chk.checked);
            syncSelectionUI(sorted);
          });
        });

        explorerMainItems.querySelectorAll('[data-folder-id]').forEach(function (card) {
          function enterFolder() {
            const targetId = card.dataset.folderId;
            const nextNode = sorted.find(function (n) { return n.id === targetId; });
            if (nextNode) {
              openFolderByPath(currentPath.concat([nextNode]));
            }
          }
          card.addEventListener('click', function (e) {
            if (e.target.closest('.explorer-check-pill')) return;
            enterFolder();
          });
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
            if (e.target.closest('.js-explorer-dl') || e.target.closest('.explorer-check-pill')) return;
            inspectFile();
          });
          card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') {
              e.preventDefault();
              inspectFile();
            }
          });
        });

        if (explorerSelectAllCheckbox) {
          explorerSelectAllCheckbox.onchange = function () {
            sorted.forEach(function (node) {
              const id = String(node.id);
              if (explorerSelectAllCheckbox.checked) selectedNodeIds.add(id);
              else selectedNodeIds.delete(id);
            });
            renderExplorer();
          };
        }

        syncSelectionUI(sorted);
      }

      refreshIcons();
    }

    if (explorerClearSelBtn) {
      explorerClearSelBtn.addEventListener('click', function () {
        selectedNodeIds.clear();
        renderExplorer();
      });
    }

    if (explorerDownloadSelectedBtn && explorerZipForm) {
      explorerDownloadSelectedBtn.addEventListener('click', function () {
        const slug = getCurrentPackSlug();
        if (!slug || selectedNodeIds.size === 0) return;

        function submitServerSelection() {
          explorerZipForm.querySelectorAll('.js-dyn-zip-input').forEach(function (n) { n.remove(); });
          const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
          const tokenInput = explorerZipForm.querySelector('input[name="_token"]');
          if (tokenInput && csrfToken) tokenInput.value = csrfToken;

          const slugInput = document.createElement('input');
          slugInput.type = 'hidden';
          slugInput.name = 'slug';
          slugInput.value = slug;
          slugInput.className = 'js-dyn-zip-input';
          explorerZipForm.appendChild(slugInput);

          selectedNodeIds.forEach(function (id) {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = 'nodes[]';
            inp.value = id;
            inp.className = 'js-dyn-zip-input';
            explorerZipForm.appendChild(inp);
          });

          explorerZipForm.submit();
        }

        if (folderExplorerApp.dataset.fastCdn === '1' && folderExplorerApp.dataset.preparePackUrl) {
          runFastCdnPackDownload({
            slug: slug,
            nodes: Array.from(selectedNodeIds),
            prepareUrl: folderExplorerApp.dataset.preparePackUrl,
            fallback: submitServerSelection
          });
          return;
        }

        submitServerSelection();
      });
    }

    if (explorerDownloadAllBtn) {
      explorerDownloadAllBtn.addEventListener('click', function (e) {
        if (folderExplorerApp.dataset.fastCdn !== '1' || !folderExplorerApp.dataset.preparePackUrl) return;
        const slug = getCurrentPackSlug();
        if (!slug) return;
        e.preventDefault();
        const fallbackHref = explorerDownloadAllBtn.href;
        runFastCdnPackDownload({
          slug: slug,
          nodes: null,
          prepareUrl: folderExplorerApp.dataset.preparePackUrl,
          fallback: function () { window.location.assign(fallbackHref); }
        });
      });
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

    document.querySelectorAll('.js-fast-pack-dl').forEach(function (link) {
      link.addEventListener('click', function (e) {
        if (link.dataset.fastCdn !== '1' || !link.dataset.preparePackUrl) return;
        const slug = link.dataset.slug;
        if (!slug) return;
        e.preventDefault();
        const fallbackHref = link.href;
        runFastCdnPackDownload({
          slug: slug,
          nodes: null,
          prepareUrl: link.dataset.preparePackUrl,
          fallback: function () { window.location.assign(fallbackHref); }
        });
      });
    });

    renderExplorer();
  }

  function ensureFastDlProgressToast() {
    let box = document.getElementById('pachaFastDlToast');
    if (box) return box;
    box = document.createElement('div');
    box.id = 'pachaFastDlToast';
    box.className = 'pack-dl-progress-toast is-hidden';
    box.innerHTML =
      '<div class="pack-dl-progress-head">' +
        '<span id="pachaFastDlTitle">Preparando descarga rápida...</span>' +
        '<span id="pachaFastDlPct">0%</span>' +
      '</div>' +
      '<div class="pack-dl-progress-track"><div class="pack-dl-progress-fill" id="pachaFastDlBar"></div></div>' +
      '<div class="pack-dl-progress-sub" id="pachaFastDlSub">Conectando a red de alta velocidad...</div>';
    document.body.appendChild(box);
    return box;
  }

  function formatFastDlBytes(bytes) {
    if (!bytes || bytes <= 0) return '0 B';
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
    if (bytes < 1073741824) return (bytes / 1048576).toFixed(1) + ' MB';
    return (bytes / 1073741824).toFixed(2) + ' GB';
  }

  async function runFastCdnPackDownload(opts) {
    const toast = ensureFastDlProgressToast();
    const titleEl = document.getElementById('pachaFastDlTitle');
    const pctEl = document.getElementById('pachaFastDlPct');
    const barEl = document.getElementById('pachaFastDlBar');
    const subEl = document.getElementById('pachaFastDlSub');

    toast.classList.remove('is-hidden');
    if (titleEl) titleEl.textContent = 'Preparando descarga rápida...';
    if (pctEl) pctEl.textContent = '0%';
    if (barEl) barEl.style.width = '0%';
    if (subEl) subEl.textContent = 'Generando enlaces seguros de alta velocidad...';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    try {
      const prepRes = await fetch(opts.prepareUrl, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrfToken
        },
        body: JSON.stringify({
          slug: opts.slug,
          nodes: opts.nodes || null
        })
      });
      const prepData = await prepRes.json();

      if (!prepRes.ok || !prepData.ok || prepData.mode === 'server') {
        toast.classList.add('is-hidden');
        if (typeof opts.fallback === 'function') opts.fallback();
        return;
      }

      if (prepData.mode === 'direct_archive' && prepData.single_archive_url) {
        toast.classList.add('is-hidden');
        window.location.assign(prepData.single_archive_url);
        return;
      }

      const entries = Array.isArray(prepData.entries) ? prepData.entries : [];
      if (!entries.length) {
        toast.classList.add('is-hidden');
        if (typeof opts.fallback === 'function') opts.fallback();
        return;
      }

      const { downloadZip } = await import('https://cdn.jsdelivr.net/npm/client-zip@2.4.5/index.js');

      const totalBytes = Math.max(0, Number(prepData.total_bytes || 0));
      let writableStream = null;

      if (typeof window.showSaveFilePicker === 'function' && totalBytes > 250 * 1024 * 1024) {
        try {
          const handle = await window.showSaveFilePicker({
            suggestedName: prepData.zip_filename || (opts.slug + '.zip'),
            types: [{ description: 'Archivo ZIP', accept: { 'application/zip': ['.zip'] } }]
          });
          writableStream = await handle.createWritable();
        } catch (pickerErr) {
          if (pickerErr && pickerErr.name === 'AbortError') {
            toast.classList.add('is-hidden');
            return;
          }
          writableStream = null;
        }
      }

      if (!writableStream && totalBytes > 600 * 1024 * 1024) {
        toast.classList.add('is-hidden');
        if (typeof opts.fallback === 'function') opts.fallback();
        return;
      }

      let downloadedBytes = 0;
      const startedAt = Date.now();
      let lastUiUpdateAt = 0;
      if (titleEl) titleEl.textContent = 'Descargando ' + (prepData.zip_filename || 'pack.zip');

      function updateProgressUi(force) {
        const now = Date.now();
        if (!force && (now - lastUiUpdateAt) < 90) return;
        lastUiUpdateAt = now;
        const elapsedSec = Math.max(0.2, (now - startedAt) / 1000);
        const speedBytesPerSec = downloadedBytes / elapsedSec;
        const pct = totalBytes > 0 ? Math.min(99, Math.round((downloadedBytes / totalBytes) * 100)) : 0;
        if (pctEl) pctEl.textContent = totalBytes > 0 ? (pct + '%') : formatFastDlBytes(downloadedBytes);
        if (barEl) barEl.style.width = totalBytes > 0 ? (pct + '%') : '35%';
        if (subEl) {
          subEl.textContent = formatFastDlBytes(downloadedBytes) +
            (totalBytes > 0 ? (' / ' + formatFastDlBytes(totalBytes)) : '') +
            ' · ' + formatFastDlBytes(Math.round(speedBytesPerSec)) + '/s';
        }
      }

      const MAX_CONCURRENT_FETCHES = 16;
      const MAX_BUFFERED_BYTES = 48 * 1024 * 1024;
      const SMALL_FILE_THRESHOLD = 4 * 1024 * 1024;
      const MAX_LOOKAHEAD = 32;

      const slots = new Array(entries.length).fill(null);
      let nextIndexToYield = 0;
      let inFlightFetches = 0;
      let bufferedBytes = 0;
      let waiters = [];

      function notifyWaiters() {
        if (!waiters.length) return;
        const pending = waiters;
        waiters = [];
        for (let k = 0; k < pending.length; k++) {
          pending[k]();
        }
      }

      async function fetchWithRetry(url, retries) {
        let lastErr = null;
        for (let attempt = 0; attempt <= retries; attempt++) {
          try {
            const res = await fetch(url, { mode: 'cors', credentials: 'omit' });
            if (!res.ok || !res.body) {
              throw new Error('HTTP ' + res.status);
            }
            return res;
          } catch (err) {
            lastErr = err;
            if (attempt < retries) {
              await new Promise(function (resolve) { setTimeout(resolve, 250 * (attempt + 1)); });
            }
          }
        }
        throw lastErr || new Error('Error de red al descargar archivo');
      }

      async function readResponseIntoUint8Array(res) {
        const reader = res.body.getReader();
        const chunks = [];
        let total = 0;
        while (true) {
          const { done, value } = await reader.read();
          if (done) break;
          if (value && value.byteLength) {
            chunks.push(value);
            total += value.byteLength;
            downloadedBytes += value.byteLength;
            updateProgressUi(false);
          }
        }
        const merged = new Uint8Array(total);
        let offset = 0;
        for (let c = 0; c < chunks.length; c++) {
          merged.set(chunks[c], offset);
          offset += chunks[c].byteLength;
        }
        return merged;
      }

      function schedulePrefetch() {
        const limit = Math.min(entries.length, nextIndexToYield + MAX_LOOKAHEAD);
        for (let idx = nextIndexToYield; idx < limit; idx++) {
          if (inFlightFetches >= MAX_CONCURRENT_FETCHES) break;
          if (slots[idx]) continue;

          const item = entries[idx];
          if (!item.url) {
            const textBody = String(item.text_content || '');
            slots[idx] = {
              bufferedSize: 0,
              promise: Promise.resolve({ name: item.path, input: textBody, byteSize: textBody.length, isText: true, bufferedSize: 0 })
            };
            continue;
          }

          const knownSize = Number(item.size_bytes || 0);
          const isSmall = knownSize > 0 && knownSize <= SMALL_FILE_THRESHOLD;
          const streamAheadLimit = knownSize > 0 ? (nextIndexToYield + 2) : (nextIndexToYield + 6);

          if (!isSmall && idx > streamAheadLimit) {
            continue;
          }

          if (isSmall && idx > nextIndexToYield + 1 && (bufferedBytes + knownSize) > MAX_BUFFERED_BYTES) {
            continue;
          }

          inFlightFetches++;
          if (isSmall) {
            bufferedBytes += knownSize;
          }

          const slot = { bufferedSize: isSmall ? knownSize : 0, promise: null };
          slot.promise = (async function () {
            if (isSmall) {
              try {
                const fileRes = await fetchWithRetry(item.url, 2);
                const bytes = await readResponseIntoUint8Array(fileRes);
                return { name: item.path, input: bytes, bufferedSize: slot.bufferedSize };
              } finally {
                inFlightFetches = Math.max(0, inFlightFetches - 1);
                notifyWaiters();
                schedulePrefetch();
              }
            }

            let released = false;
            function releaseStreamSlot() {
              if (released) return;
              released = true;
              inFlightFetches = Math.max(0, inFlightFetches - 1);
              notifyWaiters();
              schedulePrefetch();
            }

            try {
              const fileRes = await fetchWithRetry(item.url, 2);
              const reader = fileRes.body.getReader();
              const trackedStream = new ReadableStream({
                async pull(controller) {
                  try {
                    const { done, value } = await reader.read();
                    if (done) {
                      releaseStreamSlot();
                      controller.close();
                      return;
                    }
                    if (value) {
                      downloadedBytes += value.byteLength;
                      updateProgressUi(false);
                      controller.enqueue(value);
                    }
                  } catch (streamErr) {
                    releaseStreamSlot();
                    controller.error(streamErr);
                  }
                },
                cancel() {
                  releaseStreamSlot();
                  reader.cancel().catch(function () {});
                }
              });

              return { name: item.path, input: trackedStream, bufferedSize: 0 };
            } catch (fetchErr) {
              releaseStreamSlot();
              throw fetchErr;
            }
          })();

          slots[idx] = slot;
        }
      }

      async function* zipSourceGenerator() {
        schedulePrefetch();
        for (let i = 0; i < entries.length; i++) {
          nextIndexToYield = i;
          schedulePrefetch();
          while (!slots[i]) {
            await new Promise(function (resolve) { waiters.push(resolve); });
            schedulePrefetch();
          }
          const resolved = await slots[i].promise;
          slots[i] = null;
          if (resolved.isText) {
            downloadedBytes += resolved.byteSize;
            updateProgressUi(false);
          }
          if (resolved.bufferedSize > 0) {
            bufferedBytes = Math.max(0, bufferedBytes - resolved.bufferedSize);
          }
          schedulePrefetch();
          yield { name: resolved.name, input: resolved.input };
        }
        updateProgressUi(true);
      }

      const zipResponse = downloadZip(zipSourceGenerator());

      if (writableStream) {
        await zipResponse.body.pipeTo(writableStream);
      } else {
        const blob = await zipResponse.blob();
        const blobUrl = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = blobUrl;
        a.download = prepData.zip_filename || (opts.slug + '.zip');
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(blobUrl); }, 10000);
      }

      if (pctEl) pctEl.textContent = '100%';
      if (barEl) barEl.style.width = '100%';
      if (titleEl) titleEl.textContent = '¡Descarga completada!';
      setTimeout(function () { toast.classList.add('is-hidden'); }, 2200);
    } catch (err) {
      toast.classList.add('is-hidden');
      if (typeof opts.fallback === 'function') {
        opts.fallback();
      }
    }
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

  // 14. CHECKOUT PAGE + AUTH INLINE + LIBÉLULA QR SIMPLE / PASARELA
  const checkoutWorkspace = document.getElementById('checkoutWorkspace');
  if (checkoutWorkspace) {
    const chkEmptyState = document.getElementById('checkoutEmptyState');
    const chkMainGrid = document.getElementById('checkoutMainGrid');
    const chkCartItemsEl = document.getElementById('chkCartItems');
    const chkItemsCountBadge = document.getElementById('chkItemsCountBadge');
    const chkSubtotalDisplay = document.getElementById('chkSubtotalDisplay');
    const chkDiscountRow = document.getElementById('chkDiscountRow');
    const chkDiscountLabel = document.getElementById('chkDiscountLabel');
    const chkDiscountAmount = document.getElementById('chkDiscountAmount');
    const chkTotalDisplay = document.getElementById('chkTotalDisplay');
    const chkCouponForm = document.getElementById('chkCouponForm');
    const chkCouponInput = document.getElementById('chkCouponInput');
    const chkCouponFeedback = document.getElementById('chkCouponFeedback');

    const chkLoggedInBox = document.getElementById('chkLoggedInBox');
    const chkGuestAuthBox = document.getElementById('chkGuestAuthBox');
    const chkAccountBadge = document.getElementById('chkAccountBadge');
    const chkUserAvatar = document.getElementById('chkUserAvatar');
    const chkUserNameDisplay = document.getElementById('chkUserNameDisplay');
    const chkUserEmailDisplay = document.getElementById('chkUserEmailDisplay');
    const chkSwitchAccountBtn = document.getElementById('chkSwitchAccountBtn');

    const chkOpenLoginModalBtn = document.getElementById('chkOpenLoginModalBtn');
    const chkOpenRegisterModalBtn = document.getElementById('chkOpenRegisterModalBtn');

    const chkGeneratePayBtn = document.getElementById('chkGeneratePayBtn');
    const chkPayFeedback = document.getElementById('chkPayFeedback');
    const chkPaymentResultBox = document.getElementById('chkPaymentResultBox');
    const chkPaymentGrid = document.getElementById('chkPaymentGrid');
    const chkQrStatusBar = document.getElementById('chkQrStatusBar');
    const chkQrStatusText = document.getElementById('chkQrStatusText');
    const chkQrImageWrap = document.getElementById('chkQrImageWrap');
    const chkQrImage = document.getElementById('chkQrImage');
    const chkDownloadQrBtn = document.getElementById('chkDownloadQrBtn');
    const chkSummaryHeroTotal = document.getElementById('chkSummaryHeroTotal');
    const chkHeroCurrencyTag = document.getElementById('chkHeroCurrencyTag');
    const chkGrandCurrencyTag = document.getElementById('chkGrandCurrencyTag');
    const chkMethodQrBtn = document.getElementById('chkMethodQrBtn');
    const chkMethodCardBtn = document.getElementById('chkMethodCardBtn');
    const chkMethodPaypalBtn = document.getElementById('chkMethodPaypalBtn');
    const chkUsdCardNotice = document.getElementById('chkUsdCardNotice');
    const chkGeneratePayBtnIcon = document.getElementById('chkGeneratePayBtnIcon');
    const chkGeneratePayBtnLabel = document.getElementById('chkGeneratePayBtnLabel');
    const chkPayPalContainer = document.getElementById('chkPayPalContainer');
    const chkPayPalUsdAmount = document.getElementById('chkPayPalUsdAmount');
    const chkPayPalBtnWrap = document.getElementById('paypal-button-container');
    const chkPayPalLoadingNote = document.getElementById('chkPayPalLoadingNote');
    const paypalEnabled = checkoutWorkspace.dataset.paypalEnabled === '1';
    const paypalClientId = (checkoutWorkspace.dataset.paypalClientId || '').trim();
    let paypalButtonsRendered = false;
    let paypalSdkLoading = false;
    const chkCardGatewayWrap = document.getElementById('chkCardGatewayWrap');
    const chkCardSummaryChargeBadge = document.getElementById('chkCardSummaryChargeBadge');
    const chkOpenCardModalBtn = document.getElementById('chkOpenCardModalBtn');
    const chkCardModal = document.getElementById('chkCardModal');
    const chkCardModalBackdrop = document.getElementById('chkCardModalBackdrop');
    const chkCardModalClose = document.getElementById('chkCardModalClose');
    const chkModalVerifyBtn = document.getElementById('chkModalVerifyBtn');
    const chkCardModalOrderBadge = document.getElementById('chkCardModalOrderBadge');
    const chkCardChargeBadge = document.getElementById('chkCardChargeBadge');
    const chkCardPasarelaIframe = document.getElementById('chkCardPasarelaIframe');
    let lastCheckoutCurr = getCurrency();
    let chkSelectedPayMethod = lastCheckoutCurr === 'USD' ? 'tarjeta' : 'qr';
    const chkStepper1 = document.getElementById('chkStepper1');
    const chkStepper2 = document.getElementById('chkStepper2');
    const chkStepper3 = document.getElementById('chkStepper3');
    const chkAccountCard = document.getElementById('chkAccountCard');
    const chkOrderIdentificador = document.getElementById('chkOrderIdentificador');
    const chkCodigoRecaudacion = document.getElementById('chkCodigoRecaudacion');
    const chkGeneratedTotal = document.getElementById('chkGeneratedTotal');
    const chkLibelulaPayLink = document.getElementById('chkLibelulaPayLink');
    const chkVerifyPaymentBtn = document.getElementById('chkVerifyPaymentBtn');

    let chkActiveOrderId = null;
    let chkActiveIdentificador = null;
    let chkPollTimer = null;

    function updateCsrfMeta(token) {
      if (!token) return;
      const meta = document.querySelector('meta[name="csrf-token"]');
      if (meta) meta.setAttribute('content', token);
    }

    function openCheckoutAuthModal(mode) {
      window.__postAuthRedirectUrl = window.location.href;
      if (typeof openAuthModal === 'function') {
        openAuthModal(mode || 'login');
      }
    }

    function applyCheckoutUserState(user) {
      checkoutWorkspace.dataset.authenticated = user ? '1' : '0';
      if (chkLoggedInBox) chkLoggedInBox.classList.toggle('is-hidden', !user);
      if (chkGuestAuthBox) chkGuestAuthBox.classList.toggle('is-hidden', !!user);
      if (chkAccountBadge) {
        chkAccountBadge.classList.toggle('is-done', !!user);
        chkAccountBadge.textContent = user ? 'Sesión activa' : 'Requerido';
      }
      if (chkAccountCard) chkAccountCard.classList.toggle('is-compact-done', !!user);
      if (chkStepper1) {
        chkStepper1.classList.toggle('is-done', !!user);
        chkStepper1.classList.toggle('is-active', !user);
        const s1Note = chkStepper1.querySelector('small');
        if (s1Note) s1Note.textContent = user ? 'Sesión activa' : 'Inicia sesión';
      }
      if (chkStepper2) {
        chkStepper2.classList.toggle('is-active', !!user);
      }
      if (user) {
        const initials = String(user.name || 'RP').trim().split(/\s+/).slice(0, 2).map(w => w.charAt(0).toUpperCase()).join('') || 'RP';
        if (chkUserAvatar) chkUserAvatar.textContent = initials;
        if (chkUserNameDisplay) chkUserNameDisplay.textContent = user.name || '';
        if (chkUserEmailDisplay) chkUserEmailDisplay.textContent = user.email || '';

        const parts = String(user.name || '').trim().split(/\s+/);
        const fEl = document.getElementById('chkFirstName');
        const lEl = document.getElementById('chkLastName');
        const eEl = document.getElementById('chkEmail');
        const pEl = document.getElementById('chkPhone');

        if (fEl && !fEl.value) fEl.value = user.first_name || parts[0] || '';
        if (lEl && !lEl.value) lEl.value = user.last_name || parts.slice(1).join(' ') || '';
        if (eEl && !eEl.value) eEl.value = user.email || '';
        if (pEl && !pEl.value && user.phone) pEl.value = user.phone;

        if (typeof updateHeaderAuthState === 'function') {
          updateHeaderAuthState(user);
        }
      }
    }

    window.renderCheckoutSummary = function () {
      const items = getCart();
      const hasItems = items.length > 0;
      if (chkEmptyState) chkEmptyState.classList.toggle('is-hidden', hasItems);
      if (chkMainGrid) chkMainGrid.classList.toggle('is-hidden', !hasItems);
      if (!hasItems) return;

      const curr = getCurrency();
      const coupon = getCoupon();
      let subtotal = 0;

      if (chkCartItemsEl) {
        chkCartItemsEl.innerHTML = items.map(function (item) {
          subtotal += Number(item.price || 0);
          return '<div class="checkout-item-card">' +
            '<div class="checkout-item-thumb">' +
              '<img src="' + escapeHtml(item.img) + '" alt="' + escapeHtml(item.title) + '">' +
            '</div>' +
            '<div class="checkout-item-info">' +
              '<strong>' + escapeHtml(item.title) + '</strong>' +
              '<div class="checkout-item-meta">' +
                (item.category ? '<span class="checkout-item-cat">' + escapeHtml(item.category) + '</span>' : '') +
                '<span class="checkout-item-price">' + formatMoney(item.price, curr) + '</span>' +
              '</div>' +
            '</div>' +
            '<button type="button" class="coupon-remove-btn js-chk-remove" data-slug="' + escapeHtml(item.slug) + '" title="Quitar">' +
              '<i data-lucide="x" aria-hidden="true"></i>' +
            '</button>' +
          '</div>';
        }).join('');

        chkCartItemsEl.querySelectorAll('.js-chk-remove').forEach(function (btn) {
          btn.addEventListener('click', function () {
            const slug = btn.dataset.slug;
            saveCart(getCart().filter(function (i) { return i.slug !== slug; }));
          });
        });
      }

      if (chkItemsCountBadge) {
        chkItemsCountBadge.textContent = items.length + (items.length === 1 ? ' pack' : ' packs');
      }

      const pct = coupon && coupon.percent ? Number(coupon.percent) : 0;
      const disc = subtotal * (pct / 100);
      const total = Math.max(0, subtotal - disc);

      if (chkSubtotalDisplay) chkSubtotalDisplay.textContent = formatMoney(subtotal, curr);
      if (chkDiscountRow) {
        chkDiscountRow.classList.toggle('is-hidden', !(pct > 0));
        if (chkDiscountLabel) chkDiscountLabel.textContent = 'Cupón ' + (coupon ? coupon.code : '') + ' (-' + pct + '%)';
        if (chkDiscountAmount) chkDiscountAmount.textContent = '- ' + formatMoney(disc, curr);
      }
      const formattedTotal = formatMoney(total, curr);
      if (chkTotalDisplay) chkTotalDisplay.textContent = formattedTotal;
      if (chkSummaryHeroTotal) chkSummaryHeroTotal.textContent = formattedTotal;
      if (chkHeroCurrencyTag) chkHeroCurrencyTag.textContent = 'Total (' + curr + ')';
      if (chkGrandCurrencyTag) chkGrandCurrencyTag.textContent = 'Total a Pagar (' + curr + ')';
      if (chkCouponInput && coupon && !chkCouponInput.value) chkCouponInput.value = coupon.code || '';

      syncCheckoutPaymentMethodByCurrency(curr);
      refreshIcons();
    };

    function computeCheckoutUsdTotal() {
      const items = getCart();
      const coupon = getCoupon();
      let usdSub = 0;
      items.forEach(function (it) {
        usdSub += Math.round((Number(it.price || 0) / USD_RATE) * 100) / 100;
      });
      const pct = coupon && coupon.percent ? Number(coupon.percent) : 0;
      const usdDisc = pct > 0 ? Math.round((usdSub * (pct / 100)) * 100) / 100 : 0;
      return Math.max(0.01, Math.round((usdSub - usdDisc) * 100) / 100);
    }

    function ensurePayPalButtonsRendered() {
      if (!paypalEnabled || !paypalClientId || !chkPayPalBtnWrap) return;
      if (paypalButtonsRendered) return;

      function renderBtns() {
        if (!window.paypal || typeof window.paypal.Buttons !== 'function' || paypalButtonsRendered) return;
        paypalButtonsRendered = true;
        if (chkPayPalLoadingNote) chkPayPalLoadingNote.classList.add('is-hidden');
        let paypalHandledErr = '';

        window.paypal.Buttons({
          style: { layout: 'vertical', color: 'gold', shape: 'pill', label: 'paypal' },
          createOrder: async function () {
            paypalHandledErr = '';
            const items = getCart();
            if (!items.length) {
              paypalHandledErr = 'Tu carrito está vacío.';
              if (chkPayFeedback) {
                chkPayFeedback.textContent = paypalHandledErr;
                chkPayFeedback.className = 'auth-alert is-error';
              }
              throw new Error(paypalHandledErr);
            }

            if (checkoutWorkspace.dataset.authenticated !== '1') {
              paypalHandledErr = 'Inicia sesión o crea tu cuenta en el Paso 1 para pagar con PayPal.';
              if (chkPayFeedback) {
                chkPayFeedback.textContent = paypalHandledErr;
                chkPayFeedback.className = 'auth-alert is-error';
              }
              openCheckoutAuthModal('login');
              throw new Error(paypalHandledErr);
            }

            if (chkPayFeedback) {
              chkPayFeedback.className = 'auth-alert is-hidden';
              chkPayFeedback.textContent = '';
            }

            const payload = {
              nombre_cliente: (document.getElementById('chkFirstName')?.value || '').trim(),
              apellido_cliente: (document.getElementById('chkLastName')?.value || '').trim(),
              email_cliente: (document.getElementById('chkEmail')?.value || '').trim(),
              telefono: (document.getElementById('chkPhone')?.value || '').trim(),
              coupon_code: (getCoupon() || {}).code || '',
              items: items.map(function (i) { return { slug: i.slug }; })
            };

            const res = await postJson(checkoutWorkspace.dataset.paypalCreateUrl || '/api/checkout/paypal/create-order', payload);
            const data = res.data || {};
            if (!res.ok || !data.ok || !data.paypal_order_id) {
              let errMsg = data.message || ('Error del servidor (HTTP ' + res.status + ').');
              if (res.status === 419) {
                errMsg = 'Tu sesión expiró (CSRF). Recarga la página e intenta nuevamente.';
              } else if (data.errors) {
                const first = Object.values(data.errors)[0];
                if (Array.isArray(first) && first[0]) errMsg = first[0];
              }
              paypalHandledErr = errMsg;
              if (chkPayFeedback) {
                chkPayFeedback.textContent = errMsg;
                chkPayFeedback.className = 'auth-alert is-error';
              }
              throw new Error(errMsg);
            }

            chkActiveOrderId = data.order_id;
            chkActiveIdentificador = data.identificador;
            return data.paypal_order_id;
          },
          onApprove: async function (ppData) {
            paypalHandledErr = '';
            if (chkPayFeedback) {
              chkPayFeedback.textContent = 'Confirmando pago con PayPal...';
              chkPayFeedback.className = 'auth-alert is-success';
            }
            const res = await postJson(checkoutWorkspace.dataset.paypalCaptureUrl || '/api/checkout/paypal/capture-order', {
              order_id: chkActiveOrderId,
              paypal_order_id: ppData.orderID
            });
            const data = res.data || {};
            if (!res.ok || !data.paid) {
              paypalHandledErr = data.message || ('No se pudo capturar el pago en PayPal (HTTP ' + res.status + ').');
              if (chkPayFeedback) {
                chkPayFeedback.textContent = paypalHandledErr;
                chkPayFeedback.className = 'auth-alert is-error';
              }
              return;
            }
            saveCart([]);
            saveCoupon(null);
            const perfilUrl = data.redirect_url || checkoutWorkspace.dataset.perfilUrl || '/mi-perfil';
            if (window.Swal) {
              Swal.fire({
                icon: 'success',
                title: '¡Pago Confirmado!',
                text: data.message || 'Tus recursos ya están disponibles en Mi Perfil.',
                confirmButtonColor: '#05b66c',
                confirmButtonText: 'Ir a Mis Descargas'
              }).then(function () {
                window.location.href = perfilUrl;
              });
            } else {
              window.location.href = perfilUrl;
            }
          },
          onError: function (err) {
            const detail = paypalHandledErr || (err && err.message ? String(err.message) : '');
            if (chkPayFeedback) {
              chkPayFeedback.textContent = detail || 'PayPal no pudo completar el cobro. Verifica tus datos o intenta nuevamente.';
              chkPayFeedback.className = 'auth-alert is-error';
            }
          }
        }).render('#paypal-button-container');
      }

      if (window.paypal && typeof window.paypal.Buttons === 'function') {
        renderBtns();
        return;
      }

      if (paypalSdkLoading) return;
      paypalSdkLoading = true;
      if (chkPayPalLoadingNote) chkPayPalLoadingNote.classList.remove('is-hidden');

      const s = document.createElement('script');
      s.src = 'https://www.paypal.com/sdk/js?client-id=' + encodeURIComponent(paypalClientId) + '&currency=USD&intent=capture';
      s.async = true;
      s.onload = function () {
        paypalSdkLoading = false;
        renderBtns();
      };
      s.onerror = function () {
        paypalSdkLoading = false;
        if (chkPayPalLoadingNote) {
          chkPayPalLoadingNote.textContent = 'No se pudo cargar el SDK de PayPal. Verifica tu conexión o el Client ID en PachaDash.';
        }
      };
      document.head.appendChild(s);
    }

    function syncCheckoutPaymentMethodByCurrency(currOverride) {
      const curr = currOverride || getCurrency();
      const isUsd = curr === 'USD';
      if (isUsd && chkSelectedPayMethod === 'qr') {
        chkSelectedPayMethod = 'tarjeta';
      } else if (lastCheckoutCurr === 'USD' && curr === 'BOB' && chkSelectedPayMethod === 'tarjeta') {
        chkSelectedPayMethod = 'qr';
      }
      if (!paypalEnabled && chkSelectedPayMethod === 'paypal') {
        chkSelectedPayMethod = isUsd ? 'tarjeta' : 'qr';
      }
      lastCheckoutCurr = curr;
      if (chkMethodQrBtn) {
        chkMethodQrBtn.disabled = isUsd;
        chkMethodQrBtn.classList.toggle('is-active', !isUsd && chkSelectedPayMethod === 'qr');
        chkMethodQrBtn.setAttribute('aria-pressed', (!isUsd && chkSelectedPayMethod === 'qr') ? 'true' : 'false');
      }
      if (chkMethodCardBtn) {
        chkMethodCardBtn.classList.toggle('is-active', chkSelectedPayMethod === 'tarjeta');
        chkMethodCardBtn.setAttribute('aria-pressed', chkSelectedPayMethod === 'tarjeta' ? 'true' : 'false');
      }
      if (chkMethodPaypalBtn) {
        chkMethodPaypalBtn.classList.toggle('is-active', chkSelectedPayMethod === 'paypal');
        chkMethodPaypalBtn.setAttribute('aria-pressed', chkSelectedPayMethod === 'paypal' ? 'true' : 'false');
      }
      const isPaypal = chkSelectedPayMethod === 'paypal';
      if (chkUsdCardNotice) {
        chkUsdCardNotice.classList.toggle('is-hidden', !isUsd || isPaypal);
      }
      if (chkGeneratePayBtn) {
        chkGeneratePayBtn.classList.toggle('is-hidden', isPaypal);
      }
      if (chkPayPalContainer) {
        chkPayPalContainer.classList.toggle('is-hidden', !isPaypal);
        if (chkPayPalUsdAmount) {
          chkPayPalUsdAmount.textContent = '$us ' + computeCheckoutUsdTotal().toFixed(2) + ' USD';
        }
        if (isPaypal) {
          ensurePayPalButtonsRendered();
        }
      }
      if (chkGeneratePayBtnIcon) {
        chkGeneratePayBtnIcon.innerHTML = chkSelectedPayMethod === 'tarjeta'
          ? '<i data-lucide="credit-card" aria-hidden="true"></i>'
          : '<i data-lucide="qr-code" aria-hidden="true"></i>';
      }
      if (chkGeneratePayBtnLabel) {
        chkGeneratePayBtnLabel.textContent = chkSelectedPayMethod === 'tarjeta'
          ? 'Pagar con Tarjeta'
          : 'Generar QR';
      }
      refreshIcons();
    }

    function openChkCardModal() {
      if (!chkCardModal) return;
      chkCardModal.classList.remove('is-hidden');
      chkCardModal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('menu-open');
      refreshIcons();
    }

    function closeChkCardModal() {
      if (!chkCardModal) return;
      chkCardModal.classList.add('is-hidden');
      chkCardModal.setAttribute('aria-hidden', 'true');
      document.body.classList.remove('menu-open');
    }

    if (chkOpenCardModalBtn) {
      chkOpenCardModalBtn.addEventListener('click', openChkCardModal);
    }
    if (chkCardModalBackdrop) {
      chkCardModalBackdrop.addEventListener('click', closeChkCardModal);
    }
    if (chkCardModalClose) {
      chkCardModalClose.addEventListener('click', closeChkCardModal);
    }
    if (chkModalVerifyBtn) {
      chkModalVerifyBtn.addEventListener('click', function () {
        verifyCheckoutPayment(true);
      });
    }
    window.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && chkCardModal && !chkCardModal.classList.contains('is-hidden')) {
        closeChkCardModal();
      }
    });

    if (chkMethodQrBtn) {
      chkMethodQrBtn.addEventListener('click', function () {
        if (getCurrency() === 'USD') return;
        chkSelectedPayMethod = 'qr';
        syncCheckoutPaymentMethodByCurrency('BOB');
      });
    }
    if (chkMethodCardBtn) {
      chkMethodCardBtn.addEventListener('click', function () {
        chkSelectedPayMethod = 'tarjeta';
        syncCheckoutPaymentMethodByCurrency();
      });
    }
    if (chkMethodPaypalBtn) {
      chkMethodPaypalBtn.addEventListener('click', function () {
        chkSelectedPayMethod = 'paypal';
        syncCheckoutPaymentMethodByCurrency();
      });
    }

    if (chkOpenLoginModalBtn) {
      chkOpenLoginModalBtn.addEventListener('click', function () {
        openCheckoutAuthModal('login');
      });
    }

    if (chkOpenRegisterModalBtn) {
      chkOpenRegisterModalBtn.addEventListener('click', function () {
        openCheckoutAuthModal('register');
      });
    }

    if (chkSwitchAccountBtn) {
      chkSwitchAccountBtn.addEventListener('click', async function () {
        const res = await postJson(document.body.dataset.logoutUrl || '/api/auth/logout', {});
        updateCsrfMeta(res.data && res.data.csrf_token);
        applyCheckoutUserState(null);
        openCheckoutAuthModal('login');
      });
    }

    if (checkoutWorkspace.dataset.authenticated !== '1' && getCart().length > 0) {
      setTimeout(function () {
        openCheckoutAuthModal('login');
      }, 150);
    }

    if (chkCouponForm) {
      chkCouponForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const code = (chkCouponInput ? chkCouponInput.value : '').trim().toUpperCase();
        if (!code) return;
        const result = await postJson(document.body.dataset.couponUrl || '/api/cupon/validar', { code: code });
        if (!result.ok || !result.data.ok) {
          saveCoupon(null);
          if (chkCouponFeedback) {
            chkCouponFeedback.textContent = result.data.message || 'Código inválido.';
            chkCouponFeedback.className = 'coupon-feedback is-error';
          }
          return;
        }
        saveCoupon({ code: result.data.code, percent: result.data.percent, label: result.data.label });
        if (chkCouponFeedback) {
          chkCouponFeedback.textContent = '¡Cupón ' + result.data.code + ' aplicado!';
          chkCouponFeedback.className = 'coupon-feedback is-success';
        }
      });
    }

    async function verifyCheckoutPayment(manualClick) {
      if (!chkActiveIdentificador && !chkActiveOrderId) return;
      try {
        const res = await postJson(checkoutWorkspace.dataset.verifyUrl || '/api/checkout/libelula/verificar', {
          order_id: chkActiveOrderId,
          identificador: chkActiveIdentificador
        });
        if (res.ok && res.data && res.data.paid) {
          if (chkPollTimer) {
            clearInterval(chkPollTimer);
            chkPollTimer = null;
          }
          closeChkCardModal();
          saveCart([]);
          saveCoupon(null);
          if (chkQrStatusBar) chkQrStatusBar.classList.add('is-paid');
          if (chkQrStatusText) chkQrStatusText.textContent = '✓ ¡Pago confirmado! Redirigiendo a Mi Perfil para descargar...';
          const perfilUrl = res.data.redirect_url || checkoutWorkspace.dataset.perfilUrl || '/mi-perfil';

          if (window.Swal) {
            Swal.fire({
              icon: 'success',
              title: '¡Pago Confirmado!',
              text: res.data.message || 'Tus recursos ya están habilitados en Mi Perfil.',
              confirmButtonColor: '#05b66c',
              confirmButtonText: 'Ir a Mis Descargas'
            }).then(function () {
              window.location.href = perfilUrl;
            });
          } else {
            window.location.href = perfilUrl;
          }
        } else if (manualClick && window.Swal) {
          Swal.fire({
            icon: 'info',
            title: 'Pago pendiente',
            text: (res.data && res.data.message) || 'Aún no recibimos confirmación del banco. Si ya pagaste, espera unos segundos.',
            confirmButtonColor: '#05b66c'
          });
        }
      } catch (e) {}
    }

    if (chkVerifyPaymentBtn) {
      chkVerifyPaymentBtn.addEventListener('click', function () {
        verifyCheckoutPayment(true);
      });
    }

    if (chkGeneratePayBtn) {
      chkGeneratePayBtn.addEventListener('click', async function () {
        const items = getCart();
        if (!items.length) return;

        if (checkoutWorkspace.dataset.authenticated !== '1') {
          if (chkPayFeedback) {
            chkPayFeedback.textContent = 'Inicia sesión o crea tu cuenta en el modal para completar el pago.';
            chkPayFeedback.className = 'auth-alert is-error';
          }
          openCheckoutAuthModal('login');
          return;
        }

        const activeCurr = getCurrency();
        if (activeCurr === 'USD') chkSelectedPayMethod = 'tarjeta';

        const payload = {
          nombre_cliente: (document.getElementById('chkFirstName')?.value || '').trim(),
          apellido_cliente: (document.getElementById('chkLastName')?.value || '').trim(),
          email_cliente: (document.getElementById('chkEmail')?.value || '').trim(),
          telefono: (document.getElementById('chkPhone')?.value || '').trim(),
          coupon_code: (getCoupon() || {}).code || '',
          moneda_seleccionada: activeCurr,
          metodo_pago_preferido: chkSelectedPayMethod,
          items: items.map(function (i) { return { slug: i.slug }; })
        };

        if (chkPayFeedback) {
          chkPayFeedback.className = 'auth-alert is-hidden';
          chkPayFeedback.textContent = '';
        }

        chkGeneratePayBtn.disabled = true;
        if (chkGeneratePayBtnLabel) {
          chkGeneratePayBtnLabel.textContent = chkSelectedPayMethod === 'tarjeta'
            ? 'Abriendo pasarela de tarjeta...'
            : 'Generando QR...';
        }

        try {
          const res = await postJson(checkoutWorkspace.dataset.registerUrl || '/api/checkout/libelula/registrar', payload);
          const data = res.data || {};

          if (!res.ok || !data.ok) {
            let errMsg = data.message || 'No se pudo generar el pago en Libélula.';
            if (data.errors) {
              const first = Object.values(data.errors)[0];
              if (Array.isArray(first) && first[0]) errMsg = first[0];
            }
            if (chkPayFeedback) {
              chkPayFeedback.textContent = errMsg;
              chkPayFeedback.className = 'auth-alert is-error';
            }
            return;
          }

          chkActiveOrderId = data.order_id;
          chkActiveIdentificador = data.identificador;

          if (chkPaymentResultBox) chkPaymentResultBox.classList.remove('is-hidden');
          if (chkOrderIdentificador) chkOrderIdentificador.textContent = data.identificador || '—';
          if (chkCodigoRecaudacion) chkCodigoRecaudacion.textContent = data.codigo_recaudacion || data.id_transaccion || 'Generado';
          const isUsdResp = data.moneda === 'USD';
          const chargeTxt = isUsdResp
            ? ('$us ' + Number(data.total_charge || 0).toFixed(2) + ' USD')
            : ('Bs. ' + Number(data.total_charge || data.total_bob || 0).toFixed(2));
          if (chkGeneratedTotal) chkGeneratedTotal.textContent = chargeTxt;

          const isCardMode = (data.payment_method_choice === 'tarjeta' || chkSelectedPayMethod === 'tarjeta');

          if (isCardMode && data.url_pasarela_pagos) {
            if (chkPaymentGrid) chkPaymentGrid.classList.remove('is-card-mode');
            if (chkQrImageWrap) chkQrImageWrap.classList.add('is-hidden');
            if (chkDownloadQrBtn) chkDownloadQrBtn.classList.add('is-hidden');
            if (chkCardGatewayWrap) chkCardGatewayWrap.classList.remove('is-hidden');
            if (chkCardSummaryChargeBadge) chkCardSummaryChargeBadge.textContent = chargeTxt;
            if (chkCardChargeBadge) chkCardChargeBadge.textContent = chargeTxt;
            if (chkCardModalOrderBadge) chkCardModalOrderBadge.textContent = data.identificador || '—';
            if (chkCardPasarelaIframe) chkCardPasarelaIframe.src = data.url_pasarela_pagos;
            if (chkLibelulaPayLink) chkLibelulaPayLink.classList.add('is-hidden');
            if (chkQrStatusText) chkQrStatusText.textContent = 'Pasarela de tarjeta abierta en ventana modal. Completa el pago para habilitar tus descargas.';
            openChkCardModal();
          } else {
            closeChkCardModal();
            if (chkPaymentGrid) chkPaymentGrid.classList.remove('is-card-mode');
            if (chkCardGatewayWrap) chkCardGatewayWrap.classList.add('is-hidden');
            if (chkCardPasarelaIframe) chkCardPasarelaIframe.src = '';

            if (data.qr_simple_url && chkQrImage && chkQrImageWrap) {
              chkQrImage.src = data.qr_simple_url;
              chkQrImageWrap.classList.remove('is-hidden');
              if (chkDownloadQrBtn) {
                chkDownloadQrBtn.href = data.qr_simple_url;
                chkDownloadQrBtn.download = 'QR-Pachabol-' + (data.identificador || 'pago') + '.png';
                chkDownloadQrBtn.classList.remove('is-hidden');
              }
              if (chkQrStatusText) chkQrStatusText.textContent = 'QR generado. Escanea o descarga la imagen para pagar.';
            } else {
              if (chkQrImageWrap) chkQrImageWrap.classList.add('is-hidden');
              if (chkDownloadQrBtn) chkDownloadQrBtn.classList.add('is-hidden');
              if (chkQrStatusText) chkQrStatusText.textContent = 'Orden lista. Usa el botón de Pasarela Libélula para ver el QR o pagar.';
            }

            if (data.url_pasarela_pagos && chkLibelulaPayLink) {
              chkLibelulaPayLink.href = data.url_pasarela_pagos;
              chkLibelulaPayLink.classList.remove('is-hidden');
            }
          }

          if (chkStepper2) {
            chkStepper2.classList.remove('is-active');
            chkStepper2.classList.add('is-done');
          }
          if (chkStepper3) {
            chkStepper3.classList.add('is-active');
          }

          chkPaymentResultBox?.scrollIntoView({ behavior: 'smooth', block: 'center' });

          if (chkPollTimer) clearInterval(chkPollTimer);
          chkPollTimer = setInterval(function () { verifyCheckoutPayment(false); }, 6000);
        } catch (err) {
          if (chkPayFeedback) {
            chkPayFeedback.textContent = 'Error de conexión al comunicarse con Libélula.';
            chkPayFeedback.className = 'auth-alert is-error';
          }
        } finally {
          chkGeneratePayBtn.disabled = false;
          syncCheckoutPaymentMethodByCurrency();
        }
      });
    }

    renderCheckoutSummary();
  }
})();
