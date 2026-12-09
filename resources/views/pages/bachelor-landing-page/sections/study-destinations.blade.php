<!-- ============ STUDY DESTINATIONS ============ -->
<section class="theme-light bachelor-destinations" id="study-destinations" aria-labelledby="destinations-title">
  <div class="bg-decor"><div class="ring-decor" style="width:360px;height:360px;right:-150px;top:8%;color:var(--color-mba-blue);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.destinations', 'Study destinations') }}</span>
    <div class="mask"><h2 class="section-title mask__inner" id="destinations-title">{{ data_get($pageContent, 'destinations.heading', 'Study location and delivery') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'destinations.intro', 'Study arrangements differ by institution and programme. Use these summaries as a starting point and confirm the details for your chosen route before applying.') }}</p>
    <div class="bachelor-destinations__grid">
      @foreach(data_get($pageContent, 'destinations.items', []) as $destination)
      <article class="bachelor-destination-card reveal card-3d">
        <span class="bachelor-destination-card__code" aria-hidden="true">{{ $destination['code'] ?? '' }}</span>
        <h3>{{ $destination['title'] ?? '' }}</h3>
        <ul>
          @foreach($destination['points'] ?? [] as $point)
          <li>{{ $point['text'] ?? '' }}</li>
          @endforeach
        </ul>
        @if(filled($destination['note'] ?? null))
        <p class="bachelor-destination-card__note">{{ $destination['note'] }}</p>
        @endif
      </article>
      @endforeach
    </div>
  </div>
</section>
