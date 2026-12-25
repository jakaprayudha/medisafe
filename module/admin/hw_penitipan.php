<?php
/** Kandang & penitipan Klinik Hewan — API controller/master/hwPenitipanController.php, logika utility/hewan.php. Check-in dari RME Hewan. */
$title = 'Kandang & Penitipan';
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
    .kp .papan { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; }
    .kp .kd { border: 1px solid #e2e8f0; border-radius: 14px; padding: 10px 12px; background: #fff; font-size: .82rem; }
    .kp .kd.isi { border-color: #86efac; background: #f0fdf4; }
    .kp .kd.off { opacity: .55; }
    .kp .kd h6 { margin: 0; font-weight: 700; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid kp">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1">Kandang &amp; Penitipan</h4>
              <div class="text-muted small">Check-in hewan dilakukan dari RME Hewan pada kunjungannya. Saat check-out, tarif × jumlah malam masuk tagihan kunjungan check-in.</div>
            </div>
            <?php if ($aktif): ?><button class="btn btn-primary d-none" id="bTambah"><i class="ti ti-plus"></i> Tambah kandang</button><?php endif; ?>
          </div>
          <?php if (!$aktif): ?>
            <div class="alert alert-warning"><?= htmlspecialchars(LP_PESAN_HEWAN) ?></div>
          <?php else: ?>
          <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tP" type="button">Papan kandang</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tR" type="button" id="tabR">Riwayat</button></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="tP"><div class="card"><div class="card-body">
              <div class="small mb-2" id="ring"></div>
              <div class="papan" id="papan"><div class="text-muted">Memuat…</div></div>
            </div></div></div>
            <div class="tab-pane fade" id="tR"><div class="card"><div class="card-body">
              <div class="d-flex flex-wrap gap-2 align-items-center mb-3"><input type="month" class="form-control form-control-sm w-auto" id="bulan" aria-label="Bulan"><div class="ms-auto small" id="ringR"></div></div>
              <div class="table-responsive"><table class="table table-sm align-middle">
                <thead><tr><th>Masuk</th><th>Keluar</th><th>Hewan</th><th>Pemilik</th><th>Jenis · kandang</th><th class="text-end">Malam</th><th class="text-end">Ditagih</th><th>Status</th></tr></thead>
                <tbody id="tbR"></tbody>
              </table></div>
            </div></div></div>
          </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php if ($aktif): ?>
  <div class="modal fade" id="mK" tabindex="-1" aria-hidden="true"><div class="modal-dialog"><form class="modal-content" id="fK" autocomplete="off">
    <div class="modal-header"><h5 class="modal-title" id="kJudul">Tambah kandang</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body row g-2">
      <input type="hidden" name="id">
      <div class="col-7"><label class="form-label small mb-1">Nama kandang</label><input class="form-control" name="nama" maxlength="50" required placeholder="mis. K-01"></div>
      <div class="col-5"><label class="form-label small mb-1">Ukuran</label><select class="form-select" name="ukuran" id="kUk"></select></div>
      <div class="col-7"><label class="form-label small mb-1">Tarif per malam (Rp)</label><input type="number" class="form-control" name="tarif_malam" min="0" step="1000" required></div>
      <div class="col-5"><label class="form-label small mb-1">Status</label><select class="form-select" name="aktif"><option value="1">Aktif</option><option value="0">Nonaktif</option></select></div>
      <div class="col-12"><label class="form-label small mb-1">Keterangan</label><input class="form-control" name="keterangan" maxlength="255" placeholder="mis. Khusus kucing, ber-AC"></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary">Simpan</button></div>
  </form></div></div>
  <?php endif; ?>
  <?php require 'library.php'; ?>
  <?php if ($aktif): ?>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/hwPenitipanController.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + (+n || 0).toLocaleString('id-ID');
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
      const hariIni = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      const malam = m => Math.max(1, Math.round((new Date(hariIni() + 'T00:00:00') - new Date(String(m).slice(0, 10) + 'T00:00:00')) / 86400000));
      const toast = t => Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: t, showConfirmButton: false, timer: 2500 });
      const fK = $id('fK'), mK = new bootstrap.Modal($id('mK'));
      let D = [], OP = { ukuran: [], jenis: {} }, ADMIN = false;
      $id('bulan').value = hariIni().slice(0, 7);

      async function req(data) {
        const r = await fetch(API + (data ? '' : '?aksi=papan'), data ? { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' } : { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal.');
        D = j.data; if (j.opsi) { OP = j.opsi; ADMIN = j.admin; }
        render(); return j;
      }
      function render() {
        $id('bTambah').classList.toggle('d-none', !ADMIN);
        const aktif = D.filter(k => +k.aktif), isi = aktif.filter(k => k.id_inap);
        $id('ring').innerHTML = `<b>${isi.length}</b> dari ${aktif.length} kandang aktif terisi · perkiraan biaya berjalan <b>${rp(isi.reduce((s, k) => s + malam(k.masuk) * k.tarif_inap, 0))}</b>`;
        $id('papan').innerHTML = D.length ? D.map(k => `<div class="kd ${k.id_inap ? 'isi' : ''} ${+k.aktif ? '' : 'off'}">
          <div class="d-flex gap-1 align-items-start"><div class="flex-grow-1"><h6>${esc(k.nama)}</h6><div class="text-muted">${esc(k.ukuran)} · ${rp(k.tarif_malam)}/malam${+k.aktif ? '' : ' · nonaktif'}</div></div>
            ${ADMIN ? `<a href="javascript:;" data-ubah="${k.id}" title="Ubah kandang"><i class="ti ti-pencil"></i></a>${k.id_inap ? '' : ` <a href="javascript:;" class="text-danger" data-hapus="${k.id}" title="Hapus kandang"><i class="ti ti-trash"></i></a>`}` : ''}</div>
          ${k.id_inap ? `<hr class="my-2"><div><b>${esc(k.hewan)}</b> <span class="text-muted">${esc(k.spesies || '')} · RM ${esc(k.nomor_rm)}</span></div>
            <div>${esc(OP.jenis[k.jenis] || k.jenis)} · ${esc(k.pemilik || '-')} ${k.telepon ? '· ' + esc(k.telepon) : ''}</div>
            <div class="text-muted">Masuk ${tgl(k.masuk)}${k.rencana_keluar ? ' · rencana ' + tgl(k.rencana_keluar) : ''}</div>
            <div>${malam(k.masuk)} malam × ${rp(k.tarif_inap)} = <b>${rp(malam(k.masuk) * k.tarif_inap)}</b></div>
            ${k.catatan ? `<div class="text-muted small">${esc(k.catatan)}</div>` : ''}
            <div class="mt-2 d-flex gap-1"><button class="btn btn-sm btn-success" data-out="${k.id_inap}"><i class="ti ti-logout"></i> Check-out</button><button class="btn btn-sm btn-outline-danger" data-batal="${k.id_inap}">Batal</button></div>`
            : '<div class="text-muted mt-2">Kosong</div>'}</div>`).join('')
          : `<div class="text-muted">Belum ada kandang.${ADMIN ? ' Klik "Tambah kandang".' : ' Minta admin menambahkan kandang.'}</div>`;
      }
      function buka(k) {
        fK.reset(); fK.id.value = k ? k.id : 0;
        $id('kUk').innerHTML = OP.ukuran.map(u => `<option>${esc(u)}</option>`).join('');
        $id('kJudul').textContent = k ? 'Ubah kandang' : 'Tambah kandang';
        if (k) ['nama', 'ukuran', 'tarif_malam', 'keterangan', 'aktif'].forEach(x => fK[x].value = k[x] ?? '');
        else fK.ukuran.value = 'Sedang';
        mK.show();
      }
      $id('bTambah').addEventListener('click', () => buka(null));
      fK.addEventListener('submit', async e => {
        e.preventDefault();
        try { const j = await req(Object.assign({ aksi: 'simpan_kandang' }, Object.fromEntries(new FormData(fK)))); mK.hide(); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); }
      });
      $id('papan').addEventListener('click', async e => {
        const u = e.target.closest('[data-ubah]'), h = e.target.closest('[data-hapus]'), o = e.target.closest('[data-out]'), b = e.target.closest('[data-batal]');
        if (u) return buka(D.find(k => String(k.id) === u.dataset.ubah));
        try {
          if (h) {
            const k = D.find(x => String(x.id) === h.dataset.hapus);
            const r = await Swal.fire({ icon: 'warning', title: 'Hapus kandang?', text: k.nama, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
            if (r.isConfirmed) toast((await req({ aksi: 'hapus_kandang', id: k.id })).message);
          }
          if (o) {
            const k = D.find(x => String(x.id_inap) === o.dataset.out);
            const r = await Swal.fire({ title: 'Check-out ' + k.hewan, html: `<div class="text-start small">Masuk ${tgl(k.masuk)} · ${rp(k.tarif_inap)}/malam</div>
              <label class="form-label small mt-2 d-block text-start">Tanggal keluar</label><input type="date" id="swK" class="form-control" value="${hariIni()}" max="${hariIni()}" min="${String(k.masuk).slice(0, 10)}">
              <div class="form-check text-start mt-2"><input class="form-check-input" type="checkbox" id="swT" checked><label class="form-check-label" for="swT">Masukkan biaya ke tagihan kunjungan check-in</label></div>`,
              showCancelButton: true, confirmButtonText: 'Check-out', cancelButtonText: 'Batal', preConfirm: () => ({ k: document.getElementById('swK').value, t: document.getElementById('swT').checked ? '1' : '0' }) });
            if (r.isConfirmed) toast((await req({ aksi: 'checkout', id: k.id_inap, tanggal_keluar: r.value.k, tagih: r.value.t })).message);
          }
          if (b) {
            const r = await Swal.fire({ icon: 'warning', title: 'Batalkan check-in?', text: 'Kandang dikosongkan tanpa tagihan.', showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak' });
            if (r.isConfirmed) toast((await req({ aksi: 'batal', id: b.dataset.batal })).message);
          }
        } catch (err) { Swal.fire('Gagal', err.message, 'error'); }
      });

      async function riwayat() {
        const r = await fetch(`${API}?${new URLSearchParams({ aksi: 'riwayat', bulan: $id('bulan').value })}`, { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat riwayat.');
        const g = j.ringkasan;
        $id('ringR').innerHTML = `${g.jumlah} penitipan · ${g.malam} malam selesai · ditagih <b>${rp(g.ditagih)}</b>`;
        const st = { inap: '<span class="badge bg-success">inap</span>', selesai: '<span class="badge bg-secondary">selesai</span>', batal: '<span class="badge bg-danger-subtle text-danger">batal</span>' };
        $id('tbR').innerHTML = j.data.length ? j.data.map(i => `<tr class="${i.status === 'batal' ? 'text-muted' : ''}"><td class="small">${tgl(i.masuk)}</td><td class="small">${i.keluar ? tgl(i.keluar) : '-'}</td>
          <td>${esc(i.hewan || '-')}<div class="small text-muted">${esc(i.spesies || '')} · RM ${esc(i.nomor_rm || '')}</div></td><td>${esc(i.pemilik || '-')}</td>
          <td>${esc(OP.jenis[i.jenis] || i.jenis)} · ${esc(i.kandang || '')}</td><td class="text-end">${i.malam ?? '-'}</td>
          <td class="text-end">${i.status === 'selesai' ? (i.id_billing ? rp(i.malam * i.tarif_malam) : '<span class="small text-muted">tanpa tagihan</span>') : '-'}</td><td>${st[i.status] || esc(i.status)}</td></tr>`).join('')
          : '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada penitipan pada bulan ini.</td></tr>';
      }
      $id('tabR').addEventListener('shown.bs.tab', () => riwayat().catch(e => Swal.fire('Gagal', e.message, 'error')));
      $id('bulan').addEventListener('change', () => riwayat().catch(e => Swal.fire('Gagal', e.message, 'error')));
      req().catch(e => $id('papan').innerHTML = `<div class="text-danger">${esc(e.message)}</div>`);
    })();
  </script>
  <?php endif; ?>
</body>

</html>
