<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class OpenPosition extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'department',
        'location',
        'employment_type',
        'summary',
        'description',
        'responsibilities',
        'requirements',
        'salary_range',
        'is_active',
        'sort_order',
        'closed_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
        'closed_at' => 'date',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $position) {
            $position->title = trim((string) ($position->title ?? ''));
            $slug = trim((string) ($position->slug ?? ''));

            if ($slug === '') {
                $slug = Str::slug($position->title) ?: 'open-position';
            }

            // The unique index includes soft-deleted rows. Reserve their slugs
            // for every write path, not only for slugs generated from titles.
            $position->slug = static::uniqueSlug($slug, $position);
        });
    }

    /**
     * Restrict a query to published positions.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Active positions which have not reached their closing date.
     */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->active()->where(function ($query) {
            $query->whereNull('closed_at')
                ->orWhere('closed_at', '>=', today());
        });
    }

    private static function uniqueSlug(string $baseSlug, self $position): string
    {
        $slug = $baseSlug;
        $suffix = 1;

        while (
            static::withTrashed()
                ->where('slug', $slug)
                ->where('id', '!=', $position->id ?? 0)
                ->exists()
        ) {
            $slug = $baseSlug.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }
}
