<!-- ============ PROGRAMME DIRECTORY ============ -->
<section class="theme-dark catalogue-section" id="catalogue" aria-labelledby="catalogue-title">
  <div class="bg-decor" aria-hidden="true">
    <div class="catalogue-glow catalogue-glow--one"></div>
    <div class="catalogue-glow catalogue-glow--two"></div>
    <div class="catalogue-grid-lines"></div>
  </div>
  <div class="container">
    <div class="catalogue-heading">
      <div class="catalogue-heading__copy">
        <span class="catalogue-kicker"><span aria-hidden="true"></span> {{ data_get($pageContent, 'ui.eyebrows.catalogue', 'Programme directory') }}</span>
        <div class="mask"><h2 class="section-title mask__inner" id="catalogue-title">{{ data_get($pageContent, 'catalogue.heading', 'Find your programme by subject') }}</h2></div>
        <p class="section-lede reveal">{{ data_get($pageContent, 'catalogue.intro', 'Explore Rushford’s listed BBA specialisations and five BSc titles in GAU programme materials. Availability and entry terms may vary by intake. A UWS partner listing also names BA Global Business (Level 9); ask UWS to confirm its award and delivery details.') }}</p>
      </div>
      <div class="catalogue-heading__index" aria-label="{{ count($catalogueRows) }} programme listings">
        <span id="catalogueTotal">{{ count($catalogueRows) }}</span>
        <small>programme<br>listings</small>
      </div>
    </div>

    <div class="catalogue-shell">
      <aside class="catalogue-sidebar" aria-label="Programme subject filters">
        <div class="catalogue-sidebar__title">
          <span>Browse subjects</span>
          <span class="catalogue-sidebar__hint">Select one to filter</span>
        </div>
        <div class="filters" role="group" aria-label="Filter programmes by subject">
          <button type="button" class="filter-btn active" data-filter="all" aria-pressed="true"><span>All subjects</span><span class="filter-count" data-count="all">13</span></button>
          <button type="button" class="filter-btn" data-filter="Business management" aria-pressed="false"><span>Business management</span><span class="filter-count" data-count="Business management">4</span></button>
          <button type="button" class="filter-btn" data-filter="Marketing" aria-pressed="false"><span>Marketing</span><span class="filter-count" data-count="Marketing">2</span></button>
          <button type="button" class="filter-btn" data-filter="Finance & accounting" aria-pressed="false"><span>Finance &amp; accounting</span><span class="filter-count" data-count="Finance & accounting">1</span></button>
          <button type="button" class="filter-btn" data-filter="Economics" aria-pressed="false"><span>Economics</span><span class="filter-count" data-count="Economics">1</span></button>
          <button type="button" class="filter-btn" data-filter="Human resources" aria-pressed="false"><span>Human resources</span><span class="filter-count" data-count="Human resources">1</span></button>
          <button type="button" class="filter-btn" data-filter="IT & information systems" aria-pressed="false"><span>IT &amp; information systems</span><span class="filter-count" data-count="IT & information systems">2</span></button>
          <button type="button" class="filter-btn" data-filter="Hospitality & tourism" aria-pressed="false"><span>Hospitality &amp; tourism</span><span class="filter-count" data-count="Hospitality & tourism">2</span></button>
        </div>
        <p class="catalogue-sidebar__note">Course availability is set by each institution. Confirm the current programme and intake before applying.</p>
      </aside>

      <div class="catalogue-results">
        <div class="catalogue-results__top">
          <div>
            <span class="catalogue-results__eyebrow">Browse the listings</span>
            <h3>Programme catalogue</h3>
          </div>
          <span class="catalogue-results__count" id="catalogueCount" role="status" aria-live="polite">Showing {{ count($catalogueRows) }} programmes</span>
        </div>
        <div class="table-wrap">
          <table id="catalogueTable">
            <thead><tr><th scope="col">Programme</th><th scope="col">Institution</th><th scope="col">Subject area</th></tr></thead>
            <tbody>
              @foreach($catalogueRows as $row)
              <tr data-subject="{{ $row['filter'] ?? $row['subject'] ?? '' }}">
                <td>{{ $row['name'] ?? '' }}</td>
                <td>{{ $row['institution'] ?? '' }}</td>
                <td>{{ $row['subject'] ?? '' }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <p class="catalogue-results__footnote"><span aria-hidden="true">i</span>Programme titles are listed for comparison; confirm current availability, award details and entry requirements with the institution.</p>
      </div>
    </div>
  </div>
</section>
