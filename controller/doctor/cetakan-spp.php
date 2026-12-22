<?php
include '../../database/connect.php';

$id_customer = $_SESSION['id_customer'] ?? '';
$noKunjung = trim((string) ($_GET['id'] ?? ''));

if ($id_customer === '' || $noKunjung === '') {
    http_response_code(400);
    die('Data tidak ditemukan');
}

$sql = "SELECT
    sc.clinic_name,
    pc.KodePPK,
    pv.visit_ID,
    pv.visit_date,
    pv.noKunjung,
    pv.status_rawatinap,
    pk.noKunjungan,
    pk.noKartu,
    pk.tglDaftar,
    p.nomor_rm,
    p.patient_bpjs,
    p.patient_nik,
    p.patient_name,
    p.patient_gender,
    p.patient_phone,
    p.patient_datebirth,
    p.patient_address,
    COALESCE(
        (SELECT pp.kdTkp FROM pcare_pendaftaran pp WHERE pp.nomor_visit = pv.visit_ID LIMIT 1),
        (SELECT pp2.kdTkp FROM pcare_pendaftaran pp2 WHERE pp2.noKartu = pk.noKartu AND pp2.tanggal_daftar = pk.tglDaftar AND pp2.kdPoli = pk.kdPoli LIMIT 1)
    ) AS kdTkp
FROM pasien_visit pv
INNER JOIN ms_patient p ON pv.id_patient = p.id_patient
INNER JOIN pcare_kunjungan pk ON pv.noKunjung = pk.noKunjungan
LEFT JOIN setting_clinic sc ON sc.id_customer = pv.id_customer
LEFT JOIN setting_pcare pc ON pc.id_customer = pv.id_customer
WHERE pv.noKunjung = ? AND pv.id_customer = ?
LIMIT 1";

$stmt = $koneksi->prepare($sql);
$stmt->bind_param('ss', $noKunjung, $id_customer);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$stmt->close();

if (!$data) {
    http_response_code(404);
    die('Data tidak ditemukan');
}

