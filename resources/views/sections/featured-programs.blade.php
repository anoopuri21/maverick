@php
    $featuredPrograms = collect($featuredPrograms ?? []);
    $homepageChrome = $homepageChrome ?? null;
@endphp
@if($featuredPrograms->isNotEmpty())
<section id="featured-programs" class="programs section-wrapper section--light" aria-label="Featured Programs">
  <div class="container programs__inner">
    <div class="section-label">
      <span>{{ $homepageChrome->featured_label ?? '' }}</span>
    </div>
    <h2 class="programs__heading section-title">
      <span class="hwdi__heading-line">
        <span class="text-reveal-wrapper">
          <span class="text-reveal-inner">{{ $homepageChrome->featured_heading_line1 ?? '' }}</span>
        </span>
      </span>
      <span class="hwdi__heading-line hwdi__heading-line--red">
        <span class="text-reveal-wrapper">
          <span class="text-reveal-inner">{{ $homepageChrome->featured_heading_line2 ?? '' }}</span>
        </span>
      </span>
    </h2>
    <p class="programs__subtitle body-text fade-up">
      {{ $homepageChrome->featured_subtitle ?? '' }}
    </p>
  </div>

  <div class="programs__scroll-wrapper">
    <div class="programs__track">
      @foreach($featuredPrograms as $program)
        <div class="programs__card">
          @if($url = media_url($program->getMediaUrl('image_url'), 'assets/images/homepage/mba.jpg'))
          <img class="programs__card-media"
               src="{{ $url }}"
               alt="{{ $program->title }}"
               loading="lazy" decoding="async" width="800" height="540" />
          @endif
          <div class="programs__card-header">
            @if($program->universityPartner)
              <span class="programs__card-badge">{{ $program->universityPartner->name }}</span>
            @endif
          </div>
          <div class="programs__card-body">
            <h3 class="programs__card-title">{{ $program->title }}</h3>
            @if($program->short_description)
              <p class="programs__card-subtitle">{{ $program->short_description }}</p>
            @endif
            <div class="programs__card-line"></div>
            @if(filled($program->slug))
            <a href="{{ route('programs.show', $program->slug) }}" class="programs__card-link">
              {{ $homepageChrome->featured_cta_label ?? 'Learn More' }}
              <span class="programs__card-arrow" aria-hidden="true">
                <span class="inline-icon" data-lucide="move-right"></span>
              </span>
            </a>
            @endif
          </div>
        </div>
      @endforeach
    </div>
  </div>
</section>
@endif
