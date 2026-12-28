<?php
function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }
function pageAnchor(string $fragment): string { return strtok((string)service('request')->getUri(),'#').'#'.rawurlencode($fragment); }
function query(string $sql, array $values = []): \App\Libraries\QueryResult {
    return (new \App\Models\LibraryRepository())->execute($sql, $values);
}
function one(string $sql, array $values = []) { return query($sql, $values)->fetch(); }
function all(string $sql, array $values = []): array { return query($sql, $values)->fetchAll(); }
function go(string $page = 'katalog'): never { throw new \App\Exceptions\RedirectFlow('index.php?page=' . rawurlencode($page)); }
function flash(string $text, string $type = 'success'): void { $_SESSION['flash'] = [$text, $type]; }
function csrf(): void { echo '<input type="hidden" name="csrf" value="' . e(csrf_hash()) . '">'; }
function admin(): bool { global $user; return $user && $user['peran'] === 'admin'; }
function idInput(string $key): int {
    $v = filter_var(service('request')->getPost($key), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$v) throw new DomainException('Pilihan data tidak valid.'); return $v;
}
function field(string $key, int $max, bool $required = true): string {
    $raw = $_POST[$key] ?? '';
    if (!is_string($raw)) throw new DomainException('Format isian tidak valid.');
    $v = trim($raw);
    if (($required && $v === '') || strlen($v) > $max) throw new DomainException('Periksa isian ' . str_replace('_', ' ', $key) . '.');
    return $v;
}
function dateInput(string $key): string {
    $v = field($key, 10); $d = DateTimeImmutable::createFromFormat('!Y-m-d', $v);
    if (!$d || $d->format('Y-m-d') !== $v) throw new DomainException('Tanggal tidak valid.'); return $v;
}
function labelStatus(array $p): string {
    return $p['tanggal_kembali'] ? 'Dikembalikan' : ($p['tanggal_jatuh_tempo'] < date('Y-m-d') ? 'Terlambat' : 'Dipinjam');
}
function dateLabel($v): string { return $v ? date('d/m/Y', strtotime($v)) : '—'; }
function startForm(string $action, string $page, $id = null): void {
    echo '<form method="post" action="index.php?page=' . e($page) . '">'; csrf();
    echo '<input type="hidden" name="action" value="' . e($action) . '">';
    if ($id !== null) echo '<input type="hidden" name="id" value="' . (int)$id . '">';
}
function input(string $key, string $label, $value = '', string $type = 'text', bool $required = true, int $max = 150): void {
    echo '<label>' . e($label) . '<input name="' . e($key) . '" type="' . e($type) . '" value="' . e($value) . '" maxlength="' . $max . '" ' . ($required ? 'required' : '') . '></label>';
}

/** Resolve only local, expected texture files (never user-supplied paths). */
function coverId(array $book): string {
    $id=(int)($book['id']??1);
    if(preg_match('/^cover-(0[1-9]|1[0-6])\.jpg$/', (string)($book['sampul']??''), $m)) return $m[1];
    if($id < 1 || $id > 16) $id=(($id-1) % 16)+1;
    return str_pad((string)$id,2,'0',STR_PAD_LEFT);
}

/** Central logout for both the menu and the dedicated endpoint. */
function logoutUser(): never { service('session')->destroy(); go('login'); }
/** Safe additive compatibility upgrade. Never drops or modifies existing data. */
function ensureBookmarkTable(): void { /* Created by the explicit CI migration; no DDL during HTTP requests. */ }
/** Shared attempt limit survives session/cookie resets. REMOTE_ADDR is server supplied. */
function loginRateLimit(string $email): void {
    $directory=WRITEPATH . 'rate-limits';
    if (!is_dir($directory) && !mkdir($directory,0700,true) && !is_dir($directory)) {
        throw new DomainException('Penyimpanan keamanan login belum dapat ditulis. Periksa izin backend/storage.');
    }
    $keys=[['ip:'.($_SERVER['REMOTE_ADDR'] ?? 'local'),30],['account:'.strtolower(trim($email)),10]];
    foreach ($keys as [$key,$limit]) {
        $path=$directory.'/'.hash('sha256',$key).'.json';
        $handle=fopen($path,'c+');
        if (!$handle) throw new DomainException('Penyimpanan keamanan login belum dapat ditulis.');
        try {
            if (!flock($handle,LOCK_EX)) throw new RuntimeException('Cannot lock login limiter');
            $state=json_decode(stream_get_contents($handle),true);
            $now=time();
            if (!is_array($state) || (int)($state['until'] ?? 0)<=$now) $state=['count'=>0,'until'=>$now+60];
            if ((int)$state['count'] >= $limit) throw new DomainException('Terlalu banyak percobaan masuk. Tunggu satu menit lalu coba lagi.');
            $state['count']++;
            rewind($handle);ftruncate($handle,0);fwrite($handle,json_encode($state));fflush($handle);
        } finally { flock($handle,LOCK_UN);fclose($handle); }
    }
    // Periodically discard expired counters so random email inputs do not accumulate forever.
    if (random_int(1,100)===1) {
        $iterator=new DirectoryIterator($directory);$checked=0;
        foreach($iterator as $file) {
            if ($file->isFile() && $file->getExtension()==='json' && $file->getMTime()<time()-3600) @unlink($file->getPathname());
            if (++$checked>=1000) break;
        }
    }
}
