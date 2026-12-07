<?php
// Shared POST + satusehat_log + write-back for the cron scripts in controller/command/.
// Requires database/connect.php and controller/satusehat/variable.php to be loaded already.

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

function ssClinics()
{
    return tampildata("SELECT * FROM setting_satusehat where client_id is not null and client_secret is not null and organization_id is not null");
}

function ssIso($datetime)
{
    $d = new DateTime($datetime);
    $d->setTimezone(new DateTimeZone('Asia/Jakarta'));
    return $d->format('Y-m-d\TH:i:sP');
}

/**
 * POST $payload to /$resource, log to satusehat_log, and store the id (or error) on
 * `$table`.`$idCol` / `$errCol` where `$keyCol` = $keyVal. Returns the new id or null.
 * Uses `continue`-friendly semantics: a cURL failure returns null without writing an error
 * so the row is retried on the next run.
 */
function ssSend($resource, array $payload, $id_customer, $table, $keyCol, $keyVal, $idCol, $errCol)
{
    global $koneksi, $fhirUrl;

    $token = json_decode(generateToken($id_customer), true);
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $fhirUrl . "/$resource");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . ($token['access_token'] ?? ''),
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        echo "cURL error ($resource $keyVal): " . curl_error($ch) . "\n";
        curl_close($ch);
        return null;
    }
    curl_close($ch);

    $data = json_decode($response, true);
    $id = $data['id'] ?? null;
    $msg = mysqli_real_escape_string($koneksi, $response);
    $ref = mysqli_real_escape_string($koneksi, $keyVal);
    $key = mysqli_real_escape_string($koneksi, $keyVal);

    if (!$id) {
        $errorList = '';
        foreach ($data['issue'] ?? [] as $issue) {
            $errorList .= ($issue['details']['text'] ?? '') . '; ';
        }
        $error = mysqli_real_escape_string($koneksi, $errorList ?: 'Unknown error');
        mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, id_customer, status, message) VALUES ('$resource', '$ref', '$id_customer', 'error', '$msg')");
        mysqli_query($koneksi, "UPDATE $table SET $errCol='$error' WHERE $keyCol='$key'");
        echo "Failed $resource for $keyCol=$keyVal. Error: $error\n";
        return null;
    }

    $idEsc = mysqli_real_escape_string($koneksi, $id);
    mysqli_query($koneksi, "INSERT INTO satusehat_log (resource_type, reference_id, resource_id, id_customer, status, message) VALUES ('$resource', '$ref', '$idEsc', '$id_customer', 'success', '$msg')");
    mysqli_query($koneksi, "UPDATE $table SET $idCol='$idEsc' WHERE $keyCol='$key'");
    echo "Created $resource $id for $keyCol=$keyVal\n";
    return $id;
}
