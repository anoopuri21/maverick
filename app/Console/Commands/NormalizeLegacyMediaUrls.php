<?php

namespace App\Console\Commands;

use App\Support\PublicContentCache;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class NormalizeLegacyMediaUrls extends Command
{
    protected $signature = 'media:normalize-legacy-domain {--confirm : Rewrite verified image references after reviewing the dry run}';

    protected $description = 'Find old demo-domain image references and convert verified public-storage images to relative URLs';

    private int $found = 0;

    private int $missing = 0;

    private int $updated = 0;

    private int $conflicts = 0;

    public function handle(): int
    {
        $this->found = $this->missing = $this->updated = $this->conflicts = 0;
        $write = (bool) $this->option('confirm');
        $this->warn($write ? 'Writing verified references. Run during a content-editing freeze and back up first.' : 'Dry run: no data will be changed.');

        foreach (Schema::getTableListing() as $table) {
            if (in_array($table, config('media.schema_skip_tables', []), true)) {
                continue;
            }

            $columns = Schema::getColumns($table);
            if (! in_array('id', array_column($columns, 'name'), true)) {
                $this->warn("Skipped table without id: {$table}");
                continue;
            }

            $fields = [];
            foreach ($columns as $column) {
                $type = strtolower($column['type_name'] ?? $column['type'] ?? '');
                if ($column['name'] !== 'source_url' && (str_contains($type, 'char') || str_contains($type, 'text') || str_contains($type, 'json'))) {
                    $fields[] = $column['name'];
                }
            }
            if ($fields === []) {
                continue;
            }

            DB::table($table)->select(array_merge(['id'], $fields))->orderBy('id')->chunkById(100, function ($rows) use ($table, $fields, $write): void {
                foreach ($rows as $row) {
                    $changes = [];
                    $originals = [];
                    foreach ($fields as $field) {
                        $value = $row->{$field};
                        if (! is_string($value) || stripos($value, 'demo.vsinfosys.in') === false) {
                            continue;
                        }
                        $context = "{$table}.{$field} #{$row->id}";
                        $replacement = $this->normalizeValue($value, $context);
                        if ($replacement !== $value) {
                            $changes[$field] = $replacement;
                            $originals[$field] = $value;
                        }
                    }
                    if (! $write || $changes === []) {
                        continue;
                    }
                    $saved = DB::transaction(function () use ($table, $row, $originals, $changes): bool {
                        $current = DB::table($table)->where('id', $row->id)->lockForUpdate()->first();
                        if (! $current) {
                            return false;
                        }
                        foreach ($originals as $field => $original) {
                            if ($current->{$field} !== $original) {
                                return false;
                            }
                        }
                        DB::table($table)->where('id', $row->id)->update($changes);

                        return true;
                    });
                    if ($saved) {
                        $this->updated++;
                    } else {
                        $this->conflicts++;
                        $this->error("Changed concurrently; left untouched: {$table} #{$row->id}");
                    }
                }
            }, 'id');
        }

        if ($write && $this->updated > 0) {
            PublicContentCache::flush();
        }
        $this->line("Verified references: {$this->found}; missing or unsafe: {$this->missing}; rows updated: {$this->updated}; conflicts: {$this->conflicts}.");
        $this->comment('After writing, clear application/settings caches and verify the public URLs.');

        return $this->missing || $this->conflicts ? self::FAILURE : self::SUCCESS;
    }

    private function normalizeValue(string $value, string $context): string
    {
        if (json_validate($value)) {
            // Edit only JSON string values, preserving every other byte and type.
            return preg_replace_callback(
                '~"(?:\\\\.|[^"\\\\])*"(\s*:)?~',
                function (array $match) use ($context): string {
                    if (! empty($match[1])) {
                        return $match[0];
                    }
                    $decoded = json_decode($match[0], true, flags: JSON_THROW_ON_ERROR);
                    $normalized = $this->normalizeString($decoded, $context);

                    return $normalized === $decoded ? $match[0] : json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
                },
                $value
            ) ?? $value;
        }

        return $this->normalizeString($value, $context);
    }

    private function normalizeString(string $value, string $context): string
    {
        // Standalone image fields and JSON string values, not arbitrary links or prose.
        if (preg_match('~^https?://demo\.vsinfosys\.in/storage/[^\s<>"\']+$~i', $value)) {
            return $this->normalizeUrl($value, $context);
        }

        // In rich HTML only img src is changed; hrefs and third-party URLs are untouched.
        return preg_replace_callback('~(<img\b[^>]*?\bsrc\s*=\s*)(["\'])(https?://demo\.vsinfosys\.in/storage/[^"\']+)\2~i',
            fn (array $match): string => $match[1].$match[2].$this->normalizeUrl($match[3], $context).$match[2],
            $value) ?? $value;
    }

    private function normalizeUrl(string $url, string $context): string
    {
        $parts = parse_url(html_entity_decode($url, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $path = $parts['path'] ?? '';
        $relative = rawurldecode(substr($path, strlen('/storage/')));
        $segments = explode('/', $relative);
        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        if (! in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'svg', 'bmp'], true)) {
            return $url;
        }
        if (str_contains($relative, "\0") || str_contains($relative, '\\') || array_intersect($segments, ['', '.', '..']) !== [] || ! Storage::disk('public')->exists($relative)) {
            $this->missing++;
            $this->warn("Missing or unsafe: {$context} — {$url}");
            return $url;
        }

        $this->found++;
        $this->line("Verified: {$context} — {$url}");
        return preg_replace('~^https?://demo\.vsinfosys\.in(?=/storage/)~i', '', $url) ?? $url;
    }
}
