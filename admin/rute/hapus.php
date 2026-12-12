<?php
/**
 * Hapus rute. Bila rute masih dipakai perjalanan, DATABASE yang menolak
 * (FOREIGN KEY ... ON DELETE RESTRICT). Aplikasi hanya menangkap galatnya
 * dan menampilkan pesan yang mudah dipahami.
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/rute/index.php');
}
wajibCsrf();

$id = (int) ($_POST['id_rute'] ?? 0);

try {
    $st = $pdo->prepare('DELETE FROM rute WHERE id_rute = ?');
    $st->execute([$id]);

    if ($st->rowCount() === 0) {
        setFlash('galat', 'Rute tidak ditemukan atau sudah dihapus.');
    } else {
        setFlash('sukses', 'Rute berhasil dihapus.');
    }
} catch (PDOException $e) {
    // Kode 1451 = "Cannot delete or update a parent row" (ditolak oleh FK RESTRICT).
    if (($e->errorInfo[1] ?? 0) === 1451) {
        setFlash('galat', 'Rute tidak bisa dihapus karena masih dipakai oleh perjalanan.');
    } else {
        setFlash('galat', 'Terjadi kesalahan database saat menghapus rute.');
    }
}

alihkan('admin/rute/index.php');
