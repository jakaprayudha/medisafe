<?php
/**
 * Mesin bersama "rekam bertahap" untuk RME Anestesi (controller/visit/anestesiController.php) dan
 * RME Operasi (controller/visit/operasiController.php).
 *
 * Satu rekam = satu tindakan dalam satu kunjungan. Isian lengkap di kolom `data` (JSON); status tiap tahap di kolom
 * `tahap` (JSON: { <tahap>: {rev, diubah:{oleh,waktu}, selesai:{oleh,waktu}, riwayat_buka:[...]}, umum: {rev, diubah} }).
 *   - simpan  : isian satu tahap + identitas tindakan ('umum'); tahap yang sudah selesai terkunci
 *   - selesai : validasi wajib (field 'wajib_selesai' + aturan klinis $cfg['cekSelesai']) lalu kunci tahap
 *   - buka    : buka kunci (peran tertentu, wajib alasan); tahap sesudahnya yang sudah selesai ikut dibuka
 *   - revisi  : dua orang mengubah tahap yang sama -> yang kedua ditolak 409 (tidak saling menimpa)
 *
 * $cfg: tabel, pk, nama (mis. 'rekam anestesi'), tahap (urutan), field (fieldTahap: 'umum' + tiap tahap),
 *       judul (tahap => judul), prasyarat (tahap => tahap yang harus selesai dulu), kolom (fn(array $d): array kolom ringkas),
 *       hitung (fn(array $d, array $k): array), cekSelesai (fn(string $t, array $d, array $info, callable $kosong): void, menolak lewat rtTolak),
 *       status (fn(array $d, array $info): string), peranBuka (array), peranBukaLabel?,
 *       validasiUmum (fn(array $umum, array $k, int $id): void; $id 0 = rekam baru).
 */

function rtBalas(int $kode, array $isi): void
{
   http_response_code($kode);
   echo json_encode($isi, JSON_UNESCAPED_UNICODE);
   exit;
}

function rtTolak(string $pesan, ?string $field = null, int $kode = 422): void
{
   rtBalas($kode, ['status' => 'error', 'message' => $pesan, 'field' => $field]);
}

function rtCari(mysqli $db, array $cfg, int $id, string $no, int $idc, bool $kunci = false): ?array
{
   $st = $db->prepare("SELECT * FROM `{$cfg['tabel']}` WHERE `{$cfg['pk']}` = ? AND visit_ID = ? AND id_customer = ? LIMIT 1" . ($kunci ? ' FOR UPDATE' : ''));
   $st->bind_param('isi', $id, $no, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$r) return null;
   $r['data'] = json_decode((string) $r['data'], true) ?: [];
   $r['tahap'] = json_decode((string) $r['tahap'], true) ?: [];
   return $r;
}

