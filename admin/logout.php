<?php
require_once __DIR__ . '/../includes/init.php';

// Logout lewat POST + token CSRF, bukan tautan biasa. Jadi situs lain tidak
// bisa memaksa admin keluar hanya dengan menaruh <img src=".../logout.php">.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('admin/index.php');
}
wajibCsrf();

keluarkanSesi();
alihkan('admin/login.php');
