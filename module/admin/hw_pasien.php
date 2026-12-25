<?php
/** Pemilik & hewan Klinik Hewan — API controller/master/hwPasienController.php, logika utility/hewan.php. Hewan baru = pasien baru (nomor RM). */
$title = 'Pemilik & Hewan';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$aktif = klinikHewan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .hp .own { border: 1px solid #e2e8f0; border-radius: 14px; padding: 12px 14px; margin-bottom: 10px; background: #fff; }
    .hp .own h6 { margin: 0; font-weight: 700; }
    .hp .pets { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 8px; margin-top: 10px; }
    .hp .pet { border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 12px; padding: 8px 10px; font-size: .8rem; }
    .hp .pet.mati { border-color: #cbd5e1; background: #f8fafc; color: #64748b; }
    .hp .pet b { font-size: .92rem; color: #0f172a; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid hp">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1">Pemilik &amp; Hewan</h4>
              <div class="text-muted small">Satu pemilik bisa punya banyak hewan. Tiap hewan mendapat nomor RM sendiri dan didaftarkan berobat lewat pendaftaran poliklinik biasa (cari nama hewan, nama/telepon pemilik, atau RM).</div>
            </div>
            <?php if ($aktif): ?><button class="btn btn-primary" id="bPemilik"><i class="ti ti-user-plus"></i> Tambah pemilik</button><?php endif; ?>
          </div>
          <?php if (!$aktif): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_HEWAN) ?></div>
          <?php else: ?>
          <div class="card"><div class="card-body">
            <div class="row g-2 mb-3"><div class="col-md-6"><input class="form-control" id="cari" placeholder="Cari nama / telepon pemilik, nama hewan, nomor RM, atau microchip" aria-label="Cari"></div></div>
            <div id="list"><div class="text-center text-muted py-4">Memuat…</div></div>
            <div class="small text-muted mt-2">Menampilkan maksimal 100 pemilik. Hewan yang sudah pernah berkunjung tidak bisa dihapus; ubah statusnya bila meninggal.</div>
          </div></div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php if ($aktif): ?>
  <div class="modal fade" id="mO" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="fO" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title" id="oJudul">Tambah pemilik</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body row g-2">
      <input type="hidden" name="id">
      <div class="col-12"><label class="form-label small mb-1">Nama pemilik</label><input class="form-control" name="nama" maxlength="100" required></div>
      <div class="col-6"><label class="form-label small mb-1">No. HP / WhatsApp</label><input class="form-control" name="telepon" maxlength="20" required inputmode="tel" placeholder="08…"></div>
      <div class="col-6"><label class="form-label small mb-1">NIK (opsional)</label><input class="form-control" name="nik" maxlength="16" inputmode="numeric"></div>
      <div class="col-12"><label class="form-label small mb-1">Alamat</label><input class="form-control" name="alamat" maxlength="255"></div>
      <div class="col-6"><label class="form-label small mb-1">Email (opsional)</label><input type="email" class="form-control" name="email" maxlength="100"></div>
      <div class="col-6"><label class="form-label small mb-1">Catatan</label><input class="form-control" name="catatan" maxlength="255"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form></div></div>
  <div class="modal fade" id="mH" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg"><form class="modal-content" id="fH" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title" id="hJudul">Tambah hewan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body row g-2">
      <input type="hidden" name="id_patient">
      <div class="col-md-4"><label class="form-label small mb-1">Nama hewan</label><input class="form-control" name="nama" maxlength="100" required></div>
      <div class="col-md-4"><label class="form-label small mb-1">Spesies</label><select class="form-select" name="spesies" id="hSp" required></select></div>
      <div class="col-md-4"><label class="form-label small mb-1">Ras</label><input class="form-control" name="ras" maxlength="100" placeholder="mis. Persia, Golden Retriever"></div>
      <div class="col-md-4"><label class="form-label small mb-1 d-block">Jenis kelamin</label>
        <div class="btn-group w-100" role="group"><input type="radio" class="btn-check" name="jk" id="hJ" value="J" required><label class="btn btn-outline-primary" for="hJ">Jantan</label>
        <input type="radio" class="btn-check" name="jk" id="hB" value="B"><label class="btn btn-outline-primary" for="hB">Betina</label></div></div>
      <div class="col-md-4"><label class="form-label small mb-1">Steril / kastrasi</label><select class="form-select" name="steril"><option value="">Tidak diketahui</option><option value="1">Sudah</option><option value="0">Belum</option></select></div>
      <div class="col-md-4"><label class="form-label small mb-1">Warna / corak</label><input class="form-control" name="warna" maxlength="50"></div>
      <div class="col-md-4"><label class="form-label small mb-1">Tanggal lahir</label><input type="date" class="form-control" name="tgl_lahir" id="hLahir"></div>
      <div class="col-md-4"><label class="form-label small mb-1">…atau perkiraan umur</label><div class="input-group"><input type="number" class="form-control" name="umur_tahun" min="0" max="60" placeholder="th"><input type="number" class="form-control" name="umur_bulan" min="0" max="11" placeholder="bl"></div></div>
      <div class="col-md-4"><label class="form-label small mb-1">No. microchip</label><input class="form-control" name="microchip" maxlength="30"></div>
      <div class="col-md-6"><label class="form-label small mb-1">Alergi</label><input class="form-control" name="alergi" maxlength="255" placeholder="mis. Penisilin"></div>
      <div class="col-md-6"><label class="form-label small mb-1">Tanda khusus</label><input class="form-control" name="tanda_khusus" maxlength="255"></div>
      <div class="col-md-6"><label class="form-label small mb-1">Pemilik</label><select class="form-select" name="id_pemilik" id="hOwn" required></select></div>
      <div class="col-md-3"><label class="form-label small mb-1">Status</label><select class="form-select" name="status" id="hSt"><option value="hidup">Hidup</option><option value="meninggal">Meninggal</option></select></div>
      <div class="col-md-3"><label class="form-label small mb-1">Tgl meninggal</label><input type="date" class="form-control" name="tgl_meninggal" id="hMati" disabled></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form></div></div>
  <?php endif; ?>
  <?php require 'library.php'; ?>
  <?php if ($aktif): ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/hwPasienController.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
      const toast = t => Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: t, showConfirmButton: false, timer: 2200 });
      const mO = new bootstrap.Modal($id('mO')), mH = new bootstrap.Modal($id('mH')), fO = $id('fO'), fH = $id('fH');
      let D = [], OP = { spesies: [] }, tCari = null;

      async function muat() {
        const r = await fetch(`${API}?${new URLSearchParams({ aksi: 'daftar', cari: $id('cari').value.trim() })}`, { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat data.');
        D = j.data; OP = j.opsi; render();
      }
      async function post(data) {
        const r = await fetch(API, { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal.');
        return j;
      }
      function render() {
        $id('list').innerHTML = D.length ? D.map(o => `<div class="own">
          <div class="d-flex flex-wrap align-items-start gap-2"><div class="flex-grow-1"><h6>${esc(o.nama)}</h6>
            <div class="small text-muted"><i class="ti ti-phone"></i> ${esc(o.telepon)}${o.alamat ? ' · ' + esc(o.alamat) : ''}${o.catatan ? ' · ' + esc(o.catatan) : ''}</div></div>
            <button class="btn btn-sm btn-success" data-tambah-hewan="${o.id}"><i class="ti ti-paw"></i> Tambah hewan</button>
            <button class="btn btn-sm btn-outline-primary" data-ubah-pemilik="${o.id}" title="Ubah pemilik"><i class="ti ti-pencil"></i></button>
            ${o.hewan.length ? '' : `<button class="btn btn-sm btn-outline-danger" data-hapus-pemilik="${o.id}" title="Hapus pemilik"><i class="ti ti-trash"></i></button>`}</div>
          <div class="pets">${o.hewan.length ? o.hewan.map(h => `<div class="pet ${h.status === 'meninggal' ? 'mati' : ''}">
            <div class="d-flex gap-1"><div class="flex-grow-1"><b>${esc(h.nama)}</b> <span class="text-muted">RM ${esc(h.nomor_rm)}</span></div>
              <a href="javascript:;" data-ubah-hewan="${esc(h.id_patient)}" title="Ubah hewan"><i class="ti ti-pencil"></i></a>
              ${+h.kunjungan ? '' : `<a href="javascript:;" class="text-danger" data-hapus-hewan="${esc(h.id_patient)}" title="Hapus hewan"><i class="ti ti-trash"></i></a>`}</div>
            <div>${esc([h.spesies, h.ras].filter(Boolean).join(' · '))} · ${h.jk === 'J' ? 'jantan' : 'betina'}${h.steril === null ? '' : +h.steril ? ', steril' : ''} · ${esc(h.umur)}</div>
            <div class="text-muted">${h.status === 'meninggal' ? 'Meninggal ' + tgl(h.tgl_meninggal) : (+h.kunjungan ? h.kunjungan + ' kunjungan · terakhir ' + tgl(h.terakhir) : 'belum pernah berkunjung')}</div>
            ${h.alergi ? `<div class="text-danger small"><i class="ti ti-alert-triangle"></i> ${esc(h.alergi)}</div>` : ''}</div>`).join('') : '<div class="small text-muted">Belum ada hewan.</div>'}</div></div>`).join('')
          : `<div class="text-center text-muted py-4">${$id('cari').value.trim() ? 'Tidak ditemukan.' : 'Belum ada pemilik. Klik "Tambah pemilik".'}</div>`;
      }
      const cariO = id => D.find(o => String(o.id) === String(id));
      const cariH = id => { for (const o of D) { const h = o.hewan.find(x => String(x.id_patient) === String(id)); if (h) return h; } return null; };
      function bukaPemilik(o) {
        fO.reset(); fO.id.value = o ? o.id : 0;
        $id('oJudul').textContent = o ? 'Ubah pemilik' : 'Tambah pemilik';
        if (o) ['nama', 'telepon', 'nik', 'alamat', 'email', 'catatan'].forEach(k => fO[k].value = o[k] ?? '');
        mO.show();
      }
      function bukaHewan(h, idPemilik) {
        fH.reset();
        $id('hSp').innerHTML = '<option value="">— pilih —</option>' + OP.spesies.map(s => `<option>${esc(s)}</option>`).join('');
        $id('hOwn').innerHTML = D.map(o => `<option value="${o.id}">${esc(o.nama)} · ${esc(o.telepon)}</option>`).join('');
        fH.id_patient.value = h ? h.id_patient : '';
        $id('hJudul').textContent = h ? 'Ubah hewan · RM ' + h.nomor_rm : 'Tambah hewan';
        $id('hOwn').value = h ? h.id_pemilik : idPemilik;
        if (h) {
          ['nama', 'spesies', 'ras', 'warna', 'microchip', 'tanda_khusus', 'alergi', 'status'].forEach(k => fH[k].value = h[k] ?? '');
          fH.steril.value = h.steril === null ? '' : String(h.steril);
          fH.tgl_lahir.value = String(h.patient_datebirth || '').slice(0, 10);
          fH.tgl_meninggal.value = h.tgl_meninggal || '';
          (h.jk === 'J' ? $id('hJ') : $id('hB')).checked = true;
        }
        $id('hMati').disabled = fH.status.value !== 'meninggal';
        mH.show();
      }
      $id('hSt').addEventListener('change', () => { $id('hMati').disabled = fH.status.value !== 'meninggal'; });
      $id('bPemilik').addEventListener('click', () => bukaPemilik(null));
      $id('cari').addEventListener('input', () => { clearTimeout(tCari); tCari = setTimeout(() => muat().catch(e => Swal.fire('Gagal', e.message, 'error')), 300); });
      fO.addEventListener('submit', async e => {
        e.preventDefault();
        try { const j = await post(Object.assign({ aksi: 'simpan_pemilik' }, Object.fromEntries(new FormData(fO)))); mO.hide(); toast(j.message); await muat(); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); }
      });
      fH.addEventListener('submit', async e => {
        e.preventDefault();
        try { const j = await post(Object.assign({ aksi: 'simpan_hewan' }, Object.fromEntries(new FormData(fH)))); mH.hide(); toast(j.message); await muat(); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); }
      });
      $id('list').addEventListener('click', async e => {
        const t = e.target.closest('[data-tambah-hewan],[data-ubah-pemilik],[data-hapus-pemilik],[data-ubah-hewan],[data-hapus-hewan]'); if (!t) return;
        const ds = t.dataset;
        if (ds.tambahHewan) return bukaHewan(null, ds.tambahHewan);
        if (ds.ubahPemilik) return bukaPemilik(cariO(ds.ubahPemilik));
        if (ds.ubahHewan) return bukaHewan(cariH(ds.ubahHewan));
        const hapusP = !!ds.hapusPemilik, nama = hapusP ? cariO(ds.hapusPemilik).nama : cariH(ds.hapusHewan).nama;
        const r = await Swal.fire({ icon: 'warning', title: hapusP ? 'Hapus pemilik?' : 'Hapus hewan?', text: nama, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
        if (!r.isConfirmed) return;
        try { const j = await post(hapusP ? { aksi: 'hapus_pemilik', id: ds.hapusPemilik } : { aksi: 'hapus_hewan', id_patient: ds.hapusHewan }); toast(j.message); await muat(); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); }
      });
      muat().catch(e => $id('list').innerHTML = `<div class="text-danger">${esc(e.message)}</div>`);
    })();
  </script>
  <?php endif; ?>
</body>

</html>