/** Daftar ringkas rekam kunjungan (tanpa data lengkap). */
function rtDaftar(mysqli $db, array $cfg, string $no, int $idc, string $kolom, string $urut): array
{
   $st = $db->prepare("SELECT `{$cfg['pk']}`, $kolom, status, tahap, created_by, created_at, updated_by, updated_at
      FROM `{$cfg['tabel']}` WHERE visit_ID = ? AND id_customer = ? ORDER BY $urut");
   $st->bind_param('si', $no, $idc);
   $st->execute();
   $data = $st->get_result()->fetch_all(MYSQLI_ASSOC);
   $st->close();
   foreach ($data as &$r) $r['tahap'] = json_decode((string) $r['tahap'], true) ?: [];
   unset($r);
   return $data;
}

/** Validasi & normalisasi isian field-field satu tahap terhadap skema -> data bersih. */
function rtIsi(array $fields, array $in): array
{
   $teks = fn($v, $max) => mb_substr(trim((string) (is_scalar($v) ? $v : '')), 0, $max);
   $num = function ($v, $f, $label, $min, $max, $unit = '') use ($teks) {
      $v = str_replace(',', '.', $teks($v, 20));
      if ($v === '') return '';
      if (!is_numeric($v)) rtTolak("$label harus berupa angka.", $f);
      if ((float) $v < $min || (float) $v > $max) rtTolak("$label harus {$min}–{$max}" . ($unit ? " $unit" : '') . '.', $f);
      return (string) (0 + $v);
   };
   $d = [];
   foreach ($fields as $key => $def) {
      $v = $in[$key] ?? '';
      $label = $def['label'];
      switch ($def['tipe']) {
         case 'date':
            $v = $teks($v, 10);
            if ($v !== '') {
               $dt = DateTime::createFromFormat('!Y-m-d', $v);
               if (!$dt || $dt->format('Y-m-d') !== $v) rtTolak("$label tidak valid.", $key);
            }
            $d[$key] = $v;
            break;
         case 'time':
            $v = $teks($v, 5);
            if ($v !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v)) rtTolak("$label tidak valid (format JJ:MM).", $key);
            $d[$key] = $v;
            break;
         case 'text':
            $d[$key] = $teks($v, $def['max'] ?? 255);
            break;
         case 'pilih':   // pilihan dinamis (mis. rekam terkait): divalidasi $cfg['validasiUmum']
            $d[$key] = $teks($v, 40);
            break;
         case 'textarea':
            $d[$key] = $teks($v, $def['max'] ?? 5000);
            break;
         case 'number':
            $d[$key] = $num($v, $key, $label, $def['min'], $def['max'], $def['unit'] ?? '');
            break;
         case 'select':
         case 'radio':
            $v = $teks($v, 150);
            if ($v !== '' && !in_array($v, $def['opsi'], true)) rtTolak("Pilihan $label tidak valid.", $key);
            $d[$key] = $v;
            break;
         case 'checks':
            $v = is_array($v) ? array_values(array_unique(array_filter(array_map('strval', $v), fn($x) => in_array($x, $def['opsi'], true)))) : [];
            if (in_array('Tidak ada', $v, true) && count($v) > 1) rtTolak("$label: \"Tidak ada\" tidak boleh dipilih bersama pilihan lain.", $key);
            $d[$key] = $v;
            break;
         case 'tabel':
            $rows = [];
            foreach (array_slice(is_array($v) ? $v : [], 0, 200) as $i => $baris) {
               if (!is_array($baris)) continue;
               $r = [];
               $ke = ' baris ' . ($i + 1);
               foreach ($def['kolom'] as $ck => $c) {
                  $cv = $teks($baris[$ck] ?? '', 255);
                  if ($cv !== '' && $c[1] === 'time' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $cv)) rtTolak("Jam $label$ke tidak valid.", $key);
                  if ($cv !== '' && $c[1] === 'number') $cv = $num($cv, $key, "{$c[0]} $label$ke", $c[2][0], $c[2][1]);
                  if ($cv !== '' && $c[1] === 'select' && !in_array($cv, $c[2], true)) rtTolak("{$c[0]} $label$ke tidak valid.", $key);
                  $r[$ck] = $cv;
               }
               if (implode('', $r) !== '') $rows[] = $r;   // baris kosong dibuang
            }
            // urutkan menurut jam bila semua baris berjam (pemantauan / obat dicatat tidak selalu berurutan)
            if (isset($def['kolom']['jam']) && $rows && !array_filter($rows, fn($r) => $r['jam'] === '')) {
               usort($rows, fn($a, $b) => strcmp($a['jam'], $b['jam']));
            }
            $d[$key] = $rows;
            break;
         case 'calc':
            break;   // dihitung di server
      }
   }
   return $d;
}

