<?php
/**
 * Dipakai endpoint JSON yang juga dipanggil aplikasi mobile (/mobile). Cukup di-require setelah database/connect.php.
 * Server produksi mengganti isi respons 4xx/5xx dengan halaman HTML sehingga pesan galatnya hilang. Untuk permintaan dari
 * aplikasi mobile, status dikirim sebagai 200 dan kode aslinya di header X-Kode (dibaca MS.minta). Permintaan web tidak berubah.
 */
if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'medisafe-mobile') {
   header_register_callback(function () {
      $kode = (int) http_response_code();
      if ($kode < 400) return;
      header('X-Kode: ' . $kode);
      http_response_code(200);
   });
}
