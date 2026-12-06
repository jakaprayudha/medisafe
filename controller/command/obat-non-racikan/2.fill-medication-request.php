<?php
require_once __DIR__ . '/../../../database/connect.php';
require_once __DIR__ . '/../../satusehat/variable.php';

function tampildata($query)
{
    global $koneksi;
    $result = mysqli_query($koneksi, $query);
    $rows = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $rows[] = $row;
    }
    return $rows;
}

$clinics = tampildata("SELECT * FROM setting_satusehat where client_id is not null and client_secret is not null and organization_id is not null");

foreach ($clinics as $clinic) {
    $id_customer = $clinic['id_customer'];
    $organizationId = getSetting('organization_id', $id_customer);

    $drugs = tampildata("SELECT d.id_pharmacy_details, d.signa, d.qty, d.created_at, m.pharmacy_name_generic AS nama, m.medication_id, ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien, ms_doctor.doctor_name AS nama_dokter, ms_doctor.idsh AS idsh_dokter, pv.id_encounter, pv.id_condition, pv.status_rawatinap FROM permintaan_pharmacy_details d JOIN permintaan_pharmacy r ON r.id_permintaan_farmasi = d.id_permintaan_farmasi JOIN ms_pharmacy m ON m.id_pharmacy = d.id_pharmacy JOIN pasien_visit pv ON pv.visit_ID = r.id_visit JOIN ms_patient ON ms_patient.id_patient = pv.id_patient JOIN ms_doctor ON pv.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%') WHERE r.id_customer = '$id_customer' AND r.tipe_obat = 'Non Racikan' AND d.medication_request_id IS NULL AND d.error_medication_request IS NULL AND m.medication_id IS NOT NULL AND pv.id_encounter IS NOT NULL AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL LIMIT 200");

    foreach ($drugs as $drug) {
        $id_drug = $drug['id_pharmacy_details'];

        $date_time = new DateTime($drug['created_at']);

        // Set the desired timezone (Asia/Jakarta, which is +07:00)
        $timezone = new DateTimeZone('Asia/Jakarta');
        $date_time->setTimezone($timezone);

        // Format the DateTime object to ISO 8601 format with timezone offset
        $validityPeriodStartAt = $date_time->format('Y-m-d\TH:i:sP');

        // Calculate validityPeriodEndAt as 3 days after validityPeriodStartAt
        $date_time_end = clone $date_time;
        $date_time_end->modify('+3 days');
        $validityPeriodEndAt = $date_time_end->format('Y-m-d\TH:i:sP');

        $jsonData = json_encode([
            "resourceType" => "MedicationRequest",
            "identifier" => [
                [
                    "system" => "http://sys-ids.kemkes.go.id/prescription/$organizationId",
                    "use" => "official",
                    "value" => "$organizationId"
                ],
                [
                    "system" => "http://sys-ids.kemkes.go.id/prescription-item/$organizationId",
                    "use" => "official",
                    "value" => "$organizationId"
                ]
            ],
            "status" => "completed",
            "intent" => "order",
            "category" => [
                [
                    "coding" => [
                        [
                            "system" => "http://terminology.hl7.org/CodeSystem/medicationrequest-category",
                            "code" => $drug['status_rawatinap'] == 1 ? 'inpatient' : 'outpatient',
                            "display" => $drug['status_rawatinap'] == 1 ? 'Inpatient' : 'Outpatient'
                        ]
                    ]
                ]
            ],
            "priority" => "routine",
            "medicationReference" => [
                "reference" => "Medication/$drug[medication_id]",
                "display" => "$drug[nama]"
            ],
            "subject" => [
                "reference" => "Patient/$drug[idsh_pasien]",
                "display" => "$drug[nama_pasien]"
            ],
            "encounter" => [
                "reference" => "Encounter/$drug[id_encounter]"
            ],
            "authoredOn" => "$validityPeriodStartAt",
            "requester" => [
                "reference" => "Practitioner/$drug[idsh_dokter]",
                "display" => "$drug[nama_dokter]"
            ],
            "reasonReference" => [
                [
                    "reference" => "Condition/$drug[id_condition]",
                ]
            ],
            "courseOfTherapyType" => [
                "coding" => [
                    [
                        "system" => "http://terminology.hl7.org/CodeSystem/medicationrequest-course-of-therapy",
                        "code" => "continuous",
                        "display" => "Continuing long term therapy"
                    ]
                ]
            ],
            "dosageInstruction" => [
                [
                    "sequence" => 1,
                    "additionalInstruction" => [
                        [
                            "coding" => [
                                [
                                    "system" => "http://snomed.info/sct",
                                    "code" => "418577003",
                                    "display" => "Take at regular intervals. Complete the prescribed course unless otherwise directed"
                                ]
                            ]
                        ]
                    ],
                    "patientInstruction" => "$drug[signa]",
                    "doseAndRate" => [
                        [
                            "type" => [
                                "coding" => [
                                    [
                                        "system" => "http://terminology.hl7.org/CodeSystem/dose-rate-type",
                                        "code" => "ordered",
                                        "display" => "Ordered"
                                    ]
                                ]
                            ],
                            "doseQuantity" => [
                                "value" => floatval($drug['qty']),
                                "unit" => "TAB",
                                "system" => "http://terminology.hl7.org/CodeSystem/v3-orderableDrugForm",
                                "code" => "TAB"
                            ]
                        ]
                    ]
                ]
            ],
            "dispenseRequest" => [
                "dispenseInterval" => [
                    "value" => 1,
                    "unit" => "days",
                    "system" => "http://unitsofmeasure.org",
                    "code" => "d"
                ],
                "validityPeriod" => [
                    "start" => "$validityPeriodStartAt",
                    "end" => "$validityPeriodEndAt"
                ],
                "numberOfRepeatsAllowed" => 0,
                "quantity" => [
                    "value" => floatval($drug['qty']),
                    "unit" => "TAB",
                    "system" => "http://terminology.hl7.org/CodeSystem/v3-orderableDrugForm",
                    "code" => "TAB"
                ],
                "expectedSupplyDuration" => [
                    "value" => 30,
                    "unit" => "days",
                    "system" => "http://unitsofmeasure.org",
                    "code" => "d"
                ],
                "performer" => [
                    "reference" => "Organization/$organizationId"
                ]
            ]
        ]);

        $url = $fhirUrl . "/MedicationRequest";

        $token = json_decode(generateToken($id_customer), true);

        $headers = [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token['access_token']
        ];

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');

        $response = curl_exec($ch);

        if (curl_errno($ch)) {
            echo 'cURL error: ' . curl_error($ch);
            die;
        }

        curl_close($ch);

        $dataMedication = json_decode($response, true);

        $idMedication = $dataMedication['id'] ?? null;
        if (!$idMedication) {
            $errorList = '';
            foreach ($dataMedication['issue'] ?? [] as $issue) {
                $errorList .= ($issue['details']['text'] ?? '') . '; ';
            }
            $error = mysqli_escape_string($koneksi, $errorList ?: 'Unknown error');
            // Log error to satusehat_log
            $resourceType = 'MedicationRequest';
            $referenceId = $id_drug;
            $status = 'error';
            $message = mysqli_escape_string($koneksi, $response);
            mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, id_customer, status, message) VALUES ('$resourceType', '$referenceId', '$id_customer', '$status', '$message')");
            mysqli_query($koneksi, "UPDATE permintaan_pharmacy_details SET error_medication_request='$error' WHERE id_pharmacy_details='$id_drug'");
            echo "Failed to create MedicationRequest for detail ID: $id_drug. Error: $error\n";
            continue;
        }

        // Log success to satusehat_log
        $resourceType = 'MedicationRequest';
        $referenceId = $id_drug;
        $resourceId = $idMedication;
        $status = 'success';
        $message = mysqli_escape_string($koneksi, $response);
        mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, resource_id, id_customer, status, message) VALUES ('$resourceType', '$referenceId', '$resourceId', '$id_customer', '$status', '$message')");
        // update data
        mysqli_query($koneksi, "UPDATE permintaan_pharmacy_details SET medication_request_id='$idMedication' WHERE id_pharmacy_details='$id_drug'");
        echo "Created MedicationRequest with ID: $idMedication for detail ID: $id_drug\n";
    }
}

echo "MedicationRequest Success\n";
