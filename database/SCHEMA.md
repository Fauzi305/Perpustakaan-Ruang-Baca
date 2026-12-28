# Database schema and migration notes

CI migration creates the existing logical schema, without destructive table replacement. The definitive column/type/index/FK definitions are in database/schema.sql.

| Table | Purpose |
|---|---|
| pengguna | Accounts, active flag, role and membership number |
| kategori | Book categories |
| buku | Catalogue titles and cover identifiers |
| eksemplar | Physical inventory and condition |
| peminjaman | Loan history and generated unique active-copy key |
| buku_digital | Private PDF metadata |
| progres_baca | Per-user/book reading position |
| permintaan_peminjaman | Approval request lifecycle and generated unique pending key |
| study_members | Book group membership |
| study_threads | Topics and soft deletion/moderation |
| study_replies | Replies and soft deletion/moderation |
| book_reviews | One review/rating per user/book |
| content_reports | Moderation reports |
| bookmark_baca | Per-user/book/page bookmarks |
| bookmark_baca | Per-user/book/page bookmarks |

Roles are admin/anggota; no third account role exists. Existing primary IDs, foreign keys, MySQL dates and bcrypt password hashes are retained. Session storage is file-backed outside public/. Database time is Asia/Jakarta (+07:00). Due-date equality remains entitled; earlier dates or returned loans are denied. No live database backup is shipped. Legacy database/db.sql and database/migrations are reference SQL from the original project; prefer php spark migrate rather than importing those into an existing database. The CI migration does not execute their USE statements or inject demo data.
