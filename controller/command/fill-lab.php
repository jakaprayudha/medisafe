<?php
// Lab chain: ServiceRequest -> Specimen -> Observation -> DiagnosticReport, one of each per visit_inspection
// (the lab order). Each stage needs the previous stage's id, so one run walks a fresh order all the way through.
// Needs the Encounter already sent. LOINC comes from laboratorium_detail.loinc_code (orders without it are skipped).
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/ss-send.php';

function labRows($id_customer, $where)
{
    return tampildata("SELECT vi.id_inspection, vi.inspection_name, vi.inspection_note, vi.id_service_request, vi.id_specimen, vi.id_observation,
            COALESCE(vi.inspection_date, ps.visit_date) AS tgl, ps.visit_time, ps.id_encounter, MAX(ld.loinc_code) AS loinc_code,
            ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            ms_doctor.doctor_name, ms_doctor.idsh AS idsh_dokter,
            (SELECT GROUP_CONCAT(CONCAT(li.assemen, ': ', lr.hasil) SEPARATOR '; ') FROM laboratorium_result lr
               JOIN laboratorium_item li ON li.id = lr.id_item
               WHERE lr.id_inspection = vi.id_inspection AND TRIM(IFNULL(lr.hasil,'')) <> '') AS hasil
        FROM visit_inspection vi
        JOIN pasien_visit ps ON ps.visit_ID = vi.id_visit AND ps.id_customer = vi.id_customer
        JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
        JOIN ms_doctor ON ps.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
        JOIN laboratorium_detail ld ON ld.assemen = vi.inspection_name AND ld.loinc_code IS NOT NULL AND ld.loinc_code <> ''
        WHERE vi.id_customer = '$id_customer' AND ps.id_encounter IS NOT NULL
          AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL AND $where
        GROUP BY vi.id_inspection
        LIMIT 200");
}

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];
    $org = getSetting('organization_id', $id_customer);
    $send = fn($res, $payload, $v, $idCol, $errCol) =>
    ssSend($res, $payload, $id_customer, 'visit_inspection', 'id_inspection', $v['id_inspection'], $idCol, $errCol);
    $subject = fn($v) => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']];
    $loinc = fn($v) => ["coding" => [["system" => "http://loinc.org", "code" => $v['loinc_code'], "display" => $v['inspection_name']]], "text" => $v['inspection_name']];

    // ServiceRequest
    foreach (labRows($id_customer, "vi.id_service_request IS NULL AND vi.error_service_request IS NULL") as $v) {
        $when = ssIso("$v[tgl] $v[visit_time]");
        $send('ServiceRequest', [
            "resourceType" => "ServiceRequest",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/servicerequest/$org", "value" => "LAB-$v[id_inspection]"]],
            "status" => "active",
            "intent" => "original-order",
            "priority" => "routine",
            "category" => [["coding" => [["system" => "http://snomed.info/sct", "code" => "108252007", "display" => "Laboratory procedure"]]]],
            "code" => $loinc($v),
            "subject" => $subject($v),
            "encounter" => ["reference" => "Encounter/$v[id_encounter]", "display" => "Permintaan $v[inspection_name] $v[nama_pasien]"],
            "occurrenceDateTime" => $when,
            "authoredOn" => $when,
            "requester" => ["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']],
            "performer" => [["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']]],
            "reasonCode" => [["text" => $v['inspection_note'] ?: $v['inspection_name']]],
        ], $v, 'id_service_request', 'error_service_request');
    }

    // Specimen: ponytail: every order is typed "Blood specimen"; add a specimen-type column on laboratorium_detail for urine/stool etc.
    foreach (labRows($id_customer, "vi.id_service_request IS NOT NULL AND vi.id_specimen IS NULL AND vi.error_specimen IS NULL") as $v) {
        $when = ssIso("$v[tgl] $v[visit_time]");
        $send('Specimen', [
            "resourceType" => "Specimen",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/specimen/$org", "value" => "SPC-$v[id_inspection]", "assigner" => ["reference" => "Organization/$org"]]],
            "status" => "available",
            "type" => ["coding" => [["system" => "http://snomed.info/sct", "code" => "119297000", "display" => "Blood specimen"]]],
            "collection" => [
                "collectedDateTime" => $when,
                "extension" => [["url" => "https://fhir.kemkes.go.id/r4/StructureDefinition/CollectorOrganization", "valueReference" => ["reference" => "Organization/$org"]]],
            ],
            "subject" => $subject($v),
            "request" => [["reference" => "ServiceRequest/$v[id_service_request]"]],
            "receivedTime" => $when,
        ], $v, 'id_specimen', 'error_specimen');
    }

    // Observation (only once results were entered; the result list goes in valueString)
    foreach (
        labRows($id_customer, "vi.id_specimen IS NOT NULL AND vi.id_observation IS NULL AND vi.error_observation IS NULL
            AND EXISTS (SELECT 1 FROM laboratorium_result r WHERE r.id_inspection = vi.id_inspection AND TRIM(IFNULL(r.hasil,'')) <> '')") as $v
    ) {
        $when = ssIso("$v[tgl] $v[visit_time]");
        $send('Observation', [
            "resourceType" => "Observation",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/observation/$org", "value" => "LABOBS-$v[id_inspection]"]],
            "status" => "final",
            "category" => [["coding" => [["system" => "http://terminology.hl7.org/CodeSystem/observation-category", "code" => "laboratory", "display" => "Laboratory"]]]],
            "code" => $loinc($v),
            "subject" => ["reference" => "Patient/$v[idsh_pasien]"],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "effectiveDateTime" => $when,
            "issued" => $when,
            "performer" => [["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']], ["reference" => "Organization/$org"]],
            "specimen" => ["reference" => "Specimen/$v[id_specimen]"],
            "basedOn" => [["reference" => "ServiceRequest/$v[id_service_request]"]],
            "valueString" => $v['hasil'],
        ], $v, 'id_observation', 'error_observation');
    }

    // DiagnosticReport
    foreach (labRows($id_customer, "vi.id_observation IS NOT NULL AND vi.id_diagnostic_report IS NULL AND vi.error_diagnostic_report IS NULL") as $v) {
        $when = ssIso("$v[tgl] $v[visit_time]");
        $send('DiagnosticReport', [
            "resourceType" => "DiagnosticReport",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/diagnostic/$org/lab", "use" => "official", "value" => "LABDR-$v[id_inspection]"]],
            "status" => "final",
            "category" => [["coding" => [["system" => "http://terminology.hl7.org/CodeSystem/v2-0074", "code" => "CH", "display" => "Chemistry"]]]],
            "code" => $loinc($v),
            "subject" => ["reference" => "Patient/$v[idsh_pasien]"],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "effectiveDateTime" => $when,
            "issued" => $when,
            "performer" => [["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']], ["reference" => "Organization/$org"]],
            "result" => [["reference" => "Observation/$v[id_observation]"]],
            "specimen" => [["reference" => "Specimen/$v[id_specimen]"]],
            "basedOn" => [["reference" => "ServiceRequest/$v[id_service_request]"]],
            "conclusion" => $v['hasil'],
        ], $v, 'id_diagnostic_report', 'error_diagnostic_report');
    }
}

echo "Lab Success\n";
