<?php
/**
 * Isi laporan HRD (rekap, rincian absensi, cuti, lembur, jadwal, pegawai, gaji) dan penulis PDF/Excel-nya.
 * Dipakai controller/hrd/laporan.php untuk web dan aplikasi mobile, jadi angkanya selalu sama di keduanya.
 *
 * Setiap pembuat laporan mengembalikan:
 *   judul, periode, berkas, kolom [[label, lebar relatif, rata l|c|r, tipe teks|angka|jam|rp]], baris [[nilai...]],
 *   total (baris atau null), ringkas [[label, nilai]], catatan, warna (indeks baris => kelas css), tegak (true = potret)
 */
require_once __DIR__ . '/hrd.php';

const HL_BULAN = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HL_HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
const HL_STATUS = ['diajukan' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dibatalkan' => 'Dibatalkan'];
/** Batas baris PDF (terukur: 500 baris ±200 MB, 1000 baris ±500 MB memori); di atas ini pengguna diarahkan ke Excel */
const HL_PDF_MAKS = 700;

function hlBulan(string $b): string
{
   return HL_BULAN[(int) substr($b, 5, 2)] . ' ' . substr($b, 0, 4);
}
function hlTgl(?string $t, bool $hari = false): string
{
   if (!$t) return '-';
   $w = strtotime(substr($t, 0, 10));
   return ($hari ? HL_HARI[(int) date('w', $w)] . ', ' : '') . (int) date('j', $w) . ' ' . mb_substr(HL_BULAN[(int) date('n', $w)], 0, 3) . ' ' . date('Y', $w);
}
function hlRentang(string $a, string $b): string
{
   return $a === $b ? hlTgl($a) : hlTgl($a) . ' s/d ' . hlTgl($b);
}
/** jam absen; "(+1)" bila jatuh di hari setelah tanggal absensinya */
function hlJam(?string $j, ?string $tanggal = null): string
{
   if (!$j) return '-';
   return substr($j, 11, 5) . ($tanggal && substr($j, 0, 10) > $tanggal ? ' (+1)' : '');
}
function hlOrang(array $p): string
{
   return implode(', ', array_filter([$p['jabatan'] ?? '', $p['unit'] ?? '']));
}
function hlJumlah(array $rows, string $k): int
{
   return array_sum(array_map(fn($r) => (int) ($r[$k] ?? 0), $rows));
}

function hlRekap(mysqli $db, int $idc, string $bulan, ?int $idPegawai): array
{
   $r = hrdRekap($db, $idc, $bulan, $idPegawai);
   $angka = ['jadwal', 'hadir', 'telat_kali', 'telat_menit', 'izin', 'sakit', 'cuti', 'alpa', 'lupa_pulang', 'menit_kerja', 'lembur_menit'];
   $baris = [];
   foreach ($r as $i => $p) $baris[] = array_merge([$i + 1, $p['nama'] . ((int) $p['aktif'] ? '' : ' (nonaktif)'), $p['nip'], hlOrang($p)], array_map(fn($k) => (int) $p[$k], $angka));
   return [
      'judul' => 'Rekap Absensi Bulanan', 'periode' => hlBulan($bulan), 'berkas' => "rekap-absensi-$bulan",
      'kolom' => [['No', 3, 'c', 'angka'], ['Nama', 16, 'l', 'teks'], ['NIP', 9, 'l', 'teks'], ['Jabatan', 13, 'l', 'teks'], ['Jadwal', 5, 'c', 'angka'], ['Hadir', 5, 'c', 'angka'], ['Telat (kali)', 5, 'c', 'angka'],
         ['Telat (menit)', 6, 'c', 'angka'], ['Izin', 4, 'c', 'angka'], ['Sakit', 4, 'c', 'angka'], ['Cuti', 4, 'c', 'angka'], ['Alpa', 4, 'c', 'angka'], ['Lupa pulang', 6, 'c', 'angka'], ['Jam kerja', 8, 'r', 'jam'], ['Lembur', 7, 'r', 'jam']],
      'baris' => $baris,
      'total' => array_merge(['', 'Total', '', ''], array_map(fn($k) => hlJumlah($r, $k), $angka)),
      'ringkas' => [],
      'catatan' => 'Alpa adalah hari berjadwal yang sudah lewat tanpa absensi dan tanpa cuti yang disetujui. Lupa pulang adalah hari hadir tanpa absen pulang; jam kerjanya belum terhitung. Lembur dihitung dari pengajuan yang disetujui.',
   ];
}

function hlRincian(mysqli $db, int $idc, string $dari, string $sampai, ?array $pegawai): array
{
   $r = hrdRincian($db, $idc, $dari, $sampai, $pegawai ? (int) $pegawai['id'] : null);
   $baris = $warna = [];
   foreach ($r as $i => $x) {
      if ($x['kunci'] === 'alpa') $warna[$i] = 'merah';
      elseif ($x['telat_menit'] > 0 || str_starts_with($x['keterangan'], 'Belum absen pulang')) $warna[$i] = 'kuning';
      $isi = [hlTgl($x['tanggal'], true), $x['nama'], $x['shift'] ?: '-', $x['status'], hlJam($x['jam_masuk']), hlJam($x['jam_pulang'], $x['tanggal']), $x['telat_menit'], $x['menit_kerja'], $x['lembur_menit'], $x['lokasi'], $x['keterangan']];
      if ($pegawai) array_splice($isi, 1, 1);
      $baris[] = $isi;
   }
   $kolom = [['Tanggal', 11, 'l', 'teks'], ['Nama', 15, 'l', 'teks'], ['Shift', 7, 'l', 'teks'], ['Status', 8, 'l', 'teks'], ['Masuk', 6, 'c', 'teks'], ['Pulang', 7, 'c', 'teks'], ['Telat (menit)', 5, 'c', 'angka'], ['Jam kerja', 7, 'r', 'jam'], ['Lembur', 6, 'r', 'jam'], ['Lokasi', 10, 'l', 'teks'], ['Keterangan', 18, 'l', 'teks']];
   if ($pegawai) array_splice($kolom, 1, 1);
   $n = fn(string $k) => count(array_filter($r, fn($x) => $x['kunci'] === $k));
   $total = ['Total', '', '', '', '', '', hlJumlah($r, 'telat_menit'), hlJumlah($r, 'menit_kerja'), hlJumlah($r, 'lembur_menit'), '', ''];
   if ($pegawai) array_splice($total, 1, 1);
   return [
      'judul' => 'Rincian Absensi' . ($pegawai ? '' : ' Pegawai'), 'periode' => hlRentang($dari, $sampai),
      'sub' => $pegawai ? implode(' · ', array_filter([$pegawai['nama'], $pegawai['nip'] ? 'NIP ' . $pegawai['nip'] : '', hlOrang($pegawai)])) : '',
      'berkas' => 'rincian-absensi-' . ($pegawai ? trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($pegawai['nama'])), '-') . '-' : '') . "$dari-sd-$sampai",
      'kolom' => $kolom, 'baris' => $baris, 'warna' => $warna, 'total' => $total,
      'ringkas' => [['Hadir', $n('hadir')], ['Terlambat', count(array_filter($r, fn($x) => $x['telat_menit'] > 0))], ['Izin', $n('izin')], ['Sakit', $n('sakit')], ['Cuti', $n('cuti')], ['Alpa', $n('alpa')]],
      'catatan' => '(+1) berarti pulang keesokan harinya. Lokasi dihitung dari titik GPS saat absen lewat aplikasi mobile.',
   ];
}

