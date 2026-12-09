<!-- ============ PARTNERS (LIGHT) ============ -->
<section class="theme-light" id="partners">
  <div class="bg-decor"><div class="dot-grid" style="width:300px;height:300px;top:-50px;right:-50px;color:var(--color-mba-blue);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.partners', 'Named study routes') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'partners.heading', 'Universities and programme providers') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'partners.intro', 'These institutions are associated with the routes featured here. Before applying, confirm the awarding body, exact qualification and current delivery arrangements for your chosen programme.') }}</p>
    <div class="accred-grid">
      @foreach(data_get($pageContent, 'partners.cards', []) as $card)
      <article class="accred-card reveal card-3d">
        <div class="icon-badge"><svg class="icon"><use href="#i-{{ $card['icon'] ?? 'briefcase' }}"/></svg></div>
        <h3>{{ $card['title'] ?? '' }}</h3>
        <p>{{ $card['description'] ?? '' }}</p>
        <a class="tag" href="{{ $card['link_url'] ?? '#programmes' }}">{{ $card['link_label'] ?? '' }}</a>
      </article>
      @endforeach
    </div>
  </div>
</section>
