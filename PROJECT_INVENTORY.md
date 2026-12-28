# Project inventory

Authoritative source: `perpustakaan(7).zip`, preserved unchanged outside the migration workspace. Original native entry points were `index.php` (root forwarding), `public/index.php`, `public/file_pdf.php`, `public/reader_api.php`, `public/login.php`, `public/logout.php`, plus ten admin/member redirect files.

The native backend loaded `bootstrap.php` → PDO configuration/functions → one action dispatcher and view branches. `backend/social.php` supplied community mutations. Native sessions, manual CSRF, manual HTTP headers and manual JSON/PDF output controlled the request lifecycle.

Active capabilities: registration/login/logout/password; user activation and member administration; category/book/copy CRUD; catalogue search/filter/detail; active/history loans and requests; direct borrowing, approval/rejection/cancellation/return; private PDF uploads/ranges; reader state/bookmarks; personal shelf/profile; study memberships/topics/replies; reviews/ratings/reports/moderation. These are implemented operations, with execution evidence described in TEST_REPORT.md.

Inactive/incomplete source: fifteen zero-byte scaffolding files under backend/actions, auth, config/app.php, helpers, middleware and sidebar views. Their names did not prove implementation. No separate guest/reader account role exists in the actual schema: roles are `admin` and `anggota`; visitors are unauthenticated. No additional role was invented. Optional catalogue seed is inactive unless explicitly imported. Root node_modules/three is a duplicate distribution; active browser imports use public/assets/js/vendor instead. It is omitted from the final runnable package; served distributions remain unchanged.

Dependencies: CodeIgniter 4.7.5, PHP 8.2+, Composer lockfile; preserved Three.js 0.180.0 and PDF.js 3.11.174 browser distributions. Node/linkedom are optional QA tools, not production runtime dependencies. Original PDF.js already passes isEvalSupported:false in both active getDocument calls. Asset libraries retain their original notices; see THIRD_PARTY.md.

Security observations: native code already had parameter binding, session rotation, ownership checks, rate limiting, upload magic/MIME checks, private file naming and active-loan authorization. These were retained or moved into framework filters/services. Runtime bookmark-table DDL was removed from HTTP processing. Source PDF storage moves to writable/uploads/pdf. No original database connection secret was present in the ZIP; the fallback used local root with no password.

Performance observations: duplicated Three.js source is not needed at runtime; community replies already use a batched window query; reader already has bounded textures, disposal and demand rendering. No visual downscaling was introduced. Existing queries remain bound through a CI repository facade; some presentation-oriented query composition remains in preserved views and is documented technical debt.

Compatibility: legacy index.php?page= URLs and virtual `.php` reader/logout endpoints are registered in CI. Primary native scripts are not shipped as alternate entry points. New page/ and actions/ routes are explicit and auto-routing is disabled. Assets, base URLs and fragment links are handled without changing the layout.

## Inventory counts

Original: 1324 files, 55,306,734 bytes. Preserved public assets: 123 files. Schema: 15 application tables plus CI migrations history.

## Original file inventory

See `docs/original-file-inventory.txt` for every relative filename and byte size. SHA-256 values for all frontend assets are in `docs/original-asset-sha256.json`.

## Final structure

```text
app/Config, Controllers, Filters, Models, Services, Helpers, Views, Database
public/index.php, .htaccess, assets/
writable/uploads/pdf, session, logs, cache, rate-limits
database/schema.sql, demo.sql, legacy SQL references
tests/, docs/evidence/, deployment/
vendor/, composer.json, composer.lock, env, spark
```
