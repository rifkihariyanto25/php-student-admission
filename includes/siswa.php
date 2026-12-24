<?php
require_once __DIR__ . '/functions.php';

const KOLOM_SISWA = ['nisn', 'nama', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'agama', 'alamat', 'telepon', 'nama_wali', 'sekolah_asal', 'nilai', 'jurusan_id'];
// Kolom yang boleh kosong saat admin melengkapi data lama.
const KOLOM_TAMBAHAN = ['nisn', 'tempat_lahir', 'tanggal_lahir', 'telepon', 'nama_wali', 'nilai', 'jurusan_id'];
const STATUS = [
    'baru' => 'Menunggu pemeriksaan',
    'perbaikan' => 'Perlu diperbaiki',
    'terverifikasi' => 'Berkas lengkap',
    'diterima' => 'Diterima',
    'cadangan' => 'Cadangan',
    'ditolak' => 'Tidak diterima',
];
const STATUS_HASIL = ['diterima', 'cadangan', 'ditolak'];
const STATUS_BERKAS = ['baru', 'perbaikan', 'terverifikasi'];
const JENIS_BERKAS = ['ijazah' => 'Ijazah atau surat keterangan lulus', 'kk' => 'Kartu keluarga', 'akta' => 'Akta kelahiran', 'foto' => 'Pas foto'];
const TIPE_BERKAS = ['image/jpeg' => 'JPG', 'image/png' => 'PNG', 'application/pdf' => 'PDF'];
const MAKS_BERKAS = 2 * 1024 * 1024;

function folder_berkas(): string
{
    return getenv('UPLOAD_DIR') ?: __DIR__ . '/../uploads';
}

function pengaturan(): array
{
    $p = baris('SELECT * FROM pengaturan WHERE id = 1') ?: ['ditutup' => 0, 'buka' => null, 'tutup' => null, 'diumumkan' => 0, 'jadwal_umum' => null, 'daftar_publik' => 1, 'info_daftar_ulang' => ''];
    // Hasil terbuka sendiri saat waktunya tiba, tanpa tombol dan tanpa cron.
    $p['diumumkan'] = $p['diumumkan'] || ($p['jadwal_umum'] && strtotime($p['jadwal_umum']) <= time());
    return $p;
}

function pendaftaran_dibuka(): bool
{
    $p = pengaturan();
    $hari = date('Y-m-d');
    return !$p['ditutup'] && (!$p['buka'] || $hari >= $p['buka']) && (!$p['tutup'] || $hari <= $p['tutup']);
}

// Tombol panitia. Membuka juga menghapus jadwal yang masih membuat pendaftaran tertutup.
function atur_pendaftaran(bool $buka): void
{
    if (!$buka) {
        jalankan('UPDATE pengaturan SET ditutup = 1 WHERE id = 1');
        return;
    }
    $hari = date('Y-m-d');
    jalankan('UPDATE pengaturan SET ditutup = 0, buka = IF(buka > ?, NULL, buka), tutup = IF(tutup < ?, NULL, tutup) WHERE id = 1', [$hari, $hari]);
}

// 81.00 ditampilkan 81, 82.50 ditampilkan 82,5.
function nilai_tampil($n): string
{
    return $n === null || $n === '' ? '-' : rtrim(rtrim(number_format((float) $n, 2, ',', ''), '0'), ',');
}

function waktu(string $t): string
{
    return tanggal($t) . ', ' . date('H.i', strtotime($t));
}

function tanggal(?string $t): string
{
    static $bulan = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    if (!$t) {
        return '-';
    }
    $w = strtotime($t);
    return date('j', $w) . ' ' . $bulan[(int) date('n', $w)] . ' ' . date('Y', $w);
}

function daftar_jurusan(bool $aktifSaja = true): array
{
    return semua('SELECT * FROM jurusan' . ($aktifSaja ? ' WHERE aktif = 1' : '') . ' ORDER BY nama');
}

function data_siswa_dari_post(): array
{
    $data = [];
    foreach (KOLOM_SISWA as $kolom) {
        $data[$kolom] = input($kolom);
    }
    $data['nilai'] = str_replace(',', '.', $data['nilai']);
    return $data;
}

