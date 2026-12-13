<!-- ============ COUNSELLOR (LIGHT) ============ -->
<section class="theme-light" id="counsellor">
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.counsellor', 'Admissions support') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'counsellor.heading', 'Talk through the route details with admissions') }}</h2></div>
    <div class="counsellor-grid">
      <div>
        <p class="section-lede reveal" style="margin-top:0;">{{ data_get($pageContent, 'counsellor.intro', 'Share your preferred programme, current location and previous study. Admissions can explain the listed route format, help identify which documents to prepare and direct you to the written fee details for your chosen intake.') }}</p>
        <p class="section-lede reveal">{{ data_get($pageContent, 'counsellor.secondary', 'If you are comparing study from the UAE/GCC with the GAU campus route, ask specifically about duration, attendance, location and any route-specific application requirements.') }}</p>
        <div class="counsellor-actions reveal"><a href="#hero-enquiry" class="btn btn-primary hover-target">{{ data_get($pageContent, 'ui.actions.counsellor_primary', 'Ask admissions a question') }}</a><a href="#programmes" class="btn btn-outline hover-target">{{ data_get($pageContent, 'ui.actions.counsellor_secondary', 'Compare the programmes') }}</a></div>
      </div>
      @php
        $counsellorImage = media_url(data_get($pageContent, 'media.counsellor_image'))
          ?? 'https://images.unsplash.com/photo-1573497491208-6b1acb260507?w=800&q=80&auto=format&fit=crop';
      @endphp
      <div class="counsellor-photo reveal--scale card-3d"><img src="{{ $counsellorImage }}" alt="{{ data_get($pageContent, 'media.counsellor_image_alt', 'Admissions adviser speaking with a prospective student') }}" width="800" height="600" loading="lazy" decoding="async"></div>
    </div>
  </div>
</section>
