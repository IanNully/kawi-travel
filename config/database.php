<?php
$host       = 'localhost';
$dbName     = 'kawi_travel';
$user       = 'root';
$pass       = '';
$charset    = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$dbName;charset=$charset";

$opsi = [
    PDO:: ATTR_ERRMODE              => PDO::ERRMODE_EXCEPTION,
    PDO:: ATTR_DEFAULT_FETCH_MODE   => PDO::FETCH_ASSOC,
    PDO:: ATTR_EMULATE_PREPARES     => FALSE,
];

try {
    return new PDO($dsn, $user, $pass, $opsi);
} catch (PDOException $e) {
    http_response_code(500);
    exit('koneksi database gagal. periksa config/database.php dan pastikan MySQL menyala.');
}