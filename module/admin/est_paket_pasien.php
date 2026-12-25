<?php
/** Paket pasien & rekap terapis Klinik Kecantikan — API controller/master/estPaketController.php. */
$title = 'Paket Pasien & Terapis';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$aktif = klinikKecantikan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>.st { font-size: .7rem; font-weight: 700; border-radius: 6px; padding: 2px 8px; } .st-aktif { background: #dcfce7; color: #166534; } .st-habis { background: #e2e8f0; color: #475569; } .st-kadaluarsa { background: #fef3c7; color: #92400e; } .st-batal { background: #fee2e2; color: #991b1b; }</style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <h4 class="fw-semibold mb-1">Paket Pasien &amp; Terapis</h4>
          <div class="text-muted small mb-3">Sisa sesi paket tiap pasien, dan rekap sesi/treatment per terapis per bulan sebagai dasar komisi.</div>
          <?php if (!$aktif): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_KECANTIKAN) ?></div>
          <?php else: ?>
          <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tPasien" type="button">Paket pasien</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tTerapis" type="button">Rekap terapis</button></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="tPasien"><div class="card"><div class="card-body">
              <div class="row g-2 mb-3">
                <div class="col-md-5"><input class="form-control" id="cari" placeholder="Cari nama pasien, no. RM, atau paket" maxlength="60"></div>
                <div class="col-md-3"><select class="form-select" id="status"><option value="">Semua status</option><option value="aktif">Aktif</option><option value="habis">Habis</option><option value="kadaluarsa">Kadaluarsa</option><option value="batal">Batal</option></select></div>
              </div>
              <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th>Pasien</th><th>Paket</th><th>Dibeli</th><th class="text-end">Harga</th><th class="text-end">Terpakai / sesi</th><th>Berlaku s/d</th><th>Terakhir dipakai</th><th>Status</th></tr></thead>
                <tbody id="tbP"><tr><td colspan="8" class="text-center text-muted">Memuat…</td></tr></tbody>
              </table></div>
              <div class="small text-muted">Maksimal 500 baris terbaru. Penjualan, pemakaian, dan pembatalan dilakukan di RME Estetika kunjungan pasien.</div>
            </div></div></div>
            <div class="tab-pane fade" id="tTerapis"><div class="card"><div class="card-body">
              <div class="row g-2 mb-3"><div class="col-md-3"><input type="month" class="form-control" id="bulan" value="<?= date('Y-m') ?>"></div></div>
              <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th>Terapis / dokter</th><th class="text-end">Sesi paket dikerjakan</th><th class="text-end">Nilai sesi (perkiraan)</th><th class="text-end">Catatan treatment</th></tr></thead>
                <tbody id="tbT"></tbody>
              </table></div>
              <div class="small text-muted">Nilai sesi = harga paket ÷ jumlah sesi, dijumlah untuk sesi yang dikerjakan terapis pada bulan itu. Kunjungan batal tidak dihitung.</div>
            </div></div></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php require 'library.php'; ?>
  <?php if ($aktif): ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/estPaketController.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + (+n || 0).toLocaleString('id-ID');
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
      async function get(q) {
        const r = await fetch(API + '?' + new URLSearchParams(q), { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat.');
        return j.data;
      }
      let t = null;
      async function muatP() {
        try {
          const L = await get({ aksi: 'pasien', cari: $id('cari').value, status: $id('status').value });
          $id('tbP').innerHTML = L.length ? L.map(p => `<tr><td><b>${esc(p.patient_name || p.id_patient)}</b><div class="small text-muted">${esc(p.nomor_rm || '')}</div></td>
            <td>${esc(p.nama)}</td><td>${tgl(p.tanggal_beli)}</td><td class="text-end">${rp(p.harga)}</td><td class="text-end">${p.jumlah_sesi - p.sisa_sesi} / ${p.jumlah_sesi}</td>
            <td>${p.kadaluarsa ? tgl(p.kadaluarsa) : 'Tanpa batas'}</td><td>${tgl(p.terakhir_dipakai)}</td><td><span class="st st-${p.tampil}">${p.tampil}</span></td></tr>`).join('')
            : '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada paket.</td></tr>';
        } catch (e) { $id('tbP').innerHTML = `<tr><td colspan="8" class="text-danger">${esc(e.message)}</td></tr>`; }
      }
      async function muatT() {
        try {
          const L = await get({ aksi: 'terapis', bulan: $id('bulan').value });
          const tot = L.reduce((a, r) => [a[0] + r.sesi_paket, a[1] + r.nilai_sesi, a[2] + r.treatment], [0, 0, 0]);
          $id('tbT').innerHTML = L.length ? L.map(r => `<tr><td>${esc(r.terapis)}</td><td class="text-end">${r.sesi_paket}</td><td class="text-end">${rp(r.nilai_sesi)}</td><td class="text-end">${r.treatment}</td></tr>`).join('')
            + `<tr class="fw-bold"><td>Jumlah</td><td class="text-end">${tot[0]}</td><td class="text-end">${rp(tot[1])}</td><td class="text-end">${tot[2]}</td></tr>`
            : '<tr><td colspan="4" class="text-center text-muted py-4">Belum ada sesi atau treatment pada bulan ini.</td></tr>';
        } catch (e) { $id('tbT').innerHTML = `<tr><td colspan="4" class="text-danger">${esc(e.message)}</td></tr>`; }
      }
      $id('cari').addEventListener('input', () => { clearTimeout(t); t = setTimeout(muatP, 300); });
      $id('status').addEventListener('change', muatP);
      $id('bulan').addEventListener('change', muatT);
      muatP(); muatT();
    })();
  </script>
  <?php endif; ?>
</body>

</html>
