<?php
/**
 * User aplikasi mobile (admin): daftar akun faskes, tambah/ubah, hak akses menu, aktif/nonaktif, dan hapus dalam satu halaman (?id=).
 * Semua data lewat controller/master/userController.php, API yang sama dengan module/admin/user.php di web.
 * Logika: assets/user.js. Potongan bersama: assets/lembar.js & assets/angka.js.
 */
$judul = 'User';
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
        <h1 id="kJudul">User</h1>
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
  <script src="assets/user.js?v=<?= $v ?>"></script>
</body>
</html>
