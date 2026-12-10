<?php
/**
 * Kerangka atas halaman HRD. Set sebelum include:
 *   $title, $hrdJudul, $hrdSub, $hrdIkon (fa), [$hrdAksi html tombol kanan], [$hrdCss], [$hrdSemuaRole = true untuk hrd_saya]
 */
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/hrd.php';
if (empty($hrdSemuaRole)) hrdHalamanKelola();
hrdSiapTabel($koneksi);
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .hrd-card { border: 0; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); border-radius: 14px; }
    .hrd-stat { border-radius: 14px; padding: 16px 18px; background: #fff; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); height: 100%; }
    .hrd-stat .n { font-size: 1.6rem; font-weight: 700; line-height: 1.1; }
    .hrd-stat .l { font-size: .8rem; color: #7b8494; }
    .hrd-table th { font-size: .75rem; text-transform: uppercase; letter-spacing: .02em; color: #7b8494; font-weight: 600; white-space: nowrap; }
    .hrd-table td { vertical-align: middle; }
    .hrd-table td.text-end { white-space: nowrap; }
    .hrd-kecil { font-size: .8rem; color: #7b8494; }
    <?= $hrdCss ?? '' ?>
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1"><i class="fas <?= $hrdIkon ?? 'fa-id-badge' ?> text-primary me-2"></i><?= htmlspecialchars($hrdJudul ?? $title) ?></h4>
              <?php if (!empty($hrdSub)): ?><div class="text-muted small"><?= $hrdSub ?></div><?php endif; ?>
            </div>
            <div class="d-flex flex-wrap gap-2"><?= $hrdAksi ?? '' ?></div>
          </div>
