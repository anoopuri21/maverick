<!-- ============ PROGRAMME OVERVIEW (LIGHT) ============ -->
<section class="theme-light" id="programmes">
  <div class="bg-decor"><div class="blob" style="width:400px;height:400px;top:10%;left:-10%;background:var(--color-mba-blue);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.programmes', 'Programme options') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'programmes.heading', 'Compare bachelor’s and top-up options') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'programmes.intro', 'Start with the Rushford BBA and GAU BSc options, then explore the additional BA listing and top-up enquiries. Programme availability, entry criteria and delivery arrangements vary, so confirm the current specification with the awarding institution.') }}</p>

    <div class="route-flow reveal card-3d" aria-label="Separate programme and enquiry options">
      @foreach(data_get($pageContent, 'programmes.routes', []) as $routeItem)
      <div class="flow-node card-3d"><div class="icon-badge"><svg class="icon"><use href="#i-{{ $routeItem['icon'] ?? 'book' }}"/></svg></div><span>{{ $routeItem['flow_label'] ?? '' }}</span></div>
      @endforeach
    </div>

    <div class="routes-grid">
      @foreach(data_get($pageContent, 'programmes.routes', []) as $routeItem)
      <div class="route-card reveal open card-3d">
        <div class="route-card__top" data-toggle-route role="button" tabindex="0" aria-expanded="true">
          <div><div class="route-icon"><svg class="icon"><use href="#i-{{ $routeItem['icon'] ?? 'book' }}"/></svg></div><h3>{{ $routeItem['title'] ?? '' }}</h3><div class="uni">{{ $routeItem['subtitle'] ?? '' }}</div></div>
          <div class="route-toggle">+</div>
        </div>
        <p class="desc">{{ $routeItem['description'] ?? '' }}</p>
        <div class="route-body"><div class="route-tags">
          @foreach($routeItem['tags'] ?? [] as $tag)
          <span>{{ $tag['text'] ?? '' }}</span>
          @endforeach
        </div></div>
      </div>
      @endforeach
    </div>

    <h3 class="section-title reveal" style="font-size:var(--fs-card-title); margin-top:60px;">{{ data_get($pageContent, 'ui.prior_study.heading', 'Prior study and top-up enquiries') }}</h3>
    <div class="checker-grid">
      <div class="checker-card reveal card-3d"><h4>{{ data_get($pageContent, 'ui.prior_study.diploma_title', 'Diploma or HND') }}</h4><p>{{ data_get($pageContent, 'ui.prior_study.diploma_text', 'Share your award certificate, transcript and course details. The relevant institution must confirm whether your qualification fits a listed route.') }}</p></div>
      <div class="checker-card reveal card-3d"><h4>{{ data_get($pageContent, 'ui.prior_study.credits_title', 'University credits') }}</h4><p>{{ data_get($pageContent, 'ui.prior_study.credits_text', 'Provide official transcripts and module information for individual review. Any credit transfer or advanced entry must be confirmed in writing by the awarding institution.') }}</p></div>
      <div class="checker-card reveal card-3d"><h4>{{ data_get($pageContent, 'ui.prior_study.before_title', 'Before you proceed') }}</h4><p>{{ data_get($pageContent, 'ui.prior_study.before_text', 'Ask for the exact qualification title, awarding institution, remaining study requirements, fees and refund terms in writing.') }}</p></div>
    </div>

  </div>
</section>
