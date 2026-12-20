<?php

/**
 * Monitoring Satu Sehat (module/admin/monitoring-satusehat).
 *   GET action=dashboard&hari=7[&id_customer=]   -> ringkasan, per resource, tren, penyebab error, antrean data, konfigurasi
 *   GET action=errors&hari=7[&resource=&kategori=&id_customer=] -> 200 error terbaru (pesan sudah diringkas)
 *   GET action=by_faskes&hari=7                   -> ringkasan per faskes (superadmin)
 *
 * Performa: satusehat_log (500rb+ baris) hanya ber-index PRIMARY. id naik seiring waktu, jadi batas id awal periode
 * dicari dengan memindai mundur dari baris terbaru, lalu semua agregasi memakai rentang PRIMARY KEY (id > batas)
 * — hanya baris periode itu yang dibaca, bukan seluruh tabel. Hasil di-cache 60 detik.
 */
require_once __DIR__ . '/../../database/connect.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function out($data, $code = 200)
{
   http_response_code($code);
   echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

$roles = $_SESSION['roles'] ?? '';
if (!in_array($roles, ['superadmin', 'admin'], true)) {
   out(['status' => 'error', 'message' => 'Akses tidak diizinkan.'], 403);
}
$isSuper = $roles === 'superadmin';
// non-superadmin selalu faskes sendiri; 0 = semua faskes (superadmin)
$idc = $isSuper ? (int) ($_GET['id_customer'] ?? 0) : (int) $_SESSION['id_customer'];
// lepas kunci sesi agar beberapa request halaman ini berjalan paralel
session_write_close();

$hari = (int) ($_GET['hari'] ?? 7);
if (!in_array($hari, [1, 7, 30, 90], true)) $hari = 7;

function rows(mysqli $k, string $sql, string $types = '', array $params = []): array
{
   $st = $k->prepare($sql);
   if (!$st) {
      error_log('[satuSehatMonitoring] ' . $k->error);
      return [];
   }
   if ($types !== '') $st->bind_param($types, ...$params);
   if (!$st->execute()) return [];
   $r = $st->get_result();
   return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}

/** id terakhir SEBELUM awal periode (0 = semua). */
function batasId(mysqli $k, int $hari): int
{
   $awal = date('Y-m-d 00:00:00', strtotime('-' . ($hari - 1) . ' days'));
   $r = rows($k, "SELECT id FROM satusehat_log WHERE created_at < ? ORDER BY id DESC LIMIT 1", 's', [$awal]);
   return (int) ($r[0]['id'] ?? 0);
}

/** Kategori penyebab error dari isi pesan (SQL CASE, dipakai di agregasi & filter). */
const SS_KATEGORI_SQL = "CASE
   WHEN l.status <> 'error' THEN ''
   WHEN l.message LIKE '%Rate limit%' OR l.message LIKE '%quota%' THEN 'rate_limit'
   WHEN l.message LIKE '%duplicate%' THEN 'duplikat'
   WHEN l.message LIKE '%Practitioner/ %' OR l.message LIKE '%Practitioner/\"%' THEN 'dokter_ihs'
   WHEN l.message LIKE '%Patient/ %' OR l.message LIKE '%Patient/\"%' THEN 'pasien_ihs'
   WHEN l.message LIKE '%kfa%' OR l.message LIKE '%Code not found%' THEN 'kode'
   WHEN l.message LIKE '%401%' OR l.message LIKE '%nauthorized%' OR l.message LIKE '%invalid_client%' OR l.message LIKE '%token%' THEN 'auth'
   WHEN l.message LIKE '%timed out%' OR l.message LIKE '%cURL%' OR l.message LIKE '%Could not resolve%' OR l.message LIKE '%502%' OR l.message LIKE '%503%' THEN 'koneksi'
   ELSE 'lainnya' END";
const SS_SAMPEL = 20000;
const SS_KATEGORI = [
   'rate_limit' => ['Kuota API terlampaui', 'Pengiriman terlalu sering (rate limit). Jadwal sinkronisasi perlu diperlambat / dibatch; data akan terkirim di percobaan berikutnya.'],
   'duplikat' => ['Data sudah ada (duplikat)', 'Resource sudah pernah terkirim tetapi ID-nya tidak tersimpan, sehingga dikirim ulang. Tidak merugikan, tetapi membuang kuota.'],
   'dokter_ihs' => ['Dokter belum punya ID IHS', 'Kunjungan dikirim tanpa ID Practitioner. Lengkapi NIK & ID IHS dokter di Pengaturan Satu Sehat.'],
   'pasien_ihs' => ['Pasien belum punya ID IHS', 'Pasien belum ditemukan di Satu Sehat (NIK kosong/tidak valid).'],
   'kode' => ['Kode tidak dikenal (KFA/ICD)', 'Kode obat KFA atau kode lain tidak ada di master Kemenkes. Perbaiki kode di master obat.'],
   'auth' => ['Autentikasi / kredensial', 'Client ID / secret / organisasi salah atau token ditolak.'],
   'koneksi' => ['Koneksi ke server', 'Server Satu Sehat tidak merespons / jaringan terputus.'],
   'lainnya' => ['Lainnya', 'Periksa pesan lengkap pada daftar error.'],
];

/** Pesan error ringkas & mudah dibaca dari JSON OperationOutcome / fault. */
function ringkasPesan(?string $m): string
{
   $m = (string) $m;
   $j = json_decode($m, true);
   if (is_array($j)) {
      if (isset($j['fault']['faultstring'])) return preg_replace('/\s*Identifier\s*:.*/', '', (string) $j['fault']['faultstring']);
      $t = [];
      foreach (($j['issue'] ?? []) as $is) {
         $x = $is['details']['text'] ?? ($is['diagnostics'] ?? ($is['code'] ?? ''));
         if ($x !== '') $t[] = preg_replace('/\s*\(RuleNumber:\s*\d+\)/', '', (string) $x);
      }
      if ($t) return implode(' · ', array_unique($t));
   }
   return mb_substr(trim(preg_replace('/\s+/', ' ', $m)), 0, 300);
}

function cache(string $kunci, int $detik, callable $hitung)
{
   $f = sys_get_temp_dir() . '/medisafe_ssmon_' . md5($kunci) . '.json';
   if (empty($_GET['refresh']) && is_file($f) && filemtime($f) > time() - $detik) {
      $d = json_decode((string) file_get_contents($f), true);
      if (is_array($d)) return $d + ['cached' => true];
   }
   $d = $hitung();
   $tmp = $f . '.' . getmypid();
   if (@file_put_contents($tmp, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) !== false) @rename($tmp, $f); // atomik: pembaca tak pernah lihat file separuh
   return $d;
}

$action = $_GET['action'] ?? 'dashboard';

/* ================= DASHBOARD ================= */
if ($action === 'dashboard' || $action === 'summary') {
   $data = cache("dash_{$idc}_{$hari}", 300, function () use ($koneksi, $idc, $hari) {
      $bid = batasId($koneksi, $hari);
      $wc = $idc ? ' AND l.id_customer = ?' : '';
      $t = 'i' . ($idc ? 'i' : '');
      $p = $idc ? [$bid, $idc] : [$bid];

      // 1 pemindaian rentang PK tanpa kolom pesan (TEXT): per tanggal × resource × status
      $agg = rows($koneksi, "SELECT DATE(l.created_at) tgl, l.resource_type res, l.status st, COUNT(*) n, MAX(l.created_at) akhir
                             FROM satusehat_log l WHERE l.id > ?$wc GROUP BY tgl, res, st", $t, $p);
      // penyebab error: membaca pesan (TEXT) mahal, jadi dari maksimal SS_SAMPEL error terbaru di periode
      $katRows = rows($koneksi, "SELECT x.res, x.kat, COUNT(*) n FROM (
                                    SELECT l.resource_type res, " . SS_KATEGORI_SQL . " kat FROM satusehat_log l
                                    WHERE l.id > ? AND l.status = 'error'$wc ORDER BY l.id DESC LIMIT " . SS_SAMPEL . "
                                 ) x GROUP BY x.res, x.kat", $t, $p);
      $tot = ['ok' => 0, 'error' => 0];
      $res = [];
      $tren = [];
      for ($i = $hari - 1; $i >= 0; $i--) $tren[date('Y-m-d', strtotime("-$i days"))] = ['ok' => 0, 'error' => 0];
      $kat = [];
      $akhir = null;
      foreach ($agg as $a) {
         $ok = $a['st'] === 'success';
         $n = (int) $a['n'];
         $tot[$ok ? 'ok' : 'error'] += $n;
         $r = &$res[$a['res']];
         $r ??= ['resource' => $a['res'], 'ok' => 0, 'error' => 0, 'last_success' => null, 'kategori' => []];
         $r[$ok ? 'ok' : 'error'] += $n;
         if ($ok && $a['akhir'] > ($r['last_success'] ?? '')) $r['last_success'] = $a['akhir'];
         unset($r);
         if (isset($tren[$a['tgl']])) $tren[$a['tgl']][$ok ? 'ok' : 'error'] += $n;
         if ($a['akhir'] > ($akhir ?? '')) $akhir = $a['akhir'];
      }
      $sampel = 0;
      foreach ($katRows as $k) {
         $kat[$k['kat']] = ($kat[$k['kat']] ?? 0) + (int) $k['n'];
         if (isset($res[$k['res']])) $res[$k['res']]['kategori'][$k['kat']] = ($res[$k['res']]['kategori'][$k['kat']] ?? 0) + (int) $k['n'];
         $sampel += (int) $k['n'];
      }
      arsort($kat);
      $res = array_values($res);
      usort($res, fn($x, $y) => ($y['ok'] + $y['error']) <=> ($x['ok'] + $x['error']));

      // antrean data. Tiap resource dihitung sendiri-sendiri (satu query gagal, mis. migrasi belum jalan, tidak mematikan yang lain).
      // ok/error dari kolom id_/error_ resource; pending = SIAP KIRIM (persis syarat query di controller/command/fill-*.php),
      // menunggu = belum terkirim tapi belum memenuhi syarat (encounter/IHS pasien/IHS dokter/kode, dst).
      $awal = date('Y-m-d', strtotime('-' . ($hari - 1) . ' days'));
      $wv = $idc ? ' AND id_customer = ?' : '';
      $pv = $idc ? ['si', [$awal, $idc]] : ['s', [$awal]];
      $wm = $idc ? ' WHERE id_customer = ?' : '';
      $pm = $idc ? ['i', [$idc]] : ['', []];

      $pasienIhs = "EXISTS (SELECT 1 FROM ms_patient mp WHERE mp.id_patient = pv.id_patient AND mp.idsh IS NOT NULL AND mp.idsh <> '')";
      // nama dokter disusun sebagai daftar IN (cron memakai LIKE '%nama%' yang, bila di-join ke ribuan kunjungan, 40 detik; id_doctor = nama dokter persis)
      $nm = fn(array $l) => $l ? implode(',', array_map(fn($x) => "'" . $koneksi->real_escape_string(trim((string) $x['doctor_name'])) . "'", $l)) : "''";
      $dokAll = rows($koneksi, "SELECT doctor_name, idsh FROM ms_doctor$wm", ...$pm);
      $dokterAda = "TRIM(pv.id_doctor) IN (" . $nm($dokAll) . ")";
      $dokterIhs = "TRIM(pv.id_doctor) IN (" . $nm(array_filter($dokAll, fn($x) => (string) $x['idsh'] !== '')) . ")";
      $icd10 = "EXISTS (SELECT 1 FROM icd_10 i WHERE i.code = pv.diagnosa)";
      $enc = "pv.id_encounter IS NOT NULL AND $pasienIhs AND $dokterIhs";
      $ringkas = "pv.is_masuk_ruangan = 1 AND pv.id_encounter IS NOT NULL AND pv.id_condition IS NOT NULL AND $pasienIhs AND $dokterIhs AND $icd10"; // visitRows() fill-clinical-summary
      $loinc = "EXISTS (SELECT 1 FROM laboratorium_detail ld WHERE ld.assemen = vi.inspection_name AND ld.loinc_code IS NOT NULL AND ld.loinc_code <> '')";
      $kunj = "FROM pasien_visit pv WHERE pv.visit_date >= ? AND (pv.visit_status IS NULL OR pv.visit_status <> 99)";
      $resep = "FROM permintaan_pharmacy_details x JOIN permintaan_pharmacy r ON r.id_permintaan_farmasi = x.id_permintaan_farmasi JOIN pasien_visit pv ON pv.visit_ID = r.id_visit WHERE pv.visit_date >= ? AND r.tipe_obat = 'Non Racikan'";
      $rck = "FROM permintaan_pharmacy r JOIN pasien_visit pv ON pv.visit_ID = r.id_visit WHERE pv.visit_date >= ? AND r.tipe_obat = 'Racikan'";
      $obatOk = "EXISTS (SELECT 1 FROM ms_pharmacy m WHERE m.id_pharmacy = x.id_pharmacy AND m.medication_id IS NOT NULL)";
      $rckOk = "$enc AND EXISTS (SELECT 1 FROM permintaan_pharmacy_details d WHERE d.id_permintaan_farmasi = r.id_permintaan_farmasi)
                AND NOT EXISTS (SELECT 1 FROM permintaan_pharmacy_details d JOIN ms_pharmacy m ON m.id_pharmacy = d.id_pharmacy WHERE d.id_permintaan_farmasi = r.id_permintaan_farmasi AND m.medication_id IS NULL)";
      $lab = "FROM visit_inspection vi JOIN pasien_visit pv ON pv.visit_ID = vi.id_visit AND pv.id_customer = vi.id_customer WHERE pv.visit_date >= ?";

      // [resource, label, FROM..WHERE (tanpa filter faskes), kolom id, kolom error, kolom faskes, syarat siap kirim, tampil walau kosong]
      $spec = [
         ['Encounter', 'Kunjungan', $kunj, 'pv.id_encounter', 'pv.error_encounter', 'pv.id_customer', "pv.diagnosa IS NOT NULL AND $pasienIhs AND $dokterIhs", 1],
         ['Condition', 'Diagnosis', $kunj, 'pv.id_condition', 'pv.error_condition', 'pv.id_customer', "pv.is_masuk_ruangan = 1 AND $icd10 AND $dokterAda", 1],
         ['Allergy', 'AllergyIntolerance', "FROM satusehat_allergy_intolerance t JOIN pasien_visit pv ON pv.id_visit = t.id_visit WHERE pv.visit_date >= ?", 't.id_allergy_intolerance', 't.error_allergy_intolerance', 't.id_customer', $enc, 0],
         ['ClinicalImpression', 'Penilaian klinis', $kunj, 'pv.id_clinical_impression', 'pv.error_clinical_impression', 'pv.id_customer', $ringkas, 1],
         ['CarePlan', 'Rencana perawatan', $kunj, 'pv.id_careplan', 'pv.error_careplan', 'pv.id_customer', "$ringkas AND (TRIM(IFNULL(pv.rencana_tindak_lanjut,'')) <> '' OR TRIM(IFNULL(pv.edukasi,'')) <> '')", 1],
         ['Composition', 'Ringkasan klinis', $kunj, 'pv.id_composition', 'pv.error_composition', 'pv.id_customer', $ringkas, 1],
         ['Procedure', 'Tindakan', $kunj, 'pv.id_procedure', 'pv.error_procedure', 'pv.id_customer', "$ringkas AND EXISTS (SELECT 1 FROM icd_09 i9 WHERE LOWER(TRIM(i9.nama)) = LOWER(TRIM(pv.tindakan)))", 1],
         ['Medication', 'Obat master KFA (semua)', "FROM ms_pharmacy m WHERE m.kfa_code IS NOT NULL AND m.kfa_code <> 'NA'", 'm.medication_id', 'm.error_medication', 'm.id_customer', '1', 1],
         ['MedicationRequest', 'Permintaan obat', $resep, 'x.medication_request_id', 'x.error_medication_request', 'r.id_customer', "$obatOk AND $enc", 1],
         ['MedicationDispense', 'Penyerahan obat', $resep, 'x.medication_dispense_id', 'x.error_medication_dispense', 'r.id_customer', "x.medication_request_id IS NOT NULL AND $obatOk AND $enc", 1],
         ['MedicationStatement', 'Pernyataan obat', $resep, 'x.medication_statement_id', 'x.error_medication_statement', 'r.id_customer', "x.medication_request_id IS NOT NULL AND $obatOk AND pv.id_encounter IS NOT NULL AND $pasienIhs", 1],
         ['Medication', 'Obat racikan', $rck, 'r.medication_id', 'r.error_medication', 'r.id_customer', $rckOk, 0],
         ['MedicationRequest', 'Permintaan obat racikan', $rck, 'r.medication_request_id', 'r.error_medication_request', 'r.id_customer', $rckOk, 0],
         ['MedicationDispense', 'Penyerahan obat racikan', $rck, 'r.medication_dispense_id', 'r.error_medication_dispense', 'r.id_customer', "r.medication_request_id IS NOT NULL AND $rckOk", 0],
         ['MedicationStatement', 'Pernyataan obat racikan', $rck, 'r.medication_statement_id', 'r.error_medication_statement', 'r.id_customer', "r.medication_request_id IS NOT NULL AND $rckOk", 0],
         ['Observation', 'Observasi tanda vital', "FROM satusehat_observation_vital t JOIN pasien_visit pv ON pv.id_visit = t.id_visit WHERE pv.visit_date >= ?", 't.id_observation', 't.error_observation', 't.id_customer', $enc, 0],
         ['ServiceRequest', 'Permintaan lab', $lab, 'vi.id_service_request', 'vi.error_service_request', 'vi.id_customer', "$enc AND $loinc", 0],
         ['Specimen', 'Spesimen lab', "$lab AND vi.id_service_request IS NOT NULL", 'vi.id_specimen', 'vi.error_specimen', 'vi.id_customer', "$enc AND $loinc", 0],
         ['Observation', 'Observasi hasil lab', "$lab AND vi.id_specimen IS NOT NULL", 'vi.id_observation', 'vi.error_observation', 'vi.id_customer', "$enc AND $loinc AND EXISTS (SELECT 1 FROM laboratorium_result lr WHERE lr.id_inspection = vi.id_inspection AND TRIM(IFNULL(lr.hasil,'')) <> '')", 0],
         ['DiagnosticReport', 'Laporan hasil lab', "$lab AND vi.id_observation IS NOT NULL", 'vi.id_diagnostic_report', 'vi.error_diagnostic_report', 'vi.id_customer', "$enc AND $loinc", 0],
         ['QuestionnaireResponse', 'Pengkajian resep', "FROM permintaan_pharmacy r JOIN pasien_visit pv ON pv.visit_ID = r.id_visit WHERE pv.visit_date >= ? AND r.id_permintaan_farmasi = (SELECT MIN(x.id_permintaan_farmasi) FROM permintaan_pharmacy x WHERE x.id_visit = r.id_visit)", 'r.id_questionnaire_response', 'r.error_questionnaire_response', 'r.id_customer', $enc, 0],
         ['Immunization', 'Vaksinasi', "FROM pasien_vaksin v JOIN pasien_visit pv ON pv.visit_ID = v.id_visit WHERE pv.visit_date >= ?", "IF(v.ss_status='terkirim', v.ss_id, NULL)", "IF(v.ss_status='gagal', v.ss_error, NULL)", 'pv.id_customer', "v.ss_status = 'belum' AND v.ss_attempts < 5", 0],
         ['EpisodeOfCare', 'Episode perawatan (semua)', "FROM satusehat_episode_of_care t WHERE 1 = 1", 't.id_episode_of_care', 't.error_episode_of_care', 't.id_customer', "EXISTS (SELECT 1 FROM ms_patient mp WHERE mp.id_patient = t.id_patient AND mp.idsh IS NOT NULL AND mp.idsh <> '')", 0],
      ];
      $antrean = [];
      foreach ($spec as [$r, $lbl, $from, $ci, $ce, $fk, $siap, $tampil]) {
         $okC = "($ci IS NOT NULL AND $ci <> '')";
         $erC = "(COALESCE($ce, '') <> '')";
         $prm = substr_count($from, '?') ? [$awal] : [];
         $ty = $prm ? 's' : '';
         if ($idc) {
            $from .= " AND $fk = ?";
            $ty .= 'i';
            $prm[] = $idc;
         }
         try {
         $b = rows($koneksi, "SELECT COUNT(*) total, COALESCE(SUM($okC),0) ok, COALESCE(SUM(NOT $okC AND $erC),0) err $from", $ty, $prm)[0] ?? null;
         // syarat siap kirim di query terpisah (WHERE): sebagai ekspresi di dalam SUM() subquery EXISTS-nya jadi korelasi per baris dan 10x lebih lambat
         $sk = $b ? (rows($koneksi, "SELECT COUNT(*) n $from AND NOT $okC AND NOT $erC AND ($siap)", $ty, $prm)[0] ?? null) : null;
         if ($sk === null) $b = null;
         else $b['siap'] = $sk['n'];
         } catch (Throwable $e) { // kolom/tabel belum ada (migrasi belum jalan): mysqli melempar exception
            error_log('[satuSehatMonitoring] ' . $r . ': ' . $e->getMessage());
            $b = null;
         }
         if ($b === null) { // query gagal (kolom/tabel belum ada) -> tampilkan, jangan diam-diam jadi 0
            $antrean[] = ['resource' => $r, 'label' => $lbl, 'total' => 0, 'ok' => 0, 'error' => 0, 'pending' => 0, 'menunggu' => 0, 'dilewati' => true];
            continue;
         }
         $t = (int) $b['total'];
         if (!$t && !$tampil) continue;
         $ok = (int) $b['ok'];
         $er = (int) $b['err'];
         $antrean[] = ['resource' => $r, 'label' => $lbl, 'total' => $t, 'ok' => $ok, 'error' => $er, 'pending' => (int) $b['siap'], 'menunggu' => $t - $ok - $er - (int) $b['siap']];
      }
      $pas = rows($koneksi, "SELECT COUNT(*) total, SUM(idsh IS NOT NULL AND idsh <> '') ok FROM ms_patient$wm", ...$pm)[0] ?? [];
      $antrean[] = ['resource' => 'Patient', 'label' => 'Pasien (semua)', 'total' => (int) $pas['total'], 'ok' => (int) $pas['ok'], 'error' => 0, 'pending' => (int) $pas['total'] - (int) $pas['ok'], 'menunggu' => 0];

      // dokter tanpa ID IHS + jumlah kunjungannya di periode (penyebab "Practitioner/" kosong)
      $dok = rows($koneksi, "SELECT d.id_customer, d.doctor_name, d.doctor_nik, c.clinic_name FROM ms_doctor d
                             LEFT JOIN setting_clinic c ON c.id_customer = d.id_customer
                             WHERE (d.idsh IS NULL OR d.idsh = '')" . ($idc ? ' AND d.id_customer = ?' : ''), ...$pm);
      $dokOut = [];
      if ($dok) {
         $kunj = [];
         foreach (rows($koneksi, "SELECT id_customer, TRIM(id_doctor) dok, COUNT(*) n FROM pasien_visit WHERE visit_date >= ?$wv GROUP BY id_customer, dok", $pv[0], $pv[1]) as $x) {
            $kunj[$x['id_customer'] . '|' . mb_strtolower((string) $x['dok'])] = (int) $x['n'];
         }
         foreach ($dok as $d) {
            $dokOut[] = [
               'nama' => $d['doctor_name'],
               'faskes' => $d['clinic_name'],
               'nik' => (string) $d['doctor_nik'] !== '' && (string) $d['doctor_nik'] !== '0',
               'kunjungan' => $kunj[$d['id_customer'] . '|' . mb_strtolower(trim((string) $d['doctor_name']))] ?? 0
            ];
         }
         usort($dokOut, fn($x, $y) => $y['kunjungan'] <=> $x['kunjungan']);
      }

      $cfg = rows($koneksi, "SELECT s.id_customer, c.clinic_name,
              (s.client_id <> '' AND s.client_id IS NOT NULL AND s.client_secret <> '' AND s.organization_id <> '') credentials_ok,
              (s.location_id <> '' AND s.location_id IS NOT NULL) location_ok
         FROM setting_satusehat s LEFT JOIN setting_clinic c ON c.id_customer = s.id_customer" . ($idc ? ' WHERE s.id_customer = ?' : ''), ...$pm);

      return [
         'status' => 'success',
         'hari' => $hari,
         'diperbarui' => date('Y-m-d H:i:s'),
         'total' => $tot + ['rate' => ($tot['ok'] + $tot['error']) ? round($tot['ok'] / ($tot['ok'] + $tot['error']) * 100, 1) : null, 'aktivitas_terakhir' => $akhir],
         'resource' => $res,
         'tren' => array_map(fn($k, $v) => ['tgl' => $k] + $v, array_keys($tren), $tren),
         'kategori_sampel' => $sampel,
         'kategori_semua' => $sampel >= $tot['error'],
         'kategori' => array_map(fn($k, $v) => ['kode' => $k, 'label' => SS_KATEGORI[$k][0] ?? $k, 'saran' => SS_KATEGORI[$k][1] ?? '', 'jumlah' => $v], array_keys($kat), $kat),
         'antrean' => $antrean,
         'dokter_tanpa_ihs' => array_slice($dokOut, 0, 50),
         'config' => [
            'jumlah' => count($cfg),
            'lengkap' => count(array_filter($cfg, fn($c) => (int) $c['credentials_ok'] && (int) $c['location_ok'])),
            'kredensial' => $cfg ? (bool) (int) $cfg[0]['credentials_ok'] : false,
            'lokasi' => $cfg ? (bool) (int) $cfg[0]['location_ok'] : false,
         ],
      ];
   });
   out($data);
}

/* ================= ERROR TERBARU ================= */
if ($action === 'errors') {
   $bid = batasId($koneksi, $hari); // ponytail: ikut dihitung saat cache hit; murah setelah indeks id_customer,id/created_at
   $sql = "SELECT l.id, l.created_at, l.id_customer, c.clinic_name, l.resource_type, l.reference_id, LEFT(l.message, 2000) message, " . SS_KATEGORI_SQL . " kat
           FROM satusehat_log l LEFT JOIN setting_clinic c ON c.id_customer = l.id_customer
           WHERE l.id > ? AND l.status = 'error'";
   $t = 'i';
   $p = [$bid];
   if ($idc) {
      $sql .= ' AND l.id_customer = ?';
      $t .= 'i';
      $p[] = $idc;
   }
   $res = trim((string) ($_GET['resource'] ?? ''));
   if ($res !== '') {
      $sql .= ' AND l.resource_type = ?';
      $t .= 's';
      $p[] = mb_substr($res, 0, 50);
   }
   $kat = (string) ($_GET['kategori'] ?? '');
   if (isset(SS_KATEGORI[$kat])) {
      $sql = "SELECT * FROM ($sql) x WHERE x.kat = ?";
      $t .= 's';
      $p[] = $kat;
   }
   $sql .= ' ORDER BY ' . (isset(SS_KATEGORI[$kat]) ? 'x.id' : 'l.id') . ' DESC LIMIT 200';
   $data = cache('err_' . md5(json_encode([$idc, $hari, $_GET['resource'] ?? '', $_GET['kategori'] ?? ''])), 120, function () use ($koneksi, $sql, $t, $p) {
   return ['r' => array_map(fn($r) => [
      'created_at' => $r['created_at'],
      'clinic_name' => $r['clinic_name'],
      'resource_type' => $r['resource_type'],
      'reference_id' => $r['reference_id'],
      'kategori' => $r['kat'],
      'kategori_label' => SS_KATEGORI[$r['kat']][0] ?? $r['kat'],
      'ringkas' => ringkasPesan($r['message']),
      'message' => mb_substr((string) $r['message'], 0, 2000),
   ], rows($koneksi, $sql, $t, $p))];
   })['r'];
   out(['status' => 'success', 'data' => $data]);
}

/* ================= PER FASKES (superadmin) ================= */
if ($action === 'by_faskes') {
   if (!$isSuper) out(['status' => 'error', 'message' => 'Akses tidak diizinkan.'], 403);
   $data = cache("faskes_{$hari}", 300, function () use ($koneksi, $hari) {
      $bid = batasId($koneksi, $hari);
      $log = [];
      foreach (
         rows($koneksi, "SELECT id_customer, SUM(status = 'success') ok, SUM(status = 'error') error, MAX(created_at) akhir
                               FROM satusehat_log WHERE id > ? GROUP BY id_customer", 'i', [$bid]) as $r
      ) {
         $log[(int) $r['id_customer']] = $r;
      }
      $out = [];
      foreach (
         rows($koneksi, "SELECT c.id_customer, c.clinic_name,
                   (s.client_id <> '' AND s.client_id IS NOT NULL AND s.client_secret <> '' AND s.organization_id <> '' AND s.location_id <> '' AND s.location_id IS NOT NULL) lengkap,
                   s.id_customer IS NOT NULL ada
            FROM setting_clinic c LEFT JOIN setting_satusehat s ON s.id_customer = c.id_customer ORDER BY c.clinic_name") as $c
      ) {
         $l = $log[(int) $c['id_customer']] ?? ['ok' => 0, 'error' => 0, 'akhir' => null];
         $tot = (int) $l['ok'] + (int) $l['error'];
         $out[] = [
            'id_customer' => (int) $c['id_customer'],
            'clinic_name' => $c['clinic_name'],
            'ok' => (int) $l['ok'],
            'error' => (int) $l['error'],
            'rate' => $tot ? round((int) $l['ok'] / $tot * 100, 1) : null,
            'last_activity' => $l['akhir'],
            'config' => !(int) $c['ada'] ? 'belum' : ((int) $c['lengkap'] ? 'lengkap' : 'kurang')
         ];
      }
      usort($out, fn($x, $y) => [$y['error'], $y['ok']] <=> [$x['error'], $x['ok']]);
      return ['status' => 'success', 'data' => $out];
   });
   out($data);
}

out(['status' => 'error', 'message' => 'Action tidak dikenal.'], 400);
