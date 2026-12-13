<!-- ============ HERO ============ -->
<section id="hero">
  @php
    $heroMedia = data_get($pageContent, 'media', []);
    $heroBackgroundImage = is_array($heroMedia)
      ? settings_media_url($heroMedia, 'hero_background')
      : null;
    $heroBackgroundImage ??= 'https://plus.unsplash.com/premium_photo-1682075199514-0cf57960bfa5?q=80&w=1057&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D';
  @endphp
  <div class="hero-bg">
    <img src="{{ $heroBackgroundImage }}" alt="{{ data_get($pageContent, 'media.hero_background_alt', 'Dubai skyline') }}" />
  </div>
  <div class="hero">
    <div class="hero-surreal" aria-hidden="true">
      <div class="hero-surreal__halo"></div>
      <div class="hero-surreal__orbit hero-surreal__orbit--wide"></div>
      <div class="hero-surreal__orbit hero-surreal__orbit--tilt"></div>
      <div class="hero-surreal__eclipse"></div>
      <div class="hero-surreal__folio">
        <div class="hero-surreal__seal"><svg class="icon"><use href="#i-cert"/></svg></div>
        <span class="hero-surreal__folio-title">{{ data_get($pageContent, 'ui.hero_graphic.title', 'BACHELOR\'S') }}</span>
        <span class="hero-surreal__folio-rule"></span>
        <span class="hero-surreal__folio-foot">{{ data_get($pageContent, 'ui.hero_graphic.location_line', 'UAE · GCC · ONLINE') }}</span>
      </div>
      <span class="hero-surreal__spark hero-surreal__spark--one"></span>
      <span class="hero-surreal__spark hero-surreal__spark--two"></span>
    </div>
    <div class="container hero__grid">
      <div class="hero-copy-frame">
        <div class="mask"><h1 class="mask__inner">{{ data_get($pageContent, 'hero.heading', 'Bachelor’s degree routes for students in the UAE and GCC') }}</h1></div>
        <p class="hero__sub">{{ data_get($pageContent, 'hero.subheading', 'Explore Rushford’s online BBA and selected BSc programmes listed by Girne American University. Compare subject areas, study arrangements and entry information, then speak with admissions about the details that matter to you.') }}</p>
        <ul class="hero__points" aria-label="What you can compare">
          <li><span class="hero-point-icon"><svg class="icon"><use href="#i-laptop"/></svg></span><span>{{ data_get($pageContent, 'ui.hero_points.one', 'Online BBA with live lectures') }}</span></li>
          <li><span class="hero-point-icon"><svg class="icon"><use href="#i-book"/></svg></span><span>{{ data_get($pageContent, 'ui.hero_points.two', 'Five GAU BSc titles to explore') }}</span></li>
          <li><span class="hero-point-icon"><svg class="icon"><use href="#i-calendar"/></svg></span><span>{{ data_get($pageContent, 'ui.hero_points.three', 'Programme-specific entry and study details') }}</span></li>
          <li><span class="hero-point-icon"><svg class="icon"><use href="#i-file-check"/></svg></span><span>{{ data_get($pageContent, 'ui.hero_points.four', 'Current fees and application documents') }}</span></li>
        </ul>
        <div class="hero__actions">
          <a href="#hero-enquiry" class="btn btn-primary hover-target">{{ data_get($pageContent, 'ui.actions.hero_primary', 'Ask about a programme') }}</a>
          <a href="#programmes" class="btn btn-outline hover-target" style="border-color:rgba(255,255,255,0.3); color:#fff;">{{ data_get($pageContent, 'ui.actions.hero_secondary', 'Compare programmes') }}</a>
        </div>
      </div>

      <div class="hero-enquiry form-panel card-3d" id="hero-enquiry">
        <span class="hero-form-kicker">{{ data_get($pageContent, 'ui.hero_form_kicker', 'Talk with admissions') }}</span>
        <h2>{{ data_get($pageContent, 'hero.form_heading', 'Get guidance on your bachelor’s options') }}</h2>
        <p class="small">{{ data_get($pageContent, 'hero.form_intro', 'Tell us what you’re looking for. An admissions adviser can help you identify the right questions about programme details, entry and fees.') }}</p>
        <form id="heroEnquiryForm" action="{{ route('bachelor-enquiry.submit') }}" method="post"
          data-wait-message="{{ data_get($pageContent, 'ui.form_copy.wait_message', 'Please wait while the enquiry form is prepared.') }}"
          data-captcha-load-error="{{ data_get($pageContent, 'ui.form_copy.captcha_load_error', 'The security check could not load. Refresh the page and try again.') }}"
          data-captcha-required="{{ data_get($pageContent, 'ui.form_copy.captcha_required', 'Complete the security check before sending your enquiry.') }}"
          data-sending-label="{{ data_get($pageContent, 'ui.form_copy.sending_label', 'Sending…') }}"
          data-submit-error="{{ data_get($pageContent, 'ui.form_copy.submit_error', 'We could not send your enquiry. Please try again.') }}">
          @csrf
          <div class="field"><label for="heroName">{{ data_get($pageContent, 'ui.form_copy.name_label', 'Full name') }}</label><input id="heroName" name="name" type="text" autocomplete="name" placeholder="{{ data_get($pageContent, 'ui.form_copy.name_placeholder', 'Your name') }}" maxlength="100" required></div>
          <div class="hero-form-row">
            <div class="field"><label for="heroPhone">{{ data_get($pageContent, 'ui.form_copy.phone_label', 'Phone or WhatsApp') }}</label><input id="heroPhone" name="phone" type="tel" autocomplete="tel" placeholder="{{ data_get($pageContent, 'ui.form_copy.phone_placeholder', '+971…') }}" maxlength="30" required></div>
            <div class="field"><label for="heroEmail">{{ data_get($pageContent, 'ui.form_copy.email_label', 'Email') }}</label><input id="heroEmail" name="email" type="email" autocomplete="email" placeholder="{{ data_get($pageContent, 'ui.form_copy.email_placeholder', 'you@example.com') }}" maxlength="150" required></div>
          </div>
          <div class="hero-form-row">
            <div class="field"><label for="heroCountry">{{ data_get($pageContent, 'ui.form_copy.country_label', 'Country') }}</label><input id="heroCountry" name="country" type="text" autocomplete="country-name" placeholder="{{ data_get($pageContent, 'ui.form_copy.country_placeholder', 'Where are you based?') }}" maxlength="100"></div>
            <div class="field"><label for="heroProgramme">{{ data_get($pageContent, 'ui.form_copy.programme_label', 'Program') }}</label><select id="heroProgramme" name="program"><option value="">{{ data_get($pageContent, 'ui.form_copy.select_placeholder', 'Select') }}</option><option value="BBA (Rushford)">{{ data_get($pageContent, 'ui.form_copy.programme_bba', 'BBA (Rushford)') }}</option><option value="BSc (GAU)">{{ data_get($pageContent, 'ui.form_copy.programme_bsc', 'BSc (GAU)') }}</option><option value="BA Global Business (UWS listing)">{{ data_get($pageContent, 'ui.form_copy.programme_uws', 'BA Global Business (UWS listing)') }}</option><option value="Top-up route">{{ data_get($pageContent, 'ui.form_copy.programme_topup', 'Top-up route') }}</option><option value="Help me choose">{{ data_get($pageContent, 'ui.form_copy.programme_unsure', 'Not sure yet') }}</option></select></div>
          </div>
          <div class="field"><label for="heroTimeline">{{ data_get($pageContent, 'ui.form_copy.timeline_label', 'How soon you want to start?') }}</label><select id="heroTimeline" name="start_timeline"><option value="not-decided" selected>{{ data_get($pageContent, 'ui.form_copy.timeline_not_decided', 'Not decided') }}</option><option value="1-3-months">{{ data_get($pageContent, 'ui.form_copy.timeline_one_to_three', '1–3 months') }}</option><option value="3-6-months">{{ data_get($pageContent, 'ui.form_copy.timeline_three_to_six', '3–6 months') }}</option><option value="more-than-6-months">{{ data_get($pageContent, 'ui.form_copy.timeline_over_six', 'More than 6 months') }}</option></select></div>
          <div class="hero-captcha" id="heroCaptcha"></div>
          <div class="form-honeypot" aria-hidden="true"><label for="heroWebsite">{{ data_get($pageContent, 'ui.form_copy.honeypot_label', 'Leave this field empty') }}</label><input id="heroWebsite" name="website" type="text" tabindex="-1" autocomplete="off"></div>
          <button type="submit" class="btn btn-primary hero-form-submit" data-label="{{ data_get($pageContent, 'ui.actions.form_submit', 'Send my enquiry') }}"><span>{{ data_get($pageContent, 'ui.actions.form_submit', 'Send my enquiry') }}</span><svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></button>
          <p class="hero-form-privacy">{{ data_get($pageContent, 'ui.form_copy.privacy_text', 'We’ll use your details to respond to this enquiry. Read our') }} <a href="/privacy-policy">{{ data_get($pageContent, 'ui.form_copy.privacy_link_label', 'Privacy Policy') }}</a>.</p>
          <p class="hero-form-status" id="heroFormStatus" role="status" aria-live="polite"></p>
        </form>
      </div>
    </div>
  </div>
</section>
