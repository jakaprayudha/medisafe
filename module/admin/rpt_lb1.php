<?php
/** Laporan LB1 Puskesmas — API controller/report/lb1Controller.php, logika utility/puskesmas.php. */
$title = 'Laporan LB1';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$pkm = puskesmas($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .lb .kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: 10px; margin-bottom: 14px; }
    .lb .kpi div { border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px; background: #fff; }
    .lb .kpi b { display: block; font-size: 1.35rem; color: #0f172a; }
    .lb .kpi span { font-size: .75rem; color: #64748b; }
    .lb .tbl { overflow: auto; max-height: 70vh; border: 1px solid #e2e8f0; border-radius: 10px; }
    .lb table { border-collapse: separate; border-spacing: 0; font-size: .78rem; width: max-content; min-width: 100%; }
    .lb th, .lb td { border-right: 1px solid #eef2f6; border-bottom: 1px solid #eef2f6; padding: 5px 6px; text-align: center; white-space: nowrap; }
    .lb thead th { position: sticky; background: #f8fafc; color: #334155; font-weight: 700; z-index: 2; }
    .lb thead tr:nth-child(1) th { top: 0; } .lb thead tr:nth-child(2) th { top: 28px; } .lb thead tr:nth-child(3) th { top: 56px; }
    .lb td.kd, .lb th.kd { position: sticky; left: 0; background: #fff; z-index: 1; font-family: SFMono-Regular, Menlo, monospace; text-align: left; }
    .lb thead th.kd { z-index: 3; background: #f8fafc; }
    .lb td.nm { text-align: left; white-space: normal; min-width: 220px; max-width: 320px; }
    .lb td.nol { color: #cbd5e1; }
    .lb td.b { font-weight: 700; background: #f8fafc; }
    .lb tr.jml td { font-weight: 800; background: #eef2ff; position: sticky; bottom: 0; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid lb">
          <div class="mb-3">
            <h4 class="fw-semibold mb-1">Laporan LB1 — Data Kesakitan</h4>
            <div class="text-muted small">Kasus baru per kode ICD-10 menurut golongan umur &amp; jenis kelamin, ditambah kasus baru &amp; lama. Kasus baru = pertama kali pasien didiagnosis penyakit itu (kategori ICD 3 karakter) pada tahun berjalan.</div>
          </div>
          <?php if (!$pkm): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_PUSKESMAS) ?></div>
          <?php else: ?>
          <div class="card"><div class="card-body">
            <div class="row g-2 align-items-end mb-3">
              <div class="col-6 col-md-2"><label class="form-label small mb-1" for="fBulan">Bulan</label><input type="month" class="form-control" id="fBulan" value="<?= date('Y-m') ?>"></div>
              <div class="col-6 col-md-3"><label class="form-label small mb-1" for="fUnit">Unit</label><select class="form-select" id="fUnit"><option value="">Semua (induk + jejaring)</option><option value="induk">Puskesmas induk saja</option></select></div>
              <div class="col-6 col-md-2"><label class="form-label small mb-1" for="fJenis">Diagnosis</label><select class="form-select" id="fJenis"><option value="semua">Utama + sekunder</option><option value="utama">Utama saja</option></select></div>
              <div class="col-6 col-md-2"><label class="form-label small mb-1" for="fKel">Baris</label><select class="form-select" id="fKel"><option value="kode">Per kode ICD-10</option><option value="kategori">Per kategori (3 karakter)</option></select></div>
              <div class="col-12 col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-fill" id="bTampil"><i class="ti ti-search"></i> Tampilkan</button>
                <button class="btn btn-outline-success" id="bExcel" title="Unduh Excel"><i class="ti ti-file-spreadsheet"></i></button>
                <button class="btn btn-outline-dark" id="bCetak" title="Cetak"><i class="ti ti-printer"></i></button>
              </div>
            </div>
            <div class="kpi" id="kpi"></div>
            <div class="alert alert-warning small d-none" id="peringatan"></div>
            <div class="tbl"><table id="tabel"><tbody><tr><td class="text-muted p-4">Memuat…</td></tr></tbody></table></div>
            <div class="small text-muted mt-2" id="ket"></div>
          </div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php require 'library.php'; ?>
  <?php if ($pkm): ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/report/lb1Controller.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const q = extra => new URLSearchParams(Object.assign({ bulan: $id('fBulan').value, unit: $id('fUnit').value, jenis: $id('fJenis').value, kelompok: $id('fKel').value }, extra)).toString();
      const sel = v => v ? `<td>${v}</td>` : '<td class="nol">·</td>';
      let unitSiap = false;
      async function muat() {
        $id('tabel').innerHTML = '<tbody><tr><td class="text-muted p-4">Memuat…</td></tr></tbody>';
        let j;
        try {
          const r = await fetch(API + '?' + q({ format: 'json' }), { credentials: 'same-origin', cache: 'no-store' });
          j = await r.json();
          if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat laporan.');
        } catch (e) {
          $id('tabel').innerHTML = `<tbody><tr><td class="text-danger p-4">${esc(e.message)}</td></tr></tbody>`;
          $id('kpi').innerHTML = ''; return;
        }
        if (!unitSiap) {
          const cur = $id('fUnit').value;
          j.unit.forEach(u => $id('fUnit').insertAdjacentHTML('beforeend', `<option value="${u.id}">${esc(u.nama)}${u.poli ? '' : ' (belum ada poli)'}${u.aktif ? '' : ' — nonaktif'}</option>`));
          $id('fUnit').value = cur; unitSiap = true;
        }
        const r = j.ringkasan;
        $id('kpi').innerHTML = [['Kunjungan berdiagnosis', r.kunjungan], ['Pasien', r.pasien], ['Penyakit (baris)', j.baris.length], ['Kasus baru', r.baru], ['Kasus lama', r.lama]]
          .map(([l, v]) => `<div><b>${(+v).toLocaleString('id-ID')}</b><span>${l}</span></div>`).join('');
        const w = [];
        if (r.tanpa_umur) w.push(`${r.tanpa_umur} kunjungan tanpa tanggal lahir pasien (tidak masuk kolom umur)`);
        if (r.tanpa_jk) w.push(`${r.tanpa_jk} kunjungan tanpa jenis kelamin (tidak masuk kolom L/P)`);
        $id('peringatan').classList.toggle('d-none', !w.length);
        $id('peringatan').innerHTML = w.length ? '<i class="ti ti-alert-triangle"></i> Data pasien belum lengkap: ' + w.join('; ') + '. Lengkapi di Data Pasien agar LB1 akurat.' : '';
        const U = j.umur;
        let h = `<thead><tr><th class="kd" rowspan="3">Kode</th><th rowspan="3">Nama penyakit</th><th colspan="${U.length * 2}">Kasus baru menurut golongan umur</th><th colspan="3" rowspan="2">Kasus baru</th><th colspan="3" rowspan="2">Kasus lama</th><th rowspan="3">Total</th></tr>
          <tr>${U.map(u => `<th colspan="2">${esc(u)}</th>`).join('')}</tr>
          <tr>${U.map(() => '<th>L</th><th>P</th>').join('')}<th>L</th><th>P</th><th>Jml</th><th>L</th><th>P</th><th>Jml</th></tr></thead><tbody>`;
        const isi = b => b.umur.map(u => sel(u.L) + sel(u.P)).join('') + sel(b.baru.L) + sel(b.baru.P) + `<td class="b">${b.baru.L + b.baru.P + b.baru.X}</td>`
          + sel(b.lama.L) + sel(b.lama.P) + `<td class="b">${b.lama.L + b.lama.P + b.lama.X}</td><td class="b">${b.jumlah}</td>`;
        h += j.baris.length ? j.baris.map(b => `<tr><td class="kd">${esc(b.kode)}</td><td class="nm">${b.nama ? esc(b.nama) : '<i class="text-muted">nama tidak ditemukan</i>'}</td>${isi(b)}</tr>`).join('')
          : `<tr><td colspan="${3 + U.length * 2 + 7}" class="text-muted p-4">Tidak ada kunjungan berdiagnosis pada ${esc(j.periode)}.</td></tr>`;
        const t = j.total;
        h += `<tr class="jml"><td class="kd">JUMLAH</td><td></td>${t.umur.map(u => `<td>${u.L}</td><td>${u.P}</td>`).join('')}<td>${t.baru.L}</td><td>${t.baru.P}</td><td>${t.baru.L + t.baru.P + t.baru.X}</td><td>${t.lama.L}</td><td>${t.lama.P}</td><td>${t.lama.L + t.lama.P + t.lama.X}</td><td>${t.jumlah}</td></tr></tbody>`;
        $id('tabel').innerHTML = h;
        $id('ket').textContent = `${j.periode} · ${j.keterangan}. Kunjungan batal tidak dihitung.`;
      }
      $id('bTampil').addEventListener('click', muat);
      ['fBulan', 'fUnit', 'fJenis', 'fKel'].forEach(i => $id(i).addEventListener('change', muat));
      $id('bExcel').addEventListener('click', () => { location.href = API + '?' + q({ format: 'excel' }); });
      $id('bCetak').addEventListener('click', () => window.open(API + '?' + q({ format: 'print' }), '_blank', 'noopener'));
      muat();
    })();
  </script>
  <?php endif; ?>
</body>

</html>
