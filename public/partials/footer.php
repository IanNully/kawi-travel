</main>
<footer class="kaki">
    <p><?= e($namaPerusahaan) ?> &middot; Travel Kalimantan</p>
    <?php if ($waAdmin !== ''): ?>
        <p><a class="tombol tombol-wa"
              href="<?= e(buatLinkWa($waAdmin, 'Halo admin ' . $namaPerusahaan . ', saya ingin bertanya tentang jadwal travel.')) ?>"
              target="_blank" rel="noopener">Hubungi Admin via WhatsApp</a></p>
    <?php endif; ?>
    <p class="catatan">Pemesanan dikonfirmasi admin lewat WhatsApp. Pembayaran dilakukan di luar situs ini.</p>
    <a href="<?= e(url('admin/login.php')) ?>" target="_blank" rel="noopener">Masuk Halaman Admin &#8599;</a>
</footer>
</body>
</html>
