@props([
  'current',
  'class' => '',
  'middleLabel' => null,
  'middleHref' => null,
])

<div class="breadcrumb {{ $class }} anim-up">
  <a href="{{ route('home') }}"><i data-lucide="home" aria-hidden="true"></i> Inicio</a>
  <span aria-hidden="true">›</span>
  @if ($middleLabel && $middleHref)
    <a href="{{ $middleHref }}">{{ $middleLabel }}</a>
    <span aria-hidden="true">›</span>
  @endif
  <b>{{ $current }}</b>
</div>
