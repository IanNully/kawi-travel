<?php
/**
 * Hapus perjalanan. Ditolak bila sudah punya penumpang (sarankan status Dibatalkan).
 * Kursi ikut terhapus otomatis (FK ON DELETE CASCADE). Setelah itu status mobil
 * dihitung ulang, karena mobil mungkin tidak lagi punya perjalanan aktif.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/perjalanan/index.php');
}
wajibCsrf();

$id = (int) ($_POST['id_perjalanan'] ?? 0);

$st = $pdo->prepare('SELECT id_mobil FROM perjalanan WHERE id_perjalanan = ?');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    setFlash('galat', 'Perjalanan tidak ditemukan atau sudah dihapus.');
    alihkan('admin/perjalanan/index.php');
}

$jumlah = hitungPenumpangPerjalanan($pdo, $id);
if ($jumlah > 0) {
    setFlash('galat', "Perjalanan tidak bisa dihapus karena sudah punya $jumlah penumpang. "
                    . 'Ubah statusnya menjadi Dibatalkan bila perjalanan tidak jadi.');
    alihkan('admin/perjalanan/detail.php?id=' . $id);
}

try {
    $pdo->beginTransaction();
    $hapus = $pdo->prepare('DELETE FROM perjalanan WHERE id_perjalanan = ?');
    $hapus->execute([$id]);
    perbaruiStatusMobil($pdo, (int) $p['id_mobil']);
    $pdo->commit();
    setFlash('sukses', 'Perjalanan berhasil dihapus.');
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    setFlash('galat', 'Terjadi kesalahan database saat menghapus perjalanan.');
}

alihkan('admin/perjalanan/index.php');
