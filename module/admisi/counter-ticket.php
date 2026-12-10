<?php
$title = 'Kiosk Antrean & Pendaftaran';
// belum login: pulihkan sesi kiosk dari token 30 hari (akun console) atau ke halaman login
require_once __DIR__ . '/../../utility/kioskSesi.php';
kioskArahkan('../../');
require '../../controller/view.php';

$idcustomer = (int) ($_SESSION['id_customer'] ?? 0);

$useLocalDokter = false;
if ($st = $koneksi->prepare("SELECT 1 FROM setting_antrol WHERE id_customer = ? LIMIT 1")) {
  $st->bind_param('i', $idcustomer);
  $st->execute();
  $useLocalDokter = (bool) $st->get_result()->fetch_row();
  $st->close();
}
// klinik umum (layanan BPJS nonaktif): dokter selalu dari master lokal, tanpa kunjungan sehat / cek peserta BPJS
require_once __DIR__ . '/../../utility/layananBpjs.php';
$layananBpjs = bpjsAktif($koneksi, $idcustomer);
if (!$layananBpjs) $useLocalDokter = true;

$clinicName = 'Klinik Medisafe';
$clinicLogo = '';
if ($stClinic = $koneksi->prepare("SELECT clinic_name, image_clinic FROM setting_clinic WHERE id_customer = ? LIMIT 1")) {
  $stClinic->bind_param('i', $idcustomer);
  $stClinic->execute();
  if ($rowClinic = $stClinic->get_result()->fetch_assoc()) {
    if (!empty($rowClinic['clinic_name'])) {
      $clinicName = $rowClinic['clinic_name'];
    }
    if (!empty($rowClinic['image_clinic'])) {
      $clinicLogo = $rowClinic['image_clinic'];
    }
  }
  $stClinic->close();
}

