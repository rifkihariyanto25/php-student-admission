<?php
require_once __DIR__ . '/../includes/siswa.php';
wajib_login();
cek_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id) {
    hapus_siswa($id);
    flash('Data pendaftar dihapus.');
}
redirect('list-siswa.php');
