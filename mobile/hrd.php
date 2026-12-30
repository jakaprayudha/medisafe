<?php
/**
 * HRD aplikasi mobile (admin & hrd): ringkasan, pegawai, jadwal shift, absensi, rekap, cuti, penggajian, dan pengaturan dalam satu halaman (?m=tampilan).
 * Semua data lewat controller/hrd/hrdController.php, API yang sama dengan module/admin/hrd_*.php di web.
 * Logika: assets/hrd.js. Potongan bersama: assets/lembar.js & assets/angka.js.
 */
$judul = 'HRD';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard', 'laporan', 'kelola'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash p-kelola">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" id="kLogo" src="icons/icon-192.png" alt="Medisafe">
      <button type="button" class="pb-tombol" id="kKembali" aria-label="Kembali" hidden></button>
      <div class="pq-judul">
        <h1 id="kJudul">HRD</h1>
        <small id="kSub">&nbsp;</small>
      </div>
      <button type="button" class="pb-tombol" id="kAksi" hidden></button>
    </header>
    <main class="pb-isi" id="kIsi"></main>
  </div>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/lembar.js?v=<?= $v ?>"></script>
  <script src="assets/hrd.js?v=<?= $v ?>"></script>
</body>
</html>