session_write_close();
date_default_timezone_set('Asia/Jakarta');
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>

  <style>
    .kt-page {
      min-height: 100vh;
      background: radial-gradient(circle at top left, rgba(15, 155, 142, .10), transparent 45%),
                  radial-gradient(circle at bottom right, rgba(93, 135, 255, .12), transparent 45%),
                  #f6f7f9;
      display: flex;
      flex-direction: column;
      transition: padding-bottom .2s ease;
    }

    .kt-page.kt-kb-open {
      padding-bottom: 330px;
    }

    /* TOP BAR */
    .kt-header {
      background: linear-gradient(135deg, #0b7d73 0%, #0f9b8e 55%, #1e3c72 100%);
      color: #fff;
      padding: 16px 28px;
      box-shadow: 0 8px 24px rgba(15, 23, 42, .10);
    }

    .kt-brand {
      display: flex;
      align-items: center;
      gap: 14px;
    }

    .kt-brand-logo {
      width: 46px;
      height: 46px;
      border-radius: 12px;
      background: rgba(255, 255, 255, .95);
      padding: 4px;
      object-fit: contain;
      box-shadow: 0 4px 12px rgba(0, 0, 0, .12);
    }

    .kt-clock {
      text-align: right;
      line-height: 1.25;
    }

    .kt-clock-time {
      font-size: 1.45rem;
      font-weight: 800;
      letter-spacing: .03em;
      font-variant-numeric: tabular-nums;
    }

    .kt-clock-date {
      font-size: .82rem;
      opacity: .9;
    }

    /* MAIN CONTAINER */
    .kt-main {
      flex: 1;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 28px 20px;
    }

    .kt-main.kt-main-top {
      align-items: flex-start;
    }

    .kt-stage {
      width: 100%;
      max-width: 1040px;
    }

    .kt-stage-kiosk {
      width: 100%;
      max-width: 980px;
    }

    /* CHOICE CARDS (TOUCH-FRIENDLY) */
    .kt-hero-title {
      font-size: 1.9rem;
      font-weight: 800;
      color: #0f172a;
      letter-spacing: -.02em;
    }

    .kt-hero-sub {
      color: #526b7a;
      font-size: 1.02rem;
    }

    .kt-choice-btn {
      width: 100%;
      height: 100%;
      min-height: 250px;
      border: 2px solid #e0e6eb;
      border-radius: 22px;
      background: #ffffff;
      padding: 34px 28px;
      text-align: center;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 14px;
      cursor: pointer;
      transition: transform .18s ease, box-shadow .18s ease, border-color .18s ease, background .18s ease;
      box-shadow: 0 10px 28px rgba(15, 23, 42, .06);
    }

    .kt-choice-btn:hover {
      transform: translateY(-4px);
      box-shadow: 0 18px 36px rgba(15, 23, 42, .12);
    }

    .kt-choice-btn:active {
      transform: scale(.985);
    }

    .kt-choice-btn:disabled {
      opacity: .65;
      pointer-events: none;
    }

    .kt-choice-icon {
      width: 82px;
      height: 82px;
      border-radius: 22px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 2.15rem;
    }

    .kt-choice-bpjs:hover { border-color: #0f9b8e; background: #f0fdfa; }
    .kt-choice-bpjs .kt-choice-icon { background: rgba(15, 155, 142, .12); color: #0f9b8e; }
    .kt-choice-umum:hover { border-color: #5d87ff; background: #f5f8ff; }
    .kt-choice-umum .kt-choice-icon { background: rgba(93, 135, 255, .14); color: #5d87ff; }
    .kt-choice-baru:hover { border-color: #16a34a; background: #f0fdf4; }
    .kt-choice-baru .kt-choice-icon { background: rgba(22, 163, 74, .12); color: #16a34a; }
    .kt-choice-lama:hover { border-color: #635bff; background: #f5f4ff; }
    .kt-choice-lama .kt-choice-icon { background: rgba(99, 91, 255, .12); color: #635bff; }
    .kt-choice-checkin:hover { border-color: #0284c7; background: #f0f9ff; }
    .kt-choice-checkin .kt-choice-icon { background: rgba(2, 132, 199, .12); color: #0284c7; }

    /* CHECK-IN MOBILE JKN DETAIL CARD */
    .kt-mjkn-card {
      border-radius: 22px;
      border: 0;
      box-shadow: 0 16px 38px rgba(15, 23, 42, .09);
      overflow: hidden;
    }

    .kt-mjkn-queue {
      font-size: 3.4rem;
      font-weight: 900;
      color: #0f9b8e;
      line-height: 1.05;
      letter-spacing: .03em;
    }

    .kt-mjkn-photo {
      width: 96px;
      height: 96px;
      border-radius: 50%;
      border: 4px solid #fff;
      box-shadow: 0 8px 22px rgba(15, 23, 42, .16);
      background: #ecf2ff;
      color: #5d87ff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.9rem;
      font-weight: 800;
      overflow: hidden;
      flex-shrink: 0;
    }

    .kt-mjkn-photo.p {
      background: #fdeef5;
      color: #e05297;
    }

    .kt-mjkn-photo img,
    .pd-ava img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 50%;
      display: block;
    }

    .kt-mjkn-info {
      background: #f8fafc;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      padding: 16px 20px;
    }

    .kt-mjkn-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 9px 0;
      border-bottom: 1px dashed #cbd5e1;
      font-size: 1rem;
    }

    .kt-mjkn-row:last-child {
      border-bottom: 0;
    }

    .kt-mjkn-row span {
      color: #64748b;
    }

    .kt-mjkn-row strong {
      color: #0f172a;
      text-align: right;
    }

    .kt-choice-title {
      font-size: 1.55rem;
      font-weight: 800;
      color: #0f172a;
      margin: 0;
    }

    .kt-choice-desc {
      font-size: .95rem;
      color: #526b7a;
      max-width: 300px;
      margin: 0;
    }

    .kt-pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 14px;
      border-radius: 999px;
      font-size: .8rem;
      font-weight: 700;
      letter-spacing: .02em;
    }

    .kt-back-btn {
      border-radius: 14px;
      padding: 11px 20px;
      font-weight: 700;
      font-size: .95rem;
    }

    /* KIOSK SEARCH FOCUSED BOX */
    .kt-search-card {
      border-radius: 22px;
      border: 0;
      box-shadow: 0 14px 36px rgba(15, 23, 42, .08);
    }

    .kt-step-label {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: .82rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: .05em;
      color: #0f9b8e;
      margin-bottom: 10px;
    }

    .kt-step-num {
      width: 24px;
      height: 24px;
      border-radius: 50%;
      background: #0f9b8e;
      color: #fff;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: .78rem;
      font-weight: 800;
    }

    /* KIOSK PATIENT BANNER */
    .kt-patient-banner {
      border-radius: 20px;
      border: 0;
      box-shadow: 0 10px 28px rgba(15, 23, 42, .07);
    }

    /* KIOSK LOADING VERIFIKASI BPJS */
    .kt-loading-card {
      border-radius: 22px;
      border: 0;
      box-shadow: 0 14px 36px rgba(15, 23, 42, .08);
      text-align: center;
      padding: 52px 28px;
      background: #fff;
    }

    .kt-loading-spinner {
      width: 68px;
      height: 68px;
      border-width: 5px;
      color: #0f9b8e;
    }

    /* KIOSK TOUCH POLI TILES */
    .kt-poli-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
      gap: 12px;
    }

    .kt-poli-tile {
      border: 2px solid #e0e6eb;
      border-radius: 16px;
      background: #fff;
      padding: 18px 16px;
      text-align: left;
      display: flex;
      align-items: center;
      gap: 12px;
      cursor: pointer;
      transition: all .15s ease;
      font-weight: 700;
      font-size: 1rem;
      color: #0f172a;
    }

    .kt-poli-tile:hover {
      border-color: #0f9b8e;
      background: #f0fdfa;
    }

    .kt-poli-tile.active {
      border-color: #0f9b8e;
      background: #e6f7f5;
      color: #0b7d73;
      box-shadow: 0 6px 18px rgba(15, 155, 142, .16);
    }

    .kt-poli-ico {
      width: 42px;
      height: 42px;
      border-radius: 12px;
      background: rgba(15, 155, 142, .12);
      color: #0f9b8e;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.15rem;
      flex-shrink: 0;
    }

    .kt-poli-tile.active .kt-poli-ico {
      background: #0f9b8e;
      color: #fff;
    }

    /* KIOSK QUICK KELUHAN CHIPS */
    .kt-chip-grid {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .kt-chip {
      border: 2px solid #e0e6eb;
      background: #fff;
      color: #29343d;
      border-radius: 999px;
      padding: 11px 18px;
      font-size: .95rem;
      font-weight: 700;
      cursor: pointer;
      transition: all .15s ease;
      display: inline-flex;
      align-items: center;
      gap: 8px;
    }

    .kt-chip:hover {
      border-color: #0f9b8e;
      background: #f0fdfa;
    }

    .kt-chip.active {
      border-color: #0f9b8e;
      background: #0f9b8e;
      color: #fff;
      box-shadow: 0 4px 12px rgba(15, 155, 142, .24);
    }

    .kt-submit-btn {
      min-height: 58px;
      font-size: 1.12rem;
      font-weight: 800;
      border-radius: 16px;
      background: linear-gradient(135deg, #0f9b8e, #16a34a);
      border: 0;
      box-shadow: 0 10px 24px rgba(15, 155, 142, .25);
    }

    .kt-submit-btn:hover {
      filter: brightness(1.03);
    }

    /* RESULT TICKET */
    .kt-ticket-card {
      max-width: 540px;
      margin: 0 auto;
      border-radius: 24px;
      border: 0;
      box-shadow: 0 22px 48px rgba(15, 23, 42, .12);
      overflow: hidden;
    }

    .kt-ticket-head {
      background: linear-gradient(135deg, #0f9b8e, #1e3c72);
      color: #fff;
      padding: 24px 28px;
      text-align: center;
    }

    .kt-ticket-number {
      font-size: 4.5rem;
      font-weight: 900;
      letter-spacing: .04em;
      color: #0f9b8e;
      line-height: 1.05;
    }

    .kt-ticket-meta {
      background: #f8fafc;
      border: 1px dashed #cbd5e1;
      border-radius: 14px;
      padding: 14px 18px;
    }

    /* VIRTUAL ON-SCREEN KEYBOARD */
    .kt-kb {
      position: fixed;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 1080;
      background: #0f172a;
      border-top: 3px solid #0f9b8e;
      padding: 12px 14px 16px;
      box-shadow: 0 -16px 40px rgba(15, 23, 42, .35);
      transform: translateY(105%);
      transition: transform .2s ease;
      user-select: none;
    }

    .kt-kb.show {
      transform: translateY(0);
    }

    .kt-kb-inner {
      max-width: 960px;
      margin: 0 auto;
    }

    .kt-kb-bar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 10px;
      color: #cbd5e1;
      font-size: .85rem;
    }

    .kt-kb-row {
      display: flex;
      justify-content: center;
      gap: 7px;
      margin-bottom: 7px;
    }

    .kt-kb-row:last-child {
      margin-bottom: 0;
    }

    .kt-kb-key {
      flex: 1;
      max-width: 78px;
      height: 52px;
      border: 0;
      border-radius: 10px;
      background: #1e293b;
      color: #f8fafc;
      font-size: 1.15rem;
      font-weight: 700;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background .1s ease, transform .08s ease;
      box-shadow: 0 2px 0 rgba(0, 0, 0, .35);
    }

    .kt-kb-key:active {
      background: #0f9b8e;
      transform: scale(.96);
    }

    .kt-kb-key.kt-kb-wide {
      flex: 1.7;
      max-width: 140px;
      background: #334155;
      font-size: .95rem;
    }

    .kt-kb-key.kt-kb-space {
      flex: 4.5;
      max-width: 420px;
      font-size: .95rem;
    }

    .kt-kb-key.kt-kb-done {
      flex: 1.8;
      max-width: 150px;
      background: #0f9b8e;
      color: #fff;
      font-size: .95rem;
    }

    .kt-kb-key.kt-kb-del {
      flex: 1.6;
      max-width: 130px;
      background: #dc2626;
      color: #fff;
      font-size: 1rem;
    }

    .kt-kb-numpad {
      max-width: 420px;
      margin: 0 auto;
    }

    .kt-kb-numpad .kt-kb-key {
      max-width: none;
      height: 56px;
      font-size: 1.35rem;
    }

    /* PENDAFTARAN.JS COMPONENTS (ISOLATED FOR KIOSK) */
    .min-w-0 { min-width: 0; }
    .pd-icon { width: 42px; height: 42px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; }
    .pd-cari { position: relative; }
    .pd-cari input { height: 64px; font-size: 1.18rem; padding-left: 54px; padding-right: 145px; border-radius: 16px; border: 2px solid #cbd5e1; }
    .pd-cari input:focus { border-color: #0f9b8e; box-shadow: 0 0 0 4px rgba(15, 155, 142, .14); }
    .pd-cari .fa-search { position: absolute; left: 20px; top: 50%; transform: translateY(-50%); color: #64748b; font-size: 1.2rem; }
    .kt-kb-trigger {
      position: absolute;
      right: 10px;
      top: 50%;
      transform: translateY(-50%);
      border-radius: 12px;
      padding: 9px 14px;
      font-weight: 700;
      font-size: .85rem;
    }
    .pd-hasil { position: absolute; z-index: 60; left: 0; right: 0; top: calc(100% + 8px); background: #fff; border: 2px solid #e0e6eb; border-radius: 16px; box-shadow: 0 18px 40px rgba(15, 23, 42, .16); max-height: 380px; overflow-y: auto; }
    .pd-item { display: flex; align-items: center; gap: 14px; padding: 16px 18px; border-bottom: 1px solid #f1f5f9; cursor: pointer; }
    .pd-item:last-child { border-bottom: 0; }
    .pd-item.aktif, .pd-item:hover { background: #e6f7f5; }
    .pd-ava { width: 46px; height: 46px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: .95rem; flex-shrink: 0; background: #ecf2ff; color: #5d87ff; }
    .pd-ava.p { background: #fdeef5; color: #e05297; }
    .pd-rm { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; background: #f1f5f9; border-radius: 6px; padding: 2px 8px; color: #334155; }
    .pd-mark { background: #fff3c4; padding: 0 2px; border-radius: 3px; }
    .pd-kosong { padding: 22px; text-align: center; color: #64748b; font-size: 1rem; }
    .pd-bpjs { border-radius: 14px; padding: 14px 16px; border: 1px solid #e5eaef; }
    .pd-bpjs.ok { background: #f0fdf9; border-color: #a7f3d0; }
    .pd-bpjs.no { background: #fff5f5; border-color: #fecaca; }
    .pd-bpjs.info { background: #f8fafc; }
    .pd-bpjs-judul { font-size: 1rem; font-weight: 800; }
    .pd-bpjs-noka { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .9rem; font-weight: 700; color: #111827; }
    .pd-bpjs-row { display: flex; gap: 12px; padding: 3px 0; line-height: 1.4; font-size: .88rem; }
    .pd-bpjs-row span { flex: 0 0 125px; color: #475569; }
    .pd-bpjs-row b { font-weight: 600; color: #111827; min-width: 0; overflow-wrap: anywhere; }
    .pd-bpjs-row + .pd-bpjs-row { border-top: 1px dashed rgba(17, 24, 39, .1); }
    .pd-seg { display: flex; gap: 12px; }
    .pd-seg input { display: none; }
    .pd-seg label { flex: 1; border: 2px solid #e0e6eb; border-radius: 16px; padding: 16px 18px; cursor: pointer; background: #fff; font-size: .95rem; transition: all .15s ease; display: flex; align-items: center; gap: 12px; }
    .pd-seg label b { display: block; font-size: 1.05rem; color: #0f172a; }
    .pd-seg label small { color: #64748b; font-size: .85rem; }
    .pd-seg input:checked + label { border-color: #0f9b8e; background: #e6f7f5; box-shadow: 0 6px 18px rgba(15, 155, 142, .14); }
    .pd-seg input:checked + label b { color: #0b7d73; }
    .pd-dokter { display: grid; grid-template-columns: repeat(auto-fill, minmax(240px, 1fr)); gap: 12px; }
    .pd-dk { border: 2px solid #e0e6eb; border-radius: 16px; padding: 15px 16px; cursor: pointer; background: #fff; display: flex; gap: 12px; align-items: center; text-align: left; width: 100%; transition: all .15s ease; }
    .pd-dk:hover:not(:disabled) { border-color: #0f9b8e; background: #f0fdfa; }
    .pd-dk.pilih { border-color: #0f9b8e; background: #e6f7f5; box-shadow: 0 6px 18px rgba(15, 155, 142, .16); }
    .pd-dk:disabled { opacity: .5; cursor: not-allowed; }
    .pd-dk .pd-ava { width: 42px; height: 42px; font-size: .85rem; }
    .pd-sk { border-radius: 12px; background: linear-gradient(90deg, #eef1f4 25%, #f6f8fb 50%, #eef1f4 75%); background-size: 200% 100%; animation: ktSk 1.2s infinite; }
    @keyframes ktSk { to { background-position: -200% 0; } }
    #pdFktp { color: #1f2937; border-color: #fcd34d; background: #fffbeb; border-radius: 14px; }
    .pd-fk { text-align: left; font-size: .92rem; color: #1f2937; }
    .pd-fk-box { border: 1px solid #e5eaef; border-radius: 10px; padding: 10px 12px; margin-bottom: 8px; }
    .pd-fk-box.lain { background: #fff7ed; border-color: #fed7aa; }
    .pd-fk-box small { display: block; color: #64748b; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; }
    .pd-fk-box b { display: block; font-size: .98rem; }
    .pd-fk-kode { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; color: #475569; }
    .pd-fk ul { padding-left: 18px; margin: 10px 0 0; }
    .pd-fk li + li { margin-top: 4px; }

    /* tombol panduan suara (assets/js/kioskSuara.js) */
    .kt-suara-btn { border: 2px solid rgba(255, 255, 255, .7); background: rgba(255, 255, 255, .15); color: #fff; border-radius: 14px; padding: 10px 18px; font-weight: 700; font-size: 1rem; white-space: nowrap; }
    .kt-suara-btn:hover { background: rgba(255, 255, 255, .25); }
    .kt-suara-btn.mati { border-color: rgba(255, 255, 255, .35); background: rgba(0, 0, 0, .15); color: rgba(255, 255, 255, .75); }

    @media (max-width: 767px) {
      .kt-header { padding: 14px 16px; }
      .kt-suara-btn { padding: 8px 12px; font-size: .85rem; }
      .kt-hero-title { font-size: 1.45rem; }
      .kt-choice-btn { min-height: 195px; padding: 24px 18px; }
      .kt-ticket-number { font-size: 3.4rem; }
      .pd-seg { flex-direction: column; }
      .kt-kb-key { height: 44px; font-size: 1rem; }
    }
  </style>
</head>

<body class="kt-page" id="ktBody">

  <!-- HEADER KIOSK -->
  <header class="kt-header">
    <div class="d-flex align-items-center justify-content-between gap-3">
      <div class="kt-brand">
        <img
          src="<?= $clinicLogo !== '' ? 'uploads/' . htmlspecialchars($clinicLogo, ENT_QUOTES, 'UTF-8') : 'assets/images/logos/icon_medisafe.png' ?>"
          alt="Logo"
          class="kt-brand-logo"
          onerror="this.src='assets/images/logos/icon_medisafe.png'">
        <div>
          <h5 class="mb-0 fw-bold text-white"><?= htmlspecialchars($clinicName, ENT_QUOTES, 'UTF-8') ?></h5>
          <div class="small text-white-50">Anjungan Pendaftaran &amp; Antrean Mandiri</div>
        </div>
      </div>
      <button type="button" class="kt-suara-btn ms-auto" id="ktSuaraToggle" aria-pressed="true" aria-label="Nyalakan atau matikan panduan suara">
        <i class="fas fa-volume-high me-2"></i>Suara Aktif
      </button>
      <div class="kt-clock">
        <div class="kt-clock-time" id="ktClockTime">--:--:--</div>
        <div class="kt-clock-date" id="ktClockDate">-</div>
      </div>
    </div>
  </header>

  <!-- KONTEN UTAMA -->
  <main class="kt-main" id="ktMain">

    <!-- STEP 1: PILIH BPJS / CHECK-IN MOBILE JKN -->
    <section class="kt-stage" id="ktStepHome">
      <div class="text-center mb-4">
        <h2 class="kt-hero-title mb-2">Selamat Datang</h2>
        <p class="kt-hero-sub mb-0">Silakan sentuh jenis layanan untuk mendaftar atau check-in antrean</p>
      </div>

      <div class="row g-4 justify-content-center">
        <div class="col-md-6">
          <button type="button" class="kt-choice-btn kt-choice-bpjs" id="btnPilihBpjs">
            <span class="kt-choice-icon"><i class="fas fa-id-card"></i></span>
            <?php if ($layananBpjs): ?>
            <span class="kt-pill bg-success-subtle text-success">Peserta JKN-KIS</span>
            <h3 class="kt-choice-title">BPJS</h3>
            <p class="kt-choice-desc">Pendaftaran mandiri peserta BPJS langsung ke poli &amp; dokter tujuan</p>
            <?php else: ?>
            <span class="kt-pill bg-primary-subtle text-primary">Pasien Lama</span>
            <h3 class="kt-choice-title">Daftar Berobat</h3>
            <p class="kt-choice-desc">Pendaftaran mandiri pasien langsung ke poli &amp; dokter tujuan</p>
            <?php endif; ?>
          </button>
        </div>
        <?php // Check-In Mobile JKN hanya untuk klinik rekanan BPJS ?>
        <div class="col-md-6<?= $layananBpjs ? '' : ' d-none' ?>">
          <button type="button" class="kt-choice-btn kt-choice-checkin" id="btnPilihCheckin">
            <span class="kt-choice-icon"><i class="fas fa-mobile-screen-button"></i></span>
            <span class="kt-pill bg-info-subtle text-info">Booking Online</span>
            <h3 class="kt-choice-title">Check-In</h3>
            <p class="kt-choice-desc">Check-in &amp; cetak tiket bagi pasien yang sudah mendaftar di Mobile JKN</p>
          </button>
        </div>
      </div>
    </section>

    <!-- STEP 1B: CHECK-IN MOBILE JKN -->
    <section class="kt-stage-kiosk d-none" id="ktStepCheckin">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-outline-dark kt-back-btn" id="btnBackFromCheckin">
          <i class="fas fa-arrow-left me-2"></i>Kembali
        </button>
        <span class="kt-pill bg-info-subtle text-info"><i class="fas fa-mobile-screen-button"></i> Check-In Mobile JKN</span>
      </div>

      <!-- PENCARIAN BOOKING MOBILE JKN -->
      <div class="card kt-search-card mb-3" id="ktMjknSearchCard">
        <div class="card-body p-4 p-md-5">
          <div class="text-center mb-4">
            <h3 class="fw-bold mb-1 text-dark">Check-In Antrean Mobile JKN</h3>
            <p class="text-muted mb-0">Ketik <b>Nama Pasien</b>, <b>Nomor Kartu BPJS</b>, atau <b>NIK</b> yang terdaftar hari ini di Mobile JKN</p>
          </div>
          <div class="pd-cari">
            <i class="fas fa-search"></i>
            <input type="search" id="ktMjknCari" class="form-control kt-kb-input" data-kb-mode="qwerty" data-kb-label="Cari Nama, No. BPJS, atau NIK (Mobile JKN)" placeholder="Ketik Nama, No. BPJS, atau NIK Anda…" autocomplete="off">
            <button type="button" class="btn btn-outline-primary kt-kb-trigger" data-open-kb="ktMjknCari">
              <i class="fas fa-keyboard me-1"></i>Ketik
            </button>
            <div class="pd-hasil d-none" id="ktMjknHasil"></div>
          </div>
          <div class="text-center small text-muted mt-3" id="ktMjknHint">
            <i class="fas fa-hand-pointer me-1 text-info"></i>Nama akan muncul otomatis saat diketik — sentuh nama Anda untuk melanjutkan check-in.
          </div>
        </div>
      </div>

      <!-- DETAIL BOOKING VALID -->
      <div class="card kt-mjkn-card mb-3 d-none" id="ktMjknDetail">
        <div class="card-body p-4 p-md-5">
          <div class="d-flex flex-column flex-md-row align-items-center justify-content-center gap-4 mb-4 text-center text-md-start">
            <div class="kt-mjkn-photo" id="ktMjknPhoto">-</div>
            <div>
              <span class="kt-pill bg-success-subtle text-success mb-2" id="ktMjknStatusBadge"><i class="fas fa-circle-check"></i> Booking Mobile JKN Ditemukan</span>
              <div class="small text-muted mt-1">Nomor Antrean</div>
              <div class="kt-mjkn-queue" id="ktMjknAntrian">-</div>
            </div>
          </div>

          <div class="kt-mjkn-info mb-4">
            <div class="kt-mjkn-row">
              <span>Nama Pasien</span>
              <strong id="ktMjknNama">-</strong>
            </div>
            <div class="kt-mjkn-row">
              <span>NIK</span>
              <strong id="ktMjknNik" class="font-monospace">-</strong>
            </div>
            <div class="kt-mjkn-row">
              <span>No. BPJS</span>
              <strong id="ktMjknBpjs" class="font-monospace">-</strong>
            </div>
            <div class="kt-mjkn-row">
              <span>Poli Tujuan</span>
              <strong id="ktMjknPoli">-</strong>
            </div>
            <div class="kt-mjkn-row">
              <span>Dokter</span>
              <strong id="ktMjknDokter">-</strong>
            </div>
            <div class="kt-mjkn-row">
              <span>Jam / Tanggal</span>
              <strong id="ktMjknJam">-</strong>
            </div>
          </div>

          <div class="alert alert-info text-center d-none mb-4" id="ktMjknInfoAlert" style="border-radius:14px;"></div>

          <div class="d-flex flex-wrap justify-content-center gap-3">
            <button type="button" class="btn btn-light btn-lg px-4 fw-bold" id="btnMjknCariUlang" style="border-radius:14px;">
              <i class="fas fa-search me-2"></i>Cari Ulang
            </button>
            <button type="button" class="btn btn-success kt-submit-btn px-5" id="btnDoCheckin">
              <i class="fas fa-check-circle me-2"></i>Check-In &amp; Cetak Tiket
            </button>
            <button type="button" class="btn btn-primary btn-lg px-5 fw-bold d-none" id="btnMjknCetakUlang" style="border-radius:16px;">
              <i class="fas fa-print me-2"></i>Cetak Ulang Tiket
            </button>
          </div>
        </div>
      </div>
    </section>

    <!-- STEP 2: PENDAFTARAN MANDIRI PASIEN LAMA BPJS (KIOSK TOUCH UI) -->
    <section class="kt-stage-kiosk d-none" id="ktStepBpjsLama">
      <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <button type="button" class="btn btn-outline-dark kt-back-btn" id="btnBackFromLama">
          <i class="fas fa-arrow-left me-2"></i>Kembali
        </button>
        <span class="kt-pill bg-success-subtle text-success"><i class="fas fa-id-card"></i> Pendaftaran Mandiri<?= $layananBpjs ? ' BPJS' : '' ?></span>
      </div>

      <!-- FASE A: CARI DATA PASIEN (FOKUS PENUH) -->
      <div class="card kt-search-card mb-3" id="pdCariCard">
        <div class="card-body p-4 p-md-5">
          <div class="text-center mb-4">
            <h3 class="fw-bold mb-1 text-dark">Cari Data Pasien Anda</h3>
            <p class="text-muted mb-0">Masukkan <b>Nama</b>, <b>Nomor RM</b>, <b>NIK</b>, atau <b>Nomor Kartu BPJS</b></p>
          </div>
          <div class="pd-cari">
            <i class="fas fa-search"></i>
            <input type="search" id="pdCari" class="form-control kt-kb-input" data-kb-mode="qwerty" data-kb-label="Cari Nama / RM / NIK / No. BPJS" placeholder="Sentuh di sini untuk mengetik…" autocomplete="off">
            <button type="button" class="btn btn-outline-primary kt-kb-trigger" data-open-kb="pdCari">
              <i class="fas fa-keyboard me-1"></i>Ketik
            </button>
            <div class="pd-hasil d-none" id="pdHasil"></div>
          </div>
          <div class="text-center small text-muted mt-3">
            <i class="fas fa-hand-pointer me-1 text-primary"></i>Sentuh nama Anda pada daftar hasil pencarian untuk melanjutkan.
          </div>
        </div>
      </div>

      <!-- FASE LOADING: VERIFIKASI KE BPJS SEBELUM TAMPILKAN FORM -->
      <div class="kt-loading-card mb-3 d-none" id="ktBpjsLoading">
        <div class="spinner-border kt-loading-spinner mb-4" role="status" aria-hidden="true"></div>
        <h4 class="fw-bold text-dark mb-2" id="ktLoadingTitle">Memeriksa Data &amp; Kepesertaan BPJS…</h4>
        <p class="text-muted mb-4" id="ktLoadingDesc">Mohon tunggu sebentar, sistem sedang memverifikasi status kepesertaan BPJS Anda.</p>
        <button type="button" class="btn btn-outline-secondary kt-back-btn" id="btnCancelLoading">
          <i class="fas fa-times me-2"></i>Batal
        </button>
      </div>

      <!-- FASE B: DATA PASIEN + FORM KIOSK MINIM KLIK -->
      <div id="pdArea" class="d-none">
        <div id="ktAreaContent" class="d-none">
        <!-- BANNER IDENTITAS PASIEN -->
        <div class="card kt-patient-banner mb-3">
          <div class="card-body p-4">
            <div class="d-flex flex-wrap align-items-center gap-3">
              <span class="pd-ava" id="pdAva" style="width:58px;height:58px;font-size:1.15rem">-</span>
              <div class="min-w-0 flex-grow-1">
                <div class="d-flex flex-wrap align-items-center gap-2">
                  <h4 class="mb-0 fw-bold text-dark" id="pdNama">-</h4>
                  <span class="kt-pill bg-success-subtle text-success" id="ktBpjsBadge">
                    <i class="fas fa-shield-halved"></i> Peserta BPJS
                  </span>
                </div>
                <div class="small text-muted mt-1" id="pdSub">-</div>
                <div class="d-flex flex-wrap gap-3 small text-muted mt-2">
                  <span>NIK: <b class="text-dark" id="pdNik">-</b></span>
                  <span>No. BPJS: <b class="text-dark" id="pdBpjs">-</b></span>
                  <span>Lahir: <b class="text-dark" id="pdLahir">-</b></span>
                  <span class="d-none" id="pdJk">-</span>
                </div>
              </div>
              <button type="button" class="btn btn-outline-secondary kt-back-btn" id="pdGanti">
                <i class="fas fa-rotate me-2"></i>Ganti Pasien
              </button>
            </div>

            <!-- STATUS BPJS & PERINGATAN -->
            <div class="mt-3">
              <div class="pd-bpjs info mb-2" id="pdBpjsBox"></div>
              <div class="alert alert-warning small d-none mb-2" id="pdFktp" role="alert"></div>
              <div class="alert alert-warning small d-none mb-0" id="pdHariIni"></div>
            </div>
          </div>
        </div>

        <!-- PANEL BLOKIR JIKA BPJS TIDAK AKTIF / GAGAL VERIFIKASI / BEDA FASKES -->
        <div class="card border-0 shadow-sm mb-3 d-none" id="ktBpjsBlocked" style="border-radius:20px;">
          <div class="card-body p-4 text-center">
            <div class="mb-2 text-danger" style="font-size:2.4rem;" id="ktBlockedIcon"><i class="fas fa-circle-exclamation"></i></div>
            <h5 class="fw-bold text-dark mb-1" id="ktBlockedTitle">Pendaftaran Mandiri BPJS Belum Dapat Dilanjutkan</h5>
            <p class="text-muted mb-4" id="ktBlockedDesc" style="max-width:620px;margin:0 auto;">Kepesertaan BPJS Anda belum aktif atau sedang tidak dapat diverifikasi. Silakan menuju loket pendaftaran agar petugas kami membantu Anda.</p>
            <div class="d-flex flex-wrap justify-content-center gap-3">
              <button type="button" class="btn btn-outline-dark btn-lg px-4 fw-bold" id="btnBlockedGanti" style="border-radius:14px;">
                <i class="fas fa-search me-2"></i>Cari Pasien Lain
              </button>
              <button type="button" class="btn btn-primary btn-lg px-4 fw-bold" id="btnBlockedHome" style="border-radius:14px;">
                <i class="fas fa-home me-2"></i>Kembali ke Awal
              </button>
            </div>
          </div>
        </div>

        <!-- FORM PENDAFTARAN KIOSK (KHUSUS BPJS, MINIM KLIK) -->
        <form id="pdForm" class="card border-0 shadow-sm" style="border-radius:22px;" novalidate autocomplete="off">
          <input type="hidden" name="noNik" id="noNIK">
          <input type="hidden" name="nama" id="namapatient">
          <input type="hidden" name="jnsKlamin" id="Kelamin">
          <input type="hidden" name="tglLahir" id="tgllahir">
          <input type="hidden" name="typePatient" id="typePasien">
          <input type="hidden" name="noHp" id="nohp">
          <input type="hidden" name="norm" id="norm">
          <input type="hidden" name="SProlanis" id="SProlanis">
          <input type="hidden" name="SPRB" id="SPRB">
          <input type="hidden" name="id_patient" id="id_patient">
          <input type="hidden" name="noKartu" id="noKartu">
          <input type="hidden" name="kdProviderPeserta" id="kdProviderPeserta">
          <input type="hidden" name="kunjSakit" id="kunjSakit" value="true">
          <input type="hidden" name="kdTkp" id="kunjungan" value="10">
          <input type="hidden" name="nmPoli" id="nmPoli">
          <input type="hidden" name="kdDokter" id="kodedokter">
          <input type="hidden" name="nmDokter" id="namadokter">
          <input type="hidden" name="nmDokterPcare" id="namadokterPcare">
          <input type="hidden" name="jampraktek" id="jampraktek">
          <input type="hidden" name="paksa" id="paksa" value="0">
          <input type="hidden" name="lewati_antrol" id="lewati_antrol" value="0">

          <!-- FIELD OTOMATIS (DISEMBUNYIKAN DARI PASIEN KIOSK, TETAP DIKELOLA pendaftaran.js) -->
          <div class="d-none">
            <div id="pdTkpWrap">
              <select id="pdTkp">
                <option value="10" selected>Rawat jalan</option>
                <option value="50">Promotif preventif</option>
              </select>
            </div>
            <input type="date" name="tglDaftar" id="tanggalKunjung">
            <select id="kodepoli" name="kdPoli"><option value="">Memuat…</option></select>
            <select id="kodeprov" name="kdProv"></select>
            <div id="pdTipeInfo"></div>
          </div>

          <div class="card-body p-4 p-md-5">

            <!-- NO. HP (HANYA MUNCUL JIKA BELUM ADA / KURANG DARI 10 DIGIT) -->
            <div class="mb-4 p-3 rounded-4 border border-warning bg-warning-subtle d-none" id="ktHpWrap">
              <label class="form-label fw-bold text-dark mb-2" for="pdHp">
                <i class="fas fa-phone me-1 text-warning-emphasis"></i>Lengkapi Nomor HP Anda (Wajib untuk Antrean BPJS)
              </label>
              <div class="input-group input-group-lg">
                <input type="tel" inputmode="numeric" id="pdHp" class="form-control kt-kb-input" data-kb-mode="numpad" data-kb-label="Nomor HP (Angka)" placeholder="Contoh: 081234567890" maxlength="15">
                <button type="button" class="btn btn-dark px-4" data-open-kb="pdHp"><i class="fas fa-calculator me-1"></i>Angka</button>
              </div>
            </div>

            <!-- LANGKAH 1: JENIS KUNJUNGAN (SAKIT / SEHAT) — klinik umum hanya kunjungan sakit -->
            <div class="mb-4<?= $layananBpjs ? '' : ' d-none' ?>">
              <div class="kt-step-label"><span class="kt-step-num">1</span> Pilih Jenis Kunjungan</div>
              <div class="pd-seg" id="pdJenis">
                <input type="radio" name="_jenis" id="jSakit" value="true" checked>
                <label for="jSakit">
                  <span class="kt-poli-ico"><i class="fas fa-notes-medical"></i></span>
                  <span><b>Kunjungan Sakit</b><small>Berobat &amp; pemeriksaan dokter di poli</small></span>
                </label>
                <input type="radio" name="_jenis" id="jSehat" value="false">
                <label for="jSehat">
                  <span class="kt-poli-ico"><i class="fas fa-heart"></i></span>
                  <span><b>Kunjungan Sehat</b><small>Konsultasi / promotif / preventif BPJS</small></span>
                </label>
              </div>
            </div>

            <!-- LANGKAH 2: POLI TUJUAN (TOMBOL KOTAK BESAR) -->
            <div class="mb-4">
              <div class="kt-step-label"><span class="kt-step-num"><?= $layananBpjs ? 2 : 1 ?></span> Sentuh Poli Tujuan</div>
              <div class="kt-poli-grid" id="ktPoliGrid">
                <div class="text-muted small">Memuat daftar poli…</div>
              </div>
            </div>

            <!-- LANGKAH 3: DOKTER (KARTU BESAR) -->
            <div class="mb-4" id="statusKsehat">
              <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                <div class="kt-step-label mb-0"><span class="kt-step-num"><?= $layananBpjs ? 3 : 2 ?></span> Sentuh Dokter</div>
                <span class="small text-muted fw-semibold" id="pdDokterInfo"></span>
              </div>
              <div class="pd-dokter" id="pdDokter">
                <div class="small text-muted">Pilih poli terlebih dahulu.</div>
              </div>
            </div>

            <!-- LANGKAH 4: KELUHAN (CHIP CEPAT + OPSI FREE TEXT + KEYBOARD VIRTUAL) -->
            <div class="mb-2">
              <div class="kt-step-label"><span class="kt-step-num" id="ktStepKeluhanNum">4</span> Pilih atau Ketik Keluhan Anda</div>
              <div class="kt-chip-grid mb-3" id="ktKeluhanChips">
                <button type="button" class="kt-chip" data-keluhan="Demam"><i class="fas fa-temperature-high"></i>Demam</button>
                <button type="button" class="kt-chip" data-keluhan="Batuk / Pilek"><i class="fas fa-head-side-cough"></i>Batuk / Pilek</button>
                <button type="button" class="kt-chip" data-keluhan="Pusing / Sakit Kepala"><i class="fas fa-head-side-virus"></i>Pusing</button>
                <button type="button" class="kt-chip" data-keluhan="Kontrol Rutin"><i class="fas fa-calendar-check"></i>Kontrol Rutin</button>
                <button type="button" class="kt-chip" data-keluhan="Minta Rujukan"><i class="fas fa-file-medical"></i>Minta Rujukan</button>
                <button type="button" class="kt-chip" data-keluhan="Sakit Perut"><i class="fas fa-notes-medical"></i>Sakit Perut</button>
                <button type="button" class="kt-chip" data-keluhan="Sakit Gigi"><i class="fas fa-tooth"></i>Sakit Gigi</button>
                <button type="button" class="kt-chip" data-keluhan="Konsultasi / Cek Kesehatan"><i class="fas fa-heart-pulse"></i>Konsultasi</button>
              </div>
              <div class="position-relative">
                <textarea class="form-control form-control-lg kt-kb-input" id="keluhan" name="keluhan" rows="2" data-kb-mode="qwerty" data-kb-label="Ketik Keluhan Anda" placeholder="Atau sentuh di sini untuk mengetik keluhan lainnya…" style="border-radius:14px;padding-right:125px;"></textarea>
                <button type="button" class="btn btn-outline-primary btn-sm position-absolute" style="right:10px;top:10px;border-radius:10px;font-weight:700;" data-open-kb="keluhan">
                  <i class="fas fa-keyboard me-1"></i>Ketik
                </button>
              </div>
            </div>

            <div class="alert alert-danger small mt-3 mb-0 d-none" id="pdError"></div>
          </div>

          <div class="card-footer bg-white p-4 d-flex flex-wrap align-items-center gap-3" style="border-radius:0 0 22px 22px;">
            <span class="small text-muted me-auto fw-semibold" id="pdRingkas"></span>
            <button type="button" class="btn btn-light btn-lg px-4" id="pdReset" style="border-radius:14px;font-weight:700;">Batal</button>
            <button class="btn btn-success kt-submit-btn px-5" type="submit" id="create">
              <i class="fas fa-check-circle me-2"></i>Daftarkan &amp; Cetak Tiket
            </button>
          </div>
        </form>
        </div>
      </div>
    </section>

    <!-- STEP 4: HASIL TIKET ANTREAN -->
    <section class="kt-stage d-none" id="ktStepResult">
      <div class="card kt-ticket-card">
        <div class="kt-ticket-head">
          <div class="small text-uppercase fw-semibold opacity-75" id="ktTicketLabel">Nomor Antrean Anda</div>
          <h4 class="fw-bold text-white mb-0 mt-1" id="ktTicketSubtitle">Layanan Admisi</h4>
        </div>
        <div class="card-body p-4 p-md-5 text-center">
          <div class="kt-ticket-number my-2" id="ktTicketNumber">-</div>

          <div class="kt-ticket-meta text-start mt-4 d-none" id="ktTicketMeta">
            <div class="d-flex justify-content-between py-1 d-none" id="ktMetaNamaRow">
              <span class="text-muted small">Nama Pasien</span>
              <strong class="text-dark" id="ktMetaNama">-</strong>
            </div>
            <div class="d-flex justify-content-between py-1 d-none" id="ktMetaPoliRow">
              <span class="text-muted small">Poli Tujuan</span>
              <strong class="text-dark" id="ktMetaPoli">-</strong>
            </div>
            <div class="d-flex justify-content-between py-1 d-none" id="ktMetaDokterRow">
              <span class="text-muted small">Dokter</span>
              <strong class="text-dark" id="ktMetaDokter">-</strong>
            </div>
          </div>

          <p class="text-muted mt-4 mb-4">
            Tiket sedang dicetak. Silakan ambil tiket Anda dan tunggu panggilan.
          </p>

          <div class="d-flex flex-wrap justify-content-center gap-2">
            <button type="button" class="btn btn-outline-dark btn-lg px-4" id="btnReprint" style="border-radius:14px;">
              <i class="fas fa-print me-2"></i>Cetak Ulang
            </button>
            <button type="button" class="btn btn-primary btn-lg px-4 fw-bold" id="btnSelesaiKiosk" style="border-radius:14px;">
              <i class="fas fa-home me-2"></i>Selesai (<span id="ktCountdown">8</span>)
            </button>
          </div>
        </div>
      </div>
    </section>

  </main>

  <!-- IFRAME TERSEMBUNYI UNTUK CETAK LANGSUNG DI HALAMAN YANG SAMA (TANPA TAB BARU) -->
  <iframe id="ktPrintFrame" style="position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;" aria-hidden="true"></iframe>

  <!-- VIRTUAL ON-SCREEN KEYBOARD (UNTUK KIOSK LAYAR SENTUH TANPA KEYBOARD FISIK) -->
  <div class="kt-kb" id="ktKeyboard" aria-hidden="true">
    <div class="kt-kb-inner">
      <div class="kt-kb-bar">
        <span><i class="fas fa-keyboard me-2 text-info"></i><b id="ktKbLabel">Papan Ketik Layar Sentuh</b></span>
        <div class="d-flex gap-2">
          <button type="button" class="btn btn-sm btn-outline-light" id="ktKbSwitch">123</button>
          <button type="button" class="btn btn-sm btn-outline-warning" id="ktKbClear">Bersihkan</button>
          <button type="button" class="btn btn-sm btn-success fw-bold px-3" id="ktKbClose"><i class="fas fa-chevron-down me-1"></i>Tutup</button>
        </div>
      </div>
      <div id="ktKbKeys"></div>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>
  <script src="controller/admisi/helper.js"></script>
  <script>
    window.USE_LOCAL_DOKTER = <?= $useLocalDokter ? 'true' : 'false' ?>;
    window.LAYANAN_BPJS = <?= $layananBpjs ? 'true' : 'false' ?>;
    window.KIOSK_MODE = true;
  </script>
  <script src="controller/admisi/pendaftaran.js?v=<?= @filemtime(__DIR__ . '/../../controller/admisi/pendaftaran.js') ?>"></script>
  <script src="assets/js/kioskSuara.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/kioskSuara.js') ?>"></script>
  <script>
    (function () {
      'use strict';

      const $id = id => document.getElementById(id);
      const steps = ['ktStepHome', 'ktStepCheckin', 'ktStepBpjsLama', 'ktStepResult'];
      let countdownTimer = null;
      let mjknTimer = null;
      let mjknSelected = null;
      let mjknLastQuery = '';
      let lastPrintUrl = '';
      let sedangAmbil = false;

      /* ================= JAM LIVE KIOSK ================= */
      function updateClock() {
        const now = new Date();
        $id('ktClockTime').textContent = now.toLocaleTimeString('id-ID', {
          timeZone: 'Asia/Jakarta',
          hour: '2-digit',
          minute: '2-digit',
          second: '2-digit',
          hour12: false
        });
        $id('ktClockDate').textContent = now.toLocaleDateString('id-ID', {
          timeZone: 'Asia/Jakarta',
          weekday: 'long',
          day: '2-digit',
          month: 'long',
          year: 'numeric'
        });
      }
      updateClock();
      setInterval(updateClock, 1000);

      /* ================= SESSION KEEP-ALIVE (HEARTBEAT TIAP 5 MENIT) ================= */
      let sessionExpiredShown = false;
      let keepAliveTimer = null;

      function pingSessionKiosk() {
        if (sessionExpiredShown || !navigator.onLine) return;
        fetch('controller/session/keepAlive.php', {
          method: 'POST',
          cache: 'no-store',
          credentials: 'same-origin'
        })
          .then(res => {
            if (res.status === 401 && !sessionExpiredShown) {
              sessionExpiredShown = true;
              if (keepAliveTimer) clearInterval(keepAliveTimer);
              // muat ulang: akun console dengan token 30 hari langsung login lagi, selain itu ke halaman login
              window.location.replace('module/admisi/counter-ticket');
            }
          })
          .catch(() => {
            // Abaikan error jaringan sementara; akan dicoba lagi pada interval berikutnya
          });
      }

      keepAliveTimer = setInterval(pingSessionKiosk, 5 * 60 * 1000);
      window.addEventListener('online', pingSessionKiosk);
      document.addEventListener('visibilitychange', () => {
        if (!document.hidden) pingSessionKiosk();
      });

      /* ================= VIRTUAL KEYBOARD ================= */
      let kbTarget = null;
      let kbMode = 'qwerty'; // 'qwerty' | 'numpad'
      const kbEl = $id('ktKeyboard');
      const kbKeysEl = $id('ktKbKeys');
      const kbSwitchBtn = $id('ktKbSwitch');

      const QWERTY_ROWS = [
        ['1', '2', '3', '4', '5', '6', '7', '8', '9', '0'],
        ['Q', 'W', 'E', 'R', 'T', 'Y', 'U', 'I', 'O', 'P'],
        ['A', 'S', 'D', 'F', 'G', 'H', 'J', 'K', 'L'],
        ['Z', 'X', 'C', 'V', 'B', 'N', 'M', 'BACKSPACE'],
        ['SPACE', 'DONE']
      ];

      const NUMPAD_ROWS = [
        ['1', '2', '3'],
        ['4', '5', '6'],
        ['7', '8', '9'],
        ['BACKSPACE', '0', 'DONE']
      ];

      function renderKeyboard() {
        const isNum = kbMode === 'numpad';
        kbSwitchBtn.textContent = isNum ? 'ABC' : '123';
        const rows = isNum ? NUMPAD_ROWS : QWERTY_ROWS;
        const wrapCls = isNum ? 'kt-kb-numpad' : '';
        kbKeysEl.innerHTML = `<div class="${wrapCls}">` + rows.map(row =>
          '<div class="kt-kb-row">' + row.map(key => {
            if (key === 'BACKSPACE') {
              return '<button type="button" class="kt-kb-key kt-kb-del" data-key="BACKSPACE"><i class="fas fa-delete-left"></i></button>';
            }
            if (key === 'SPACE') {
              return '<button type="button" class="kt-kb-key kt-kb-space" data-key=" ">SPASI</button>';
            }
            if (key === 'DONE') {
              return '<button type="button" class="kt-kb-key kt-kb-done" data-key="DONE"><i class="fas fa-check me-1"></i>Selesai</button>';
            }
            return `<button type="button" class="kt-kb-key" data-key="${key}">${key}</button>`;
          }).join('') + '</div>'
        ).join('') + '</div>';
      }

      function openKeyboard(inputEl, modeOverride) {
        if (!inputEl) return;
        kbTarget = inputEl;
        kbMode = modeOverride || inputEl.dataset.kbMode || 'qwerty';
        $id('ktKbLabel').textContent = inputEl.dataset.kbLabel || 'Papan Ketik Layar Sentuh';
        renderKeyboard();
        kbEl.classList.add('show');
        kbEl.setAttribute('aria-hidden', 'false');
        $id('ktBody').classList.add('kt-kb-open');
        setTimeout(() => {
          inputEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }, 120);
      }

      function closeKeyboard() {
        kbEl.classList.remove('show');
        kbEl.setAttribute('aria-hidden', 'true');
        $id('ktBody').classList.remove('kt-kb-open');
      }

      function applyKey(key) {
        if (!kbTarget) return;
        if (key === 'DONE') {
          closeKeyboard();
          return;
        }
        const maxLen = kbTarget.maxLength > 0 ? kbTarget.maxLength : 500;
        const start = typeof kbTarget.selectionStart === 'number' ? kbTarget.selectionStart : kbTarget.value.length;
        const end = typeof kbTarget.selectionEnd === 'number' ? kbTarget.selectionEnd : kbTarget.value.length;
        let val = kbTarget.value;
        let nextPos = start;

        if (key === 'BACKSPACE') {
          if (start !== end) {
            val = val.slice(0, start) + val.slice(end);
            nextPos = start;
          } else if (start > 0) {
            val = val.slice(0, start - 1) + val.slice(end);
            nextPos = start - 1;
          }
        } else {
          if (val.length - (end - start) >= maxLen) return;
          val = val.slice(0, start) + key + val.slice(end);
          nextPos = start + key.length;
        }

        kbTarget.value = val;
        kbTarget.focus();
        try { kbTarget.setSelectionRange(nextPos, nextPos); } catch (e) {}
        kbTarget.dispatchEvent(new Event('input', { bubbles: true }));
      }

      // Gunakan pointerdown + preventDefault agar fokus tidak hilang saat mengetuk tombol keyboard
      kbEl.addEventListener('pointerdown', e => {
        const keyBtn = e.target.closest('[data-key]');
        if (keyBtn) {
          e.preventDefault();
          applyKey(keyBtn.dataset.key);
          return;
        }
        if (e.target.closest('#ktKbSwitch')) {
          e.preventDefault();
          kbMode = kbMode === 'numpad' ? 'qwerty' : 'numpad';
          renderKeyboard();
          return;
        }
        if (e.target.closest('#ktKbClear')) {
          e.preventDefault();
          if (kbTarget) {
            kbTarget.value = '';
            kbTarget.focus();
            kbTarget.dispatchEvent(new Event('input', { bubbles: true }));
          }
          return;
        }
        if (e.target.closest('#ktKbClose')) {
          e.preventDefault();
          closeKeyboard();
        }
      });

      document.querySelectorAll('.kt-kb-input').forEach(inp => {
        inp.addEventListener('focus', () => openKeyboard(inp));
      });

      document.querySelectorAll('[data-open-kb]').forEach(btn => {
        btn.addEventListener('click', () => {
          const el = $id(btn.dataset.openKb);
          if (el) {
            el.focus();
            openKeyboard(el);
          }
        });
      });

      /* ================= POLI TOUCH TILES (SINKRON DENGAN #kodepoli) ================= */
      const selPoli = $id('kodepoli');
      const poliGrid = $id('ktPoliGrid');

      function renderPoliTiles() {
        const opts = Array.from(selPoli.options).filter(o => o.value !== '');
        if (!opts.length) {
          const msg = selPoli.options[0] ? selPoli.options[0].text : 'Tidak ada poli tersedia';
          poliGrid.innerHTML = `<div class="text-muted small">${msg}</div>`;
          return;
        }
        const currentVal = selPoli.value;
        poliGrid.innerHTML = opts.map(o => {
          const active = o.value === currentVal ? 'active' : '';
          return `<button type="button" class="kt-poli-tile ${active}" data-poli="${o.value}">
            <span class="kt-poli-ico"><i class="fas fa-hospital-user"></i></span>
            <span>${o.text}</span>
          </button>`;
        }).join('');
      }

      const poliObserver = new MutationObserver(renderPoliTiles);
      poliObserver.observe(selPoli, { childList: true });
      selPoli.addEventListener('change', renderPoliTiles);

      poliGrid.addEventListener('click', e => {
        const btn = e.target.closest('.kt-poli-tile');
        if (!btn) return;
        selPoli.value = btn.dataset.poli;
        selPoli.dispatchEvent(new Event('change', { bubbles: true }));
        renderPoliTiles();
      });

      /* ================= CHIP KELUHAN CEPAT ================= */
      const keluhanEl = $id('keluhan');
      const keluhanChips = $id('ktKeluhanChips');

      function syncKeluhanChips() {
        const parts = keluhanEl.value.split(',').map(s => s.trim().toLowerCase()).filter(Boolean);
        keluhanChips.querySelectorAll('.kt-chip').forEach(btn => {
          btn.classList.toggle('active', parts.includes(btn.dataset.keluhan.toLowerCase()));
        });
      }

      keluhanChips.addEventListener('click', e => {
        const btn = e.target.closest('.kt-chip');
        if (!btn) return;
        const text = btn.dataset.keluhan;
        const parts = keluhanEl.value.split(',').map(s => s.trim()).filter(Boolean);
        const idx = parts.findIndex(p => p.toLowerCase() === text.toLowerCase());
        if (idx >= 0) {
          parts.splice(idx, 1);
        } else {
          parts.push(text);
        }
        keluhanEl.value = parts.join(', ');
        keluhanEl.classList.remove('is-invalid');
        syncKeluhanChips();
      });

      keluhanEl.addEventListener('input', syncKeluhanChips);

      // Update nomor langkah keluhan (3 jika kunjungan sehat, 4 jika kunjungan sakit)
      $id('pdJenis').addEventListener('change', () => {
        const isSakit = $id('jSakit').checked;
        $id('ktStepKeluhanNum').textContent = isSakit ? '4' : '3';
      });

      /* ================= SINKRON STATE KIOSK DARI pendaftaran.js ================= */
      function cekTampilHp() {
        const hp = ($id('pdHp').value || '').replace(/\D/g, '');
        $id('ktHpWrap').classList.toggle('d-none', hp.length >= 10);
      }

      window.ON_KIOSK_STATE = function (state, payload) {
        if (state === 'reset') {
          closeKeyboard();
          $id('ktBpjsLoading').classList.add('d-none');
          $id('ktAreaContent').classList.add('d-none');
          $id('pdCariCard').classList.remove('d-none');
          $id('ktBpjsBlocked').classList.add('d-none');
          $id('pdForm').classList.remove('d-none');
          $id('ktHpWrap').classList.add('d-none');
          syncKeluhanChips();
          return;
        }
        if (state === 'loading' || state === 'pasien' || state === 'checking_bpjs') {
          closeKeyboard();
          $id('pdCariCard').classList.add('d-none');
          $id('ktAreaContent').classList.add('d-none');
          $id('ktBpjsLoading').classList.remove('d-none');
          if (state === 'checking_bpjs' && payload && payload.P && payload.P.nama) {
            $id('ktLoadingTitle').textContent = 'Memverifikasi Kepesertaan BPJS…';
            $id('ktLoadingDesc').textContent = 'Sedang mengecek status kepesertaan BPJS atas nama ' + payload.P.nama + '. Mohon tunggu sebentar.';
          } else if (window.LAYANAN_BPJS === false) {
            $id('ktLoadingTitle').textContent = 'Memuat Data Pasien…';
            $id('ktLoadingDesc').textContent = 'Mohon tunggu sebentar, sistem sedang memuat data Anda.';
          } else {
            $id('ktLoadingTitle').textContent = 'Memeriksa Data & Kepesertaan BPJS…';
            $id('ktLoadingDesc').textContent = 'Mohon tunggu sebentar, sistem sedang memuat data pasien dan memverifikasi BPJS Anda.';
          }
          return;
        }
        if (state === 'bpjs') {
          const B = (payload && payload.B) || {};
          const aktif = !!B.aktif;
          const bedaFktp = !!B.fktpLain;
          $id('ktBpjsLoading').classList.add('d-none');
          $id('ktAreaContent').classList.remove('d-none');
          cekTampilHp();
          syncKeluhanChips();
          if (window.LAYANAN_BPJS === false) {
            // klinik umum: tidak ada verifikasi BPJS, pasien langsung lanjut sebagai pasien umum
            $id('ktBpjsBadge').className = 'kt-pill bg-primary-subtle text-primary';
            $id('ktBpjsBadge').innerHTML = '<i class="fas fa-user"></i> Pasien Umum';
            $id('ktBpjsBlocked').classList.add('d-none');
            $id('pdForm').classList.remove('d-none');
          } else if (aktif && !bedaFktp) {
            $id('ktBpjsBadge').className = 'kt-pill bg-success-subtle text-success';
            $id('ktBpjsBadge').innerHTML = '<i class="fas fa-circle-check"></i> BPJS Aktif';
            $id('ktBpjsBlocked').classList.add('d-none');
            $id('pdForm').classList.remove('d-none');
          } else if (bedaFktp) {
            const fktpPeserta = B.nmProvider || B.kdProvider || 'FKTP lain';
            $id('ktBpjsBadge').className = 'kt-pill bg-warning-subtle text-dark';
            $id('ktBpjsBadge').innerHTML = '<i class="fas fa-hospital"></i> Terdaftar di Faskes Lain';
            $id('ktBlockedIcon').className = 'mb-2 text-warning';
            $id('ktBlockedIcon').innerHTML = '<i class="fas fa-hospital-user"></i>';
            $id('ktBlockedTitle').textContent = 'Tidak Dapat Mendaftar Mandiri — Berbeda Faskes (FKTP)';
            $id('ktBlockedDesc').innerHTML = 'Peserta BPJS terdaftar di <b>' + escHtml(fktpPeserta) + '</b> (bukan faskes ini). Pasien berbeda faskes tidak diperbolehkan mendaftar mandiri di kiosk. <b>Silakan langsung menuju Loket Pendaftaran</b> agar dibantu petugas.';
            $id('ktBpjsBlocked').classList.remove('d-none');
            $id('pdForm').classList.add('d-none');
          } else {
            $id('ktBpjsBadge').className = 'kt-pill bg-danger-subtle text-danger';
            $id('ktBpjsBadge').innerHTML = '<i class="fas fa-circle-xmark"></i> BPJS Belum Terverifikasi';
            $id('ktBlockedIcon').className = 'mb-2 text-danger';
            $id('ktBlockedIcon').innerHTML = '<i class="fas fa-circle-exclamation"></i>';
            $id('ktBlockedTitle').textContent = 'Pendaftaran Mandiri BPJS Belum Dapat Dilanjutkan';
            $id('ktBlockedDesc').textContent = 'Kepesertaan BPJS Anda belum aktif atau sedang tidak dapat diverifikasi. Silakan menuju loket pendaftaran agar petugas kami membantu Anda.';
            $id('ktBpjsBlocked').classList.remove('d-none');
            $id('pdForm').classList.add('d-none');
          }
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      };

      $id('btnCancelLoading').addEventListener('click', () => {
        if (typeof window.PD_RESET === 'function') window.PD_RESET();
      });

      /* ================= NAVIGASI STEP ================= */
      function stopCountdown() {
        if (countdownTimer) {
          clearInterval(countdownTimer);
          countdownTimer = null;
        }
        if (mjknTimer) {
          clearInterval(mjknTimer);
          mjknTimer = null;
        }
      }

      function showStep(stepId) {
        stopCountdown();
        closeKeyboard();
        steps.forEach(s => $id(s).classList.toggle('d-none', s !== stepId));
        $id('ktMain').classList.toggle('kt-main-top', stepId === 'ktStepBpjsLama' || stepId === 'ktStepCheckin');
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }

      function kembaliKeAwal() {
        if (typeof window.PD_RESET === 'function') {
          window.PD_RESET();
        }
        showStep('ktStepHome');
      }

      /* ================= TAMPILKAN & CETAK TIKET (IFRAME DI HALAMAN SAMA) ================= */
      const printFrame = $id('ktPrintFrame');

      function mulaiCountdownKembali(detik) {
        stopCountdown();
        let sisa = detik;
        $id('ktCountdown').textContent = sisa;
        countdownTimer = setInterval(() => {
          sisa -= 1;
          if (sisa <= 0) {
            kembaliKeAwal();
          } else {
            $id('ktCountdown').textContent = sisa;
          }
        }, 1000);
      }

      function cetakViaIframe(url, kembaliSetelahCetak) {
        if (!url) return;
        let sudahSelesai = false;
        const selesaiCetak = () => {
          if (sudahSelesai) return;
          sudahSelesai = true;
          if (kembaliSetelahCetak) {
            mulaiCountdownKembali(2);
          }
        };

        printFrame.onload = () => {
          try {
            const win = printFrame.contentWindow;
            if (!win) return;
            win.onafterprint = selesaiCetak;
            win.focus();
            win.print();
          } catch (err) {
            // Fallback jika browser membatasi akses iframe
            window.open(url.replace('&embed=1', ''), '_blank');
          }
        };
        printFrame.src = url;
      }

      function tampilkanTiket(opts) {
        const nomor = opts.no_antrian || '-';
        const layanan = opts.layanan || 'Layanan Admisi';
        const nama = (opts.nama || '').trim();
        const poli = (opts.poli || '').trim();
        const dokter = (opts.dokter || '').trim();

        $id('ktTicketLabel').textContent = opts.label || 'Nomor Antrean Anda';
        $id('ktTicketSubtitle').textContent = layanan;
        $id('ktTicketNumber').textContent = nomor;

        const hasMeta = !!(nama || poli || dokter);
        $id('ktTicketMeta').classList.toggle('d-none', !hasMeta);

        $id('ktMetaNamaRow').classList.toggle('d-none', !nama);
        $id('ktMetaNama').textContent = nama || '-';

        $id('ktMetaPoliRow').classList.toggle('d-none', !poli);
        $id('ktMetaPoli').textContent = poli || '-';

        $id('ktMetaDokterRow').classList.toggle('d-none', !dokter);
        $id('ktMetaDokter').textContent = dokter || '-';

        const params = new URLSearchParams();
        params.set('no_antrian', nomor);
        if (layanan) params.set('layanan', layanan);
        if (nama) params.set('nama', nama);
        if (poli) params.set('poli', poli);
        if (dokter) params.set('dokter', dokter);
        params.set('embed', '1');

        lastPrintUrl = 'module/print/e-ticket-admisi.php?' + params.toString();

        showStep('ktStepResult');
        // Fallback countdown bila event afterprint tidak terpicu; akan dipercepat ke 2 detik begitu selesai print
        mulaiCountdownKembali(15);
        cetakViaIframe(lastPrintUrl, true);
      }

      /* ================= AMBIL TIKET ADMISI (U- / B-) ================= */
      function ambilTiketAdmisi(jenis, triggerBtn) {
        if (sedangAmbil) return;
        sedangAmbil = true;
        if (triggerBtn) triggerBtn.disabled = true;

        fetch('controller/queue/admisiTicket.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ jenis_layanan: jenis })
        })
          .then(res => res.json())
          .then(res => {
            if (res && res.status === 'success') {
              const isBpjs = jenis === 'BPJS';
              tampilkanTiket({
                no_antrian: res.no_antrian,
                label: isBpjs ? 'Antrean Pasien Baru BPJS' : 'Antrean Pasien Umum',
                layanan: isBpjs ? 'Loket Pendaftaran BPJS' : 'Loket Pendaftaran Umum',
                nama: '',
                poli: '',
                dokter: ''
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Gagal Mengambil Tiket',
                text: (res && res.message) || 'Terjadi kesalahan saat membuat antrean.',
                confirmButtonColor: '#0f9b8e'
              });
            }
          })
          .catch(() => {
            Swal.fire({
              icon: 'error',
              title: 'Koneksi Bermasalah',
              text: 'Gagal menghubungi server. Silakan coba lagi.',
              confirmButtonColor: '#0f9b8e'
            });
          })
          .finally(() => {
            sedangAmbil = false;
            if (triggerBtn) triggerBtn.disabled = false;
          });
      }

      /* ================= HOOK DARI pendaftaran.js ================= */
      window.ON_PENDAFTARAN_SUCCESS = function (res, info) {
        if (info && typeof info.reset === 'function') {
          info.reset();
        }
        tampilkanTiket({
          no_antrian: res.antian || '-',
          label: 'Pendaftaran Berhasil',
          layanan: 'Antrean Poliklinik (BPJS)',
          nama: (info && info.nama) || '',
          poli: (info && info.poli) || '',
          dokter: (info && info.dokter) || ''
        });
      };

      window.ON_KIOSK_PASIEN_BARU = function () {
        if (typeof window.PD_RESET === 'function') {
          window.PD_RESET();
        }
        ambilTiketAdmisi('BPJS', null);
      };

      // Delegasi klik tombol ambil antrean loket di dalam #pdBpjsBox
      document.addEventListener('click', e => {
        if (e.target.closest('#pdBpjsBox [data-kiosk-baru]')) {
          window.ON_KIOSK_PASIEN_BARU();
        }
      });

      /* ================= CHECK-IN MOBILE JKN ================= */
      const escHtml = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const tglJktHariIni = () => new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });
      const inisialNama = n => String(n || '?').replace(/^\s*(an|by|ny|tn|nn|sdr|sdri|drg?)\.?\s+/i, '').trim().split(/\s+/).slice(0, 2).map(w => w[0] || '').join('').toUpperCase() || '?';
      const BLN_ID = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      const fmtTglIndo = s => {
        const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/) || String(s || '').match(/^(\d{2})-(\d{2})-(\d{4})/);
        if (!m) return '';
        const [y, mo, d] = m[1].length === 4 ? [m[1], m[2], m[3]] : [m[3], m[2], m[1]];
        return (+d) + ' ' + BLN_ID[mo - 1] + ' ' + y;
      };
      const sorotTeks = (teks, q) => {
        const raw = String(teks || '');
        if (!q) return escHtml(raw);
        const i = raw.toLowerCase().indexOf(q.toLowerCase());
        return i < 0 ? escHtml(raw) : escHtml(raw.slice(0, i)) + '<span class="pd-mark">' + escHtml(raw.slice(i, i + q.length)) + '</span>' + escHtml(raw.slice(i + q.length));
      };

      let mjknCache = [];
      let mjknLoaded = false;
      let mjknLoadingPromise = null;
      let mjknMatches = [];
      let mjknDebounce = null;

      function muatDataMjkn(force) {
        if (!force && mjknLoaded) return Promise.resolve(mjknCache);
        if (mjknLoadingPromise) return mjknLoadingPromise;
        const hari = tglJktHariIni();
        mjknLoadingPromise = fetch(`controller/admisi/services/listpatientjkn.php?fromDate=${encodeURIComponent(hari)}&toDate=${encodeURIComponent(hari)}`, { cache: 'no-store' })
          .then(res => res.json())
          .then(res => {
            mjknCache = (res && Array.isArray(res.data)) ? res.data : [];
            mjknLoaded = true;
            return mjknCache;
          })
          .finally(() => {
            mjknLoadingPromise = null;
          });
        return mjknLoadingPromise;
      }

      function filterMjkn(rows, q) {
        const qLow = q.toLowerCase();
        const qDigits = q.replace(/\D/g, '');
        return rows.filter(r => {
          const nama = String(r.patient_name || '').toLowerCase();
          const bpjs = String(r.no_bpjs || '').replace(/\D/g, '');
          const nik = String(r.nik || '').replace(/\D/g, '');
          const rm = String(r.nomor_rm || '').toLowerCase();
          const antri = String(r.visit_antrian || '').toLowerCase();
          if (nama.includes(qLow) || rm.includes(qLow) || antri === qLow) return true;
          if (qDigits.length >= 3 && (bpjs.includes(qDigits) || nik.includes(qDigits))) return true;
          return false;
        });
      }

      function mulaiCountdownMjkn() {
        if (mjknTimer) {
          clearInterval(mjknTimer);
          mjknTimer = null;
        }
        let sisa = 10;
        const el = $id('ktMjknCountdown');
        if (el) el.textContent = sisa;
        mjknTimer = setInterval(() => {
          sisa -= 1;
          const numEl = $id('ktMjknCountdown');
          if (sisa <= 0) {
            kembaliKeAwal();
          } else if (numEl) {
            numEl.textContent = sisa;
          }
        }, 1000);
      }

      function lanjutKePasienLamaDariMjkn() {
        stopCountdown();
        if (typeof window.PD_RESET === 'function') {
          window.PD_RESET();
        }
        showStep('ktStepBpjsLama');
        setTimeout(() => {
          const pdCari = $id('pdCari');
          pdCari.focus();
          if (mjknLastQuery) {
            pdCari.value = mjknLastQuery;
            pdCari.dispatchEvent(new Event('input', { bubbles: true }));
          }
        }, 150);
      }

      function renderDropdownMjkn(q) {
        const box = $id('ktMjknHasil');
        if (mjknTimer) {
          clearInterval(mjknTimer);
          mjknTimer = null;
        }
        if (!mjknMatches.length) {
          box.innerHTML = `<div class="pd-kosong p-4">
            <div class="text-warning mb-2" style="font-size:2rem;"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="fw-bold text-dark fs-6 mb-1">Data "${escHtml(q)}" tidak ditemukan di Mobile JKN</div>
            <div class="small text-muted mb-3" style="max-width:560px;margin:0 auto;">
              Kamu belum melakukan pendaftaran melalui Mobile JKN. Silakan daftar terlebih dahulu melalui Mobile JKN atau mengambil antrean pasien BPJS lama.
            </div>
            <div class="d-flex flex-wrap justify-content-center gap-2">
              <button type="button" class="btn btn-outline-dark fw-bold px-4" data-mjkn-tutup="1" style="border-radius:12px;">
                <i class="fas fa-times me-1"></i>Tutup (<span id="ktMjknCountdown">10</span>)
              </button>
              <button type="button" class="btn btn-success fw-bold px-4" data-mjkn-lama="1" style="border-radius:12px;">
                <i class="fas fa-arrow-right me-1"></i>Lanjut ke Pendaftaran Pasien Lama
              </button>
            </div>
          </div>`;
          box.classList.remove('d-none');
          mulaiCountdownMjkn();
          return;
        }
        box.innerHTML = mjknMatches.slice(0, 15).map((r, i) => {
          const statusBadge = r.visit_status === 10
            ? '<span class="badge bg-warning-subtle text-dark ms-1">Belum Check-In</span>'
            : r.visit_status === 99
              ? '<span class="badge bg-danger-subtle text-danger ms-1">Batal</span>'
              : '<span class="badge bg-primary-subtle text-primary ms-1">Sudah Check-In</span>';
          const jam = r.visit_time ? String(r.visit_time).slice(0, 5) : '';
          const lahir = fmtTglIndo(r.tgl_lahir);
          const inis = escHtml(inisialNama(r.patient_name));
          const fotoHtml = r.face_image
            ? `<img src="${escHtml(r.face_image)}" alt="Foto" data-inisial="${inis}" onerror="const p=this.parentNode;p.textContent=this.dataset.inisial">`
            : inis;
          return `<div class="pd-item" data-mjkn-drop="${i}">
            <span class="pd-ava ${r.patient_gender === 'Perempuan' ? 'p' : ''}">${fotoHtml}</span>
            <div class="min-w-0 flex-grow-1 text-start">
              <div class="fw-bold text-truncate">${sorotTeks(r.patient_name || '-', q)} ${statusBadge}</div>
              <div class="small text-muted text-truncate">
                <span class="pd-rm">${sorotTeks(r.nomor_rm || '-', q)}</span>
                ${lahir ? ' · Lahir ' + escHtml(lahir) : ''}
                ${r.nik ? ' · NIK ' + sorotTeks(r.nik, q) : ''}
                ${r.no_bpjs ? ' · BPJS ' + sorotTeks(r.no_bpjs, q) : ''}
              </div>
              <div class="small text-primary fw-semibold text-truncate mt-1">
                ${escHtml(r.poli_name || '-')} · ${escHtml(r.doctor_name || '-')}${jam ? ' · ' + escHtml(jam) + ' WIB' : ''}
              </div>
            </div>
            <span class="badge bg-success-subtle text-success fs-6 px-3 py-2 text-nowrap">${escHtml(r.visit_antrian || '-')}</span>
          </div>`;
        }).join('');
        box.classList.remove('d-none');
      }

      function liveCariMjkn() {
        const q = $id('ktMjknCari').value.trim();
        const box = $id('ktMjknHasil');
        mjknLastQuery = q;
        if (mjknTimer) {
          clearInterval(mjknTimer);
          mjknTimer = null;
        }
        if (q.length < 2) {
          box.classList.add('d-none');
          return;
        }
        if (!mjknLoaded) {
          box.innerHTML = '<div class="pd-kosong"><span class="spinner-border spinner-border-sm me-2"></span>Mencari booking Mobile JKN…</div>';
          box.classList.remove('d-none');
        }
        muatDataMjkn(false)
          .then(rows => {
            if ($id('ktMjknCari').value.trim() !== q) return;
            mjknMatches = filterMjkn(rows, q);
            renderDropdownMjkn(q);
          })
          .catch(() => {
            box.innerHTML = '<div class="pd-kosong text-danger">Gagal memuat data Mobile JKN. Coba lagi.</div>';
            box.classList.remove('d-none');
          });
      }

      function resetCheckinView() {
        stopCountdown();
        mjknSelected = null;
        mjknMatches = [];
        $id('ktMjknCari').value = '';
        $id('ktMjknHasil').classList.add('d-none');
        $id('ktMjknHasil').innerHTML = '';
        $id('ktMjknSearchCard').classList.remove('d-none');
        $id('ktMjknDetail').classList.add('d-none');
      }

      function tampilkanDetailMjkn(item) {
        stopCountdown();
        closeKeyboard();
        mjknSelected = item;

        $id('ktMjknHasil').classList.add('d-none');
        $id('ktMjknSearchCard').classList.add('d-none');
        $id('ktMjknDetail').classList.remove('d-none');

        const jam = item.visit_time ? String(item.visit_time).slice(0, 5) + ' WIB' : '-';
        const tgl = item.visit_date || tglJktHariIni();
        const fotoBox = $id('ktMjknPhoto');
        const inisDetail = inisialNama(item.patient_name);
        fotoBox.classList.toggle('p', item.patient_gender === 'Perempuan');
        if (item.face_image) {
          fotoBox.innerHTML = `<img src="${escHtml(item.face_image)}" alt="Foto ${escHtml(item.patient_name || '')}" data-inisial="${escHtml(inisDetail)}" onerror="const p=this.parentNode;p.textContent=this.dataset.inisial">`;
        } else {
          fotoBox.textContent = inisDetail;
        }

        $id('ktMjknAntrian').textContent = item.visit_antrian || '-';
        $id('ktMjknNama').textContent = item.patient_name || '-';
        $id('ktMjknNik').textContent = item.nik || '-';
        $id('ktMjknBpjs').textContent = item.no_bpjs || '-';
        $id('ktMjknPoli').textContent = item.poli_name || '-';
        $id('ktMjknDokter').textContent = item.doctor_name || '-';
        $id('ktMjknJam').textContent = jam + ' · ' + tgl;

        const badge = $id('ktMjknStatusBadge');
        const alertEl = $id('ktMjknInfoAlert');
        const btnCheckin = $id('btnDoCheckin');
        const btnCetakUlang = $id('btnMjknCetakUlang');

        if (item.visit_status === 10) {
          badge.className = 'kt-pill bg-success-subtle text-success mb-2';
          badge.innerHTML = '<i class="fas fa-circle-check"></i> Booking Mobile JKN Valid — Siap Check-In';
          alertEl.classList.add('d-none');
          btnCheckin.classList.remove('d-none');
          btnCetakUlang.classList.add('d-none');
        } else if (item.visit_status === 99) {
          badge.className = 'kt-pill bg-danger-subtle text-danger mb-2';
          badge.innerHTML = '<i class="fas fa-circle-xmark"></i> Booking Dibatalkan';
          alertEl.className = 'alert alert-danger text-center mb-4';
          alertEl.textContent = 'Booking Mobile JKN ini sudah dibatalkan.';
          alertEl.classList.remove('d-none');
          btnCheckin.classList.add('d-none');
          btnCetakUlang.classList.add('d-none');
        } else {
          badge.className = 'kt-pill bg-primary-subtle text-primary mb-2';
          badge.innerHTML = '<i class="fas fa-check-double"></i> Sudah Check-In';
          alertEl.className = 'alert alert-info text-center mb-4';
          alertEl.textContent = 'Anda sudah melakukan check-in sebelumnya. Sentuh Cetak Ulang Tiket jika diperlukan.';
          alertEl.classList.remove('d-none');
          btnCheckin.classList.add('d-none');
          btnCetakUlang.classList.remove('d-none');
        }
      }

      /* ================= EVENT TOMBOL KIOSK ================= */
      $id('btnPilihCheckin').addEventListener('click', function () {
        resetCheckinView();
        showStep('ktStepCheckin');
        muatDataMjkn(true).catch(() => {});
        setTimeout(() => $id('ktMjknCari').focus(), 150);
      });

      $id('ktMjknCari').addEventListener('input', () => {
        clearTimeout(mjknDebounce);
        mjknDebounce = setTimeout(liveCariMjkn, 150);
      });

      $id('ktMjknHasil').addEventListener('mousedown', e => {
        const it = e.target.closest('[data-mjkn-drop]');
        if (it) {
          e.preventDefault();
          const picked = mjknMatches[Number(it.dataset.mjknDrop)];
          if (picked) tampilkanDetailMjkn(picked);
          return;
        }
        if (e.target.closest('[data-mjkn-tutup]')) {
          e.preventDefault();
          kembaliKeAwal();
          return;
        }
        if (e.target.closest('[data-mjkn-lama]')) {
          e.preventDefault();
          lanjutKePasienLamaDariMjkn();
        }
      });

      $id('ktMjknCari').addEventListener('blur', () => {
        setTimeout(() => {
          // Jangan tutup dropdown jika sedang menampilkan pilihan tidak ditemukan
          if (!$id('ktMjknHasil').querySelector('[data-mjkn-lama]')) {
            $id('ktMjknHasil').classList.add('d-none');
          }
        }, 180);
      });

      $id('ktMjknCari').addEventListener('focus', () => {
        if ($id('ktMjknCari').value.trim().length >= 2) liveCariMjkn();
      });

      $id('btnBackFromCheckin').addEventListener('click', kembaliKeAwal);

      $id('btnMjknCariUlang').addEventListener('click', () => {
        resetCheckinView();
        setTimeout(() => $id('ktMjknCari').focus(), 120);
      });

      $id('btnDoCheckin').addEventListener('click', function () {
        if (!mjknSelected || !mjknSelected.visit_ID) return;
        const btn = this;
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses Check-In…';

        const body = new URLSearchParams();
        body.set('visit', mjknSelected.visit_ID);

        fetch('controller/admisi/services/chackin.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body.toString()
        })
          .then(res => res.json())
          .then(res => {
            if (res && res.success) {
              const item = mjknSelected;
              tampilkanTiket({
                no_antrian: item.visit_antrian || '-',
                label: 'Check-In Mobile JKN Berhasil',
                layanan: 'Antrean Poliklinik (Mobile JKN)',
                nama: item.patient_name || '',
                poli: item.poli_name || '',
                dokter: item.doctor_name || ''
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Gagal Check-In',
                text: (res && res.message) || 'Terjadi kesalahan saat melakukan check-in.',
                confirmButtonColor: '#0f9b8e'
              });
            }
          })
          .catch(() => {
            Swal.fire({
              icon: 'error',
              title: 'Koneksi Bermasalah',
              text: 'Gagal menghubungi server untuk proses check-in.',
              confirmButtonColor: '#0f9b8e'
            });
          })
          .finally(() => {
            btn.disabled = false;
            btn.innerHTML = origHtml;
          });
      });

      $id('btnMjknCetakUlang').addEventListener('click', () => {
        if (!mjknSelected) return;
        tampilkanTiket({
          no_antrian: mjknSelected.visit_antrian || '-',
          label: 'Cetak Ulang Tiket Mobile JKN',
          layanan: 'Antrean Poliklinik (Mobile JKN)',
          nama: mjknSelected.patient_name || '',
          poli: mjknSelected.poli_name || '',
          dokter: mjknSelected.doctor_name || ''
        });
      });

      $id('btnPilihBpjs').addEventListener('click', function () {
        if (typeof window.PD_RESET === 'function') {
          window.PD_RESET();
        }
        showStep('ktStepBpjsLama');
        setTimeout(() => $id('pdCari').focus(), 150);
      });

      $id('btnBackFromLama').addEventListener('click', kembaliKeAwal);

      $id('btnBlockedGanti').addEventListener('click', function () {
        if (typeof window.PD_RESET === 'function') window.PD_RESET();
      });

      $id('btnBlockedHome').addEventListener('click', kembaliKeAwal);

      $id('btnReprint').addEventListener('click', function () {
        if (lastPrintUrl) {
          cetakViaIframe(lastPrintUrl, true);
        }
      });

      $id('btnSelesaiKiosk').addEventListener('click', kembaliKeAwal);
    })();
  </script>
</body>

</html>
