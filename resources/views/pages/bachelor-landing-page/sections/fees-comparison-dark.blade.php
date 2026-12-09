{{-- Bachelor fee comparison reuses the maintained Global Bachelor's Pathway comparison data and markup. --}}
@include('pages.global-bachelors-pathway.comparison', [
    'comparison' => $bachelorFeesComparison,
    'comparisonHeading' => "Bachelor's Degree Fees in UAE & GCC: Compare Study Costs",
    'bachelorFeesSection' => true,
])
