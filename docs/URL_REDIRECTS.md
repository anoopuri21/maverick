# Admin-managed URL redirects

SEO administrators can manage redirects from **Admin → Site Settings → URL Redirects**. Each entry contains an old same-site path and its destination path (for example, `/old-page` → `/new-page`). Paths are normalized to lowercase with no trailing slash, except `/`. Query strings and fragments are not part of the configured path; incoming query strings are preserved. Redirects are permanent **301** responses for GET and HEAD requests.

The database is the source of truth for redirects managed in the panel. Creating, editing, or deleting a panel redirect regenerates only the block between `# BEGIN MANAGED SEO REDIRECTS` and `# END MANAGED SEO REDIRECTS` in `public/.htaccess`; leave these markers in place and do not edit generated rules by hand. Existing canonical-origin and manually maintained legacy redirect rules outside the block are preserved.

**Import from .htaccess** scans the complete file, adds compatible rules missing from the database, recognizes exact matches, and leaves destination conflicts unchanged. This button does not write to the file. When an admin adds, edits, or deletes a redirect, the managed block is regenerated; any matching compatible legacy rule for that source is moved out of the legacy section so it cannot shadow the admin change. Unsupported, canonicalization, and front-controller rules are preserved. Repeating an import is safe and does not create duplicate rows.

The importer deliberately accepts only anchored exact-path rules with a literal same-site path destination and the flags `[R=301,L,NC]`; a single `RewriteCond %{REQUEST_METHOD} ^(GET|HEAD)$ [NC]` is also allowed. A trailing slash on the source is optional. Query-string destinations, external/host redirects, regular-expression captures or wildcards, non-301 status codes, extra flags, and more complex conditions are not representable by the current database model and are skipped. Existing database sources with a different destination are reported as conflicts and never overwritten. Review the notification counts after importing; handle skipped or conflicting rules manually and preserve system/canonicalization rules.

## Server requirements

- Automatic activation works on Apache/LiteSpeed deployments with `mod_rewrite` and `AllowOverride` configured for `.htaccess`.
- The PHP account needs permission to replace `public/.htaccess` and create the synchronization lock under `storage/framework/`. Configure ownership/access for the application account; do not make the whole web root world-writable.
- The repository's Nginx example does not read `.htaccess`. Nginx deployments need a separate server-level redirect mechanism.

## Recovery

If the admin panel reports that a redirect was saved but `.htaccess` could not be synchronized, the database change remains saved but may not be active. Restore the correct file ownership/permissions or restore the single pair of managed markers, then retry by saving a panel redirect or regenerate the block during deployment. **Import from .htaccess** only imports and compares; it does not retry the write. Back up `public/.htaccess` before manual recovery and preserve all unrelated content.