/** POST: simpan / selesai / buka. $k = baris kunjungan (visit_status, visit_date, id_patient, ...). */
function rtSimpan(mysqli $db, array $cfg, string $no, array $k, int $idc, string $pengguna, string $peran): void
{
   $body = json_decode((string) file_get_contents('php://input', false, null, 0, 2 * 1024 * 1024), true);
   if (!is_array($body)) rtTolak('Data tidak valid.', null, 400);
   $urut = $cfg['tahap'];
   $tahap = (string) ($body['tahap'] ?? '');
   $aksi = (string) ($body['aksi'] ?? 'simpan');
   if (!in_array($tahap, $urut, true)) rtTolak('Tahap tidak dikenal.', null, 400);
   if (!in_array($aksi, ['simpan', 'selesai', 'buka'], true)) rtTolak('Aksi tidak dikenal.', null, 400);
   $id = (int) ($body['id'] ?? 0);
   $rev = is_array($body['rev'] ?? null) ? $body['rev'] : [];
   $sekarang = date('Y-m-d H:i:s');
   $nama = $cfg['nama'];

   $db->begin_transaction();
   try {
      $lama = $id > 0 ? rtCari($db, $cfg, $id, $no, $idc, true) : null;
      if ($id > 0 && !$lama) rtTolak(ucfirst($nama) . ' tidak ditemukan.', null, 404);
      if (!$lama && (int) $k['visit_status'] === 99) rtTolak('Kunjungan sudah dibatalkan.');
      $data = $lama['data'] ?? [];
      $info = $lama['tahap'] ?? [];
      $logLama = $lama ? logAmbilBaris($db, $cfg['tabel'], $cfg['pk'], $id) : null;
      $alasan = '';

      if ($aksi === 'buka') {
         if (!$lama || empty($info[$tahap]['selesai'])) rtTolak('Tahap ini belum ditandai selesai.');
         if (!in_array($peran, $cfg['peranBuka'], true)) rtTolak('Hanya ' . ($cfg['peranBukaLabel'] ?? 'dokter / admin') . ' yang dapat membuka kunci tahap.', null, 403);
         $alasan = mb_substr(trim((string) ($body['alasan'] ?? '')), 0, 300);
         if (mb_strlen($alasan) < 5) rtTolak('Tulis alasan membuka kunci (minimal 5 karakter).');
         // tahap sesudahnya yang sudah selesai ikut dibuka: isinya bergantung pada tahap ini
         $dibuka = [];
         foreach (array_slice($urut, (int) array_search($tahap, $urut, true)) as $t) {
            if (!empty($info[$t]['selesai'])) {
               $info[$t]['riwayat_buka'][] = ['oleh' => $pengguna, 'waktu' => $sekarang, 'alasan' => $alasan, 'selesai_sebelumnya' => $info[$t]['selesai']];
               $info[$t]['riwayat_buka'] = array_slice($info[$t]['riwayat_buka'], -20);
               unset($info[$t]['selesai']);
               $info[$t]['rev'] = (int) ($info[$t]['rev'] ?? 0) + 1;
               $dibuka[] = $t;
            }
         }
         $pesan = 'Kunci tahap dibuka' . (count($dibuka) > 1 ? ' (beserta tahap sesudahnya)' : '') . '.';
      } else {
         if ($lama && !empty($info[$tahap]['selesai'])) {
            rtTolak('Tahap ini sudah ditandai selesai dan terkunci. Buka kunci terlebih dahulu (' . ($cfg['peranBukaLabel'] ?? 'dokter / admin') . ').', null, 423);
         }
         $umum = rtIsi($cfg['field']['umum'], is_array($body['umum'] ?? null) ? $body['umum'] : []);
         $umumLama = array_intersect_key($data, $umum);
         // revisi: tolak bila tahap ini sudah diubah orang lain sejak formulir dibuka; identitas hanya bila isian
         // yang dikirim berbeda dari yang tersimpan (orang lain mengisi tahap berbeda tidak saling mengganggu)
         foreach (['umum', $tahap] as $t) {
            $beda = (int) ($rev[$t] ?? -1) !== (int) ($info[$t]['rev'] ?? 0);
            if ($lama && $beda && ($t !== 'umum' || $umumLama != $umum)) {
               $oleh = $info[$t]['diubah']['oleh'] ?? 'pengguna lain';
               rtBalas(409, ['status' => 'error', 'message' => 'Data ' . ($t === 'umum' ? 'identitas tindakan' : 'tahap ini') . " sudah diubah oleh $oleh. Muat ulang $nama lalu ulangi perubahan Anda.", 'konflik' => true]);
            }
         }
         foreach ($cfg['field']['umum'] as $key => $def) {
            if (!empty($def['wajib']) && ($umum[$key] === '' || $umum[$key] === [])) rtTolak($def['label'] . ' wajib diisi.', $key);
         }
         ($cfg['validasiUmum'])($umum, $k, $id);
         // identitas tidak boleh diubah bila ada tahap yang sudah terkunci (cetakan yang sudah ditandatangani ikut berubah)
         $adaKunci = array_filter($urut, fn($t) => !empty($info[$t]['selesai']));
         if ($lama && $adaKunci && $umumLama != $umum) {
            rtTolak('Identitas tindakan tidak dapat diubah karena ada tahap yang sudah selesai. Buka kunci tahap ' . $cfg['judul'][$urut[0]] . ' terlebih dahulu.', array_key_first($umum), 423);
         }
         $isiTahap = rtIsi($cfg['field'][$tahap], is_array($body['data'] ?? null) ? $body['data'] : []);
         $data = ($cfg['hitung'])(array_merge($data, $umum, $isiTahap), $k);
         if ($aksi === 'selesai') {
            $kosong = fn($key) => ($data[$key] ?? '') === '' || $data[$key] === [];
            if (isset($cfg['prasyarat'][$tahap]) && empty($info[$cfg['prasyarat'][$tahap]]['selesai'])) {
               rtTolak('Selesaikan dulu tahap ' . $cfg['judul'][$cfg['prasyarat'][$tahap]] . '.');
            }
            foreach ($cfg['field'][$tahap] as $key => $def) {
               if (!empty($def['wajib_selesai']) && $kosong($key)) rtTolak($def['label'] . ' wajib diisi sebelum tahap ini ditandai selesai.', $key);
            }
            ($cfg['cekSelesai'])($tahap, $data, $info, $kosong);
         }
         if (!$lama || $umumLama != $umum) {
            $info['umum']['rev'] = (int) ($info['umum']['rev'] ?? 0) + 1;
            $info['umum']['diubah'] = ['oleh' => $pengguna, 'waktu' => $sekarang];
         }
         $info[$tahap]['rev'] = (int) ($info[$tahap]['rev'] ?? 0) + 1;
         $info[$tahap]['diubah'] = ['oleh' => $pengguna, 'waktu' => $sekarang];
         if ($aksi === 'selesai') $info[$tahap]['selesai'] = ['oleh' => $pengguna, 'waktu' => $sekarang];
         $pesan = $aksi === 'selesai' ? 'Tahap disimpan & ditandai selesai.' : 'Isian tahap disimpan.';
      }

      $status = ($cfg['status'])($data, $info);
      $kolom = ($cfg['kolom'])($data) + ['status' => $status, 'tahap' => json_encode($info, JSON_UNESCAPED_UNICODE), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE)];
      if ($lama) {
         $kolom['updated_by'] = $pengguna;
         $set = implode(', ', array_map(fn($c) => "`$c` = ?", array_keys($kolom)));
         $st = $db->prepare("UPDATE `{$cfg['tabel']}` SET $set WHERE `{$cfg['pk']}` = ? AND visit_ID = ? AND id_customer = ?");
         $nilai = array_merge(array_values($kolom), [$id, $no, $idc]);
         $st->bind_param(str_repeat('s', count($kolom)) . 'isi', ...$nilai);
      } else {
         $kolom = ['id_customer' => $idc, 'visit_ID' => $no, 'id_patient' => (int) $k['id_patient']] + $kolom + ['created_by' => $pengguna];
         $st = $db->prepare("INSERT INTO `{$cfg['tabel']}` (`" . implode('`, `', array_keys($kolom)) . "`) VALUES (" . implode(', ', array_fill(0, count($kolom), '?')) . ")");
         $nilai = array_values($kolom);
         $st->bind_param(str_repeat('s', count($kolom)), ...$nilai);
      }
      $st->execute();
      if (!$lama) $id = (int) $st->insert_id;
      $st->close();
      $db->commit();
   } catch (Throwable $e) {
      $db->rollback();
      throw $e;
   }
   $judulTahap = $cfg['judul'][$tahap];
   $ket = match ($aksi) { 'selesai' => "Tahap $judulTahap ditandai selesai", 'buka' => "Kunci tahap $judulTahap dibuka: $alasan", default => "Tahap $judulTahap disimpan" };
   logBaris($db, 'klinis', $cfg['tabel'], $cfg['pk'], $id, $logLama, ['label' => ucfirst($nama) . ' ' . ($data['tindakan'] ?? ''), 'visit_ID' => $no], $ket);
   rtBalas(200, ['status' => 'success', 'message' => $pesan, 'id' => $id, 'rekam' => rtCari($db, $cfg, $id, $no, $idc)]);
}

