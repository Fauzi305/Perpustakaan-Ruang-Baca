# Feature parity matrix

Native implementations: public/index.php page branches, backend/actions.php operations, backend/social.php community operations, and public/file_pdf.php / reader_api.php. All primary entry points are replaced by CI. Full source and endpoint inventories are in PROJECT_INVENTORY.md.

| Feature | New implementation | Database dependencies | Pages/endpoints | Classification | Test status |
|---|---|---|---|---|---|
| Registration/login/logout/password | AuthService; Authentication; UserModel | pengguna | login, daftar, profil, logout.php | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Membership/activation | CatalogService::anggota_save; AccessFilter | pengguna | anggota | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Catalogue/search/detail | Pages; preserved gallery/book-detail views; LibraryRepository | buku, kategori, eksemplar, book_reviews | katalog, detail | PRESERVED | PASSED (scope in TEST_REPORT) |
| Category/book/copy CRUD | CatalogService; LibraryRepository | kategori, buku, eksemplar | kategori, buku, eksemplar | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Request/approve/reject/cancel | LoanService | permintaan_peminjaman, pengguna, eksemplar, peminjaman | peminjaman, detail | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Direct loan / return / history | LoanService; preserved loan views | peminjaman, pengguna, eksemplar | peminjaman | IMPROVED | PASSED (scope in TEST_REPORT) |
| Private PDF upload/delivery | DocumentService; Reader::pdf; ReadingEntitlement | buku_digital, eksemplar, peminjaman | digital, file_pdf.php | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Progress/bookmarks | Reader::state; DocumentService | progres_baca, bookmark_baca | reader_api.php, baca | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Member shelf/profile | Pages; preserved member views | pengguna, peminjaman, buku, progres_baca | rak, profil | PRESERVED | PASSED (scope in TEST_REPORT) |
| Study groups/topics/replies | CommunityService; community helpers | study_members, study_threads, study_replies | komunitas | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Rating/reviews/report/moderation | CommunityService; AccessFilter | book_reviews, content_reports | detail, komunitas, moderasi | PRESERVED WITH INTERNAL CHANGES | PASSED (scope in TEST_REPORT) |
| Gallery/3D PDF visual interaction | Unchanged book-gallery.js and book-reader-3d.js | Reader data endpoints | katalog, baca | PRESERVED | PASSED (scope in TEST_REPORT) |
| Mobile/tablet visual parity | Unchanged CSS/JS; actual viewport override unavailable | Same as desktop | all | UNVERIFIED | BLOCKED (real responsive viewport) |

Frontend dependencies are the retained assets listed by SHA-256. The 3D row covers observed desktop rendering/navigation and the deterministic frontend harness, not every gesture or GPU combination. No confirmed functional regression remains in the executed acceptance suite. UNVERIFIED rows are excluded from any full-verification claim.

## Action map

| Operation | Service | CI endpoint |
|---|---|---|
| register | AuthService | POST actions/register (also original form URL) |
| login | AuthService | POST actions/login (also original form URL) |
| logout | AuthService | POST actions/logout (also original form URL) |
| password | AuthService | POST actions/password (also original form URL) |
| kategori_save | CatalogService | POST actions/kategori_save (also original form URL) |
| buku_save | CatalogService | POST actions/buku_save (also original form URL) |
| eksemplar_save | CatalogService | POST actions/eksemplar_save (also original form URL) |
| anggota_save | CatalogService | POST actions/anggota_save (also original form URL) |
| delete | CatalogService | POST actions/delete (also original form URL) |
| ajukan_pinjam | LoanService | POST actions/ajukan_pinjam (also original form URL) |
| batalkan_permintaan | LoanService | POST actions/batalkan_permintaan (also original form URL) |
| proses_permintaan | LoanService | POST actions/proses_permintaan (also original form URL) |
| pinjam | LoanService | POST actions/pinjam (also original form URL) |
| kembali | LoanService | POST actions/kembali (also original form URL) |
| upload_pdf | DocumentService | POST actions/upload_pdf (also original form URL) |
| simpan_progres | DocumentService | POST actions/simpan_progres (also original form URL) |
| social_join | CommunityService | POST actions/social_join (also original form URL) |
| social_leave | CommunityService | POST actions/social_leave (also original form URL) |
| social_thread_new | CommunityService | POST actions/social_thread_new (also original form URL) |
| social_reply_new | CommunityService | POST actions/social_reply_new (also original form URL) |
| social_thread_edit | CommunityService | POST actions/social_thread_edit (also original form URL) |
| social_reply_edit | CommunityService | POST actions/social_reply_edit (also original form URL) |
| social_thread_delete | CommunityService | POST actions/social_thread_delete (also original form URL) |
| social_reply_delete | CommunityService | POST actions/social_reply_delete (also original form URL) |
| social_review_save | CommunityService | POST actions/social_review_save (also original form URL) |
| social_review_delete | CommunityService | POST actions/social_review_delete (also original form URL) |
| social_report | CommunityService | POST actions/social_report (also original form URL) |
| social_moderate | CommunityService | POST actions/social_moderate (also original form URL) |
| social_report_resolve | CommunityService | POST actions/social_report_resolve (also original form URL) |
