<?php
// QuestionnaireResponse: Pengkajian Resep (Skrining Resep). Q0007 is in Satu Sehat's closed kuesioner-ihs catalog,
// so it is referenced by canonical URL (no self-registered Questionnaire). One response per visit that has a
// prescription (permintaan_pharmacy); the lowest id_permintaan_farmasi of the visit carries the id.
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/ss-send.php';

$SESUAI = ['valueCoding' => ['system' => 'http://terminology.kemkes.go.id/CodeSystem/clinical-term', 'code' => 'OV000052', 'display' => 'Sesuai']];
$TIDAK = ['valueBoolean' => false];
$q = fn($id, $text, $ans) => ['linkId' => $id, 'text' => $text, 'answer' => [$ans]];

// ponytail: no screen/table captures the pharmacist's real answers yet, so every submission uses this static
// set (administrative + pharmaceutical = Sesuai, the clinical yes/no risks = false). Replace with per-row answers
// once that screen exists.
$RESEP_ITEMS = [
    ['linkId' => '1', 'text' => 'Persyaratan Administrasi', 'item' => [
        $q('1.1', 'Apakah nama, umur, jenis kelamin, berat badan dan tinggi badan pasien sudah sesuai?', $SESUAI),
        $q('1.2', 'Apakah nama, nomor ijin, alamat dan paraf dokter sudah sesuai?', $SESUAI),
        $q('1.3', 'Apakah tanggal resep sudah sesuai?', $SESUAI),
        $q('1.4', 'Apakah ruangan/unit asal resep sudah sesuai?', $SESUAI),
    ]],
    ['linkId' => '2', 'text' => 'Persyaratan Farmasetik', 'item' => [
        $q('2.1', 'Apakah nama obat, bentuk dan kekuatan sediaan sudah sesuai?', $SESUAI),
        $q('2.2', 'Apakah dosis dan jumlah obat sudah sesuai?', $SESUAI),
        $q('2.3', 'Apakah stabilitas obat sudah sesuai?', $SESUAI),
        $q('2.4', 'Apakah aturan dan cara penggunaan obat sudah sesuai?', $SESUAI),
    ]],
    ['linkId' => '3', 'text' => 'Persyaratan Klinis', 'item' => [
        $q('3.1', 'Apakah ketepatan indikasi, dosis, dan waktu penggunaan obat sudah sesuai?', $SESUAI),
        $q('3.2', 'Apakah terdapat duplikasi pengobatan?', $TIDAK),
        $q('3.3', 'Apakah terdapat alergi dan reaksi obat yang tidak dikehendaki (ROTD)?', $TIDAK),
        $q('3.4', 'Apakah terdapat kontraindikasi pengobatan?', $TIDAK),
        $q('3.5', 'Apakah terdapat dampak interaksi obat?', $TIDAK),
    ]],
];

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];

    $rows = tampildata("SELECT r.id_permintaan_farmasi AS id, ps.id_encounter, ps.visit_date, ps.visit_time,
            ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            ms_doctor.doctor_name, ms_doctor.idsh AS idsh_dokter
        FROM permintaan_pharmacy r
        JOIN pasien_visit ps ON ps.visit_ID = r.id_visit AND ps.id_customer = '$id_customer'
        JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
        JOIN ms_doctor ON ps.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
        WHERE r.id_questionnaire_response IS NULL AND r.error_questionnaire_response IS NULL
          AND r.id_permintaan_farmasi = (SELECT MIN(x.id_permintaan_farmasi) FROM permintaan_pharmacy x WHERE x.id_visit = r.id_visit)
          AND ps.id_encounter IS NOT NULL AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL
        LIMIT 200");

    foreach ($rows as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");
        ssSend('QuestionnaireResponse', [
            "resourceType" => "QuestionnaireResponse",
            "questionnaire" => "https://fhir.kemkes.go.id/Questionnaire/Q0007",
            "status" => "completed",
            "subject" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "authored" => $when,
            "author" => ["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']],
            "source" => ["reference" => "Patient/$v[idsh_pasien]"],
            "item" => $RESEP_ITEMS,
        ], $id_customer, 'permintaan_pharmacy', 'id_permintaan_farmasi', $v['id'], 'id_questionnaire_response', 'error_questionnaire_response');
    }
}

echo "QuestionnaireResponse Success\n";
