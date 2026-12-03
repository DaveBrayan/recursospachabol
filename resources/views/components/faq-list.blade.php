@props([
  'faqs',
  'icon' => 'plus',
  'itemClass' => '',
])

@foreach ($faqs as $faq)
  <div class="faq-item {{ $itemClass }}">
    <button type="button" class="question" aria-expanded="false">
      <span>{{ $faq['q'] }}</span>
      <i data-lucide="{{ $icon }}" class="faq-icon" aria-hidden="true"></i>
    </button>
    <div class="answer">{{ $faq['a'] }}</div>
  </div>
@endforeach
