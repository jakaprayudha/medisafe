<?php
/**
 * Batas nilai wajar tanda vital, dipakai bersama oleh endpoint simpan (assesmen, savePemeriksaan, saveScreening, saveTriase).
 * Angka yang sama dipakai di browser oleh assets/js/vitalSign.js; ubah keduanya bersamaan.
 *
 * Batas ini "kunci": nilai di luar rentang hampir pasti salah ketik (mis. suhu 365, TD 1200/80) dan ditolak.
 * Nilai yang tidak normal secara klinis tapi masih mungkin (demam, hipertensi) tetap boleh disimpan.
 */

/** [kunci => [label, min, maks, satuan]] */
const VS_BATAS = [
   'sistole' => ['Tekanan darah sistole', 50, 300, 'mmHg'],
   'diastole' => ['Tekanan darah diastole', 20, 200, 'mmHg'],
   'suhu' => ['Suhu', 30, 43, '°C'],
   'nadi' => ['Nadi', 20, 250, 'x/menit'],
   'respirasi' => ['Respirasi', 4, 80, 'x/menit'],
   'saturasi' => ['Saturasi (SpO₂)', 50, 100, '%'],
   'tinggi' => ['Tinggi badan', 30, 250, 'cm'],
   'berat' => ['Berat badan', 0.5, 350, 'kg'],
   'lingkar_perut' => ['Lingkar perut', 20, 250, 'cm'],
];

function vsAngkaTeks(float $n): string
{
   return rtrim(rtrim(number_format($n, 1, ',', ''), '0'), ',');
}

/** Pesan error satu nilai, atau null bila kosong / wajar. */
function vsCekSatu(string $kunci, $nilai): ?string
{
   if (!isset(VS_BATAS[$kunci])) return null;
   $v = str_replace(',', '.', trim((string) $nilai));
   if ($v === '') return null;
   [$label, $min, $maks, $sat] = VS_BATAS[$kunci];
   $rentang = vsAngkaTeks($min) . '–' . vsAngkaTeks($maks) . " $sat";
   if (!is_numeric($v)) return "$label harus berupa angka ($rentang).";
   $n = (float) $v;
   if ($n < $min || $n > $maks) return "$label " . vsAngkaTeks($n) . " $sat di luar batas wajar ($rentang).";
   return null;
}

/** Pisah "120/80" menjadi [sistole, diastole]; null bila formatnya bukan angka/angka. */
function vsPisahTd($td): ?array
{
   return preg_match('#^\s*(\d+(?:[.,]\d+)?)\s*/\s*(\d+(?:[.,]\d+)?)\s*$#', (string) $td, $m) ? [$m[1], $m[2]] : null;
}

/**
 * Cek sekumpulan nilai [kunci => nilai]. Kunci 'tekanan_darah' ("120/80") dipecah otomatis.
 * Mengembalikan daftar pesan error (kosong = semua wajar).
 */
function vsCek(array $nilai): array
{
   $salah = [];
   if (isset($nilai['tekanan_darah']) && trim((string) $nilai['tekanan_darah']) !== '' && trim((string) $nilai['tekanan_darah']) !== '/') {
      $td = vsPisahTd($nilai['tekanan_darah']);
      if ($td === null) $salah[] = 'Tekanan darah harus berformat sistole/diastole, mis. 120/80.';
      else [$nilai['sistole'], $nilai['diastole']] = $td;
   }
   foreach ($nilai as $k => $v) {
      if (($p = vsCekSatu((string) $k, $v)) !== null) $salah[] = $p;
   }
   $s = str_replace(',', '.', trim((string) ($nilai['sistole'] ?? '')));
   $d = str_replace(',', '.', trim((string) ($nilai['diastole'] ?? '')));
   if (is_numeric($s) && is_numeric($d) && (float) $s <= (float) $d) $salah[] = 'Sistole harus lebih besar dari diastole.';
   return $salah;
}
