@props([
  'formId',
  'inputId',
  'clearId',
  'placeholder',
  'ariaLabel',
  'inputName' => null,
  'ariaControls' => null,
  'btnClass' => '',
])

<form class="hero-search" id="{{ $formId }}" role="search" aria-label="{{ $ariaLabel }}">
  <span class="hero-search-icon" aria-hidden="true">
    <i data-lucide="search"></i>
  </span>
  <input type="search"
         id="{{ $inputId }}"
         @if ($inputName) name="{{ $inputName }}" @endif
         placeholder="{{ $placeholder }}"
         autocomplete="off"
         aria-label="{{ $ariaLabel }}"
         @if ($ariaControls) aria-controls="{{ $ariaControls }}" @endif>
  <button type="button" class="hero-search-clear is-hidden" id="{{ $clearId }}" aria-label="Limpiar búsqueda">
    <i data-lucide="x" aria-hidden="true"></i>
  </button>
  <x-button type="submit" variant="primary" size="sm" class="{{ $btnClass }}" icon="search">
    Buscar
  </x-button>
</form>
