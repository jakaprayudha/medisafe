<?php
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/ss-send.php';

use FuzzyWuzzy\Fuzz;
use FuzzyWuzzy\Process;

// Satu Sehat rejects AllergyIntolerance missing .category or .code.coding (RuleNumber 10075/10078).
// pasien_visit.alergi_obat / riwayat_alergi is free text that may list several substances, and FHIR
// models one allergen per resource, so: split into tokens, fuzzy-match each against ms_pharmacy rows
// that already have a KFA code, and send one resource per token (tracked in satusehat_allergy_intolerance).
// A token with no KFA match has nothing valid to submit, so it is parked as an error instead of sent.

function isNegativeAllergyPhrase($text)
{
    static $exact = ['-', '--', '(-)', 'n/a', 'na', '.', '0'];
    static $phrases = ['tidak ada', 'tdk ada', 'tidak ditemukan', 'tidak diketahui', 'tanpa alergi', 'disangkal', 'nihil', 'none', 'negatif'];

    $n = preg_replace('/\s+/', ' ', strtolower(trim($text)));
    if ($n === '' || in_array($n, $exact, true)) {
        return true;
    }
    foreach ($phrases as $p) {
        if (strpos($n, $p) !== false) {
            return true;
        }
    }
    return false;
}

function splitAllergySubstances($text)
{
    // comma, semicolon, slash, newline, or the standalone word "dan"
    $parts = preg_split('/[,;\/\r\n]+|\s+\bdan\b\s+/iu', trim((string) $text));
    $out = [];
    foreach ($parts as $part) {
        $part = trim($part, " \t\n\r\0\x0B.-");
        if ($part === '' || isNegativeAllergyPhrase($part)) {
            continue;
        }
        $out[strtolower($part)] = $part; // dedupe, case-insensitive
    }
    return array_values($out);
}

function resolveAllergyKfa($substance, array $byName)
{
    $search = strtoupper(trim($substance));
    $candidates = array_filter(array_keys($byName), fn($n) => levenshtein($search, $n) <= 15);
    if (!$candidates) {
        return null;
    }
    $fuzz = new Fuzz();
    $best = (new Process($fuzz))->extractOne($search, $candidates, null, [$fuzz, 'tokenSortRatio'], 80);
    // 80 (vs 53 for drug mapping): a wrong allergen code is more clinically sensitive
    return ($best && $best[1] >= 80) ? $byName[$best[0]] : null;
}

