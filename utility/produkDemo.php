<?php
/**
 * Faskes demo per produk untuk tombol "Buka aplikasi" di halaman Produk & Harga (superadmin).
 *
 * Satu faskes demo per lini (tabel produk_demo: lini -> id_customer, uid_user admin), dibuat saat pertama kali dibuka:
 *  - setting_clinic: nama "DEMO MediSafe – {produk}", klinik umum (layanan_bpjs 0, tidak ke BPJS / Satu Sehat), tanpa ms_faskes
 *    (tidak punya kontrak -> tidak ikut tagihan otomatis / pengingat kontrak);
 *  - poli bawaan produk (lpSiapkan*), dokter + jadwal setiap hari, akun admin dengan password acak (tidak dipakai login biasa,
 *    hanya dimasuki superadmin lewat "masuk sebagai");
 *  - pasien contoh (Klinik Hewan: pemilik + hewan) dan kunjungan hari ini di tiap poli, dibuat ulang setiap dibuka bila hari ini
 *    belum ada, supaya RME produk langsung bisa dicoba dari menu Pemeriksaan.
 * Faskes demo tidak dihitung di jumlah faskes produk dan tidak muncul di pilihan klinik Tagihan Langganan.
 */
require_once __DIR__ . '/produkHarga.php';
require_once __DIR__ . '/liniProduk.php';
require_once __DIR__ . '/layananBpjs.php';

/** Poli kunjungan contoh per lini: [kode poli, nama poli, huruf antrean]. Poli dibuat lpSiapkan*, kecuali klinik. */
function pdPoli(string $lini): array
{
   return match ($lini) {
      LP_GIGI => [['002', 'POLI GIGI', 'G']],
      LP_PUSKESMAS => [LP_POLI_PUSKESMAS[0], LP_POLI_PUSKESMAS[1]],   // umum + gigi (RME Gigi puskesmas)
      LP_KECANTIKAN => [LP_POLI_KECANTIKAN],
      LP_HEWAN => [LP_POLI_HEWAN],
      default => [[LP_POLI_KODE, LP_POLI_NAMA, LP_POLI_ANTRIAN]],
   };
}

