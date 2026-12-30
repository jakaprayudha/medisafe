<?php
/**
 * Helper data bersama endpoint aplikasi mobile (ringkasan.php, antrean.php). Hanya definisi fungsi, tanpa output.
 * Pemanggil wajib sudah memuat database/connect.php (sesi & $koneksi).
 */

/** Jawaban JSON; selalu HTTP 200 (server produksi mengganti isi respons 4xx/5xx dengan halaman HTML). */
function rkJawab(array $d): void
{
   http_response_code(200);
   echo json_encode($d, JSON_UNESCAPED_UNICODE);
   exit;
}

/** Header JSON + cek header aplikasi & sesi. */
function rkMulai(): void
{
   header('Content-Type: application/json; charset=utf-8');
   header('Cache-Control: no-store');
   header('X-Content-Type-Options: nosniff');
   if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'medisafe-mobile') rkJawab(['ok' => false, 'pesan' => 'Permintaan tidak valid.', 'kode' => 400]);
   if (empty($_SESSION['uid_user'])) rkJawab(['ok' => false, 'pesan' => 'Sesi berakhir.', 'kode' => 401]);
}

/** Jalankan query siap pakai, kembalikan semua baris. */
function rkQ(mysqli $db, string $sql, string $tipe = '', array $nilai = []): array
{
   $st = $db->prepare($sql);
   if (!$st) return [];
   if ($tipe !== '') $st->bind_param($tipe, ...$nilai);
   $st->execute();
   $r = $st->get_result();
   $rows = $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
   $st->close();
   return $rows;
}
function rkSatu(mysqli $db, string $sql, string $tipe = '', array $nilai = []): array
{
   return rkQ($db, $sql, $tipe, $nilai)[0] ?? [];
}

/** Rupiah ringkas untuk kartu kecil: Rp 150 rb, Rp 1,5 jt, Rp 2 M. */
function rkRp(float $n): string
{
   if ($n >= 1000000000) return 'Rp ' . rtrim(rtrim(number_format($n / 1000000000, 1, ',', '.'), '0'), ',') . ' M';
   if ($n >= 1000000) return 'Rp ' . rtrim(rtrim(number_format($n / 1000000, 1, ',', '.'), '0'), ',') . ' jt';
   if ($n >= 1000) return 'Rp ' . number_format(floor($n / 1000), 0, ',', '.') . ' rb';
   return 'Rp ' . number_format($n, 0, ',', '.');
}

// urutan nomor antrean seperti halaman pemeriksaan web (huruf lalu angka)
const RK_URUT_ANTREAN = "LEFT(pv.visit_antrian, 1), CAST(REGEXP_SUBSTR(pv.visit_antrian, '[0-9]+$') AS UNSIGNED), pv.visit_time";
// nama pasien: nama PCare bila ada, selain itu master pasien
const RK_NAMA = "COALESCE(NULLIF(TRIM(pv.patient_name_pcare), ''), mp.patient_name)";

/**
 * Kondisi kunjungan milik dokter yang login (sama dengan controller/doctor/registrasiController.php):
 * nama dokter (tanpa "dr.") atau kode dokter BPJS. Mengembalikan [sql, tipe, nilai]; kosong bila tidak ada identitas.
 */
function rkFilterDokter(string $nama, string $kode): array
{
   $f = [];
   $t = '';
   $p = [];
   if ($nama !== '') {
      $f[] = "REPLACE(LOWER(pv.id_doctor), 'dr. ', '') LIKE ?";
      $t .= 's';
      $p[] = '%' . mb_strtolower(preg_replace('/^dr\.?\s*/i', '', $nama)) . '%';
   }
   if ($kode !== '') {
      $f[] = 'pv.code_doctor = ?';
      $t .= 's';
      $p[] = $kode;
   }
   return $f ? [' AND (' . implode(' OR ', $f) . ')', $t, $p] : ['', '', []];
}

/** File RME faskes ini (setting_clinic.rme_type: 1/kosong = kunjungan, lainnya = pemeriksaan_b), seperti module/doctor/pemeriksaan.php. */
function rkFileRme(mysqli $db, int $idc): string
{
   $r = rkSatu($db, "SELECT rme_type FROM setting_clinic WHERE id_customer = ? ORDER BY id LIMIT 1", 'i', [$idc]);
   $t = trim((string) ($r['rme_type'] ?? ''));
   return ($t === '' || $t === '1') ? 'kunjungan' : 'pemeriksaan_b';
}
