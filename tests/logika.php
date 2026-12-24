<?php
// Uji aturan PSB. Membuat database sementara psb_test lalu menghapusnya.
if (PHP_SAPI !== 'cli') {
    exit;
}
$nama = 'psb_test';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$induk = mysqli_connect(getenv('DB_HOST') ?: 'localhost', getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '');
mysqli_query($induk, "DROP DATABASE IF EXISTS $nama");
mysqli_query($induk, "CREATE DATABASE $nama");
mysqli_select_db($induk, $nama);
mysqli_multi_query($induk, file_get_contents(__DIR__ . '/../psb.sql'));
while (mysqli_next_result($induk)) {}
putenv("DB_NAME=$nama");
$folder = sys_get_temp_dir() . '/psb_uji_' . getmypid();
mkdir($folder);
putenv("UPLOAD_DIR=$folder");
require __DIR__ . '/../includes/siswa.php';

$gagal = 0;
function cek(string $n, bool $ok): void { global $gagal; echo ($ok ? 'ok    ' : 'GAGAL ') . $n . PHP_EOL; $gagal += !$ok; }
function ditolak(callable $f, string $kata): bool
{
    try { $f(); } catch (AturanDilanggar $e) { return str_contains($e->getMessage(), $kata); }
    return false;
}

$d = ['nisn' => '0012345678', 'nama' => 'Ani', 'tempat_lahir' => 'Kudus', 'tanggal_lahir' => '2011-03-04', 'jenis_kelamin' => 'perempuan', 'agama' => 'Islam',
      'alamat' => 'Jl. Uji', 'telepon' => '081234567890', 'nama_wali' => 'Budi', 'sekolah_asal' => 'SMP Uji', 'nilai' => '80', 'jurusan_id' => '1'];
cek('data lengkap sah', validasi_siswa($d) === []);
cek('isian salah ditolak', count(validasi_siswa(['nisn' => '1', 'nilai' => '101', 'telepon' => 'x', 'tanggal_lahir' => '2026-02-30', 'jurusan_id' => '99'] + $d)) === 5);
cek('data lama boleh kosong', validasi_siswa(array_merge($d, array_fill_keys(KOLOM_TAMBAHAN, '')), false) === []);
$a = simpan_siswa($d);
cek('nomor pendaftaran', preg_match('/^PSB-\d{4}-\d{4}$/', siswa($a)['nomor']) === 1);
cek('NISN ganda ditolak', isset(validasi_siswa($d)['nisn']) && ditolak(fn () => simpan_siswa($d), 'sudah terdaftar'));
$b = simpan_siswa(array_merge($d, ['nisn' => '0012345679', 'nama' => 'Beni', 'nilai' => '90']));
$c = simpan_siswa(array_merge($d, ['nisn' => '0012345680', 'nama' => 'Cici', 'nilai' => '70']));

cek('cek status cocok', cari_pendaftar(siswa($a)['nomor'], '2011-03-04') === $a);
for ($i = 0; $i < 5; $i++) { ditolak(fn () => cari_pendaftar('PSB-0', '2000-01-01'), 'cocok'); }
cek('tebakan dibatasi', ditolak(fn () => cari_pendaftar(siswa($a)['nomor'], '2011-03-04'), 'Terlalu banyak'));

$tmp = "$folder/tmp";
file_put_contents($tmp, "%PDF-1.4\n1 0 obj<<>>endobj\n%%EOF");
simpan_berkas($a, 'kk', ['error' => 0, 'tmp_name' => $tmp], 'copy');
$lama = berkas_siswa($a)['kk']['file'];
cek('berkas tersimpan', is_file("$folder/$lama"));
simpan_berkas($a, 'kk', ['error' => 0, 'tmp_name' => $tmp], 'copy');
cek('berkas diganti dan yang lama dihapus', !is_file("$folder/$lama") && count(berkas_siswa($a)) === 1);
file_put_contents($tmp, '<?php echo 1;');
cek('berkas bukan gambar atau PDF ditolak', ditolak(fn () => simpan_berkas($a, 'foto', ['error' => 0, 'tmp_name' => $tmp], 'copy'), 'harus berupa'));
file_put_contents($tmp, '%PDF-1.4' . str_repeat('a', MAKS_BERKAS));
clearstatcache();
cek('berkas terlalu besar ditolak', ditolak(fn () => simpan_berkas($a, 'foto', ['error' => 0, 'tmp_name' => $tmp], 'copy'), '2 MB'));

