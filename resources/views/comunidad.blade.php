@extends('layouts.app')

@section('title', 'Aportes de la Comunidad (Gratis) | Recursos Pachabol')
@section('body_class', 'page-comunidad')

@section('content')
<section class="store-hero">
  <div class="hero-bg-wrap" aria-hidden="true">
    <div class="hero-orb hero-orb--1"></div>
    <div class="hero-orb hero-orb--2"></div>
  </div>

  <div class="store-hero-inner">
    <x-breadcrumb current="Aportes de la Comunidad" class="breadcrumb--store" />

    <div class="store-hero-top">
      <div class="store-hero-copy">
        <span class="tag"><i data-lucide="gift" aria-hidden="true"></i> {{ $cms['recCommunityTag'] ?? 'Recursos Gratuitos · Acceso Libre' }}</span>
        <h1>{{ $cms['recCommunityTitle'] ?? 'Aportes de la Comunidad' }}</h1>
        <p>{{ $cms['recCommunityDesc'] ?? 'Materiales técnicos compartidos de forma gratuita por la comunidad y los profesionales de Pachabol para apoyar tu labor diaria.' }}</p>
      </div>

      <div class="community-hero-note card spotlight-card">
        <div class="community-note-icon"><i data-lucide="users" aria-hidden="true"></i></div>
        <div>
          <strong>¿Quieres aportar material?</strong>
          <small>Inicia sesión o crea tu cuenta gratis para publicar tus guías, listas de verificación o formatos desde <strong>Mi Perfil</strong>.</small>
        </div>
        <a href="{{ route('perfil', ['tab' => 'aportar']) }}"
           class="btn btn-primary btn-sm"
           id="communityContributeBtn"
           data-authenticated="{{ auth()->check() ? '1' : '0' }}"
           data-aporte-url="{{ route('perfil', ['tab' => 'aportar']) }}">
          <i data-lucide="upload-cloud" aria-hidden="true"></i>
          <span>Enviar Aporte</span>
        </a>
      </div>
    </div>

    <div class="store-tabs" id="communityFilterTabs" role="group" aria-label="Filtrar aportes por área">
      <button type="button" class="filter active" data-comm-filter="todos">
        <i data-lucide="layout-grid" aria-hidden="true"></i> Todos ({{ count($aportes) }})
      </button>
      <button type="button" class="filter" data-comm-filter="syso">
        <i data-lucide="hard-hat" aria-hidden="true"></i> SYSO
      </button>
      <button type="button" class="filter" data-comm-filter="medio-ambiente">
        <i data-lucide="trees" aria-hidden="true"></i> Medio Ambiente
      </button>
      <button type="button" class="filter" data-comm-filter="inocuidad">
        <i data-lucide="shield-check" aria-hidden="true"></i> Inocuidad
      </button>
      <button type="button" class="filter" data-comm-filter="gestion">
        <i data-lucide="briefcase" aria-hidden="true"></i> Gestión
      </button>
    </div>
  </div>
</section>

<section class="store-catalog community-section">
  <div class="community-grid" id="communityGrid">
    @foreach ($aportes as $item)
      <article class="card spotlight-card community-card {{ $item['cat_class'] }}" data-comm-item="{{ $item['area'] }}">
        <div class="community-card-top">
          <span class="card-cat-pill {{ $item['cat_class'] }}">
            <i data-lucide="{{ $item['icon'] }}" aria-hidden="true"></i>
            <span>{{ $item['area_label'] }}</span>
          </span>
          <span class="community-free-badge">GRATIS</span>
        </div>

        <div class="community-card-body">
          <h3>{{ $item['title'] }}</h3>
          <p>{{ $item['description'] }}</p>

          <div class="community-author-row">
            <i data-lucide="user-check" aria-hidden="true"></i>
            <span>Subido por: <strong>{{ $item['author'] }}</strong></span>
          </div>

          <div class="community-meta-pills">
            <span><i data-lucide="file-type" aria-hidden="true"></i> {{ $item['format'] }}</span>
            @if (!empty($item['created_at']))
              <span><i data-lucide="calendar" aria-hidden="true"></i> {{ $item['created_at'] }}</span>
            @endif
          </div>
        </div>

        <div class="community-card-foot">
          <a href="{{ route('comunidad.descargar', $item['slug']) }}" class="btn btn-primary btn-md btn-block">
            <i data-lucide="download" aria-hidden="true"></i>
            <span>Descargar Gratis</span>
          </a>
        </div>
      </article>
    @endforeach
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var tabs = document.querySelectorAll('#communityFilterTabs [data-comm-filter]');
  var cards = document.querySelectorAll('#communityGrid [data-comm-item]');
  tabs.forEach(function (btn) {
    btn.addEventListener('click', function () {
      var target = btn.getAttribute('data-comm-filter');
      tabs.forEach(function (t) { t.classList.remove('active'); });
      btn.classList.add('active');
      cards.forEach(function (card) {
        var area = card.getAttribute('data-comm-item');
        card.style.display = (target === 'todos' || area === target) ? '' : 'none';
      });
    });
  });
});
</script>
@endsection
