<?php
// Retry cron for Immunization: the vaksin screen sends on save; this resends rows still 'belum'/'gagal'.
// Payload/status handling lives in controller/satusehat/immunizationService.php (imKirim).
require_once __DIR__ . '/../../database/connect.php';
require_once __DIR__ . '/../satusehat/variable.php';
require_once __DIR__ . '/../satusehat/immunizationService.php';
require_once __DIR__ . '/ss-send.php';

foreach (ssClinics() as $clinic) {
    $id_customer = (int) $clinic['id_customer'];
    // ss_attempts < 5: stop hammering rows that keep failing (reset ss_attempts to retry)
    $rows = tampildata("SELECT v.id_vaksin FROM pasien_vaksin v
        JOIN pasien_visit pv ON pv.visit_ID = v.id_visit AND pv.id_customer = '$id_customer'
        WHERE v.ss_status IN ('belum','gagal') AND v.ss_attempts < 5 LIMIT 200");
    foreach ($rows as $r) {
        $res = imKirim($koneksi, $id_customer, (int) $r['id_vaksin']);
        echo ($res['ok'] ? 'Created' : 'Failed') . " Immunization id_vaksin=$r[id_vaksin]: $res[pesan]\n";
    }
}

echo "Immunization Success\n";