/** DELETE: hanya rekam tanpa tahap selesai. */
function rtHapus(mysqli $db, array $cfg, int $id, string $no, int $idc): void
{
   $r = $id > 0 ? rtCari($db, $cfg, $id, $no, $idc) : null;
   if (!$r) rtTolak(ucfirst($cfg['nama']) . ' tidak ditemukan atau sudah terhapus.', null, 404);
   foreach ($cfg['tahap'] as $t) {
      if (!empty($r['tahap'][$t]['selesai'])) rtTolak(ucfirst($cfg['nama']) . ' yang punya tahap selesai tidak bisa dihapus.', null, 423);
   }
   $lama = logAmbilBaris($db, $cfg['tabel'], $cfg['pk'], $id);
   $st = $db->prepare("DELETE FROM `{$cfg['tabel']}` WHERE `{$cfg['pk']}` = ? AND visit_ID = ? AND id_customer = ? AND status = 'Draft'");
   $st->bind_param('isi', $id, $no, $idc);
   $st->execute();
   $st->close();
   logBaris($db, 'klinis', $cfg['tabel'], $cfg['pk'], $id, $lama, ['label' => ucfirst($cfg['nama']) . ' ' . ($r['data']['tindakan'] ?? ''), 'visit_ID' => $no], ucfirst($cfg['nama']) . ' (draft) dihapus');
   rtBalas(200, ['status' => 'success', 'message' => 'Draft ' . $cfg['nama'] . ' dihapus.']);
}