function hlCuti(mysqli $db, int $idc, string $dari, string $sampai, ?int $idPegawai): array
{
   $r = hrdQ($db, "SELECT c.*, p.nama, p.jabatan, p.unit FROM hrd_cuti c JOIN hrd_pegawai p ON p.id = c.id_pegawai
      WHERE c.id_customer = ? AND c.tgl_mulai <= ? AND c.tgl_selesai >= ?" . ($idPegawai ? ' AND c.id_pegawai = ' . $idPegawai : '') . " ORDER BY c.tgl_mulai, p.nama", 'iss', [$idc, $sampai, $dari]);
   $baris = [];
   foreach ($r as $i => $c) $baris[] = [$i + 1, $c['nama'], hlOrang($c), HRD_JENIS_CUTI[$c['jenis']] ?? $c['jenis'], hlRentang($c['tgl_mulai'], $c['tgl_selesai']), (int) $c['hari'], (string) $c['alasan'], HL_STATUS[$c['status']] ?? $c['status'], (string) $c['diputuskan_oleh'], (string) $c['catatan']];
   $setuju = array_filter($r, fn($c) => $c['status'] === 'disetujui');
   return [
      'judul' => 'Laporan Cuti dan Izin', 'periode' => hlRentang($dari, $sampai), 'berkas' => "cuti-izin-$dari-sd-$sampai",
      'kolom' => [['No', 3, 'c', 'angka'], ['Nama', 14, 'l', 'teks'], ['Jabatan', 11, 'l', 'teks'], ['Jenis', 9, 'l', 'teks'], ['Tanggal', 16, 'l', 'teks'], ['Hari', 4, 'c', 'angka'], ['Alasan', 17, 'l', 'teks'], ['Status', 8, 'l', 'teks'], ['Diputuskan oleh', 9, 'l', 'teks'], ['Catatan', 10, 'l', 'teks']],
      'baris' => $baris, 'total' => null,
      'ringkas' => [['Pengajuan', count($r)], ['Disetujui', count($setuju)], ['Hari disetujui', hlJumlah($setuju, 'hari')], ['Menunggu', count(array_filter($r, fn($c) => $c['status'] === 'diajukan'))]],
      'catatan' => 'Jumlah hari dihitung per hari kalender untuk seluruh pengajuan, termasuk hari di luar periode laporan.',
   ];
}

function hlLembur(mysqli $db, int $idc, string $dari, string $sampai, ?int $idPegawai): array
{
   $r = hrdQ($db, "SELECT g.*, p.nama, p.jabatan, p.unit FROM hrd_pengajuan g JOIN hrd_pegawai p ON p.id = g.id_pegawai
      WHERE g.id_customer = ? AND g.jenis = 'lembur' AND g.tanggal BETWEEN ? AND ?" . ($idPegawai ? ' AND g.id_pegawai = ' . $idPegawai : '') . " ORDER BY g.tanggal, p.nama", 'iss', [$idc, $dari, $sampai]);
   $baris = [];
   foreach ($r as $i => $c) $baris[] = [$i + 1, hlTgl($c['tanggal'], true), $c['nama'], hlOrang($c), hlJam($c['jam_mulai']), hlJam($c['jam_selesai'], $c['tanggal']), (int) $c['menit'], (string) $c['alasan'], HL_STATUS[$c['status']] ?? $c['status'], (string) $c['diputuskan_oleh']];
   $setuju = array_filter($r, fn($c) => $c['status'] === 'disetujui');
   return [
      'judul' => 'Laporan Lembur', 'periode' => hlRentang($dari, $sampai), 'berkas' => "lembur-$dari-sd-$sampai",
      'kolom' => [['No', 3, 'c', 'angka'], ['Tanggal', 12, 'l', 'teks'], ['Nama', 16, 'l', 'teks'], ['Jabatan', 13, 'l', 'teks'], ['Mulai', 6, 'c', 'teks'], ['Selesai', 8, 'c', 'teks'], ['Lama', 7, 'r', 'jam'], ['Pekerjaan', 20, 'l', 'teks'], ['Status', 9, 'l', 'teks'], ['Diputuskan oleh', 10, 'l', 'teks']],
      'baris' => $baris, 'total' => null,
      'ringkas' => [['Pengajuan', count($r)], ['Disetujui', count($setuju)], ['Lama disetujui', hrdDurasi(hlJumlah($setuju, 'menit'))]], 'catatan' => '',
   ];
}

function hlJadwal(mysqli $db, int $idc, string $bulan): array
{
   $akhir = date('Y-m-t', strtotime("$bulan-01"));
   $hari = (int) substr($akhir, 8);
   $peta = $cuti = [];
   foreach (hrdQ($db, "SELECT j.id_pegawai, j.tanggal, s.kode FROM hrd_jadwal j LEFT JOIN hrd_shift s ON s.id = j.id_shift WHERE j.id_customer = ? AND j.tanggal BETWEEN ? AND ?", 'iss', [$idc, "$bulan-01", $akhir]) as $j) $peta[$j['id_pegawai']][(int) substr($j['tanggal'], 8)] = $j['kode'] ?? 'L';
   foreach (hrdQ($db, "SELECT id_pegawai, jenis, tgl_mulai, tgl_selesai FROM hrd_cuti WHERE id_customer = ? AND status = 'disetujui' AND tgl_mulai <= ? AND tgl_selesai >= ?", 'iss', [$idc, $akhir, "$bulan-01"]) as $c) {
      for ($t = max("$bulan-01", $c['tgl_mulai']); $t <= min($akhir, $c['tgl_selesai']); $t = date('Y-m-d', strtotime($t . ' +1 day'))) $cuti[$c['id_pegawai']][(int) substr($t, 8)] = ['izin' => 'I', 'sakit' => 'S'][$c['jenis']] ?? 'C';
   }
   $kolom = [['Nama', 24, 'l', 'teks']];
   for ($d = 1; $d <= $hari; $d++) $kolom[] = [HL_HARI[(int) date('w', strtotime(sprintf('%s-%02d', $bulan, $d)))] . ' ' . $d, 4, 'c', 'teks'];
   $baris = [];
   foreach (hrdQ($db, "SELECT id, nama FROM hrd_pegawai WHERE id_customer = ? AND aktif = 1 ORDER BY unit, nama", 'i', [$idc]) as $p) {
      $b = [$p['nama']];
      // cuti yang disetujui menang atas shift: pegawai tidak masuk pada hari itu
      for ($d = 1; $d <= $hari; $d++) $b[] = isset($cuti[$p['id']][$d]) ? '(' . $cuti[$p['id']][$d] . ')' : ($peta[$p['id']][$d] ?? '');
      $baris[] = $b;
   }
   $shift = array_map(fn($s) => $s['kode'] . ' = ' . $s['nama'] . ' ' . substr($s['jam_masuk'], 0, 5) . '–' . substr($s['jam_pulang'], 0, 5),
      hrdQ($db, "SELECT kode, nama, jam_masuk, jam_pulang FROM hrd_shift WHERE id_customer = ? ORDER BY aktif DESC, jam_masuk", 'i', [$idc]));
   return ['judul' => 'Jadwal Shift Pegawai', 'periode' => hlBulan($bulan), 'berkas' => "jadwal-shift-$bulan", 'kolom' => $kolom, 'baris' => $baris, 'total' => null, 'ringkas' => [], 'kecil' => true,
      'catatan' => implode(', ', array_merge($shift, ['L = Libur', '(C) = Cuti', '(I) = Izin', '(S) = Sakit'])) . '.'];
}

/** Daftar pegawai. NIK, alamat, dan gaji sengaja tidak ikut supaya aman dibagikan. */
function hlPegawai(mysqli $db, int $idc): array
{
   $h = date('Y-m-d');
   $r = hrdQ($db, "SELECT * FROM hrd_pegawai WHERE id_customer = ? ORDER BY aktif DESC, nama", 'i', [$idc]);
   $dok = fn($no, $t) => trim((string) $no) === '' ? '-' : $no . ($t ? ' (s/d ' . hlTgl($t) . ($t < $h ? ', lewat' : '') . ')' : '');
   $baris = $warna = [];
   foreach ($r as $i => $p) {
      if (((string) $p['str_berlaku'] !== '' && $p['str_berlaku'] < $h) || ((string) $p['sip_berlaku'] !== '' && $p['sip_berlaku'] < $h)) $warna[$i] = 'kuning';
      $baris[] = [$i + 1, $p['nama'], (string) $p['nip'], (string) $p['jabatan'], (string) $p['unit'], HRD_STATUS_KERJA[$p['status_kerja']] ?? $p['status_kerja'], hlTgl($p['tgl_masuk']), (string) $p['telp'], $dok($p['no_str'], $p['str_berlaku']), $dok($p['no_sip'], $p['sip_berlaku']), (int) $p['aktif'] ? 'Aktif' : 'Nonaktif'];
   }
   $aktif = count(array_filter($r, fn($p) => (int) $p['aktif']));
   return ['judul' => 'Daftar Pegawai', 'periode' => 'Per ' . hlTgl($h), 'berkas' => "daftar-pegawai-$h",
      'kolom' => [['No', 3, 'c', 'angka'], ['Nama', 14, 'l', 'teks'], ['NIP', 8, 'l', 'teks'], ['Jabatan', 10, 'l', 'teks'], ['Unit', 8, 'l', 'teks'], ['Status kerja', 7, 'l', 'teks'], ['Tanggal masuk', 9, 'l', 'teks'], ['No. HP', 9, 'l', 'teks'], ['STR', 13, 'l', 'teks'], ['SIP', 13, 'l', 'teks'], ['Aktif', 6, 'l', 'teks']],
      'baris' => $baris, 'warna' => $warna, 'total' => null, 'ringkas' => [['Pegawai aktif', $aktif], ['Nonaktif', count($r) - $aktif]], 'catatan' => ''];
}

function hlGaji(mysqli $db, int $idc, int $idGaji): ?array
{
   $g = hrdSatu($db, "SELECT * FROM hrd_gaji WHERE id = ? AND id_customer = ?", 'ii', [$idGaji, $idc]);
   if (!$g) return null;
   $r = hrdQ($db, "SELECT * FROM hrd_gaji_detail WHERE id_gaji = ? AND id_customer = ? ORDER BY nama", 'ii', [$idGaji, $idc]);
   $baris = [];
   foreach ($r as $i => $d) {
      $h = json_decode((string) $d['kehadiran'], true) ?: [];
      $baris[] = [$i + 1, $d['nama'], (string) $d['jabatan'], (int) ($h['hadir'] ?? 0), (int) ($h['alpa'] ?? 0), (int) ($h['lembur_menit'] ?? 0), (int) $d['gaji_pokok'], (int) $d['total_tunjangan'], (int) $d['total_potongan'], (int) $d['gaji_bersih'], trim($d['bank'] . ' ' . $d['no_rekening'])];
   }
   $draft = $g['status'] !== 'final';
   return ['judul' => 'Rekap Penggajian' . ($draft ? ' (DRAFT)' : ''), 'periode' => hlBulan($g['periode']), 'berkas' => 'gaji-' . $g['periode'] . ($draft ? '-draft' : ''),
      'kolom' => [['No', 3, 'c', 'angka'], ['Nama', 15, 'l', 'teks'], ['Jabatan', 12, 'l', 'teks'], ['Hadir', 5, 'c', 'angka'], ['Alpa', 5, 'c', 'angka'], ['Lembur', 7, 'r', 'jam'], ['Gaji pokok', 11, 'r', 'rp'], ['Tunjangan', 11, 'r', 'rp'], ['Potongan', 11, 'r', 'rp'], ['Gaji bersih', 11, 'r', 'rp'], ['Rekening', 14, 'l', 'teks']],
      'baris' => $baris,
      'total' => ['', 'Total', '', '', '', '', hlJumlah($r, 'gaji_pokok'), hlJumlah($r, 'total_tunjangan'), hlJumlah($r, 'total_potongan'), hlJumlah($r, 'gaji_bersih'), ''],
      'ringkas' => [], 'catatan' => $draft ? 'Angka masih draft dan bisa berubah sebelum difinalkan.' : 'Difinalkan oleh ' . $g['final_oleh'] . ' pada ' . hlTgl($g['final_at']) . '.'];
}

// ==================== penulis ====================
/** nama, alamat, telepon, dan logo klinik (data URI; null bila tidak ada) */
function hlKlinik(mysqli $db, int $idc): array
{
   $k = hrdSatu($db, "SELECT * FROM setting_clinic LEFT JOIN ms_faskes ON ms_faskes.id_clinic = setting_clinic.id WHERE setting_clinic.id_customer = ? LIMIT 1", 'i', [$idc]) ?? [];
   $f = __DIR__ . '/../uploads/' . basename((string) ($k['image_clinic'] ?? ''));
   $logo = null;
   if (!empty($k['image_clinic']) && is_file($f) && filesize($f) < 2000000 && ($i = @getimagesize($f)) && in_array($i['mime'], ['image/png', 'image/jpeg'], true)) $logo = 'data:' . $i['mime'] . ';base64,' . base64_encode((string) file_get_contents($f));
   return ['nama' => (string) ($k['clinic_name'] ?? 'Klinik'), 'alamat' => trim(($k['faskes_address'] ?? '') . (!empty($k['faskes_city']) ? ', ' . $k['faskes_city'] : ''), ', '), 'telp' => (string) ($k['pic_phone'] ?? ''), 'logo' => $logo];
}

function hlSel($v, string $tipe): string
{
   if ($v === '' || $v === null) return '';
   if ($tipe === 'jam') return (int) $v ? intdiv((int) $v, 60) . 'j ' . str_pad((string) ((int) $v % 60), 2, '0', STR_PAD_LEFT) . 'm' : '-';
   if ($tipe === 'rp') return number_format((float) $v, 0, ',', '.');
   if ($tipe === 'angka') return number_format((float) $v, 0, ',', '.');
   return (string) $v;
}

function hlHtml(array $l, array $k, string $oleh): string
{
   $e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
   $jml = array_sum(array_column($l['kolom'], 1));
   $kecil = !empty($l['kecil']);
   $h = '<html><head><meta charset="utf-8"><style>
      @page { margin: 24px 28px 40px; } body { font-family: "DejaVu Sans"; font-size: ' . ($kecil ? 6.5 : 7.5) . 'pt; color: #1f2937; }
      table { width: 100%; border-collapse: collapse; } .kop td { vertical-align: middle; } .kop { border-bottom: 1.5px solid #1f2937; margin-bottom: 10px; } .kop td { padding-bottom: 8px; }
      .nama { font-size: 13pt; font-weight: bold; } .abu { color: #5b6675; } .judul { font-size: 12pt; font-weight: bold; text-align: right; } .kanan { text-align: right; }
      .isi { table-layout: fixed; } .isi th { background: #1d4f91; color: #fff; padding: 5px ' . ($kecil ? 1 : 4) . 'px; font-size: ' . ($kecil ? 5.8 : 7) . 'pt; } .isi td { padding: 4px ' . ($kecil ? 1 : 4) . 'px; border-bottom: .5px solid #d9dee5; vertical-align: top; word-wrap: break-word; }
      .l { text-align: left; } .c { text-align: center; } .r { text-align: right; } .merah td { background: #fdeeee; } .kuning td { background: #fff7e6; } .total td { font-weight: bold; background: #eef2f6; border-top: 1px solid #1f2937; }
      .ringkas { margin-bottom: 9px; } .cat { margin-top: 9px; color: #5b6675; font-size: 7pt; }
      </style></head><body><table class="kop"><tr>' . ($k['logo'] ? '<td style="width:52px"><img src="' . $k['logo'] . '" style="max-width:42px;max-height:42px"></td>' : '')
      . '<td><div class="nama">' . $e($k['nama']) . '</div><div class="abu">' . $e(implode(' · ', array_filter([$k['alamat'], $k['telp'] ? 'Telp. ' . $k['telp'] : '']))) . '</div></td>'
      . '<td class="kanan"><div class="judul">' . $e($l['judul']) . '</div><div>' . $e($l['periode']) . '</div></td></tr></table>';
   if (!empty($l['sub'])) $h .= '<div style="margin-bottom:8px;font-size:9pt;font-weight:bold">' . $e($l['sub']) . '</div>';
   if ($l['ringkas']) $h .= '<div class="ringkas">' . implode(' &nbsp;&nbsp;|&nbsp;&nbsp; ', array_map(fn($r) => $e($r[0]) . ': <b>' . $e($r[1]) . '</b>', $l['ringkas'])) . '</div>';
   $h .= '<table class="isi"><thead><tr>';
   foreach ($l['kolom'] as $c) $h .= '<th class="' . $c[2] . '" style="width:' . round($c[1] / $jml * 100, 2) . '%">' . $e($c[0]) . '</th>';
   $h .= '</tr></thead><tbody>';
   $tulis = function (array $b, string $kelas) use ($l, $e): string {
      $x = '<tr' . ($kelas ? ' class="' . $kelas . '"' : '') . '>';
      foreach ($l['kolom'] as $i => $c) $x .= '<td class="' . $c[2] . '">' . $e(hlSel($b[$i] ?? '', $c[3])) . '</td>';
      return $x . '</tr>';
   };
   foreach ($l['baris'] as $i => $b) $h .= $tulis($b, $l['warna'][$i] ?? '');
   if (!$l['baris']) $h .= '<tr><td class="c" colspan="' . count($l['kolom']) . '" style="padding:16px">Tidak ada data pada periode ini.</td></tr>';
   elseif ($l['total']) $h .= $tulis($l['total'], 'total');
   return $h . '</tbody></table>' . ($l['catatan'] ? '<div class="cat">' . $e($l['catatan']) . '</div>' : '') . '<div class="cat">Dicetak ' . $e(hlTgl(date('Y-m-d')) . ' ' . date('H:i') . ' oleh ' . $oleh) . '</div></body></html>';
}

/** isi PDF, atau null bila gagal dibuat */
function hlPdf(array $l, array $k, string $oleh): ?string
{
   try {
      // batas bawaan 128 MB habis di ±300 baris; nilai yang lebih besar atau tanpa batas (-1) dibiarkan
      if (preg_match('/^(\d+)([KMG]?)$/i', trim((string) ini_get('memory_limit')), $m) && $m[1] * ['' => 1, 'K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper($m[2])] < 536870912) @ini_set('memory_limit', '512M');
      require_once __DIR__ . '/../vendor/autoload.php';
      $opt = new \Dompdf\Options();
      $opt->set('isRemoteEnabled', false);
      $opt->set('defaultFont', 'DejaVu Sans');
      $opt->set('tempDir', sys_get_temp_dir());
      $d = new \Dompdf\Dompdf($opt);
      $d->loadHtml(hlHtml($l, $k, $oleh), 'UTF-8');
      $d->setPaper('A4', 'landscape');
      $d->render();
      $c = $d->getCanvas();
      $c->page_text($c->get_width() - 110, $c->get_height() - 26, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $d->getFontMetrics()->getFont('DejaVu Sans'), 7, [.36, .4, .46]);
      return $d->output();
   } catch (Throwable $x) {
      error_log('[laporan hrd] pdf: ' . $x->getMessage());
      return null;
   }
}

function hlXlsx(array $l, array $k): void
{
   require_once __DIR__ . '/../controller/report/xlsxRingan.php';
   $x = new XlsxRingan();
   $lebar = array_map(fn($c) => !empty($l['kecil']) ? ($c[0] === 'Nama' ? 28 : 7) : max(7, round($c[1] * 1.45)), $l['kolom']);
   $x->sheet(mb_substr($l['judul'], 0, 31), $lebar);
   $x->row([['v' => $k['nama'], 's' => 3]]);
   $x->row([['v' => $l['judul'] . ', ' . $l['periode'], 's' => 0]]);
   if (!empty($l['sub'])) $x->row([$l['sub']]);
   if ($l['ringkas']) $x->row([['v' => implode('   ', array_map(fn($r) => $r[0] . ': ' . $r[1], $l['ringkas'])), 's' => 4]]);
   $x->kosong();
   $x->row(array_map(fn($c) => $c[0] . ($c[3] === 'jam' ? ' (jam)' : ''), $l['kolom']), 1);
   // jam kerja ditulis sebagai angka desimal supaya bisa dijumlah di Excel; NIP, HP, dan rekening tetap teks
   $sel = function (array $b) use ($l): array {
      $h = [];
      foreach ($l['kolom'] as $i => $c) {
         $v = $b[$i] ?? '';
         if ($v === '' || $v === null) $h[] = ['v' => '', 's' => 5];
         elseif ($c[3] === 'jam') $h[] = ['v' => round((int) $v / 60, 2), 's' => 5];
         elseif ($c[3] === 'rp') $h[] = ['v' => (int) $v, 's' => 6];
         elseif ($c[3] === 'angka') $h[] = ['v' => (int) $v, 's' => 5];
         else $h[] = ['v' => (string) $v, 's' => 8, 't' => 'str'];
      }
      return $h;
   };
   foreach ($l['baris'] as $b) $x->row($sel($b));
   if (!$l['baris']) $x->row(['Tidak ada data pada periode ini.']);
   elseif ($l['total']) $x->row($sel($l['total']));
   if ($l['catatan']) { $x->kosong(); $x->row([['v' => $l['catatan'], 's' => 4]]); }
   $x->kirim($l['berkas'] . '.xlsx');
}
