<?php
/**
 * Cek harga untuk kasir (hanya lihat): tarif tindakan aktif dan harga jual obat, untuk menjawab pertanyaan biaya dari pasien.
 * Data: mobile/harga_data.php. Hak akses sama dengan Kasir (mobile/auth.php mbKelola()).
 */
$judul = 'Cek harga';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard', 'laporan', 'periksa', 'kelola', 'klinik'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash p-kelola p-klinik">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <button type="button" class="pb-tombol" id="kKembali" aria-label="Kembali"></button>
      <div class="pq-judul">
        <h1>Cek harga</h1>
        <small id="kSub">&nbsp;</small>
      </div>
    </header>
    <main class="pb-isi" id="kIsi"></main>
  </div>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/lembar.js?v=<?= $v ?>"></script>
  <script src="assets/harga.js?v=<?= $v ?>"></script>
</body>
</html>
