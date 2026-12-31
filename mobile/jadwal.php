<?php
/**
 * Jadwal praktik dokter aplikasi mobile (hanya lihat): per hari dengan status praktik, dan jadwal seminggu per dokter.
 * Data: mobile/jadwal_data.php. Mengubah jadwal tetap di web oleh admin (module/admin/jadwal_dokter atau Integrasi BPJS).
 */
$judul = 'Jadwal dokter';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard', 'laporan', 'periksa', 'kelola', 'klinik'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash p-kelola p-klinik">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <button type="button" class="pb-tombol" id="kKembali" aria-label="Kembali"></button>
      <div class="pq-judul">
        <h1>Jadwal dokter</h1>
        <small id="kSub">&nbsp;</small>
      </div>
    </header>
    <main class="pb-isi" id="kIsi"></main>
  </div>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/lembar.js?v=<?= $v ?>"></script>
  <script src="assets/jadwal.js?v=<?= $v ?>"></script>
</body>
</html>
