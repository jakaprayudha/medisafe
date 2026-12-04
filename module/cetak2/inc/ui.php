<?php
/**
 * Komponen tampilan formulir MODEL 2 (module/cetak2/formulir_*.php). Aman untuk browser & dompdf:
 * hanya tabel, inline-block dan CSS sederhana (tanpa flex/grid).
 */
require_once __DIR__ . '/kop.php';
require_once __DIR__ . '/../../../utility/cetakTte.php';

/** Berkas model 2 hanya dijalankan lewat hook (formulir model 1) atau bundle; dibuka langsung -> alihkan ke berkas model 1. */
function m2WajibLewatHook(string $doc): void
{
   if (defined('CETAK_M2_AKTIF')) return;
   $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
   header('Location: ../admin/print/' . $doc . ($qs !== '' ? '?' . $qs : ''), true, 302);
   exit;
}

function m2E($v): string
{
   return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

/** Nilai tampil: '-' bila kosong. */
function m2V($v): string
{
   $v = trim((string) $v);
   return $v === '' ? '<span class="m2-kosong">-</span>' : nl2br(m2E($v));
}

function m2Tgl(?string $t, bool $jam = false): string
{
   if (!$t || !strtotime($t) || str_starts_with((string) $t, '0000')) return '';
   $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
   $s = strtotime($t);
   return date('j', $s) . ' ' . $b[(int) date('n', $s)] . ' ' . date('Y', $s) . ($jam ? ' ' . date('H:i', $s) : '');
}

function m2Usia(?string $lahir, ?string $acuan = null): string
{
   if (!$lahir || !strtotime($lahir)) return '';
   try {
      $d = (new DateTime($lahir))->diff(new DateTime($acuan && strtotime($acuan) ? $acuan : 'now'));
      return $d->y > 0 ? $d->y . ' th ' . $d->m . ' bln' : ($d->m > 0 ? $d->m . ' bln ' . $d->d . ' hr' : $d->d . ' hr');
   } catch (Throwable $e) {
      return '';
   }
}

function m2JenisKelamin(?string $jk): string
{
   $j = strtoupper(substr(trim((string) $jk), 0, 1));
   return $j === 'L' ? 'Laki-laki' : ($j === 'P' ? 'Perempuan' : (string) $jk);
}

/** Kotak centang (tanpa <input>, konsisten di browser & PDF). */
function m2Cek(bool $on, string $label, bool $tebal = true): string
{
   return '<table class="m2-cek' . ($on ? ' on' : '') . '" cellpadding="0" cellspacing="0"><tr>'
      . '<td class="m2-cek-k"><span class="m2-kotak">' . ($on ? '<span class="m2-sym">&#10003;</span>' : '&nbsp;') . '</span></td>'
      . '<td class="m2-cek-l">' . ($on && $tebal ? '<b>' . m2E($label) . '</b>' : m2E($label)) . '</td></tr></table>';
}

function m2Judul(string $teks, string $ket = ''): string
{
   return '<div class="m2-judul"><span>' . m2E($teks) . '</span>' . ($ket !== '' ? '<em>' . m2E($ket) . '</em>' : '') . '</div>';
}

/** Tabel label-nilai. $baris: [[label, nilaiHtml, colspanNilai?], ...] dua pasang per baris bila $kolom = 2. */
function m2Info(array $baris, int $kolom = 1): string
{
   $h = '<table class="m2-info">';
   foreach (array_chunk($baris, $kolom) as $r) {
      $h .= '<tr>';
      foreach ($r as $c) {
         $h .= '<td class="m2-l"' . ($kolom === 2 ? ' style="width:17%"' : ' style="width:26%"') . '>' . m2E($c[0]) . '</td>'
            . '<td class="m2-n"' . ($kolom === 2 ? ' style="width:33%"' : '') . '>' . $c[1] . '</td>';
      }
      if (count($r) < $kolom) $h .= str_repeat('<td class="m2-l"></td><td class="m2-n"></td>', $kolom - count($r));
      $h .= '</tr>';
   }
   return $h . '</table>';
}

/**
 * Blok tanda tangan: kota & tanggal + jabatan + stempel TTE besar.
 * Tanpa penandatangan TTE (nama tidak dikenali sebagai pengguna faskes / eKYC) -> nama saja dengan garis.
 */
function m2BlokTtd(string $jabatan, string $nama, string $tanggal = '', string $peran = ''): string
{
   return '<table class="m2-ttd" cellpadding="0" cellspacing="0"><tr><td style="width:52%"></td><td class="m2-ttd-isi">'
      . m2IsiTtd($jabatan, $nama, $tanggal, $peran) . '</td></tr></table>';
}

/** Isi blok tanda tangan (tanpa pembungkus), untuk diletakkan di samping konten lain. */
function m2IsiTtd(string $jabatan, string $nama, string $tanggal = '', string $peran = ''): string
{
   $p = function_exists('tteDariNama') ? tteDariNama($nama) : null;
   $kota = trim((string) (m2Faskes()['faskes_city'] ?? ''));
   $baris = trim(($kota !== '' ? $kota . ', ' : '') . $tanggal, ', ');
   $isi = $p ? tteStempelBesar($p, $peran)
      : '<div style="height:46px"></div><div class="m2-ttd-nama">' . m2E($nama !== '' ? $nama : '(..............................)') . '</div>';
   return ($baris !== '' ? '<div class="m2-ttd-kota">' . m2E($baris) . '</div>' : '')
      . '<div class="m2-ttd-jab">' . m2E($jabatan) . '</div>' . $isi;
}

function m2Css(): string
{
   return <<<'CSS'
<style>
   @page { size: A4; margin: 13mm 14mm 16mm 14mm; }
   * { box-sizing: border-box; }
   html, body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
   body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 8.8pt; color: #1f2937; background: #fff; }
   .m2-hal { max-width: 780px; margin: 0 auto; }
   /* tampilan layar hanya di browser (html.m2-layar dipasang JS; dompdf tidak menjalankan JS & memakai media "screen") */
   html.m2-layar body { background: #eef2f1; }
   html.m2-layar .m2-hal { background: #fff; padding: 26px 30px 30px; margin: 18px auto; box-shadow: 0 6px 24px rgba(15,61,58,.08); border-radius: 6px; }
   table { border-collapse: collapse; }
   .m2-judul { margin: 12px 0 5px; padding: 0 0 3px 7px; border-left: 3px solid #0f766e; font-size: 7.6pt; font-weight: bold; color: #0f3d3a;
      text-transform: uppercase; letter-spacing: .7px; page-break-after: avoid; }
   .m2-judul em { font-style: normal; font-weight: normal; text-transform: none; letter-spacing: 0; color: #6b7280; margin-left: 6px; }
   .m2-info { width: 100%; border: 1px solid #d3e5e2; }
   .m2-info td { padding: 5px 8px; border-bottom: 1px solid #e3eeec; vertical-align: top; line-height: 1.4; }
   .m2-info tr:last-child td { border-bottom: 0; }
   .m2-l { background: #f4f9f8; color: #4b5563; font-size: 8pt; }
   .m2-n { color: #111827; }
   .m2-kosong { color: #9ca3af; }
   .m2-cek { width: 100%; margin: 0 0 3px; }
   .m2-cek td { padding: 0; vertical-align: top; border: 0; }
   .m2-cek-k { width: 15px; padding-top: 1px !important; }
   .m2-kotak { display: inline-block; width: 10px; height: 10px; border: 1px solid #94a3b8; border-radius: 2px; background: #fff;
      font-size: 7.5pt; line-height: 9px; text-align: center; color: #fff; }
   .m2-cek.on .m2-kotak { background: #0f766e; border-color: #0f766e; }
   .m2-cek-l { font-size: 8pt; line-height: 1.3; color: #374151; }
   .m2-cek.on .m2-cek-l { color: #0f3d3a; }
   .m2-kartu { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px; }
   .m2-kartu > tbody > tr > td, .m2-kartu > tr > td { border: 1px solid #d3e5e2; border-radius: 6px; padding: 6px 8px 5px; vertical-align: top; background: #fff; }
   .m2-kartu .kj { font-size: 7.2pt; font-weight: bold; color: #0f766e; text-transform: uppercase; letter-spacing: .6px; margin-bottom: 5px;
      border-bottom: 1px solid #e3eeec; padding-bottom: 3px; }
   .m2-vital { width: 100%; border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px; }
   .m2-vital td { border: 1px solid #d3e5e2; border-radius: 6px; padding: 6px 4px; text-align: center; background: #f8fcfb; width: 16.6%; }
   .m2-vital .v { font-size: 12pt; font-weight: bold; color: #0f3d3a; line-height: 1.1; }
   .m2-vital .s { font-size: 6.8pt; color: #6b7280; }
   .m2-vital .k { font-size: 6.8pt; color: #0f766e; font-weight: bold; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 2px; }
   .m2-chip { display: inline-block; border: 1px solid #cfe3e0; border-radius: 10px; padding: 2px 8px; margin: 0 4px 2px 0; font-size: 7.8pt; color: #4b5563; background: #fff; }
   .m2-chip.on { background: #0f766e; border-color: #0f766e; color: #fff; font-weight: bold; }
   .m2-ttd { width: 100%; margin-top: 16px; page-break-inside: avoid; }
   .m2-ttd td { border: 0; vertical-align: top; }
   .m2-ttd-isi { text-align: right; }
   .m2-ttd-kota { font-size: 8.5pt; color: #374151; margin-bottom: 1px; }
   .m2-ttd-jab { font-size: 8.5pt; font-weight: bold; color: #0f3d3a; margin-bottom: 6px; }
   .m2-ttd-nama { display: inline-block; min-width: 200px; border-top: 1px solid #374151; padding-top: 3px; font-weight: bold; text-align: center; }
   .m2-noprint { display: none; text-align: center; margin-top: 18px; }
   html.m2-layar .m2-noprint { display: block; }
   .m2-noprint button { background: #0f766e; color: #fff; border: 0; border-radius: 8px; padding: 9px 18px; font-size: 10pt; cursor: pointer; }
   @media print {
      html.m2-layar body { background: #fff; }
      html.m2-layar .m2-hal { box-shadow: none; margin: 0; padding: 0; border-radius: 0; max-width: none; }
      html.m2-layar .m2-noprint { display: none; }
   }
</style>
<script>document.documentElement.className += ' m2-layar';</script>
CSS;
}
