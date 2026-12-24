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
    if (!sudah_login()) {
        redirect('login.php');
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
