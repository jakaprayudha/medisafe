<?php
require_once __DIR__ . '/view.php';
require_once __DIR__ . '/../../../vendor/autoload.php';
require_once __DIR__ . '/servicebpjs.php';
header('Content-Type: application/json');
date_default_timezone_set('Asia/Jakarta');

$visit_id = (string) ($_POST['visit'] ?? '');
$idcustomer = $_SESSION['id_customer'];
$stmt = $koneksi->prepare("SELECT pv.jampraktek,pv.anamnesa, pv.berat_badan,pv.tinggi_badan, pv.respirasi, pv.lingkar_perut, pv.nadi, pv.created_user, pv.suhu,pv.saturasi, pv.visit_antrian,pv.jampraktek, ms_patient.nomor_rm, pv.id_poli ,pv.visit_date, mp.kdPoli, pv.code_doctor, md.doctor_name, pv.noKartu, ms_patient.patient_nik, ms_patient.patient_phone FROM pasien_visit AS pv LEFT JOIN master_poli AS mp ON mp.nmPoli = pv.id_poli LEFT JOIN ms_doctor AS md ON md.doctor_code = pv.code_doctor AND md.id_customer = ? INNER JOIN ms_patient ON pv.id_patient = ms_patient.id_patient WHERE pv.id_customer = ? AND visit_ID = ? AND ms_patient.id_customer = ? LIMIT 1");
$stmt->bind_param('ssss', $idcustomer, $idcustomer, $visit_id, $idcustomer);
$stmt->execute();
$data = $stmt->get_result()->fetch_assoc();

// klinik umum (layanan BPJS nonaktif) / join poli-dokter tidak ketemu: $data bisa null -> perlakukan sebagai check-in biasa
$viaJkn = (($data['created_user'] ?? '') === 'MobileJKN') && bpjsAktif();
if ($viaJkn) {
    $kdProviderPeserta = $kodeppk;
    $jamSekarang = date('H:i:s');
    $tglDaftarDB = $data['visit_date'];
    $tglDaftar = date("d-m-Y", strtotime($data['visit_date']));
    $noKartu = $data['noKartu'];
    $saturasi = $data['saturasi'];
    $suhu = $data['suhu'];

    $kdPoli = $data['kdPoli'];
    $jampraktek = $data['jampraktek'];
    $kdDokter = $data['code_doctor'];
    $nmDokter = $data['doctor_name'];
    $noHp = $data['patient_phone'];
    $noNIK = $data['patient_nik'];
    $nomor_rm = $data['nomor_rm'];
    $visitantri = $data['visit_antrian'];
    preg_match('/([A-Za-z]+)(\d+)/', $visitantri, $match);
    $kodeAntri = $match[1];
    $angkaantrean = $match[2];
    $kunjSakit = true;
    $keluhan = $data['anamnesa'] ?? '';
    $sistole       = (int)$data['sistole'] ?? 0;
    $diastole      = (int)$data['diastole'] ?? 0;
    $beratBadan    = (int)$data['beratBadan'] ?? 0;
    $tinggiBadan   = (int)$data['tinggiBadan'] ?? 0;
    $respRate      = (int)$data['respirasi'] ?? 0;
    $lingkarPerut  = (int)$data['lingkar_perut'] ?? 0;
    $heartRate     = (int)$data['nadi'] ?? 0;
    $kdTkp = '10';
    $nmPoli = $data['id_poli'];
    $rujukbalik = 0;

    $payload = [
        "kdProviderPeserta" => $kdProviderPeserta,
        "tglDaftar" => $tglDaftar,
        "noKartu" => $noKartu,
        "kdPoli" => $kdPoli,
        "keluhan" => $keluhan,
        "kunjSakit" => $kunjSakit,
        "sistole" => $sistole,
        "diastole" => $diastole,
        "beratBadan" => $beratBadan,
        "tinggiBadan" => $tinggiBadan,
        "respRate" => $respRate,
        "lingkarPerut" => $lingkarPerut,
        "heartRate" => $heartRate,
        "rujukBalik" => $rujukbalik,
        "kdTkp" => $kdTkp
    ];
    // echo json_encode($payload, JSON_PRETTY_PRINT);die();
    $result = bpjsPost("/pendaftaran", $payload);
    if ($result['code'] != '200') {
        $msg = $result['metadata'];
        if ($msg == null) {
            $msg = "Layanan BPJS sedang tidak dapat diakses. Mohon dicoba beberapa saat lagi.";
        }
        $response = [
            'success' => false,
            'message' => $msg,
            'result' => $result,
            'data' => $data
        ];
    } else {
        $noUrut = $result['data']['message'];
        $stmt = $koneksi->prepare("INSERT INTO `pcare_pendaftaran` (`tanggal_daftar`, `noKartu`, `kdPoli`, `nmPoli`, `keluhan`, `kunjSakit`, `sistole`, `diastole`, `beratBadan`, `tinggiBadan`, `respRate`, `lingkarPerut`, `heartRate`, `rujukBalik`, `kdTkp`, `noUrut`, `nomor_visit`, `saturasi`, `suhu`, `jampraktek`) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param(
            "ssssssiiiiiiisssssss",
            $tglDaftarDB,
            $noKartu,
            $kdPoli,
            $nmPoli,
            $keluhan,
            $kunjSakit,
            $sistole,
            $diastole,
            $beratBadan,
            $tinggiBadan,
            $respRate,
            $lingkarPerut,
            $heartRate,
            $rujukbalik,
            $kdTkp,
            $noUrut,
            $visit_id,
            $saturasi,
            $suhu,
            $jampraktek
        );
        $hasil = $stmt->execute();
        $stmt->close();

        $update = $koneksi->prepare("UPDATE pasien_visit SET visit_status = '0', id_doctor = ?, visit_time = ? WHERE id_customer = ? AND visit_id = ?");
        $update->bind_param('ssss', $nmDokter, $jamSekarang, $idcustomer, $visit_id);
        $update->execute();
        $update->close();

        if ($hasil and $update) {
            $response = [
                'success'  => true,
                'message'  => "Berhasil Mendaftar Pasien",
                'result' => $result,
            ];
            updateStatus($visit_id, $idcustomer);
        } else {
            $response = [
                'success' => false,
                'message' => "Gagal Mendaftar",
            ];
            mysqli_query($koneksi, "UPDATE `antrian_poli` SET `status` = '0' WHERE `nomor_visit` = '$visit_id' AND `id_customer` = '$idcustomer'");
        }
    }
} else {
    updateStatus($visit_id, $idcustomer);
    $response = [
        'success'  => true,
        'message'  => "Berhasil",
        'user' => $data['created_user'] ?? '',
        'data' => $data
    ];
}

