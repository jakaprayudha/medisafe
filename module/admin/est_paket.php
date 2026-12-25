<?php
/** Master paket treatment Klinik Kecantikan — API controller/master/estPaketController.php, logika utility/kecantikan.php. */
$title = 'Paket Treatment';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$aktif = klinikKecantikan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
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
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1">Paket Treatment</h4>
              <div class="text-muted small">Paket berisi beberapa sesi (mis. Facial Acne 6x). Dijual dari RME Estetika: harga paket masuk tagihan kunjungan, lalu sesi dipakai di kunjungan berikutnya.</div>
            </div>
            <?php if ($aktif): ?><button class="btn btn-primary" id="bTambah"><i class="ti ti-plus"></i> Tambah paket</button><?php endif; ?>
          </div>
          <?php if (!$aktif): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_KECANTIKAN) ?></div>
          <?php else: ?>
          <div class="card"><div class="card-body">
            <div class="table-responsive">
              <table class="table table-sm align-middle">
                <thead><tr><th>Nama paket</th><th class="text-end">Sesi</th><th class="text-end">Harga</th><th class="text-end">Per sesi</th><th>Masa berlaku</th><th class="text-end">Paket aktif di pasien</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb"><tr><td colspan="8" class="text-center text-muted">Memuat…</td></tr></tbody>
              </table>
            </div>
          </div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php if ($aktif): ?>
  <div class="modal fade" id="mP" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="fP">
    <div class="modal-header"><h5 class="modal-title" id="mJudul">Tambah paket</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body row g-2">
      <input type="hidden" name="id">
      <div class="col-12"><label class="form-label small mb-1">Nama paket</label><input class="form-control" name="nama" maxlength="100" required placeholder="mis. Facial Acne 6x"></div>
      <div class="col-4"><label class="form-label small mb-1">Jumlah sesi</label><input type="number" class="form-control" name="jumlah_sesi" min="1" max="100" required></div>
      <div class="col-8"><label class="form-label small mb-1">Harga paket (Rp)</label><input type="number" class="form-control" name="harga" min="0" step="1000" required></div>
      <div class="col-6"><label class="form-label small mb-1">Masa berlaku (hari)</label><input type="number" class="form-control" name="masa_hari" min="0" max="3650" placeholder="0 = tanpa batas"></div>
      <div class="col-6"><label class="form-label small mb-1">Status</label><select class="form-select" name="aktif"><option value="1">Aktif (bisa dijual)</option><option value="0">Nonaktif</option></select></div>
      <div class="col-12"><label class="form-label small mb-1">Keterangan</label><input class="form-control" name="keterangan" maxlength="255"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" id="bSimpan">Simpan</button></div>
  </form></div></div>
  <?php endif; ?>
  <?php require 'library.php'; ?>
  <?php if ($aktif): ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/estPaketController.php';
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + (+n || 0).toLocaleString('id-ID');
      const f = document.getElementById('fP'), modal = new bootstrap.Modal(document.getElementById('mP'));
      let D = [];
      const render = () => document.getElementById('tb').innerHTML = D.length ? D.map(p => `<tr class="${+p.aktif ? '' : 'text-muted'}">
        <td class="fw-semibold">${esc(p.nama)}${p.keterangan ? '<div class="small text-muted fw-normal">' + esc(p.keterangan) + '</div>' : ''}</td>
        <td class="text-end">${p.jumlah_sesi}</td><td class="text-end">${rp(p.harga)}</td><td class="text-end small text-muted">${rp(Math.round(p.harga / p.jumlah_sesi))}</td>
        <td>${+p.masa_hari ? p.masa_hari + ' hari' : 'Tanpa batas'}</td><td class="text-end">${p.terjual}</td>
        <td>${+p.aktif ? '<span class="badge bg-success-subtle text-success">aktif</span>' : '<span class="badge bg-secondary-subtle text-secondary">nonaktif</span>'}</td>
        <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-primary" data-ubah="${p.id}"><i class="ti ti-pencil"></i></button> <button class="btn btn-sm btn-outline-danger" data-hapus="${p.id}"><i class="ti ti-trash"></i></button></td></tr>`).join('')
        : '<tr><td colspan="8" class="text-center text-muted py-4">Belum ada paket. Klik "Tambah paket".</td></tr>';
      async function req(opt) {
        const r = await fetch(API + (opt ? '' : '?aksi=paket'), opt ? { method: 'POST', body: new URLSearchParams(opt), credentials: 'same-origin' } : { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal.');
        D = j.data; render(); return j;
      }
      function buka(p) {
        f.reset(); f.id.value = p ? p.id : 0;
        document.getElementById('mJudul').textContent = p ? 'Ubah paket' : 'Tambah paket';
        if (p) ['nama', 'jumlah_sesi', 'harga', 'masa_hari', 'keterangan', 'aktif'].forEach(k => f[k].value = p[k] ?? '');
        modal.show();
      }
      document.getElementById('bTambah').addEventListener('click', () => buka(null));
      f.addEventListener('submit', async e => {
        e.preventDefault();
        const b = document.getElementById('bSimpan'); b.disabled = true;
        try { const j = await req(Object.assign({ aksi: 'simpan' }, Object.fromEntries(new FormData(f)))); modal.hide(); Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: j.message, showConfirmButton: false, timer: 2000 }); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { b.disabled = false; }
      });
      document.getElementById('tb').addEventListener('click', async e => {
        const u = e.target.closest('[data-ubah]'), h = e.target.closest('[data-hapus]');
        if (u) buka(D.find(p => String(p.id) === u.dataset.ubah));
        if (h) {
          const p = D.find(x => String(x.id) === h.dataset.hapus);
          const r = await Swal.fire({ icon: 'warning', title: 'Hapus paket?', text: p.nama, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
          if (r.isConfirmed) req({ aksi: 'hapus', id: p.id }).catch(err => Swal.fire('Gagal', err.message, 'error'));
        }
      });
      req().catch(e => document.getElementById('tb').innerHTML = `<tr><td colspan="8" class="text-danger">${esc(e.message)}</td></tr>`);
    })();
  </script>
  <?php endif; ?>
</body>

</html>
