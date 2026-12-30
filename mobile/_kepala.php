<?php
/** Kepala HTML bersama halaman aplikasi mobile. Set $judul (dan $gaya = nama css tambahan di assets/) sebelum include. Tanpa koneksi DB. */
// Folder aplikasi mobile ("/mobile/") dari URL yang diminta. Dipakai sebagai <base> agar CSS/JS/ikon selalu
// dimuat dari folder yang benar walau URL berisi garis miring tambahan (mis. /mobile/index.php/ dilayani server
// produksi lewat PATH_INFO, sehingga path relatif menunjuk folder yang tidak ada dan halaman tampil polos).
$mbUri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$mbPos = strpos($mbUri, '/mobile/');
$mbDasar = $mbPos !== false ? substr($mbUri, 0, $mbPos) . '/mobile/' : '/mobile/';
// URL rapi hanya satu segmen setelah /mobile/ (mis. "", "reset", "home", "index.php"); ada "/" lagi = URL tidak rapi.
// (PATH_INFO tidak dipakai: server bawaan PHP/sebagian konfigurasi mengisinya juga untuk URL normal -> redirect berulang.)
if ($mbPos !== false && strpos(substr($mbUri, $mbPos + 8), '/') !== false) {
   // URL tidak rapi -> arahkan ke alamat bersih halaman ini
   $mbNama = basename((string) ($_SERVER['SCRIPT_FILENAME'] ?? 'index.php'), '.php');
   header('Location: ' . $mbDasar . ($mbNama === 'index' ? '' : $mbNama), true, 301);
   exit;
}
header('Cache-Control: no-cache');
$v = '11';
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <base href="<?= htmlspecialchars($mbDasar) ?>">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="<?= htmlspecialchars($warnaTema ?? '#17384d') ?>">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Medisafe">
  <title>Medisafe | <?= htmlspecialchars($judul ?? 'Mobile') ?></title>
  <script>
    // Mode ringkas ditentukan SEKALI saat dibuka. Jangan pakai media query tinggi: di HP bilah alamat browser
    // muncul/hilang sehingga tinggi layar berubah terus -> tampilan bolak-balik ringkas/normal (halaman "bergetar").
    (function () {
      var h = window.innerHeight || document.documentElement.clientHeight || 9999;
      var c = document.documentElement.classList;
      if (h <= 640) c.add('layar-sangat-pendek');
      // browser tanpa transisi antarhalaman (View Transitions) -> pakai efek fade cadangan dari mobile.js/css
      if (!('onpagereveal' in window)) c.add('tanpa-vt');
      // arah animasi: mundur bila datang dari link "kembali" atau tombol back browser
      try {
        var arah = sessionStorage.getItem('ms_arah'); sessionStorage.removeItem('ms_arah');
        var nav = window.navigation && navigation.activation;
        if (arah === 'mundur' || (nav && nav.navigationType === 'traverse')) c.add('arah-mundur');
      } catch (e) {}
    })();
  </script>
  <link rel="manifest" href="manifest.json">
  <link rel="icon" type="image/png" href="icons/icon-192.png">
  <link rel="apple-touch-icon" href="icons/apple-180.png">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/mobile.css?v=<?= $v ?>">
<?php foreach ($gaya ?? [] as $mbG): ?>
  <link rel="stylesheet" href="assets/<?= htmlspecialchars($mbG) ?>.css?v=<?= $v ?>">
<?php endforeach; ?>
  <script src="assets/ikon.js?v=<?= $v ?>"></script>
  <script src="assets/mobile.js?v=<?= $v ?>"></script>
</head>