foreach (ssClinics() as $clinic) {
    $id_customer = $clinic['id_customer'];

    $byName = [];
    foreach (tampildata("SELECT pharmacy_name_generic AS nama, kfa_code FROM ms_pharmacy WHERE kfa_code IS NOT NULL AND kfa_code <> 'NA' AND id_customer = '$id_customer'") as $r) {
        $byName[strtoupper(trim($r['nama']))] ??= $r;
    }

    // visits with no tracking rows yet, or with a still-pending (no id, no error) row
    $visits = tampildata("SELECT ps.id_visit, ps.id_encounter, ps.visit_date, ps.visit_time,
            IF(TRIM(IFNULL(ps.alergi_obat,'')) NOT IN ('','-'), TRIM(ps.alergi_obat), TRIM(IFNULL(ps.riwayat_alergi,''))) AS alergi,
            ms_patient.idsh AS idsh_pasien, ms_patient.patient_name AS nama_pasien,
            ms_doctor.doctor_name, ms_doctor.idsh AS idsh_dokter
        FROM pasien_visit ps
        JOIN ms_patient ON ms_patient.id_patient = ps.id_patient
        JOIN ms_doctor ON ps.id_doctor LIKE CONCAT('%', ms_doctor.doctor_name, '%')
        WHERE ps.is_masuk_ruangan = 1 AND ps.id_customer = '$id_customer'
          AND ps.id_encounter IS NOT NULL AND ms_patient.idsh IS NOT NULL AND ms_doctor.idsh IS NOT NULL
          AND (TRIM(IFNULL(ps.alergi_obat,'')) NOT IN ('','-') OR TRIM(IFNULL(ps.riwayat_alergi,'')) NOT IN ('','-'))
          AND (NOT EXISTS (SELECT 1 FROM satusehat_allergy_intolerance t WHERE t.id_visit = ps.id_visit)
               OR EXISTS (SELECT 1 FROM satusehat_allergy_intolerance t WHERE t.id_visit = ps.id_visit
                          AND t.id_allergy_intolerance IS NULL AND t.error_allergy_intolerance IS NULL))
        LIMIT 200");

    foreach ($visits as $v) {
        $when = ssIso("$v[visit_date] $v[visit_time]");
        $idVisit = mysqli_real_escape_string($koneksi, $v['id_visit']);

        foreach (splitAllergySubstances($v['alergi']) as $substance) {
            $subEsc = mysqli_real_escape_string($koneksi, $substance);

            mysqli_query($koneksi, "INSERT IGNORE INTO satusehat_allergy_intolerance (id_visit, id_customer, substance_text) VALUES ('$idVisit', '$id_customer', '$subEsc')");
            $row = tampildata("SELECT id, id_allergy_intolerance, error_allergy_intolerance FROM satusehat_allergy_intolerance WHERE id_visit='$idVisit' AND substance_text='$subEsc'")[0];
            if ($row['id_allergy_intolerance'] || $row['error_allergy_intolerance']) {
                continue; // already attempted
            }
            $trackingId = $row['id'];

            $kfa = resolveAllergyKfa($substance, $byName);
            if (!$kfa) {
                $err = mysqli_real_escape_string($koneksi, "No KFA match for \"$substance\" (ms_pharmacy.kfa_code); not submitted, AllergyIntolerance needs .category and .code.coding.");
                mysqli_query($koneksi, "UPDATE satusehat_allergy_intolerance SET error_allergy_intolerance='$err' WHERE id='$trackingId'");
                mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, id_customer, status, message) VALUES ('AllergyIntolerance', '$trackingId', '$id_customer', 'error', '$err')");
                echo "Skipped AllergyIntolerance for id=$trackingId: no KFA match for \"$substance\"\n";
                continue;
            }

            $id = ssSend('AllergyIntolerance', [
                "resourceType" => "AllergyIntolerance",
                "identifier" => [[
                    "system" => "http://sys-ids.kemkes.go.id/allergy/" . getSetting('organization_id', $id_customer),
                    "use" => "official",
                    "value" => (string) $trackingId,
                ]],
                "clinicalStatus" => ["coding" => [[
                    "system" => "http://terminology.hl7.org/CodeSystem/allergyintolerance-clinical",
                    "code" => "active", "display" => "Active",
                ]]],
                "verificationStatus" => ["coding" => [[
                    "system" => "http://terminology.hl7.org/CodeSystem/allergyintolerance-verification",
                    "code" => "unconfirmed", "display" => "Unconfirmed",
                ]]],
                "category" => ["medication"],
                "code" => [
                    "coding" => [[
                        "system" => "http://sys-ids.kemkes.go.id/kfa",
                        "code" => $kfa['kfa_code'],
                        "display" => $kfa['nama'],
                    ]],
                    "text" => $substance,
                ],
                "patient" => ["reference" => "Patient/$v[idsh_pasien]", "display" => $v['nama_pasien']],
                "encounter" => ["reference" => "Encounter/$v[id_encounter]"],
                "recordedDate" => $when,
                "recorder" => ["reference" => "Practitioner/$v[idsh_dokter]", "display" => $v['doctor_name']],
            ], $id_customer, 'satusehat_allergy_intolerance', 'id', $trackingId, 'id_allergy_intolerance', 'error_allergy_intolerance');

            if ($id) {
                $kfaEsc = mysqli_real_escape_string($koneksi, $kfa['kfa_code']);
                mysqli_query($koneksi, "UPDATE satusehat_allergy_intolerance SET kfa_code='$kfaEsc' WHERE id='$trackingId'");
            }
        }
    }
}

echo "AllergyIntolerance Success\n";
