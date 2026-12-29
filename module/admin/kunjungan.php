<?php
/**
 * Pemeriksaan Medis rawat jalan (dokter/perawat) + kunjungan PCare.
 * Logika di controller/doctor/kunjunganrj.js
 * (ambil data: controller/admisi/services/doctor/getDataKunjungan.php, simpan: .../insertKunjungan.php).
 * Semua ID dan name form dipertahankan untuk kompatibilitas backend & PCare.
 */
$title = 'Pemeriksaan';
require '../../controller/view.php';
require '../../database/connect.php';
// Klinik Hewan: pemeriksaan memakai RME Hewan (satu form, ikut mengisi data kunjungan)
require_once __DIR__ . '/../../utility/liniProduk.php';
if (klinikHewan($koneksi, (int) ($_SESSION['id_customer'] ?? 0))) {
   header('Location: rme_hewan?' . http_build_query(['no' => (string) ($_GET['no'] ?? ''), 'rm' => (string) ($_GET['rm'] ?? ''), 'rme' => 'a']));
   exit;
}
require '../../controller/visit/assesmen.php';
$no = trim((string) ($_GET['no'] ?? ''));
$rm = trim((string) ($_GET['rm'] ?? ''));
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .pm {
      --pm-ink: #0f172a;
      --pm-muted: #475569;
      --pm-border: #cbd5e1;
      --pm-control-border: #78859b;
      --pm-surface: #ffffff;
      --pm-subtle: #f8fafc;
      --pm-accent: #1d4ed8;
      --pm-accent-hover: #1e40af;
      --pm-accent-soft: #eff6ff;
      --pm-accent-ink: #1e3a8a;
      --pm-ok-bg: #ecfdf5;
      --pm-ok-ink: #065f46;
      --pm-ok-border: #059669;
      --pm-warn-bg: #fffbeb;
      --pm-warn-ink: #92400e;
      --pm-warn-border: #d97706;
      --pm-err-bg: #fef2f2;
      --pm-err-ink: #991b1b;
      --pm-err-border: #dc2626;
      color: var(--pm-ink);
    }

    /* Base interaction affordances (R-39 & R-32) */
    .pm button:not(:disabled),
    .pm select:not(:disabled),
    .pm label[for],
    .pm input[type="checkbox"]:not(:disabled),
    .pm input[type="radio"]:not(:disabled) {
      cursor: pointer;
    }

    .pm button:disabled,
    .pm select:disabled,
    .pm input:disabled,
    .pm textarea:disabled {
      cursor: not-allowed;
    }

    .pm :is(button, a, input, select, textarea, [tabindex]):focus-visible {
      outline: 2px solid var(--pm-accent);
      outline-offset: 2px;
      box-shadow: none;
    }

    /* Form header */
    .pm .kepala {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 16px;
    }

    .pm .kepala-main {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      min-width: 0;
    }

    .pm .kepala .ic {
      width: 44px;
      height: 44px;
      border-radius: 10px;
      background: #dbeafe;
      color: var(--pm-accent-ink);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-size: 1.3rem;
      flex-shrink: 0;
    }

    .pm .kepala h1 {
      font-size: clamp(1.1rem, 1.4vw, 1.3rem);
      line-height: 1.3;
      margin: 0 0 2px;
      font-weight: 700;
      color: var(--pm-ink);
    }

    .pm .kepala p {
      margin: 0;
      font-size: 0.875rem;
      color: var(--pm-muted);
    }

    .pm .mode-badge {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 6px 12px;
      border-radius: 6px;
      font-size: 0.8125rem;
      font-weight: 600;
      background: var(--pm-accent-soft);
      color: var(--pm-accent-ink);
      border: 1px solid #bfdbfe;
      white-space: nowrap;
    }

    /* Loading & error state banners (R-27) */
    .pm .state-banner {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
      padding: 12px 14px;
      border-radius: 10px;
      margin-bottom: 14px;
      font-size: 0.875rem;
    }

    .pm .state-banner--loading {
      background: var(--pm-accent-soft);
      border: 1px solid #bfdbfe;
      color: var(--pm-accent-ink);
    }

    .pm .state-banner--error {
      background: var(--pm-err-bg);
      border: 1px solid var(--pm-err-border);
      color: var(--pm-err-ink);
      justify-content: space-between;
    }

    /* Section jump navigation & completion tracker */
    .pm .step-nav {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 8px;
      margin-bottom: 16px;
    }

    .pm .step-btn {
      display: flex;
      align-items: center;
      gap: 10px;
      min-height: 48px;
      padding: 8px 12px;
      border-radius: 10px;
      border: 1px solid var(--pm-control-border);
      background: var(--pm-surface);
      color: var(--pm-ink);
      text-align: left;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pm .step-btn:hover {
      background: var(--pm-subtle);
      border-color: var(--pm-accent);
    }

    .pm .step-btn:active {
      background: var(--pm-accent-soft);
    }

    .pm .step-btn.is-done {
      border-color: var(--pm-ok-border);
      background: var(--pm-ok-bg);
    }

    .pm .step-btn .step-num {
      width: 26px;
      height: 26px;
      border-radius: 6px;
      background: #dbeafe;
      color: var(--pm-accent-ink);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 700;
      font-size: 0.8125rem;
      flex-shrink: 0;
    }

    .pm .step-btn.is-done .step-num {
      background: var(--pm-ok-border);
      color: #ffffff;
    }

    .pm .step-btn .step-text {
      min-width: 0;
      display: flex;
      flex-direction: column;
      line-height: 1.25;
    }

    .pm .step-btn .step-title {
      font-size: 0.8125rem;
      font-weight: 700;
      color: var(--pm-ink);
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }

    .pm .step-btn .step-meta {
      font-size: 0.75rem;
      color: var(--pm-muted);
    }

    .pm .step-btn.is-done .step-meta {
      color: var(--pm-ok-ink);
      font-weight: 600;
    }

    /* Screening note */
    .pm .screening {
      border: 1px solid var(--pm-warn-border);
      background: var(--pm-warn-bg);
      border-radius: 10px;
      padding: 10px 14px;
      margin-bottom: 16px;
    }

    .pm .screening label {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      font-size: 0.75rem;
      font-weight: 700;
      color: var(--pm-warn-ink);
      margin-bottom: 4px;
    }

    .pm .screening input {
      border: 0;
      background: transparent !important;
      padding: 0;
      font-weight: 600;
      color: var(--pm-ink);
      box-shadow: none;
      height: auto;
    }

    /* Section cards (single container layer, clean hierarchy) */
    .pm .sec {
      border: 1px solid var(--pm-border);
      border-radius: 12px;
      margin-bottom: 18px;
      background: var(--pm-surface);
      scroll-margin-top: 84px;
    }

    .pm .sec-h {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
      padding: 12px 16px;
      border-bottom: 1px solid #e2e8f0;
      background: var(--pm-subtle);
      border-radius: 12px 12px 0 0;
    }

    .pm .sec-h .no {
      width: 28px;
      height: 28px;
      border-radius: 6px;
      background: #dbeafe;
      color: var(--pm-accent-ink);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 800;
      font-size: 0.85rem;
      flex-shrink: 0;
    }

    .pm .sec-h h2 {
      font-size: 0.95rem;
      font-weight: 700;
      color: var(--pm-ink);
      margin: 0;
    }

    .pm .sec-h .sec-sub {
      font-size: 0.8rem;
      color: var(--pm-muted);
    }

    .pm .sec-h .sec-pill {
      margin-left: auto;
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 6px;
      font-size: 0.75rem;
      font-weight: 600;
      background: #e2e8f0;
      color: var(--pm-ink);
    }

    .pm .sec-h .sec-pill.is-ok {
      background: var(--pm-ok-bg);
      color: var(--pm-ok-ink);
    }

    .pm .sec-h .sec-pill.is-warn {
      background: var(--pm-warn-bg);
      color: var(--pm-warn-ink);
    }

    .pm .sec-b {
      padding: 16px;
    }

    .pm .group-title {
      font-size: 0.8125rem;
      font-weight: 700;
      color: var(--pm-accent-ink);
      margin: 0 0 10px;
      padding-bottom: 6px;
      border-bottom: 1px solid #eef2f6;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      flex-wrap: wrap;
    }

    .pm .group-block + .group-block {
      margin-top: 20px;
    }

    /* Form controls with verified border contrast >= 3:1 */
    .pm .sec-b label.form-label,
    .pm .sec-b label.field-label {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 6px;
      font-size: 0.83rem;
      font-weight: 600;
      color: var(--pm-ink);
      margin-bottom: 5px;
      min-height: 22px;
    }

    .pm .form-control,
    .pm .form-select,
    .pm .select2-container--default .select2-selection--single {
      border-color: var(--pm-control-border) !important;
      border-radius: 8px !important;
      color: var(--pm-ink);
      min-height: 42px;
    }

    .pm .select2-container--default .select2-selection--single {
      height: 42px !important;
      display: flex !important;
      align-items: center;
      padding: 0.375rem 2rem 0.375rem 0.75rem !important;
    }

    .pm .select2-container--default .select2-selection--single .select2-selection__arrow {
      top: 0 !important;
      height: 40px !important;
      right: 8px !important;
    }

    .pm .select2-container--default .select2-selection--single .select2-selection__rendered {
      padding-left: 0 !important;
      color: var(--pm-ink);
      line-height: 1.35 !important;
    }

    .pm .form-control::placeholder {
      color: #64748b;
      opacity: 1;
      font-style: italic;
    }

    .pm .form-control:focus,
    .pm .form-select:focus {
      border-color: var(--pm-accent) !important;
      box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.14);
    }

    .pm .input-group .form-control {
      border-top-right-radius: 0 !important;
      border-bottom-right-radius: 0 !important;
    }

    .pm .input-group .input-group-text {
      font-size: 0.78rem;
      font-weight: 600;
      min-width: 54px;
      justify-content: center;
      background: var(--pm-subtle);
      color: var(--pm-muted);
      border-color: var(--pm-control-border);
      border-top-right-radius: 8px;
      border-bottom-right-radius: 8px;
    }

    .pm .field-hint {
      font-size: 0.76rem;
      color: var(--pm-muted);
      margin-top: 4px;
      line-height: 1.35;
    }

    .pm .field-error {
      font-size: 0.76rem;
      font-weight: 600;
      color: var(--pm-err-ink);
      margin-top: 4px;
      display: none;
    }

    .pm .is-invalid-field .form-control,
    .pm .is-invalid-field .form-select,
    .pm .is-invalid-field .select2-selection--single {
      border-color: var(--pm-err-border) !important;
      background-color: var(--pm-err-bg);
    }

    .pm .is-invalid-field .field-error {
      display: block;
    }

    /* Live clinical reading tags */
    .pm .vital-tag {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-size: 0.72rem;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 6px;
      white-space: nowrap;
    }

    .pm .vital-tag--ok {
      background: var(--pm-ok-bg);
      color: var(--pm-ok-ink);
    }

    .pm .vital-tag--warn {
      background: var(--pm-warn-bg);
      color: var(--pm-warn-ink);
    }

    .pm .vital-tag--err {
      background: var(--pm-err-bg);
      color: var(--pm-err-ink);
    }

    /* BMI computed strip */
    .pm .bmi-box {
      background: var(--pm-accent-soft);
      border: 1px solid #bfdbfe;
      border-radius: 10px;
      padding: 10px 12px;
      display: grid;
      grid-template-columns: minmax(132px, 156px) minmax(0, 1fr);
      gap: 10px;
      align-items: end;
    }

    .pm .bmi-box .hitung {
      background: #ffffff !important;
      color: var(--pm-accent-ink);
      font-weight: 700;
      border-color: #93c5fd !important;
    }

    /* Vital grids (responsive multi-state reflow) */
    .pm .grid-antropo {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr)) minmax(260px, 1.6fr);
      gap: 12px;
      align-items: start;
    }

    .pm .grid-vitals {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px 12px;
      align-items: start;
    }

    /* Clinical choice cards for Kesadaran & Prognosa (matches Section 4 identity motif) */
    .pm .klinis-stack {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .pm .klinis-group-label {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 8px;
      font-size: 0.83rem;
      font-weight: 600;
      color: var(--pm-ink);
    }

    .pm .choice-grid-4 {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr));
      gap: 10px;
    }

    .pm .choice-grid-5 {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 10px;
    }

    .pm .choice-card {
      display: flex;
      align-items: flex-start;
      gap: 9px;
      width: 100%;
      min-height: 58px;
      padding: 10px 12px;
      border-radius: 10px;
      border: 1.5px solid var(--pm-control-border);
      background: var(--pm-surface);
      color: var(--pm-ink);
      text-align: left;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pm .choice-card:hover {
      border-color: var(--pm-accent);
      background: var(--pm-subtle);
    }

    .pm .choice-card:active {
      background: var(--pm-accent-soft);
    }

    .pm .choice-card .choice-dot {
      width: 17px;
      height: 17px;
      border-radius: 50%;
      border: 2px solid var(--pm-control-border);
      margin-top: 2px;
      flex-shrink: 0;
      background: #ffffff;
    }

    .pm .choice-card .choice-body {
      min-width: 0;
      display: flex;
      flex-direction: column;
      gap: 1px;
    }

    .pm .choice-card .choice-title {
      font-size: 0.84rem;
      font-weight: 700;
      color: var(--pm-ink);
      line-height: 1.25;
    }

    .pm .choice-card .choice-sub {
      font-size: 0.74rem;
      color: var(--pm-muted);
      line-height: 1.3;
    }

    .pm .choice-card.is-selected {
      border-color: var(--pm-accent);
      background: var(--pm-accent-soft);
    }

    .pm .choice-card.is-selected .choice-dot {
      border-color: var(--pm-accent);
      background: var(--pm-accent);
      box-shadow: inset 0 0 0 3px #ffffff;
    }

    .pm .choice-card.is-selected .choice-title {
      color: var(--pm-accent-ink);
    }

    .pm .choice-card.is-selected .choice-sub {
      color: var(--pm-accent-hover);
    }

    /* Allergy items (clean, expands dynamically when active) */
    .pm .grid-alergi {
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 12px;
    }

    .pm .alergi-item {
      background: var(--pm-subtle);
      border: 1px solid var(--pm-border);
      border-radius: 10px;
      padding: 12px;
      min-width: 0;
    }

    .pm .alergi-item.has-alergi {
      background: var(--pm-warn-bg);
      border-color: var(--pm-warn-border);
    }

    .pm .alergi-detail {
      margin-top: 8px;
    }

    .pm .alergi-detail.is-collapsed {
      display: none;
    }

    /* Secondary diagnosis toggle */
    .pm .btn-soft-action {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      min-height: 40px;
      padding: 6px 12px;
      border-radius: 8px;
      border: 1px solid var(--pm-control-border);
      background: var(--pm-surface);
      color: var(--pm-accent-ink);
      font-size: 0.83rem;
      font-weight: 600;
    }

    .pm .btn-soft-action:hover {
      background: var(--pm-accent-soft);
      border-color: var(--pm-accent);
    }

    .pm .diag-tacc-note {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      margin-top: 6px;
      padding: 5px 10px;
      border-radius: 6px;
      font-size: 0.78rem;
      font-weight: 600;
    }

    /* Section 4: Redesigned Status Pulang & Rujukan */
    .pm .pulang-status-note {
      margin-top: 8px;
      padding: 10px 12px;
      border-radius: 8px;
      background: var(--pm-subtle);
      border: 1px solid var(--pm-border);
      font-size: 0.82rem;
      color: var(--pm-muted);
      display: flex;
      align-items: flex-start;
      gap: 8px;
    }

    .pm .rujuk-panel {
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px solid #e2e8f0;
    }

    .pm .rujuk-step {
      padding-bottom: 16px;
      margin-bottom: 16px;
      border-bottom: 1px dashed #cbd5e1;
    }

    .pm .rujuk-step:last-child {
      padding-bottom: 0;
      margin-bottom: 0;
      border-bottom: 0;
    }

    .pm .rujuk-step-head {
      display: flex;
      align-items: center;
      gap: 8px;
      margin-bottom: 10px;
    }

    .pm .rujuk-step-badge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 2px 8px;
      border-radius: 6px;
      background: #dbeafe;
      color: var(--pm-accent-ink);
      font-size: 0.75rem;
      font-weight: 700;
      flex-shrink: 0;
    }

    .pm .rujuk-step-title {
      font-size: 0.875rem;
      font-weight: 700;
      color: var(--pm-ink);
      margin: 0;
    }

    /* Radio choice cards for Rujukan Spesialis vs Rujukan Khusus */
    .pm .rujuk-type-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
    }

    .pm .rujuk-radio-card {
      display: flex;
      align-items: flex-start;
      gap: 12px;
      width: 100%;
      min-height: 68px;
      padding: 14px 16px;
      border-radius: 10px;
      border: 1.5px solid var(--pm-control-border);
      background: var(--pm-surface);
      color: var(--pm-ink);
      text-align: left;
      transition: border-color 0.15s ease, background-color 0.15s ease;
    }

    .pm .rujuk-radio-card:hover {
      border-color: var(--pm-accent);
      background: var(--pm-subtle);
    }

    .pm .rujuk-radio-dot {
      width: 20px;
      height: 20px;
      border-radius: 50%;
      border: 2px solid var(--pm-control-border);
      margin-top: 2px;
      flex-shrink: 0;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: #ffffff;
    }

    .pm .rujuk-radio-title {
      display: block;
      font-size: 0.92rem;
      font-weight: 700;
      color: var(--pm-ink);
      margin-bottom: 2px;
    }

    .pm .rujuk-radio-desc {
      display: block;
      font-size: 0.8rem;
      color: var(--pm-muted);
      line-height: 1.35;
    }

    .pm .btn-check:checked + .rujuk-radio-card {
      border-color: var(--pm-accent);
      background: var(--pm-accent-soft);
    }

    .pm .btn-check:checked + .rujuk-radio-card .rujuk-radio-dot {
      border-color: var(--pm-accent);
      background: var(--pm-accent);
      box-shadow: inset 0 0 0 4px #ffffff;
    }

    .pm .btn-check:checked + .rujuk-radio-card .rujuk-radio-title {
      color: var(--pm-accent-ink);
    }

    .pm .btn-check:checked + .rujuk-radio-card .rujuk-radio-desc {
      color: var(--pm-accent-hover);
    }

    .pm .btn-check:focus-visible + .rujuk-radio-card {
      outline: 2px solid var(--pm-accent);
      outline-offset: 2px;
    }

    /* Responsive referral detail grid (replaces cramped col-2/col-3/col-5) */
    .pm .rujuk-fields-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 14px;
      align-items: start;
    }

    .pm .rujuk-field {
      min-width: 0;
    }

    .pm .rujuk-field--full {
      grid-column: 1 / -1;
    }

    .pm .sarana-label-row {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 5px;
      min-height: 22px;
    }

    .pm .sarana-toggle {
      display: inline-flex;
      align-items: center;
      gap: 7px;
      font-size: 0.83rem;
      font-weight: 600;
      color: var(--pm-ink);
      margin: 0;
    }

    .pm .sarana-toggle .form-check-input {
      width: 18px;
      height: 18px;
      margin: 0;
      border-color: var(--pm-control-border);
    }

    /* Step C: Cari & Faskes Tujuan card */
    .pm .faskes-bar {
      display: flex;
      flex-wrap: wrap;
      align-items: stretch;
      gap: 10px;
    }

    .pm .btn-cari-faskes {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 44px;
      padding: 10px 18px;
      border-radius: 8px;
      font-weight: 600;
      font-size: 0.875rem;
      background: var(--pm-accent);
      border: 1px solid var(--pm-accent);
      color: #ffffff;
      flex-shrink: 0;
    }

    .pm .btn-cari-faskes:hover:not(:disabled) {
      background: var(--pm-accent-hover);
      border-color: var(--pm-accent-hover);
      color: #ffffff;
    }

    .pm .faskes-result {
      flex: 1 1 280px;
      min-width: 0;
    }

    .pm .faskes-result .form-control[readonly] {
      background: var(--pm-subtle);
      font-weight: 600;
      color: var(--pm-ink);
    }

    .pm .faskes-selected-meta {
      margin-top: 8px;
      padding: 10px 12px;
      border-radius: 8px;
      background: var(--pm-ok-bg);
      border: 1px solid var(--pm-ok-border);
      color: var(--pm-ok-ink);
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      font-size: 0.82rem;
    }

    .pm .faskes-clear-btn {
      min-height: 34px;
      padding: 4px 10px;
      border-radius: 6px;
      border: 1px solid var(--pm-ok-border);
      background: #ffffff;
      color: var(--pm-ok-ink);
      font-size: 0.78rem;
      font-weight: 600;
    }

    .pm .faskes-clear-btn:hover {
      background: #d1fae5;
    }

    /* TACC & LP responsive grid */
    .pm .tacc-grid {
      display: grid;
      grid-template-columns: minmax(200px, 280px) minmax(0, 1fr);
      gap: 12px;
    }

    /* Sticky bottom bar */
    .pm .bar {
      position: sticky;
      bottom: 0;
      z-index: 6;
      background: var(--pm-surface);
      border-top: 1px solid var(--pm-border);
      padding: 12px 0 4px;
      margin-top: 8px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .pm .bar-readiness {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 0.82rem;
      color: var(--pm-muted);
      background: var(--pm-subtle);
      border: 1px solid var(--pm-border);
      border-radius: 8px;
      padding: 7px 12px;
      min-height: 44px;
    }

    .pm .bar-readiness.is-ready {
      background: var(--pm-ok-bg);
      border-color: var(--pm-ok-border);
      color: var(--pm-ok-ink);
      font-weight: 600;
    }

    .pm .bar-readiness-jump {
      border: 0;
      background: transparent;
      color: var(--pm-accent-ink);
      font-weight: 700;
      text-decoration: underline;
      padding: 0;
      font-size: inherit;
    }

    .pm .bar #printActions {
      margin: 0 !important;
    }

    .pm .bar .btn {
      min-height: 44px;
      border-radius: 8px;
      font-weight: 600;
    }

    .pm .bar #simpan_pemeriksaan {
      margin-left: auto;
      min-width: 220px;
      background: var(--pm-accent);
      border-color: var(--pm-accent);
      color: #ffffff;
    }

    .pm .bar #simpan_pemeriksaan:hover:not(:disabled) {
      background: var(--pm-accent-hover);
      border-color: var(--pm-accent-hover);
    }

    .pm .bar #simpan_pemeriksaan.btn-danger {
      background: #b91c1c;
      border-color: #b91c1c;
    }

    .pm .bar #simpan_pemeriksaan.btn-danger:hover:not(:disabled) {
      background: #991b1b;
      border-color: #991b1b;
    }

    /* Modal Faskes fullscreen & compact readable table */
    #modalFaskes .modal-header {
      padding: 12px 20px;
      border-bottom: 1px solid #e2e8f0;
      background: #f8fafc;
    }

    #modalFaskes .modal-title {
      font-weight: 700;
      color: #0f172a;
      font-size: 1.05rem;
    }

    #modalFaskes .modal-body {
      padding: 16px 20px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    #modalFaskes .faskes-toolbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin: 0;
    }

    #modalFaskes .faskes-search-wrap {
      flex: 1 1 300px;
      max-width: 480px;
    }

    #modalFaskes #searchFaskesInput {
      min-height: 42px;
      border-color: #78859b;
      border-radius: 8px;
      color: #0f172a;
    }

    #modalFaskes #searchFaskesInput::placeholder {
      color: #64748b;
      opacity: 1;
      font-style: italic;
    }

    #modalFaskes #faskesCountInfo {
      color: #334155 !important;
      font-size: 0.85rem;
      font-weight: 600;
    }

    #modalFaskes .faskes-table-wrap {
      flex: 1 1 auto;
      overflow: auto;
      border: 1px solid #cbd5e1;
      border-radius: 10px;
      background: #ffffff;
    }

    #modalFaskes #tableRujukan {
      margin-bottom: 0;
      font-size: 0.84rem;
      width: 100%;
    }

    #modalFaskes #tableRujukan thead th {
      position: sticky;
      top: 0;
      z-index: 2;
      background: #0f2744;
      color: #ffffff;
      font-weight: 600;
      white-space: nowrap;
      padding: 10px 12px;
      border-color: #1e3a5f;
    }

    #modalFaskes #tableRujukan tbody td {
      padding: 10px 12px;
      color: #0f172a;
      vertical-align: middle;
      border-color: #e2e8f0;
    }

    #modalFaskes .fk-name {
      font-weight: 700;
      color: #0f172a;
      font-size: 0.88rem;
      line-height: 1.3;
    }

    #modalFaskes .fk-meta {
      font-size: 0.78rem;
      color: #475569;
      margin-top: 3px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 6px;
    }

    #modalFaskes .fk-kelas {
      display: inline-block;
      padding: 1px 7px;
      border-radius: 5px;
      background: #dbeafe;
      color: #1e3a8a;
      font-weight: 700;
      font-size: 0.74rem;
    }

    #modalFaskes .fk-telp {
      font-size: 0.78rem;
      color: #475569;
      margin-top: 3px;
    }

    #modalFaskes .fk-kuota {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 4px;
      white-space: nowrap;
    }

    #modalFaskes .fk-kuota-num {
      font-weight: 700;
      color: #0f172a;
    }

    #modalFaskes .fk-pct {
      display: inline-block;
      padding: 2px 8px;
      border-radius: 6px;
      font-size: 0.75rem;
      font-weight: 700;
    }

    #modalFaskes .fk-pct--ok {
      background: #ecfdf5;
      color: #065f46;
      border: 1px solid #059669;
    }

    #modalFaskes .fk-pct--warn {
      background: #fffbeb;
      color: #92400e;
      border: 1px solid #d97706;
    }

    #modalFaskes .fk-pct--err {
      background: #fef2f2;
      color: #991b1b;
      border: 1px solid #dc2626;
    }

    #modalFaskes .fk-jadwal {
      font-size: 0.8rem;
      line-height: 1.4;
      color: #1e293b;
      min-width: 170px;
    }

    #modalFaskes .pilihFaskes {
      min-height: 40px;
      min-width: 72px;
      background: #1d4ed8;
      border-color: #1d4ed8;
      color: #ffffff;
      font-weight: 600;
      border-radius: 8px;
    }

    #modalFaskes .pilihFaskes:hover {
      background: #1e40af;
      border-color: #1e40af;
    }

    /* Intermediate tablet / small laptop state (R-03) */
    @media (max-width: 1199.98px) {
      .pm .step-nav {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .pm .grid-antropo {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .pm .grid-antropo .bmi-box {
        grid-column: 1 / -1;
      }

      .pm .grid-vitals {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }

      .pm .choice-grid-4,
      .pm .choice-grid-5 {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    /* Mobile state (R-03: real reflow, compact padding, no overflow) */
    @media (max-width: 767.98px) {
      .pm .sec-h {
        padding: 10px 12px;
      }

      .pm .sec-b {
        padding: 12px;
      }

      .pm .step-nav {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
      }

      .pm .step-btn {
        padding: 8px 10px;
      }

      .pm .grid-antropo,
      .pm .grid-vitals,
      .pm .grid-alergi,
      .pm .rujuk-type-grid,
      .pm .rujuk-fields-grid,
      .pm .tacc-grid,
      .pm .choice-grid-4,
      .pm .choice-grid-5 {
        grid-template-columns: minmax(0, 1fr);
      }

      .pm .bmi-box {
        grid-template-columns: minmax(0, 1fr);
      }

      .pm .bar {
        flex-direction: column;
        align-items: stretch;
        padding: 10px 0 8px;
      }

      .pm .bar #simpan_pemeriksaan {
        margin-left: 0;
        width: 100%;
        min-width: 0;
      }

      .pm .faskes-bar {
        flex-direction: column;
      }

      .pm .btn-cari-faskes {
        width: 100%;
      }
    }

    @media (prefers-reduced-motion: reduce) {
      .pm *,
      .pm *::before,
      .pm *::after {
        transition: none !important;
        animation: none !important;
        scroll-behavior: auto !important;
      }
    }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full" data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <div class="row">
            <?php require 'menu_rme.php'; ?>
            <div class="col-12">
              <?php require 'card-pasien.php'; ?>
            </div>
            <div class="col-12">
              <div class="card w-100">
                <div class="card-body p-3 p-md-4 pm">
                  <form id="formPemeriksaan" method="POST" novalidate onsubmit="return false;">
                    <input type="hidden" name="nomor_rm" value="<?= $h($rm) ?>">
                    <input type="hidden" name="nomor_visit" value="<?= $h($no) ?>">
                    <input type="hidden" name="id_patient" id="id_patient">
                    <input type="hidden" id="terapiObat" name="terapiObat">
                    <input type="hidden" id="terapiNonObat" name="terapiNonObat">
                    <input type="hidden" id="bmhp" name="bmhp">
                    <input type="hidden" id="tglDaftar" name="tglDaftar">
                    <input type="hidden" name="typeRujukan" id="typeRujukan" value="normal">
                    <input type="hidden" name="noKartu" id="noKartu">
                    <input type="hidden" name="kdPoli" id="kode_poli">
                    <input type="hidden" name="nmPoli" id="nama_poli">
                    <input type="hidden" name="kdDokter" id="kdDokter">
                    <input type="hidden" name="nmDokter" id="nmDokter">
                    <input type="hidden" name="noKunjungan" id="noKunjungan">
                    <input type="hidden" name="kdTkp" value="10">
                    <input type="hidden" name="status_pasien" id="status_pasien">
                    <input type="hidden" name="catatan" id="catatanRujukan">

                    <div class="kepala">
                      <div class="kepala-main">
                        <span class="ic" aria-hidden="true"><i class="ti ti-stethoscope"></i></span>
                        <div>
                          <h1>Form Pemeriksaan Medis</h1>
                          <p>Isi tanda vital oleh perawat, lalu lengkapi anamnesis, diagnosis, dan status pulang oleh dokter. Kunjungan BPJS otomatis terkirim ke PCare saat disimpan.</p>
                        </div>
                      </div>
                      <span class="mode-badge" id="visitModeBadge">Memuat status kunjungan...</span>
                    </div>

                    <!-- Loading & error state for getDataKunjungan (R-27) -->
                    <div class="state-banner state-banner--loading d-none" id="formLoadingState" role="status" aria-live="polite">
                      <span class="spinner-border spinner-border-sm" aria-hidden="true"></span>
                      <span>Memuat data kunjungan pasien dari server...</span>
                    </div>
                    <div class="state-banner state-banner--error d-none" id="formErrorState" role="alert">
                      <div>
                        <strong>Data kunjungan gagal dimuat.</strong>
                        <span id="formErrorText">Periksa koneksi jaringan lalu coba muat ulang.</span>
                      </div>
                      <button type="button" class="btn btn-sm btn-outline-danger" id="btnRetryLoad">Muat Ulang Data</button>
                    </div>

                    <!-- Quick jump & live progress tracker -->
                    <nav class="step-nav" aria-label="Navigasi bagian pemeriksaan">
                      <button type="button" class="step-btn" data-jump="#secVital" id="stepNavVital">
                        <span class="step-num" aria-hidden="true">1</span>
                        <span class="step-text">
                          <span class="step-title">Tanda Vital</span>
                          <span class="step-meta" id="stepMetaVital">0/8 wajib</span>
                        </span>
                      </button>
                      <button type="button" class="step-btn" data-jump="#secAnamnesis" id="stepNavAnamnesis">
                        <span class="step-num" aria-hidden="true">2</span>
                        <span class="step-text">
                          <span class="step-title">Anamnesis</span>
                          <span class="step-meta" id="stepMetaAnamnesis">Belum diisi</span>
                        </span>
                      </button>
                      <button type="button" class="step-btn" data-jump="#secDiagnosa" id="stepNavDiagnosa">
                        <span class="step-num" aria-hidden="true">3</span>
                        <span class="step-text">
                          <span class="step-title">Diagnosis</span>
                          <span class="step-meta" id="stepMetaDiagnosa">Belum dipilih</span>
                        </span>
                      </button>
                      <button type="button" class="step-btn" data-jump="#secPulang" id="stepNavPulang">
                        <span class="step-num" aria-hidden="true">4</span>
                        <span class="step-text">
                          <span class="step-title">Pulang &amp; Rujukan</span>
                          <span class="step-meta" id="stepMetaPulang">Berobat Jalan</span>
                        </span>
                      </button>
                    </nav>

                    <div class="screening d-none" id="screeningBox">
                      <label for="visit_notes"><i class="bi bi-clipboard2-pulse" aria-hidden="true"></i> Catatan Screening Awal</label>
                      <input type="text" id="visit_notes" name="visit_notes" class="form-control" readonly placeholder="Tidak ada catatan screening">
                    </div>

                    <!-- 1. TANDA VITAL -->
                    <section class="sec" id="secVital" aria-labelledby="headingVital">
                      <div class="sec-h">
                        <span class="no" aria-hidden="true">1</span>
                        <div>
                          <h2 id="headingVital">Pemeriksaan Vital Sign (Perawat)</h2>
                          <span class="sec-sub">Kolom bertanda <span class="text-danger fw-bold">*</span> wajib diisi. BMI dihitung otomatis.</span>
                        </div>
                        <span class="sec-pill" id="pillVital">Belum lengkap</span>
                      </div>
                      <div class="sec-b">
                        <div class="group-block">
                          <div class="group-title">
                            <span>Antropometri &amp; Indeks Massa Tubuh</span>
                            <span id="bmiLiveBadge" class="vital-tag d-none"></span>
                          </div>
                          <div class="grid-antropo">
                            <div class="field-wrap" data-field="tinggiBadan">
                              <label class="field-label" for="tinggiBadan"><span>Tinggi Badan <span class="text-danger">*</span></span></label>
                              <div class="input-group">
                                <input type="number" inputmode="decimal" class="form-control" name="tinggiBadan" id="tinggiBadan" min="30" max="250" step="0.1" required>
                                <span class="input-group-text">cm</span>
                              </div>
                              <div class="field-error" id="err-tinggiBadan">Isi tinggi badan antara 30 sampai 250 cm.</div>
                            </div>

                            <div class="field-wrap" data-field="beratBadan">
                              <label class="field-label" for="beratBadan"><span>Berat Badan <span class="text-danger">*</span></span></label>
                              <div class="input-group">
                                <input type="number" inputmode="decimal" class="form-control" name="beratBadan" id="beratBadan" min="1" max="300" step="0.1" required>
                                <span class="input-group-text">kg</span>
                              </div>
                              <div class="field-error" id="err-beratBadan">Isi berat badan antara 1 sampai 300 kg.</div>
                            </div>

                            <div class="field-wrap" data-field="lingkarPerut">
                              <label class="field-label" for="lingkarPerut"><span>Lingkar Perut <span class="text-danger">*</span></span></label>
                              <div class="input-group">
                                <input type="number" inputmode="decimal" class="form-control" name="lingkarPerut" id="lingkarPerut" min="20" max="250" step="0.1" required>
                                <span class="input-group-text">cm</span>
                              </div>
                              <div class="field-error" id="err-lingkarPerut">Isi lingkar perut antara 20 sampai 250 cm.</div>
                            </div>

                            <div class="bmi-box">
                              <div>
                                <label class="field-label" for="bmi"><span>BMI (Otomatis)</span></label>
                                <div class="input-group">
                                  <input type="text" id="bmi" name="bmi" readonly tabindex="-1" class="form-control hitung" required>
                                  <span class="input-group-text">kg/m²</span>
                                </div>
                              </div>
                              <div>
                                <label class="field-label" for="bmiKet"><span>Kategori BMI</span></label>
                                <input type="text" id="bmiKet" name="bmi_keterangan" readonly tabindex="-1" class="form-control hitung" required>
                              </div>
                            </div>
                          </div>
                        </div>

                        <div class="group-block">
                          <div class="group-title">
                            <span>Tanda Vital</span>
                            <span id="tdLiveBadge" class="vital-tag d-none"></span>
                          </div>
                          <div class="grid-vitals">
                            <div class="field-wrap" data-field="sistole">
                              <label class="field-label" for="sistole">
                                <span>Sistole <span class="text-danger">*</span></span>
                              </label>
                              <div class="input-group">
                                <input type="number" inputmode="numeric" class="form-control" name="sistole" id="sistole" min="50" max="300" step="1" required>
                                <span class="input-group-text">mmHg</span>
                              </div>
                              <div class="field-error" id="err-sistole">Isi sistole antara 50 sampai 300 mmHg.</div>
                            </div>

                            <div class="field-wrap" data-field="diastole">
                              <label class="field-label" for="diastole">
                                <span>Diastole <span class="text-danger">*</span></span>
                              </label>
                              <div class="input-group">
                                <input type="number" inputmode="numeric" class="form-control" name="diastole" id="diastole" min="30" max="200" step="1" required>
                                <span class="input-group-text">mmHg</span>
                              </div>
                              <div class="field-error" id="err-diastole">Isi diastole antara 30 sampai 200 mmHg.</div>
                            </div>

                            <div class="field-wrap" data-field="heartRate">
                              <label class="field-label" for="heartRate">
                                <span>Nadi (Heart Rate) <span class="text-danger">*</span></span>
                                <span id="hrLiveBadge" class="vital-tag d-none"></span>
                              </label>
                              <div class="input-group">
                                <input type="number" inputmode="numeric" class="form-control" name="heartRate" id="heartRate" min="30" max="220" step="1" required>
                                <span class="input-group-text">bpm</span>
                              </div>
                              <div class="field-error" id="err-heartRate">Isi nadi antara 30 sampai 220 bpm.</div>
                            </div>

                            <div class="field-wrap" data-field="respRate">
                              <label class="field-label" for="respRate">
                                <span>Pernapasan (RR) <span class="text-danger">*</span></span>
                                <span id="rrLiveBadge" class="vital-tag d-none"></span>
                              </label>
                              <div class="input-group">
                                <input type="number" inputmode="numeric" class="form-control" name="respRate" id="respRate" min="5" max="60" step="1" required>
                                <span class="input-group-text">/mnt</span>
                              </div>
                              <div class="field-error" id="err-respRate">Isi laju napas antara 5 sampai 60 /mnt.</div>
                            </div>

                            <div class="field-wrap" data-field="suhu">
                              <label class="field-label" for="suhu">
                                <span>Suhu Tubuh <span class="text-danger">*</span></span>
                                <span id="suhuLiveBadge" class="vital-tag d-none"></span>
                              </label>
                              <div class="input-group">
                                <input type="number" inputmode="decimal" class="form-control" name="suhu" id="suhu" min="25" max="45" step="0.1" required>
                                <span class="input-group-text">°C</span>
                              </div>
                              <div class="field-error" id="err-suhu">Isi suhu tubuh antara 25 sampai 45 °C.</div>
                            </div>

                            <div class="field-wrap" data-field="saturasi">
                              <label class="field-label" for="saturasi">
                                <span>Saturasi Oksigen (Opsional)</span>
                                <span id="spo2LiveBadge" class="vital-tag d-none"></span>
                              </label>
                              <div class="input-group">
                                <input type="number" inputmode="numeric" id="saturasi" name="saturasi" class="form-control" min="50" max="100" step="1">
                                <span class="input-group-text">SpO₂ %</span>
                              </div>
                              <div class="field-error" id="err-saturasi">Saturasi harus di antara 50 sampai 100%, atau kosongkan.</div>
                            </div>
                          </div>
                        </div>

                        <div class="group-block statuspasien">
                          <div class="group-title">
                            <span>Kondisi Klinis Pasien (Kesadaran &amp; Prognosa)</span>
                          </div>
                          <div class="klinis-stack">
                            <div>
                              <div class="klinis-group-label">
                                <span>Kesadaran <span class="text-danger">*</span></span>
                                <span id="sadarLiveBadge" class="vital-tag d-none"></span>
                              </div>
                              <select class="form-select d-none" name="kdSadar" id="kdSadar" data-custom-picker="1" aria-hidden="true" tabindex="-1" required></select>
                              <div class="choice-grid-4" role="radiogroup" aria-label="Pilih tingkat kesadaran" data-picker-for="kdSadar">
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="01">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Compos mentis</span>
                                    <span class="choice-sub">Sadar penuh, kooperatif</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="02">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Somnolence</span>
                                    <span class="choice-sub">Tampak mengantuk</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="03">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Sopor</span>
                                    <span class="choice-sub">Respon dengan rangsang kuat</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="04">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Coma</span>
                                    <span class="choice-sub">Tidak ada respon sadar</span>
                                  </span>
                                </button>
                              </div>
                            </div>

                            <div>
                              <div class="klinis-group-label">
                                <span>Prognosa <span class="text-danger">*</span></span>
                                <span id="prognosaLiveBadge" class="vital-tag d-none"></span>
                              </div>
                              <select name="kondisi_masuk" id="kondisi_masuk" class="form-select d-none" data-custom-picker="1" aria-hidden="true" tabindex="-1" required></select>
                              <div class="choice-grid-5" role="radiogroup" aria-label="Pilih prognosa pasien" data-picker-for="kondisi_masuk">
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="01">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Sanam</span>
                                    <span class="choice-sub">Sembuh</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="02">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Bonam</span>
                                    <span class="choice-sub">Baik</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="03">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Malam</span>
                                    <span class="choice-sub">Buruk / jelek</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="04">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Dubia Ad Sanam</span>
                                    <span class="choice-sub">Cenderung sembuh / baik</span>
                                  </span>
                                </button>
                                <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="05">
                                  <span class="choice-dot" aria-hidden="true"></span>
                                  <span class="choice-body">
                                    <span class="choice-title">Dubia Ad Malam</span>
                                    <span class="choice-sub">Cenderung buruk / jelek</span>
                                  </span>
                                </button>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </section>

                    <!-- 2. ANAMNESIS & ALERGI -->
                    <section class="sec" id="secAnamnesis" aria-labelledby="headingAnamnesis">
                      <div class="sec-h">
                        <span class="no" aria-hidden="true">2</span>
                        <div>
                          <h2 id="headingAnamnesis">Anamnesis &amp; Riwayat Alergi (Dokter)</h2>
                          <span class="sec-sub">Catat keluhan utama pasien dan rincian alergi bila ada.</span>
                        </div>
                        <span class="sec-pill" id="pillAlergi">Tidak ada alergi</span>
                      </div>
                      <div class="sec-b">
                        <div class="row g-3">
                          <div class="col-12 col-md-6">
                            <label class="field-label" for="keluhan_penyerta"><span>Keluhan Utama</span></label>
                            <textarea id="keluhan_penyerta" name="keluhan_penyerta" rows="3" class="form-control" placeholder="Contoh: Demam sejak 2 hari disertai batuk berdahak dan nyeri menelan"></textarea>
                            <div class="field-hint">Keluhan utama yang membuat pasien datang berobat.</div>
                          </div>
                          <div class="col-12 col-md-6">
                            <label class="field-label" for="keluhan_utama"><span>Anamnese &amp; Pemeriksaan Fisik Singkat</span></label>
                            <textarea class="form-control" id="keluhan_utama" name="keluhan_utama" rows="3" placeholder="Contoh: Riwayat penyakit sekarang, obat yang sudah diminum, hasil pemeriksaan fisik"></textarea>
                            <div class="field-hint">Detail perjalanan penyakit dan temuan pemeriksaan dokter.</div>
                          </div>

                          <div class="col-12" id="formalergi">
                            <div class="group-title mt-2">
                              <span>Riwayat Alergi</span>
                              <span class="sec-sub">Kolom keterangan muncul otomatis jika pasien memiliki alergi.</span>
                            </div>
                            <div class="grid-alergi">
                              <div class="alergi-item" id="boxAlergiMakan">
                                <label class="field-label" for="alergiMakan"><span>Alergi Makanan</span></label>
                                <select class="form-select" name="alergiMakan" id="alergiMakan"></select>
                                <div class="alergi-detail is-collapsed" id="wrapKetAlergiMakan">
                                  <label class="visually-hidden" for="ketAlergiMakan">Keterangan alergi makanan</label>
                                  <textarea class="form-control form-control-sm" name="ketAlergiMakan" id="ketAlergiMakan" rows="2" placeholder="Sebutkan reaksi atau jenis makanannya..." disabled></textarea>
                                </div>
                              </div>

                              <div class="alergi-item" id="boxAlergiUdara">
                                <label class="field-label" for="alergiUdara"><span>Alergi Udara</span></label>
                                <select class="form-select" name="alergiUdara" id="alergiUdara"></select>
                                <div class="alergi-detail is-collapsed" id="wrapKetAlergiUdara">
                                  <label class="visually-hidden" for="ketAlergiUdara">Keterangan alergi udara</label>
                                  <textarea class="form-control form-control-sm" name="ketAlergiUdara" id="ketAlergiUdara" rows="2" placeholder="Sebutkan pemicu atau gejalanya..." disabled></textarea>
                                </div>
                              </div>

                              <div class="alergi-item" id="boxAlergiObat">
                                <label class="field-label" for="alergiObat"><span>Alergi Obat</span></label>
                                <select class="form-select" name="alergiObat" id="alergiObat"></select>
                                <div class="alergi-detail is-collapsed" id="wrapKetAlergiObat">
                                  <label class="visually-hidden" for="ketAlergiObat">Keterangan alergi obat</label>
                                  <textarea class="form-control form-control-sm" name="ketAlergiObat" id="ketAlergiObat" rows="2" placeholder="Sebutkan nama obat dan reaksinya..." disabled></textarea>
                                </div>
                              </div>
                            </div>
                          </div>
                        </div>
                      </div>
                    </section>

                    <!-- 3. DIAGNOSIS & TINDAKAN -->
                    <section class="sec" id="secDiagnosa" aria-labelledby="headingDiagnosa">
                      <div class="sec-h">
                        <span class="no" aria-hidden="true">3</span>
                        <div>
                          <h2 id="headingDiagnosa">Diagnosis &amp; Tindakan</h2>
                          <span class="sec-sub">Ketik minimal 3 huruf kode ICD-10 atau nama penyakit untuk mencari.</span>
                        </div>
                        <span class="sec-pill" id="pillDiagnosa">Belum dipilih</span>
                      </div>
                      <div class="sec-b">
                        <div class="row g-3">
                          <div class="col-12">
                            <label class="field-label" for="diag1"><span>Diagnosa Utama (ICD-10) <span class="text-danger">*</span></span></label>
                            <select id="diag1" name="diag1" class="form-select" required></select>
                            <input type="hidden" id="nmDiag1" name="nmDiag1">
                            <input type="hidden" id="kdnonSpesialis1">
                            <div id="diag1TaccInfo" class="d-none" aria-live="polite"></div>
                          </div>

                          <div class="col-12">
                            <button type="button" class="btn-soft-action" id="btnToggleDiagSekunder" aria-expanded="false" aria-controls="wrapDiagSekunder">
                              <i class="bi bi-plus-circle" aria-hidden="true"></i>
                              <span>Tambah Diagnosa Sekunder (Opsional)</span>
                            </button>
                          </div>

                          <div class="col-12 d-none" id="wrapDiagSekunder">
                            <div class="row g-3">
                              <div class="col-12 col-md-6">
                                <label class="field-label" for="diag2"><span>Diagnosa Sekunder 1</span></label>
                                <select id="diag2" name="diag2" class="form-select"></select>
                                <input type="hidden" id="nmDiag2" name="nmDiag2">
                                <input type="hidden" id="kdnonSpesialis2">
                              </div>
                              <div class="col-12 col-md-6">
                                <label class="field-label" for="diag3"><span>Diagnosa Sekunder 2</span></label>
                                <select id="diag3" name="diag3" class="form-select"></select>
                                <input type="hidden" id="nmDiag3" name="nmDiag3">
                                <input type="hidden" id="kdnonSpesialis3">
                              </div>
                            </div>
                          </div>

                          <div class="col-12">
                            <label class="field-label" for="tindakan"><span>Tindakan / Terapi / Instruksi / Rencana Rawat</span></label>
                            <textarea id="tindakan" name="tindakan" rows="3" class="form-control" placeholder="Contoh: Istirahat cukup, kompres hangat, kontrol ulang bila demam tidak turun dalam 3 hari"></textarea>
                          </div>
                        </div>
                      </div>
                    </section>

                    <!-- 4. STATUS PULANG & RUJUKAN -->
                    <section class="sec rujuk" id="secPulang" aria-labelledby="headingPulang">
                      <div class="sec-h">
                        <span class="no" aria-hidden="true">4</span>
                        <div>
                          <h2 id="headingPulang">Status Pulang &amp; Rujukan</h2>
                          <span class="sec-sub">Pilih tindak lanjut pasien. Form rujukan tampil otomatis saat Rujuk Vertikal dipilih.</span>
                        </div>
                        <span class="sec-pill" id="pillPulang">Berobat Jalan</span>
                      </div>
                      <div class="sec-b">
                        <div id="ToogleStPulang">
                          <label class="field-label" for="kdStatusPulang"><span>Status Pulang <span class="text-danger">*</span></span></label>
                          <select class="form-select" id="kdStatusPulang" name="kdStatusPulang"></select>
                          <div class="pulang-status-note" id="statusPulangNote" aria-live="polite">
                            <i class="bi bi-info-circle" aria-hidden="true"></i>
                            <span id="statusPulangNoteText">Pasien selesai diperiksa dan dapat langsung pulang tanpa rujukan.</span>
                          </div>
                        </div>

                        <!-- Info panel untuk Rujuk Horizontal -->
                        <div class="rujuk-panel d-none" id="rujukhorizontal">
                          <div class="pulang-status-note">
                            <i class="bi bi-arrow-left-right" aria-hidden="true"></i>
                            <span>Rujuk Horizontal digunakan untuk merujuk pasien ke FKTP lain pada tingkat pelayanan yang sama. Pastikan keterangan tindak lanjut dicatat pada kolom Tindakan.</span>
                          </div>
                        </div>

                        <!-- Rujukan Vertikal: 3 langkah berurutan yang jelas -->
                        <div class="rujuk-panel d-none" id="rujukvertikal" data-rujuk-grid="1">
                          <!-- Langkah A: Pilih Jenis Rujukan -->
                          <div class="rujuk-step">
                            <div class="rujuk-step-head">
                              <span class="rujuk-step-badge">Langkah 1</span>
                              <h3 class="rujuk-step-title">Pilih Jenis Rujukan <span class="text-danger">*</span></h3>
                            </div>
                            <div class="rujuk-type-grid" role="radiogroup" aria-label="Pilih jenis rujukan">
                              <div>
                                <input type="radio" class="btn-check" name="kdStatusRujuk" id="rujukSpesialis" value="SP" required>
                                <label class="rujuk-radio-card" for="rujukSpesialis">
                                  <span class="rujuk-radio-dot" aria-hidden="true"></span>
                                  <span>
                                    <span class="rujuk-radio-title">Rujukan Spesialis</span>
                                    <span class="rujuk-radio-desc">Rujukan ke poli spesialis atau sub spesialis di FKRTL sesuai indikasi medis.</span>
                                  </span>
                                </label>
                              </div>
                              <div>
                                <input type="radio" class="btn-check" name="kdStatusRujuk" id="rujukKhusus" value="KH" required>
                                <label class="rujuk-radio-card" for="rujukKhusus">
                                  <span class="rujuk-radio-dot" aria-hidden="true"></span>
                                  <span>
                                    <span class="rujuk-radio-title">Rujukan Khusus</span>
                                    <span class="rujuk-radio-desc">Rujukan untuk kasus atau program khusus BPJS seperti Hemodialisa, Jiwa, Kemoterapi, dan lainnya.</span>
                                  </span>
                                </label>
                              </div>
                            </div>
                          </div>

                          <!-- Langkah B: Tujuan & Rencana Tanggal Kunjung -->
                          <div class="rujuk-step" id="formrujukanvertikal">
                            <div class="rujuk-step-head">
                              <span class="rujuk-step-badge">Langkah 2</span>
                              <h3 class="rujuk-step-title">Tentukan Tujuan &amp; Tanggal Rujukan</h3>
                            </div>
                            <div class="rujuk-fields-grid">
                              <div class="rujuk-field">
                                <label class="field-label" for="kdKategori">
                                  <span id="labelKdKategori">Spesialis <span class="text-danger">*</span></span>
                                </label>
                                <select class="form-select" id="kdKategori" name="kdKategori" required></select>
                                <input type="hidden" id="nmKategori" name="nmKategori">
                                <div class="field-hint" id="hintKdKategori">Pilih poli spesialis tujuan rujukan.</div>
                              </div>

                              <div class="rujuk-field d-none" id="subspesialis">
                                <label class="field-label" for="kdsubspesialis"><span>Sub Spesialis <span class="text-danger">*</span></span></label>
                                <select class="form-select" id="kdsubspesialis" name="kdSubSpesialis1">
                                  <option value="">Pilih Spesialis terlebih dahulu</option>
                                </select>
                                <input type="hidden" id="nmSubSpesialis1" name="nmSubSpesialis1">
                                <div class="field-hint">Otomatis terisi setelah Spesialis dipilih.</div>
                              </div>

                              <div class="rujuk-field d-none" id="sarana">
                                <div class="sarana-label-row">
                                  <label class="sarana-toggle" for="useSarana">
                                    <input class="form-check-input" type="checkbox" id="useSarana" value="1">
                                    <span>Filter Sarana (Opsional)</span>
                                  </label>
                                </div>
                                <select class="form-select" id="kdSarana" disabled>
                                  <option value="">Centang Filter Sarana jika perlu</option>
                                </select>
                                <input type="hidden" name="kdSarana" id="kdSaranaHidden" value="0">
                                <div class="field-hint">Aktifkan hanya bila pasien memerlukan sarana penunjang khusus.</div>
                              </div>

                              <div class="rujuk-field">
                                <label class="field-label" for="tglRujukan"><span>Rencana Tanggal Kunjung <span class="text-danger">*</span></span></label>
                                <input type="date" class="form-control" id="tglRujukan" name="tglRujukan" required>
                                <div class="field-hint">Pilih tanggal estimasi pasien datang ke faskes rujukan.</div>
                              </div>

                              <div class="rujuk-field rujuk-field--full d-none" id="alasanrujuk">
                                <label class="field-label" for="alasanRujukan"><span>Alasan / Catatan Rujukan Khusus <span class="text-danger">*</span></span></label>
                                <textarea class="form-control" id="alasanRujukan" name="alasanRujukan" rows="3" placeholder="Jelaskan indikasi medis atau alasan pasien dirujuk ke layanan khusus..." required></textarea>
                              </div>
                            </div>
                          </div>

                          <!-- Langkah C: Cari & Pilih Faskes Tujuan -->
                          <div class="rujuk-step">
                            <div class="rujuk-step-head">
                              <span class="rujuk-step-badge">Langkah 3</span>
                              <h3 class="rujuk-step-title">Cari &amp; Pilih Faskes Tujuan <span class="text-danger">*</span></h3>
                            </div>
                            <div class="faskes-bar">
                              <button type="button" id="btnCariFaskes" class="btn btn-cari-faskes">
                                <i class="bi bi-search" aria-hidden="true"></i>
                                <span>Cari Faskes Tujuan</span>
                              </button>
                              <div class="faskes-result">
                                <label class="visually-hidden" for="nmfaskes">Faskes rujukan terpilih</label>
                                <input type="text" id="nmfaskes" name="nmfaskes" class="form-control" readonly placeholder="Belum ada faskes dipilih. Klik Cari Faskes Tujuan.">
                                <input type="hidden" name="kdppk" id="kdfaskes">
                                <input type="hidden" name="jadwal" id="jadwal">
                              </div>
                            </div>
                            <div class="field-hint" id="cariFaskesHint">Lengkapi Langkah 2 lalu klik Cari Faskes Tujuan untuk melihat daftar RS dan kuota rujukan BPJS.</div>
                            <div class="faskes-selected-meta d-none" id="faskesSelectedMeta" aria-live="polite">
                              <div>
                                <strong id="faskesMetaNama">-</strong>
                                <span id="faskesMetaDetail"></span>
                              </div>
                              <button type="button" class="faskes-clear-btn" id="btnClearFaskes">Ganti / Hapus</button>
                            </div>
                          </div>
                        </div>

                        <!-- TACC -->
                        <div class="rujuk-panel d-none" id="formTacc">
                          <div class="rujuk-step-head">
                            <span class="rujuk-step-badge">TACC</span>
                            <h3 class="rujuk-step-title">Alasan TACC (Diagnosa Non-Spesialis) <span class="text-danger">*</span></h3>
                          </div>
                          <p class="field-hint mt-0 mb-2">Diagnosa utama termasuk kasus non-spesialis FKTP. Isi kategori TACC (Time, Age, Complication, Comorbidity) dan alasannya bila diperlukan.</p>
                          <div class="tacc-grid">
                            <div>
                              <label class="field-label" for="kdTacc"><span>Kategori TACC</span></label>
                              <select class="form-select" id="kdTacc" name="kdTacc">
                                <option value="-1">Tanpa TACC</option>
                                <option value="1">Time (Perjalanan Penyakit)</option>
                                <option value="2">Age (Usia Pasien)</option>
                                <option value="3">Complication (Komplikasi)</option>
                                <option value="4">Comorbidity (Penyakit Penyerta)</option>
                              </select>
                            </div>
                            <div>
                              <label class="field-label" for="alasanTacc"><span>Alasan TACC</span></label>
                              <input type="text" class="form-control" id="alasanTacc" name="alasanTacc" placeholder="Tuliskan alasan klinis pemilihan TACC...">
                            </div>
                          </div>
                        </div>

                        <!-- Nomor Laporan Polisi (Status Meninggal) -->
                        <div class="rujuk-panel d-none" id="noLaporanPolisi">
                          <label class="field-label" for="nomorLp"><span>Nomor Laporan Polisi (LP) <span class="text-danger">*</span></span></label>
                          <input type="text" class="form-control" placeholder="Masukkan Nomor Laporan Polisi jika kasus kecelakaan/khusus..." id="nomorLp" name="nomorLp">
                        </div>
                      </div>
                    </section>

                    <div class="bar">
                      <div class="bar-readiness" id="barReadiness" aria-live="polite">
                        <i class="bi bi-list-check" aria-hidden="true"></i>
                        <span id="barReadinessText">Memeriksa kelengkapan data wajib...</span>
                      </div>
                      <div class="d-flex flex-wrap align-items-center gap-2" id="printActions">
                        <button type="button" class="btn btn-outline-dark btn-printkunjungan d-none" id="btn-printkunjungan">
                          <i class="bi bi-printer-fill me-1" aria-hidden="true"></i> Print Kunjungan
                        </button>
                        <button type="button" class="btn btn-outline-dark btn-printspp d-none" id="btn-printspp">
                          <i class="bi bi-file-earmark-check-fill me-1" aria-hidden="true"></i> Print SPP
                        </button>
                        <button type="button" class="btn btn-outline-dark btn-print d-none" id="btn-print">
                          <i class="bi bi-file-earmark-text-fill me-1" aria-hidden="true"></i> Print Rujukan
                        </button>
                      </div>
                      <button type="button" id="simpan_pemeriksaan" class="btn btn-primary">Simpan Pemeriksaan</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Daftar Fasilitas Kesehatan Rujukan -->
  <div class="modal fade" id="modalFaskes" tabindex="-1" aria-labelledby="modalFaskesTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen modal-dialog-scrollable">
      <div class="modal-content border-0 rounded-0">
        <div class="modal-header">
          <h5 class="modal-title d-flex align-items-center gap-2" id="modalFaskesTitle">
            <i class="bi bi-hospital" aria-hidden="true"></i>
            Daftar Fasilitas Kesehatan Rujukan
          </h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup daftar faskes"></button>
        </div>
        <div class="modal-body">
          <div class="faskes-toolbar">
            <div class="faskes-search-wrap">
              <label class="visually-hidden" for="searchFaskesInput">Cari faskes berdasarkan nama, alamat, atau jadwal</label>
              <input type="search" id="searchFaskesInput" class="form-control" placeholder="Cari nama RS, kelas, alamat, cabang, atau jadwal...">
            </div>
            <span id="faskesCountInfo">Menampilkan 0 faskes</span>
          </div>
          <div class="faskes-table-wrap">
            <table class="table table-striped table-hover table-bordered align-middle" id="tableRujukan" data-compact-faskes="1">
              <thead>
                <tr>
                  <th class="text-center" style="width: 88px;">Aksi</th>
                  <th class="text-center" style="width: 48px;">No</th>
                  <th style="width: 22%;">Faskes &amp; Kelas</th>
                  <th style="width: 26%;">Alamat &amp; Kontak</th>
                  <th class="text-center" style="width: 92px;">Jarak</th>
                  <th class="text-center" style="width: 120px;">Kuota Rujukan</th>
                  <th style="width: 22%;">Jadwal Praktik</th>
                </tr>
              </thead>
              <tbody>
                <!-- Data akan diisi JS -->
              </tbody>
            </table>
          </div>
          <div class="alert alert-light border text-center d-none mb-0" id="faskesEmptyState" role="status">
            Tidak ada fasilitas kesehatan yang cocok dengan kata kunci pencarian.
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require 'library.php'; ?>
  <script src="controller/admisi/helper.js?v=<?= filemtime(__DIR__ . '/../../controller/admisi/helper.js') ?>"></script>
  <script src="controller/doctor/kunjunganrj.js?v=<?= filemtime(__DIR__ . '/../../controller/doctor/kunjunganrj.js') ?>"></script>
</body>

</html>
