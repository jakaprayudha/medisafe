<?php
// Racikan (compounded) prescriptions → Medication (with ingredient[]) → MedicationRequest
// → MedicationDispense → MedicationStatement, one of each per permintaan_pharmacy header.
// Stages run in order so a header can go through the whole chain in one run.
require_once __DIR__ . '/../../../database/connect.php';
require_once __DIR__ . '/../../satusehat/variable.php';
require_once __DIR__ . '/../ss-send.php';

const RCK_T = 'permintaan_pharmacy';
const RCK_K = 'id_permintaan_farmasi';

function rckHeaders($id_customer, $where)
{
    // every ingredient must already be KFA-mapped (ms_pharmacy.medication_id, see mapping-obat.php)
    return tampildata("SELECT r.id_permintaan_farmasi AS id, r.rck_nama, r.rck_jumlah, r.rck_satuan, r.rck_signa,
            r.created_at, r.medication_id, r.medication_request_id,
            pv.id_encounter, pv.id_condition, pv.status_rawatinap,
            ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            ms_doctor.doctor_name AS nama_dokter, ms_doctor.idsh AS idsh_dokter
        FROM permintaan_pharmacy r
        JOIN pasien_visit pv ON pv.visit_ID = r.id_visit
        JOIN ms_patient ON ms_patient.id_patient = pv.id_patient
        JOIN ms_doctor ON pv.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
        WHERE r.id_customer = '$id_customer' AND r.tipe_obat = 'Racikan'
          AND pv.id_encounter IS NOT NULL AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL
          AND EXISTS (SELECT 1 FROM permintaan_pharmacy_details d WHERE d.id_permintaan_farmasi = r.id_permintaan_farmasi)
          AND NOT EXISTS (SELECT 1 FROM permintaan_pharmacy_details d JOIN ms_pharmacy m ON m.id_pharmacy = d.id_pharmacy
                          WHERE d.id_permintaan_farmasi = r.id_permintaan_farmasi AND m.medication_id IS NULL)
          AND $where
        LIMIT 200");
}

function rckQty($r)
{
    return [
        "value" => floatval($r['rck_jumlah']),
        "unit" => $r['rck_satuan'] ?: 'TAB',
        "system" => "http://terminology.hl7.org/CodeSystem/v3-orderableDrugForm",
        "code" => "TAB", // ponytail: fixed form code; map rck_satuan → orderableDrugForm if SatuSehat rejects
    ];
}

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];
    $org = getSetting('organization_id', $id_customer);
    $location = getLocation($id_customer);

    // 1. Medication (compound)
    foreach (rckHeaders($id_customer, "r.medication_id IS NULL AND r.error_medication IS NULL") as $r) {
        $ingredients = [];
        foreach (tampildata("SELECT m.medication_id, m.kfa_code, m.pharmacy_name_generic AS nama, d.qty_racik FROM permintaan_pharmacy_details d JOIN ms_pharmacy m ON m.id_pharmacy = d.id_pharmacy WHERE d.id_permintaan_farmasi = '$r[id]'") as $i) {
            $ingredients[] = [
                "itemCodeableConcept" => ["coding" => [[
                    "system" => "http://sys-ids.kemkes.go.id/kfa",
                    "code" => $i['kfa_code'],
                    "display" => $i['nama'],
                ]]],
                "isActive" => true,
                "strength" => ["numerator" => [
                    "value" => floatval($i['qty_racik']),
                    "system" => "http://unitsofmeasure.org",
                    "code" => "mg",
                ], "denominator" => [
                    "value" => 1,
                    "system" => "http://terminology.hl7.org/CodeSystem/v3-orderableDrugForm",
                    "code" => "TAB",
                ]],
            ];
        }
        // ponytail: ingredient unit assumed mg; ms_pharmacy has no per-drug strength unit
        ssSend('Medication', [
            "resourceType" => "Medication",
            "meta" => ["profile" => ["https://fhir.kemkes.go.id/r4/StructureDefinition/Medication"]],
            "identifier" => [[
                "system" => "http://sys-ids.kemkes.go.id/medication/$org",
                "use" => "official",
                "value" => "RCK-$r[id]",
            ]],
            "code" => ["text" => $r['rck_nama'] ?: "Racikan $r[id]"],
            "status" => "active",
            "manufacturer" => ["reference" => "Organization/$org"],
            "form" => ["coding" => [[
                "system" => "http://terminology.kemkes.go.id/CodeSystem/medication-form",
                "code" => "BS066",
                "display" => "Tablet",
            ]]],
            "ingredient" => $ingredients,
            "extension" => [[
                "url" => "https://fhir.kemkes.go.id/r4/StructureDefinition/MedicationType",
                "valueCodeableConcept" => ["coding" => [[
                    "system" => "http://terminology.kemkes.go.id/CodeSystem/medication-type",
                    "code" => "SD",
                    "display" => "Gives",
                ]]],
            ]],
        ], $id_customer, RCK_T, RCK_K, $r['id'], 'medication_id', 'error_medication');
    }

    // 2. MedicationRequest
    foreach (rckHeaders($id_customer, "r.medication_id IS NOT NULL AND r.medication_request_id IS NULL AND r.error_medication_request IS NULL AND pv.id_condition IS NOT NULL") as $r) {
        $start = ssIso($r['created_at']);
        $end = ssIso($r['created_at'] . ' +3 days');
        $inpatient = $r['status_rawatinap'] == 1;
        ssSend('MedicationRequest', [
            "resourceType" => "MedicationRequest",
            "identifier" => [
                ["system" => "http://sys-ids.kemkes.go.id/prescription/$org", "use" => "official", "value" => "RCK-$r[id]"],
                ["system" => "http://sys-ids.kemkes.go.id/prescription-item/$org", "use" => "official", "value" => "RCK-$r[id]-1"],
            ],
            "status" => "completed",
            "intent" => "order",
            "category" => [["coding" => [[
                "system" => "http://terminology.hl7.org/CodeSystem/medicationrequest-category",
                "code" => $inpatient ? 'inpatient' : 'outpatient',
                "display" => $inpatient ? 'Inpatient' : 'Outpatient',
            ]]]],
            "priority" => "routine",
            "medicationReference" => ["reference" => "Medication/$r[medication_id]", "display" => $r['rck_nama']],
            "subject" => ["reference" => "Patient/$r[idsh_pasien]", "display" => $r['nama_pasien']],
            "encounter" => ["reference" => "Encounter/$r[id_encounter]"],
            "authoredOn" => $start,
            "requester" => ["reference" => "Practitioner/$r[idsh_dokter]", "display" => $r['nama_dokter']],
            "reasonReference" => [["reference" => "Condition/$r[id_condition]"]],
            "dosageInstruction" => [[
                "sequence" => 1,
                "patientInstruction" => (string) $r['rck_signa'],
                "doseAndRate" => [["type" => ["coding" => [[
                    "system" => "http://terminology.hl7.org/CodeSystem/dose-rate-type",
                    "code" => "ordered",
                    "display" => "Ordered",
                ]]], "doseQuantity" => rckQty($r)]],
            ]],
            "dispenseRequest" => [
                "validityPeriod" => ["start" => $start, "end" => $end],
                "numberOfRepeatsAllowed" => 0,
                "quantity" => rckQty($r),
                "performer" => ["reference" => "Organization/$org"],
            ],
        ], $id_customer, RCK_T, RCK_K, $r['id'], 'medication_request_id', 'error_medication_request');
    }

    // 3. MedicationDispense
    foreach (rckHeaders($id_customer, "r.medication_request_id IS NOT NULL AND r.medication_dispense_id IS NULL AND r.error_medication_dispense IS NULL") as $r) {
        $start = ssIso($r['created_at']);
        $inpatient = $r['status_rawatinap'] == 1;
        ssSend('MedicationDispense', [
            "resourceType" => "MedicationDispense",
            "identifier" => [
                ["system" => "http://sys-ids.kemkes.go.id/prescription/$org", "use" => "official", "value" => "RCK-$r[id]"],
                ["system" => "http://sys-ids.kemkes.go.id/prescription-item/$org", "use" => "official", "value" => "RCK-$r[id]-1"],
            ],
            "status" => "completed",
            "category" => ["coding" => [[
                "system" => "http://terminology.hl7.org/fhir/CodeSystem/medicationdispense-category",
                "code" => $inpatient ? 'inpatient' : 'outpatient',
                "display" => $inpatient ? 'Inpatient' : 'Outpatient',
            ]]],
            "medicationReference" => ["reference" => "Medication/$r[medication_id]", "display" => $r['rck_nama']],
            "subject" => ["reference" => "Patient/$r[idsh_pasien]", "display" => $r['nama_pasien']],
            "context" => ["reference" => "Encounter/$r[id_encounter]"],
            "performer" => [["actor" => ["reference" => "Practitioner/$r[idsh_dokter]", "display" => $r['nama_dokter']]]],
            "location" => ["reference" => "Location/$location[id]", "display" => $location['display']],
            "authorizingPrescription" => [["reference" => "MedicationRequest/$r[medication_request_id]"]],
            "quantity" => rckQty($r),
            "whenPrepared" => $start,
            "whenHandedOver" => $start,
            "dosageInstruction" => [["sequence" => 1, "text" => (string) $r['rck_signa']]],
        ], $id_customer, RCK_T, RCK_K, $r['id'], 'medication_dispense_id', 'error_medication_dispense');
    }

    // 4. MedicationStatement
    foreach (rckHeaders($id_customer, "r.medication_request_id IS NOT NULL AND r.medication_statement_id IS NULL AND r.error_medication_statement IS NULL") as $r) {
        $start = ssIso($r['created_at']);
        ssSend('MedicationStatement', [
            "resourceType" => "MedicationStatement",
            "status" => "completed",
            "category" => ["coding" => [[
                "system" => "http://terminology.hl7.org/CodeSystem/medication-statement-category",
                "code" => "outpatient",
                "display" => "Outpatient",
            ]]],
            "medicationReference" => ["reference" => "Medication/$r[medication_id]", "display" => $r['rck_nama']],
            "subject" => ["reference" => "Patient/$r[idsh_pasien]", "display" => $r['nama_pasien']],
            "dosage" => [["text" => (string) $r['rck_signa']]],
            "effectiveDateTime" => $start,
            "dateAsserted" => $start,
            "informationSource" => ["reference" => "Patient/$r[idsh_pasien]", "display" => $r['nama_pasien']],
            "context" => ["reference" => "Encounter/$r[id_encounter]"],
        ], $id_customer, RCK_T, RCK_K, $r['id'], 'medication_statement_id', 'error_medication_statement');
    }
}

echo "Racikan Success\n";
