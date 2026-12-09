<?php

namespace App\Support;

final class BachelorLandingPageContentDefaults
{
    /**
     * Complete original landing-page copy, plus the later editable interface
     * labels. These defaults are shared by the public render, admin form and
     * settings migration so a partially populated settings row cannot hide a
     * section or leave its repeaters empty.
     *
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $content = require config_path('bachelor_landing_page/base.php');

        foreach (['microcopy.php', 'remaining.php'] as $file) {
            $content = self::merge($content, require config_path('bachelor_landing_page/'.$file));
        }

        return $content;
    }

    /**
     * Fill missing settings while preserving saved scalar values and explicit
     * empty lists. This is used at render time so an administrator can remove
     * a repeatable block intentionally.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    public static function merge(array $defaults, array $saved): array
    {
        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $saved)) {
                $saved[$key] = $default;

                continue;
            }

            if (is_array($default) && is_array($saved[$key]) && ! array_is_list($default)) {
                $saved[$key] = self::merge($default, $saved[$key]);
            }
        }

        return $saved;
    }

    /**
     * One-time settings backfill: treat empty repeaters as missing original
     * content, but keep every non-empty administrator-edited value.
     *
     * @param  array<string, mixed>  $defaults
     * @param  array<string, mixed>  $saved
     * @return array<string, mixed>
     */
    public static function restoreEmptyLists(array $defaults, array $saved): array
    {
        foreach ($defaults as $key => $default) {
            if (! array_key_exists($key, $saved)) {
                $saved[$key] = $default;

                continue;
            }

            if (! is_array($default) || ! is_array($saved[$key])) {
                continue;
            }

            if (array_is_list($default)) {
                if ($default !== [] && $saved[$key] === []) {
                    $saved[$key] = $default;
                }

                continue;
            }

            $saved[$key] = self::restoreEmptyLists($default, $saved[$key]);
        }

        return $saved;
    }
}
