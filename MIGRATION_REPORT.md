# Engineering migration report

## Result

IMPLEMENTED and locally VERIFIED: a runnable CodeIgniter **4.7.5** application, with PHP **8.2+** requirement. Final acceptance ran on actual XAMPP Apache/PHP 8.2.12 with isolated MariaDB 10.4.32. All 60 HTTP/database scenarios passed; 13 PHPUnit cases passed; four original frontend regression groups passed; 21 normalized page comparisons passed.

The primary lifecycle is public/index.php → CI Boot → route collection → filters → controller → service/model/repository → CI view/response. No backend/bootstrap.php, native actions.php router or standalone PDF/API PHP endpoint remains responsible for application behavior. Legacy URL forms are registered in CodeIgniter Routes.php to keep the frontend unchanged. Clean page/action aliases also exist. Auto-routing is off.

## Architecture

- Controllers: Pages renders the preserved page views; Actions invokes only an allowlisted service method selected by CI routes; Reader returns JSON/PDF responses.
- Filters: framework CSRF globally; AccessFilter verifies the database-backed active user and role; ResponseSecurity initializes CI session and adds response headers/CSP.
- Models: UserModel uses framework Model/Query Builder. ReadingEntitlement uses Query Builder for the active member/loan/book join. LibraryRepository executes retained bound SQL and framework transactions; QueryResult adapts read results for old presentation helpers.
- Services: AuthService (four operations), CatalogService (five), LoanService (five), DocumentService (two), CommunityService (thirteen). Authentication resolves the active user once per request. UI formatting helpers delegate data access to the CI repository.
- Sessions, validation, security tokens, redirects, JSON, logging, migrations and error dispatch use framework components. Existing bcrypt hashes and identity relationships remain compatible.

## Preserved scope

All sixteen page types and twenty-nine state-changing operations were migrated. Account administration, catalogue/copies/categories, borrowing/request decisions/history, member shelf/profile, private digital collection, 3D reader, progress/bookmarks and community/moderation remain present. There was no intentional visual redesign, asset recompression, quality downgrade, removed animation or placeholder replacement. All 123 frontend assets match the original SHA-256 manifest.

## Intentional internal changes / fixes

1. Private PDFs now live under writable/uploads/pdf. Native URL names resolve to Reader controller methods.
2. Every protected route passes role filters. Reader authorization is also checked for each PDF/API request, including ranges and expired/returned loans.
3. CI session-backed CSRF uses the original field/header contract. Token regeneration occurs at authentication transitions; per-request regeneration is disabled to allow concurrent reader saves and multiple forms. Native session_start/session_destroy flows were replaced.
4. Bookmark DDL moved to an explicit additive CI migration. No schema creation occurs on reader GET requests.
5. Direct admin borrowing now rejects a second active copy of the same title for the same member, matching the member-request rule.
6. Base URL support keeps assets working for clean routes; in-page anchors preserve current query context. A temporary anchor regression introduced by the base element was found in browser inspection and fixed.
7. Development-only rewrite handling was corrected after the first HTTP pass exposed virtual endpoints being routed to the home page. Final XAMPP Apache tests confirm the production public/.htaccess path independently.
8. SET time_zone is issued once per request, rather than once per presentation query.

## Database / safety

Schema and primary/foreign keys remain equivalent. An additive migration creates missing tables; fresh seeds require an empty user table and reject repeat seeding. Tests verify both fresh setup and existing-data migration. Existing production records were not available and their compatibility is not claimed. Automatic down migration refuses destructive schema rollback; a database backup is the recovery path.

## Limits and remaining work

Mobile/tablet browser rendering, real touch devices, shared hosting, multi-process borrowing races/load, malicious-PDF fuzzing, long native GPU sessions, fullscreen, every zoom/TOC gesture and all browser combinations remain unverified. Some view-side data composition remains as deliberate migration compatibility debt. Measured development-server latency increased relative to native PHP; no speedup is claimed. See the detailed reports for all limits and evidence.

Use INSTALLATION.md for exact deployment steps. The final ZIP includes source, vendor dependencies, SQL resources, original private PDFs, a synthetic reader fixture, tests, documentation and evidence. It excludes the original archive, native checkout, real .env, test database contents, generated sessions/logs/cache, Git metadata, temporary tooling and duplicate node_modules.
