<?php
/**
 * Memproses form penumpang (tambah dan ubah). Validasi, lalu simpanPenumpang()
 * (includes/penumpang.php) yang menyimpan penumpang + kursi dalam satu transaksi.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/perjalanan/index.php');
}
wajibCsrf();

$idPenumpang  = (int) ($_POST['id_penumpang'] ?? 0);
$idPerjalanan = (int) ($_POST['id_perjalanan'] ?? 0);

// Saat ubah, perjalanannya diambil dari DATABASE (bukan dari kiriman form).
if ($idPenumpang > 0) {
    $pn = ambilPenumpang($pdo, $idPenumpang);
    if (!$pn) {
        setFlash('galat', 'Penumpang tidak ditemukan.');
        alihkan('admin/perjalanan/index.php');
    }
    $idPerjalanan = (int) $pn['id_perjalanan'];
    if (statusPenumpangAkhir($pn['status_penumpang'])) {
        setFlash('galat', 'Penumpang berstatus akhir tidak bisa diubah.');
        alihkan('admin/perjalanan/detail.php?id=' . $idPerjalanan);
    }
} else {
    $st = $pdo->prepare('SELECT status_perjalanan FROM perjalanan WHERE id_perjalanan = ?');
    $st->execute([$idPerjalanan]);
    $statusPerjalanan = $st->fetchColumn();
    if ($statusPerjalanan === false) {
        setFlash('galat', 'Perjalanan tidak ditemukan.');
        alihkan('admin/perjalanan/index.php');
    }
    if (!in_array($statusPerjalanan, ['terjadwal', 'berangkat'], true)) {
        setFlash('galat', 'Penumpang baru hanya bisa ditambahkan pada perjalanan Terjadwal atau Berangkat.');
        alihkan('admin/perjalanan/detail.php?id=' . $idPerjalanan);
    }
}

$kursiKiriman = $_POST['kursi'] ?? [];
if (!is_array($kursiKiriman)) {
    $kursiKiriman = [];
}
// Ubah ke bilangan bulat positif dan buang yang kembar.
$idKursi = array_values(array_unique(array_filter(array_map('intval', $kursiKiriman), fn ($v) => $v > 0)));

$data = [
    'nama'         => trim($_POST['nama'] ?? ''),
    'no_hp'        => normalisasiHp(trim($_POST['no_hp'] ?? '')),
    'titik_jemput' => trim($_POST['titik_jemput'] ?? ''),
];

// ---------- Validasi ----------
$galat = [];
if ($data['nama'] === '' || mb_strlen($data['nama']) > 100) {
    $galat[] = 'Nama wajib diisi (maksimal 100 karakter).';
}
if (!hpValid($data['no_hp'])) {
    $galat[] = 'No. HP tidak valid. Contoh: 0812-3456-7890 (11-15 digit).';
}
if ($data['titik_jemput'] === '' || mb_strlen($data['titik_jemput']) > 255) {
    $galat[] = 'Titik jemput wajib diisi (maksimal 255 karakter).';
}
if (!$idKursi) {
    $galat[] = 'Pilih minimal satu kursi.';
}

if ($galat) {
    foreach ($galat as $g) {
        setFlash('galat', $g);
    }
    simpanInputLama($data + ['kursi' => $idKursi]);
    alihkan('admin/penumpang/form.php?' . ($idPenumpang > 0 ? 'id=' . $idPenumpang : 'id_perjalanan=' . $idPerjalanan));
}

// ---------- Simpan (penumpang + kursi + estimasi, satu transaksi) ----------
$hasil = simpanPenumpang($pdo, $idPerjalanan, $idPenumpang > 0 ? $idPenumpang : null, $data, $idKursi);

if (!$hasil['ok']) {
    setFlash('galat', $hasil['pesan']);
    simpanInputLama($data + ['kursi' => $idKursi]);
    alihkan('admin/penumpang/form.php?' . ($idPenumpang > 0 ? 'id=' . $idPenumpang : 'id_perjalanan=' . $idPerjalanan));
}

setFlash('sukses', $idPenumpang > 0 ? 'Data penumpang diperbarui.' : 'Penumpang ditambahkan dengan status Belum Siap.');
alihkan('admin/perjalanan/detail.php?id=' . $idPerjalanan);
