<?php
// Vital-sign Observations from pasien_visit, one per (visit, vital) tracked in satusehat_observation_vital.
// Needs the Encounter already sent (fill-encounter.php).
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/ss-send.php';

// code => [pasien_visit column, LOINC, display, UCUM unit]
$VITALS = [
    'sistole'    => ['sistole', '8480-6', 'Systolic blood pressure', 'mm[Hg]'],
    'diastole'   => ['diastole', '8462-4', 'Diastolic blood pressure', 'mm[Hg]'],
    'nadi'       => ['nadi', '8867-4', 'Heart rate', '/min'],
    'respirasi'  => ['respirasi', '9279-1', 'Respiratory rate', '/min'],
    'suhu'       => ['suhu', '8310-5', 'Body temperature', 'Cel'],
    'saturasi'   => ['saturasi', '59408-5', 'Oxygen saturation in Arterial blood by Pulse oximetry', '%'],
    'bb'         => ['berat_badan', '29463-7', 'Body weight', 'kg'],
    'tb'         => ['tinggi_badan', '8302-2', 'Body height', 'cm'],
];

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];
    $org = getSetting('organization_id', $id_customer);

    foreach ($VITALS as $code => [$col, $loinc, $display, $unit]) {
        $val = "CAST(REPLACE(ps.$col, ',', '.') AS DECIMAL(10,2))"; // "36,5" -> 36.5; text -> 0
        // register visits that have this vital (INSERT IGNORE keeps it idempotent)
        mysqli_query($koneksi, "INSERT IGNORE INTO satusehat_observation_vital (id_visit, id_customer, code)
            SELECT ps.id_visit, '$id_customer', '$code' FROM pasien_visit ps
            WHERE ps.is_masuk_ruangan = 1 AND ps.id_customer = '$id_customer' AND ps.id_encounter IS NOT NULL AND $val > 0");

        $rows = tampildata("SELECT t.id, ps.id_encounter, ps.visit_date, ps.visit_time, $val AS val,
                ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien, ms_doctor.idsh AS idsh_dokter
            FROM satusehat_observation_vital t
            JOIN pasien_visit ps ON ps.id_visit = t.id_visit
            JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
            JOIN ms_doctor ON ps.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
            WHERE t.code = '$code' AND t.id_customer = '$id_customer'
              AND t.id_observation IS NULL AND t.error_observation IS NULL
              AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL
            LIMIT 200");

        foreach ($rows as $v) {
            $when = ssIso("$v[visit_date] $v[visit_time]");
            ssSend('Observation', [
                "resourceType" => "Observation",
                "identifier" => [["system" => "http://sys-ids.kemkes.go.id/observation/$org", "value" => "OBS-$v[id]"]],
                "status" => "final",
                "category" => [["coding" => [[
                    "system" => "http://terminology.hl7.org/CodeSystem/observation-category",
                    "code" => "vital-signs", "display" => "Vital Signs",
                ]]]],
                "code" => ["coding" => [["system" => "http://loinc.org", "code" => $loinc, "display" => $display]]],
                "subject" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
                "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
                "effectiveDateTime" => $when,
                "issued" => $when,
                "performer" => [["reference" => "Practitioner/$v[idsh_dokter]"]],
                "valueQuantity" => ["value" => (float) $v['val'], "unit" => $unit, "system" => "http://unitsofmeasure.org", "code" => $unit],
            ], $id_customer, 'satusehat_observation_vital', 'id', $v['id'], 'id_observation', 'error_observation');
        }
    }
}

echo "Vital Observation Success\n";
