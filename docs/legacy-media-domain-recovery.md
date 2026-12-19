# Recover legacy demo-domain images

The blog/news rich editor previously stored absolute URLs in content. Changing
`APP_URL` does not update existing database values. Media Library and rich-editor
uploads now use root-relative public-disk URLs, so future domain changes do not
embed the current host. The disk must remain accessible at `/storage`.

## Production procedure

1. Schedule a content-editing freeze. Back up the **database and all of
   `storage/app/public`**, including `insight-content-images` and
   `blog-content-images` (not just `media`). Verify the backups can be restored.
2. Deploy the release. Check production `.env` has `APP_URL=https://mbalondon.org.uk`
   and no stale `ASSET_URL`; refresh configuration with
   `php artisan optimize:clear && php artisan config:cache`. Do not change local
   or staging domains to the production domain.
3. Verify `public/storage` points to `storage/app/public` and the web server can
   serve the files. Run `php artisan storage:link` if the link is absent; inspect
   any existing conflicting path instead of overwriting it.
4. Run `php artisan media:normalize-legacy-domain` and save/review the inventory.
   This is a dry run. It scans string, text and JSON columns in tables with an
   `id`, excluding the configured operational tables and `source_url` audit
   fields. Each verified or missing reference is reported with table, field and
   row ID. A nonzero exit means missing/unsafe files or concurrent edits.
5. Restore missing files from a trusted backup to their matching public-storage
   paths, then repeat the dry run. A database URL change cannot restore files.
   Unsupported formats, CSS, `srcset`, unquoted attributes, links and tables without
   an `id` require manual review; this command intentionally does not rewrite them.
6. Run `php artisan media:normalize-legacy-domain --confirm` during the editing
   freeze. Only old `http(s)://demo.vsinfosys.in/storage/` image URLs whose files
   exist on the public disk are changed, in standalone values or quoted `img src`
   attributes. Other origins, hyperlinks and missing files are left untouched.
   The command is repeatable; it may update verified rows even when other images
   are missing. A nonzero exit requires reviewing output and re-running after
   resolving problems. It checks old values before writing to avoid overwriting
   a concurrent edit. Restore the database backup if rollback is required.
7. Run `php artisan optimize:clear && php artisan config:cache` to clear settings
   and view caches, then verify affected blog/news and other pages, sample actual
   image responses, admin image previews, and a new rich-editor upload. Relative
   storage URLs require the live domain to serve the same public disk.

The command is deliberately not a migration run on deploy: it must only run after
the production storage and backup are checked. It never downloads or deletes files.
