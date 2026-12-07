# Admin-managed URL redirects

SEO administrators can manage redirects from **Admin → Site Settings → URL Redirects**. Each entry contains an old same-site path and its destination path (for example, `/old-page` → `/new-page`). Paths are normalized to lowercase with no trailing slash, except `/`. Query strings and fragments are not part of the configured path; incoming query strings are preserved. Redirects are permanent **301** responses for GET and HEAD requests.

The database is the source of truth. The application regenerates only the block between `# BEGIN MANAGED SEO REDIRECTS` and `# END MANAGED SEO REDIRECTS` in `public/.htaccess`; leave these markers in place and do not edit the generated rules by hand. Existing canonical-origin and manually maintained legacy redirect rules are outside the managed block.

## Server requirements

- Automatic activation works on Apache/LiteSpeed deployments with `mod_rewrite` and `AllowOverride` configured for `.htaccess`.
- The PHP account needs permission to replace `public/.htaccess` and create the synchronization lock under `storage/framework/`. Configure ownership/access for the application account; do not make the whole web root world-writable.
- The repository's Nginx example does not read `.htaccess`. Nginx deployments need a separate server-level redirect mechanism.

## Recovery

If the admin panel reports that a redirect was saved but `.htaccess` could not be synchronized, the database change remains saved but may not be active. Restore the correct file ownership/permissions or restore the single pair of managed markers, then use **Sync .htaccess** from the redirects list to regenerate the block from the database. Back up `public/.htaccess` before manual recovery and preserve all content outside the managed markers.
