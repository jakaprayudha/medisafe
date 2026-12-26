<?php
/**
 * Tagihan langganan klinik (module/administrator/tagihan). Hanya superadmin/administrator.
 *  GET  aksi=daftar [status, id_customer, q, tahun]  -> daftar + ringkasan
 *  GET  aksi=detail id
 *  GET  aksi=klinik                                  -> pilihan klinik + nilai/periode kontrak (form tagihan baru)
 *  GET  aksi=setting                                 -> pengaturan penerbit/rekening/PPN/template
 *  POST aksi=simpan  [id] id_customer periode_mulai periode_akhir uraian jumlah diskon ppn_persen tanggal jatuh_tempo catatan status(draft|terbit)
 *  POST aksi=terbitkan id | aksi=lunas id tanggal metode catatan | aksi=batal id alasan
 *  POST aksi=kirim id kanal(wa|email|semua)          -> kirim tagihan ke PIC (email + PDF)
 *  POST aksi=setting_simpan
 */
require '../../database/connect.php';
require_once __DIR__ . '/../../utility/security.php';
require_once __DIR__ . '/../../utility/activityLog.php';
require_once __DIR__ . '/../../utility/tagihanLangganan.php';
mysqli_report(MYSQLI_REPORT_OFF);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
requireRole(['superadmin', 'administrator']);
$oleh = (string) ($_SESSION['username'] ?? $_SESSION['fullname'] ?? 'superadmin');
session_write_close();

const TG_KUNCI_SETTING = ['tagihan_otomatis', 'tagihan_ppn', 'tagihan_jatuh_tempo', 'tagihan_penerbit', 'tagihan_alamat', 'tagihan_npwp',
   'tagihan_rekening', 'tagihan_catatan', 'tpl_wa_tagihan', 'tpl_subjek_tagihan', 'tpl_email_tagihan'];

function tgBalas(array $d, int $c = 200): void
{
   http_response_code($c);
   echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
   exit;
}

function tgTglValid(string $v): bool
{
   $d = DateTime::createFromFormat('Y-m-d', $v);
   return $d && $d->format('Y-m-d') === $v;
}

function tgLog(mysqli $k, string $aksi, array $t, string $ket, ?array $lama = null): void
{
   logAktivitas($k, 'pengaturan', $aksi, ['tipe' => 'tagihan', 'id' => $t['id'], 'label' => $t['nomor'] . ' · ' . ($t['clinic_name'] ?? '')], $ket,
      $lama ? array_intersect_key($lama, array_flip(['status', 'jumlah', 'diskon', 'ppn_persen', 'total', 'jatuh_tempo', 'periode_mulai', 'periode_akhir'])) : null,
      array_intersect_key($t, array_flip(['status', 'jumlah', 'diskon', 'ppn_persen', 'total', 'jatuh_tempo', 'periode_mulai', 'periode_akhir', 'tanggal_lunas', 'metode_bayar'])),
      (int) $t['id_customer']);
}

$metode = $_SERVER['REQUEST_METHOD'];
$aksi = (string) ($metode === 'POST' ? ($_POST['aksi'] ?? '') : ($_GET['aksi'] ?? 'daftar'));