/** Faskes demo yang sudah ada untuk lini ini (masih aktif & akun admin masih ada), atau null. */
function pdAmbil(mysqli $k, string $lini): ?array
{
   phSiapkan($k);
   $r = phQ($k, "SELECT d.lini, d.id_customer, d.uid_user, u.username, u.fullname, u.roles, u.status, u.kdDokter
      FROM produk_demo d
      JOIN setting_clinic sc ON sc.id_customer = d.id_customer AND COALESCE(sc.status, 1) <> 99
      JOIN ms_users u ON u.uid_user = d.uid_user AND u.id_customer = d.id_customer
      WHERE d.lini = ? LIMIT 1", 's', [$lini])[0] ?? null;
   return $r;
}

function pdExec(mysqli $k, string $sql, string $t, array $a): int
{
   $st = $k->prepare($sql);
   $st->bind_param($t, ...$a);
   $st->execute();
   $id = (int) $k->insert_id;
   $st->close();
   return $id;
}

/** Buat faskes demo baru untuk $lini. Mengembalikan pdAmbil(). Dipanggil di bawah GET_LOCK. */
function pdBuat(mysqli $k, string $lini, string $oleh): array
{
   if (!isset(LP_DAFTAR[$lini])) throw new RuntimeException('Produk ini belum bisa dibuka (masih dalam pengembangan).');
   lpSiapkanKolom($k);
   bpjsSiapkanKolom($k);
   $produk = phNama($lini);
   $k->begin_transaction();
   try {
      // id_customer baru: sama dengan pendaftaran faskes (faskesController createData), nilai angka bukan teks
      $idc = (int) (phQ($k, "SELECT GREATEST(COUNT(*), COALESCE(MAX(CAST(id_customer AS UNSIGNED)), 0)) n FROM setting_clinic FOR UPDATE")[0]['n'] ?? 0) + 1;
      foreach (['ms_users', 'ms_poli', 'ms_doctor', 'ms_patient'] as $t) {
         if (phQ($k, "SELECT 1 x FROM `$t` WHERE id_customer = ? LIMIT 1", 'i', [$idc])) throw new RuntimeException("Nomor faskes $idc sudah dipakai data lain ($t).");
      }
      $nama = 'DEMO MediSafe – ' . $produk;
      pdExec($k, "INSERT INTO setting_clinic (id_customer, clinic_name, layanan_bpjs, lini_produk) VALUES (?, ?, '0', ?)", 'iss', [$idc, $nama, $lini]);

      $user = 'demo.' . $lini . '.' . $idc;
      while (phQ($k, "SELECT 1 x FROM ms_users WHERE LOWER(username) = LOWER(?) LIMIT 1", 's', [$user])) $user = 'demo.' . $lini . '.' . $idc . '.' . random_int(100, 999);
      $pass = bin2hex(random_bytes(24));   // acak, tidak disimpan di mana pun: akun hanya dimasuki lewat "masuk sebagai"
      $namaDokter = $lini === LP_HEWAN ? 'drh. Demo MediSafe' : ($lini === LP_GIGI ? 'drg. Demo MediSafe' : 'dr. Demo MediSafe');

      if ($lini === LP_PRAKTIK) {
         // praktik mandiri: poli, dokter, jadwal & akun dokter (admin) sekaligus
         $s = lpSiapkanPraktik($k, $idc, ['nama' => $namaDokter, 'hp' => '', 'username' => $user, 'password' => $pass, 'mulai' => '00:00', 'selesai' => '23:59']);
         $uid = $s['uid_user'];
      } else {
         match ($lini) {
            LP_GIGI => lpSiapkanGigi($k, $idc),
            LP_PUSKESMAS => lpSiapkanPuskesmas($k, $idc),
            LP_KECANTIKAN => lpSiapkanKecantikan($k, $idc),
            LP_HEWAN => lpSiapkanHewan($k, $idc),
            default => pdExec($k, "INSERT INTO ms_poli (poli_code, poli_name, poli_queue, id_customer) VALUES (?, ?, ?, ?)", 'sssi', [LP_POLI_KODE, LP_POLI_NAMA, LP_POLI_ANTRIAN, $idc]),
         };
         foreach (pdPoli($lini) as $i => [$kodePoli, , $antri]) {
            $kode = 'D' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            do {
               $nomor = 'DCT-' . random_int(100000, 999999);
            } while (phQ($k, "SELECT 1 x FROM ms_doctor WHERE doctor_number = ? LIMIT 1", 's', [$nomor]));
            $nmDok = count(pdPoli($lini)) > 1 && $kodePoli === '002' ? 'drg. Demo MediSafe' : $namaDokter;
            pdExec($k, "INSERT INTO ms_doctor (doctor_number, doctor_code, doctor_name, id_poli, doctor_category, doctor_phone, doctor_address, id_customer, doctor_antrean)
               VALUES (?, ?, ?, ?, ?, '', '', ?, ?)", 'sssssis', [$nomor, $kode, $nmDok, $kodePoli, $kodePoli, $idc, $antri]);
            foreach (LP_HARI as $h) {
               pdExec($k, "INSERT INTO ms_doctor_schedule (id_doctor, id_poli, id_customer, day_of_week, start_time, end_time, sch_status, kuota)
                  VALUES (?, ?, ?, ?, '00:00:00', '23:59:00', '1', 0)", 'ssis', [$kode, $kodePoli, $idc, $h]);
            }
         }
         do {
            $uid = 'USR-' . md5(random_bytes(16));
         } while (phQ($k, "SELECT 1 x FROM ms_users WHERE uid_user = ? LIMIT 1", 's', [$uid]));
         $hash = function_exists('hashPassword') ? hashPassword($pass) : password_hash($pass, PASSWORD_DEFAULT);
         pdExec($k, "INSERT INTO ms_users (uid_user, id_customer, fullname, username, password, roles, path, created_by) VALUES (?, ?, ?, ?, ?, 'admin', 'admin', ?)",
            'sissss', [$uid, $idc, 'Admin Demo ' . $produk, $user, $hash, $oleh]);
      }
      pdExec($k, "INSERT INTO produk_demo (lini, id_customer, uid_user, dibuat_oleh) VALUES (?, ?, ?, ?)", 'siss', [$lini, $idc, $uid, $oleh]);
      $k->commit();
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
   $d = pdAmbil($k, $lini);
   if (!$d) throw new RuntimeException('Faskes demo gagal disiapkan.');
   return $d;
}

/** Provider "umum" untuk kunjungan contoh (ms_provider global; 1 = BPJS). */
function pdProvider(mysqli $k): ?int
{
   $r = phQ($k, "SELECT id_provider FROM ms_provider WHERE id_provider <> 1 ORDER BY (UPPER(provider_name) LIKE '%UMUM%') DESC, id_provider LIMIT 1")[0] ?? null;
   return $r ? (int) $r['id_provider'] : null;
}

/** Pasien contoh faskes demo (dibuat sekali). Klinik Hewan: pemilik + hewan (utility/hewan.php). Mengembalikan id_patient. */
function pdPasien(mysqli $k, int $idc, string $lini, string $oleh): int
{
   $ada = phQ($k, "SELECT id_patient FROM ms_patient WHERE id_customer = ? ORDER BY id_patient LIMIT 1", 'i', [$idc])[0] ?? null;
   if ($ada) return (int) $ada['id_patient'];
   if ($lini === LP_HEWAN) {
      require_once __DIR__ . '/hewan.php';
      hwSiapkan($k);
      // pemilik contoh dipakai ulang bila sudah ada (mis. percobaan sebelumnya gagal setelah pemilik tersimpan)
      $idPemilik = (int) (phQ($k, "SELECT id FROM hw_pemilik WHERE id_customer = ? AND nama = 'Pemilik Demo' ORDER BY id LIMIT 1", 'i', [$idc])[0]['id'] ?? 0)
         ?: hwPemilikSimpan($k, $idc, ['nama' => 'Pemilik Demo', 'telepon' => '081200000000', 'alamat' => 'Alamat demo'], $oleh);
      $h = hwHewanSimpan($k, $idc, ['nama' => 'Mochi', 'id_pemilik' => $idPemilik, 'spesies' => 'Kucing', 'jk' => 'B', 'umur_tahun' => 2, 'ras' => 'Domestik', 'warna' => 'Oranye'], $oleh);
      return (int) $h['id_patient'];
   }
   $k->begin_transaction();
   try {
      $row = phQ($k, "SELECT nomor_rm_end FROM setting_clinic WHERE id_customer = ? LIMIT 1 FOR UPDATE", 'i', [$idc])[0] ?? null;
      if (!$row) throw new RuntimeException('Pengaturan faskes demo tidak ditemukan.');
      $baru = (int) $row['nomor_rm_end'] + 1;
      $rm = str_pad((string) $baru, 6, '0', STR_PAD_LEFT);
      pdExec($k, "UPDATE setting_clinic SET nomor_rm_end = ? WHERE id_customer = ?", 'ii', [$baru, $idc]);
      do {
         $pct = 'PCT-' . strtoupper(bin2hex(random_bytes(4)));
      } while (phQ($k, "SELECT 1 x FROM ms_patient WHERE patient_number = ? LIMIT 1", 's', [$pct]));
      [$nama, $jk, $lahir] = $lini === LP_KECANTIKAN ? ['Ny. Pasien Demo', 'Perempuan', '1995-05-17'] : ['Tn. Pasien Demo', 'Laki-laki', '1988-08-17'];
      $reg = date('Y-m-d');
      $id = pdExec($k, "INSERT INTO ms_patient (patient_name, patient_gender, patient_datebirth, id_customer, nomor_rm, patient_number, tag, description, registration_date, patient_status, patient_phone, patient_address)
         VALUES (?, ?, ?, ?, ?, ?, 'DEMO', 'Pasien contoh faskes demo', ?, 1, '081200000000', 'Alamat demo')", 'sssisss', [$nama, $jk, $lahir, $idc, $rm, $pct, $reg]);
      $k->commit();
      return $id;
   } catch (Throwable $e) {
      $k->rollback();
      throw $e;
   }
}

/**
 * Pastikan ada pasien contoh dan kunjungan hari ini di tiap poli demo (status menunggu, tampil di menu Pemeriksaan).
 * Kunjungan contoh yang sudah ada hari ini (status apa pun selain batal) tidak dibuat ulang. Mengembalikan daftar poli.
 */
function pdKunjunganHariIni(mysqli $k, array $demo, string $oleh): array
{
   $idc = (int) $demo['id_customer'];
   $lini = (string) $demo['lini'];
   $pasien = pdPasien($k, $idc, $lini, $oleh);
   $namaPasien = (string) (phQ($k, "SELECT patient_name FROM ms_patient WHERE id_patient = ? LIMIT 1", 'i', [$pasien])[0]['patient_name'] ?? 'Pasien Demo');
   $hari = date('Y-m-d');
   $prov = pdProvider($k);
   $out = [];
   foreach (pdPoli($lini) as [$kodePoli, $namaPoli]) {
      $out[] = $namaPoli;
      if (phQ($k, "SELECT 1 x FROM pasien_visit WHERE id_customer = ? AND id_patient = ? AND visit_date = ? AND id_poli = ? AND COALESCE(visit_status, 0) <> 99 LIMIT 1",
         'isss', [$idc, (string) $pasien, $hari, $namaPoli])) continue;
      $dok = phQ($k, "SELECT doctor_code, doctor_name, doctor_antrean FROM ms_doctor WHERE id_customer = ? AND id_poli = ? ORDER BY id_doctor LIMIT 1", 'is', [$idc, $kodePoli])[0]
         ?? phQ($k, "SELECT doctor_code, doctor_name, doctor_antrean FROM ms_doctor WHERE id_customer = ? ORDER BY id_doctor LIMIT 1", 'i', [$idc])[0] ?? null;
      if (!$dok) continue;
      $k->begin_transaction();
      try {
         $kodeAntri = (string) ($dok['doctor_antrean'] ?: substr($namaPoli, 5, 1));
         $no = (int) (phQ($k, "SELECT COALESCE(MAX(nomor), 0) n FROM antrian_poli WHERE poli = ? AND tanggal = ? AND id_customer = ? AND kode_antri = ? FOR UPDATE",
            'ssss', [$kodePoli, $hari, (string) $idc, $kodeAntri])[0]['n'] ?? 0) + 1;
         do {
            $visit = 'VIS-' . $idc . '-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
         } while (phQ($k, "SELECT 1 x FROM pasien_visit WHERE visit_ID = ? LIMIT 1", 's', [$visit]));
         pdExec($k, "INSERT INTO antrian_poli (nomor, poli, tanggal, id_customer, nomor_visit, id_dokter, kode_antri, jampraktek) VALUES (?, ?, ?, ?, ?, ?, ?, '00:00 - 23:59')",
            'issssss', [$no, $kodePoli, $hari, (string) $idc, $visit, $dok['doctor_code'], $kodeAntri]);
         $jam = date('H:i:s');
         $antrian = $kodeAntri . $no;
         $keluhan = match ($lini) {
            LP_HEWAN => 'Kontrol rutin & vaksinasi (data contoh)',
            LP_KECANTIKAN => 'Konsultasi perawatan wajah (data contoh)',
            LP_GIGI => 'Gigi berlubang, ngilu saat minum dingin (data contoh)',
            default => $namaPoli === 'POLI GIGI' ? 'Sakit gigi (data contoh)' : 'Demam dan batuk 2 hari (data contoh)',
         };
         pdExec($k, "INSERT INTO pasien_visit (id_patient, visit_ID, visit_date, visit_time, id_doctor, code_doctor, id_poli, source_hub, visit_status, created_user, visit_antrian, status_antrian, id_customer, patient_name_pcare, id_provider, anamnesa)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'Poliklinik', 0, ?, ?, 0, ?, ?, ?, ?)", 'sssssssssisis',
            [(string) $pasien, $visit, $hari, $jam, $dok['doctor_name'], $dok['doctor_code'], $namaPoli, 'Demo ' . $oleh, $antrian, $idc, $namaPasien, $prov, $keluhan]);
         $k->commit();
      } catch (Throwable $e) {
         $k->rollback();
         throw $e;
      }
   }
   return $out;
}

/** Siapkan (buat bila belum ada) faskes demo $lini + kunjungan hari ini. Mengembalikan [demo, baru?, poli[]]. */
function pdSiapkan(mysqli $k, string $lini, string $oleh): array
{
   if (!isset(LP_DAFTAR[$lini])) throw new RuntimeException('Produk ini belum bisa dibuka (masih dalam pengembangan).');
   phSiapkan($k);
   $kunci = 'medisafe_produk_demo';
   $dapat = (int) (phQ($k, "SELECT GET_LOCK(?, 10) ok", 's', [$kunci])[0]['ok'] ?? 0);
   if ($dapat !== 1) throw new RuntimeException('Faskes demo sedang disiapkan, coba lagi sebentar.');
   try {
      $d = pdAmbil($k, $lini);
      $baru = false;
      if (!$d) {
         $k->query("DELETE FROM produk_demo WHERE lini = '" . $k->real_escape_string($lini) . "'");   // faskes demo lama sudah dihapus
         $d = pdBuat($k, $lini, $oleh);
         $baru = true;
      }
      $poli = pdKunjunganHariIni($k, $d, $oleh);
   } finally {
      phQ($k, "SELECT RELEASE_LOCK(?) x", 's', [$kunci]);
   }
   return [$d, $baru, $poli];
}
