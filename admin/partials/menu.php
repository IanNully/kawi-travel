<?php
/**
 * Daftar menu panel admin. 
 * Kunci pertama ('rute', 'mobil', ...) dicocokkan dengan $menuAktif di halaman.
 */
$daftarMenu = [
    'dashboard' => ['Dashboard', 'admin/index.php'],
    'rute'      => ['Rute',      'admin/rute/index.php'],
    'mobil'     => ['Mobil',     'admin/mobil/index.php'],
    'perjalanan' => ['Perjalanan', 'admin/perjalanan/index.php'],
    'parameter' => ['Parameter', 'admin/parameter.php'],
];
?>
<nav class="menu" aria-label="Menu admin">
    <?php foreach ($daftarMenu as $kunci => [$label, $path]): ?>
        <a href="<?= e(url($path)) ?>"<?= ($menuAktif ?? '') === $kunci ? ' class="aktif" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('public/index.php')) ?>" target="_blank" rel="noopener">Lihat Situs &#8599;</a>
</nav>
