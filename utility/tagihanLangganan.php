<?php
/**
 * Tagihan / invoice langganan MediSafe per klinik (tabel tagihan_langganan). Halaman: module/administrator/tagihan.
 *
 *  Status: draft -> terbit -> lunas ; draft/terbit -> batal.
 *  Otomatis (pengaturan tagihan_otomatis = draft | terbit | 0):
 *   - saat tanggal akhir kontrak di Data Faskes diperpanjang (controller/master/faskesController.php) -> tagihan periode baru;
 *   - saat kontrak masuk masa pengingat (cron pengingat-kontrak) -> tagihan periode berikutnya.
 *   Tidak dibuat ganda: dilewati bila sudah ada tagihan (bukan batal) yang periodenya beririsan.
 *  Lunas -> dicatat juga di ms_faskes_payment (tab Pembayaran di Data Faskes).
 *  Pengaturan penerbit/rekening/PPN disimpan di kk_setting (utility/kesehatanKlien.php).
 */
require_once __DIR__ . '/kesehatanKlien.php';

const TG_STATUS = ['draft', 'terbit', 'lunas', 'batal'];

function tgSiapkan(mysqli $k): void
{
   static $siap = false;
   if ($siap) return;
   $k->query("CREATE TABLE IF NOT EXISTS tagihan_langganan (
      id INT AUTO_INCREMENT PRIMARY KEY,
      nomor VARCHAR(40) NOT NULL,
      id_customer INT NOT NULL,
      id_clinic INT NULL,
      periode_mulai DATE NOT NULL,
      periode_akhir DATE NOT NULL,
      uraian VARCHAR(255) NOT NULL,
      jumlah DECIMAL(15,2) NOT NULL DEFAULT 0,
      diskon DECIMAL(15,2) NOT NULL DEFAULT 0,
      ppn_persen DECIMAL(5,2) NOT NULL DEFAULT 0,
      ppn DECIMAL(15,2) NOT NULL DEFAULT 0,
      total DECIMAL(15,2) NOT NULL DEFAULT 0,
      tanggal DATE NOT NULL,
      jatuh_tempo DATE NOT NULL,
      status VARCHAR(10) NOT NULL DEFAULT 'draft',
      sumber VARCHAR(20) NOT NULL DEFAULT 'manual',
      tanggal_lunas DATE NULL,
      metode_bayar VARCHAR(50) NULL,
      id_payment INT NULL,
      catatan VARCHAR(500) NULL,
      alasan_batal VARCHAR(255) NULL,
      terkirim_at DATETIME NULL,
      dibuat_oleh VARCHAR(100) NULL,
      created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      UNIQUE KEY uq_tagihan_nomor (nomor),
      KEY idx_tagihan_klinik (id_customer, periode_mulai),
      KEY idx_tagihan_status (status, jatuh_tempo)
   ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
   $siap = true;
}

/** Nomor berikutnya: INV/MS/2026/12/0001 (urut per bulan). */
function tgNomorBaru(mysqli $k, string $tanggal): string
{
   $awalan = 'INV/MS/' . date('Y/m', strtotime($tanggal)) . '/';
   $r = kkBaris($k, "SELECT nomor FROM tagihan_langganan WHERE nomor LIKE ? ORDER BY nomor DESC LIMIT 1", 's', [$awalan . '%']);
   $n = $r ? (int) substr($r[0]['nomor'], strlen($awalan)) : 0;
   return $awalan . str_pad((string) ($n + 1), 4, '0', STR_PAD_LEFT);
}

/** Hitung ppn & total. */
function tgHitung(float $jumlah, float $diskon, float $ppnPersen): array
{
   $dasar = max(0, $jumlah - $diskon);
   $ppn = round($dasar * $ppnPersen / 100);
   return ['ppn' => $ppn, 'total' => $dasar + $ppn];
}

function tgKlinik(mysqli $k, int $idc): ?array
{
   $r = kkBaris($k, "SELECT sc.id id_clinic, sc.id_customer, sc.clinic_name, sc.status, mf.faskes_code, mf.faskes_address, mf.faskes_city, mf.faskes_prov,
         mf.pic_name, mf.pic_phone, mf.pic_email, mf.contract_number, mf.contract_start, mf.contract_end, mf.contract_amount
      FROM setting_clinic sc LEFT JOIN ms_faskes mf ON mf.id_clinic = sc.id WHERE sc.id_customer = ? AND sc.status != 99 ORDER BY sc.id LIMIT 1", 'i', [$idc]);
   return $r[0] ?? null;
}

function tgAda(mysqli $k, int $id): ?array
{
   tgSiapkan($k);
   $r = kkBaris($k, "SELECT t.*, sc.clinic_name FROM tagihan_langganan t
      LEFT JOIN (SELECT id_customer, MIN(clinic_name) clinic_name FROM setting_clinic GROUP BY id_customer) sc ON sc.id_customer = t.id_customer
      WHERE t.id = ?", 'i', [$id]);
   return $r[0] ?? null;
}

/** Tagihan aktif (bukan batal) yang periodenya beririsan dengan [mulai, akhir]. */
function tgBeririsan(mysqli $k, int $idc, string $mulai, string $akhir, int $kecuali = 0): ?array
{
   tgSiapkan($k);
   $r = kkBaris($k, "SELECT id, nomor, status FROM tagihan_langganan WHERE id_customer = ? AND status <> 'batal' AND id <> ?
      AND periode_mulai <= ? AND periode_akhir >= ? LIMIT 1", 'iiss', [$idc, $kecuali, $akhir, $mulai]);
   return $r[0] ?? null;
}

/**
 * Simpan tagihan baru. $d: id_customer, periode_mulai, periode_akhir, uraian?, jumlah, diskon?, ppn_persen?, tanggal?, jatuh_tempo?, status?, catatan?
 * Mengembalikan id tagihan.
 */
function tgBuat(mysqli $k, array $d, string $sumber, string $oleh): int
{
   tgSiapkan($k);
   $s = kkSetting($k);
   $kl = tgKlinik($k, (int) $d['id_customer']);
   if (!$kl) throw new InvalidArgumentException('Klinik tidak ditemukan');
   $tanggal = $d['tanggal'] ?? date('Y-m-d');
   $jt = $d['jatuh_tempo'] ?? date('Y-m-d', strtotime($tanggal . ' +' . max(0, (int) $s['tagihan_jatuh_tempo']) . ' days'));
   $jumlah = (float) ($d['jumlah'] ?? 0);
   $diskon = (float) ($d['diskon'] ?? 0);
   $ppnP = (float) ($d['ppn_persen'] ?? $s['tagihan_ppn']);
   $h = tgHitung($jumlah, $diskon, $ppnP);
   $uraian = trim((string) ($d['uraian'] ?? '')) ?: 'Langganan Sistem Informasi Klinik MediSafe'; // periode tercetak di baris bawahnya
   $status = in_array($d['status'] ?? '', ['draft', 'terbit'], true) ? $d['status'] : 'draft';
   $catatan = mb_substr((string) ($d['catatan'] ?? ''), 0, 500);
   $idc = (int) $d['id_customer'];
   $idClinic = (int) $kl['id_clinic'];
   for ($coba = 0; $coba < 3; $coba++) {
      $nomor = tgNomorBaru($k, $tanggal);
      $st = $k->prepare("INSERT INTO tagihan_langganan (nomor, id_customer, id_clinic, periode_mulai, periode_akhir, uraian, jumlah, diskon, ppn_persen, ppn, total,
         tanggal, jatuh_tempo, status, sumber, catatan, dibuat_oleh) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
      $st->bind_param('siisssdddddssssss', $nomor, $idc, $idClinic, $d['periode_mulai'], $d['periode_akhir'], $uraian, $jumlah, $diskon, $ppnP,
         $h['ppn'], $h['total'], $tanggal, $jt, $status, $sumber, $catatan, $oleh);
      $ok = $st->execute();
      $err = $st->errno;
      $id = (int) $st->insert_id;
      $st->close();
      if ($ok) return $id;
      if ($err !== 1062) throw new RuntimeException('Gagal menyimpan tagihan: ' . $k->error);
   }
   throw new RuntimeException('Nomor tagihan bentrok, coba lagi');
}

/** Lama kontrak (bulan) dari tanggal mulai-akhir; bawaan 12. */
function tgBulanKontrak(?string $mulai, ?string $akhir): int
{
   if (!$mulai || !$akhir || str_starts_with($mulai, '0000') || $akhir <= $mulai) return 12;
   $a = new DateTime($mulai);
   $b = (new DateTime($akhir))->modify('+1 day');
   $d = $a->diff($b);
   $bln = $d->y * 12 + $d->m + ($d->d >= 15 ? 1 : 0);
   return max(1, min(60, $bln));
}

/**
 * Tagihan otomatis periode berikutnya untuk klinik yang kontraknya akan berakhir (dipanggil cron pengingat).
 * Mengembalikan id tagihan baru atau null.
 */
function tgOtomatisPeriodeBerikut(mysqli $k, int $idc, string $oleh = 'cron'): ?int
{
   $s = kkSetting($k);
   if (!in_array($s['tagihan_otomatis'], ['draft', 'terbit'], true)) return null;
   $kl = tgKlinik($k, $idc);
   if (!$kl || (float) $kl['contract_amount'] <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $kl['contract_end']) || str_starts_with((string) $kl['contract_end'], '0000')) return null;
   $bulan = tgBulanKontrak($kl['contract_start'], $kl['contract_end']);
   $mulai = date('Y-m-d', strtotime($kl['contract_end'] . ' +1 day'));
   $akhir = date('Y-m-d', strtotime($mulai . " +$bulan months -1 day"));
   if (tgBeririsan($k, $idc, $mulai, $akhir)) return null;
   $jt = min(date('Y-m-d', strtotime('+' . max(0, (int) $s['tagihan_jatuh_tempo']) . ' days')), $kl['contract_end']);
   if ($jt < date('Y-m-d')) $jt = date('Y-m-d');
   return tgBuat($k, ['id_customer' => $idc, 'periode_mulai' => $mulai, 'periode_akhir' => $akhir, 'jumlah' => (float) $kl['contract_amount'],
      'jatuh_tempo' => $jt, 'status' => $s['tagihan_otomatis'], 'catatan' => 'Dibuat otomatis menjelang akhir kontrak ' . tgTanggal($kl['contract_end'])], 'otomatis', $oleh);
}

/**
 * Dipanggil setelah Data Faskes disimpan: bila tanggal akhir kontrak bertambah, buat tagihan untuk periode tambahan.
 * $lama/$baru = snapshot fkSnapshot() (kunci 'faskes.contract_end' dst.).
 */
function tgDariPerpanjangan(mysqli $k, array $lama, array $baru, string $oleh): ?int
{
   try {
      $s = kkSetting($k);
      if (!in_array($s['tagihan_otomatis'], ['draft', 'terbit'], true)) return null;
      $tgl = fn($v) => preg_match('/^\d{4}-\d{2}-\d{2}/', (string) $v) && !str_starts_with((string) $v, '0000') ? substr((string) $v, 0, 10) : '';
      $akhirLama = $tgl($lama['faskes.contract_end'] ?? '');
      $akhirBaru = $tgl($baru['faskes.contract_end'] ?? '');
      $mulaiBaru = $tgl($baru['faskes.contract_start'] ?? '');
      $nilai = (float) ($baru['faskes.contract_amount'] ?? 0);
      $idc = (int) ($baru['clinic.id_customer'] ?? 0);
      if ($idc <= 0 || $akhirBaru === '' || $nilai <= 0 || ($akhirLama !== '' && $akhirBaru <= $akhirLama)) return null;
      $mulai = $akhirLama !== '' ? date('Y-m-d', strtotime($akhirLama . ' +1 day')) : ($mulaiBaru ?: date('Y-m-d'));
      if ($mulaiBaru !== '' && $mulaiBaru > $mulai && $mulaiBaru <= $akhirBaru) $mulai = $mulaiBaru;
      if ($mulai > $akhirBaru || tgBeririsan($k, $idc, $mulai, $akhirBaru)) return null;
      return tgBuat($k, ['id_customer' => $idc, 'periode_mulai' => $mulai, 'periode_akhir' => $akhirBaru, 'jumlah' => $nilai,
         'status' => $s['tagihan_otomatis'], 'catatan' => 'Dibuat otomatis dari perpanjangan kontrak' . ($akhirLama ? ' (' . tgTanggal($akhirLama) . ' → ' . tgTanggal($akhirBaru) . ')' : '')], 'perpanjangan', $oleh);
   } catch (Throwable $e) {
      error_log('[tagihan] perpanjangan: ' . $e->getMessage());
      return null;
   }
}

/** Tagihan terbit yang belum lunas untuk klinik (paling awal jatuh tempo). */
function tgTerbuka(mysqli $k, int $idc): ?array
{
   tgSiapkan($k);
   $r = kkBaris($k, "SELECT * FROM tagihan_langganan WHERE id_customer = ? AND status = 'terbit' ORDER BY jatuh_tempo, id LIMIT 1", 'i', [$idc]);
   return $r[0] ?? null;
}

/** Tandai lunas + catat di ms_faskes_payment. */
function tgLunas(mysqli $k, int $id, string $tanggal, string $metode, string $catatan, string $oleh): array
{
   $t = tgAda($k, $id);
   if (!$t) throw new InvalidArgumentException('Tagihan tidak ditemukan');
   if ($t['status'] !== 'terbit') throw new InvalidArgumentException('Hanya tagihan berstatus terbit yang bisa ditandai lunas');
   $idPay = null;
   $k->begin_transaction();
   try {
      if (kkAdaTabel($k, 'ms_faskes_payment')) {
         $order = (string) $t['id_clinic'];
         $nominal = (int) round((float) $t['total']);
         $ket = mb_substr('Pelunasan ' . $t['nomor'] . ($catatan !== '' ? ' — ' . $catatan : ''), 0, 255);
         $st = $k->prepare("INSERT INTO ms_faskes_payment (invoice_number, order_number, payment_date, payment_method, payment_amount, payment_note) VALUES (?, ?, ?, ?, ?, ?)");
         $st->bind_param('ssssis', $t['nomor'], $order, $tanggal, $metode, $nominal, $ket);
         if (!$st->execute()) throw new RuntimeException('Gagal mencatat pembayaran: ' . $st->error);
         $idPay = (int) $st->insert_id;
         $st->close();
      }
      $catatanBaru = mb_substr(trim(trim((string) $t['catatan']) . ($catatan !== '' ? "\nBayar: " . $catatan : '')), 0, 500);
      $st = $k->prepare("UPDATE tagihan_langganan SET status = 'lunas', tanggal_lunas = ?, metode_bayar = ?, id_payment = ?, catatan = ? WHERE id = ? AND status = 'terbit'");
      $st->bind_param('ssisi', $tanggal, $metode, $idPay, $catatanBaru, $id);
      $st->execute();
      if ($st->affected_rows !== 1) throw new RuntimeException('Status tagihan berubah, muat ulang halaman');
      $st->close();
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   return tgAda($k, $id);
}

/* ===================== tampilan ===================== */

function tgTanggal(?string $t): string
{
   if (!$t || str_starts_with($t, '0000')) return '-';
   $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
   $x = strtotime($t);
   return date('j', $x) . ' ' . $b[(int) date('n', $x)] . ' ' . date('Y', $x);
}

function tgRupiah($n): string
{
   return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

function tgTerbilang(int $n): string
{
   $s = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
   if ($n < 12) return $s[$n];
   if ($n < 20) return tgTerbilang($n - 10) . ' belas';
   if ($n < 100) return tgTerbilang(intdiv($n, 10)) . ' puluh ' . tgTerbilang($n % 10);
   if ($n < 200) return 'seratus ' . tgTerbilang($n - 100);
   if ($n < 1000) return tgTerbilang(intdiv($n, 100)) . ' ratus ' . tgTerbilang($n % 100);
   if ($n < 2000) return 'seribu ' . tgTerbilang($n - 1000);
   if ($n < 1000000) return tgTerbilang(intdiv($n, 1000)) . ' ribu ' . tgTerbilang($n % 1000);
   if ($n < 1000000000) return tgTerbilang(intdiv($n, 1000000)) . ' juta ' . tgTerbilang($n % 1000000);
   return tgTerbilang(intdiv($n, 1000000000)) . ' miliar ' . tgTerbilang($n % 1000000000);
}

/** Variabel template pesan untuk tagihan. */
function tgVariabel(array $t, array $s): array
{
   return [
      '{invoice}' => $t['nomor'],
      '{total_tagihan}' => tgRupiah($t['total']),
      '{jatuh_tempo}' => tgTanggal($t['jatuh_tempo']),
      '{periode}' => tgTanggal($t['periode_mulai']) . ' s.d. ' . tgTanggal($t['periode_akhir']),
      '{rekening}' => trim($s['tagihan_rekening']),
   ];
}

/** HTML invoice (dipakai halaman cetak & PDF). */
function tgHtml(array $t, array $kl, array $s, bool $untukPdf = false): string
{
   $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
   $logo = '';
   $f = __DIR__ . '/../assets/images/logos/medisafe_logo.png';
   if (is_file($f)) $logo = '<img src="data:image/png;base64,' . base64_encode((string) file_get_contents($f)) . '" style="height:42px">';
   $cap = ['draft' => ['DRAFT', '#64748b'], 'terbit' => ['BELUM DIBAYAR', '#dc2626'], 'lunas' => ['LUNAS', '#16a34a'], 'batal' => ['DIBATALKAN', '#64748b']][$t['status']] ?? ['', '#000'];
   $alamatKlinik = trim(implode(', ', array_filter([$kl['faskes_address'] ?? '', $kl['faskes_city'] ?? '', $kl['faskes_prov'] ?? ''])));
   $dasar = max(0, (float) $t['jumlah'] - (float) $t['diskon']);
   $baris = '<tr><td style="padding:10px 8px;border-bottom:1px solid #e5e7eb">' . $e($t['uraian'])
      . '<div style="color:#6b7280;font-size:9pt;margin-top:2px">Periode ' . $e(tgTanggal($t['periode_mulai'])) . ' s.d. ' . $e(tgTanggal($t['periode_akhir'])) . '</div></td>'
      . '<td style="padding:10px 8px;border-bottom:1px solid #e5e7eb;text-align:right;white-space:nowrap">' . tgRupiah($t['jumlah']) . '</td></tr>';
   $rinci = '';
   if ((float) $t['diskon'] > 0) $rinci .= '<tr><td style="padding:4px 8px;text-align:right">Diskon</td><td style="padding:4px 8px;text-align:right">- ' . tgRupiah($t['diskon']) . '</td></tr>';
   if ((float) $t['ppn_persen'] > 0) $rinci .= '<tr><td style="padding:4px 8px;text-align:right">Dasar pengenaan pajak</td><td style="padding:4px 8px;text-align:right">' . tgRupiah($dasar) . '</td></tr>'
      . '<tr><td style="padding:4px 8px;text-align:right">PPN ' . rtrim(rtrim(number_format((float) $t['ppn_persen'], 2, ',', '.'), '0'), ',') . '%</td><td style="padding:4px 8px;text-align:right">' . tgRupiah($t['ppn']) . '</td></tr>';
   $terbilang = ucfirst(trim(preg_replace('/\s+/', ' ', tgTerbilang((int) round((float) $t['total']))))) . ' rupiah';
   $lunas = $t['status'] === 'lunas' ? '<div style="margin-top:10px;color:#16a34a;font-weight:bold">Lunas pada ' . $e(tgTanggal($t['tanggal_lunas'])) . ($t['metode_bayar'] ? ' via ' . $e($t['metode_bayar']) : '') . '</div>' : '';
   $font = $untukPdf ? "'DejaVu Sans', sans-serif" : "'Segoe UI', Arial, sans-serif";
   return '<!doctype html><html lang="id"><head><meta charset="utf-8"><title>' . $e($t['nomor']) . '</title><style>
      @page { size: A4; margin: 16mm 16mm; }
      body { font-family: ' . $font . '; font-size: 10pt; color: #1f2937; margin: 0; }
      table { border-collapse: collapse; width: 100%; }
      .lbl { color: #6b7280; font-size: 8.5pt; text-transform: uppercase; letter-spacing: .5px; }
   </style></head><body>
   <table><tr>
      <td style="vertical-align:top">' . $logo . '<div style="font-weight:bold;font-size:12pt;margin-top:6px">' . $e($s['tagihan_penerbit']) . '</div>
         <div style="color:#4b5563;font-size:9pt;white-space:pre-line">' . $e($s['tagihan_alamat']) . '</div>'
      . ($s['tagihan_npwp'] !== '' ? '<div style="color:#4b5563;font-size:9pt">NPWP: ' . $e($s['tagihan_npwp']) . '</div>' : '') . '</td>
      <td style="vertical-align:top;text-align:right">
         <div style="font-size:20pt;font-weight:bold;color:#4f46e5;letter-spacing:1px">INVOICE</div>
         <div style="font-weight:bold">' . $e($t['nomor']) . '</div>
         <div style="display:inline-block;margin-top:6px;padding:3px 10px;border:2px solid ' . $cap[1] . ';color:' . $cap[1] . ';font-weight:bold;font-size:9pt;border-radius:4px">' . $cap[0] . '</div>
      </td></tr></table>
   <table style="margin-top:22px"><tr>
      <td style="vertical-align:top;width:55%"><div class="lbl">Ditagihkan kepada</div>
         <div style="font-weight:bold;font-size:11pt;margin-top:3px">' . $e($kl['clinic_name'] ?? $t['clinic_name'] ?? '') . '</div>'
      . ($alamatKlinik !== '' ? '<div style="color:#4b5563">' . $e($alamatKlinik) . '</div>' : '')
      . (!empty($kl['pic_name']) ? '<div style="color:#4b5563">Up. ' . $e($kl['pic_name']) . '</div>' : '')
      . (!empty($kl['contract_number']) ? '<div style="color:#4b5563">No. kontrak: ' . $e($kl['contract_number']) . '</div>' : '') . '</td>
      <td style="vertical-align:top">
         <table><tr><td class="lbl" style="padding:2px 0">Tanggal</td><td style="text-align:right">' . $e(tgTanggal($t['tanggal'])) . '</td></tr>
         <tr><td class="lbl" style="padding:2px 0">Jatuh tempo</td><td style="text-align:right;font-weight:bold">' . $e(tgTanggal($t['jatuh_tempo'])) . '</td></tr></table>
      </td></tr></table>
   <table style="margin-top:22px"><thead><tr style="background:#eef2ff">
      <th style="padding:8px;text-align:left">Uraian</th><th style="padding:8px;text-align:right;width:28%">Jumlah</th></tr></thead>
      <tbody>' . $baris . '</tbody></table>
   <table style="margin-top:6px"><tr><td style="width:45%"></td><td><table>' . $rinci . '
      <tr><td style="padding:8px;text-align:right;font-weight:bold;font-size:12pt;border-top:2px solid #1f2937">Total</td>
      <td style="padding:8px;text-align:right;font-weight:bold;font-size:12pt;border-top:2px solid #1f2937;white-space:nowrap">' . tgRupiah($t['total']) . '</td></tr></table></td></tr></table>
   <div style="margin-top:4px;font-style:italic;color:#4b5563">Terbilang: ' . $e($terbilang) . '</div>' . $lunas . '
   <table style="margin-top:26px"><tr>
      <td style="vertical-align:top;width:60%">' . ($s['tagihan_rekening'] !== '' ? '<div class="lbl">Pembayaran ke</div><div style="white-space:pre-line;margin-top:3px">' . $e($s['tagihan_rekening']) . '</div>' : '')
      . ($s['tagihan_catatan'] !== '' ? '<div style="margin-top:10px;color:#4b5563;font-size:9pt;white-space:pre-line">' . $e($s['tagihan_catatan']) . '</div>' : '') . '</td>
      <td style="vertical-align:top;text-align:center"><div style="color:#4b5563">Hormat kami,</div><div style="height:60px"></div>
         <div style="font-weight:bold">' . $e($s['tagihan_penerbit']) . '</div></td></tr></table>
   <div style="margin-top:30px;color:#9ca3af;font-size:8pt;text-align:center">Dokumen ini dibuat oleh sistem MediSafe.</div>
   </body></html>';
}

/** PDF invoice (bytes) via dompdf; null bila gagal. */
function tgPdf(array $t, array $kl, array $s): ?string
{
   try {
      require_once __DIR__ . '/../vendor/autoload.php';
      $opt = new \Dompdf\Options();
      $opt->set('isHtml5ParserEnabled', true);
      $opt->set('isRemoteEnabled', false);
      $opt->set('defaultFont', 'DejaVu Sans');
      $opt->set('tempDir', sys_get_temp_dir());
      $dom = new \Dompdf\Dompdf($opt);
      $dom->loadHtml(tgHtml($t, $kl, $s, true));
      $dom->setPaper('A4', 'portrait');
      $dom->render();
      return $dom->output();
   } catch (Throwable $e) {
      error_log('[tagihan] pdf: ' . $e->getMessage());
      return null;
   }
}

function tgNamaBerkas(array $t): string
{
   return str_replace('/', '-', $t['nomor']) . '.pdf';
}