try {
   tgSiapkan($koneksi);
   if ($metode === 'GET') {
      if ($aksi === 'daftar') {
         $w = ['1 = 1'];
         $t = '';
         $p = [];
         $st = (string) ($_GET['status'] ?? '');
         if ($st === 'telat') $w[] = "t.status = 'terbit' AND t.jatuh_tempo < CURDATE()";
         elseif (in_array($st, TG_STATUS, true)) { $w[] = 't.status = ?'; $t .= 's'; $p[] = $st; }
         if (($idc = (int) ($_GET['id_customer'] ?? 0)) > 0) { $w[] = 't.id_customer = ?'; $t .= 'i'; $p[] = $idc; }
         if (($th = (int) ($_GET['tahun'] ?? 0)) > 2000) { $w[] = 'YEAR(t.tanggal) = ?'; $t .= 'i'; $p[] = $th; }
         if (($q = trim((string) ($_GET['q'] ?? ''))) !== '') { $w[] = '(t.nomor LIKE ? OR sc.clinic_name LIKE ?)'; $t .= 'ss'; array_push($p, "%$q%", "%$q%"); }
         $rows = kkBaris($koneksi, "SELECT t.*, sc.clinic_name, mf.pic_name, mf.pic_phone, mf.pic_email,
               (t.status = 'terbit' AND t.jatuh_tempo < CURDATE()) telat, DATEDIFF(CURDATE(), t.jatuh_tempo) hari_telat
            FROM tagihan_langganan t
            LEFT JOIN setting_clinic sc ON sc.id = t.id_clinic
            LEFT JOIN ms_faskes mf ON mf.id_clinic = t.id_clinic
            WHERE " . implode(' AND ', $w) . " ORDER BY t.tanggal DESC, t.id DESC LIMIT 500", $t, $p);
         $r = kkBaris($koneksi, "SELECT
               SUM(status = 'terbit') terbit_n, COALESCE(SUM(IF(status = 'terbit', total, 0)), 0) terbit_rp,
               SUM(status = 'terbit' AND jatuh_tempo < CURDATE()) telat_n, COALESCE(SUM(IF(status = 'terbit' AND jatuh_tempo < CURDATE(), total, 0)), 0) telat_rp,
               SUM(status = 'draft') draft_n,
               SUM(status = 'lunas' AND tanggal_lunas >= DATE_FORMAT(CURDATE(), '%Y-%m-01')) lunas_bln_n,
               COALESCE(SUM(IF(status = 'lunas' AND tanggal_lunas >= DATE_FORMAT(CURDATE(), '%Y-%m-01'), total, 0)), 0) lunas_bln_rp,
               COALESCE(SUM(IF(status = 'lunas' AND YEAR(tanggal_lunas) = YEAR(CURDATE()), total, 0)), 0) lunas_thn_rp
            FROM tagihan_langganan")[0];
         tgBalas(['success' => true, 'data' => $rows, 'ringkas' => array_map(fn($v) => (float) $v, $r)]);
      }
      if ($aksi === 'detail') {
         $t = tgAda($koneksi, (int) ($_GET['id'] ?? 0));
         tgBalas($t ? ['success' => true, 'data' => $t] : ['success' => false, 'message' => 'Tagihan tidak ditemukan'], $t ? 200 : 404);
      }
      if ($aksi === 'klinik') {
         require_once __DIR__ . '/../../utility/produkHarga.php';
         lpSiapkanKolom($koneksi);
         phSiapkan($koneksi);
         // faskes demo produk (produk_demo, tombol "Buka aplikasi" di Produk & Harga) tidak ditagih
         $rows = kkBaris($koneksi, "SELECT sc.id_customer, sc.clinic_name, sc.lini_produk, mf.contract_start, mf.contract_end, mf.contract_amount, mf.pic_name
            FROM setting_clinic sc LEFT JOIN ms_faskes mf ON mf.id_clinic = sc.id WHERE sc.status != 99 AND sc.id_customer NOT IN (SELECT id_customer FROM produk_demo) ORDER BY sc.clinic_name");
         $out = [];
         foreach ($rows as $x) {
            if (isset($out[$x['id_customer']])) continue;
            // usulan periode berikutnya
            $akhir = preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $x['contract_end']) && !str_starts_with((string) $x['contract_end'], '0000') ? $x['contract_end'] : '';
            $bln = tgBulanKontrak($x['contract_start'], $akhir ?: null);
            $mulai = $akhir ? date('Y-m-d', strtotime($akhir . ' +1 day')) : date('Y-m-d');
            $x['usul_mulai'] = $mulai;
            $x['usul_akhir'] = date('Y-m-d', strtotime($mulai . " +$bln months -1 day"));
            $x['lini'] = lpNormal($x['lini_produk'] ?? null);
            $x['produk'] = phNama($x['lini']);
            unset($x['lini_produk']);
            $out[$x['id_customer']] = $x;
         }
         // paket harga aktif per produk (utility/produkHarga.php) untuk pilihan cepat jumlah tagihan
         tgBalas(['success' => true, 'data' => array_values($out), 'harga' => phHargaSemua($koneksi, true)]);
      }
      if ($aksi === 'setting') {
         $s = kkSetting($koneksi);
         tgBalas(['success' => true, 'data' => array_intersect_key($s, array_flip(TG_KUNCI_SETTING)) + ['wa_siap' => $s['wa_token'] !== '', 'email_siap' => $s['smtp_host'] !== '' && $s['email_dari'] !== '']]);
      }
      tgBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
   }

   if ($metode !== 'POST') tgBalas(['success' => false, 'message' => 'Metode tidak diizinkan'], 405);

   if ($aksi === 'simpan') {
      $id = (int) ($_POST['id'] ?? 0);
      $d = [];
      foreach (['id_customer', 'periode_mulai', 'periode_akhir', 'uraian', 'jumlah', 'diskon', 'ppn_persen', 'tanggal', 'jatuh_tempo', 'catatan', 'status'] as $f) $d[$f] = trim((string) ($_POST[$f] ?? ''));
      $d['id_customer'] = (int) $d['id_customer'];
      foreach (['jumlah', 'diskon', 'ppn_persen'] as $f) $d[$f] = (float) str_replace(',', '.', preg_replace('/[^0-9,.-]/', '', $d[$f]));
      if ($d['id_customer'] <= 0) tgBalas(['success' => false, 'message' => 'Pilih klinik']);
      foreach (['periode_mulai' => 'Periode mulai', 'periode_akhir' => 'Periode akhir', 'tanggal' => 'Tanggal invoice', 'jatuh_tempo' => 'Jatuh tempo'] as $f => $l) {
         if (!tgTglValid($d[$f])) tgBalas(['success' => false, 'message' => "$l tidak valid"]);
      }
      if ($d['periode_akhir'] < $d['periode_mulai']) tgBalas(['success' => false, 'message' => 'Periode akhir sebelum periode mulai']);
      if ($d['jatuh_tempo'] < $d['tanggal']) tgBalas(['success' => false, 'message' => 'Jatuh tempo sebelum tanggal invoice']);
      if ($d['jumlah'] <= 0) tgBalas(['success' => false, 'message' => 'Jumlah harus lebih dari 0']);
      if ($d['diskon'] < 0 || $d['diskon'] > $d['jumlah']) tgBalas(['success' => false, 'message' => 'Diskon tidak valid']);
      if ($d['ppn_persen'] < 0 || $d['ppn_persen'] > 100) tgBalas(['success' => false, 'message' => 'PPN tidak valid']);
      if (!in_array($d['status'], ['draft', 'terbit'], true)) $d['status'] = 'draft';
      if (($x = tgBeririsan($koneksi, $d['id_customer'], $d['periode_mulai'], $d['periode_akhir'], $id)) && empty($_POST['abaikan_irisan'])) {
         tgBalas(['success' => false, 'irisan' => true, 'message' => "Periode beririsan dengan tagihan {$x['nomor']} ({$x['status']})."]);
      }
      if ($id > 0) {
         $lama = tgAda($koneksi, $id);
         if (!$lama) tgBalas(['success' => false, 'message' => 'Tagihan tidak ditemukan'], 404);
         if ($lama['status'] !== 'draft') tgBalas(['success' => false, 'message' => 'Hanya tagihan draft yang bisa diubah. Batalkan lalu buat baru bila perlu.']);
         $h = tgHitung($d['jumlah'], $d['diskon'], $d['ppn_persen']);
         $uraian = $d['uraian'] !== '' ? mb_substr($d['uraian'], 0, 255) : $lama['uraian'];
         $catatan = mb_substr($d['catatan'], 0, 500);
         $st = $koneksi->prepare("UPDATE tagihan_langganan SET id_customer = ?, periode_mulai = ?, periode_akhir = ?, uraian = ?, jumlah = ?, diskon = ?, ppn_persen = ?, ppn = ?, total = ?,
            tanggal = ?, jatuh_tempo = ?, status = ?, catatan = ? WHERE id = ? AND status = 'draft'");
         $st->bind_param('isssdddddssssi', $d['id_customer'], $d['periode_mulai'], $d['periode_akhir'], $uraian, $d['jumlah'], $d['diskon'], $d['ppn_persen'],
            $h['ppn'], $h['total'], $d['tanggal'], $d['jatuh_tempo'], $d['status'], $catatan, $id);
         $st->execute();
         $st->close();
         $t = tgAda($koneksi, $id);
         tgLog($koneksi, 'ubah', $t, 'Tagihan diubah', $lama);
      } else {
         $id = tgBuat($koneksi, $d, 'manual', $oleh);
         $t = tgAda($koneksi, $id);
         tgLog($koneksi, 'tambah', $t, 'Tagihan dibuat');
      }
      tgBalas(['success' => true, 'data' => $t]);
   }

   $id = (int) ($_POST['id'] ?? 0);
   $t = $id > 0 ? tgAda($koneksi, $id) : null;

   if ($aksi === 'terbitkan') {
      if (!$t) tgBalas(['success' => false, 'message' => 'Tagihan tidak ditemukan'], 404);
      if ($t['status'] !== 'draft') tgBalas(['success' => false, 'message' => 'Tagihan sudah ' . $t['status']]);
      $koneksi->query("UPDATE tagihan_langganan SET status = 'terbit' WHERE id = $id AND status = 'draft'");
      $baru = tgAda($koneksi, $id);
      tgLog($koneksi, 'ubah', $baru, 'Tagihan diterbitkan', $t);
      tgBalas(['success' => true, 'data' => $baru]);
   }

   if ($aksi === 'lunas') {
      if (!$t) tgBalas(['success' => false, 'message' => 'Tagihan tidak ditemukan'], 404);
      $tgl = trim((string) ($_POST['tanggal'] ?? ''));
      $met = mb_substr(trim((string) ($_POST['metode'] ?? '')), 0, 50);
      if (!tgTglValid($tgl) || $tgl > date('Y-m-d')) tgBalas(['success' => false, 'message' => 'Tanggal bayar tidak valid']);
      if ($met === '') tgBalas(['success' => false, 'message' => 'Isi metode pembayaran']);
      $baru = tgLunas($koneksi, $id, $tgl, $met, mb_substr(trim((string) ($_POST['catatan'] ?? '')), 0, 200), $oleh);
      tgLog($koneksi, 'ubah', $baru, 'Tagihan dilunasi', $t);
      tgBalas(['success' => true, 'data' => $baru]);
   }

   if ($aksi === 'batal') {
      if (!$t) tgBalas(['success' => false, 'message' => 'Tagihan tidak ditemukan'], 404);
      if (!in_array($t['status'], ['draft', 'terbit'], true)) tgBalas(['success' => false, 'message' => 'Tagihan ' . $t['status'] . ' tidak bisa dibatalkan']);
      $alasan = mb_substr(trim((string) ($_POST['alasan'] ?? '')), 0, 255);
      if ($alasan === '') tgBalas(['success' => false, 'message' => 'Isi alasan pembatalan']);
      $st = $koneksi->prepare("UPDATE tagihan_langganan SET status = 'batal', alasan_batal = ? WHERE id = ? AND status IN ('draft', 'terbit')");
      $st->bind_param('si', $alasan, $id);
      $st->execute();
      $st->close();
      $baru = tgAda($koneksi, $id);
      tgLog($koneksi, 'hapus', $baru, 'Tagihan dibatalkan: ' . $alasan, $t);
      tgBalas(['success' => true, 'data' => $baru]);
   }

   if ($aksi === 'kirim') {
      if (!$t) tgBalas(['success' => false, 'message' => 'Tagihan tidak ditemukan'], 404);
      if (!in_array($t['status'], ['terbit', 'lunas'], true)) tgBalas(['success' => false, 'message' => 'Terbitkan tagihan dulu sebelum dikirim']);
      $s = kkSetting($koneksi);
      $kl = tgKlinik($koneksi, (int) $t['id_customer']) ?? [];
      $kanal = in_array($_POST['kanal'] ?? '', ['wa', 'email'], true) ? [$_POST['kanal']] : ['wa', 'email'];
      $d = ['nama' => $kl['clinic_name'] ?? $t['clinic_name'], 'pic' => trim((string) ($kl['pic_name'] ?? '')), 'sisa_hari' => 0,
         'kontrak_akhir' => (string) ($kl['contract_end'] ?? ''), 'kode' => (string) ($kl['faskes_code'] ?? '')];
      if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $d['kontrak_akhir'])) $d['kontrak_akhir'] = '';
      $var = tgVariabel($t, $s);
      $hasil = [];
      foreach ($kanal as $kn) {
         $tujuan = trim((string) ($kn === 'wa' ? ($kl['pic_phone'] ?? '') : ($kl['pic_email'] ?? '')));
         if ($tujuan === '') { $hasil[] = ['kanal' => $kn, 'status' => 'lewati', 'pesan' => $kn === 'wa' ? 'Nomor HP PIC kosong' : 'Email PIC kosong']; continue; }
         if ($kn === 'wa') {
            [$ok, $pesan] = kkKirimWa($s, $tujuan, kkIsiTemplate($s['tpl_wa_tagihan'], $d, $var));
         } else {
            $pdf = tgPdf($t, $kl, $s);
            if (!$pdf) { $hasil[] = ['kanal' => $kn, 'status' => 'gagal', 'pesan' => 'Gagal membuat PDF invoice']; continue; }
            [$ok, $pesan] = kkKirimEmail($s, $tujuan, kkIsiTemplate($s['tpl_subjek_tagihan'], $d, $var), kkIsiTemplate($s['tpl_email_tagihan'], $d, $var),
               [tgNamaBerkas($t), $pdf, 'application/pdf']);
         }
         kkSiapkan($koneksi);
         kkCatat($koneksi, (int) $t['id_customer'], $t['periode_mulai'], 'tagihan', $kn, $tujuan, $ok, $t['nomor'] . ': ' . $pesan, $oleh);
         $hasil[] = ['kanal' => $kn, 'tujuan' => $tujuan, 'status' => $ok ? 'terkirim' : 'gagal', 'pesan' => $pesan];
      }
      $ok = (bool) array_filter($hasil, fn($h) => $h['status'] === 'terkirim');
      if ($ok) $koneksi->query("UPDATE tagihan_langganan SET terkirim_at = NOW() WHERE id = $id");
      require_once __DIR__ . '/../../utility/auditAkses.php';
      if ($ok) auditCatat($koneksi, 'kirim_tagihan', 'controller/master/tagihanController.php', (int) $t['id_customer'], $t['nomor'] . ' → ' . implode(', ', array_column(array_filter($hasil, fn($h) => $h['status'] === 'terkirim'), 'tujuan')));
      tgBalas(['success' => $ok, 'hasil' => $hasil, 'message' => $ok ? 'Tagihan terkirim' : 'Tagihan tidak terkirim']);
   }

   if ($aksi === 'setting_simpan') {
      $baru = [];
      foreach (TG_KUNCI_SETTING as $kunci) if (array_key_exists($kunci, $_POST)) $baru[$kunci] = trim((string) $_POST[$kunci]);
      if (isset($baru['tagihan_otomatis']) && !in_array($baru['tagihan_otomatis'], ['draft', 'terbit', '0'], true)) tgBalas(['success' => false, 'message' => 'Pilihan tagihan otomatis tidak valid']);
      if (isset($baru['tagihan_ppn'])) {
         $v = (float) str_replace(',', '.', $baru['tagihan_ppn']);
         if ($v < 0 || $v > 100) tgBalas(['success' => false, 'message' => 'PPN harus 0–100']);
         $baru['tagihan_ppn'] = (string) $v;
      }
      if (isset($baru['tagihan_jatuh_tempo'])) {
         if (!ctype_digit($baru['tagihan_jatuh_tempo']) || (int) $baru['tagihan_jatuh_tempo'] > 365) tgBalas(['success' => false, 'message' => 'Jatuh tempo harus 0–365 hari']);
      }
      $lama = kkSetting($koneksi);
      kkSimpan($koneksi, $baru);
      [$l, $b] = logBeda(array_intersect_key($lama, $baru), $baru);
      if ($b) logAktivitas($koneksi, 'pengaturan', 'ubah', ['tipe' => 'kk_setting', 'label' => 'Pengaturan tagihan'], 'Ubah pengaturan tagihan langganan', $l, $b, 0);
      tgBalas(['success' => true]);
   }

   tgBalas(['success' => false, 'message' => 'Aksi tidak dikenal'], 400);
} catch (InvalidArgumentException $e) {
   tgBalas(['success' => false, 'message' => $e->getMessage()]);
} catch (Throwable $e) {
   error_log('[tagihan] ' . $e->getMessage());
   tgBalas(['success' => false, 'message' => 'Gagal memproses tagihan.'], 500);
}
