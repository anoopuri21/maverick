<!-- ============ FAQ (LIGHT) ============ -->
<section class="theme-light" id="faq" style="background:var(--color-white);">
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.faq', 'FAQ') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'faq.heading', 'Bachelor’s route questions') }}</h2></div>
    <div class="faq-list">
      @foreach($faqItems as $index => $item)
      <div class="faq-item reveal card-3d">
        <div class="faq-q" data-faq><h3>{{ $index + 1 }}. {{ $item['question'] ?? '' }}</h3><div class="faq-plus"></div></div>
        <div class="faq-a"><p>{{ $item['answer'] ?? '' }}</p>
          @if(filled($item['link_label'] ?? null) && filled($item['link_url'] ?? null))
          <a href="{{ $item['link_url'] }}">{{ $item['link_label'] }}</a>
          @endif
        </div>
      </div>
      @endforeach
    </div>
  </div>
</section>
