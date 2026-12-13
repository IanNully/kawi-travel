<?php
/**
 * Query untuk halaman publik (hanya baca). Aturan "perjalanan mana yang boleh
 * tampil ke pelanggan" ada di SATU tempat di sini (FR-01):
 *   - status_perjalanan = 'terjadwal'
 *   - tanggalnya belum lewat (hari ini atau sesudahnya)
 *   - dalam batas hari tampil (parameter batas_hari_tampil, awal 60 hari)
 *
 * Hari ini dihitung di PHP (zona waktu WITA dari config), bukan CURDATE() MySQL,
 * agar tidak bergeser bila zona waktu server database berbeda.
 */

/** Rentang tanggal yang tampil: ['dari' => 'Y-m-d', 'sampai' => 'Y-m-d']. */
function rentangTampilPublik(PDO $pdo): array
{
    $batas = (int) ambilPengaturan($pdo, 'batas_hari_tampil', '60');
    $batas = max(1, min(365, $batas));
    return [
        'dari'   => date('Y-m-d'),
        'sampai' => date('Y-m-d', strtotime("+$batas days")),
    ];
}

/** Potongan SELECT yang sama untuk daftar dan detail. */
function sqlDasarPublik(): string
{
    return "SELECT p.id_perjalanan, p.tanggal, p.jam, p.catatan,
                   r.asal, r.tujuan, r.tarif_kursi, r.biaya_kursi_depan, r.estimasi_durasi,
                   m.nama_mobil, m.jenis, m.foto,
                   (SELECT COUNT(*) FROM kursi_perjalanan k
                     WHERE k.id_perjalanan = p.id_perjalanan AND k.status_kursi = 'tersedia') AS sisa_kursi
              FROM perjalanan p
              JOIN rute r  ON r.id_rute  = p.id_rute
              JOIN mobil m ON m.id_mobil = p.id_mobil
             WHERE p.status_perjalanan = 'terjadwal'
               AND p.tanggal >= ? AND p.tanggal <= ?";
}

/**
 * Daftar jadwal publik dengan filter opsional: ['asal' => ..., 'tujuan' => ..., 'tanggal' => 'Y-m-d'].
 * Nilai filter dikirim lewat placeholder (?), bukan disambung ke SQL.
 */
function jadwalPublik(PDO $pdo, array $filter = []): array
{
    $rentang = rentangTampilPublik($pdo);
    $sql     = sqlDasarPublik();
    $param   = [$rentang['dari'], $rentang['sampai']];

    if (($filter['asal'] ?? '') !== '') {
        $sql .= ' AND r.asal = ?';
        $param[] = $filter['asal'];
    }
    if (($filter['tujuan'] ?? '') !== '') {
        $sql .= ' AND r.tujuan = ?';
        $param[] = $filter['tujuan'];
    }
    if (($filter['tanggal'] ?? '') !== '') {
        $sql .= ' AND p.tanggal = ?';
        $param[] = $filter['tanggal'];
    }
    $sql .= ' ORDER BY p.tanggal, p.jam';

    $st = $pdo->prepare($sql);
    $st->execute($param);
    return $st->fetchAll();
}

/** Satu perjalanan untuk halaman detail, atau null bila tidak boleh tampil / tidak ada. */
function perjalananPublik(PDO $pdo, int $id): ?array
{
    $rentang = rentangTampilPublik($pdo);
    $st = $pdo->prepare(sqlDasarPublik() . ' AND p.id_perjalanan = ?');
    $st->execute([$rentang['dari'], $rentang['sampai'], $id]);
    $baris = $st->fetch();
    return $baris ?: null;
}

/** Pilihan kota untuk filter: hanya kota yang memang ada di jadwal yang tampil. */
function opsiFilterPublik(PDO $pdo): array
{
    $rentang = rentangTampilPublik($pdo);
    $hasil = ['asal' => [], 'tujuan' => []];

    foreach (['asal', 'tujuan'] as $kolom) {
        // $kolom berasal dari daftar tetap di atas (bukan input pengguna), aman disisipkan.
        $st = $pdo->prepare(
            "SELECT DISTINCT r.$kolom
               FROM perjalanan p JOIN rute r ON r.id_rute = p.id_rute
              WHERE p.status_perjalanan = 'terjadwal' AND p.tanggal >= ? AND p.tanggal <= ?
              ORDER BY r.$kolom"
        );
        $st->execute([$rentang['dari'], $rentang['sampai']]);
        $hasil[$kolom] = $st->fetchAll(PDO::FETCH_COLUMN);
    }
    return $hasil;
}

// ------------------------------------------------------------
// Travel Carter (Fase 5)
// ------------------------------------------------------------

/**
 * Mobil yang boleh tampil di halaman Carter: status_mobil = 'tanpa_trip'
 * (tidak punya perjalanan aktif dan bukan maintenance). Status itu dihitung
 * otomatis oleh perbaruiStatusMobil(), jadi di sini cukup membaca kolomnya.
 *
 * $lokasi = '' berarti semua kota. Satu query melayani dua keadaan:
 * kondisi (? = '' OR lokasi_mobil = ?) otomatis benar bila filter kosong.
 */
function mobilCarter(PDO $pdo, string $lokasi = ''): array
{
    $st = $pdo->prepare(
        "SELECT * FROM mobil
          WHERE status_mobil = 'tanpa_trip'
            AND (? = '' OR lokasi_mobil = ?)
          ORDER BY lokasi_mobil, nama_mobil"
    );
    $st->execute([$lokasi, $lokasi]);
    return $st->fetchAll();
}

/** Pilihan kota untuk filter: hanya kota yang memang punya mobil kosong. */
function opsiLokasiCarter(PDO $pdo): array
{
    $st = $pdo->query(
        "SELECT DISTINCT lokasi_mobil FROM mobil
          WHERE status_mobil = 'tanpa_trip'
          ORDER BY lokasi_mobil"
    );
    return $st->fetchAll(PDO::FETCH_COLUMN);
}

/** Alamat gambar mobil: foto unggahan, atau gambar pengganti bila belum ada. */
function urlFotoMobil(?string $foto): string
{
    if ($foto !== null && $foto !== '' && preg_match('/^[a-f0-9]{16}\.(jpg|png|webp)$/', $foto)) {
        return url('uploads/mobil/' . $foto);
    }
    return url('assets/img/mobil-kosong.svg');
}
