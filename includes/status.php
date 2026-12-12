<?php
/**
 * Pusat daftar status (label + warna). Satu hal diatur di satu tempat (NFR-07).
 *
 * Fase 2 : status mobil.
 * Fase 6 : status penumpang akan ditambahkan di file ini (label, warna, transisi).
 *
 * Warna adalah nama kelas CSS 'lencana-<warna>' di assets/css/admin.css.
 */

function daftarStatusMobil(): array
{
    return [
        'dipakai_trip' => ['label' => 'Dipakai Trip',      'warna' => 'biru'],
        'tanpa_trip'   => ['label' => 'Tanpa Trip',        'warna' => 'hijau'],
        'maintenance'  => ['label' => 'Maintenance/Libur', 'warna' => 'abu'],
    ];
}

/**
 * Status perjalanan (Fase 3).
 *   'tujuan' : status yang boleh dituju dari status ini (aturan transisi, dicek di server)
 *   'aksi'   : tulisan tombol untuk MENUJU status ini
 *   'aktif'  : dihitung "aktif" untuk status mobil (perbaruiStatusMobil() memakai
 *              daftar 'terjadwal' dan 'berangkat' yang sama)
 * Status 'selesai' dan 'dibatalkan' bersifat akhir (tujuan kosong).
 */
function daftarStatusPerjalanan(): array
{
    return [
        'terjadwal'  => ['label' => 'Terjadwal',  'warna' => 'biru',  'aksi' => 'Kembalikan ke Terjadwal',
                         'aktif' => true,  'tujuan' => ['berangkat', 'dibatalkan']],
        'berangkat'  => ['label' => 'Berangkat',  'warna' => 'ungu',  'aksi' => 'Tandai Berangkat',
                         'aktif' => true,  'tujuan' => ['selesai', 'terjadwal', 'dibatalkan']],
        'selesai'    => ['label' => 'Selesai',    'warna' => 'hijau', 'aksi' => 'Tandai Selesai',
                         'aktif' => false, 'tujuan' => []],
        'dibatalkan' => ['label' => 'Dibatalkan', 'warna' => 'merah', 'aksi' => 'Batalkan Perjalanan',
                         'aktif' => false, 'tujuan' => []],
    ];
}

/** Lencana untuk nilai status_perjalanan dari database. */
function lencanaStatusPerjalanan(string $status): string
{
    $info = daftarStatusPerjalanan()[$status] ?? ['label' => $status, 'warna' => 'abu'];
    return lencana($info['label'], $info['warna']);
}

/** Cetak lencana HTML (sudah di-escape): lencana('Tanpa Trip', 'hijau') */
function lencana(string $label, string $warna): string
{
    return '<span class="lencana lencana-' . e($warna) . '">' . e($label) . '</span>';
}

/** Lencana untuk nilai status_mobil dari database. */
function lencanaStatusMobil(string $status): string
{
    $daftar = daftarStatusMobil();
    $info   = $daftar[$status] ?? ['label' => $status, 'warna' => 'abu'];
    return lencana($info['label'], $info['warna']);
}
