<?php
session_start();
require 'database/connect.php';
require_once __DIR__ . '/../utility/security.php';
require_once __DIR__ . '/../utility/activityLog.php';
require_once __DIR__ . '/../utility/kioskSesi.php';
require_once __DIR__ . '/../utility/authMasuk.php';

// kiosk (role console): halaman Ambil Antrean tanpa sesi diarahkan ke index?kiosk=1 -> pulihkan sesi dari token 30 hari
if (isset($_GET['kiosk']) && !isset($_POST['login'])) {
   if ((($_SESSION['roles'] ?? '') === 'console' && !empty($_SESSION['uid_user'])) || kioskPulihkan($koneksi)) {
      header('Location: module/admisi/counter-ticket');
      exit;
   }
}

if (isset($_POST['login'])) {

   $username = trim($_POST['username'] ?? '');
   $password = $_POST['password'] ?? '';
   $_SESSION['redirectlogin'] = '';

   $hasil = authMasuk($koneksi, $username, $password);
   if (!$hasil['ok']) {
      $_SESSION["error"] = $hasil['pesan'];
      return;
   }
   $datauser = $hasil['user'];

   $_SESSION["sukses"] = 'Selamat Anda Berhasil Login Sebagai ' . $datauser['roles'];
   // role console (kiosk anjungan): langsung ke halaman Ambil Antrean; login berlaku 30 hari di perangkat ini
   if ($datauser['roles'] === 'console') kioskTerbitkan($koneksi, $datauser);
   $_SESSION['redirectlogin'] = $datauser['roles'] === 'console' ? 'module/admisi/counter-ticket' : 'module/admin';
?>
   <script>
      const configData = {
         id_customer: <?= json_encode($datauser['id_customer']) ?>,
         id_user: <?= json_encode($datauser['uid_user']) ?>
      };
      localStorage.setItem("rs_config", JSON.stringify(configData));
   </script>
<?php
}

// Reset password mandiri dinonaktifkan: tanpa verifikasi identitas = pengambilalihan akun.
// Reset dilakukan admin lewat menu User (password wajib memenuhi policy).
if (isset($_POST['reset'])) {
   $_SESSION["error"] = 'Reset password mandiri dinonaktifkan. Silakan hubungi admin klinik Anda.';
   $_SESSION['redirectlogin'] = 'index';
}
