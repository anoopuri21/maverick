<!-- ============ ENROLMENT PROCESS (LIGHT) ============ -->
<section class="theme-light" id="process" style="background:var(--color-white);">
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.process', 'Application steps') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'process.heading', 'How to compare and apply') }}</h2></div>
    <div class="stepper">
      @foreach(data_get($pageContent, 'process.steps', []) as $step)
      <div class="step reveal"><div class="step-num"><svg class="icon"><use href="#i-{{ $step['icon'] ?? 'message' }}"/></svg></div><div class="step-content card-3d"><h3>{{ $step['title'] ?? '' }}</h3><p>{{ $step['text'] ?? '' }}</p></div></div>
      @endforeach
    </div>
    <h3 class="reveal" style="font-size:20px; color:var(--text-h); margin-top:60px;">{{ data_get($pageContent, 'process.audience_heading', 'Who may apply') }}</h3>
    <div class="checker-grid">
      @foreach(data_get($pageContent, 'process.audience_cards', []) as $item)
      <div class="checker-card reveal card-3d"><h4>{{ $item['title'] ?? '' }}</h4><p>{{ $item['text'] ?? '' }}</p></div>
      @endforeach
    </div>
  </div>
</section>