// Mengembalikan daftar kesalahan per kolom. Kosong berarti data valid.
function validasi_siswa(array $d, bool $lengkap = true, ?int $id = null): array
{
    $err = [];
    if (!preg_match("/^[\p{L}][\p{L} .,'-]{0,63}$/u", $d['nama'])) {
        $err['nama'] = 'Isi nama lengkap (huruf, spasi, titik; maksimal 64 karakter).';
    }
    if ($d['alamat'] === '' || mb_strlen($d['alamat']) > 255) {
        $err['alamat'] = 'Isi alamat (maksimal 255 karakter).';
    }
    if (!isset(DAFTAR_JENIS_KELAMIN[$d['jenis_kelamin']])) {
        $err['jenis_kelamin'] = 'Pilih jenis kelamin.';
    }
    if (!in_array($d['agama'], DAFTAR_AGAMA, true)) {
        $err['agama'] = 'Pilih agama.';
    }
    if ($d['sekolah_asal'] === '' || mb_strlen($d['sekolah_asal']) > 64) {
        $err['sekolah_asal'] = 'Isi asal sekolah (maksimal 64 karakter).';
    }

    $perlu = fn (string $k) => $lengkap || $d[$k] !== '';
    if ($perlu('nisn')) {
        if (!preg_match('/^\d{10}$/', $d['nisn'])) {
            $err['nisn'] = 'NISN terdiri dari 10 angka.';
        } elseif (baris('SELECT 1 FROM calon_siswa WHERE nisn = ? AND id <> ?', [$d['nisn'], $id ?? 0])) {
            $err['nisn'] = 'NISN ini sudah terdaftar. Buka menu Cek status.';
        }
    }
    if ($perlu('tempat_lahir') && ($d['tempat_lahir'] === '' || mb_strlen($d['tempat_lahir']) > 64)) {
        $err['tempat_lahir'] = 'Isi tempat lahir.';
    }
    if ($perlu('tanggal_lahir')) {
        $t = DateTime::createFromFormat('!Y-m-d', $d['tanggal_lahir']);
        if (!$t || $t->format('Y-m-d') !== $d['tanggal_lahir'] || $t > new DateTime('-10 years') || $t < new DateTime('-30 years')) {
            $err['tanggal_lahir'] = 'Isi tanggal lahir yang benar.';
        }
    }
    if ($perlu('telepon') && !preg_match('/^(\+62|0)\d{8,13}$/', $d['telepon'])) {
        $err['telepon'] = 'Isi nomor telepon, contoh 081234567890.';
    }
    if ($perlu('nama_wali') && !preg_match("/^[\p{L}][\p{L} .,'-]{0,63}$/u", $d['nama_wali'])) {
        $err['nama_wali'] = 'Isi nama orang tua atau wali.';
    }
    if ($perlu('nilai') && (!is_numeric($d['nilai']) || $d['nilai'] < 0 || $d['nilai'] > 100)) {
        $err['nilai'] = 'Isi nilai rata-rata rapor, 0 sampai 100.';
    }
    if ($perlu('jurusan_id')) {
        // Jurusan nonaktif tetap sah bagi siswa yang sudah memilihnya.
        $sah = baris('SELECT 1 FROM jurusan j WHERE j.id = ? AND (j.aktif = 1 OR EXISTS (SELECT 1 FROM calon_siswa s WHERE s.id = ? AND s.jurusan_id = j.id))', [(int) $d['jurusan_id'], $id ?? 0]);
        if (!$sah) {
            $err['jurusan_id'] = 'Pilih jurusan.';
        }
    }
    return $err;
}

