<?php
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/ss-send.php';

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];

    // alergi_obat wins over riwayat_alergi; skip empty / "tidak ada" style answers
    $visits = tampildata("SELECT ps.id_visit, ps.id_encounter, ps.visit_date, ps.visit_time,
            IF(TRIM(IFNULL(ps.alergi_obat,'')) NOT IN ('','-'), 'medication', 'environment') AS kategori,
            IF(TRIM(IFNULL(ps.alergi_obat,'')) NOT IN ('','-'), TRIM(ps.alergi_obat), TRIM(ps.riwayat_alergi)) AS alergi,
            ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            ms_doctor.doctor_name, ms_doctor.idsh AS idsh_dokter
        FROM pasien_visit ps
        JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
        JOIN ms_doctor ON ps.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
        WHERE ps.is_masuk_ruangan = 1 AND ps.id_customer = '$id_customer'
          AND ps.id_allergy IS NULL AND ps.error_allergy IS NULL
          AND ps.id_encounter IS NOT NULL AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL
          AND LOWER(IF(TRIM(IFNULL(ps.alergi_obat,'')) NOT IN ('','-'), TRIM(ps.alergi_obat), TRIM(IFNULL(ps.riwayat_alergi,''))))
              NOT IN ('', '-', 'tidak', 'tidak ada', 'tdk ada', 'tidak ada alergi', 'disangkal', 'none')
        LIMIT 200");

    foreach ($visits as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");

        // ponytail: free-text code only (no SNOMED allergen coding); add coding if SatuSehat rejects text-only
        ssSend('AllergyIntolerance', [
            "resourceType" => "AllergyIntolerance",
            "identifier" => [[
                "system" => "http://sys-ids.kemkes.go.id/allergy/" . getSetting('organization_id', $id_customer),
                "use" => "official",
                "value" => "ALG-" . $v['id_visit'],
            ]],
            "clinicalStatus" => ["coding" => [[
                "system" => "http://terminology.hl7.org/CodeSystem/allergyintolerance-clinical",
                "code" => "active", "display" => "Active",
            ]]],
            "verificationStatus" => ["coding" => [[
                "system" => "http://terminology.hl7.org/CodeSystem/allergyintolerance-verification",
                "code" => "confirmed", "display" => "Confirmed",
            ]]],
            "category" => [$v['kategori']],
            "code" => ["text" => $v['alergi']],
            "patient" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "recordedDate" => $when,
            "recorder" => ["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']],
        ], $id_customer, 'pasien_visit', 'id_visit', $v['id_visit'], 'id_allergy', 'error_allergy');
    }
}

echo "AllergyIntolerance Success\n";
