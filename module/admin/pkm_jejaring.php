<?php
/** Unit jejaring Puskesmas (Pustu, Posyandu, ...) — API controller/master/jejaringController.php, logika utility/puskesmas.php. */
$title = 'Unit Jejaring';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$pkm = puskesmas($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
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
              <h4 class="fw-semibold mb-1">Unit Jejaring Puskesmas</h4>
              <div class="text-muted small">Pustu, Posyandu, Polindes, Poskesdes, Pusling, Posbindu. Hubungkan unit ke satu poli pendaftaran: kunjungan yang didaftarkan ke poli itu dihitung sebagai kunjungan unit (mis. di Laporan LB1).</div>
            </div>
            <?php if ($pkm): ?><button class="btn btn-primary" id="bTambah"><i class="ti ti-plus"></i> Tambah unit</button><?php endif; ?>
          </div>
          <?php if (!$pkm): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_PUSKESMAS) ?></div>
          <?php else: ?>
          <div class="card"><div class="card-body">
            <div class="table-responsive">
              <table class="table table-sm align-middle">
                <thead><tr><th>Jenis</th><th>Nama unit</th><th>Desa / alamat</th><th>Penanggung jawab</th><th>Poli pendaftaran</th><th class="text-end">Kunjungan bulan ini</th><th>Status</th><th></th></tr></thead>
                <tbody id="tb"><tr><td colspan="8" class="text-center text-muted">Memuat…</td></tr></tbody>
              </table>
            </div>
            <div class="small text-muted">Poli pendaftaran ditambahkan di Master Data &gt; Poli (mis. "PUSTU DESA MEKAR"). Satu poli hanya untuk satu unit.</div>
          </div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if ($pkm): ?>
  <div class="modal fade" id="mUnit" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><form class="modal-content" id="fUnit">
      <div class="modal-header"><h5 class="modal-title" id="mJudul">Tambah unit</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body row g-2">
        <input type="hidden" name="id">
        <div class="col-5"><label class="form-label small mb-1">Jenis</label><select class="form-select" name="jenis" required></select></div>
        <div class="col-7"><label class="form-label small mb-1">Nama unit</label><input class="form-control" name="nama" maxlength="100" required placeholder="mis. Desa Mekar Jaya"></div>
        <div class="col-6"><label class="form-label small mb-1">Desa / kelurahan</label><input class="form-control" name="desa" maxlength="100"></div>
        <div class="col-6"><label class="form-label small mb-1">Telepon</label><input class="form-control" name="telepon" maxlength="20"></div>
        <div class="col-12"><label class="form-label small mb-1">Alamat</label><input class="form-control" name="alamat" maxlength="255"></div>
        <div class="col-12"><label class="form-label small mb-1">Penanggung jawab</label><input class="form-control" name="penanggung_jawab" maxlength="100" placeholder="mis. Bidan desa / kader"></div>
        <div class="col-8"><label class="form-label small mb-1">Poli pendaftaran</label><select class="form-select" name="poli"></select></div>
        <div class="col-4"><label class="form-label small mb-1">Status</label><select class="form-select" name="aktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" id="bSimpan">Simpan</button></div>
    </form></div>
  </div>
  <?php endif; ?>

  <?php require 'library.php'; ?>
  <?php if ($pkm): ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/jejaringController.php';
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const f = document.getElementById('fUnit');
      const modal = new bootstrap.Modal(document.getElementById('mUnit'));
      let D = { data: [], poli: [], jenis: [] };
      function render() {
        document.getElementById('tb').innerHTML = D.data.length ? D.data.map(u => `<tr class="${+u.aktif ? '' : 'text-muted'}">
          <td><span class="badge bg-primary-subtle text-primary">${esc(u.jenis)}</span></td>
          <td class="fw-semibold">${esc(u.nama)}</td>
          <td>${esc(u.desa || '-')}${u.alamat ? '<div class="small text-muted">' + esc(u.alamat) + '</div>' : ''}</td>
          <td>${esc(u.penanggung_jawab || '-')}${u.telepon ? '<div class="small text-muted">' + esc(u.telepon) + '</div>' : ''}</td>
          <td>${u.poli ? esc(u.poli) : '<span class="text-warning small">belum dihubungkan</span>'}</td>
          <td class="text-end">${u.poli ? (+u.kunjungan_bulan_ini).toLocaleString('id-ID') : '-'}</td>
          <td>${+u.aktif ? '<span class="badge bg-success-subtle text-success">aktif</span>' : '<span class="badge bg-secondary-subtle text-secondary">nonaktif</span>'}</td>
          <td class="text-nowrap text-end"><button class="btn btn-sm btn-outline-primary" data-ubah="${u.id}"><i class="ti ti-pencil"></i></button>
            <button class="btn btn-sm btn-outline-danger" data-hapus="${u.id}"><i class="ti ti-trash"></i></button></td></tr>`).join('')
          : '<tr><td colspan="8" class="text-center text-muted py-4">Belum ada unit jejaring. Klik "Tambah unit".</td></tr>';
      }
      async function muat() {
        const r = await fetch(API, { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json();
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat.');
        D = j;
        f.jenis.innerHTML = j.jenis.map(x => `<option>${esc(x)}</option>`).join('');
        render();
      }
      function buka(u) {
        f.reset();
        const pakai = new Set(D.data.filter(x => x.poli && (!u || x.id !== u.id)).map(x => x.poli));
        f.poli.innerHTML = '<option value="">— belum dihubungkan —</option>' + D.poli.map(p => `<option value="${esc(p)}"${pakai.has(p) ? ' disabled' : ''}>${esc(p)}${pakai.has(p) ? ' (dipakai unit lain)' : ''}</option>`).join('');
        document.getElementById('mJudul').textContent = u ? 'Ubah unit' : 'Tambah unit';
        f.id.value = u ? u.id : 0;
        if (u) ['jenis', 'nama', 'desa', 'alamat', 'penanggung_jawab', 'telepon', 'poli', 'aktif'].forEach(k => f[k].value = u[k] ?? '');
        modal.show();
      }
      async function kirim(data) {
        const r = await fetch(API, { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal menyimpan.');
        D.data = j.data; render();
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: j.message, showConfirmButton: false, timer: 2000 });
      }
      document.getElementById('bTambah').addEventListener('click', () => buka(null));
      f.addEventListener('submit', async e => {
        e.preventDefault();
        const b = document.getElementById('bSimpan'); b.disabled = true;
        try { await kirim(Object.assign({ aksi: 'simpan' }, Object.fromEntries(new FormData(f)))); modal.hide(); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { b.disabled = false; }
      });
      document.getElementById('tb').addEventListener('click', async e => {
        const u = e.target.closest('[data-ubah]'), h = e.target.closest('[data-hapus]');
        if (u) buka(D.data.find(x => String(x.id) === u.dataset.ubah));
        if (h) {
          const x = D.data.find(y => String(y.id) === h.dataset.hapus);
          const r = await Swal.fire({ icon: 'warning', title: 'Hapus unit?', html: `<b>${esc(x.jenis)} ${esc(x.nama)}</b><br><small>Data kunjungan poli ${esc(x.poli || '-')} tidak ikut terhapus.</small>`, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
          if (r.isConfirmed) kirim({ aksi: 'hapus', id: x.id }).catch(err => Swal.fire('Gagal', err.message, 'error'));
        }
      });
      muat().catch(e => { document.getElementById('tb').innerHTML = `<tr><td colspan="8" class="text-danger">${esc(e.message)}</td></tr>`; });
    })();
  </script>
  <?php endif; ?>
</body>

</html>
