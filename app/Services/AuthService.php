<?php
namespace App\Services;
use DomainException;
use RuntimeException;
use App\Exceptions\ConstraintViolation;
use Throwable;
use finfo;
use App\Exceptions\RedirectFlow;
/** Migrated business operations. Transactions and queries use CodeIgniter. */
class AuthService {
    public function register(?array $user, string $page): void {
        $action='register';
        $db=new \App\Models\LibraryRepository();

if (!service('validation')->setRules(['nama'=>'required|max_length[100]','email'=>'required|valid_email|max_length[191]'])->run(service('request')->getPost())) throw new DomainException('Nama dan email tidak valid.');

        if ($user) go(admin() ? 'dashboard' : 'katalog');
        $page = 'daftar';
        // Hanya simpan isian non-rahasia agar form bisa diisi ulang saat gagal.
        $_SESSION['register_old'] = [
            'nama' => is_string((service('request')->getPost())['nama'] ?? null) ? substr(trim((service('request')->getPost())['nama']), 0, 100) : '',
            'email' => is_string((service('request')->getPost())['email'] ?? null) ? substr(trim((service('request')->getPost())['email']), 0, 191) : '',
        ];
        $name = field('nama', 100);
        $email = strtolower(field('email', 191));
        $password = (service('request')->getPost())['password'] ?? '';
        $confirm = (service('request')->getPost())['konfirmasi'] ?? '';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new DomainException('Masukkan alamat email yang valid.');
        if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72 || strpos($password, "\0") !== false) {
            throw new DomainException('Password harus 8–72 byte (untuk huruf/angka biasa: 8–72 karakter).');
        }
        if (!is_string($confirm) || $password !== $confirm) throw new DomainException('Konfirmasi password belum sama.');
        if (one('SELECT id FROM pengguna WHERE email = ?', [$email])) throw new DomainException('Email sudah terdaftar. Silakan masuk atau gunakan email lain.');
        $hash = password_hash($password, PASSWORD_DEFAULT);
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $number = 'AGT-' . strtoupper(bin2hex(random_bytes(8)));
            try {
                // Peran dan status ditetapkan server. Jangan menerima peran dari form.
                query("INSERT INTO pengguna(nama,email,password_hash,peran,nomor_anggota,aktif) VALUES(?,?,?,'anggota',?,1)", [$name,$email,$hash,$number]);
                break;
            } catch (ConstraintViolation $e) {
                if ($e->getCode() !== 23000) throw $e;
                if (one('SELECT id FROM pengguna WHERE email = ?', [$email])) throw new DomainException('Email sudah terdaftar. Silakan masuk atau gunakan email lain.');
                if ($attempt === 2) throw $e;
            }
        }
        unset($_SESSION['register_old']);
        service('security')->generateHash();
        flash('Pendaftaran berhasil! Silakan masuk dengan email dan password yang baru dibuat.');
        go('login');
    
    }
    public function login(?array $user, string $page): void {
        $action='login';
        $db=new \App\Models\LibraryRepository();

        if (time() < ($_SESSION['login_wait_until'] ?? 0)) throw new DomainException('Terlalu banyak percobaan. Tunggu satu menit.');
        $email = field('email', 191); $password = (service('request')->getPost())['password'] ?? '';
        loginRateLimit($email);
        $account = (new \App\Models\UserModel())->where('email', $email)->first();
        if (!is_string($password) || !$account || !$account['aktif'] || !password_verify($password, $account['password_hash'])) {
            $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
            if ($_SESSION['login_fails'] >= 5) { $_SESSION['login_wait_until'] = time() + 60; $_SESSION['login_fails'] = 0; }
            throw new DomainException('Email atau password salah, atau akun tidak aktif.');
        }
        service('session')->regenerate(true);
        $_SESSION['user_id'] = $account['id']; service('security')->generateHash();
        unset($_SESSION['login_fails'], $_SESSION['login_wait_until']);
        go($account['peran'] === 'admin' ? 'dashboard' : 'katalog');
    
    }
    public function logout(?array $user, string $page): void {
        $action='logout';
        $db=new \App\Models\LibraryRepository();
logoutUser();
    }
    public function password(?array $user, string $page): void {
        $action='password';
        $db=new \App\Models\LibraryRepository();

        $old = (service('request')->getPost())['password_lama'] ?? ''; $new = (service('request')->getPost())['password_baru'] ?? ''; $confirm = (service('request')->getPost())['konfirmasi'] ?? '';
        $account = one('SELECT password_hash FROM pengguna WHERE id = ?', [$user['id']]);
        if (!is_string($old) || !password_verify($old, $account['password_hash'])) throw new DomainException('Password lama salah.');
        if (!is_string($new) || strlen($new) < 8 || strlen($new) > 72 || strpos($new, "\0") !== false || !is_string($confirm) || $new !== $confirm) throw new DomainException('Password baru harus 8–72 karakter dan konfirmasi harus sama.');
        query('UPDATE pengguna SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $user['id']]);
        service('session')->regenerate(true); flash('Password berhasil diubah.'); go('profil');
    
    }
}
