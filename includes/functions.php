<?php
require_once __DIR__ . '/../config.php';

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax', 'use_strict_mode' => true]);

const DAFTAR_AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
const DAFTAR_JENIS_KELAMIN = ['laki-laki' => 'Laki-laki', 'perempuan' => 'Perempuan'];

function e($nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, 'UTF-8');
}

function redirect(string $tujuan): void
{
    header('Location: ' . $tujuan);
    exit;
}

function sudah_login(): bool
{
    return !empty($_SESSION['loggedin']);
}

// Dipakai di halaman folder admin/.
function wajib_login(): void
{
    // Peran dan status akun dibaca ulang di setiap halaman.
    $u = sudah_login() ? baris('SELECT peran FROM users WHERE id = ? AND aktif = 1', [$_SESSION['id']]) : null;
    if (!$u) {
        $_SESSION = [];
        redirect('login.php');
    }
    $_SESSION['peran'] = $u['peran'];
}

const PERAN = ['admin' => 'Panitia', 'superadmin' => 'Superadmin'];

function superadmin(): bool
{
    return ($_SESSION['peran'] ?? '') === 'superadmin';
}

function wajib_superadmin(): void
{
    wajib_login();
    if (!superadmin()) {
        http_response_code(403);
        die('Halaman ini hanya untuk superadmin.');
    }
}

function catat(string $aksi, string $detail = ''): void
{
    jalankan('INSERT INTO audit (username, aksi, detail, ip) VALUES (?, ?, ?, ?)',
        [$_SESSION['username'] ?? 'pendaftar', $aksi, mb_substr($detail, 0, 200), $_SERVER['REMOTE_ADDR'] ?? 'cli']);
}

// Akun sendiri tidak dapat diubah dari sini, sehingga selalu tersisa satu superadmin.
function ubah_akun(int $id, string $aksi, string $nilai = ''): string
{
    $u = baris('SELECT username, aktif FROM users WHERE id = ?', [$id]) ?? throw new AturanDilanggar('Akun tidak ditemukan.');
    if ($id === ($_SESSION['id'] ?? 0)) {
        throw new AturanDilanggar('Akun sendiri tidak dapat diubah di sini.');
    }
    if ($aksi === 'hapus') {
        jalankan('DELETE FROM users WHERE id = ?', [$id]);
    } elseif ($aksi === 'peran' && isset(PERAN[$nilai])) {
        jalankan('UPDATE users SET peran = ? WHERE id = ?', [$nilai, $id]);
    } elseif ($aksi === 'aktif') {
        jalankan('UPDATE users SET aktif = 1 - aktif WHERE id = ?', [$id]);
    } elseif ($aksi === 'sandi' && strlen($nilai) >= 8) {
        jalankan('UPDATE users SET password = ? WHERE id = ?', [password_hash($nilai, PASSWORD_DEFAULT), $id]);
    } else {
        throw new AturanDilanggar($aksi === 'sandi' ? 'Password minimal 8 karakter.' : 'Permintaan tidak dikenal.');
    }
    catat('akun ' . $aksi, $u['username'] . ($aksi === 'peran' ? ' ' . $nilai : ''));
    return 'Akun ' . $u['username'] . ' diperbarui.';
}

// Cadangan database dalam bentuk SQL. Berkas unggahan disalin terpisah dari folder uploads.
function cadangan_sql(callable $tulis): void
{
    global $db;
    $tulis("SET NAMES utf8mb4;\n");
    foreach (['calon_siswa', 'users', 'jurusan', 'berkas', 'pengaturan', 'percobaan', 'audit'] as $t) {
        $tulis("\nDROP TABLE IF EXISTS `$t`;\n" . baris("SHOW CREATE TABLE `$t`")['Create Table'] . ";\n");
        if ($t === 'percobaan') {
            continue;
        }
        foreach (mysqli_query($db, "SELECT * FROM `$t`") as $b) {
            $isi = array_map(fn ($v) => $v === null ? 'NULL' : "'" . mysqli_real_escape_string($db, (string) $v) . "'", $b);
            $tulis("INSERT INTO `$t` (`" . implode('`, `', array_keys($b)) . "`) VALUES (" . implode(', ', $isi) . ");\n");
        }
    }
}

function csrf_field(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

// Hanya menerima POST yang membawa token sesi yang sah.
function cek_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !is_string($token)
        || empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $token)) {
        http_response_code(403);
        die('Akses dilarang. Muat ulang formulir lalu coba lagi.');
    }
}

function input(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

function flash(?string $pesan = null): ?string
{
    if ($pesan !== null) {
        $_SESSION['flash'] = $pesan;
        return null;
    }
    $isi = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $isi;
}

// Kesalahan aturan yang pesannya aman ditampilkan ke pengguna.
class AturanDilanggar extends RuntimeException {}

function baris(string $sql, array $p = []): ?array
{
    global $db;
    return mysqli_fetch_assoc(mysqli_execute_query($db, $sql, $p)) ?: null;
}

function semua(string $sql, array $p = []): array
{
    global $db;
    return mysqli_fetch_all(mysqli_execute_query($db, $sql, $p), MYSQLI_ASSOC);
}

function jalankan(string $sql, array $p = []): int
{
    global $db;
    mysqli_execute_query($db, $sql, $p);
    return (int) mysqli_affected_rows($db);
}

function ambil(string $nama): string
{
    $nilai = $_GET[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

// Memproses POST: token diperiksa, pesan aturan ditampilkan setelah redirect.
function proses(callable $aksi, string $tujuan): void
{
    cek_csrf();
    try {
        flash($aksi());
    } catch (AturanDilanggar $e) {
        flash('Gagal: ' . $e->getMessage());
    }
    redirect($tujuan);
}

// Membatasi percobaan login dan cek status: 5 kali gagal per 15 menit.
function kunci_percobaan(string $nama): string
{
    return hash('sha256', strtolower($nama) . '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}

function diblokir(string $nama): bool
{
    return (int) baris('SELECT COUNT(*) AS n FROM percobaan WHERE kunci = ? AND waktu > NOW() - INTERVAL 15 MINUTE', [kunci_percobaan($nama)])['n'] >= 5;
}

function catat_gagal(string $nama): void
{
    jalankan('DELETE FROM percobaan WHERE waktu < NOW() - INTERVAL 1 DAY');
    jalankan('INSERT INTO percobaan (kunci) VALUES (?)', [kunci_percobaan($nama)]);
}
