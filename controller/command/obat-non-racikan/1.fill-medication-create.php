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

    // kfa_code = 'NA' means mapping-obat.php found no KFA match
    $drugs = tampildata("SELECT id_pharmacy, kfa_code, pharmacy_name_generic AS nama, form_code, form_display FROM ms_pharmacy WHERE kfa_code IS NOT NULL AND kfa_code <> 'NA' AND medication_id IS NULL AND error_medication IS NULL AND id_customer = '$id_customer' LIMIT 200");

    foreach ($drugs as $drug) {
        $id_drug = $drug['id_pharmacy'];

        $jsonData = json_encode([
            "resourceType" => "Medication",
            "meta" => [
                "profile" => [
                    "https://fhir.kemkes.go.id/r4/StructureDefinition/Medication"
                ]
            ],
            "identifier" => [
                [
                    "system" => "http://sys-ids.kemkes.go.id/medication/$organizationId",
                    "use" => "official",
                    "value" => "$organizationId"
                ]
            ],
            "code" => [
                "coding" => [
                    [
                        "system" => "http://sys-ids.kemkes.go.id/kfa",
                        "code" => $drug['kfa_code'],
                        "display" => $drug['nama']
                    ]
                ]
            ],
            "status" => "active",
            "manufacturer" => [
                "reference" => "Organization/$organizationId"
            ],
            "form" => [
                "coding" => [
                    [
                        "system" => "http://terminology.kemkes.go.id/CodeSystem/medication-form",
                        "code" => $drug['form_code'] ?? 'BS066',
                        "display" => $drug['form_display'] ?? 'Tablet'
                    ]
                ]
            ],
            "extension" => [
                [
                    "url" => "https://fhir.kemkes.go.id/r4/StructureDefinition/MedicationType",
                    "valueCodeableConcept" => [
                        "coding" => [
                            [
                                "system" => "http://terminology.kemkes.go.id/CodeSystem/medication-type",
                                "code" => "NC",
                                "display" => "Non-compound"
                            ]
                        ]
                    ]
                ]
            ]
        ]);

        $url = $fhirUrl . "/Medication";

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
            $resourceType = 'Medication';
            $referenceId = $id_drug;
            $status = 'error';
            $message = mysqli_escape_string($koneksi, $response);
            mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, id_customer, status, message) VALUES ('$resourceType', '$referenceId', '$id_customer', '$status', '$message')");
            mysqli_query($koneksi, "UPDATE ms_pharmacy SET error_medication='$error' WHERE id_pharmacy='$id_drug'");
            echo "Failed to create Medication for pharmacy ID: $id_drug. Error: $error\n";
            continue;
        }

        // Log success to satusehat_log
        $resourceType = 'Medication';
        $referenceId = $id_drug;
        $resourceId = $idMedication;
        $status = 'success';
        $message = mysqli_escape_string($koneksi, $response);
        mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, resource_id, id_customer, status, message) VALUES ('$resourceType', '$referenceId', '$resourceId', '$id_customer', '$status', '$message')");
        // update data
        mysqli_query($koneksi, "UPDATE ms_pharmacy SET medication_id='$idMedication' WHERE id_pharmacy='$id_drug'");
        echo "Created Medication with ID: $idMedication for pharmacy ID: $id_drug\n";
    }
}

echo "Medication Success\n";
