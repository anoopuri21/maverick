<!-- ============ COST & TIME ADVANTAGE ============ -->
<section class="theme-dark bachelor-value" id="cost-time-advantage" aria-labelledby="cost-time-title">
  <div class="bg-decor"><div class="blob" style="width:360px;height:360px;bottom:-12%;right:-5%;background:var(--color-mba-red);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.value', 'Compare the commitment') }}</span>
    <div class="mask"><h2 class="section-title mask__inner" id="cost-time-title">{{ data_get($pageContent, 'value.heading', 'Compare cost and study duration') }}</h2></div>
        <p class="section-lede reveal">{{ data_get($pageContent, 'value.intro', 'Study duration and total fees vary by programme and intake. Compare current information from each institution before deciding which route to pursue.') }}</p>
    <div class="bachelor-value__grid">
      @foreach(data_get($pageContent, 'value.cards', []) as $card)
      <article class="bachelor-value-card reveal card-3d">
        <span class="bachelor-value-card__label">{{ $card['label'] ?? '' }}</span>
        <h3>{{ $card['title'] ?? '' }}</h3><p>{{ $card['text'] ?? '' }}</p>
        @if(filled($card['link_label'] ?? null) && filled($card['link_url'] ?? null))
        <a href="{{ $card['link_url'] }}">{{ $card['link_label'] }} <span aria-hidden="true">→</span></a>
        @endif
      </article>
      @endforeach
    </div>
  </div>
</section>
