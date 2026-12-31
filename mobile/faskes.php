<?php
/**
 * Master faskes untuk akun pusat: daftar, rincian (?id=<setting_clinic.id>), layanan, akun admin, dan faskes baru (?baru=1).
 * API sama dengan module/administrator/master-faskes di web. Profil, kontrak, dan dokumen lengkap tetap diisi di web.
 * Hak akses: mobile/auth.php mbKelola() faskes. Logika: assets/faskes.js.
 */
$judul = 'Faskes';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard', 'laporan', 'periksa', 'kelola', 'klinik'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash p-kelola p-klinik">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" id="kLogo" src="icons/icon-192.png" alt="Medisafe">
      <button type="button" class="pb-tombol" id="kKembali" aria-label="Kembali" hidden></button>
      <div class="pq-judul">
        <h1 id="kJudul">Faskes</h1>
        <small id="kSub">&nbsp;</small>
      </div>
      <button type="button" class="pb-tombol pd-saring" id="kAksi" hidden></button>
    </header>
    <main class="pb-isi" id="kIsi"></main>
  </div>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/lembar.js?v=<?= $v ?>"></script>
  <script src="assets/kerangka.js?v=<?= $v ?>"></script>
  <script src="assets/faskes.js?v=<?= $v ?>"></script>
</body>
</html>
