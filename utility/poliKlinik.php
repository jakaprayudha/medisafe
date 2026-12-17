<?php
/**
 * Daftar poli untuk pendaftaran & data dokter.
 *   Klinik rekanan BPJS : master_poli (kode PCare, sama untuk semua klinik).
 *   Klinik umum         : master_poli + poli milik klinik sendiri (ms_poli, menu Master Data > Poliklinik), mis. Poli Anak.
 * master_poli tetap disertakan di klinik umum karena pendaftaran UGD, KIA, dll. memakai poli dari sana.
 */
require_once __DIR__ . '/layananBpjs.php';

/** Pembanding nama poli: "POLI ANAK" = "Anak". */
function poliKunciNama(?string $nama): string
{
   return preg_replace('/[^A-Z0-9]/', '', preg_replace('/\bPOLI(KLINIK)?\b/', ' ', str_replace('&', ' DAN ', strtoupper((string) $nama))));
}

/** @return array<int, array{id: mixed, kdPoli: string, nmPoli: string, poliSakit: mixed}> */
function poliDaftar(mysqli $db, int $idc, bool $aktifSaja = true): array
{
   $master = $db->query("SELECT id, kdPoli, nmPoli, poliSakit FROM master_poli" . ($aktifSaja ? " WHERE status_poli = 1" : ''))->fetch_all(MYSQLI_ASSOC);
   if ($idc <= 0 || bpjsAktif($db, $idc)) return $master;

   $ambil = function (string $sql) use ($db, $idc): array {
      $st = $db->prepare($sql);
      $st->bind_param('i', $idc);
      $st->execute();
      $r = $st->get_result()->fetch_all(MYSQLI_ASSOC);
      $st->close();
      return $r;
   };
   $sendiri = [];
   foreach ($ambil("SELECT poli_code, poli_name FROM ms_poli WHERE id_customer = ? AND COALESCE(poli_status, 1) = 1 AND poli_code <> '' ORDER BY poli_name") as $p) {
      $sendiri[strtoupper(trim((string) $p['poli_code']))] = ['id' => null, 'kdPoli' => trim((string) $p['poli_code']), 'nmPoli' => trim((string) $p['poli_name']), 'poliSakit' => '1'];
   }
   if (!$sendiri) return $master;
   $namaSendiri = array_flip(array_map(fn($p) => poliKunciNama($p['nmPoli']), $sendiri));
   $dipakaiDokter = array_flip(array_map(fn($d) => strtoupper(trim((string) $d['id_poli'])), $ambil("SELECT DISTINCT id_poli FROM ms_doctor WHERE id_customer = ?")));

   $hasil = [];
   foreach ($master as $m) {
      $kd = strtoupper(trim((string) $m['kdPoli']));
      if (isset($sendiri[$kd])) {
         // kode sama: pakai nama milik klinik, kecuali hanya beda penulisan (riwayat kunjungan menyimpan nama poli)
         if (poliKunciNama($m['nmPoli']) !== poliKunciNama($sendiri[$kd]['nmPoli'])) $m['nmPoli'] = $sendiri[$kd]['nmPoli'];
         unset($sendiri[$kd]);
      } elseif (isset($namaSendiri[poliKunciNama($m['nmPoli'])]) && !isset($dipakaiDokter[$kd])) {
         continue; // nama sama, kode beda: cukup tampil sekali, kecuali masih ada dokter yang memakai kode master
      }
      $hasil[] = $m;
   }
   return array_merge($hasil, array_values($sendiri));
}
