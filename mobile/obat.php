<?php
/**
 * Stok obat di aplikasi mobile: daftar, rincian & kartu stok (?no=<id_pharmacy>), penerimaan (&terima=1), ubah (&ubah=1), dan obat baru (?baru=1).
 * API sama dengan web (module/admin/pharmacy, pharmacy_details, pharmacy_stock); ringkasan stok & margin: farmasi_data.php.
 * Hak akses: mobile/auth.php mbKelola(). Logika: assets/obat.js. Potongan bersama: assets/lembar.js & assets/angka.js.
 */
$judul = 'Stok obat';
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
        <h1 id="kJudul">Stok obat</h1>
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
  <script src="assets/obat.js?v=<?= $v ?>"></script>
</body>
</html>
