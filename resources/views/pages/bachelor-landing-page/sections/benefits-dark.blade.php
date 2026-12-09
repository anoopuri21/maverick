<!-- ============ BENEFITS (DARK) ============ -->
<section class="theme-dark" id="benefits">
  <div class="bg-decor"><div class="blob" style="width:400px;height:400px;top:-10%;left:-5%;background:var(--color-mba-blue);"></div><div class="dot-grid" style="width:100%;height:100%;color:#fff;"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.benefits', 'Compare what matters') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'benefits.heading', 'Choose a programme that fits your plans') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'benefits.intro', 'Compare study format, duration and entry requirements alongside fees, location and your other commitments.') }}</p>
    <div class="benefits-grid bachelor-benefits__grid">
      @foreach(data_get($pageContent, 'benefits.cards', []) as $card)
      <article class="stat-card reveal card-3d">
        <div class="icon-badge"><svg class="icon"><use href="#i-{{ $card['icon'] ?? 'laptop' }}"/></svg></div>
        <h3>{{ $card['title'] ?? '' }}</h3><p>{{ $card['text'] ?? '' }}</p>
        @if(filled($card['link_label'] ?? null) && filled($card['link_url'] ?? null))
        <a class="btn btn-outline hover-target" href="{{ $card['link_url'] }}">{{ $card['link_label'] }}</a>
        @endif
      </article>
      @endforeach
    </div>
    <div class="route-callout reveal card-3d">
      <div class="date-badge" style="background:var(--color-mba-blue);"><svg class="icon"><use href="#i-check"/></svg></div>
      <p><strong>{{ data_get($pageContent, 'benefits.callout_title', 'Compare like with like.') }}</strong> {{ data_get($pageContent, 'benefits.callout_text', 'Check the exact award, study schedule, entry requirements and full fee for your chosen programme and intake.') }}</p>
      @if(filled(data_get($pageContent, 'benefits.callout_link_url', '#route-checklist')))
      <a class="btn btn-outline hover-target" href="{{ data_get($pageContent, 'benefits.callout_link_url', '#route-checklist') }}">{{ data_get($pageContent, 'benefits.callout_link_label', 'See what to confirm') }}</a>
      @endif
    </div>
  </div>
</section>
