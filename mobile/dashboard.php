<?php
/**
 * Dashboard aplikasi mobile untuk admin klinik dan superadmin (akun pusat).
 * Data sama dengan versi web: controller/dashboard/adminDashboard.php (admin) dan
 * controller/dashboard/administratorDashboardController.php (superadmin). Logika di assets/dashboard.js.
 */
$judul = 'Dashboard';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" src="icons/icon-192.png" alt="Medisafe">
      <div class="pq-judul">
        <h1>Dashboard</h1>
        <small id="dKlinik">&nbsp;</small>
      </div>
      <button type="button" class="pb-tombol pd-saring" id="dSaring" aria-label="Saring data"></button>
      <button type="button" class="pb-tombol" id="dMuat" aria-label="Muat ulang"></button>
    </header>

    <main class="pb-isi">
      <div class="pd-periode" id="dPeriode" role="group" aria-label="Periode"></div>
      <p class="pd-rentang" id="dRentang" aria-live="polite">&nbsp;</p>
      <div id="dIsi"></div>
      <div id="dHariIni"></div>
      <p class="pq-waktu" id="dWaktu"></p>
    </main>
  </div>

  <!-- lembar saring: tanggal bebas, poli, penjamin -->
  <div class="pa-lapis" id="dLapis" hidden></div>
  <form class="pa-lembar" id="dForm" novalidate hidden role="dialog" aria-modal="true" aria-labelledby="dFormJudul">
    <div class="pa-lembar-pegangan"></div>
    <div class="pa-lembar-atas">
      <h2 id="dFormJudul">Saring data</h2>
      <button type="button" class="pb-tombol" id="dTutup" aria-label="Tutup"></button>
    </div>
    <div class="pd-dua">
      <label class="pd-isian"><span>Dari tanggal</span><input type="date" id="dDari" required></label>
      <label class="pd-isian"><span>Sampai tanggal</span><input type="date" id="dSampai" required></label>
    </div>
    <div id="dKhususKlinik">
      <label class="pd-isian"><span>Poli</span><select id="dPoli"></select></label>
      <label class="pd-isian"><span>Penjamin</span><select id="dPenjamin"></select></label>
    </div>
    <div class="m-alert" id="dAlert" role="alert"></div>
    <div class="pd-aksi">
      <button type="button" class="pd-hapus" id="dHapus">Hapus saringan</button>
      <button type="submit" class="m-btn pm-btn">Terapkan</button>
    </div>
  </form>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script src="assets/angka.js?v=<?= $v ?>"></script>
  <script src="assets/dashboard.js?v=<?= $v ?>"></script>
</body>
</html>