function simpan_siswa(array $d, ?int $id = null): int
{
    global $db;
    $nilai = [];
    foreach (KOLOM_SISWA as $k) {
        $nilai[] = in_array($k, ['nisn', 'tanggal_lahir', 'nilai', 'jurusan_id'], true) && $d[$k] === '' ? null : $d[$k];
    }
    try {
        if ($id === null) {
            jalankan('INSERT INTO calon_siswa (' . implode(', ', KOLOM_SISWA) . ') VALUES (' . implode(', ', array_fill(0, count(KOLOM_SISWA), '?')) . ')', $nilai);
            $id = (int) mysqli_insert_id($db);
            jalankan("UPDATE calon_siswa SET nomor = CONCAT('PSB-', YEAR(dibuat), '-', LPAD(id, 4, '0')) WHERE id = ?", [$id]);
        } else {
            $lama = siswa($id);
            $pindah = $lama && (int) $lama['jurusan_id'] !== (int) $d['jurusan_id'];
            if ($pindah && in_array($lama['status'], STATUS_HASIL, true)) {
                throw new AturanDilanggar('Jurusan siswa yang sudah diputuskan tidak dapat diganti. Batalkan keputusannya terlebih dahulu.');
            }
            jalankan('UPDATE calon_siswa SET ' . implode(' = ?, ', KOLOM_SISWA) . ' = ? WHERE id = ?', [...$nilai, $id]);
            if ($pindah) {
                // Tes dan usulan jurusan lama tidak berlaku lagi.
                jalankan("UPDATE calon_siswa SET tes_jadwal = NULL, tes_tempat = '', nilai_tes = NULL, usulan = '', usulan_catatan = '', usulan_oleh = '' WHERE id = ?", [$id]);
            }
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() === 1062) {
            throw new AturanDilanggar('NISN ini sudah terdaftar.');
        }
        throw $e;
    }
    return $id;
}

function siswa(int $id): ?array
{
    return baris('SELECT s.*, j.nama AS jurusan FROM calon_siswa s LEFT JOIN jurusan j ON j.id = s.jurusan_id WHERE s.id = ?', [$id]);
}

// Hasil seleksi disembunyikan sampai diumumkan.
function status_tampil(array $s): string
{
    return in_array($s['status'], STATUS_HASIL, true) && !pengaturan()['diumumkan'] ? 'terverifikasi' : $s['status'];
}

function boleh_diubah(array $s): bool
{
    return in_array($s['status'], ['baru', 'perbaikan'], true);
}

// Panitia: semua. Guru: hanya siswa jurusannya. Pendaftar: hanya dirinya.
function boleh_lihat(int $siswaId): bool
{
    if ($siswaId === (int) ($_SESSION['siswa_id'] ?? 0)) {
        return true;
    }
    $u = akun_aktif();
    if (!$u || $u['peran'] !== 'guru') {
        return (bool) $u;
    }
    return (bool) baris("SELECT 1 FROM calon_siswa WHERE id = ? AND jurusan_id = ? AND status NOT IN ('baru', 'perbaikan')", [$siswaId, $u['jurusan_id']]);
}

function cari_pendaftar(string $nomor, string $tanggalLahir): int
{
    $kunci = 'status';
    if (diblokir($kunci)) {
        throw new AturanDilanggar('Terlalu banyak percobaan. Coba lagi 15 menit lagi.');
    }
    $s = baris('SELECT id FROM calon_siswa WHERE nomor = ? AND tanggal_lahir = ?', [strtoupper($nomor), $tanggalLahir]);
    if (!$s) {
        catat_gagal($kunci);
        throw new AturanDilanggar('Nomor pendaftaran atau tanggal lahir tidak cocok.');
    }
    return (int) $s['id'];
}

function berkas_siswa(int $siswaId): array
{
    return array_column(semua('SELECT * FROM berkas WHERE siswa_id = ?', [$siswaId]), null, 'jenis');
}

// $file: satu elemen $_FILES. Isi berkas diperiksa, bukan hanya namanya.
function simpan_berkas(int $siswaId, string $jenis, array $file, ?callable $pindah = null): void
{
    if (!isset(JENIS_BERKAS[$jenis])) {
        throw new AturanDilanggar('Jenis berkas tidak dikenal.');
    }
    $galat = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($galat === UPLOAD_ERR_NO_FILE) {
        throw new AturanDilanggar('Pilih berkas terlebih dahulu.');
    }
    if ($galat !== UPLOAD_ERR_OK || filesize($file['tmp_name']) > MAKS_BERKAS) {
        throw new AturanDilanggar('Ukuran berkas maksimal 2 MB.');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(TIPE_BERKAS[$mime])) {
        throw new AturanDilanggar('Berkas harus berupa foto JPG, PNG, atau PDF.');
    }
    $nama = bin2hex(random_bytes(16));
    if (!($pindah ?? 'move_uploaded_file')($file['tmp_name'], folder_berkas() . '/' . $nama)) {
        throw new AturanDilanggar('Berkas gagal disimpan. Pastikan folder uploads dapat ditulisi.');
    }
    $lama = baris('SELECT file FROM berkas WHERE siswa_id = ? AND jenis = ?', [$siswaId, $jenis]);
    jalankan('REPLACE INTO berkas (siswa_id, jenis, file, mime) VALUES (?, ?, ?, ?)', [$siswaId, $jenis, $nama, $mime]);
    if ($lama) {
        @unlink(folder_berkas() . '/' . $lama['file']);
    }
}