$e = static fn($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$kode_ppk = trim((string) ($data['KodePPK'] ?? ''));
$nama_klinik = strtoupper(trim((string) ($data['clinic_name'] ?? '')));
$header_fktp = trim(($kode_ppk !== '' ? $kode_ppk . ' - ' : '') . $nama_klinik);

$no_kunjungan = trim((string) ($data['noKunjungan'] ?: $noKunjung));
$nomor_rm = trim((string) ($data['nomor_rm'] ?? ''));
$no_kartu = trim((string) (($data['patient_bpjs'] ?? '') !== '' ? $data['patient_bpjs'] : ($data['noKartu'] ?? '')));
$nik = trim((string) ($data['patient_nik'] ?? ''));
$nama_pasien = trim((string) ($data['patient_name'] ?? ''));
$no_hp = trim((string) ($data['patient_phone'] ?? ''));
$alamat = trim((string) ($data['patient_address'] ?? ''));

$gender_raw = strtoupper(trim((string) ($data['patient_gender'] ?? '')));
if ($gender_raw === 'L' || $gender_raw === 'LAKI-LAKI') {
    $jenis_kelamin = 'Laki-Laki';
} elseif ($gender_raw === 'P' || $gender_raw === 'PEREMPUAN') {
    $jenis_kelamin = 'Perempuan';
} else {
    $jenis_kelamin = '-';
}

$tgl_lahir_raw = trim((string) ($data['patient_datebirth'] ?? ''));
$tgl_pelayanan_raw = trim((string) (!empty($data['tglDaftar']) ? $data['tglDaftar'] : ($data['visit_date'] ?? '')));

$tgl_lahir_dt = $tgl_lahir_raw !== '' ? date_create($tgl_lahir_raw) : false;
$tgl_pelayanan_dt = $tgl_pelayanan_raw !== '' ? date_create($tgl_pelayanan_raw) : false;

$tgl_lahir = $tgl_lahir_dt ? $tgl_lahir_dt->format('d/m/Y') : '-';
$tgl_pelayanan = $tgl_pelayanan_dt ? $tgl_pelayanan_dt->format('d/m/Y') : '-';

$umur = '-';
if ($tgl_lahir_dt) {
    $ref_dt = $tgl_pelayanan_dt ?: date_create('today');
    if ($ref_dt < $tgl_lahir_dt) {
        $umur = '0 tahun 0 bulan 0 hari';
    } else {
        $diff = date_diff($tgl_lahir_dt, $ref_dt);
        $umur = $diff->y . ' tahun ' . $diff->m . ' bulan ' . $diff->d . ' hari';
    }
}

$kd_tkp = trim((string) ($data['kdTkp'] ?? ''));
if ($kd_tkp === '20' || ($kd_tkp === '' && (int) ($data['status_rawatinap'] ?? 0) === 1)) {
    $jenis_pelayanan = 'RITP';
} elseif ($kd_tkp === '50') {
    $jenis_pelayanan = 'Promotif';
} else {
    $jenis_pelayanan = 'RJTP';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Surat Pernyataan Pelayanan di FKTP - <?= $e($nama_pasien) ?></title>
    <style>
        @page {
            size: 210mm 148mm;
            margin: 0;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #525659;
            margin: 0;
            padding: 20px;
            display: flex;
            justify-content: center;
            color: #000;
        }

        .page {
            background-color: #fff;
            width: 210mm;
            height: 148mm;
            max-height: 148mm;
            padding: 8mm 12mm;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.45);
            font-size: 12px;
            line-height: 1.4;
            color: #000;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }

        .header-table td {
            vertical-align: middle;
        }

        .header-logo {
            width: 24%;
            text-align: left;
        }

        .header-logo img {
            height: 36px;
            width: auto;
            display: block;
        }

        .header-title {
            width: 52%;
            text-align: center;
            font-weight: 700;
            font-size: 13.5px;
            line-height: 1.45;
        }

        .header-spacer {
            width: 24%;
        }

        .rule {
            border: 0;
            border-top: 1.2px solid #000;
            margin: 0;
        }

        .no-kunjungan {
            text-align: right;
            font-weight: 700;
            font-size: 12px;
            margin: 5px 0 10px;
        }

        .info-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }

        .info-grid > tbody > tr > td {
            vertical-align: top;
            padding: 0;
        }

        .info-col-left {
            width: 54%;
            padding-right: 12px !important;
        }

        .info-col-right {
            width: 46%;
            padding-left: 12px !important;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .detail-table td {
            padding: 3px 0;
            vertical-align: top;
        }

        .detail-label {
            white-space: nowrap;
        }

        .detail-label-left {
            width: 142px;
        }

        .detail-label-right {
            width: 118px;
        }

        .detail-sep {
            width: 14px;
            text-align: center;
        }

        .detail-val {
            word-break: break-word;
        }

        .pelayanan-box {
            padding: 6px 0 8px;
        }

        .pelayanan-title {
            margin: 0 0 4px;
        }

        .pelayanan-item {
            margin: 0;
            padding-left: 10px;
        }

        .pelayanan-no {
            display: inline-block;
            min-width: 18px;
        }

        .pernyataan {
            margin: 6px 0 0;
            text-align: left;
            line-height: 1.4;
        }

        .ttd-section {
            margin-top: auto;
            padding-top: 14px;
        }

        .ttd-wrap {
            width: 100%;
            border-collapse: collapse;
        }

        .ttd-left {
            width: 57%;
        }

        .ttd-right {
            width: 43%;
            vertical-align: top;
            text-align: left;
        }

        .ttd-space {
            height: 54px;
        }

        .ttd-telp {
            margin-top: 10px;
        }

        @media print {
            html,
            body {
                width: 210mm;
                height: 148mm;
                overflow: hidden;
                background: #fff;
                margin: 0;
                padding: 0;
                display: block;
            }

            .page {
                width: 210mm;
                height: 148mm;
                max-height: 148mm;
                padding: 8mm 12mm;
                box-shadow: none;
                page-break-after: avoid;
                break-after: avoid;
            }
        }
    </style>
</head>
<body>
    <div class="page">
        <table class="header-table">
            <tr>
                <td class="header-logo">
                    <img src="../../assets/images/logos/bpjslogo.svg" alt="Logo BPJS Kesehatan">
                </td>
                <td class="header-title">
                    <div>Surat Pernyataan Pelayanan di FKTP</div>
                    <div><?= $e($header_fktp) ?></div>
                </td>
                <td class="header-spacer"></td>
            </tr>
        </table>

        <hr class="rule">

        <div class="no-kunjungan">No Kunjungan: <?= $e($no_kunjungan) ?></div>

        <table class="info-grid">
            <tbody>
                <tr>
                    <td class="info-col-left">
                        <table class="detail-table">
                            <tr>
                                <td class="detail-label detail-label-left">Nomor Rekam Medis</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($nomor_rm) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-left">Nomor Kartu Peserta</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($no_kartu) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-left">NIK</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($nik) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-left">Nama</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($nama_pasien) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-left">Jenis Kelamin</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($jenis_kelamin) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-left">Nomor HP</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($no_hp) ?></td>
                            </tr>
                        </table>
                    </td>
                    <td class="info-col-right">
                        <table class="detail-table">
                            <tr>
                                <td class="detail-label detail-label-right">Tanggal Lahir</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($tgl_lahir) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-right">Umur</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($umur) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-right">Tanggal Pelayanan</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($tgl_pelayanan) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-right">Jenis Pelayanan</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($jenis_pelayanan) ?></td>
                            </tr>
                            <tr>
                                <td class="detail-label detail-label-right">Alamat</td>
                                <td class="detail-sep">:</td>
                                <td class="detail-val"><?= $e($alamat) ?></td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </tbody>
        </table>

        <hr class="rule">

        <div class="pelayanan-box">
            <div class="pelayanan-title">Pelayanan:</div>
            <div class="pelayanan-item"><span class="pelayanan-no">1</span><?= $e($jenis_pelayanan) ?></div>
        </div>

        <hr class="rule">

        <p class="pernyataan">
            Pasien / Keluarga menyatakan bahwa benar, pasien telah mendapatkan pelayanan tanpa dikenakan iur biaya serta memberikan persetujuan kepada BPJS Kesehatan untuk menggunakan informasi medis yang tertera di status kesehatan pasien sebagai salah satu syarat pengajuan klaim pelayanan program JKN.
        </p>

        <div class="ttd-section">
            <table class="ttd-wrap">
                <tr>
                    <td class="ttd-left"></td>
                    <td class="ttd-right">
                        <div>Pasien / Keluarga</div>
                        <div class="ttd-space"></div>
                        <div><?= $e($nama_pasien) ?></div>
                        <div class="ttd-telp">No telp yang dapat dihubungi:</div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