// log klik "Hadir" dari daftar pemeriksaan dokter: berhasil, gagal PCare, gagal simpan, atau pasien non-Mobile JKN
require_once __DIR__ . '/../../../utility/visitLog.php';
$ckOk = !empty($response['success']);
$ckPesan = $response['message'] ?? '';
$ckPesan = is_scalar($ckPesan) ? (string) $ckPesan : json_encode($ckPesan, JSON_UNESCAPED_UNICODE);
if ($viaJkn) {
    logKunjungan($koneksi, 'checkin', (string) $visit_id,
        $ckOk ? 'Hadir: check-in + pendaftaran PCare berhasil · ' . ($nmDokter ?? '') : 'Hadir: check-in GAGAL · ' . mb_substr($ckPesan, 0, 300),
        ['visit_status' => 10], $ckOk ? ['visit_status' => 0, 'id_doctor' => $nmDokter ?? null, 'visit_time' => $jamSekarang ?? null] : null, 'MobileJKN');
} elseif ($data) {
    logKunjungan($koneksi, 'checkin', (string) $visit_id, 'Ditandai hadir dari daftar pemeriksaan (antrean dipanggil)', null, null, (string) ($data['created_user'] ?? ''));
}
if ($ckOk) {
    require_once __DIR__ . '/../../socket/sendSocket.php';
    trigger([
        'rs_id' => $idcustomer,
        'target_role' => 'display-admisi_DISPLAY',
    ]);
}
echo json_encode($response);


function updateStatus(String $visit, String $id){
    global $koneksi;
    mysqli_query($koneksi, "UPDATE `antrian_poli` SET `status` = '1' WHERE `nomor_visit` = '$visit' AND `id_customer` = '$id'");
}
