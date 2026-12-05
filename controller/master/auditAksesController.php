<?php
/**
 * Audit akses superadmin/administrator (module/administrator/audit-akses). Data dari tabel audit_akses (utility/auditAkses.php).
 *   GET ?dari=Y-m-d&sampai=Y-m-d&username=&id_customer=&aksi=&q=&halaman=1  -> daftar + ringkasan
 *   GET ?export=csv&...                                                      -> unduh CSV (maks. 20.000 baris)
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/auditAkses.php';
mysqli_report(MYSQLI_REPORT_OFF);
requireRole(['superadmin', 'administrator']);
session_write_close();

const AA_PER_HALAMAN = 100;

function aaBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

function aaQ(mysqli $k, string $sql, string $t, array $p): array
{
   $st = $k->prepare($sql);
   if (!$st) throw new RuntimeException($k->error);
   if ($t !== '') $st->bind_param($t, ...$p);
   $st->execute();
   $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   return $r;
}

try {
   if ($_SERVER['REQUEST_METHOD'] !== 'GET') aaBalas(['success' => false, 'message' => 'Metode tidak diizinkan'], 405);
   if (!auditSiapkan($koneksi)) throw new RuntimeException('tabel audit_akses tidak dapat dibuat: ' . $koneksi->error);

   $tgl = fn($v, $d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v) ? $v : $d;
   $dari = $tgl($_GET['dari'] ?? '', date('Y-m-d', strtotime('-6 days')));
   $sampai = $tgl($_GET['sampai'] ?? '', date('Y-m-d'));
   if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];

   $w = ['a.created_at >= ?', 'a.created_at < DATE_ADD(?, INTERVAL 1 DAY)'];
   $t = 'ss';
   $p = [$dari . ' 00:00:00', $sampai];
   if (($u = trim((string) ($_GET['username'] ?? ''))) !== '') { $w[] = 'a.username = ?'; $t .= 's'; $p[] = $u; }
   if (($idc = (int) ($_GET['id_customer'] ?? 0)) > 0) { $w[] = 'a.id_customer = ?'; $t .= 'i'; $p[] = $idc; }
   if (($ak = trim((string) ($_GET['aksi'] ?? ''))) !== '') {
      if ($ak === 'perubahan') $w[] = "a.aksi IN ('ubah', 'hapus')";
      elseif ($ak === 'masuk_sebagai') $w[] = "(a.aksi IN ('masuk_sebagai', 'kembali_akun', 'buka_halaman_klinik') OR a.lewat_akun IS NOT NULL)";
      else { $w[] = 'a.aksi = ?'; $t .= 's'; $p[] = $ak; }
   }
   if (($q = trim((string) ($_GET['q'] ?? ''))) !== '') {
      $w[] = '(a.objek LIKE ? OR a.ref LIKE ? OR a.keterangan LIKE ? OR a.fullname LIKE ?)';
      $t .= 'ssss';
      $l = '%' . $q . '%';
      array_push($p, $l, $l, $l, $l);
   }
   $where = implode(' AND ', $w);
   $kolom = "a.id, a.created_at, a.username, a.fullname, a.roles, a.lewat_akun, a.id_customer, sc.clinic_name, a.aksi, a.objek, a.ref, a.keterangan, a.ip";
   $dariKlinik = "FROM audit_akses a LEFT JOIN (SELECT id_customer, MIN(clinic_name) clinic_name FROM setting_clinic GROUP BY id_customer) sc ON sc.id_customer = a.id_customer";

   if (($_GET['export'] ?? '') === 'csv') {
      $rows = aaQ($koneksi, "SELECT $kolom $dariKlinik WHERE $where ORDER BY a.id DESC LIMIT 20000", $t, $p);
      header('Content-Type: text/csv; charset=utf-8');
      header('Content-Disposition: attachment; filename="audit-akses-' . $dari . '_' . $sampai . '.csv"');
      $out = fopen('php://output', 'w');
      fwrite($out, "\xEF\xBB\xBF");
      fputcsv($out, ['Waktu', 'Username', 'Nama', 'Peran', 'Lewat akun', 'ID Klinik', 'Klinik', 'Aksi', 'Objek', 'Parameter', 'Keterangan', 'IP']);
      foreach ($rows as $r) {
         // cegah formula injection di Excel
         $r = array_map(fn($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v, $r);
         fputcsv($out, [$r['created_at'], $r['username'], $r['fullname'], $r['roles'], $r['lewat_akun'], $r['id_customer'], $r['clinic_name'], $r['aksi'], $r['objek'], $r['ref'], $r['keterangan'], $r['ip']]);
      }
      fclose($out);
      exit;
   }

   $hal = max(1, (int) ($_GET['halaman'] ?? 1));
   $offset = ($hal - 1) * AA_PER_HALAMAN;
   $total = (int) (aaQ($koneksi, "SELECT COUNT(*) n FROM audit_akses a WHERE $where", $t, $p)[0]['n'] ?? 0);
   $rows = aaQ($koneksi, "SELECT $kolom $dariKlinik WHERE $where ORDER BY a.id DESC LIMIT " . AA_PER_HALAMAN . " OFFSET $offset", $t, $p);
   $perAksi = aaQ($koneksi, "SELECT a.aksi, COUNT(*) n FROM audit_akses a WHERE $where GROUP BY a.aksi ORDER BY n DESC", $t, $p);
   $perUser = aaQ($koneksi, "SELECT a.username, MAX(a.fullname) fullname, COUNT(*) n, COUNT(DISTINCT a.id_customer) klinik, MAX(a.created_at) akhir
      FROM audit_akses a WHERE $where GROUP BY a.username ORDER BY n DESC LIMIT 20", $t, $p);
   $perKlinik = aaQ($koneksi, "SELECT a.id_customer, MAX(sc.clinic_name) clinic_name, COUNT(*) n, COUNT(DISTINCT a.username) orang
      $dariKlinik WHERE $where AND a.id_customer IS NOT NULL GROUP BY a.id_customer ORDER BY n DESC LIMIT 20", $t, $p);
   // pilihan filter
   $pengguna = aaQ($koneksi, "SELECT DISTINCT username FROM audit_akses WHERE created_at >= NOW() - INTERVAL 180 DAY AND username <> '' ORDER BY username LIMIT 200", '', []);
   $klinik = aaQ($koneksi, "SELECT id_customer, MIN(clinic_name) nama FROM setting_clinic WHERE status != 99 GROUP BY id_customer ORDER BY nama", '', []);

   aaBalas([
      'success' => true, 'dari' => $dari, 'sampai' => $sampai, 'total' => $total, 'halaman' => $hal, 'per_halaman' => AA_PER_HALAMAN,
      'data' => $rows, 'per_aksi' => $perAksi, 'per_user' => $perUser, 'per_klinik' => $perKlinik,
      'pilihan' => ['pengguna' => array_column($pengguna, 'username'), 'klinik' => $klinik],
   ]);
} catch (Throwable $e) {
   error_log('[auditAkses] ' . $e->getMessage());
   aaBalas(['success' => false, 'message' => 'Gagal memuat audit akses.'], 500);
}
