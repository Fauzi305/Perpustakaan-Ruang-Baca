# Baseline report

The original archive was kept intact. A separate baseline-run checkout used an isolated MariaDB database on port 33316. No live XAMPP database was inspected or modified. The migrated app used a separate database in the same disposable instance. Before final parity comparison, its synthetic fixture data was cloned into the baseline database so both renders used identical records.

Original HTTP execution: PHP 8.2.12 built-in server on loopback port 8087. Migrated comparison: PHP 8.2.12 + intl on 8086. Actual XAMPP Apache acceptance was separately executed on loopback 8088. These local port numbers describe evidence only, not the packaged deployment configuration.

Twenty-one guest/member/admin page states were compared: guest catalogue, login, registration, detail and community; member catalogue, shelf, loans, profile, reader, detail and community; admin dashboard, books, categories, copies, members, loans, digital collection, moderation and profile. Authentication success was explicitly checked before authenticated comparisons. All 21 final comparisons passed.

Normalization removes the new base element, replaces equivalent absolute fragment URLs with fragments, masks CSRF values, and collapses whitespace. This establishes normalized server HTML parity; it is not a pixel-diff test. A harness bug that selected an inactive managed account was corrected by selecting the explicit active QA fixture and asserting authentication.

Desktop browser observations at a measured document width of 1265 CSS pixels: original/migrated book detail layouts were visually inspected; migrated gallery reported WebGL ready; six-page dummy PDF rendered pages 3–4, restored progress, and navigated to page 5. Screenshots were inspected during execution, not included as deliverables. No pixel-perfect claim is made.

The requested 390-pixel browser viewport override did not change the measured viewport, even after reload. Thus mobile/tablet screenshot parity is BLOCKED. Source CSS is unchanged and simulated frontend cache tests cover 390 and 1440 widths, which does not substitute for real device layout testing.

Confirmed baseline gaps: multiple zero-byte scaffolds; bookmark schema creation occurred during HTTP requests; direct administrative loans could bypass the same-title duplication check applied to member requests. The latter was fixed during migration. No baseline FPS, GPU memory or network-throughput measurements were available.
