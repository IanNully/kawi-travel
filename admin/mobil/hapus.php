<?php
/**
 * Hapus mobil. Bila dipakai perjalanan, database menolak (RESTRICT) dan kita
 * sarankan status Maintenance/Libur. Foto dihapus HANYA setelah baris terhapus.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/mobil/index.php');
}
wajibCsrf();

$id = (int) ($_POST['id_mobil'] ?? 0);

// Catat nama foto dulu, karena setelah baris dihapus datanya hilang.
$st = $pdo->prepare('SELECT foto FROM mobil WHERE id_mobil = ?');
$st->execute([$id]);
$baris = $st->fetch();

if (!$baris) {
    setFlash('galat', 'Mobil tidak ditemukan atau sudah dihapus.');
    alihkan('admin/mobil/index.php');
}

try {
    $hapus = $pdo->prepare('DELETE FROM mobil WHERE id_mobil = ?');
    $hapus->execute([$id]);

    hapusFotoMobil($baris['foto']);
    setFlash('sukses', 'Mobil berhasil dihapus.');
} catch (PDOException $e) {
    if (($e->errorInfo[1] ?? 0) === 1451) {
        setFlash('galat', 'Mobil tidak bisa dihapus karena sudah dipakai oleh perjalanan. '
                        . 'Ubah statusnya menjadi Maintenance/Libur bila tidak ingin dipakai lagi.');
    } else {
        setFlash('galat', 'Terjadi kesalahan database saat menghapus mobil.');
    }
}

alihkan('admin/mobil/index.php');
