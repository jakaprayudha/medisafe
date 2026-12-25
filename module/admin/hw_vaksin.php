<?php
/** Pengingat vaksin Klinik Hewan — API controller/master/hwPasienController.php?aksi=vaksin, logika utility/hewan.php (hwPengingatVaksin). */
$title = 'Pengingat Vaksin';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$aktif = klinikHewan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <div class="mb-3">
            <h4 class="fw-semibold mb-1">Pengingat Vaksin</h4>
            <div class="text-muted small">Hewan yang jadwal vaksin berikutnya sudah lewat (sampai 60 hari) atau segera tiba. Tombol WhatsApp membuka WhatsApp di perangkat Anda dengan pesan yang sudah terisi; pesan tidak dikirim otomatis.</div>
          </div>
          <?php if (!$aktif): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_HEWAN) ?></div>
          <?php else: ?>
          <div class="card"><div class="card-body">
            <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
              <label class="small text-muted" for="hari">Jatuh tempo s/d</label>
              <select class="form-select form-select-sm w-auto" id="hari"><option value="0">hari ini</option><option value="7">7 hari ke depan</option><option value="14" selected>14 hari ke depan</option><option value="30">30 hari ke depan</option><option value="60">60 hari ke depan</option></select>
              <div class="ms-auto small" id="ring"></div>
            </div>
            <div class="table-responsive">
              <table class="table table-sm align-middle">
                <thead><tr><th>Jadwal</th><th>Hewan</th><th>Vaksin</th><th>Vaksin terakhir</th><th>Pemilik</th><th></th></tr></thead>
                <tbody id="tb"><tr><td colspan="6" class="text-center text-muted">Memuat…</td></tr></tbody>
              </table>
            </div>
            <div class="small text-muted">Hewan yang sudah divaksin ulang (vaksin yang sama dicatat lagi) otomatis hilang dari daftar. Hewan berstatus meninggal tidak ditampilkan.</div>
          </div></div>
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
      const API = 'controller/master/hwPasienController.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) : '-';
      const wa = t => { const d = String(t || '').replace(/\D/g, ''); return d.startsWith('0') ? '62' + d.slice(1) : d.startsWith('62') ? d : '62' + d; };
      const ST = { terlambat: ['bg-danger', 'terlambat'], hari_ini: ['bg-warning text-dark', 'hari ini'], akan_datang: ['bg-info', 'segera'] };
      async function muat() {
        const r = await fetch(`${API}?${new URLSearchParams({ aksi: 'vaksin', hari: $id('hari').value })}`, { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat.');
        const n = k => j.data.filter(x => x.status === k).length;
        $id('ring').innerHTML = `<span class="badge bg-danger">${n('terlambat')} terlambat</span> <span class="badge bg-warning text-dark">${n('hari_ini')} hari ini</span> <span class="badge bg-info">${n('akan_datang')} segera</span>`;
        $id('tb').innerHTML = j.data.length ? j.data.map(v => {
          const pesan = `Halo ${v.pemilik}, kami dari ${j.klinik || 'klinik hewan'} mengingatkan jadwal vaksin ${v.vaksin} untuk ${v.hewan} pada ${tgl(v.berikutnya)}. Silakan datang atau balas pesan ini untuk membuat janji. Terima kasih.`;
          const s = ST[v.status];
          return `<tr><td class="text-nowrap">${tgl(v.berikutnya)} <span class="badge ${s[0]}">${s[1]}</span></td>
            <td><b>${esc(v.hewan)}</b><div class="small text-muted">${esc(v.spesies)} · RM ${esc(v.nomor_rm)}</div></td><td>${esc(v.vaksin)}</td><td class="small">${tgl(v.tanggal)}</td>
            <td>${esc(v.pemilik)}<div class="small text-muted">${esc(v.telepon)}</div></td>
            <td class="text-end"><a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="https://wa.me/${encodeURIComponent(wa(v.telepon))}?text=${encodeURIComponent(pesan)}"><i class="ti ti-brand-whatsapp"></i> WhatsApp</a></td></tr>`;
        }).join('') : '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada vaksin yang jatuh tempo pada rentang ini.</td></tr>';
      }
      $id('hari').addEventListener('change', () => muat().catch(e => Swal.fire('Gagal', e.message, 'error')));
      muat().catch(e => $id('tb').innerHTML = `<tr><td colspan="6" class="text-danger">${esc(e.message)}</td></tr>`);
    })();
  </script>
  <?php endif; ?>
</body>

</html>
