<?php
/**
 * Memproses form perjalanan.
 *
 * Tambah : INSERT perjalanan + buat kursi + perbarui status mobil  (satu transaksi)
 * Ubah   : UPDATE perjalanan + perbarui status mobil LAMA dan BARU (satu transaksi)
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/perjalanan/index.php');
}
wajibCsrf();

$id   = (int) ($_POST['id_perjalanan'] ?? 0);
$data = [
    'id_rute'  => (int) ($_POST['id_rute'] ?? 0),
    'id_mobil' => (int) ($_POST['id_mobil'] ?? 0),
    'tanggal'  => trim($_POST['tanggal'] ?? ''),
    'jam'      => trim($_POST['jam'] ?? ''),
    'catatan'  => trim($_POST['catatan'] ?? ''),
];

// Data lama (bila ubah).
$lama = null;
if ($id > 0) {
    $st = $pdo->prepare('SELECT * FROM perjalanan WHERE id_perjalanan = ?');
    $st->execute([$id]);
    $lama = $st->fetch();
    if (!$lama) {
        setFlash('galat', 'Perjalanan tidak ditemukan.');
        alihkan('admin/perjalanan/index.php');
    }
}

// ---------- Validasi ----------
$galat = [];

// Rute harus ada.
$cek = $pdo->prepare('SELECT COUNT(*) FROM rute WHERE id_rute = ?');
$cek->execute([$data['id_rute']]);
if (!$cek->fetchColumn()) {
    $galat[] = 'Pilih rute yang valid.';
}

// Mobil harus ada dan tidak maintenance (kecuali tidak diganti pada perjalanan yang sudah ada).
$st = $pdo->prepare('SELECT id_mobil, status_mobil FROM mobil WHERE id_mobil = ?');
$st->execute([$data['id_mobil']]);
$mobil = $st->fetch();
$mobilBerganti = !$lama || (int) $lama['id_mobil'] !== $data['id_mobil'];
if (!$mobil) {
    $galat[] = 'Pilih mobil yang valid.';
} elseif ($mobil['status_mobil'] === 'maintenance' && $mobilBerganti) {
    $galat[] = 'Mobil yang sedang Maintenance/Libur tidak bisa dipakai untuk perjalanan.';
}

// Aturan: mobil tidak boleh diganti bila perjalanan sudah punya penumpang.
if ($lama && $mobilBerganti && hitungPenumpangPerjalanan($pdo, $id) > 0) {
    $galat[] = 'Mobil tidak bisa diganti karena perjalanan ini sudah punya penumpang.';
}

// Tanggal: format Y-m-d yang benar-benar ada (menolak 2026-02-31). Perjalanan BARU tidak boleh di masa lalu.
$tgl = DateTime::createFromFormat('Y-m-d', $data['tanggal']);
if (!$tgl || $tgl->format('Y-m-d') !== $data['tanggal']) {
    $galat[] = 'Tanggal berangkat tidak valid.';
} elseif (!$lama && $data['tanggal'] < date('Y-m-d')) {
    $galat[] = 'Tanggal berangkat tidak boleh sebelum hari ini.';
}

// Jam: 'HH:MM' atau 'HH:MM:SS'.
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $data['jam'])) {
    $galat[] = 'Jam berangkat tidak valid.';
} elseif (strlen($data['jam']) === 5) {
    $data['jam'] .= ':00';
}

if (mb_strlen($data['catatan']) > 255) {
    $galat[] = 'Catatan maksimal 255 karakter.';
}

if ($galat) {
    foreach ($galat as $g) {
        setFlash('galat', $g);
    }
    simpanInputLama($data);
    alihkan('admin/perjalanan/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

// ---------- Simpan (satu paket) ----------
$catatan = $data['catatan'] === '' ? null : $data['catatan'];

try {
    $pdo->beginTransaction();

    if ($id === 0) {
        $st = $pdo->prepare(
            "INSERT INTO perjalanan (id_rute, id_mobil, tanggal, jam, status_perjalanan, catatan)
             VALUES (?, ?, ?, ?, 'terjadwal', ?)"
        );
        $st->execute([$data['id_rute'], $data['id_mobil'], $data['tanggal'], $data['jam'], $catatan]);
        $idBaru = (int) $pdo->lastInsertId();

        buatKursiPerjalanan($pdo, $idBaru);                 // 6 kursi sekaligus
        perbaruiStatusMobil($pdo, $data['id_mobil']);       // mobil -> dipakai_trip
    } else {
        $st = $pdo->prepare(
            'UPDATE perjalanan SET id_rute = ?, id_mobil = ?, tanggal = ?, jam = ?, catatan = ?
              WHERE id_perjalanan = ?'
        );
        $st->execute([$data['id_rute'], $data['id_mobil'], $data['tanggal'], $data['jam'], $catatan, $id]);

        // Mobil berganti: KEDUA mobil dihitung ulang. Yang lama mungkin jadi tanpa_trip,
        // yang baru jadi dipakai_trip. Bila mobil sama, pemanggilan kedua tidak berbahaya.
        perbaruiStatusMobil($pdo, (int) $lama['id_mobil']);
        perbaruiStatusMobil($pdo, $data['id_mobil']);
    }

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();       // gagal di tengah jalan -> tidak ada yang tersimpan
    }
    setFlash('galat', 'Terjadi kesalahan database saat menyimpan perjalanan.');
    simpanInputLama($data);
    alihkan('admin/perjalanan/form.php' . ($id > 0 ? '?id=' . $id : ''));
}

if ($id === 0) {
    setFlash('sukses', 'Perjalanan ditambahkan dan 6 kursi dibuat otomatis.');
    alihkan('admin/perjalanan/detail.php?id=' . $idBaru);
}
setFlash('sukses', 'Perjalanan berhasil diperbarui.');
alihkan('admin/perjalanan/detail.php?id=' . $id);
