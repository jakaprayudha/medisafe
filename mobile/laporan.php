<?php
/**
 * Laporan aplikasi mobile: pusat laporan + tampilan tiap laporan (?r=kunci) dalam satu halaman.
 * Data, Excel, dan cetak memakai endpoint yang sama dengan laporan web (controller/report, controller/pharmacy, module/report),
 * jadi angkanya selalu sama. Daftar laporan per user: mobile/auth.php mbLaporan(). Logika: assets/laporan.js.
 */
$judul = 'Laporan';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard', 'laporan'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash p-laporan">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" id="lLogo" src="icons/icon-192.png" alt="Medisafe">
      <button type="button" class="pb-tombol" id="lKembali" aria-label="Kembali ke daftar laporan" hidden></button>
      <div class="pq-judul">
        <h1 id="lJudul">Laporan</h1>
        <small id="lSub">&nbsp;</small>
      </div>
      <button type="button" class="pb-tombol pd-saring" id="lSaring" aria-label="Saring data" hidden></button>
      <button type="button" class="pb-tombol" id="lUnduh" aria-label="Unduh atau cetak" hidden></button>
    </header>
    <main class="pb-isi" id="lIsi"></main>
  </div>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/lembar.js?v=<?= $v ?>"></script>
  <script src="assets/laporan.js?v=<?= $v ?>"></script>
</body>
</html>