function hapus_siswa(int $id): void
{
    foreach (berkas_siswa($id) as $b) {
        @unlink(folder_berkas() . '/' . $b['file']);
    }
    jalankan('DELETE FROM berkas WHERE siswa_id = ?', [$id]);
    jalankan('DELETE FROM calon_siswa WHERE id = ?', [$id]);
}

// Mencegah dua admin melampaui kuota pada saat bersamaan.
function dengan_kunci(callable $aksi): mixed
{
    if ((int) baris("SELECT GET_LOCK('psb_seleksi', 5) AS k")['k'] !== 1) {
        throw new AturanDilanggar('Sistem sedang sibuk. Coba lagi.');
    }
    try {
        return $aksi();
    } finally {
        baris("SELECT RELEASE_LOCK('psb_seleksi') AS k");
    }
}

// Panitia hanya mengatur pemeriksaan berkas. Keputusan diterima atau ditolak lewat usulan guru.
function ubah_status(int $id, string $status, string $catatan): void
{
    if (!in_array($status, STATUS_BERKAS, true) || mb_strlen($catatan) > 500) {
        throw new AturanDilanggar('Status atau catatan tidak sah (maksimal 500 karakter).');
    }
    if ($status === 'perbaikan' && $catatan === '') {
        throw new AturanDilanggar('Tulis apa yang harus diperbaiki.');
    }
    $s = siswa($id) ?? throw new AturanDilanggar('Data tidak ditemukan.');
    if (in_array($s['status'], STATUS_HASIL, true)) {
        throw new AturanDilanggar('Siswa ini sudah diputuskan. Superadmin harus membatalkan keputusan terlebih dahulu.');
    }
    jalankan('UPDATE calon_siswa SET status = ?, catatan = ? WHERE id = ?', [$status, $catatan, $id]);
    if ($status !== 'terverifikasi') {
        jalankan("UPDATE calon_siswa SET tes_jadwal = NULL, tes_tempat = '', nilai_tes = NULL, usulan = '', usulan_catatan = '', usulan_oleh = '' WHERE id = ?", [$id]);
    }
}

// Siswa yang berkasnya lengkap, belum diputuskan, dan sesuai jurusan guru.
function siswa_untuk_guru(int $id, ?int $jurusan): array
{
    $s = siswa($id);
    if (!$s || ($jurusan !== null && (int) $s['jurusan_id'] !== $jurusan) || $s['status'] !== 'terverifikasi') {
        throw new AturanDilanggar('Siswa tidak ada di daftar jurusan Anda atau sudah diputuskan.');
    }
    return $s;
}

function panggil_tes(array $id, string $jadwal, string $tempat, ?int $jurusan): int
{
    $t = DateTime::createFromFormat('!Y-m-d\TH:i', $jadwal);
    if (!$t || $t->format('Y-m-d\TH:i') !== $jadwal || $t < new DateTime()) {
        throw new AturanDilanggar('Isi waktu tes yang belum lewat.');
    }
    if ($tempat === '' || mb_strlen($tempat) > 100) {
        throw new AturanDilanggar('Isi tempat tes (maksimal 100 karakter).');
    }
    if (!$id) {
        throw new AturanDilanggar('Centang siswa yang akan dipanggil.');
    }
    // Semua diperiksa dulu agar tidak ada yang tersimpan setengah.
    foreach ($id as $i) {
        siswa_untuk_guru((int) $i, $jurusan);
    }
    foreach ($id as $i) {
        jalankan('UPDATE calon_siswa SET tes_jadwal = ?, tes_tempat = ? WHERE id = ?', [$t->format('Y-m-d H:i:00'), $tempat, (int) $i]);
    }
    return count($id);
}

