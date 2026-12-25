<?php
/**
 * RME Gigi — produk Klinik Gigi (setting_clinic.lini_produk = 'gigi'). API: controller/visit/rmeGigiController.php,
 * logika: utility/rmeGigi.php, cetak: print/formulir_rme_gigi.
 * Odontogram kumulatif (kondisi terakhir tiap gigi dari kunjungan mana pun), pemeriksaan intraoral, DMF-T/def-t,
 * dan rencana perawatan per gigi yang bisa langsung masuk tagihan kunjungan.
 */
$title = 'RME Gigi';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$no = trim((string) ($_GET['no'] ?? ''));
$rm = trim((string) ($_GET['rm'] ?? ''));
$rme = (string) ($_GET['rme'] ?? 'a');
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$gigiAktif = rmeGigiAktif($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
$baris = [
   'Rahang atas — gigi tetap' => [18, 17, 16, 15, 14, 13, 12, 11, 21, 22, 23, 24, 25, 26, 27, 28],
   'Rahang atas — gigi susu' => [55, 54, 53, 52, 51, 61, 62, 63, 64, 65],
   'Rahang bawah — gigi susu' => [85, 84, 83, 82, 81, 71, 72, 73, 74, 75],
   'Rahang bawah — gigi tetap' => [48, 47, 46, 45, 44, 43, 42, 41, 31, 32, 33, 34, 35, 36, 37, 38],
];
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .rg .kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px; }
    .rg .kepala .ic { width: 42px; height: 42px; border-radius: 12px; background: #e0f2fe; color: #075985; display: inline-flex; align-items: center; justify-content: center; font-size: 1.3rem; }
    .rg .kepala h5 { margin: 0; font-weight: 700; color: #0f172a; }
    .rg .panel { border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; background: #fff; }
    .rg .panel h6 { font-weight: 700; color: #0f172a; }
    .rg .chart { border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px 10px; background: #fff; margin-bottom: 16px; overflow-x: auto; }
    .rg .baris { display: flex; justify-content: center; gap: 3px; min-width: max-content; margin: 0 auto; }
    .rg .baris + .baris { margin-top: 6px; }
    .rg .baris.pisah { border-top: 2px dashed #cbd5e1; padding-top: 10px; margin-top: 10px; }
    .rg .lbl-baris { text-align: center; font-size: .68rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .05em; margin: 2px 0 4px; }
    .rg .gigi { width: 52px; border: 1px solid transparent; border-radius: 10px; padding: 3px 2px; text-align: center; cursor: pointer; position: relative; background: #fff; }
    .rg .gigi:hover { background: #f1f5f9; }
    .rg .gigi.pilih { border: 2px solid #2563eb; background: #eff6ff; box-shadow: 0 0 0 3px #bfdbfe; }
    .rg .gigi .no { font-size: .72rem; font-weight: 800; color: #0f172a; }
    .rg .gigi svg { width: 40px; height: 40px; display: block; margin: 2px auto 0; }
    .rg .gigi svg .s { fill: #fff; stroke: #94a3b8; stroke-width: 1.2; }
    .rg .gigi svg .x { stroke-width: 3.5; stroke-linecap: round; display: none; }
    .rg .gigi svg .ring { fill: none; stroke-width: 3; display: none; }
    .rg .gigi .kd { font-size: .58rem; line-height: 1.05; color: #334155; min-height: 12px; font-family: SFMono-Regular, Menlo, Consolas, monospace; overflow-wrap: normal; }
    .rg .gigi .titik { position: absolute; top: 2px; right: 3px; width: 7px; height: 7px; border-radius: 50%; background: #2563eb; display: none; }
    .rg .gigi.ini .titik { display: block; }
    .rg .legend { display: flex; flex-wrap: wrap; gap: 6px 12px; justify-content: center; font-size: .72rem; color: #334155; margin-top: 10px; }
    .rg .legend i { display: inline-block; width: 11px; height: 11px; border-radius: 3px; vertical-align: -1px; margin-right: 3px; border: 1px solid #94a3b8; }
    .rg .chip { display: inline-flex; align-items: center; gap: 6px; border: 1px solid #cbd5e1; border-radius: 999px; padding: 3px 4px 3px 10px; font-size: .8rem; margin: 0 4px 4px 0; background: #fff; }
    .rg .chip i.w { width: 10px; height: 10px; border-radius: 3px; border: 1px solid #94a3b8; display: inline-block; }
    .rg .chip button { border: 0; background: #f1f5f9; border-radius: 50%; width: 20px; height: 20px; line-height: 18px; padding: 0; color: #475569; }
    .rg .perm { display: flex; gap: 4px; flex-wrap: wrap; }
    .rg .perm input { position: absolute; opacity: 0; pointer-events: none; }
    .rg .perm label { border: 1px solid #cbd5e1; border-radius: 8px; padding: 4px 10px; cursor: pointer; font-size: .8rem; font-weight: 700; background: #fff; }
    .rg .perm input:checked + label { background: #0f172a; color: #fff; border-color: #0f172a; }
    .rg .cepat .btn { font-size: .75rem; padding: 3px 8px; }
    .rg .dmf { display: grid; grid-template-columns: repeat(4, 1fr); gap: 6px; text-align: center; }
    .rg .dmf div { background: #f8fafc; border-radius: 10px; padding: 6px 4px; }
    .rg .dmf b { display: block; font-size: 1.15rem; color: #0f172a; }
    .rg .dmf span { font-size: .68rem; color: #64748b; text-transform: uppercase; font-weight: 700; }
    .rg .dmf .tot { background: #e0e7ff; }
    .rg table.t { width: 100%; border-collapse: collapse; font-size: .84rem; }
    .rg table.t th { font-size: .7rem; text-transform: uppercase; color: #475569; font-weight: 700; background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 7px 8px; white-space: nowrap; }
    .rg table.t td { border-bottom: 1px solid #eef2f6; padding: 7px 8px; vertical-align: top; }
    .rg .st { font-size: .7rem; font-weight: 700; border-radius: 6px; padding: 2px 8px; display: inline-block; }
    .rg .st-rencana { background: #fef3c7; color: #92400e; } .rg .st-selesai { background: #dcfce7; color: #166534; } .rg .st-batal { background: #f1f5f9; color: #64748b; text-decoration: line-through; }
    .rg .kosong { text-align: center; padding: 20px 10px; color: #64748b; }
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
          ?>
          <div class="row">
            <div class="col-12"><?php require 'card-pasien.php'; ?></div>
            <div class="col-12">
              <div class="card w-100"><div class="card-body p-4 rg">
              <?php if (!$gigiAktif): ?>
                <div class="alert alert-warning mb-0"><i class="ti ti-lock me-1"></i><?= $h(LP_PESAN_GIGI) ?></div>
              <?php else: ?>
                <div class="kepala">
                  <span class="ic"><i class="ti ti-dental"></i></span>
                  <div class="flex-grow-1">
                    <h5>RME Gigi <span class="small text-muted fw-normal" id="rgInfo"></span></h5>
                    <small class="text-muted">Odontogram menampilkan kondisi terakhir tiap gigi dari semua kunjungan. Titik biru = diisi pada kunjungan ini.</small>
                  </div>
                  <a class="btn btn-outline-dark" target="_blank" rel="noopener" href="module/admin/print/formulir_rme_gigi?<?= $h(http_build_query(['no' => $no])) ?>"><i class="ti ti-printer me-1"></i>Cetak</a>
                </div>
                <div class="alert alert-danger d-none" id="rgBatal">Kunjungan ini dibatalkan; RME Gigi hanya bisa dilihat.</div>

                <div class="chart" id="rgChart">
                  <?php $i = 0; foreach ($baris as $judul => $gigi): $i++; ?>
                    <?php if ($i === 1): ?><div class="lbl-baris"><?= $h($judul) ?></div><?php endif; ?>
                    <div class="baris<?= $i === 3 ? ' pisah' : '' ?>">
                      <?php foreach ($gigi as $g): ?>
                        <div class="gigi" data-gigi="<?= $g ?>" role="button" tabindex="0" aria-label="Gigi <?= $g ?>">
                          <span class="titik"></span>
                          <?php if ($i <= 2): ?><div class="no"><?= $g ?></div><?php endif; ?>
                          <?php if ($i > 2): ?><div class="kd"></div><?php endif; ?>
                          <svg viewBox="0 0 44 44" aria-hidden="true">
                            <polygon class="s" data-pos="atas" points="0,0 44,0 32,12 12,12" />
                            <polygon class="s" data-pos="bawah" points="0,44 44,44 32,32 12,32" />
                            <polygon class="s" data-pos="kiri" points="0,0 12,12 12,32 0,44" />
                            <polygon class="s" data-pos="kanan" points="44,0 32,12 32,32 44,44" />
                            <rect class="s" data-pos="tengah" x="12" y="12" width="20" height="20" />
                            <rect class="ring" x="1.5" y="1.5" width="41" height="41" rx="4" />
                            <line class="x" x1="5" y1="5" x2="39" y2="39" /><line class="x" x1="39" y1="5" x2="5" y2="39" />
                          </svg>
                          <?php if ($i <= 2): ?><div class="kd"></div><?php endif; ?>
                          <?php if ($i > 2): ?><div class="no"><?= $g ?></div><?php endif; ?>
                        </div>
                      <?php endforeach; ?>
                    </div>
                    <?php if ($i === 2): ?><div class="lbl-baris" style="margin-top:6px">↑ atas &nbsp;·&nbsp; bawah ↓</div><?php endif; ?>
                    <?php if ($i === 4): ?><div class="lbl-baris" style="margin-top:4px"><?= $h($judul) ?></div><?php endif; ?>
                  <?php endforeach; ?>
                  <div class="legend" id="rgLegend"></div>
                  <div class="text-center small text-muted mt-1">Kanan pasien = sisi kiri gambar</div>
                </div>

                <div class="row g-3">
                  <div class="col-lg-5">
                    <div class="panel mb-3">
                      <h6 id="rgJudulGigi">Kondisi gigi</h6>
                      <div class="small text-muted mb-2" id="rgTerpilih">Klik gigi pada gambar.</div>
                      <div id="rgForm" class="d-none">
                        <div class="mb-2" id="rgChips"></div>
                        <div class="cepat d-flex flex-wrap gap-1 mb-2">
                          <button type="button" class="btn btn-outline-secondary" data-cepat="sou">Sehat</button>
                          <button type="button" class="btn btn-outline-secondary" data-cepat="car">Karies</button>
                          <button type="button" class="btn btn-outline-secondary" data-cepat="cof">Komposit</button>
                          <button type="button" class="btn btn-outline-secondary" data-cepat="rrx">Sisa akar</button>
                          <button type="button" class="btn btn-outline-secondary" data-cepat="mis">Hilang</button>
                          <button type="button" class="btn btn-outline-secondary" data-cepat="rct">PSA</button>
                        </div>
                        <div class="row g-2 align-items-end">
                          <div class="col-7">
                            <label class="form-label small fw-semibold mb-1" for="rgKode">Kondisi</label>
                            <select class="form-select form-select-sm" id="rgKode"></select>
                          </div>
                          <div class="col-5" id="rgPermBox">
                            <div class="form-label small fw-semibold mb-1">Permukaan</div>
                            <div class="perm" id="rgPerm"></div>
                          </div>
                          <div class="col-12">
                            <input type="text" class="form-control form-control-sm" id="rgCatatan" maxlength="255" placeholder="Catatan (opsional)">
                          </div>
                          <div class="col-12 d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary" id="rgTambah"><i class="ti ti-plus"></i> Tambah ke daftar</button>
                            <button type="button" class="btn btn-sm btn-primary ms-auto" id="rgSimpan"><i class="ti ti-device-floppy"></i> Simpan gigi</button>
                          </div>
                          <div class="col-12 small">
                            <a href="javascript:;" class="text-danger d-none" id="rgHapusIni">Hapus isian kunjungan ini (kembali ke kondisi sebelumnya)</a>
                            <div class="text-muted" id="rgAsal"></div>
                          </div>
                        </div>
                      </div>
                    </div>

                    <div class="panel mb-3">
                      <h6 class="mb-2">Indeks karies</h6>
                      <div class="dmf mb-2">
                        <div><b id="dD">0</b><span>D</span></div><div><b id="dM">0</b><span>M</span></div><div><b id="dF">0</b><span>F</span></div><div class="tot"><b id="dT">0</b><span>DMF-T</span></div>
                      </div>
                      <div class="dmf">
                        <div><b id="ed">0</b><span>d</span></div><div><b id="ee">0</b><span>e</span></div><div><b id="ef">0</b><span>f</span></div><div class="tot"><b id="eT">0</b><span>def-t</span></div>
                      </div>
                      <div class="small text-muted mt-2">Dihitung dari odontogram: D/d = karies (gigi tetap: + sisa akar), M = hilang, e = sisa akar gigi susu, F/f = tambalan atau mahkota.</div>
                    </div>
                  </div>

                  <div class="col-lg-7">
                    <div class="panel mb-3">
                      <h6 class="mb-2">Pemeriksaan intraoral</h6>
                      <form id="rgPeriksa" class="row g-2"></form>
                      <div class="text-end mt-2"><button type="button" class="btn btn-sm btn-primary" id="rgSimpanPeriksa"><i class="ti ti-device-floppy"></i> Simpan pemeriksaan</button></div>
                    </div>
                  </div>

                  <div class="col-12">
                    <div class="panel">
                      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h6 class="mb-0">Rencana perawatan</h6>
                        <span class="small text-muted" id="rgRencanaInfo"></span>
                      </div>
                      <div class="row g-2 align-items-end mb-3" id="rgRencanaForm">
                        <div class="col-md-1 col-4"><label class="form-label small mb-1">Gigi</label><input type="number" class="form-control form-control-sm" id="rpGigi" placeholder="0=umum"></div>
                        <div class="col-md-1 col-4"><label class="form-label small mb-1">Permukaan</label><input type="text" class="form-control form-control-sm text-uppercase" id="rpPerm" maxlength="5" placeholder="MO"></div>
                        <div class="col-md-3 col-12"><label class="form-label small mb-1">Tarif / tindakan</label><select class="form-select form-select-sm" id="rpTarif"></select></div>
                        <div class="col-md-2 col-12"><label class="form-label small mb-1">Nama tindakan</label><input type="text" class="form-control form-control-sm" id="rpTindakan" maxlength="255" placeholder="mis. Tambal komposit"></div>
                        <div class="col-md-3 col-12"><label class="form-label small mb-1">Diagnosa</label><select class="form-control form-control-sm" id="rpDiagnosa"><option value=""></option></select></div>
                        <div class="col-md-2 col-12"><button type="button" class="btn btn-sm btn-success w-100" id="rpTambah"><i class="ti ti-plus"></i> Tambah rencana</button></div>
                      </div>
                      <div class="table-responsive">
                        <table class="t">
                          <thead><tr><th>Gigi</th><th>Diagnosa</th><th>Tindakan</th><th class="text-end">Harga</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
                          <tbody id="rgRencana"><tr><td colspan="7" class="kosong">Memuat…</td></tr></tbody>
                        </table>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
              </div></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require 'library.php'; ?>
  <?php if ($gigiAktif): ?>
  <script src="controller/admisi/helper.js?v=<?= filemtime(__DIR__ . '/../../controller/admisi/helper.js') ?>"></script>
  <script>
    (function() {
      'use strict';
      const VISIT = <?= json_encode($no) ?>;
      const API = 'controller/visit/rmeGigiController';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + (+n || 0).toLocaleString('id-ID');
      const toast = (title, icon = 'success') => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 2000 });
      let D = null, pilih = null, kerja = [], sibuk = false;

      const KUADRAN = { 1: 'kanan atas', 2: 'kiri atas', 3: 'kiri bawah', 4: 'kanan bawah', 5: 'kanan atas', 6: 'kiri atas', 7: 'kiri bawah', 8: 'kanan bawah' };
      const TETAP = ['', 'insisivus sentral', 'insisivus lateral', 'kaninus', 'premolar 1', 'premolar 2', 'molar 1', 'molar 2', 'molar 3'];
      const SUSU = ['', 'insisivus sentral', 'insisivus lateral', 'kaninus', 'molar 1', 'molar 2'];
      const namaGigi = n => { const q = Math.floor(n / 10), p = n % 10; return `${(q >= 5 ? SUSU : TETAP)[p] || ''}${q >= 5 ? ' susu' : ''} ${KUADRAN[q] || ''}`.trim(); };
      // posisi gambar -> huruf permukaan (rahang atas: bukal di atas; kuadran kanan pasien tampil di kiri, mesial ke garis tengah)
      function huruf(n, pos) {
        const q = Math.floor(n / 10), atas = [1, 2, 5, 6].includes(q), kanan = [1, 4, 5, 8].includes(q);
        if (pos === 'tengah') return 'O';
        if (pos === 'atas') return atas ? 'B' : 'L';
        if (pos === 'bawah') return atas ? 'L' : 'B';
        if (pos === 'kanan') return kanan ? 'M' : 'D';
        return kanan ? 'D' : 'M';
      }
      const posDari = (n, h) => ['atas', 'bawah', 'kiri', 'kanan', 'tengah'].find(p => huruf(n, p) === h);
      const labelKode = k => (D.kode[k] || [k])[0];
      const warna = k => (D.kode[k] || [, , '#fff'])[2];
      const jenis = k => (D.kode[k] || [, 'gigi'])[1];

      async function api(data, metode = 'POST') {
        const opt = metode === 'GET' ? {} : { method: 'POST', body: new URLSearchParams(Object.assign({ no: VISIT }, data)) };
        const url = metode === 'GET' ? API + '?' + new URLSearchParams(Object.assign({ no: VISIT }, data)) : API;
        const r = await fetch(url, opt);
        const j = await r.json().catch(() => ({ status: 'error', message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Terjadi kesalahan.');
        return j;
      }

      /* ---------- gambar ---------- */
      function gambar() {
        const ini = new Set((D.isian_kunjungan || []).map(x => +x.no_gigi));
        document.querySelectorAll('#rgChart .gigi').forEach(el => {
          const n = +el.dataset.gigi, g = D.gigi[n], isi = g ? g.isi : [];
          el.classList.toggle('pilih', n === pilih);
          el.classList.toggle('ini', ini.has(n));
          el.querySelectorAll('.s').forEach(s => s.style.fill = '');
          const ring = el.querySelector('.ring'), xs = el.querySelectorAll('.x');
          ring.style.display = 'none'; xs.forEach(x => x.style.display = 'none');
          isi.forEach(x => {
            if (x.permukaan) { const s = el.querySelector(`.s[data-pos="${posDari(n, x.permukaan)}"]`); if (s) s.style.fill = warna(x.kode); return; }
            if (x.kode === 'mis' || x.kode === 'rrx') { xs.forEach(l => { l.style.display = 'inline'; l.style.stroke = x.kode === 'mis' ? '#6b7280' : '#dc2626'; }); return; }
            if (x.kode === 'sou') return;
            if (jenis(x.kode) === 'permukaan') { el.querySelectorAll('.s').forEach(s => s.style.fill = warna(x.kode)); return; }
            ring.style.display = 'inline'; ring.style.stroke = warna(x.kode) === '#ffffff' ? '#94a3b8' : warna(x.kode);
          });
          el.querySelector('.kd').textContent = isi.filter(x => x.kode !== 'sou').map(x => x.kode + (x.permukaan ? x.permukaan : '')).join(' ');
          el.title = `Gigi ${n} (${namaGigi(n)})` + (isi.length ? '\n' + isi.map(x => labelKode(x.kode) + (x.permukaan ? ' ' + x.permukaan : '')).join(', ') : '');
        });
        const dm = D.dmf;
        $id('dD').textContent = dm.dmft_d; $id('dM').textContent = dm.dmft_m; $id('dF').textContent = dm.dmft_f; $id('dT').textContent = dm.dmft_d + dm.dmft_m + dm.dmft_f;
        $id('ed').textContent = dm.deft_d; $id('ee').textContent = dm.deft_e; $id('ef').textContent = dm.deft_f; $id('eT').textContent = dm.deft_d + dm.deft_e + dm.deft_f;
        $id('rgInfo').textContent = `· ${Object.keys(D.gigi).length} gigi tercatat`;
      }

      /* ---------- panel gigi ---------- */
      function pilihGigi(n, perm) {
        pilih = n;
        const ini = (D.isian_kunjungan || []).filter(x => +x.no_gigi === n);
        const g = D.gigi[n];
        kerja = (ini.length ? ini : (g ? g.isi : [])).map(x => ({ permukaan: x.permukaan || '', kode: x.kode, catatan: x.catatan || '' }));
        $id('rgForm').classList.remove('d-none');
        $id('rgJudulGigi').textContent = `Gigi ${n}`;
        $id('rgTerpilih').innerHTML = `<span class="text-capitalize">${esc(namaGigi(n))}</span>`;
        $id('rgHapusIni').classList.toggle('d-none', !ini.length || D.kunjungan.batal);
        $id('rgAsal').textContent = ini.length ? 'Diisi pada kunjungan ini.' : g ? `Kondisi dari kunjungan ${g.visit_ID} (${(g.tanggal || '').slice(0, 10)}). Simpan untuk mencatat ulang di kunjungan ini.` : 'Belum pernah dicatat.';
        document.querySelectorAll('#rgPerm input').forEach(c => c.checked = perm ? c.value === perm : false);
        if (perm && jenis($id('rgKode').value) !== 'permukaan') $id('rgKode').value = 'car';
        aturPerm();
        chips();
        gambar();
        $id('rpGigi').value = n;
      }
      function chips() {
        $id('rgChips').innerHTML = kerja.length ? kerja.map((x, i) => `<span class="chip"><i class="w" style="background:${warna(x.kode)}"></i><b>${esc(x.kode)}</b>${x.permukaan ? ' ' + esc(x.permukaan) : ''} <span class="text-muted">${esc(labelKode(x.kode))}${x.catatan ? ' · ' + esc(x.catatan) : ''}</span><button type="button" data-buang="${i}" title="Buang">×</button></span>`).join('')
          : '<span class="small text-muted">Belum ada kondisi. Pilih kondisi di bawah lalu Tambah ke daftar, atau klik tombol cepat.</span>';
      }
      function aturPerm() { $id('rgPermBox').style.visibility = jenis($id('rgKode').value) === 'permukaan' ? 'visible' : 'hidden'; }
      function tambah(kode, perms, catatan) {
        if (kode === 'sou') kerja = [];
        else kerja = kerja.filter(x => x.kode !== 'sou');
        if (jenis(kode) !== 'permukaan' || !perms.length) perms = [''];
        perms.forEach(p => { if (!kerja.some(x => x.kode === kode && x.permukaan === p)) kerja.push({ permukaan: p, kode, catatan: catatan || '' }); });
        chips();
      }
      $id('rgChips').addEventListener('click', e => { const b = e.target.closest('[data-buang]'); if (b) { kerja.splice(+b.dataset.buang, 1); chips(); } });
      $id('rgTambah').addEventListener('click', () => {
        const perms = [...document.querySelectorAll('#rgPerm input:checked')].map(c => c.value);
        tambah($id('rgKode').value, perms, $id('rgCatatan').value.trim());
        $id('rgCatatan').value = '';
      });
      document.querySelectorAll('[data-cepat]').forEach(b => b.addEventListener('click', () => {
        const k = b.dataset.cepat, perms = [...document.querySelectorAll('#rgPerm input:checked')].map(c => c.value);
        tambah(k, jenis(k) === 'permukaan' ? perms : [], '');
      }));
      $id('rgSimpan').addEventListener('click', () => simpanGigi(kerja));
      $id('rgHapusIni').addEventListener('click', () => Swal.fire({ icon: 'warning', title: `Hapus isian gigi ${pilih}?`, text: 'Gigi kembali ke kondisi dari kunjungan sebelumnya.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' })
        .then(x => { if (x.isConfirmed) simpanGigi([]); }));
      async function simpanGigi(isi) {
        if (sibuk || !pilih) return;
        if (!isi.length && !(D.isian_kunjungan || []).some(x => +x.no_gigi === pilih)) return toast('Tambahkan minimal satu kondisi.', 'warning');
        sibuk = true;
        try {
          const j = await api({ aksi: 'simpan_gigi', no_gigi: pilih, isi: JSON.stringify(isi) });
          toast(j.message);
          await muat(false);
          pilihGigi(pilih);
        } catch (e) { Swal.fire('Gagal', e.message, 'error'); } finally { sibuk = false; }
      }
      $id('rgChart').addEventListener('click', e => {
        const g = e.target.closest('.gigi'); if (!g) return;
        const s = e.target.closest('.s');
        pilihGigi(+g.dataset.gigi, s ? huruf(+g.dataset.gigi, s.dataset.pos) : null);
      });
      $id('rgChart').addEventListener('keydown', e => { const g = e.target.closest('.gigi'); if (g && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); pilihGigi(+g.dataset.gigi); } });
      $id('rgKode').addEventListener('change', aturPerm);

      /* ---------- pemeriksaan intraoral ---------- */
      function formPeriksa() {
        const p = D.periksa || {}, f = [];
        Object.entries(D.opsi_periksa).forEach(([k, [label, opsi]]) => f.push(`<div class="col-md-4 col-6"><label class="form-label small mb-1">${esc(label)}</label>
          <select class="form-select form-select-sm" name="${k}"><option value="">—</option>${opsi.map(o => `<option${p[k] === o ? ' selected' : ''}>${esc(o)}</option>`).join('')}</select></div>`));
        [['ohis_debris', 'OHI-S debris (0–3)', '0.1'], ['ohis_kalkulus', 'OHI-S kalkulus (0–3)', '0.1'], ['foto', 'Foto intraoral', '1'], ['rontgen_periapikal', 'Rontgen periapikal', '1'], ['rontgen_panoramik', 'Rontgen panoramik', '1']]
          .forEach(([k, l, step]) => f.push(`<div class="col-md-4 col-6"><label class="form-label small mb-1">${l}</label><input type="number" step="${step}" min="0" class="form-control form-control-sm" name="${k}" value="${esc(p[k] ?? '')}"></div>`));
        [['diastema', 'Diastema'], ['gigi_anomali', 'Gigi anomali'], ['lain', 'Lain-lain']].forEach(([k, l]) => f.push(`<div class="col-md-4 col-12"><label class="form-label small mb-1">${l}</label><input type="text" class="form-control form-control-sm" name="${k}" maxlength="1000" value="${esc(p[k] ?? '')}" placeholder="Tidak ada / keterangan"></div>`));
        f.push(`<div class="col-12"><label class="form-label small mb-1">Catatan pemeriksaan</label><textarea class="form-control form-control-sm" name="catatan" rows="2" maxlength="1000">${esc(p.catatan ?? '')}</textarea></div>`);
        $id('rgPeriksa').innerHTML = f.join('');
      }
      $id('rgSimpanPeriksa').addEventListener('click', async () => {
        try {
          const j = await api(Object.assign({ aksi: 'simpan_periksa' }, Object.fromEntries(new FormData($id('rgPeriksa')))));
          D.periksa = j.data; toast(j.message);
        } catch (e) { Swal.fire('Gagal', e.message, 'error'); }
      });

      /* ---------- rencana perawatan ---------- */
      function renderRencana() {
        const r = D.rencana || [];
        const buka = r.filter(x => x.status === 'rencana');
        $id('rgRencanaInfo').textContent = buka.length ? `${buka.length} rencana terbuka · perkiraan ${rp(buka.reduce((a, x) => a + (+x.harga || 0), 0))}` : '';
        $id('rgRencana').innerHTML = r.length ? r.map(x => `<tr>
          <td><b>${+x.no_gigi || 'Umum'}</b>${x.permukaan ? ' <span class="text-muted">' + esc(x.permukaan) + '</span>' : ''}</td>
          <td>${esc(x.diagnosa || '-')}</td>
          <td>${esc(x.tindakan)}${x.catatan ? '<div class="small text-muted">' + esc(x.catatan) + '</div>' : ''}</td>
          <td class="text-end">${+x.harga ? rp(x.harga) : '-'}</td>
          <td><span class="st st-${esc(x.status)}">${esc(x.status)}</span>${x.status === 'selesai' ? `<div class="small text-muted">${esc((x.selesai_at || '').slice(0, 10))}${x.id_billing ? ' · ditagihkan' : ''}</div>` : ''}</td>
          <td class="small text-muted">${esc(x.tanggal_dibuat || '')}${x.visit_dibuat === VISIT ? ' <span class="badge bg-primary-subtle text-primary">kunjungan ini</span>' : ''}</td>
          <td class="text-nowrap">${x.status === 'rencana' && !D.kunjungan.batal ? `<button class="btn btn-sm btn-success" data-selesai="${x.id}" title="Selesai pada kunjungan ini"><i class="ti ti-check"></i></button>
            <button class="btn btn-sm btn-outline-secondary" data-batal="${x.id}" title="Batalkan"><i class="ti ti-ban"></i></button>
            ${x.visit_dibuat === VISIT ? `<button class="btn btn-sm btn-outline-danger" data-hapus="${x.id}" title="Hapus"><i class="ti ti-trash"></i></button>` : ''}` : ''}</td></tr>`).join('')
          : '<tr><td colspan="7" class="kosong">Belum ada rencana perawatan.</td></tr>';
      }
      function isiTarif() {
        $id('rpTarif').innerHTML = '<option value="">— tanpa tarif (tulis nama tindakan) —</option>' + (D.tarif || []).map(t => `<option value="${t.id_tarif}" data-nama="${esc(t.tarif_name)}">${esc(t.tarif_name)} · ${rp(t.tarif_amount)}</option>`).join('');
        if ($.fn.select2) $('#rpTarif').select2({ width: '100%', placeholder: 'Pilih tarif' });
      }
      $('#rpTarif').on('change', function() { const o = this.selectedOptions[0]; if (o && o.dataset.nama) $id('rpTindakan').value = o.dataset.nama; });
      if (window.APP && APP.initDiagnosaSearch) APP.initDiagnosaSearch('#rpDiagnosa', false);
      $id('rpTambah').addEventListener('click', async () => {
        const sel = $id('rpDiagnosa'), diag = sel.value ? sel.selectedOptions[0].text.trim() : '';
        try {
          const j = await api({ aksi: 'rencana_tambah', no_gigi: $id('rpGigi').value || 0, permukaan: $id('rpPerm').value, id_tarif: $id('rpTarif').value, tindakan: $id('rpTindakan').value, diagnosa: diag });
          D.rencana = j.rencana; renderRencana(); toast(j.message);
          $id('rpPerm').value = ''; $id('rpTindakan').value = ''; $('#rpTarif').val('').trigger('change'); $('#rpDiagnosa').val(null).trigger('change');
        } catch (e) { Swal.fire('Gagal', e.message, 'error'); }
      });
      $id('rgRencana').addEventListener('click', async e => {
        const b = e.target.closest('[data-selesai],[data-batal],[data-hapus]'); if (!b || sibuk) return;
        const id = b.dataset.selesai || b.dataset.batal || b.dataset.hapus, x = D.rencana.find(r => String(r.id) === String(id));
        let data = { id };
        if (b.dataset.selesai) {
          data.aksi = 'rencana_selesai';
          if (+x.harga > 0) {
            const r = await Swal.fire({ icon: 'question', title: 'Tindakan selesai?', html: `<b>${esc(x.tindakan)}</b> ${+x.no_gigi ? 'gigi ' + x.no_gigi : ''}<br>Masukkan ke tagihan kunjungan ini (${rp(x.harga)})?`,
              showDenyButton: true, showCancelButton: true, confirmButtonText: 'Ya, tagihkan', denyButtonText: 'Selesai tanpa tagihan', cancelButtonText: 'Batal' });
            if (r.isDismissed) return;
            data.tagih = r.isConfirmed ? '1' : '0';
          } else data.tagih = '0';
        } else {
          const hapus = !!b.dataset.hapus;
          const r = await Swal.fire({ icon: 'warning', title: hapus ? 'Hapus rencana?' : 'Batalkan rencana?', text: x.tindakan, showCancelButton: true, confirmButtonText: hapus ? 'Hapus' : 'Batalkan rencana', cancelButtonText: 'Tidak' });
          if (!r.isConfirmed) return;
          data.aksi = hapus ? 'rencana_hapus' : 'rencana_batal';
        }
        sibuk = true;
        try { const j = await api(data); D.rencana = j.rencana; renderRencana(); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { sibuk = false; }
      });

      /* ---------- awal ---------- */
      async function muat(penuh = true) {
        const j = await api({ aksi: 'data' }, 'GET');
        D = j;
        if (penuh) {
          const grup = { permukaan: [], gigi: [] };
          Object.entries(D.kode).forEach(([k, [l, jn]]) => grup[jn].push(`<option value="${k}">${k} — ${esc(l)}</option>`));
          $id('rgKode').innerHTML = `<optgroup label="Per permukaan">${grup.permukaan.join('')}</optgroup><optgroup label="Seluruh gigi">${grup.gigi.join('')}</optgroup>`;
          $id('rgKode').value = 'car';
          $id('rgPerm').innerHTML = Object.entries(D.permukaan).map(([k, l]) => `<input type="checkbox" id="pm${k}" value="${k}"><label for="pm${k}" title="${esc(l)}">${k}</label>`).join('');
          $id('rgLegend').innerHTML = Object.entries(D.kode).filter(([k]) => ['car', 'amf', 'cof', 'gif', 'fis', 'rct', 'nvt', 'fmc', 'ipx', 'prd'].includes(k)).map(([k, [l, , w]]) => `<span><i style="background:${w}"></i>${k} ${esc(l)}</span>`).join('')
            + '<span><b class="text-danger">✕</b> rrx sisa akar</span><span><b class="text-secondary">✕</b> mis hilang</span><span><i style="background:#fff;border:2px solid #475569"></i>bingkai = kondisi seluruh gigi</span>';
          formPeriksa(); isiTarif(); aturPerm();
          if (D.kunjungan.batal) { $id('rgBatal').classList.remove('d-none'); document.querySelectorAll('.rg button, .rg input, .rg select, .rg textarea').forEach(x => x.disabled = true); }
        }
        gambar(); renderRencana();
      }
      muat().catch(e => Swal.fire('Gagal memuat RME Gigi', e.message, 'error'));
    })();
  </script>
  <?php endif; ?>
</body>

</html>