jalankan('UPDATE jurusan SET kuota = 1 WHERE id = 1');
cek('catatan perbaikan wajib', ditolak(fn () => ubah_status($a, 'perbaikan', ''), 'diperbaiki'));
foreach ([$a, $b] as $i) { ubah_status($i, 'terverifikasi', ''); }
cek('panitia tidak bisa memutuskan hasil', ditolak(fn () => ubah_status($a, 'diterima', ''), 'tidak sah'));
$besok = date('Y-m-d\\TH:i', time() + 86400);
cek('usulan sebelum tes ditolak', ditolak(fn () => usulkan($a, 'diterima', '', '', 'guru', 1), 'Panggil'));
cek('guru jurusan lain ditolak', ditolak(fn () => panggil_tes([$a], $besok, 'Lab', 2), 'jurusan Anda'));
cek('jadwal lewat ditolak', ditolak(fn () => panggil_tes([$a], '2000-01-01T08:00', 'Lab', 1), 'belum lewat'));
cek('panggil tes', panggil_tes([$a, $b], $besok, 'Lab', 1) === 2);
usulkan($a, 'diterima', '75', '', 'guru', 1);
usulkan($b, 'diterima', '90,5', 'Bagus', 'guru', 1);
cek('umumkan melebihi kuota ditolak', ditolak(fn () => umumkan(), 'penuh') && !pengaturan()['diumumkan']);
cek('persetujuan melebihi kuota batal seluruhnya', ditolak(fn () => setujui_usulan([$a, $b]), 'penuh') && siswa($a)['status'] === 'terverifikasi' && siswa($b)['status'] === 'terverifikasi');
kembalikan_usulan($a);
cek('umumkan ditolak bila ada yang belum dinilai', ditolak(fn () => umumkan(), 'belum dinilai'));
cek('usulan dikembalikan', siswa($a)['usulan'] === '');
usulkan($a, 'ditolak', '', '', 'guru', 1);
cek('setujui', setujui_usulan([$a, $b]) === 2 && siswa($b)['status'] === 'diterima' && siswa($a)['status'] === 'ditolak');
cek('hasil tersembunyi sebelum diumumkan', status_tampil(siswa($b)) === 'terverifikasi' && status_tampil(siswa($a)) === 'terverifikasi');
cek('keputusan tidak bisa diubah panitia', ditolak(fn () => ubah_status($a, 'baru', ''), 'sudah diputuskan'));
cek('jadwal lewat ditolak', ditolak(fn () => umumkan('2000-01-01T08:00'), 'belum lewat'));
umumkan($besok);
cek('terjadwal tetap tersembunyi', status_tampil(siswa($b)) === 'terverifikasi');
jalankan('UPDATE pengaturan SET jadwal_umum = NOW() - INTERVAL 1 MINUTE');
cek('hasil tampil serentak', status_tampil(siswa($b)) === 'diterima' && status_tampil(siswa($a)) === 'ditolak');
cek('keputusan terkunci setelah diumumkan', ditolak(fn () => batalkan_keputusan($a), 'sudah diumumkan'));
cek('daftar ulang hanya yang diterima', ditolak(fn () => tandai_daftar_ulang($a, true), 'diterima'));
tandai_daftar_ulang($b, true);
kunci_pengumuman();
cek('pengumuman dikunci lagi', status_tampil(siswa($b)) === 'terverifikasi');
cek('batal ditolak setelah daftar ulang', ditolak(fn () => batalkan_keputusan($b), 'daftar ulang'));
batalkan_keputusan($a);
cek('keputusan dibatalkan', siswa($a)['status'] === 'terverifikasi');
usulkan($a, 'ditolak', '', '', 'guru', 1);
cek('semua usulan disetujui sekaligus', umumkan() === 1 && status_tampil(siswa($a)) === 'ditolak');
kunci_pengumuman();
batalkan_keputusan($a);
$d = siswa($b); $d['jurusan_id'] = 2;
cek('jurusan tidak bisa diganti setelah diputuskan', ditolak(fn () => simpan_siswa($d, $b), 'sudah diputuskan'));
$d = siswa($a); $d['jurusan_id'] = 2;
simpan_siswa($d, $a);
cek('ganti jurusan menghapus tes lama', !siswa($a)['tes_jadwal'] && siswa($a)['nilai_tes'] === null);
jalankan("UPDATE pengaturan SET tutup = '2000-01-01'");
cek('pendaftaran ditutup', !pendaftaran_dibuka());
atur_pendaftaran(true);
cek('tombol buka mengosongkan jadwal yang lewat', pendaftaran_dibuka() && pengaturan()['tutup'] === null);
atur_pendaftaran(false);
cek('tombol tutup menutup pendaftaran', !pendaftaran_dibuka());
cek('CSV aman', sel_csv('=1+1') === "'=1+1" && sel_csv('Ani') === 'Ani');
hapus_siswa($a);
cek('hapus menghapus berkas', !siswa($a) && count(glob("$folder/*")) === 1);

$_SESSION['id'] = 1;
jalankan("INSERT INTO users (id, username, password, peran) VALUES (1, 'bos', 'x', 'superadmin'), (2, 'staf', 'x', 'admin')");
cek('akun sendiri terlindungi', ditolak(fn () => ubah_akun(1, 'hapus'), 'sendiri'));
ubah_akun(2, 'peran', 'superadmin');
ubah_akun(2, 'aktif');
cek('peran dan status akun', baris('SELECT peran, aktif FROM users WHERE id = 2') == ['peran' => 'superadmin', 'aktif' => 0]);
cek('password pendek ditolak', ditolak(fn () => ubah_akun(2, 'sandi', '123'), 'minimal'));
cek('guru wajib punya jurusan', ditolak(fn () => ubah_akun(2, 'peran', 'guru'), 'jurusan'));
ubah_akun(2, 'peran', 'guru', 1);
cek('akun guru', (int) baris('SELECT jurusan_id FROM users WHERE id = 2')['jurusan_id'] === 1);
cek('log tercatat', (int) baris('SELECT COUNT(*) AS n FROM audit')['n'] === 3);

jalankan("UPDATE calon_siswa SET alamat = ? WHERE id = ?", ["Jl. O'Neil \\ baris\n2; --", $b]);
$sql = '';
cadangan_sql(function (string $s) use (&$sql) { $sql .= $s; });
$sebelum = [semua('SELECT * FROM calon_siswa ORDER BY id'), semua('SELECT * FROM users ORDER BY id')];
mysqli_multi_query($db, $sql);
while (mysqli_more_results($db) && mysqli_next_result($db)) {}
cek('cadangan dapat dipulihkan', $sebelum === [semua('SELECT * FROM calon_siswa ORDER BY id'), semua('SELECT * FROM users ORDER BY id')]);

array_map('unlink', glob("$folder/*"));
rmdir($folder);
mysqli_query($induk, "DROP DATABASE $nama");
echo $gagal ? "$gagal uji gagal\n" : "Semua uji lolos\n";
exit($gagal ? 1 : 0);
