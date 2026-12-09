<!-- ============ FEES + COMPARISON (DARK) ============ -->
<section class="theme-dark" id="fees">
  <div class="bg-decor"><div class="blob" style="width:350px;height:350px;bottom:-10%;right:-5%;background:var(--color-mba-red);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.fees', 'Fees and payment details') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'fees.heading', 'Request a current fee plan for your chosen route') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'fees.intro', 'Fees vary by programme and intake. Ask admissions for a current, itemised quotation for the route you are considering.') }}</p>
    <div class="fees-grid bachelor-fees__grid">
      <div class="fee-highlight reveal card-3d"><h3>{{ data_get($pageContent, 'fees.list_heading', 'What to ask admissions to include') }}</h3><ul class="fee-list">
        @foreach(data_get($pageContent, 'fees.items', []) as $item)
        <li><div class="icon-badge"><svg class="icon"><use href="#i-{{ $item['icon'] ?? 'coins' }}"/></svg></div><div><strong>{{ $item['title'] ?? '' }}</strong>{{ $item['text'] ?? '' }}</div></li>
        @endforeach
      </ul></div>
      <div class="bar-chart reveal--scale card-3d bachelor-fees__route-card"><span class="eyebrow">{{ data_get($pageContent, 'fees.compare_kicker', 'Before you compare') }}</span><h3>{{ data_get($pageContent, 'fees.compare_heading', 'Ask for like-for-like quotations') }}</h3><p>{{ data_get($pageContent, 'fees.compare_paragraph_one', 'Request an itemised quote for the Rushford BBA and, if relevant, the GAU BSc.') }}</p><p>{{ data_get($pageContent, 'fees.compare_paragraph_two', 'Check that each quote clearly identifies its route, included charges, payment schedule and refund conditions.') }}</p><a href="#cost-time-advantage" class="btn btn-primary hover-target">{{ data_get($pageContent, 'fees.compare_link_label', 'Review cost and time factors') }}</a></div>
    </div>
    <p class="section-lede reveal" style="margin-top:24px;">{{ data_get($pageContent, 'fees.note', 'A fee comparison is only useful when the route, duration, included charges, payment schedule and refund terms are clear.') }}</p>
    <a href="#hero-enquiry" class="btn btn-primary hover-target" style="margin-top:20px; display:inline-flex;">{{ data_get($pageContent, 'fees.cta_label', 'Ask about route and fees') }}</a>
  </div>
</section>
