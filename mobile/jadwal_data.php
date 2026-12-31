<?php
/**
 * Jadwal praktik dokter seminggu untuk mobile/jadwal. JSON, hanya baca, semua role klinik (API web khusus admin).
 * GET -> { ok, jadwal: [{ kode, nama, poli, hari, mulai, selesai }] }
 *
 * Yang tampil sama dengan pilihan dokter di pendaftaran (controller/admisi/services/getDokterlocal.php): dokter & poli cocok
 * di master, dibatasi id_customer sesi. Jadwal dan dokter nonaktif tidak ditampilkan. Berlaku untuk klinik BPJS maupun umum.
 */
require __DIR__ . '/../database/connect.php';
require_once __DIR__ . '/_data.php';
rkMulai();
$idc = (int) ($_SESSION['id_customer'] ?? 0);
session_write_close();
if ($idc <= 0) rkJawab(['ok' => false, 'pesan' => 'Akun ini tidak terhubung ke klinik.', 'kode' => 403]);

try {
   $baris = rkQ($koneksi, "SELECT DISTINCT d.doctor_code AS kode, d.doctor_name AS nama, j.id_poli, j.day_of_week AS hari, j.start_time AS mulai, j.end_time AS selesai,
         COALESCE((SELECT mp.poli_name FROM ms_poli mp WHERE mp.id_customer = j.id_customer AND mp.poli_code = j.id_poli LIMIT 1),
            (SELECT p.nmPoli FROM master_poli p WHERE p.kdPoli = j.id_poli LIMIT 1)) AS poli
      FROM ms_doctor_schedule j
      INNER JOIN ms_doctor d ON d.doctor_code = j.id_doctor AND d.id_customer = j.id_customer AND d.id_poli = j.id_poli
      WHERE j.id_customer = ? AND NOT (j.sch_status <=> '0') AND NOT (d.doctor_status <=> '0')
      ORDER BY j.start_time, d.doctor_name", 'i', [$idc]);
   $jadwal = array_map(fn($r) => [
      'kode' => (string) $r['kode'],
      'nama' => trim((string) $r['nama']),
      'poli' => trim((string) ($r['poli'] ?? '')),
      'hari' => ucfirst(strtolower(trim((string) $r['hari']))), // sinkron BPJS menyimpan huruf kecil
      'mulai' => substr((string) $r['mulai'], 0, 5),
      'selesai' => substr((string) $r['selesai'], 0, 5),
   ], $baris);
   rkJawab(['ok' => true, 'jadwal' => $jadwal]);
} catch (Throwable $e) {
   error_log('[mobile/jadwal] ' . $e->getMessage());
   rkJawab(['ok' => false, 'pesan' => 'Jadwal gagal dimuat. Coba lagi beberapa saat.', 'kode' => 500]);
}
