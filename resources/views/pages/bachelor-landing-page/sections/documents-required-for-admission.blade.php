<!-- ============ DOCUMENTS REQUIRED FOR ADMISSION ============ -->
<section class="theme-light bachelor-documents" id="admission-documents" aria-labelledby="admission-documents-title">
  <div class="container">
    <span class="eyebrow reveal">{{ data_get($pageContent, 'ui.eyebrows.documents', 'Admissions checklist') }}</span>
    <div class="mask"><h2 class="section-title mask__inner" id="admission-documents-title">{{ data_get($pageContent, 'documents.heading', 'Documents Required for Admission') }}</h2></div>
    <p class="section-lede reveal">{{ data_get($pageContent, 'documents.intro', 'Use this as a preparation checklist. Your written offer confirms the final documents for your chosen route.') }}</p>
    <div class="bachelor-documents__grid">
      @foreach(data_get($pageContent, 'documents.groups', []) as $group)
      <article class="bachelor-document-card reveal card-3d">
        <span class="bachelor-document-card__number">{{ $group['number'] ?? '' }}</span>
        <h3>{{ $group['title'] ?? '' }} @if(filled($group['qualifier'] ?? null))<small>{{ $group['qualifier'] }}</small>@endif</h3>
        <ul>
          @foreach($group['items'] ?? [] as $item)
          <li>{{ $item['text'] ?? '' }}</li>
          @endforeach
        </ul>
      </article>
      @endforeach
    </div>
    <p class="bachelor-documents__fine-print">{{ data_get($pageContent, 'documents.note', 'The final list is confirmed in your written offer — requirements vary by track.') }}</p>
  </div>
</section>