function usulkan(int $id, string $usulan, string $nilaiTes, string $catatan, string $guru, ?int $jurusan): void
{
    $s = siswa_untuk_guru($id, $jurusan);
    if (!$s['tes_jadwal']) {
        throw new AturanDilanggar('Panggil siswa untuk tes terlebih dahulu.');
    }
    if (!in_array($usulan, ['diterima', 'ditolak'], true) || mb_strlen($catatan) > 500) {
        throw new AturanDilanggar('Pilih diterima atau tidak diterima. Catatan maksimal 500 karakter.');
    }
    $nilaiTes = str_replace(',', '.', $nilaiTes);
    if ($nilaiTes !== '' && (!is_numeric($nilaiTes) || $nilaiTes < 0 || $nilaiTes > 100)) {
        throw new AturanDilanggar('Nilai tes 0 sampai 100.');
    }
    jalankan('UPDATE calon_siswa SET usulan = ?, nilai_tes = ?, usulan_catatan = ?, usulan_oleh = ? WHERE id = ?',
        [$usulan, $nilaiTes === '' ? null : $nilaiTes, $catatan, $guru, $id]);
}

function wajib_terkunci(): void
{
    if (pengaturan()['diumumkan']) {
        throw new AturanDilanggar('Hasil sudah diumumkan. Kunci pengumuman terlebih dahulu.');
    }
}

// Superadmin menyetujui usulan. Semua berhasil atau tidak sama sekali.
function setujui_usulan(array $id): int
{
    wajib_terkunci();
    if (!$id) {
        throw new AturanDilanggar('Centang siswa yang usulannya disetujui.');
    }
    return dengan_kunci(function () use ($id) {
        $setuju = [];
        $tambah = [];
        foreach (array_unique(array_map('intval', $id)) as $i) {
            $s = siswa($i);
            if (!$s || $s['status'] !== 'terverifikasi' || $s['usulan'] === '') {
                throw new AturanDilanggar('Ada usulan yang sudah berubah. Muat ulang halaman.');
            }
            $setuju[$i] = $s['usulan'];
            if ($s['usulan'] === 'diterima') {
                $tambah[$s['jurusan_id']] = ($tambah[$s['jurusan_id']] ?? 0) + 1;
            }
        }
        foreach ($tambah as $jurusan => $n) {
            $j = baris("SELECT nama, kuota, (SELECT COUNT(*) FROM calon_siswa WHERE jurusan_id = jurusan.id AND status = 'diterima') AS isi FROM jurusan WHERE id = ?", [$jurusan]);
            if (!$j || $j['isi'] + $n > $j['kuota']) {
                throw new AturanDilanggar('Kuota ' . ($j['nama'] ?? 'jurusan') . ' penuh. Sisa kursi: ' . max(0, ($j['kuota'] ?? 0) - ($j['isi'] ?? 0)) . '.');
            }
        }
        foreach ($setuju as $i => $status) {
            jalankan("UPDATE calon_siswa SET status = ?, catatan = '' WHERE id = ?", [$status, $i]);
        }
        return count($setuju);
    });
}

// Mengembalikan usulan ke guru untuk dinilai ulang.
function kembalikan_usulan(int $id): void
{
    wajib_terkunci();
    jalankan("UPDATE calon_siswa SET usulan = '' WHERE id = ? AND status = 'terverifikasi'", [$id]);
}

function batalkan_keputusan(int $id): void
{
    wajib_terkunci();
    $s = siswa($id) ?? throw new AturanDilanggar('Data tidak ditemukan.');
    if ($s['daftar_ulang']) {
        throw new AturanDilanggar('Batalkan tanda daftar ulang terlebih dahulu.');
    }
    jalankan("UPDATE calon_siswa SET status = 'terverifikasi' WHERE id = ? AND status IN ('diterima', 'cadangan', 'ditolak')", [$id]);
}

