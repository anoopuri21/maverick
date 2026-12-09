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
      <div class="catalogue-heading__index" aria-label="{{ count($catalogueRows) }} {{ data_get($pageContent, 'ui.catalogue_ui.index_aria_label', 'programme listings') }}">
        <span id="catalogueTotal">{{ count($catalogueRows) }}</span>
        <small>{{ data_get($pageContent, 'ui.catalogue_ui.index_first_line', 'programme') }}<br>{{ data_get($pageContent, 'ui.catalogue_ui.index_second_line', 'listings') }}</small>
      </div>
    </div>

    <div class="catalogue-shell">
      <aside class="catalogue-sidebar" aria-label="Programme subject filters">
        <div class="catalogue-sidebar__title">
          <span>{{ data_get($pageContent, 'ui.catalogue_ui.browse_subjects', 'Browse subjects') }}</span>
          <span class="catalogue-sidebar__hint">{{ data_get($pageContent, 'ui.catalogue_ui.select_hint', 'Select one to filter') }}</span>
        </div>
        <div class="filters" role="group" aria-label="Filter programmes by subject">
          <button type="button" class="filter-btn active" data-filter="all" aria-pressed="true"><span>{{ data_get($pageContent, 'ui.catalogue_ui.all_subjects', 'All subjects') }}</span><span class="filter-count" data-count="all">{{ count($catalogueRows) }}</span></button>
          @foreach($catalogueFilters as $filter)
          <button type="button" class="filter-btn" data-filter="{{ $filter['label'] }}" aria-pressed="false"><span>{{ $filter['label'] }}</span><span class="filter-count" data-count="{{ $filter['label'] }}">{{ $filter['count'] }}</span></button>
          @endforeach
        </div>
        <p class="catalogue-sidebar__note">{{ data_get($pageContent, 'ui.catalogue_ui.availability_note', 'Course availability is set by each institution. Confirm the current programme and intake before applying.') }}</p>
      </aside>

      <div class="catalogue-results">
        <div class="catalogue-results__top">
          <div>
            <span class="catalogue-results__eyebrow">{{ data_get($pageContent, 'ui.catalogue_ui.browse_listings', 'Browse the listings') }}</span>
            <h3>{{ data_get($pageContent, 'ui.catalogue_ui.table_title', 'Programme catalogue') }}</h3>
          </div>
          <span class="catalogue-results__count" id="catalogueCount" role="status" aria-live="polite" data-count-prefix="{{ data_get($pageContent, 'ui.catalogue_ui.count_prefix', 'Showing') }}" data-count-singular="{{ data_get($pageContent, 'ui.catalogue_ui.count_singular', 'programme') }}" data-count-plural="{{ data_get($pageContent, 'ui.catalogue_ui.count_plural', 'programmes') }}">{{ data_get($pageContent, 'ui.catalogue_ui.count_prefix', 'Showing') }} {{ count($catalogueRows) }} {{ count($catalogueRows) === 1 ? data_get($pageContent, 'ui.catalogue_ui.count_singular', 'programme') : data_get($pageContent, 'ui.catalogue_ui.count_plural', 'programmes') }}</span>
        </div>
        <div class="table-wrap">
          <table id="catalogueTable">
            <thead><tr><th scope="col">{{ data_get($pageContent, 'ui.catalogue_ui.programme_column', 'Programme') }}</th><th scope="col">{{ data_get($pageContent, 'ui.catalogue_ui.institution_column', 'Institution') }}</th><th scope="col">{{ data_get($pageContent, 'ui.catalogue_ui.subject_column', 'Subject area') }}</th></tr></thead>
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
        <p class="catalogue-results__footnote"><span aria-hidden="true">i</span>{{ data_get($pageContent, 'ui.catalogue_ui.footnote', 'Programme titles are listed for comparison; confirm current availability, award details and entry requirements with the institution.') }}</p>
      </div>
    </div>
  </div>
</section>
