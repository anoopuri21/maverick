<!-- ============ ONLINE BACHELOR'S ROUTES: SEO OVERVIEW ============ -->
<section class="study-overview theme-light" id="online-degrees-uae" aria-labelledby="study-overview-title">
  <div class="bg-decor"><div class="ring-decor" style="width:420px;height:420px;right:-180px;top:10%;color:var(--color-mba-blue);"></div></div>
  <div class="container study-overview__container">
    <div class="study-overview__intro">
      <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.overview', 'Explore your options') }}</span>
      <div class="mask"><h2 class="section-title mask__inner" id="study-overview-title">{{ data_get($pageContent, 'overview.heading', 'Bachelor’s degree options for UAE and GCC students') }}</h2></div>
      <p class="section-lede reveal">{{ data_get($pageContent, 'overview.intro', 'Explore an online BBA from Rushford alongside selected BSc programmes listed by Girne American University (GAU) in North Cyprus. Compare subject options, study arrangements and entry information, then confirm the current details for your preferred programme directly with its awarding institution.') }}</p>
      <p class="study-overview__copy reveal">{{ data_get($pageContent, 'overview.secondary', 'Your best-fit route depends on your academic background, interests and plans. A UWS partner listing also names BA Global Business (Level 9), while applicants with previous study can ask about top-up eligibility. Confirm the award, delivery arrangements and entry decision with the relevant institution before applying.') }}</p>
    </div>

    <div class="degree-model-wrap reveal--scale">
      <div class="degree-model" role="img" aria-label="{{ data_get($pageContent, 'ui.overview_graphic.aria_label', 'Three-dimensional illustration of a university degree credential connected to study destinations across the Gulf') }}">
        <div class="degree-model__orbit degree-model__orbit--one"></div>
        <div class="degree-model__orbit degree-model__orbit--two"></div>
        <div class="degree-model__credential">
          <div class="degree-model__seal"><svg class="icon"><use href="#i-cap"/></svg></div>
          <span class="degree-model__overline">{{ data_get($pageContent, 'ui.overview_graphic.overline', 'A degree journey, made clear') }}</span>
          <strong>{{ data_get($pageContent, 'ui.overview_graphic.credential_top', 'YOUR') }}<br>{{ data_get($pageContent, 'ui.overview_graphic.credential_bottom', 'DEGREE') }}</strong>
          <span class="degree-model__rule"></span>
          <span class="degree-model__issuer">{{ data_get($pageContent, 'ui.overview_graphic.issuer', 'Compare the awarding institution') }}<br><b>{{ data_get($pageContent, 'ui.overview_graphic.issuer_note', 'Check programme-specific details') }}</b></span>
        </div>
        <span class="degree-model__node degree-model__node--dubai">{{ data_get($pageContent, 'ui.overview_graphic.city_one', 'Dubai') }}</span>
        <span class="degree-model__node degree-model__node--riyadh">{{ data_get($pageContent, 'ui.overview_graphic.city_two', 'Riyadh') }}</span>
        <span class="degree-model__node degree-model__node--doha">{{ data_get($pageContent, 'ui.overview_graphic.city_three', 'Doha') }}</span>
        <span class="degree-model__node degree-model__node--muscat">{{ data_get($pageContent, 'ui.overview_graphic.city_four', 'Muscat') }}</span>
        <span class="degree-model__spark degree-model__spark--one"></span>
        <span class="degree-model__spark degree-model__spark--two"></span>
      </div>
      <p class="degree-model-caption"><span></span> {{ data_get($pageContent, 'ui.overview_graphic.caption', 'Explore bachelor’s routes available to students in the UAE and GCC.') }}</p>
    </div>

    <div class="study-overview__guide reveal" aria-labelledby="study-guide-title">
      <div class="study-overview__guide-heading">
        <span class="study-overview__guide-kicker">{{ data_get($pageContent, 'ui.overview_guide.kicker', 'Your degree checklist') }}</span>
        <h3 id="study-guide-title">{{ data_get($pageContent, 'ui.overview_guide.heading', 'What to compare before choosing a bachelor’s programme') }}</h3>
        <p>{{ data_get($pageContent, 'ui.overview_guide.intro', 'Use these four questions to assess which route best fits your goals, schedule and academic background.') }}</p>
      </div>
      <ul>
        <li><span>01</span><p><strong>{{ data_get($pageContent, 'ui.overview_guide.award_label', 'Award and university') }}:</strong> {{ data_get($pageContent, 'ui.overview_guide.award_text', 'confirm the awarding institution and exact degree title.') }}</p></li>
        <li><span>02</span><p><strong>{{ data_get($pageContent, 'ui.overview_guide.format_label', 'Study format') }}:</strong> {{ data_get($pageContent, 'ui.overview_guide.format_text', 'ask about live classes, weekly workload, assessments and student support.') }}</p></li>
        <li><span>03</span><p><strong>{{ data_get($pageContent, 'ui.overview_guide.entry_label', 'Entry route') }}:</strong> {{ data_get($pageContent, 'ui.overview_guide.entry_text', 'have diplomas, HNDs or previous credits checked against the university\'s requirements.') }}</p></li>
        <li><span>04</span><p><strong>{{ data_get($pageContent, 'ui.overview_guide.cost_label', 'Total cost') }}:</strong> {{ data_get($pageContent, 'ui.overview_guide.cost_text', 'request the full fee and instalment plan in writing before you enrol.') }}</p></li>
      </ul>
    </div>

    <div class="study-overview__cta reveal">
      <a class="btn btn-primary hover-target" href="#programmes">{{ data_get($pageContent, 'ui.actions.overview_primary', 'Compare degree routes') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      <a class="study-overview__text-link" href="#route-checklist">{{ data_get($pageContent, 'ui.actions.overview_secondary', 'Review route details') }}</a>
    </div>

    <div class="study-route-cards">
      <article class="study-route-card reveal card-3d">
        <span class="study-route-card__number">01</span>
        <div class="icon-badge"><svg class="icon"><use href="#i-briefcase"/></svg></div>
        <h3>{{ data_get($pageContent, 'ui.overview_routes.bba_title', 'Online BBA in the UAE') }}</h3>
        <p>{{ data_get($pageContent, 'ui.overview_routes.bba_text', 'Explore Rushford Business School’s online BBA, delivered with live lectures and listed at 20–24 months. Ask Rushford or admissions to confirm the current specialisation choices, programme length and entry requirements for your intake.') }}</p>
        <a href="#programmes">{{ data_get($pageContent, 'ui.overview_routes.bba_link', 'View the BBA route') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </article>
      <article class="study-route-card reveal card-3d">
        <span class="study-route-card__number">02</span>
        <div class="icon-badge"><svg class="icon"><use href="#i-book"/></svg></div>
        <h3>{{ data_get($pageContent, 'ui.overview_routes.gau_title', 'GAU BSc programmes') }}</h3>
        <p>{{ data_get($pageContent, 'ui.overview_routes.gau_text', 'Review the GAU BSc titles in the catalogue. Business & Economics faculty programmes require classroom attendance; confirm location, duration, entry and intake availability for your chosen degree with GAU.') }}</p>
        <a href="#catalogue">{{ data_get($pageContent, 'ui.overview_routes.gau_link', 'Browse the programme catalogue') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </article>
      <article class="study-route-card reveal card-3d">
        <span class="study-route-card__number">03</span>
        <div class="icon-badge"><svg class="icon"><use href="#i-layers"/></svg></div>
        <h3>{{ data_get($pageContent, 'ui.overview_routes.additional_title', 'Additional award and top-up enquiries') }}</h3>
        <p>{{ data_get($pageContent, 'ui.overview_routes.additional_text', 'A UWS partner listing names BA Global Business (Level 9), but does not establish it as a BA (Hons) route or confirm current delivery details. Ask UWS to verify the exact award and arrangement. Diploma, HND and university-credit holders can also request an individual top-up review.') }}</p>
        <a href="#programmes">{{ data_get($pageContent, 'ui.overview_routes.additional_link', 'Check routes and entry points') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
      </article>
    </div>

    <div class="study-overview__footer reveal">
      <svg class="icon"><use href="#i-shield"/></svg>
      <p><strong>{{ data_get($pageContent, 'ui.overview_footer.lead', 'Comparing a bachelor’s route in the UAE or GCC?') }}</strong> {{ data_get($pageContent, 'ui.overview_footer.text', 'Check the awarding institution, exact programme, study format, entry requirements, full fee and refund terms in writing before you decide.') }}</p>
      <a href="#route-checklist">{{ data_get($pageContent, 'ui.actions.overview_secondary', 'Review route details') }} <svg class="icon" aria-hidden="true"><use href="#i-arrow"/></svg></a>
    </div>
  </div>
</section>
