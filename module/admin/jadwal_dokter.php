<?php
/**
 * Jadwal praktik dokter untuk klinik umum / non-BPJS. Data: controller/master/dokterJadwalController.php.
 * Klinik rekanan BPJS mengatur jadwal di module/admin/setting_bpjs.
 */
$title = 'Jadwal Dokter';
require '../../controller/view.php';
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .jd-card { border: 1px solid #e5eaef; border-radius: 14px; background: #fff; }
    .jd-tabel { min-width: 980px; table-layout: fixed; }
    .jd-tabel th { font-size: .8rem; color: #5a6a85; background: #f6f9fc; text-align: center; }
    .jd-tabel th.kini { color: #fff; background: #5d87ff; }
    .jd-tabel td { vertical-align: top; padding: 8px; }
    .jd-tabel .kol-dokter { width: 230px; text-align: left; overflow-wrap: anywhere; }
    .jd-slot { display: block; width: 100%; border: 1px solid #c9d7ff; background: #ecf2ff; color: #2a3547; border-radius: 8px; padding: 5px 6px; margin-bottom: 5px; font-size: .78rem; font-weight: 600; line-height: 1.25; text-align: center; }
    .jd-slot:hover, .jd-slot:focus-visible { border-color: #5d87ff; }
    .jd-slot.off { background: #f5f5f5; border: 1px dashed #c3cad4; color: #7c8fac; }
    .jd-slot.salah { background: #fdede8; border-color: #fa896b; }
    .jd-slot small { display: block; font-weight: 500; font-size: .68rem; }
    .jd-plus { width: 100%; border: 1px dashed transparent; background: transparent; color: #a3b1c6; border-radius: 8px; font-size: .75rem; padding: 3px; }
    .jd-plus:hover, .jd-plus:focus-visible { border-color: #5d87ff; color: #5d87ff; }
    .jd-hapus { border: 0; background: transparent; color: #dc3545; font-size: .75rem; padding: 4px 0 0; }
    .jd-hapus:hover, .jd-hapus:focus-visible { text-decoration: underline; }
    .jd-kosong { padding: 40px 16px; text-align: center; color: #7c8fac; }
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
          <?php if ($layananBpjs ?? true): ?>
            <div class="jd-card jd-kosong">
              <h5 class="fw-semibold">Jadwal diatur di Integrasi BPJS</h5>
              <p class="mb-3">Klinik ini rekanan BPJS, jadi jadwal praktik dokter mengikuti data BPJS.</p>
              <a class="btn btn-primary" href="module/admin/setting_bpjs">Buka Integrasi BPJS</a>
            </div>
          <?php else: ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
              <div>
                <h4 class="fw-semibold mb-1">Jadwal Dokter</h4>
                <div class="text-muted small">Dokter muncul di pendaftaran dan kiosk sesuai hari, jam, dan poli di sini.</div>
              </div>
              <div class="d-flex flex-wrap gap-2">
                <input type="search" id="jdCari" class="form-control" style="width:220px" placeholder="Cari dokter atau poli" aria-label="Cari dokter atau poli">
                <button class="btn btn-primary" id="jdTambah"><i class="fas fa-plus me-1"></i> Tambah Jadwal</button>
              </div>
            </div>
            <div class="jd-card">
              <div class="table-responsive">
                <table class="table jd-tabel mb-0">
                  <thead><tr id="jdKepala"></tr></thead>
                  <tbody id="jdIsi"><tr><td class="jd-kosong">Memuat jadwal…</td></tr></tbody>
                </table>
              </div>
            </div>
            <div class="small text-muted mt-2">Klik jam untuk mengubah, menonaktifkan, atau menghapus satu jadwal. "Hapus semua" di bawah nama dokter menghapus seluruh jadwal di baris itu. Dokter tanpa jadwal aktif di hari kunjungan tidak muncul di pendaftaran.</div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <?php if (!($layananBpjs ?? true)): ?>
    <div class="modal fade" id="jdModal" tabindex="-1" aria-labelledby="jdJudul">
      <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" id="jdForm" novalidate>
          <div class="modal-header">
            <h5 class="modal-title" id="jdJudul">Tambah jadwal</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
          </div>
          <div class="modal-body">
            <div class="mb-3">
              <label class="form-label" for="jdDokter">Dokter dan poli</label>
              <select class="form-select" id="jdDokter"></select>
            </div>
            <fieldset class="mb-3">
              <legend class="form-label fs-3 mb-2" id="jdHariLabel">Hari praktik</legend>
              <div class="d-flex flex-wrap gap-2" id="jdHari"></div>
            </fieldset>
            <div class="row g-3">
              <div class="col-6"><label class="form-label" for="jdMulai">Jam mulai</label><input type="time" class="form-control" id="jdMulai"></div>
              <div class="col-6"><label class="form-label" for="jdSelesai">Jam selesai</label><input type="time" class="form-control" id="jdSelesai"></div>
            </div>
            <div class="alert alert-danger small py-2 mt-3 mb-0 d-none" id="jdSalah" role="alert"></div>
          </div>
          <div class="modal-footer">
            <div class="me-auto d-none" id="jdAksi">
              <button type="button" class="btn btn-light text-danger" id="jdHapus">Hapus</button>
              <button type="button" class="btn btn-light" id="jdStatus"></button>
            </div>
            <button type="submit" class="btn btn-primary" id="jdSimpan">Simpan</button>
          </div>
        </form>
      </div>
    </div>
  <?php endif; ?>

  <?php require 'library.php'; ?>
  <?php if (!($layananBpjs ?? true)): ?>
    <script>
      (function() {
        const API = 'controller/master/dokterJadwalController';
        const HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
        const KINI = HARI[(new Date().getDay() + 6) % 7];
        const $id = x => document.getElementById(x);
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const modal = new bootstrap.Modal($id('jdModal'));
        const toast = t => Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: t, showConfirmButton: false, timer: 2200 });
        const aktif = d => String(d.status) !== '0';
        let dokter = [], jadwal = [], buka = null;

        async function api(data) {
          try {
            const r = await fetch(API, data ? { method: 'POST', body: data } : {});
            return await r.json();
          } catch (e) {
            return { success: false, message: 'Server tidak merespons. Periksa koneksi lalu coba lagi.' };
          }
        }
        async function muat() {
          const r = await api();
          if (!r.success) {
            $id('jdIsi').innerHTML = `<tr><td colspan="8" class="jd-kosong">${esc(r.message)}</td></tr>`;
            return;
          }
          dokter = r.dokter;
          jadwal = r.jadwal;
          gambar();
        }

        const milik = (j, d) => d.kode && String(j.kode) === String(d.kode) && String(j.poli) === String(d.poli);
        const slot = (j, salah) => `<button type="button" class="jd-slot ${j.aktif ? '' : 'off'} ${salah ? 'salah' : ''}" data-id="${j.id}">${esc(j.mulai)}–${esc(j.selesai)}${j.aktif ? '' : '<small>nonaktif</small>'}</button>`;

        const hapusBaris = (list, nama, poli) => list.length ? `<div><button type="button" class="jd-hapus" data-ids="${list.map(j => j.id).join(',')}" data-nama="${esc(nama)}" data-poli="${esc(poli)}"><i class="fas fa-trash me-1"></i>Hapus semua (${list.length})</button></div>` : '';

        function gambar() {
          $id('jdKepala').innerHTML = '<th class="kol-dokter">Dokter</th>' + HARI.map(h => `<th class="${h === KINI ? 'kini' : ''}">${h}</th>`).join('');
          const cari = $id('jdCari').value.trim().toLowerCase();
          const cocok = t => !cari || t.toLowerCase().includes(cari);
          // dokter nonaktif hanya ditampilkan bila masih punya jadwal
          const tampil = dokter.filter(d => (aktif(d) || jadwal.some(j => milik(j, d))) && cocok(`${d.nama} ${d.nmPoli || ''}`));
          let html = tampil.map(d => {
            const punya = jadwal.filter(j => milik(j, d));
            return `<tr><td class="kol-dokter"><div class="fw-semibold">${esc(d.nama)}</div><div class="small text-muted">${esc(d.nmPoli || d.poli || 'Belum ada poli')}</div>
              ${aktif(d) ? '' : '<div class="small text-danger">Dokter nonaktif. Nonaktifkan juga jadwalnya bila tidak praktik</div>'}
              ${d.antrean ? '' : `<a class="small text-warning-emphasis" href="module/admin/doctor_details?no=${encodeURIComponent(d.doctor_number || '')}">Kode antrean belum diisi</a>`}${hapusBaris(punya, d.nama, d.nmPoli || d.poli || 'Belum ada poli')}</td>` +
              HARI.map(h => `<td>${punya.filter(j => j.hari === h).map(j => slot(j)).join('')}${aktif(d) ? `<button type="button" class="jd-plus" data-dokter="${d.id_doctor}" data-hari="${h}" aria-label="Tambah jadwal ${esc(d.nama)} hari ${h}"><i class="fas fa-plus"></i></button>` : ''}</td>`).join('') + '</tr>';
          }).join('');
          // sisa jadwal yang poli / dokternya sudah berubah di master: tidak terbaca pendaftaran
          const yatim = {};
          jadwal.filter(j => !dokter.some(d => milik(j, d))).forEach(j => (yatim[j.kode + '|' + j.poli] ??= []).push(j));
          Object.values(yatim).forEach(list => {
            const j0 = list[0], d = dokter.find(x => String(x.kode) === String(j0.kode));
            const nama = d ? d.nama : 'Kode ' + j0.kode;
            if (!cocok(`${nama} ${j0.nmPoli || ''}`)) return;
            html += `<tr><td class="kol-dokter"><div class="fw-semibold">${esc(nama)}</div><div class="small text-muted">${esc(j0.nmPoli || j0.poli || 'Tanpa poli')}</div>
              <div class="small text-danger">${d ? 'Dokter tidak terdaftar di poli ini' : 'Dokter tidak ada di master'}, jadwal tidak tampil di pendaftaran</div>${hapusBaris(list, nama, j0.nmPoli || j0.poli || 'Tanpa poli')}</td>` +
              HARI.map(h => `<td>${list.filter(j => j.hari === h).map(j => slot(j, true)).join('')}</td>`).join('') + '</tr>';
          });
          $id('jdIsi').innerHTML = html || `<tr><td colspan="8" class="jd-kosong">${dokter.length ? 'Tidak ada dokter yang cocok.' : 'Belum ada dokter. <a href="module/admin/doctor">Tambah dokter</a> dulu.'}</td></tr>`;
          $id('jdTambah').disabled = !dokter.some(aktif);
        }

        function salah(t) {
          $id('jdSalah').textContent = t || '';
          $id('jdSalah').classList.toggle('d-none', !t);
        }
        function bukaForm({ jdw = null, idDokter = '', hari = [] }) {
          buka = jdw;
          salah('');
          const d0 = jdw && dokter.find(d => milik(jdw, d));
          const pilih = jdw ? (d0 ? d0.id_doctor : '') : idDokter;
          $id('jdJudul').textContent = jdw ? 'Ubah jadwal' : 'Tambah jadwal';
          $id('jdHariLabel').textContent = jdw ? 'Hari praktik' : 'Hari praktik (boleh lebih dari satu)';
          $id('jdDokter').innerHTML = '<option value="">— Pilih dokter —</option>' + dokter.filter(d => aktif(d) || d === d0)
            .map(d => `<option value="${d.id_doctor}">${esc(d.nama)} · ${esc(d.nmPoli || d.poli || 'belum ada poli')}</option>`).join('');
          $id('jdDokter').value = pilih;
          const isi = jdw ? [jdw.hari] : hari;
          $id('jdHari').innerHTML = HARI.map(h => `<span><input class="btn-check" type="${jdw ? 'radio' : 'checkbox'}" name="hari[]" id="jdH${h}" value="${h}" ${isi.includes(h) ? 'checked' : ''}><label class="btn btn-outline-primary btn-sm" for="jdH${h}">${h}</label></span>`).join('');
          $id('jdMulai').value = jdw ? jdw.mulai : '';
          $id('jdSelesai').value = jdw ? jdw.selesai : '';
          $id('jdAksi').classList.toggle('d-none', !jdw);
          if (jdw) $id('jdStatus').textContent = jdw.aktif ? 'Nonaktifkan' : 'Aktifkan';
          modal.show();
        }
        async function kirim(isi) {
          const fd = new FormData();
          Object.entries(isi).forEach(([k, v]) => Array.isArray(v) ? v.forEach(x => fd.append(k + '[]', x)) : fd.append(k, v));
          const tombol = $id('jdForm').querySelectorAll('.modal-footer button');
          tombol.forEach(b => b.disabled = true);
          const r = await api(fd);
          tombol.forEach(b => b.disabled = false);
          if (!r.success) return salah(r.message);
          modal.hide();
          toast(r.message);
          muat();
        }

        $id('jdForm').addEventListener('submit', e => {
          e.preventDefault();
          const hari = [...$id('jdHari').querySelectorAll('input:checked')].map(x => x.value);
          const mulai = $id('jdMulai').value, selesai = $id('jdSelesai').value;
          if (!$id('jdDokter').value) return salah('Pilih dokter.');
          if (!hari.length) return salah('Pilih hari praktik.');
          if (!mulai || !selesai) return salah('Isi jam mulai dan jam selesai.');
          salah('');
          kirim({ aksi: 'simpan', id: buka ? buka.id : 0, id_doctor: $id('jdDokter').value, hari, mulai, selesai });
        });
        $id('jdStatus').addEventListener('click', () => kirim({ aksi: 'status', id: buka.id, status: buka.aktif ? 0 : 1 }));
        $id('jdHapus').addEventListener('click', () => {
          const j = buka;
          modal.hide();
          Swal.fire({ icon: 'warning', title: 'Hapus jadwal?', text: `${j.hari} ${j.mulai}–${j.selesai}`, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc3545' })
            .then(async r => {
              if (!r.isConfirmed) return;
              const fd = new FormData();
              fd.append('aksi', 'hapus');
              fd.append('id', j.id);
              const h = await api(fd);
              if (h.success) toast(h.message);
              else Swal.fire('Gagal', h.message, 'error');
              muat();
            });
        });
        function hapusSemua({ ids, nama, poli }) {
          const id = ids.split(',');
          const list = HARI.flatMap(h => jadwal.filter(j => j.hari === h && id.includes(String(j.id))));
          Swal.fire({
            icon: 'warning',
            title: `Hapus ${id.length} jadwal?`,
            html: `<div class="fw-semibold">${esc(nama)} · ${esc(poli)}</div><div class="small text-muted mt-2" style="max-height:200px;overflow:auto">${list.map(j => `${esc(j.hari)} ${esc(j.mulai)}–${esc(j.selesai)}`).join('<br>')}</div><div class="small mt-2">Jadwal yang dihapus tidak bisa dikembalikan. Data dokter tidak ikut terhapus.</div>`,
            showCancelButton: true,
            confirmButtonText: 'Hapus semua',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#dc3545'
          }).then(async r => {
            if (!r.isConfirmed) return;
            const fd = new FormData();
            fd.append('aksi', 'hapus_baris');
            id.forEach(x => fd.append('ids[]', x));
            const h = await api(fd);
            if (h.success) toast(h.message);
            else Swal.fire('Gagal', h.message, 'error');
            muat();
          });
        }
        $id('jdTambah').addEventListener('click', () => bukaForm({}));
        $id('jdCari').addEventListener('input', gambar);
        $id('jdIsi').addEventListener('click', e => {
          const h = e.target.closest('.jd-hapus');
          if (h) return hapusSemua(h.dataset);
          const s = e.target.closest('.jd-slot'), p = e.target.closest('.jd-plus');
          if (s) bukaForm({ jdw: jadwal.find(j => String(j.id) === s.dataset.id) });
          else if (p) bukaForm({ idDokter: p.dataset.dokter, hari: [p.dataset.hari] });
        });
        muat();
      })();
    </script>
  <?php endif; ?>
</body>

</html>
