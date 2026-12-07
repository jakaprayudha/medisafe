<?php
// Visit-level ClinicalImpression, CarePlan, Composition and Procedure. All need the Encounter + Condition
// already sent (fill-encounter.php, fill-condition.php).
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/ss-send.php';

function visitRows($id_customer, $where, $extraSelect = '', $extraJoin = '')
{
    return tampildata("SELECT ps.id_visit, ps.id_encounter, ps.id_condition, ps.visit_date, ps.visit_time,
            ps.anamnesa, ps.pemeriksaan_fisik, ps.diagnosa, ps.tindakan, ps.edukasi, ps.rencana_tindak_lanjut,
            ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            ms_doctor.doctor_name, ms_doctor.idsh AS idsh_dokter, icd_10.icd10 AS icd_name $extraSelect
        FROM pasien_visit ps
        JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
        JOIN ms_doctor ON ps.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
        JOIN icd_10 ON icd_10.code = ps.diagnosa
        $extraJoin
        WHERE ps.is_masuk_ruangan = 1 AND ps.id_customer = '$id_customer'
          AND ps.id_encounter IS NOT NULL AND ps.id_condition IS NOT NULL
          AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL AND $where
        LIMIT 200");
}

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];
    $org = getSetting('organization_id', $id_customer);

    // ClinicalImpression
    foreach (visitRows($id_customer, "ps.id_clinical_impression IS NULL AND ps.error_clinical_impression IS NULL") as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");
        ssSend('ClinicalImpression', [
            "resourceType" => "ClinicalImpression",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/clinicalimpression/$org", "use" => "official", "value" => "CI-$v[id_visit]"]],
            "status" => "completed",
            "description" => trim(($v['anamnesa'] ?? '') . ' ' . ($v['pemeriksaan_fisik'] ?? '')) ?: $v['icd_name'],
            "subject" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "effectiveDateTime" => $when,
            "date" => $when,
            "assessor" => ["reference" => "Practitioner/$v[idsh_dokter]"],
            "problem" => [["reference" => "Condition/$v[id_condition]"]],
            "summary" => $v['icd_name'],
            "finding" => [["itemCodeableConcept" => ["coding" => [[
                "system" => "http://hl7.org/fhir/sid/icd-10",
                "code" => $v['diagnosa'],
                "display" => $v['icd_name'],
            ]]], "itemReference" => ["reference" => "Condition/$v[id_condition]"]]],
        ], $id_customer, 'pasien_visit', 'id_visit', $v['id_visit'], 'id_clinical_impression', 'error_clinical_impression');
    }

    // CarePlan (only when the doctor wrote a plan / education)
    foreach (visitRows($id_customer, "ps.id_careplan IS NULL AND ps.error_careplan IS NULL AND (TRIM(IFNULL(ps.rencana_tindak_lanjut,'')) <> '' OR TRIM(IFNULL(ps.edukasi,'')) <> '')") as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");
        ssSend('CarePlan', [
            "resourceType" => "CarePlan",
            "identifier" => [["system" => "http://sys-ids.kemkes.go.id/careplan/$org", "use" => "official", "value" => "CP-$v[id_visit]"]],
            "status" => "active",
            "intent" => "plan",
            "category" => [["coding" => [[
                "system" => "http://snomed.info/sct",
                "code" => "736353004",
                "display" => "Inpatient care plan",
            ]]]],
            "title" => "Rencana Tindak Lanjut",
            "description" => trim(($v['rencana_tindak_lanjut'] ?? '') . ' ' . ($v['edukasi'] ?? '')),
            "subject" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "created" => $when,
            "author" => ["reference" => "Practitioner/$v[idsh_dokter]"],
            "addresses" => [["reference" => "Condition/$v[id_condition]"]],
        ], $id_customer, 'pasien_visit', 'id_visit', $v['id_visit'], 'id_careplan', 'error_careplan');
    }

    // Composition (visit summary: diagnosis + ringkasan)
    foreach (visitRows($id_customer, "ps.id_composition IS NULL AND ps.error_                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    IS NULL") as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");
        ssSend('Composition', [
            "resourceType" => "Composition",
            "identifier" => ["system" => "http://sys-ids.kemkes.go.id/composition/$org", "value" => "COMP-$v[id_visit]"],
            "status" => "final",
            "type" => ["coding" => [[
                "system" => "http://loinc.org",
                "code" => "18842-5",
                "display" => "Discharge summary",
            ]]],
            "category" => [["coding" => [[
                "system" => "http://loinc.org",
                "code" => "LP173421-1",
                "display" => "Report",
            ]]]],
            "subject" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "date" => $when,
            "author" => [["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']]],
            "title" => "Resume Medis",
            "custodian" => ["reference" => "Organization/$org"],
            "section" => [[
                "code" => ["coding" => [[
                    "system" => "http://loinc.org",
                    "code" => "11535-2",
                    "display" => "Hospital discharge Dx Narrative",
                ]]],
                "title" => "Diagnosis",
                "text" => ["status" => "additional", "div" => "<div xmlns=\"http://www.w3.org/1999/xhtml\">" . htmlspecialchars($v['icd_name']) . "</div>"],
                "entry" => [["reference" => "Condition/$v[id_condition]"]],
            ]],
        ], $id_customer, 'pasien_visit', 'id_visit', $v['id_visit'], 'id_composition', 'error_composition');
    }

    // Procedure: ponytail: matches free-text pasien_visit.tindakan to icd_09.nama (exact, case-insensitive);
    // visits whose tindakan isn't an exact ICD-9 name are skipped. Add a visit→icd_09 link table for real coverage.
    foreach (visitRows($id_customer, "ps.id_procedure IS NULL AND ps.error_procedure IS NULL", ", icd_09.kode AS icd9_code, icd_09.nama AS icd9_name", "JOIN icd_09 ON LOWER(TRIM(icd_09.nama)) = LOWER(TRIM(ps.tindakan))") as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");
        ssSend('Procedure', [
            "resourceType" => "Procedure",
            "status" => "completed",
            "category" => ["coding" => [[
                "system" => "http://snomed.info/sct",
                "code" => "103693007",
                "display" => "Diagnostic procedure",
            ]]],
            "code" => ["coding" => [[
                "system" => "http://hl7.org/fhir/sid/icd-9-cm",
                "code" => $v['icd9_code'],
                "display" => $v['icd9_name'],
            ]]],
            "subject" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
            "performedPeriod" => ["start" => $when, "end" => $when],
            "performer" => [["actor" => ["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']]]],
            "reasonCode" => [["coding" => [[
                "system" => "http://hl7.org/fhir/sid/icd-10",
                "code" => $v['diagnosa'],
                "display" => $v['icd_name'],
            ]]]],
        ], $id_customer, 'pasien_visit', 'id_visit', $v['id_visit'], 'id_procedure', 'error_procedure');
    }
}

echo "Clinical summary Success\n";
