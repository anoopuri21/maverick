<?php

namespace App\Services;

use App\Models\Redirect;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class HtaccessRedirectSynchronizer
{
    private const BEGIN_MARKER = '# BEGIN MANAGED SEO REDIRECTS';

    private const END_MARKER = '# END MANAGED SEO REDIRECTS';

    public function __construct(
        private readonly ?string $filePath = null,
        private readonly ?string $lockFilePath = null,
    ) {}

    /** Normalize a same-site URL path and reject syntax unsafe for .htaccess. */
    public function normalizePath(string $value): string
    {
        if (preg_match('/[\x00-\x1F\x7F]/', $value)) {
            throw new RuntimeException('Enter a valid URL path.');
        }

        $path = trim($value);

        if ($path === '') {
            throw new RuntimeException('Enter a valid URL path.');
        }

        $path = str_starts_with($path, '/') ? $path : '/'.$path;

        if (str_contains($path, '//') || ! preg_match('#^/[A-Za-z0-9._~-]*(/[A-Za-z0-9._~-]+)*/*$#D', $path)) {
            throw new RuntimeException('Use a relative path containing only letters, numbers, hyphens, underscores, dots, tildes, or slashes.');
        }

        $segments = explode('/', trim($path, '/'));
        if (in_array('.', $segments, true) || in_array('..', $segments, true)) {
            throw new RuntimeException('Path traversal segments are not allowed.');
        }

        $path = '/'.strtolower(trim($path, '/'));

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    /** Validate a normalized redirect against duplicates, self-redirects and cycles. */
    public function validateRedirect(string $source, string $destination, ?int $ignoreId = null): array
    {
        $source = $this->normalizePath($source);
        $destination = $this->normalizePath($destination);
        $errors = [];

        if ($source === '/') {
            $errors['source_path'] = 'The homepage cannot be used as an old URL.';
        }

        if ($source === $destination) {
            $errors['destination_path'] = 'The new URL must be different from the old URL.';
        }

        if (strlen($source) > 500) {
            $errors['source_path'] = 'The old URL must be 500 characters or fewer.';
        }

        if (strlen($destination) > 2048) {
            $errors['destination_path'] = 'The new URL must be 2048 characters or fewer.';
        }

        $duplicate = Redirect::query()
            ->where('source_path', $source)
            ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists();

        if ($duplicate) {
            $errors['source_path'] = 'A redirect for this old URL already exists.';
        }

        if ($source !== '/' && $this->createsCycle($source, $destination, $ignoreId)) {
            $errors['destination_path'] = 'This redirect would create a redirect loop.';
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'source_path' => $source,
            'destination_path' => $destination,
        ];
    }

    /**
     * Import compatible, exact-path 301 rules without writing to .htaccess.
     * Only rules the current path-only database model can represent are imported.
     *
     * @return array{imported:int,matched:int,conflicts:int,unsupported:int}
     */
    public function importFromHtaccess(): array
    {
        $path = $this->filePath ?? public_path('.htaccess');
        $lockPath = $this->lockFilePath ?? storage_path('framework/htaccess-redirects.lock');
        $lock = @fopen($lockPath, 'c');

        if ($lock === false) {
            throw new RuntimeException('Could not open the redirect synchronization lock file.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock redirect synchronization.');
            }

            $contents = @file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('Could not read public/.htaccess.');
            }

            $result = ['imported' => 0, 'matched' => 0, 'conflicts' => 0, 'unsupported' => 0];
            $conditions = [];

            foreach (preg_split('/\r\n|\n|\r/', $contents) ?: [] as $line) {
                $directive = trim($line);
                if ($directive === '' || str_starts_with($directive, '#')) {
                    continue;
                }

                if (preg_match('/^RewriteCond\b/i', $directive)) {
                    $conditions[] = $directive;
                    continue;
                }

                if (preg_match('/^RewriteRule\b/i', $directive)) {
                    $parsed = $this->parseImportableRule($directive, $conditions);
                    $conditions = [];

                    if ($parsed === null) {
                        if ($this->hasRedirectFlag($directive)) {
                            $result['unsupported']++;
                        }

                        continue;
                    }

                    [$source, $destination] = $parsed;
                    $existing = Redirect::query()->where('source_path', $source)->first();
                    if ($existing !== null) {
                        $result[$existing->destination_path === $destination ? 'matched' : 'conflicts']++;
                        continue;
                    }

                    try {
                        $normalized = $this->validateRedirect($source, $destination);
                        Redirect::query()->create($normalized);
                        $result['imported']++;
                    } catch (ValidationException) {
                        $result['conflicts']++;
                    } catch (\Illuminate\Database\QueryException) {
                        // A concurrent sync may have inserted the unique source after our lookup.
                        $existing = Redirect::query()->where('source_path', $source)->first();
                        $result[$existing !== null && $existing->destination_path === $destination ? 'matched' : 'conflicts']++;
                    }

                    continue;
                }

                $conditions = [];
            }

            return $result;
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function hasRedirectFlag(string $directive): bool
    {
        if (! preg_match('/\s+\[([^\]]+)\]\s*$/', $directive, $matches)) {
            return false;
        }

        foreach (explode(',', $matches[1]) as $flag) {
            if (preg_match('/^R(?:=[^,\s]+)?$/i', trim($flag))) {
                return true;
            }
        }

        return false;
    }

    /** Parse only anchored literal paths and same-site path destinations. */
    private function parseImportableRule(string $directive, array $conditions): ?array
    {
        if ($conditions !== [] && (count($conditions) !== 1
            || ! preg_match('/^RewriteCond\s+%\{REQUEST_METHOD\}\s+\^\(GET\|HEAD\)\$\s+\[NC\]$/i', $conditions[0]))) {
            return null;
        }

        if (! preg_match('/^RewriteRule\s+(\S+)\s+(\S+)\s+\[([^\]]+)\]$/i', $directive, $matches)) {
            return null;
        }

        $flags = array_map('strtoupper', array_map('trim', explode(',', $matches[3])));
        sort($flags);
        if ($flags !== ['L', 'NC', 'R=301']) {
            return null;
        }

        $destination = $matches[2];
        if (! str_starts_with($destination, '/') || str_starts_with($destination, '//')
            || str_contains($destination, '?') || str_contains($destination, '#')) {
            return null;
        }

        $pattern = $matches[1];
        if (! str_starts_with($pattern, '^')) {
            return null;
        }

        $pattern = substr($pattern, 1);
        if (str_ends_with($pattern, '/?$')) {
            $pattern = substr($pattern, 0, -3);
        } elseif (str_ends_with($pattern, '$')) {
            $pattern = substr($pattern, 0, -1);
        } else {
            return null;
        }

        // Accept literal path characters only. Decode just the escaping emitted
        // by preg_quote for .htaccess-compatible exact paths; reject regex syntax.
        $literal = '';
        for ($index = 0, $length = strlen($pattern); $index < $length; $index++) {
            $character = $pattern[$index];
            if ($character === '\\') {
                if (++$index >= $length || ! in_array($pattern[$index], ['.', '-', '+', '[', ']', '(', ')', '{', '}', '^', '$', '|', '?', '*'], true)) {
                    return null;
                }
                $character = $pattern[$index];
            } elseif (! preg_match('#[A-Za-z0-9_~/-]#', $character)) {
                return null;
            }
            $literal .= $character;
        }

        try {
            $source = $this->normalizePath($literal);
            $normalizedDestination = $this->normalizePath($destination);
        } catch (RuntimeException) {
            return null;
        }

        // Destination case and trailing-slash behavior are significant to a
        // redirect response, so do not import rules normalization would alter.
        if ($destination !== $normalizedDestination) {
            return null;
        }

        return [$source, $normalizedDestination];
    }

    /**
     * Rebuild the managed block and, when requested by a CRUD operation, move
     * compatible exact-path legacy rules for that source into the managed block.
     */
    public function synchronize(?string $promoteLegacySourcePath = null): void
    {
        $path = $this->filePath ?? public_path('.htaccess');
        $lockPath = $this->lockFilePath ?? storage_path('framework/htaccess-redirects.lock');
        $lock = @fopen($lockPath, 'c');

        if ($lock === false) {
            throw new RuntimeException('Could not open the redirect synchronization lock file.');
        }

        try {
            if (! flock($lock, LOCK_EX)) {
                throw new RuntimeException('Could not lock redirect synchronization.');
            }

            $contents = @file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('Could not read public/.htaccess.');
            }

            if (substr_count($contents, self::BEGIN_MARKER) !== 1 || substr_count($contents, self::END_MARKER) !== 1) {
                throw new RuntimeException('The managed redirect markers are missing or duplicated; .htaccess was not changed.');
            }

            $beginPosition = strpos($contents, self::BEGIN_MARKER);
            $endPosition = strpos($contents, self::END_MARKER);
            if ($beginPosition === false || $endPosition === false || $endPosition <= $beginPosition) {
                throw new RuntimeException('The managed redirect markers are out of order; .htaccess was not changed.');
            }

            if (! $this->markerIsOnOwnLine($contents, self::BEGIN_MARKER, $beginPosition)
                || ! $this->markerIsOnOwnLine($contents, self::END_MARKER, $endPosition)) {
                throw new RuntimeException('The managed redirect markers must each occupy their own line; .htaccess was not changed.');
            }

            if ($promoteLegacySourcePath !== null) {
                $source = $this->normalizePath($promoteLegacySourcePath);
                $contents = $this->removeCompatibleLegacyRules($contents, $source);
                $beginPosition = strpos($contents, self::BEGIN_MARKER);
                $endPosition = strpos($contents, self::END_MARKER);

                if ($beginPosition === false || $endPosition === false || $endPosition <= $beginPosition) {
                    throw new RuntimeException('The managed redirect markers became invalid; .htaccess was not changed.');
                }
            }

            $lineEnding = str_contains($contents, "\r\n") ? "\r\n" : "\n";
            $managedBlock = $this->renderManagedBlock($lineEnding);
            $updated = substr($contents, 0, $beginPosition)
                .$managedBlock
                .substr($contents, $endPosition + strlen(self::END_MARKER));

            if ($updated === $contents) {
                return;
            }

            $this->replaceFileAtomically($path, $updated);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** Remove only compatible legacy rules for one source, never touching managed or complex rules. */
    private function removeCompatibleLegacyRules(string $contents, string $source): string
    {
        $lines = preg_split('/(?<=\\n)/', $contents) ?: [];
        $remove = [];
        $pendingConditions = [];
        $conditionIndexes = [];
        $insideManagedBlock = false;

        foreach ($lines as $index => $line) {
            $directive = trim($line);
            if ($directive === self::BEGIN_MARKER) {
                $insideManagedBlock = true;
                $pendingConditions = [];
                $conditionIndexes = [];
                continue;
            }

            if ($directive === self::END_MARKER) {
                $insideManagedBlock = false;
                $pendingConditions = [];
                $conditionIndexes = [];
                continue;
            }

            if ($insideManagedBlock || $directive === '' || str_starts_with($directive, '#')) {
                continue;
            }

            if (preg_match('/^RewriteCond\\b/i', $directive)) {
                $pendingConditions[] = $directive;
                $conditionIndexes[] = $index;
                continue;
            }

            if (preg_match('/^RewriteRule\\b/i', $directive)) {
                $parsed = $this->parseImportableRule($directive, $pendingConditions);
                if ($parsed !== null && $parsed[0] === $source) {
                    $remove[$index] = true;
                    foreach ($conditionIndexes as $conditionIndex) {
                        $remove[$conditionIndex] = true;
                    }
                }

                $pendingConditions = [];
                $conditionIndexes = [];
                continue;
            }

            $pendingConditions = [];
            $conditionIndexes = [];
        }

        if ($remove === []) {
            return $contents;
        }

        return implode('', array_filter(
            $lines,
            fn (string $line, int $index): bool => ! isset($remove[$index]),
            ARRAY_FILTER_USE_BOTH,
        ));
    }

    private function createsCycle(string $source, string $destination, ?int $ignoreId): bool
    {
        $visited = [$source => true];
        $next = $destination;

        for ($step = 0; $step < 1000 && $next !== '/'; $step++) {
            if (isset($visited[$next])) {
                return true;
            }

            $visited[$next] = true;
            $redirect = Redirect::query()
                ->where('source_path', $next)
                ->when($ignoreId !== null, fn ($query) => $query->whereKeyNot($ignoreId))
                ->first(['id', 'destination_path']);

            if ($redirect === null) {
                return false;
            }

            try {
                $next = $this->normalizePath($redirect->destination_path);
            } catch (Throwable) {
                // Never allow a malformed existing database record to bypass loop checks.
                return true;
            }
        }

        return $next !== '/';
    }

    private function renderManagedBlock(string $lineEnding): string
    {
        $lines = [];

        foreach (Redirect::query()->orderBy('source_path')->get(['source_path', 'destination_path']) as $redirect) {
            $source = $this->normalizePath($redirect->source_path);
            $destination = $this->normalizePath($redirect->destination_path);

            if ($source === '/' || strlen($source) > 500 || strlen($destination) > 2048 || $source === $destination) {
                throw new RuntimeException('A stored redirect is invalid; .htaccess was not changed.');
            }

            $pattern = preg_quote(ltrim($source, '/'), '#');
            $lines[] = 'RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$ [NC]';
            $lines[] = 'RewriteRule ^'.$pattern.'/?$ '.$destination.' [R=301,L,NC]';
        }

        return self::BEGIN_MARKER.$lineEnding
            .implode($lineEnding, $lines)
            .($lines === [] ? '' : $lineEnding)
            .self::END_MARKER;
    }

    private function markerIsOnOwnLine(string $contents, string $marker, int $position): bool
    {
        $lineStart = strrpos(substr($contents, 0, $position), "\n");
        $lineStart = $lineStart === false ? 0 : $lineStart + 1;
        $markerEnd = $position + strlen($marker);
        $lineEnd = strpos($contents, "\n", $markerEnd);
        $lineEnd = $lineEnd === false ? strlen($contents) : $lineEnd;

        return trim(substr($contents, $lineStart, $position - $lineStart)) === ''
            && trim(substr($contents, $markerEnd, $lineEnd - $markerEnd)) === '';
    }

    private function replaceFileAtomically(string $path, string $contents): void
    {
        $directory = dirname($path);
        $temporaryPath = @tempnam($directory, '.htaccess-redirects-');

        if ($temporaryPath === false) {
            throw new RuntimeException('Could not create a temporary .htaccess file.');
        }

        try {
            $permissions = @fileperms($path);
            if ($permissions !== false) {
                @chmod($temporaryPath, $permissions & 0777);
            }

            if (@file_put_contents($temporaryPath, $contents, LOCK_EX) === false) {
                throw new RuntimeException('Could not write the temporary .htaccess file.');
            }

            if (! @rename($temporaryPath, $path)) {
                throw new RuntimeException('Could not replace public/.htaccess. Check file ownership and permissions.');
            }
        } finally {
            if (is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
        }
    }
}
