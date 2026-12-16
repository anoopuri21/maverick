<!-- ============ FINAL CTA (DARK) ============ -->
<section class="theme-dark" id="cta">
  @php
    $finalCtaBackground = media_url(data_get($pageContent, 'media.final_cta_background'))
      ?? 'https://images.unsplash.com/photo-1512453979798-5ea266f8880c?w=1600&q=80&auto=format&fit=crop';
  @endphp
  <div class="cta-final-bg"><img src="{{ $finalCtaBackground }}" alt="{{ data_get($pageContent, 'media.final_cta_background_alt', 'Dubai skyline') }}" width="1600" height="900" loading="lazy" decoding="async"></div>
  <div class="container" style="text-align:center;">
    <span class="eyebrow reveal" style="justify-content:center;">{{ data_get($pageContent, 'ui.eyebrows.final', 'Admissions enquiry') }}</span>
    <div class="mask"><h2 class="section-title mask__inner" style="margin-inline:auto;">{{ data_get($pageContent, 'final.heading', 'Let’s discuss your bachelor’s study options.') }}</h2></div>

    <div class="form-panel hover-target card-3d reveal" style="max-width:600px; margin:36px auto 0; text-align:center;">
      <p class="small">{{ data_get($pageContent, 'final.intro', 'Use the enquiry form to share your preferred route, current location and any previous study you would like admissions to review.') }}</p>
      <a href="#hero-enquiry" class="btn btn-primary">{{ data_get($pageContent, 'ui.actions.final_primary', 'Go to the enquiry form') }}</a>
    </div>

    <div class="reassure-grid reveal">
      @foreach(data_get($pageContent, 'final.reassurance', []) as $item)
      <div class="card-3d"><svg class="icon"><use href="#i-{{ $item['icon'] ?? 'message' }}"/></svg>{{ $item['text'] ?? '' }}</div>
      @endforeach
    </div>
  </div>
</section>