/** Kunjungan milik faskes + data pasien & tanda vital (prefill). */
function rtKunjungan(mysqli $db, string $no, int $idc): ?array
{
   if ($no === '') return null;
   $st = $db->prepare("SELECT v.id_patient, v.visit_status, v.visit_date, v.id_doctor, v.id_poli,
         v.berat_badan, v.tinggi_badan, v.sistole, v.diastole, v.nadi, v.respirasi, v.suhu, v.saturasi,
         v.alergi_obat, v.desAlObat, v.desAlMakan, COALESCE(NULLIF(v.diagnosa_utama, ''), v.diagnosa) AS diagnosa,
         p.patient_gender, p.patient_datebirth, p.patient_allergy, p.patient_blood
      FROM pasien_visit v LEFT JOIN ms_patient p ON p.id_patient = v.id_patient
      WHERE v.visit_ID = ? AND v.id_customer = ? LIMIT 1");
   $st->bind_param('si', $no, $idc);
   $st->execute();
   $r = $st->get_result()->fetch_assoc();
   $st->close();
   if (!$r) return null;
   $r['umur'] = null;
   if (!empty($r['patient_datebirth']) && ($lahir = date_create(substr((string) $r['patient_datebirth'], 0, 10)))) {
      $r['umur'] = $lahir->diff(new DateTime())->y;
   }
   return $r;
}

/** Saran nama dokter (master dokter + pengguna berperan dokter) dan tenaga kesehatan lain. */
function rtSaranNama(mysqli $db, int $idc, array $peran = ['dokter']): array
{
   $hasil = [];
   $sql = ["SELECT DISTINCT doctor_name FROM ms_doctor WHERE id_customer = ? AND COALESCE(doctor_status, 1) = 1"];
   if ($peran) $sql[] = "SELECT DISTINCT fullname FROM ms_users WHERE id_customer = ? AND roles IN ('" . implode("','", array_map(fn($p) => preg_replace('/[^a-z_]/', '', $p), $peran)) . "')";
   foreach ($sql as $q) {
      try {
         $st = $db->prepare($q);
         $st->bind_param('i', $idc);
         $st->execute();
         foreach ($st->get_result()->fetch_all(MYSQLI_NUM) as [$nm]) if (trim((string) $nm) !== '') $hasil[mb_strtolower(trim($nm))] = trim($nm);
         $st->close();
      } catch (Throwable $e) { /* tabel/kolom berbeda di instalasi lama: saran dilewati */ }
   }
   natcasesort($hasil);
   return array_values($hasil);
}

/** Ringkasan alergi pasien dari kunjungan + master pasien (untuk prefill). */
function rtAlergi(array $k): string
{
   $x = array_map(fn($v) => trim((string) $v), [$k['patient_allergy'] ?? '', $k['desAlObat'] ?? '', $k['desAlMakan'] ?? '']);
   return implode('; ', array_unique(array_filter($x, fn($v) => $v !== '' && $v !== '-' && strcasecmp($v, 'tidak ada') !== 0)));
}

/** Jumlah versi penanda lokasi operasi (module/admin/penanda_operasi) pada kunjungan; 0 bila tabel belum ada. */
function rtJumlahPenanda(mysqli $db, string $no, int $idc): int
{
   try {
      $q = $db->prepare("SELECT COUNT(*) FROM operation_markers WHERE visit_ID = ? AND id_customer = ?");
      $q->bind_param('si', $no, $idc);
      $q->execute();
      $n = (int) $q->get_result()->fetch_row()[0];
      $q->close();
      return $n;
   } catch (Throwable $e) {
      return 0;
   }
}

/** Angka untuk prefill (130 tetap 130; 0 / kosong -> ''). */
function rtAngka($v): string
{
   return is_numeric($v) && (float) $v > 0 ? (string) (0 + round((float) $v, 2)) : '';
}

/** Selisih menit antar jam HH:MM (melewati tengah malam dihitung +24 jam). */
function rtMenit(string $awal, string $akhir): ?int
{
   if (!preg_match('/^\d{2}:\d{2}$/', $awal) || !preg_match('/^\d{2}:\d{2}$/', $akhir)) return null;
   [$h1, $m1] = array_map('intval', explode(':', $awal));
   [$h2, $m2] = array_map('intval', explode(':', $akhir));
   $d = ($h2 * 60 + $m2) - ($h1 * 60 + $m1);
   return $d < 0 ? $d + 1440 : $d;
}

function rtDurasi(?int $menit): string
{
   if ($menit === null) return '';
   return $menit >= 60 ? intdiv($menit, 60) . ' jam ' . ($menit % 60) . ' menit' : $menit . ' menit';
}
