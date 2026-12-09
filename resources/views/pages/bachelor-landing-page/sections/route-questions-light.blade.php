<!-- ============ ROUTE QUESTIONS (LIGHT) ============ -->
<section class="theme-light" id="questions">
  <div class="bg-decor"><div class="blob" style="width:350px;height:350px;bottom:0;right:0;background:var(--color-mba-red);opacity:0.12;"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.questions', 'Before you choose') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'questions.heading', 'Questions about the bachelor’s routes') }}</h2></div>
    <div class="questions-grid bachelor-questions__grid">
      @foreach(data_get($pageContent, 'questions.items', []) as $item)
      <div class="qa-item reveal card-3d">
        <div class="icon-badge"><svg class="icon"><use href="#i-{{ $item['icon'] ?? 'message' }}"/></svg></div>
        <div><h3>{{ $item['question'] ?? '' }}</h3><p>{{ $item['answer'] ?? '' }}</p>
          @if(filled($item['link_label'] ?? null) && filled($item['link_url'] ?? null))
          <a href="{{ $item['link_url'] }}">{{ $item['link_label'] }}</a>
          @endif
        </div>
      </div>
      @endforeach
    </div>
  </div>
</section>
