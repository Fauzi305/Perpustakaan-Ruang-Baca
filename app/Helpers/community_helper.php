<?php
declare(strict_types=1);

function socialBook(int $id): array {
    $b = one('SELECT b.*, k.nama kategori FROM buku b JOIN kategori k ON k.id=b.kategori_id WHERE b.id=?',[$id]);
    if (!$b) { throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(); }
    return $b;
}
function socialMember(int $bookId, int $uid): bool {
    return (bool)one('SELECT 1 FROM study_members WHERE buku_id=? AND pengguna_id=?',[$bookId,$uid]);
}
function socialNeedsMember(int $bookId, int $uid): void {
    if (!socialMember($bookId,$uid)) throw new DomainException('Gabung komunitas buku ini sebelum berdiskusi.');
}
function socialGo(int $book, string $where='komunitas'): void {
    throw new \App\Exceptions\RedirectFlow('index.php?page='.$where.'&buku='.$book);
}
function socialText(string $key, int $max, bool $required=true): string {
    $v=$_POST[$key] ?? null;
    if (!is_string($v)) throw new DomainException('Format teks tidak valid.');
    $v=trim($v);
    if (($required && $v==='') || (function_exists('mb_strlen') ? mb_strlen($v,'UTF-8') : strlen($v)) > $max) throw new DomainException('Isi '.$key.' maksimal '.$max.' karakter.');
    return $v;
}
function socialResolveTarget(string $type, int $id): ?array {
    $queries = [
      'thread'=>"SELECT t.id,t.buku_id,t.pengguna_id FROM study_threads t WHERE t.id=? AND t.is_deleted=0",
      'reply'=>"SELECT r.id,t.buku_id,r.pengguna_id FROM study_replies r JOIN study_threads t ON t.id=r.thread_id WHERE r.id=? AND r.is_deleted=0 AND t.is_deleted=0",
      'review'=>"SELECT id,buku_id,pengguna_id FROM book_reviews WHERE id=?"
    ];
    return isset($queries[$type]) ? (one($queries[$type],[$id]) ?: null) : null;
}
