<?php
/** Produk & harga MediSafe (superadmin / administrator) — API controller/master/produkController.php, logika utility/produkHarga.php. */
$title = 'Produk & Harga';
require '../../controller/view.php';

if (!isset($_SESSION['uid_user']) || !in_array($_SESSION['roles'] ?? '', ['superadmin', 'administrator'], true)) {
  header('Location: ../../');
  exit;
}
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .pr-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px; }
    .pr-card { border: 1px solid #e5eaef; border-radius: 16px; background: #fff; padding: 16px; display: flex; flex-direction: column; }
    .pr-card.dev { background: #f8fafc; border-style: dashed; }
    .pr-ic { width: 44px; height: 44px; border-radius: 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; color: #fff; flex: none; }
    .pr-card h5 { margin: 0; font-weight: 700; color: #2a3547; }
    .pr-ket { font-size: .8rem; color: #64748b; margin: 8px 0 10px; }
    .pr-fk { font-size: .78rem; }
    .pr-harga { border-top: 1px dashed #e5eaef; padding-top: 10px; margin-top: auto; }
    .pr-pk { display: flex; align-items: center; gap: 8px; padding: 6px 0; border-bottom: 1px solid #f1f5f9; font-size: .85rem; }
    .pr-pk:last-child { border-bottom: 0; }
    .pr-pk .hg { font-weight: 700; color: #0f172a; white-space: nowrap; }
    .pr-pk.off { opacity: .5; }
    .pr-pk .ak a { color: #94a3b8; } .pr-pk .ak a:hover { color: #5d87ff; }
    .pr-buka { margin-bottom: 10px; }
    .pb-demo { border: 1px solid #c7d2fe; background: #eef2ff; border-radius: 12px; padding: 12px; }
    .pb-fk { display: flex; align-items: center; gap: 8px; padding: 8px 0; border-bottom: 1px solid #f1f5f9; font-size: .85rem; }
    .pb-fk:last-child { border-bottom: 0; }
    .pb-list { max-height: 45vh; overflow: auto; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require '../admin/sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require '../admin/navbar-master.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1">Produk &amp; Harga</h4>
              <div class="text-muted small">Daftar lini produk MediSafe, jumlah faskes pemakainya, dan paket harga. Harga di sini menjadi pilihan cepat saat membuat Tagihan Langganan; nilai kontrak tiap faskes tetap diatur di Data Faskes.
                Tombol <b>Buka aplikasi</b> membuka tampilan produk itu (faskes demo berisi pasien contoh, atau faskes nyata pemakainya) untuk mengecek RME dan menunya.</div>
            </div>
            <div class="small text-end" id="prRing"></div>
          </div>
          <div class="pr-grid" id="prGrid"><div class="text-muted">Memuat…</div></div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="prModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="prForm" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title" id="prJudul">Tambah paket harga</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body row g-2">
      <input type="hidden" name="id"><input type="hidden" name="lini">
      <div class="col-12"><div class="alert alert-light border py-2 mb-1 small" id="prProduk"></div></div>
      <div class="col-7"><label class="form-label small mb-1">Nama paket</label><input class="form-control" name="nama_paket" maxlength="60" required placeholder="mis. Standar, Premium, Implementasi"></div>
      <div class="col-5"><label class="form-label small mb-1">Periode</label><select class="form-select" name="periode" id="prPeriode"></select></div>
      <div class="col-7"><label class="form-label small mb-1">Harga (Rp)</label><input type="number" class="form-control" name="harga" min="0" max="9999999999" step="1" required>
        <div class="form-text" id="prSetara"></div></div>
      <div class="col-5"><label class="form-label small mb-1">Status</label><select class="form-select" name="aktif"><option value="1">Aktif (ditawarkan)</option><option value="0">Nonaktif</option></select></div>
      <div class="col-9"><label class="form-label small mb-1">Keterangan</label><input class="form-control" name="keterangan" maxlength="255" placeholder="mis. Maks. 3 user, termasuk pelatihan"></div>
      <div class="col-3"><label class="form-label small mb-1">Urutan</label><input type="number" class="form-control" name="urutan" min="-999" max="999" value="0"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" id="prSimpan">Simpan</button></div>
  </form></div></div>

  <div class="modal fade" id="pbModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg"><div class="modal-content">
    <div class="modal-header"><h5 class="modal-title" id="pbJudul">Buka aplikasi</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body">
      <div class="pb-demo mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2">
          <div class="flex-grow-1"><b>Faskes demo</b> <span class="badge bg-primary-subtle text-primary" id="pbStatus"></span>
            <div class="small text-muted">Faskes khusus uji coba (tidak ditagih, tidak terhubung BPJS / Satu Sehat). Berisi poli, dokter, jadwal, dan pasien contoh yang terdaftar hari ini, jadi RME produk ini bisa langsung dicoba dari menu Pemeriksaan.</div></div>
          <button class="btn btn-primary" id="pbDemo"><i class="ti ti-player-play"></i> Buka faskes demo</button>
        </div>
      </div>
      <div class="d-flex align-items-center gap-2 mb-1"><b class="flex-grow-1">Faskes yang memakai produk ini</b><input class="form-control form-control-sm" style="max-width:220px" id="pbCari" placeholder="Cari faskes…"></div>
      <div class="small text-muted mb-2">Masuk sebagai user faskes itu: data asli klinik, semua aksi tercatat atas nama Anda. Kembali lewat tombol di navbar.</div>
      <div class="pb-list" id="pbList"></div>
    </div>
  </div></div></div>

  <?php require '../admin/library.php'; ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/produkController.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + Math.round(+n || 0).toLocaleString('id-ID');
      const f = $id('prForm'), modal = new bootstrap.Modal($id('prModal'));
      let D = [], PER = {}, BOLEH = false, PB = null;

      async function req(data) {
        const r = await fetch(API + (data ? '' : '?aksi=daftar'), data ? { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' } : { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid (HTTP ' + r.status + ').' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal.');
        D = j.data; if (j.periode) PER = j.periode; if ('boleh_masuk' in j) BOLEH = !!j.boleh_masuk; render(); return j;
      }
      function render() {
        const tot = D.reduce((s, p) => s + p.faskes, 0), akt = D.reduce((s, p) => s + p.faskes_aktif, 0);
        $id('prRing').innerHTML = `<b>${D.filter(p => p.status === 'tersedia').length}</b> produk tersedia · <b>${tot}</b> faskes (${akt} aktif)`;
        $id('prGrid').innerHTML = D.map(p => `<div class="pr-card ${p.status === 'tersedia' ? '' : 'dev'}">
          <div class="d-flex gap-3 align-items-center">
            <span class="pr-ic" style="background:${esc(p.warna)}"><iconify-icon icon="${esc(p.ikon)}"></iconify-icon></span>
            <div class="flex-grow-1"><h5>${esc(p.nama)}</h5><div class="pr-fk text-muted"><code>${esc(p.lini)}</code> · ${p.status === 'tersedia' ? `<b>${p.faskes}</b> faskes (${p.faskes_aktif} aktif)` : '<span class="badge bg-secondary-subtle text-secondary">dalam pengembangan</span>'}</div></div>
          </div>
          <div class="pr-ket">${esc(p.ket)}</div>
          <div class="pr-buka">${p.bisa_buka
            ? `<button class="btn btn-sm w-100 text-white" style="background:${esc(p.warna)}" data-buka="${esc(p.lini)}" ${BOLEH ? '' : 'disabled title="Hanya superadmin"'}><i class="ti ti-external-link"></i> Buka aplikasi ${esc(p.nama)}</button>`
            : '<button class="btn btn-sm btn-light w-100" disabled><i class="ti ti-lock"></i> Aplikasi belum tersedia</button>'}</div>
          <div class="pr-harga">
            <div class="d-flex align-items-center mb-1"><span class="fw-semibold small flex-grow-1">Paket harga</span><button class="btn btn-sm btn-outline-primary" data-tambah="${esc(p.lini)}"><i class="ti ti-plus"></i> Paket</button></div>
            ${p.harga.length ? p.harga.map(h => `<div class="pr-pk ${+h.aktif ? '' : 'off'}">
              <div class="flex-grow-1"><b>${esc(h.nama_paket)}</b>${+h.aktif ? '' : ' <span class="badge bg-secondary-subtle text-secondary">nonaktif</span>'}${h.keterangan ? `<div class="small text-muted">${esc(h.keterangan)}</div>` : ''}</div>
              <div class="hg">${rp(h.harga)} <span class="small text-muted fw-normal">${esc(PER[h.periode] || h.periode)}</span></div>
              <div class="ak text-nowrap"><a href="javascript:;" data-ubah="${h.id}" title="Ubah harga"><i class="ti ti-pencil"></i></a> <a href="javascript:;" data-hapus="${h.id}" title="Hapus paket"><i class="ti ti-trash"></i></a></div></div>`).join('')
              : '<div class="small text-muted py-2">Belum ada harga. Klik "+ Paket".</div>'}
          </div></div>`).join('');
      }
      const cariH = id => { for (const p of D) { const h = p.harga.find(x => String(x.id) === String(id)); if (h) return [p, h]; } return [null, null]; };
      function setara() {
        const h = +f.harga.value || 0, per = f.periode.value;
        $id('prSetara').textContent = !h ? '' : per === 'bulan' ? `≈ ${rp(h * 12)} per tahun` : per === 'tahun' ? `≈ ${rp(h / 12)} per bulan` : 'Ditagihkan sekali (mis. implementasi / pelatihan)';
      }
      function buka(p, h) {
        f.reset();
        $id('prPeriode').innerHTML = Object.entries(PER).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('');
        f.id.value = h ? h.id : 0; f.lini.value = p.lini;
        $id('prJudul').textContent = h ? 'Ubah paket harga' : 'Tambah paket harga';
        $id('prProduk').innerHTML = `Produk: <b>${esc(p.nama)}</b>`;
        if (h) ['nama_paket', 'periode', 'keterangan', 'aktif', 'urutan'].forEach(k => f[k].value = h[k] ?? '');
        if (h) f.harga.value = Math.round(h.harga);
        setara(); modal.show();
      }
      f.harga.addEventListener('input', setara); f.periode.addEventListener('change', setara);
      f.addEventListener('submit', async e => {
        e.preventDefault();
        const b = $id('prSimpan'); b.disabled = true;
        try { const j = await req(Object.assign({ aksi: 'simpan' }, Object.fromEntries(new FormData(f)))); modal.hide(); Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: j.message, showConfirmButton: false, timer: 2000 }); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { b.disabled = false; }
      });
      const pbModal = new bootstrap.Modal($id('pbModal'));
      const PERAN = { admin: 'Admin', dokter: 'Dokter', perawat: 'Perawat', bidan: 'Bidan', receptionis: 'Pendaftaran', kasir: 'Kasir', farmasi: 'Farmasi', apoteker: 'Apoteker', lab: 'Lab' };
      async function pbPost(data, tombol) {
        tombol.disabled = true;
        try {
          const r = await fetch(API, { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' });
          const j = await r.json().catch(() => ({ message: 'Respon server tidak valid (HTTP ' + r.status + ').' }));
          if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal.');
          await Swal.fire({ icon: 'success', title: 'Membuka aplikasi…', text: j.message, timer: 1800, showConfirmButton: false });
          location.href = j.redirect || 'module/admin';
        } catch (err) { tombol.disabled = false; Swal.fire('Gagal', err.message, 'error'); }
      }
      function pbRender() {
        const q = $id('pbCari').value.trim().toLowerCase();
        const L = PB.faskes.filter(f => !q || f.nama.toLowerCase().includes(q) || String(f.id_customer) === q);
        $id('pbList').innerHTML = !PB.faskes.length ? '<div class="small text-muted py-2">Belum ada faskes yang memakai produk ini. Gunakan faskes demo.</div>'
          : !L.length ? '<div class="small text-muted py-2">Tidak ada yang cocok.</div>'
          : L.map(f => `<div class="pb-fk"><div class="flex-grow-1"><b>${esc(f.nama)}</b> <span class="text-muted">#${f.id_customer}</span>${+f.aktif ? '' : ' <span class="badge bg-warning-subtle text-warning">nonaktif</span>'}</div>
            ${f.user.length ? `<select class="form-select form-select-sm" style="max-width:260px" data-fk="${f.id_customer}">${f.user.map(u => `<option value="${esc(u.uid_user)}">${esc(PERAN[u.roles] || u.roles)} · ${esc(u.nama)}</option>`).join('')}</select>
              <button class="btn btn-sm btn-outline-primary text-nowrap" data-masuk="${f.id_customer}">Masuk</button>` : '<span class="small text-muted">Belum ada user aktif</span>'}</div>`).join('');
      }
      async function pbBuka(p) {
        $id('pbJudul').textContent = 'Buka aplikasi ' + p.nama;
        $id('pbStatus').textContent = p.demo ? 'sudah ada · #' + p.demo : 'dibuat saat pertama dibuka';
        $id('pbCari').value = '';
        $id('pbList').innerHTML = '<div class="text-muted small">Memuat…</div>';
        PB = { lini: p.lini, faskes: [] };
        pbModal.show();
        try {
          const r = await fetch(API + '?aksi=faskes&lini=' + encodeURIComponent(p.lini), { credentials: 'same-origin', cache: 'no-store' });
          const j = await r.json().catch(() => ({ message: 'Respon server tidak valid (HTTP ' + r.status + ').' }));
          if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat faskes.');
          PB.faskes = j.data; pbRender();
        } catch (err) { $id('pbList').innerHTML = `<div class="text-danger small">${esc(err.message)}</div>`; }
      }
      $id('pbCari').addEventListener('input', () => PB && pbRender());
      $id('pbDemo').addEventListener('click', e => pbPost({ aksi: 'demo', lini: PB.lini }, e.currentTarget));
      $id('pbList').addEventListener('click', e => {
        const b = e.target.closest('[data-masuk]'); if (!b) return;
        const sel = $id('pbList').querySelector(`select[data-fk="${b.dataset.masuk}"]`);
        pbPost({ aksi: 'masuk', lini: PB.lini, uid_user: sel.value }, b);
      });
      $id('prGrid').addEventListener('click', async e => {
        const bk = e.target.closest('[data-buka]');
        if (bk) return pbBuka(D.find(p => p.lini === bk.dataset.buka));
        const t = e.target.closest('[data-tambah]'), u = e.target.closest('[data-ubah]'), h = e.target.closest('[data-hapus]');
        if (t) return buka(D.find(p => p.lini === t.dataset.tambah), null);
        if (u) { const [p, x] = cariH(u.dataset.ubah); return buka(p, x); }
        if (h) {
          const [p, x] = cariH(h.dataset.hapus);
          const r = await Swal.fire({ icon: 'warning', title: 'Hapus paket harga?', html: `${esc(p.nama)} · <b>${esc(x.nama_paket)}</b> (${rp(x.harga)} ${esc(PER[x.periode])})<br><small class="text-muted">Tagihan yang sudah dibuat tidak berubah.</small>`, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
          if (r.isConfirmed) req({ aksi: 'hapus', id: x.id }).then(j => Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: j.message, showConfirmButton: false, timer: 2000 })).catch(err => Swal.fire('Gagal', err.message, 'error'));
        }
      });
      req().catch(e => $id('prGrid').innerHTML = `<div class="text-danger">${esc(e.message)}</div>`);
    })();
  </script>
</body>

</html>
