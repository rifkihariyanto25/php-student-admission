<?php
require_once __DIR__ . '/../includes/functions.php';
wajib_login();
cek_csrf();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id) {
    mysqli_execute_query($db, 'DELETE FROM calon_siswa WHERE id = ?', [$id]);
    flash('Data pendaftar dihapus.');
}
redirect('list-siswa.php');