// Menyetujui semua usulan sekaligus, lalu membuka hasil sekarang (null) atau pada tanggal yang dipilih.
function umumkan(?string $jadwal = null): int
{
    wajib_terkunci();
    $t = null;
    if ($jadwal !== null) {
        $t = DateTime::createFromFormat('!Y-m-d\TH:i', $jadwal);
        if (!$t || $t->format('Y-m-d\TH:i') !== $jadwal || $t <= new DateTime()) {
            throw new AturanDilanggar('Isi tanggal dan jam pengumuman yang belum lewat.');
        }
    }
    $belum = (int) baris("SELECT COUNT(*) AS n FROM calon_siswa WHERE status = 'terverifikasi' AND usulan = ''")['n'];
    if ($belum) {
        throw new AturanDilanggar($belum . ' siswa belum dinilai guru. Selesaikan dulu agar semua hasil terbit bersamaan.');
    }
    $antre = array_column(semua("SELECT id FROM calon_siswa WHERE status = 'terverifikasi'"), 'id');
    $n = $antre ? setujui_usulan($antre) : 0;
    if (!baris("SELECT 1 FROM calon_siswa WHERE status IN ('diterima', 'cadangan', 'ditolak') LIMIT 1")) {
        throw new AturanDilanggar('Belum ada keputusan yang dapat diumumkan.');
    }
    jalankan('UPDATE pengaturan SET diumumkan = ?, jadwal_umum = ? WHERE id = 1', [$t ? 0 : 1, ($t ?? new DateTime())->format('Y-m-d H:i:00')]);
    return $n;
}

// Menyembunyikan hasil lagi dan membatalkan jadwal.
function kunci_pengumuman(): void
{
    jalankan('UPDATE pengaturan SET diumumkan = 0, jadwal_umum = NULL WHERE id = 1');
}

function tandai_daftar_ulang(int $id, bool $sudah): void
{
    $n = $sudah
        ? jalankan("UPDATE calon_siswa SET daftar_ulang = NOW() WHERE id = ? AND status = 'diterima' AND daftar_ulang IS NULL", [$id])
        : jalankan('UPDATE calon_siswa SET daftar_ulang = NULL WHERE id = ?', [$id]);
    if (!$n) {
        throw new AturanDilanggar('Hanya siswa yang diterima yang dapat daftar ulang.');
    }
}

// Menyamakan ejaan data lama agar tetap terpilih di formulir edit.
function normalisasi_agama(string $agama): string
{
    $lama = ['budha' => 'Buddha', 'katholik' => 'Katolik'];
    return $lama[strtolower($agama)] ?? ucfirst(strtolower($agama));
}

// Nilai teks yang diawali tanda rumus diberi apostrof agar aman dibuka di Excel.
function sel_csv(?string $v): string
{
    $v = (string) $v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
}

