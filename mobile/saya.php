<?php
/**
 * Kepegawaian saya untuk semua role: jadwal 7 hari, cuti & izin, koreksi absensi & lembur (ajukan, batalkan), dan slip gaji milik sendiri.
 * API sama dengan module/admin/hrd_saya: controller/hrd/hrdController (saya, cuti_ajukan, cuti_batal, pengajuan_ajukan, pengajuan_batal). Absensi ada di mobile/absensi.
 * Logika: assets/saya.js. Potongan bersama: assets/lembar.js & assets/angka.js.
 */
$judul = 'Kepegawaian saya';
$warnaTema = '#f6f9fb';
$gaya = ['dashboard', 'laporan', 'periksa', 'kelola', 'klinik'];
require __DIR__ . '/_kepala.php';
?>
<body class="p-beranda p-dash p-kelola p-klinik">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <button type="button" class="pb-tombol" id="kKembali" aria-label="Kembali"></button>
      <div class="pq-judul">
        <h1 id="kJudul">Kepegawaian saya</h1>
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
  <script src="assets/saya.js?v=<?= $v ?>"></script>
</body>
</html>
