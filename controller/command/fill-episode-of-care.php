<?php
// EpisodeOfCare: one per (patient, clinic), opened at the patient's first sent Encounter.
// ponytail: generic HL7 type "hacc"; swap for a program code (PRB, TB...) if a program needs its own episode.
// Encounters already sent are not updated to point at it (needs PUT per Encounter).
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/ss-send.php';

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];
    $org = getSetting('organization_id', $id_customer);

    mysqli_query($koneksi, "INSERT IGNORE INTO satusehat_episode_of_care (id_patient, id_customer)
        SELECT DISTINCT ps.id_patient, '$id_customer' FROM pasien_visit ps
        JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
        WHERE ps.id_customer = '$id_customer' AND ps.id_encounter IS NOT NULL AND ms_patient.idsh IS NOT NULL");

    $rows = tampildata("SELECT t.id, ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            (SELECT MIN(CONCAT(p.visit_date, ' ', p.visit_time)) FROM pasien_visit p WHERE p.id_patient = t.id_patient AND p.id_customer = t.id_customer AND p.id_encounter IS NOT NULL) AS mulai
        FROM satusehat_episode_of_care t
        JOIN ms_patient ON ms_patient.id_patient = t.id_patient
        WHERE t.id_customer = '$id_customer' AND t.id_episode_of_care IS NULL AND t.error_episode_of_care IS NULL
        LIMIT 200");

    foreach ($rows as $v) {
        ssSend('EpisodeOfCare', [
            "resourceType" => "EpisodeOfCare",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/episode-of-care/$org", "value" => "EOC-$v[id]"]],
            "status" => "active",
            "type" => [["coding" => [["system" => "http://terminology.hl7.org/CodeSystem/episodeofcare-type", "code" => "hacc", "display" => "Home and Community Care"]]]],
            "patient" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "managingOrganization" => ["reference" => "Organization/$org"],
            "period" => ["start" => ssIso($v['mulai'])],
        ], $id_customer, 'satusehat_episode_of_care', 'id', $v['id'], 'id_episode_of_care', 'error_episode_of_care');
    }
}

echo "EpisodeOfCare Success\n";
