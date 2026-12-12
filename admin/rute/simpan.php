<?php
/**
 * Memproses form rute (tambah dan ubah). Tidak menampilkan HTML, hanya
 * memeriksa -> menyimpan -> mengalihkan (pola "Post/Redirect/Get":
 * kalau halaman di-refresh, form tidak terkirim dua kali).
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/rute/index.php');
}
wajibCsrf();

$id   = (int) ($_POST['id_rute'] ?? 0);
$data = [
    'asal'              => trim($_POST['asal'] ?? ''),
    'tujuan'            => trim($_POST['tujuan'] ?? ''),
    'tarif_kursi'       => trim($_POST['tarif_kursi'] ?? ''),
    'biaya_kursi_depan' => trim($_POST['biaya_kursi_depan'] ?? ''),
    'estimasi_durasi'   => trim($_POST['estimasi_durasi'] ?? ''),
];

// ---------- Validasi (di server; atribut HTML required hanya kemudahan) ----------
$galat = [];

if ($data['asal'] === '' || mb_strlen($data['asal']) > 50) {
    $galat[] = 'Kota asal wajib diisi (maksimal 50 karakter).';
}
if ($data['tujuan'] === '' || mb_strlen($data['tujuan']) > 50) {
    $galat[] = 'Kota tujuan wajib diisi (maksimal 50 karakter).';
}
if ($data['asal'] !== '' && mb_strtolower($data['asal']) === mb_strtolower($data['tujuan'])) {
    $galat[] = 'Kota asal dan tujuan tidak boleh sama.';
}

$tarif = parseUang($data['tarif_kursi']);
$depan = parseUang($data['biaya_kursi_depan']);
if ($tarif === null) {
    $galat[] = 'Tarif per kursi harus berupa angka (tanpa titik/koma ribuan).';
}
if ($depan === null) {
    $galat[] = 'Biaya kursi depan harus berupa angka (isi 0 bila tidak ada).';
}
if (mb_strlen($data['estimasi_durasi']) > 30) {
    $galat[] = 'Estimasi durasi maksimal 30 karakter.';
}

// Saat ubah: pastikan rutenya memang ada.
if ($id > 0) {
    $cek = $pdo->prepare('SELECT COUNT(*) FROM rute WHERE id_rute = ?');
    $cek->execute([$id]);
    if (!$cek->fetchColumn()) {
        setFlash('galat', 'Rute tidak ditemukan.');
        alihkan('admin/rute/index.php');
    }
}

if ($galat) {
    foreach ($galat as $g) {
        setFlash('galat', $g);
    }
    simpanInputLama($data);
    alihkan('admin/rute/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

// ---------- Simpan (prepared statement: data dikirim terpisah dari SQL) ----------
$durasi = $data['estimasi_durasi'] === '' ? null : $data['estimasi_durasi'];

if ($id > 0) {
    $st = $pdo->prepare(
        'UPDATE rute SET asal = ?, tujuan = ?, tarif_kursi = ?, biaya_kursi_depan = ?, estimasi_durasi = ?
          WHERE id_rute = ?'
    );
    $st->execute([$data['asal'], $data['tujuan'], $tarif, $depan, $durasi, $id]);
    setFlash('sukses', 'Rute berhasil diperbarui.');
} else {
    $st = $pdo->prepare(
        'INSERT INTO rute (asal, tujuan, tarif_kursi, biaya_kursi_depan, estimasi_durasi)
         VALUES (?, ?, ?, ?, ?)'
    );
    $st->execute([$data['asal'], $data['tujuan'], $tarif, $depan, $durasi]);
    setFlash('sukses', 'Rute berhasil ditambahkan.');
}

alihkan('admin/rute/index.php');
