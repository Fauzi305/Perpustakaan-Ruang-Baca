# Known issues and limits

1. **BLOCKED — responsive visual verification.** Browser viewport override did not change the actual 1265-pixel viewport. CSS/JS remain unchanged and simulated cache tests passed at 390/1440, but mobile/tablet screenshots and real touch are unverified.
2. **NOT TESTED — shared hosting and production configuration.** PHP/MySQL requirements and public-root deployment are documented. Hostinger, TLS, permissions, subdirectory hosting and production load were not executed.
3. **Observed performance overhead.** CI4 development HTTP response time exceeded the native baseline in the measured local detail-page sample. No speedup claim; see PERFORMANCE_REPORT.md. Frontend visuals were not degraded to conceal this.
4. **Technical debt.** Some preserved templates compose presentation queries through the CI repository facade. The standalone native lifecycle is removed, but further separation of view data can be done later without visual changes.
5. **Database compatibility boundary.** Migration creates missing tables and leaves existing ones intact. It does not automatically repair an arbitrary incompatible schema. Only the supplied schema and disposable copies were verified. Back up original data, compare schema, and test before switching your actual database.
6. **Rollback.** Automatic destructive down migration is disabled. Restore a verified database/source/PDF backup if reverting the migration.
7. **PDF.js age.** Bundled version 3.11.174 is preserved with the existing documented eval-disabled mitigation and CSP. No major-version upgrade or exhaustive parser security validation was performed. Review the dependency before public deployment.
8. **Browser coverage.** Desktop gallery, reader spread and next-spread were observed. Long GPU sessions, exhaustive zoom/TOC/fullscreen/boundary gestures and other engines/devices were not browser-tested; deterministic fallback/cache/boundary tests provide narrower evidence.
9. **Demo data and PDFs.** Demo users have known local testing passwords; never use them unchanged for a public service. Supplied private PDF files retain original basenames but require matching buku_digital records. Seed data does not create those associations.

No unresolved failure remains in the final 60-case Apache workflow suite, 13 unit cases, four frontend groups or 21 normalized HTML comparisons. This statement does not convert the blocked/untested items above into verified behavior.
