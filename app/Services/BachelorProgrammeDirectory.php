<?php

namespace App\Services;

use App\Models\Program;
use App\Models\ProgramCategory;
use App\Support\BachelorLandingPageOptions;
use Illuminate\Support\Str;

class BachelorProgrammeDirectory
{
    /**
     * Build the public Bachelor directory from the same active programme records
     * used by the programme listing. No copy of the catalogue is stored in page
     * settings, so admin edits take effect on the next request.
     *
     * @return array{rows: list<array{name: string, institution: string, subject: string, filter: string}>, filters: list<array{label: string, count: int}>}
     */
    public function get(): array
    {
        $rows = Program::query()
            ->where('is_active', true)
            ->whereHas('programCategory', fn ($query) => $query->whereIn('slug', [
                ProgramCategory::BACHELOR_SLUG,
                ProgramCategory::BACHELORS_SLUG,
            ]))
            ->hasPublicSlug()
            ->with([
                'programCategory:id,slug',
                'universityPartner:id,name',
            ])
            ->orderBy('sort_order')
            ->orderBy('title')
            ->get()
            ->map(fn (Program $program): array => $this->present($program))
            ->values()
            ->all();

        $filterOrder = array_keys(BachelorLandingPageOptions::subjectFilters());
        $presentFilters = array_unique(array_column($rows, 'filter'));
        $filters = [];

        foreach ($filterOrder as $label) {
            if (! in_array($label, $presentFilters, true)) {
                continue;
            }

            $filters[] = [
                'label' => $label,
                'count' => count(array_filter($rows, fn (array $row): bool => $row['filter'] === $label)),
            ];
        }

        return [
            'rows' => $rows,
            'filters' => $filters,
        ];
    }

    /** @return array{name: string, institution: string, subject: string, filter: string} */
    private function present(Program $program): array
    {
        $subject = $this->subjectFor($program);

        return [
            'name' => (string) $program->title,
            'institution' => (string) ($program->universityPartner?->name ?? ''),
            'subject' => $subject,
            'filter' => $subject,
        ];
    }

    private function subjectFor(Program $program): string
    {
        $title = Str::lower(trim($program->title.' '.$program->level));

        return match (true) {
            Str::contains($title, ['psychology']) => 'Psychology',
            Str::contains($title, ['marketing']) => 'Marketing',
            Str::contains($title, ['finance', 'accounting']) => 'Finance & accounting',
            Str::contains($title, ['human resource', 'hrm']) => 'Human resources',
            Str::contains($title, ['information system', 'management information', 'computer science', 'information technology', 'cyber']) => 'IT & information systems',
            Str::contains($title, ['economics']) => 'Economics',
            Str::contains($title, ['tourism', 'hospitality']) => 'Hospitality & tourism',
            Str::contains($title, ['business', 'management', 'commerce', 'project management']) => 'Business management',
            default => 'Other subjects',
        };
    }
}
