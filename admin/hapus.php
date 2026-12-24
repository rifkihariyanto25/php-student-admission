<?php
require_once __DIR__ . '/../includes/siswa.php';
wajib_superadmin();
cek_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id) {
    catat('hapus pendaftar', siswa($id)['nomor'] ?? (string) $id);
    hapus_siswa($id);
    flash('Data pendaftar dihapus.');
}
redirect('list-siswa.php');
