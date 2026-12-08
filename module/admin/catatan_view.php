<?php
/**
 * Halaman bersama catatan RME (asesmen keperawatan, edukasi, rekonsiliasi obat, perencanaan pulang, serah terima).
 * Di-include oleh halaman pembungkus (mis. module/admin/asesmen_keperawatan.php) yang mengisi $rcJenis.
 * Skema controller/visit/catatanSchema.php, API controller/visit/catatanController.php, JS assets/js/rmeCatatan.js,
 * cetak module/admin/print/formulir_<halaman>.php.
 */
require_once __DIR__ . '/../../controller/visit/catatanSchema.php';
$rcSkema = rcSkema($rcJenis ?? '');
if (!$rcSkema) {
  http_response_code(404);
  exit('Halaman tidak ditemukan.');
}
$title = $rcSkema['judul'];
require '../../controller/view.php';
require_once __DIR__ . '/../../controller/visit/rmeTahapView.php';
$no = trim((string) ($_GET['no'] ?? ''));
$rm = trim((string) ($_GET['rm'] ?? ''));
$rme = (string) ($_GET['rme'] ?? '');
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$cetak = 'module/admin/print/' . $rcSkema['cetak'];
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <?= rtGaya(...$rcSkema['warna']) ?>
  <style>
    .rt .ringkas-sel { max-width: 640px; }
    .rt .ringkas-sel small { color: #64748b; display: block; }
    .rt td.waktu { white-space: nowrap; }
    .rt .peringatan { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .rt .peringatan span { border-radius: 8px; padding: 4px 10px; font-size: .8rem; font-weight: 700; }
    .rt .peringatan .buruk { background: #fee2e2; color: #991b1b; }
    .rt .peringatan .ok { background: #dcfce7; color: #14532d; }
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
          <?php
          if ($rme === 'a') include 'menu_rme.php';
          elseif ($rme === 'b') include 'menu_rmeb.php';
          elseif ($rme === 'c') include 'menu_rme_inap.php';
          ?>
          <div class="row">
            <div class="col-12"><?php require 'card-pasien.php'; ?></div>
            <div class="col-12">
              <div class="card w-100">
                <div class="card-body p-4 rt">
                  <div class="kepala">
                    <span class="ic"><i class="ti <?= $h($rcSkema['ikon']) ?>"></i></span>
                    <div class="flex-grow-1">
                      <h5><?= $h($rcSkema['judul']) ?> <span class="small text-muted fw-normal" id="rcJumlah"></span></h5>
                      <small><?= $h($rcSkema['ket']) ?></small>
                    </div>
                    <a class="btn btn-outline-dark" target="_blank" rel="noopener" title="Formulir kosong (identitas pasien terisi) untuk diisi manual"
                      href="<?= $h($cetak . '?' . http_build_query(['no' => $no, 'rm' => $rm, 'kosong' => 1])) ?>"><i class="ti ti-file me-1"></i>Formulir kosong</a>
                    <a class="btn btn-outline-dark" target="_blank" rel="noopener" href="<?= $h($cetak . '?' . http_build_query(['no' => $no, 'rm' => $rm])) ?>"><i class="ti ti-printer me-1"></i>Cetak semua</a>
                    <button type="button" class="btn btn-primary" id="rcBaru" disabled><i class="ti ti-plus me-1"></i>Catatan baru</button>
                  </div>
                  <div class="alert alert-danger d-none" id="rcBatal"><i class="ti ti-ban me-1"></i>Kunjungan ini sudah dibatalkan — catatan baru tidak bisa ditambahkan.</div>
                  <div class="peringatan d-none" id="rcPeringatan"></div>

                  <form id="rcForm" class="d-none mb-4" novalidate>
                    <h6 class="fw-bold mb-2" id="rcJudul"></h6>
                    <?php foreach ($rcSkema['bagian'] as $kode => $b): ?>
                      <section class="sec" data-bagian="<?= $kode ?>"<?= !empty($b['syarat']) ? ' data-syarat="' . $kode . '"' : '' ?>>
                        <div class="sec-h"><span class="huruf"><?= $kode ?></span><b><?= $h($b['judul']) ?></b><?= !empty($b['ket']) ? '<small>' . $h($b['ket']) . '</small>' : '' ?></div>
                        <div class="sec-b"><div class="row g-3">
                          <?php foreach ($b['f'] as $key => $def) echo rtField($key, $def, $h); ?>
                        </div></div>
                      </section>
                    <?php endforeach; ?>
                    <div class="bar-simpan">
                      <span class="info"><span class="text-danger">*</span> = wajib</span>
                      <button type="button" class="btn btn-outline-dark" id="rcTutup">Tutup</button>
                      <a class="btn btn-outline-dark d-none" id="rcCetak" target="_blank" rel="noopener"><i class="ti ti-printer me-1"></i>Cetak</a>
                      <button type="submit" class="btn btn-primary" id="rcSimpan"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
                    </div>
                  </form>

                  <div class="table-responsive">
                    <table class="t">
                      <thead><tr><th style="width:120px">Aksi</th><th>Waktu</th><th>Petugas</th><th>Ringkasan</th></tr></thead>
                      <tbody id="rcDaftar"><tr><td colspan="4" class="kosong"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</td></tr></tbody>
                    </table>
                  </div>
                  <datalist id="dl_nakes"></datalist>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php require 'library.php'; ?>
  <script src="assets/js/rmeCatatan.js?v=<?= (int) @filemtime(__DIR__ . '/../../assets/js/rmeCatatan.js') ?>"></script>
  <script>
    RmeCatatan(Object.assign(<?= json_encode(rcSkemaJs($rcSkema), JSON_UNESCAPED_UNICODE) ?>, {
      api: 'controller/visit/catatanController.php?jenis=<?= $h($rcJenis) ?>&no=' + encodeURIComponent(<?= json_encode($no) ?>),
      cetak: <?= json_encode($cetak) ?>, no: <?= json_encode($no) ?>, rm: <?= json_encode($rm) ?>,
      nama: <?= json_encode($rcSkema['singkat']) ?>, jenis: <?= json_encode($rcJenis) ?>,
    }));
  </script>
</body>

</html>
