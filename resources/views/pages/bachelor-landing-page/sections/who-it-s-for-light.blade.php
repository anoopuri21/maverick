<!-- ============ WHO IT'S FOR (LIGHT) ============ -->
<section class="theme-light" id="audience">
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.audience', 'Find a route that suits you') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'audience.heading', 'Options for different study goals') }}</h2></div>
    @php
      $audienceImages = [
        ['src' => media_url(data_get($pageContent, 'media.audience_one')) ?? 'https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=600&q=80&auto=format&fit=crop', 'alt' => data_get($pageContent, 'media.audience_one_alt', 'Students discussing study options')],
        ['src' => media_url(data_get($pageContent, 'media.audience_two')) ?? 'https://images.unsplash.com/photo-1519389950473-47ba0277781c?w=600&q=80&auto=format&fit=crop', 'alt' => data_get($pageContent, 'media.audience_two_alt', 'Working professional reviewing study information')],
        ['src' => media_url(data_get($pageContent, 'media.audience_three')) ?? 'https://images.unsplash.com/photo-1600880292203-757bb62b4baf?w=600&q=80&auto=format&fit=crop', 'alt' => data_get($pageContent, 'media.audience_three_alt', 'Applicant reviewing academic documents')],
      ];
    @endphp
    <div class="audience-grid">
      @foreach(data_get($pageContent, 'audience.cards', []) as $index => $card)
      <article class="audience-card reveal card-3d">
        @if(isset($audienceImages[$index]))
        <div class="audience-img"><img src="{{ $audienceImages[$index]['src'] }}" alt="{{ $audienceImages[$index]['alt'] }}" width="600" height="400" loading="lazy" decoding="async"></div>
        @endif
        <div class="audience-body"><h3>{{ $card['title'] ?? '' }}</h3><p>{{ $card['text'] ?? '' }}</p>
          <a href="{{ $card['link_url'] ?? '#programmes' }}" class="btn btn-outline hover-target">{{ $card['link_label'] ?? '' }}</a>
        </div>
      </article>
      @endforeach
    </div>
  </div>
</section>
