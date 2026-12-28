# Test report

Status meanings: PASSED = executed with observable evidence; FAILED = executed and unsuccessful; BLOCKED = unavailable dependency/environment; NOT TESTED = not executed.

## Final acceptance

| Check | Result | Evidence |
|---|---|---|
| PHP syntax across application files | PASSED | syntax-check.json |
| CI bootstrap and explicit routes | PASSED | routes.txt; HTTP suite |
| Composer validation/platform requirements | PASSED | composer-checks.json |
| Locked PHP dependency advisory audit | PASSED (zero reported) | composer-audit.json |
| HTTP/database workflows on XAMPP Apache | PASSED: 60/60 | http-results.json; apache-test-run.json |
| PHPUnit PDF byte range tests | PASSED: 13/13 | phpunit.json |
| Normalized native/migrated HTML | PASSED: 21/21 | baseline-comparison.json |
| Original frontend regression groups | PASSED: 4/4 | frontend-regression.json |
| Fresh schema + demo seed | PASSED | fresh-migration.json; fresh-counts.txt |
| Repeat migration / repeat seed guard | PASSED (seed intentionally rejected) | fresh-migration.json |
| Existing fixture database migration | PASSED | migration-cli.json |
| Original asset SHA-256 | PASSED: 123/123 | asset-verification.json |
| Desktop gallery and PDF spread/page turn | PASSED for observed states | browser observations below |
| Mobile/tablet browser parity | BLOCKED | viewport override left actual width at 1265 |
| Real touch, shared hosting, all browser engines | NOT TESTED | no compatible target execution |
| Multi-worker race/load/fuzzing/long GPU sessions | NOT TESTED | not executed |

All evidence paths above are relative to docs/evidence/. Initial failures were fixed before the final suite: development virtual endpoint routing; fragment URL regression from baseURL support; fixture selection in the comparison harness. An initial PHPUnit invocation requested unavailable coverage instrumentation; the final default suite has no coverage requirement and passes without warnings. CLI errors in the framework can print while returning exit code 0, so migration/seed outputs and database counts were checked, rather than relying on exit status alone.

Browser observations: measured desktop document width 1265; catalogue reported WebGL ready; original/migrated detail screenshots showed the same layout; synthetic six-page PDF restored page 3 and displayed pages 3–4; next-spread navigation reached page 5. Native automation pointer positioning was unreliable; keyboard form submission/control focus was used to verify login/navigation. HTTP tests independently verify button target operations. Zoom/TOC/fullscreen and every pointer gesture were not claimed as browser-tested. Screenshots were inspected during execution but not saved into this deliverable.

## Executed HTTP/database cases

| Case | Status |
|---|---|
| Guest catalogue and protected admin redirect | PASSED |
| CSRF missing rejected | PASSED |
| Invalid registration preserves values without account creation | PASSED |
| Registration ignores submitted administrator role | PASSED |
| Duplicate registration handled | PASSED |
| Invalid login rejected | PASSED |
| Member login and session ID rotation | PASSED |
| Admin login compatible with existing bcrypt hash | PASSED |
| Member cannot visit admin page or forge admin action | PASSED |
| Admin page dashboard | PASSED |
| Admin page buku | PASSED |
| Admin page kategori | PASSED |
| Admin page eksemplar | PASSED |
| Admin page anggota | PASSED |
| Admin page peminjaman | PASSED |
| Admin page digital | PASSED |
| Admin page moderasi | PASSED |
| Admin page profil | PASSED |
| Member page katalog | PASSED |
| Member page rak | PASSED |
| Member page peminjaman | PASSED |
| Member page profil | PASSED |
| Member page detail&buku=3 | PASSED |
| Member page komunitas&buku=3 | PASSED |
| Search and category filter | PASSED |
| Invalid page and invalid book return 404 | PASSED |
| Create and update category | PASSED |
| Create and update book with preserved cover | PASSED |
| Create copy | PASSED |
| Loan request and duplicate request prevented | PASSED |
| Admin approval creates seven-day loan | PASSED |
| Duplicate approval cannot create second active loan | PASSED |
| Direct loan cannot duplicate same title | PASSED |
| PDF upload validates MIME and stores outside public | PASSED |
| Unauthorized PDF and reader state rejected | PASSED |
| Authorized PDF full, HEAD, ranges and invalid ranges | PASSED |
| Reader page includes original 3D integration | PASSED |
| Reader progress and bookmarks persist | PASSED |
| Reader invalid CSRF and page rejected | PASSED |
| Expired loan immediately revokes PDF and API access | PASSED |
| Join group and create discussion | PASSED |
| Reply and edit owned discussion/reply | PASSED |
| Review create/update and rating validation | PASSED |
| Cross-user content ownership prevents modification | PASSED |
| Report, moderate, resolve and restore | PASSED |
| Return revokes access without deleting history | PASSED |
| Cancel request, reject request and direct borrow | PASSED |
| Password requires old password and preserves new hash | PASSED |
| Inactive membership ends authenticated access | PASSED |
| Logout rejects GET and destroys authenticated session | PASSED |
| Private storage and configuration unavailable under public root | PASSED |
| Delete unused records and preserve referenced history | PASSED |
| Maximum three active loans plus pending requests enforced | PASSED |
| Cross-user request cancellation rejected | PASSED |
| Copy with loan history cannot change its associated title | PASSED |
| Admin member create and update | PASSED |
| Invalid PDF upload cannot replace existing document | PASSED |
| PDF suffix ranges, malformed ranges, and HEAD byte length | PASSED |
| Review removal, reply and thread soft deletion, group leave | PASSED |
| Clean page URLs keep assets and in-page anchors rooted correctly | PASSED |

Test scripts are included. Tests write only explicitly named disposable databases; see INSTALLATION.md. Public deployment and a production database were not touched.

## Tambahan: launcher Windows otomatis

Setup pertama dan buka ulang diuji pada salinan database terisolasi; data sumber tidak diubah, perubahan data tujuan tetap tersimpan, FK dipertahankan, PDF disalin utuh, skema native tanpa bookmark dimigrasikan, database tujuan yang sudah ada tidak ditimpa, dan folder dengan spasi didukung. Port yang terpakai dilewati setelah perbaikan probe koneksi IPv4/IPv6. BAT benar-benar menjalankan server CI4 yang merespons HTTP 200. Pembukaan browser otomatis menggunakan perintah start Windows; jendela browser tidak dibuka dalam uji otomatis. Bukti ada di docs/evidence/auto-installer-*.json. Pengujian fitur aplikasi utama tetap mengacu pada 60 skenario Apache, 13 unit, 21 perbandingan HTML dan harness frontend pada laporan di atas.
