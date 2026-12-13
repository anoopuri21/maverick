<!-- ============ PARTNERS (LIGHT) ============ -->
<section class="theme-light" id="partners">
  <div class="partners-orbit" aria-hidden="true">
    <span class="partners-orbit__ring partners-orbit__ring--blue"></span>
    <span class="partners-orbit__ring partners-orbit__ring--red"></span>
    <span class="partners-orbit__ring partners-orbit__ring--fine"></span>
    <span class="partners-orbit__core"></span>
    <span class="partners-orbit__satellite partners-orbit__satellite--blue"></span>
    <span class="partners-orbit__satellite partners-orbit__satellite--red"></span>
  </div>
  <div class="bg-decor"><div class="dot-grid" style="width:300px;height:300px;top:-50px;right:-50px;color:var(--color-mba-blue);"></div></div>
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.partners', 'Named study routes') }}</span>
    <div class="mask"><h2 class="section-title mask__inner">{{ data_get($pageContent, 'partners.heading', 'Universities and programme providers') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'partners.intro', 'These institutions are associated with the routes featured here. Before applying, confirm the awarding body, exact qualification and current delivery arrangements for your chosen programme.') }}</p>
    <div class="partners-university-grid">
      @foreach(data_get($pageContent, 'partners.cards', []) as $card)
      @php
        $cardTitle = trim((string) ($card['title'] ?? ''));
        $cardTitleKey = preg_replace('/[^a-z0-9]/', '', mb_strtolower($cardTitle));
        $university = $universityPartners->first(function ($partner) use ($cardTitleKey) {
            $partnerNameKey = preg_replace('/[^a-z0-9]/', '', mb_strtolower((string) $partner->name));

            return $cardTitleKey !== '' && $partnerNameKey !== ''
                && (str_contains($partnerNameKey, $cardTitleKey) || str_contains($cardTitleKey, $partnerNameKey));
        });
        $universityLogoUrl = $university ? media_url($university->getMediaUrl('logo_url')) : null;
        $cardLogoUrl = settings_media_url($card, 'logo_url') ?: $universityLogoUrl;
      @endphp
      <article class="partner-university-card reveal card-3d {{ $cardLogoUrl ? 'partner-university-card--university' : 'partner-university-card--pathway' }}">
        @if($cardLogoUrl)
          <div class="partner-university-card__logo">
            <img src="{{ $cardLogoUrl }}" alt="{{ $cardTitle }} logo" width="500" height="160" loading="lazy" decoding="async">
          </div>
          @unless($university)
            <h3>{{ $cardTitle }}</h3>
          @endunless
        @else
          <div class="icon-badge"><svg class="icon"><use href="#i-{{ $card['icon'] ?? 'briefcase' }}"/></svg></div>
          <h3>{{ $cardTitle }}</h3>
        @endif
        <p>{{ $card['description'] ?? '' }}</p>
        <a class="tag" href="{{ $card['link_url'] ?? '#programmes' }}">{{ $card['link_label'] ?? '' }}</a>
      </article>
      @endforeach
    </div>
  </div>
</section>
