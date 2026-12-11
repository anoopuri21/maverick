{{-- Bachelor-only override keeps fee content isolated from the shared GBP pages. --}}
@php
    $bachelorComparison = clone $bachelorFeesComparison;
    $feeOverrides = data_get($pageContent, 'fees_comparison');
    if (is_array($feeOverrides)) {
        foreach (['heading', 'cards', 'callout_label', 'callout_value', 'callout_description'] as $field) {
            if (array_key_exists($field, $feeOverrides)) {
                $bachelorComparison->{$field} = $feeOverrides[$field];
            }
        }
    }
@endphp
@include('pages.global-bachelors-pathway.comparison', [
    'comparison' => $bachelorComparison,
    'comparisonHeading' => data_get($pageContent, 'fees_comparison.heading', "Bachelor's Degree Fees in UAE & GCC: Compare Study Costs"),
    'comparisonEyebrow' => data_get($pageContent, 'ui.eyebrows.fees', 'Fees and payment details'),
    'bachelorFeesSection' => true,
])
