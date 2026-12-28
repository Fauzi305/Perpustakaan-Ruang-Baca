
CREATE TABLE IF NOT EXISTS bookmark_baca (
    pengguna_id INT UNSIGNED NOT NULL,
    buku_id INT UNSIGNED NOT NULL,
    halaman INT UNSIGNED NOT NULL,
    dibuat_pada TIMESTAMP NOT NULL
        DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (pengguna_id, buku_id, halaman),

    KEY idx_bookmark_buku (buku_id),

    CONSTRAINT fk_bookmark_pengguna
        FOREIGN KEY (pengguna_id)
        REFERENCES pengguna(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_bookmark_buku
        FOREIGN KEY (buku_id)
        REFERENCES buku(id)
        ON DELETE CASCADE
) ENGINE=InnoDB
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci;
