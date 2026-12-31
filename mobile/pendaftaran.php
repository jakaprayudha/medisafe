<?php
/**
 * Pendaftaran poliklinik: cari pasien, cek BPJS, lalu daftarkan ke poli dan dokter (?pt=<id_patient>). Klinik Hewan: hewan baru (?hewan=1).
 * API sama dengan module/admisi/pendaftaran di web. Akun console memakai aturan kiosk (module/admisi/counter-ticket): hanya peserta BPJS faskes ini.
 * Hak akses: mobile/auth.php mbKelola() daftar. Logika: assets/pendaftaran.js. Potongan bersama: assets/kerangka.js, lembar.js, angka.js.
 */
$judul = 'Pendaftaran';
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
        <h1 id="kJudul">Pendaftaran</h1>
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
  <script src="assets/pendaftaran.js?v=<?= $v ?>"></script>
</body>
</html>
