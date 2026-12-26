<?php
/**
 * Pindah session ke akun lain ("masuk sebagai"), dipakai controller/session/switchUser.php (dropdown navbar)
 * dan controller/master/produkController.php (tombol "Buka aplikasi" di halaman Produk & Harga).
 *
 * Akun asal disimpan sekali di $_SESSION['switch_dari'] (switch berantai tetap kembali ke akun pertama) dan dipakai
 * sebagai pelaku asli di semua log (utility/activityLog.php -> logPelaku). Tombol kembali ada di module/admin/navbar.php.
 */
require_once __DIR__ . '/activityLog.php';
require_once __DIR__ . '/auditAkses.php';

/** Akun yang sebenarnya melakukan switch: akun asal bila sedang switch, selain itu akun session. */
function suPelaku(): array
{
   $a = $_SESSION['switch_dari'] ?? null;
   if (is_array($a) && !empty($a['uid_user'])) return $a;
   return [
      'uid_user' => (string) ($_SESSION['uid_user'] ?? ''),
      'username' => (string) ($_SESSION['username'] ?? ''),
      'fullname' => (string) ($_SESSION['fullname'] ?? ''),
      'roles' => (string) ($_SESSION['roles'] ?? ''),
      'id_customer' => (int) ($_SESSION['id_customer'] ?? 0),
      'status' => (string) ($_SESSION['status'] ?? '1'),
      'kode_dokter' => $_SESSION['kode_dokter'] ?? null,
   ];
}

/** Pasang session untuk user $u (format baris ms_users / suPelaku). */
function suPasang(mysqli $db, array $u): void
{
   session_regenerate_id(true);
   $_SESSION['uid_user'] = $u['uid_user'];
   $_SESSION['username'] = $u['username'];
   $_SESSION['roles'] = $u['roles'];
   $_SESSION['id_customer'] = $u['id_customer'];
   $_SESSION['status'] = $u['status'] ?? '1';
   $_SESSION['fullname'] = $u['fullname'];
   unset($_SESSION['kode_dokter']);
   if (array_key_exists('kode_dokter', $u)) {
      if ($u['kode_dokter'] !== null) $_SESSION['kode_dokter'] = $u['kode_dokter'];
   } elseif ($u['roles'] === 'dokter') {
      // sama dengan controller/auth.php
      $nama = (string) $u['fullname'];
      $kd = (string) ($u['kdDokter'] ?? '');
      $st = $db->prepare("SELECT doctor_code FROM ms_doctor WHERE doctor_name = ? OR doctor_code = ? LIMIT 1");
      $st->bind_param('ss', $nama, $kd);
      $st->execute();
      $_SESSION['kode_dokter'] = $st->get_result()->fetch_assoc()['doctor_code'] ?? null;
      $st->close();
   }
}

/**
 * Masuk sebagai $tujuan (baris ms_users: uid_user, username, fullname, roles, id_customer, status, kdDokter) + log & audit.
 * Pemanggil wajib sudah memeriksa hak (peran pelaku, peran tujuan bukan superadmin/administrator).
 * $lewat = keterangan asal aksi untuk log, mis. 'Produk & Harga · Klinik Hewan (demo)'.
 */
function suMasuk(mysqli $db, array $tujuan, string $objek, string $lewat = ''): void
{
   $pelaku = suPelaku();
   $idcPelaku = (int) $pelaku['id_customer'];
   $sebelum = ['username' => $_SESSION['username'] ?? null, 'roles' => $_SESSION['roles'] ?? null, 'id_customer' => $_SESSION['id_customer'] ?? null];
   if (!isset($_SESSION['switch_dari'])) $_SESSION['switch_dari'] = $pelaku;
   suPasang($db, $tujuan);
   $ket = $pelaku['username'] . ' masuk sebagai ' . $tujuan['username'] . ' (' . $tujuan['roles'] . ')' . ($lewat !== '' ? ' · ' . $lewat : '');
   // dicatat di faskes tujuan (tempat aksi selama switch terjadi); pelaku_asli = akun asal
   logAktivitas($db, 'auth', 'switch_user', ['tipe' => 'user', 'id' => $tujuan['uid_user'], 'label' => $tujuan['username']], $ket, $sebelum,
      ['username' => $tujuan['username'], 'roles' => $tujuan['roles'], 'id_customer' => $tujuan['id_customer']], (int) $tujuan['id_customer']);
   if ((int) $tujuan['id_customer'] !== $idcPelaku) {
      // jejak juga di faskes asal pelaku
      logAktivitas($db, 'auth', 'switch_user', ['tipe' => 'user', 'id' => $tujuan['uid_user'], 'label' => $tujuan['username']],
         $ket . ' di faskes ' . $tujuan['id_customer'], $sebelum, null, $idcPelaku);
   }
   auditCatat($db, 'masuk_sebagai', $objek, (int) $tujuan['id_customer'], 'Masuk sebagai ' . $tujuan['username'] . ' (' . $tujuan['roles'] . ')' . ($lewat !== '' ? ' · ' . $lewat : ''));
}
