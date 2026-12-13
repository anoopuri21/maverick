<!-- ============ ROUTE CHECKLIST (LIGHT) ============ -->
<section class="theme-light bachelor-checklist" id="route-checklist" aria-labelledby="route-checklist-title">
  <div class="container bachelor-checklist__container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.checklist', 'Before you apply') }}</span>
    <div class="mask"><h2 class="section-title mask__inner" id="route-checklist-title">{{ data_get($pageContent, 'checklist.heading', 'What to confirm for your bachelor’s route') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'checklist.intro', 'Admissions support covers programme information, application documents and fee details for the listed routes. For requirements outside those areas, contact the relevant organisation directly.') }}</p>
    <div class="bachelor-checklist__grid">
      @foreach(data_get($pageContent, 'checklist.items', []) as $item)
      <article class="bachelor-checklist-card reveal">
        <div class="bachelor-checklist-card__meta">
          <span class="bachelor-checklist-card__number">{{ sprintf('%02d', $loop->iteration) }}</span>
          <span class="bachelor-checklist-card__mark" aria-hidden="true">
            <svg viewBox="0 0 20 20" focusable="false"><path d="m5 10.2 3.2 3.2L15.5 6" /></svg>
          </span>
        </div>
        <h3>{{ $item['title'] ?? '' }}</h3>
        <div class="bachelor-checklist-card__copy">{{ $item['text'] ?? '' }}</div>
      </article>
      @endforeach
    </div>
  </div>
</section>
