<!-- ============ ROUTE CHECKLIST (LIGHT) ============ -->
<section class="theme-light" id="route-checklist">
  <div class="bg-decor"><div class="blob" style="width:380px;height:380px;top:-5%;right:-10%;background:var(--color-mba-blue);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.checklist', 'Before you apply') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'checklist.heading', 'What to confirm for your bachelor’s route') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'checklist.intro', 'Admissions support covers programme information, application documents and fee details for the listed routes. For requirements outside those areas, contact the relevant organisation directly.') }}</p>
    <div class="roles-grid bachelor-checklist__grid">
      @foreach(data_get($pageContent, 'checklist.items', []) as $item)
      <article class="role-card reveal card-3d"><h3>{{ $item['title'] ?? '' }}</h3><p>{{ $item['text'] ?? '' }}</p></article>
      @endforeach
    </div>
  </div>
</section>
