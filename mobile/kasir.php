<?php
/**
 * Kasir aplikasi mobile: daftar tagihan, rincian (tindakan & obat), dan pembayaran dalam satu halaman (?no=<visit_ID>[&bayar=1]).
 * Semua data lewat controller/visit/{kasirList,kasirDetail,tindakan,bayar}, API yang sama dengan module/admin/kasir di web.
 * Hak akses: mobile/auth.php mbKelola(). Logika: assets/kasir.js. Potongan bersama: assets/lembar.js & assets/angka.js.
 */
$judul = 'Kasir';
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
        <h1 id="kJudul">Kasir</h1>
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
  <script src="assets/kasir.js?v=<?= $v ?>"></script>
</body>
</html>