function form_siswa(array $d, array $err, string $tombol, bool $lengkap = true, bool $terkunci = false): void
{
    $isian = function (string $k, string $label, string $atribut, string $bantuan = '') use ($d, $err, $lengkap) {
        $wajib = $lengkap || !in_array($k, KOLOM_TAMBAHAN, true);
        echo '<label for="' . $k . '">' . e($label) . '</label>';
        if ($bantuan) {
            echo '<small id="' . $k . '-bantuan">' . e($bantuan) . '</small>';
        }
        echo '<input id="' . $k . '" name="' . $k . '" ' . $atribut . ($wajib ? ' required' : '')
            . ($bantuan ? ' aria-describedby="' . $k . '-bantuan"' : '') . ' value="' . e($d[$k] ?? '') . '">';
        if (isset($err[$k])) {
            echo '<span class="error">' . e($err[$k]) . '</span>';
        }
    };
    $salah = fn ($k) => isset($err[$k]) ? '<span class="error">' . e($err[$k]) . '</span>' : '';
    $jurusan = semua('SELECT id, nama FROM jurusan WHERE aktif = 1 OR id = ? ORDER BY nama', [(int) ($d['jurusan_id'] ?? 0)]);
    ?>
    <form method="post" class="form kartu"<?= $terkunci ? '' : ' data-bertahap' ?>>
        <?= csrf_field() ?>
        <?php if ($terkunci): ?><fieldset disabled class="kunci"><?php endif; ?>
        <?php if ($err): ?><p class="notice salah" role="alert">Ada isian yang perlu diperbaiki. Lihat tulisan merah.</p><?php endif; ?>
        <fieldset>
            <legend>Data diri</legend>
            <?php
            $isian('nama', 'Nama lengkap', 'type="text" maxlength="64" autocomplete="name"', 'Sesuai ijazah atau akta kelahiran.');
            $isian('nisn', 'NISN', 'type="text" inputmode="numeric" maxlength="10" pattern="[0-9]{10}"', 'Nomor Induk Siswa Nasional, 10 angka. Ada di rapor atau ijazah.');
            $isian('tempat_lahir', 'Tempat lahir', 'type="text" maxlength="64"');
            $isian('tanggal_lahir', 'Tanggal lahir', 'type="date"');
            ?>
            <span class="judul-isian" id="jk">Jenis kelamin</span>
            <div role="radiogroup" aria-labelledby="jk" class="pilihan-baris">
                <?php foreach (DAFTAR_JENIS_KELAMIN as $nilai => $label): ?>
                    <label class="pilihan"><input type="radio" name="jenis_kelamin" value="<?= e($nilai) ?>" required<?= ($d['jenis_kelamin'] ?? '') === $nilai ? ' checked' : '' ?>> <?= e($label) ?></label>
                <?php endforeach; ?>
            </div>
            <?= $salah('jenis_kelamin') ?>
            <label for="agama">Agama</label>
            <select id="agama" name="agama" required>
                <option value="">Pilih agama</option>
                <?php foreach (DAFTAR_AGAMA as $agama): ?>
                    <option<?= ($d['agama'] ?? '') === $agama ? ' selected' : '' ?>><?= e($agama) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $salah('agama') ?>
        </fieldset>
        <fieldset>
            <legend>Alamat dan orang tua</legend>
            <label for="alamat">Alamat tinggal</label>
            <textarea id="alamat" name="alamat" maxlength="255" rows="3" required><?= e($d['alamat'] ?? '') ?></textarea>
            <?= $salah('alamat') ?>
            <?php
            $isian('nama_wali', 'Nama orang tua atau wali', 'type="text" maxlength="64"');
            $isian('telepon', 'Nomor HP yang aktif', 'type="tel" maxlength="15" autocomplete="tel"', 'Milik siswa atau orang tua.');
            ?>
        </fieldset>
        <fieldset>
            <legend>Sekolah dan jurusan</legend>
            <?php
            $isian('sekolah_asal', 'Asal sekolah', 'type="text" maxlength="64"');
            $isian('nilai', 'Nilai rata-rata rapor', 'type="text" inputmode="decimal" maxlength="6"', 'Contoh: 82,5');
            ?>
            <label for="jurusan_id">Jurusan yang dipilih</label>
            <select id="jurusan_id" name="jurusan_id"<?= $lengkap ? ' required' : '' ?>>
                <option value="">Pilih jurusan</option>
                <?php foreach ($jurusan as $j): ?>
                    <option value="<?= (int) $j['id'] ?>"<?= (int) ($d['jurusan_id'] ?? 0) === (int) $j['id'] ? ' selected' : '' ?>><?= e($j['nama']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $salah('jurusan_id') ?>
        </fieldset>
        <button type="submit" class="btn btn-utama"><?= e($tombol) ?></button>
        <?php if ($terkunci): ?></fieldset><?php endif; ?>
    </form>
    <?php
}

function ringkasan_data(array $s): void
{
    $baris = [
        'Nomor pendaftaran' => $s['nomor'], 'Nama' => $s['nama'], 'NISN' => $s['nisn'],
        'Tempat, tanggal lahir' => trim($s['tempat_lahir'] . ', ' . tanggal($s['tanggal_lahir']), ', '),
        'Jenis kelamin' => DAFTAR_JENIS_KELAMIN[$s['jenis_kelamin']] ?? $s['jenis_kelamin'], 'Agama' => $s['agama'],
        'Alamat' => $s['alamat'], 'Orang tua atau wali' => $s['nama_wali'], 'Nomor HP' => $s['telepon'],
        'Asal sekolah' => $s['sekolah_asal'], 'Nilai rata-rata' => $s['nilai'] === null ? null : nilai_tampil($s['nilai']), 'Jurusan' => $s['jurusan'],
    ];
    echo '<dl class="rinci">';
    foreach ($baris as $k => $v) {
        echo '<dt>' . e($k) . '</dt><dd>' . e($v === null || $v === '' ? '-' : $v) . '</dd>';
    }
    echo '</dl>';
}

function lencana(string $status): string
{
    return '<span class="lencana s-' . e($status) . '">' . e(STATUS[$status] ?? $status) . '</span>';
}
