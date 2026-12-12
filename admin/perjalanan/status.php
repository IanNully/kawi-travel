<?php
/**
 * Memproses tombol ubah status perjalanan (FR-16).
 * Seluruh aturan ada di ubahStatusPerjalanan() (includes/perjalanan.php).
 */
require_once __DIR__ . '/../../includes/init.php';
wajibLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/perjalanan/index.php');
}
wajibCsrf();

$id    = (int) ($_POST['id_perjalanan'] ?? 0);
$baru  = (string) ($_POST['status_baru'] ?? '');

$hasil = ubahStatusPerjalanan($pdo, $id, $baru);
setFlash($hasil['ok'] ? 'sukses' : 'galat', $hasil['pesan']);

alihkan('admin/perjalanan/detail.php?id=' . $id);
