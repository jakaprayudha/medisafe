<?php require_once __DIR__ . '/../../../utility/cetakModel2.php'; // cetakan model 2 (TTE) bila dipilih faskes ?>
<!doctype html>
<html lang="id">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />

  <title>Surat Keterangan Sakit</title>
  <link rel="stylesheet" href="surat-sakit.css" />


</head>

<body>
  <!-- =====================================
         TOOLBAR
    ====================================== -->

  <div class="toolbar no-print">
    <button type="button" class="btn-print" onclick="window.print()">
      🖨 Cetak Surat
    </button>
  </div>

  <!-- =====================================
         A4 DOCUMENT
    ====================================== -->

  <div class="page">
    <!-- =================================
             KOP SURAT
        ================================== -->

    <?php include 'kop-surat.php' ?>

    <!-- =================================
             JUDUL
        ================================== -->

    <?php

    // id surat selalu angka (dulu langsung masuk SQL -> SQL injection)
    $id = (string) (int) ($_GET['id'] ?? 0);

    if (empty($id)) {
      die('ID surat tidak ditemukan.');
    }
    // surat dibuat dokter / perawat, cetak tetap oleh admin
    if (in_array((string) ($_SESSION['roles'] ?? ''), ['dokter', 'perawat', 'bidan'], true)) {
      die('<p style="padding:20px;font-family:sans-serif">Cetak surat dilakukan oleh admin.</p>');
    }


    /*
    |--------------------------------------------------------------------------
    | AUTOLOAD
    |--------------------------------------------------------------------------
    */

    require_once '../../../vendor/autoload.php';


    /*
|--------------------------------------------------------------------------
| QR CODE
|--------------------------------------------------------------------------
*/

    use Endroid\QrCode\Builder\Builder;
    use Endroid\QrCode\Writer\PngWriter;


    /*
|--------------------------------------------------------------------------
| URL VERIFIKASI
|--------------------------------------------------------------------------
*/

    // kode acak per surat (dulu md5(id) -> link surat lain mudah ditebak)
    require_once __DIR__ . '/../../../utility/verifikasiSurat.php';
    $urlVerifikasi = vsUrl($koneksi, 'sakit', (int) $id, 'verifikasi-surat-sakit');


    /*
|--------------------------------------------------------------------------
| BUILD QR
|--------------------------------------------------------------------------
*/

    $builder = new Builder(
      writer: new PngWriter(),
      data: $urlVerifikasi,
      size: 120,
      margin: 5
    );

    $resultQr = $builder->build();


    /*
|--------------------------------------------------------------------------
| BASE64
|--------------------------------------------------------------------------
*/

    $qrBase64 = base64_encode(
      $resultQr->getString()
    );

    ?>

    <?php


    $checkSurat = mysqli_query(
      $koneksi,
      "SELECT 
        ss.*,
        pv.id_doctor,
        pv.patient_name_pcare,
        mp.patient_name,
        mp.patient_nik,
        mp.patient_datebirth,
        mp.patient_place,
        mp.patient_gender,
        mp.patient_address,
        pv.id_doctor,
        pv.visit_date,
        dc.sip_number,
        pv.nmDiag1,
        pv.kdDiag1,
        pv.diagnosa,
        cd.icd10
     FROM surat_sakit ss
     INNER JOIN pasien_visit pv 
        ON pv.id_visit = ss.id_visit
    INNER JOIN ms_patient mp
        ON mp.id_patient = pv.id_patient
    LEFT JOIN ms_doctor dc 
        ON dc.doctor_name = pv.id_doctor AND dc.id_customer = pv.id_customer
    LEFT JOIN icd_10 cd ON cd.code = pv.diagnosa
     WHERE ss.id = '$id'
       AND pv.id_customer = '" . (int) ($_SESSION['id_customer'] ?? 0) . "'
     LIMIT 1"
    );
    $dataSurat = mysqli_fetch_array($checkSurat);
    // hanya surat milik faskes yang sedang login (dulu surat faskes mana pun bisa dicetak lewat id)
    if (!$dataSurat) { die('<p style="padding:20px;font-family:sans-serif">Surat tidak ditemukan atau bukan milik faskes ini.</p>'); }
    // semua isian dicetak ter-escape (keterangan diketik bebas oleh petugas)
    $e = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
    // nama dari kunjungan; kunjungan yang dibuat tanpa nama (mis. rawat inap otomatis) memakai nama master pasien
    $namaPasien = trim((string) ($dataSurat['patient_name_pcare'] ?? '')) !== '' ? $dataSurat['patient_name_pcare'] : ($dataSurat['patient_name'] ?? '');
    $jkPasien = ['L' => 'Laki-laki', 'P' => 'Perempuan'][strtoupper(trim((string) ($dataSurat['patient_gender'] ?? '')))] ?? ($dataSurat['patient_gender'] ?? '');
    ?>

    <?php

    function tanggalIndonesia($tanggal)
    {
      if (empty($tanggal)) {
        return '-';
      }

      $bulan = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember'
      ];

      $time = strtotime($tanggal);

      return date('d', $time) . ' ' .
        $bulan[(int)date('m', $time)] . ' ' .
        date('Y', $time);
    }
    ?>

    <?php

    function terbilang($angka)
    {
      $angka = (int) $angka;

      $bilangan = [
        '',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
        'sepuluh',
        'sebelas'
      ];

      if ($angka < 12) {
        return $bilangan[$angka];
      }

      if ($angka < 20) {
        return terbilang($angka - 10) . ' belas';
      }

      if ($angka < 100) {
        return terbilang((int) ($angka / 10))
          . ' puluh '
          . terbilang($angka % 10);
      }

      if ($angka < 200) {
        return 'seratus ' . terbilang($angka - 100);
      }

      if ($angka < 1000) {
        return terbilang((int) ($angka / 100))
          . ' ratus '
          . terbilang($angka % 100);
      }

      if ($angka < 2000) {
        return 'seribu ' . terbilang($angka - 1000);
      }

      if ($angka < 1000000) {
        return terbilang((int) ($angka / 1000))
          . ' ribu '
          . terbilang($angka % 1000);
      }

      return (string) $angka;
    }
    ?>



    <div class="judul">
      <h1>Surat Keterangan Sakit</h1>

      <div class="nomor">Nomor: <?= $e($dataSurat['nomor_surat']) ?></div>
    </div>

    <!-- =================================
             ISI
        ================================== -->

    <div class="isi">
      <div class="pembuka">
        Yang bertanda tangan di bawah ini, Dokter pada
        <strong><?= $e($dataClinic['clinic_name'] ?? '') ?></strong>, menerangkan bahwa:
      </div>

      <!-- =================================
                 IDENTITAS PASIEN
            ================================== -->


      <table class="identitas">
        <tr>
          <td class="label">Nama Lengkap</td>
          <td class="separator">:</td>
          <td class="value"><?= $e($namaPasien) ?></td>
        </tr>

        <tr>
          <td class="label">NIK</td>
          <td class="separator">:</td>
          <td><?= $e($dataSurat['patient_nik']) ?></td>
        </tr>

        <tr>
          <td class="label">Tempat, Tanggal Lahir</td>
          <td class="separator">:</td>
          <td><?= $e($dataSurat['patient_place']) ?>, <?= tanggalIndonesia($dataSurat['patient_datebirth']) ?></td>
        </tr>

        <tr>
          <td class="label">Jenis Kelamin</td>
          <td class="separator">:</td>
          <td><?= $e($jkPasien) ?></td>
        </tr>

        <tr>
          <td class="label">Alamat</td>
          <td class="separator">:</td>
          <td><?= $e($dataSurat['patient_address']) ?></td>
        </tr>

        <tr>
          <td class="label">Diagnosa</td>
          <td class="separator">:</td>
          <td>
            <?php
            if (!empty($dataSurat['kdDiag1'])) {
              echo $e($dataSurat['kdDiag1'] . ' - ' . ($dataSurat['nmDiag1'] ?? '-'));
            } elseif (!empty($dataSurat['diagnosa'])) {
              echo $e($dataSurat['diagnosa'] . ' - ' . ($dataSurat['icd10'] ?? '-'));
            } else {
              echo '-';
            }
            ?>
          </td>
        </tr>
      </table>

      <!-- =================================
                 KETERANGAN
            ================================== -->

      <div class="keterangan">
        Berdasarkan hasil pemeriksaan kesehatan yang telah dilakukan pada
        tanggal
        <strong><?= tanggalIndonesia($dataSurat['visit_date']) ?></strong>, terhadap yang bersangkutan
        dinyatakan dalam kondisi yang memerlukan
        <strong>istirahat</strong> dan tidak dapat melaksanakan aktivitas
        seperti biasa untuk sementara waktu.
      </div>

      <!-- =================================
                 PERIODE ISTIRAHAT
            ================================== -->

      <div class="periode">
        <div class="periode-title">Keterangan Istirahat</div>

        <table>
          <tr>
            <td class="label">Mulai Istirahat</td>

            <td class="separator">:</td>

            <td><?= tanggalIndonesia($dataSurat['tanggal_mulai']) ?></td>
          </tr>

          <tr>
            <td class="label">Sampai Dengan</td>

            <td class="separator">:</td>

            <td><?= tanggalIndonesia($dataSurat['tanggal_selesai']) ?></td>
          </tr>

          <tr>
            <td class="label">Lama Istirahat</td>

            <td class="separator">:</td>

            <td>
              <strong>
                <?= htmlspecialchars($dataSurat['lama']) ?>
                (<?= terbilang($dataSurat['lama']) ?>) hari
              </strong>
            </td>
          </tr>

          <tr>
            <td class="label">Keterangan</td>

            <td class="separator">:</td>

            <td><?= nl2br($e($dataSurat['keterangan'])) ?></td>
          </tr>
        </table>
      </div>

      <!-- =================================
                 KESIMPULAN
            ================================== -->

      <div class="kesimpulan">
        Dengan demikian, yang bersangkutan diberikan keterangan untuk
        <span class="highlight"> beristirahat selama <?= htmlspecialchars($dataSurat['lama']) ?>
          (<?= terbilang($dataSurat['lama']) ?>) hari </span>,
        terhitung mulai tanggal
        <strong><?= tanggalIndonesia($dataSurat['tanggal_mulai']) ?></strong>
        sampai dengan
        <strong><?= tanggalIndonesia($dataSurat['tanggal_selesai']) ?></strong>.
      </div>

      <div class="kesimpulan">
        Demikian surat keterangan sakit ini dibuat dengan sebenar-benarnya
        untuk dapat dipergunakan sebagaimana mestinya.
      </div>

      <!-- =================================
                 TANDA TANGAN DOKTER
            ================================== -->

      <div class="ttd-wrapper">

        <div class="ttd">

          <div class="tempat-tanggal">

            <?php // kota faskes kosong: tanggal saja (dulu selalu "Deli Serdang") ?>
            <?= !empty($dataClinic['faskes_city']) ? $e($dataClinic['faskes_city']) . ',' : '' ?>

            <?= tanggalIndonesia(
              $dataSurat['tanggal_surat']
            ) ?>

          </div>


          <div class="jabatan">

            Dokter Pemeriksa,

          </div>


          <!-- QR VERIFIKASI -->

          <div class="qr-verifikasi">

            <img
              src="data:image/png;base64,<?= $qrBase64 ?>"
              alt="QR Verifikasi">

            <div>
              Scan untuk verifikasi
            </div>

          </div>


          <!-- NAMA DOKTER -->

          <div class="nama-dokter">

            <?= htmlspecialchars(
              $dataSurat['id_doctor'] ?? '-'
            ) ?>

          </div>


          <!-- SIP -->

          <div class="sip">

            SIP.
            <?= htmlspecialchars(
              $dataSurat['sip_number'] ?? '-'
            ) ?>

          </div>

        </div>

      </div>
    </div>

    <!-- =================================
             FOOTER
        ================================== -->

    <div class="footer">
      Surat ini diterbitkan melalui Sistem Informasi Klinik <strong>Medisafe</strong> dan merupakan
      dokumen resmi fasilitas pelayanan kesehatan. <br> <i>www.medisafe.id</i>
    </div>
  </div>
</body>

</html>