<?php
$title = 'Koreksi & Lembur';
$hrdJudul = 'Koreksi Absensi & Lembur';
$hrdSub = 'Pengajuan pegawai dari web dan aplikasi mobile. Koreksi yang disetujui langsung mengubah absensi; lembur yang disetujui masuk ke rekap dan draft gaji.';
$hrdIkon = 'fa-clipboard-check';
$hrdAksi = '<button class="btn btn-primary" id="btnInput"><i class="fas fa-plus me-1"></i>Input Lembur Pegawai</button>';
ob_start(); ?>
<div class="modal fade" id="mInput" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="fInput" autocomplete="off">
      <div class="modal-header"><h5 class="modal-title">Input Lembur Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="jenis" value="lembur">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Pegawai</label><select class="form-select" name="id_pegawai" id="inPegawai" required></select></div>
          <div class="col-12"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="tanggal" required></div>
          <div class="col-6"><label class="form-label">Mulai</label><input type="time" class="form-control" name="jam_mulai" required></div>
          <div class="col-6"><label class="form-label">Selesai</label><input type="time" class="form-control" name="jam_selesai" required></div>
          <div class="col-12"><label class="form-label">Pekerjaan</label><textarea class="form-control" name="alasan" rows="2" maxlength="500" required></textarea></div>
          <div class="col-12 hrd-kecil">Masuk sebagai pengajuan, lalu setujui dari daftar. Untuk memperbaiki jam absen pegawai, buka menu Absensi.</div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
    </form>
  </div>
</div>
<?php $hrdModal = ob_get_clean();
require '_hrd_atas.php'; ?>
<div class="card hrd-card">
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2 mb-3">
      <div class="d-flex flex-wrap gap-2" id="filter">
        <button class="btn btn-sm btn-primary" data-s="diajukan">Menunggu</button>
        <button class="btn btn-sm btn-light" data-s="disetujui">Disetujui</button>
        <button class="btn btn-sm btn-light" data-s="ditolak">Ditolak</button>
        <button class="btn btn-sm btn-light" data-s="">Semua</button>
      </div>
      <select class="form-select form-select-sm ms-auto" id="qJenis" aria-label="Jenis pengajuan" style="width:auto">
        <option value="">Koreksi dan lembur</option><option value="koreksi">Koreksi absensi</option><option value="lembur">Lembur</option>
      </select>
    </div>
    <div class="table-responsive">
      <table class="table hrd-table mb-0">
        <thead><tr><th>Pegawai</th><th>Jenis</th><th>Tanggal</th><th>Yang diajukan</th><th>Absensi tercatat</th><th>Alasan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody id="tData"></tbody>
      </table>
    </div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, tgl, jam, badgeCuti, STATUS_ABSEN, JENIS_PENGAJUAN, isiPengajuan, hariIni } = HRD;
    let status = 'diajukan', pegawai = [];
    const mInput = new bootstrap.Modal(document.getElementById('mInput')), fI = document.getElementById('fInput');

    async function muat() {
      const j = await api({ aksi: 'pengajuan_list', status, jenis: $('#qJenis').val() });
      if (!j.success) { $('#tData').html(`<tr><td colspan="8" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
      pegawai = j.pegawai;
      $('#tData').html(j.data.length ? j.data.map(g => `<tr>
          <td><div class="fw-semibold">${esc(g.nama)}</div><div class="hrd-kecil">${esc([g.jabatan, g.unit].filter(Boolean).join(' · '))}</div></td>
          <td>${JENIS_PENGAJUAN[g.jenis]}</td><td class="text-nowrap">${tgl(g.tanggal)}</td><td class="text-nowrap fw-semibold">${isiPengajuan(g)}</td>
          <td class="small text-nowrap">${!g.absen_status ? 'Belum ada' : g.absen_masuk ? `${jam(g.absen_masuk)}–${jam(g.absen_pulang)}` : esc(STATUS_ABSEN[g.absen_status])}</td>
          <td class="small" style="max-width:260px">${esc(g.alasan || '')}<div class="hrd-kecil">diajukan ${esc(g.diajukan_oleh || '')}</div></td>
          <td>${badgeCuti(g.status)}${g.diputuskan_oleh ? `<div class="hrd-kecil">${esc(g.diputuskan_oleh)}</div>` : ''}${g.catatan ? `<div class="hrd-kecil">${esc(g.catatan)}</div>` : ''}</td>
          <td><div class="d-flex flex-column gap-1 align-items-stretch text-nowrap">${g.status === 'diajukan' ? `<button class="btn btn-sm btn-success g-putus" data-id="${g.id}" data-k="disetujui"><i class="fas fa-check me-1"></i>Setujui</button>
            <button class="btn btn-sm btn-outline-danger g-putus" data-id="${g.id}" data-k="ditolak">Tolak</button>`
          : g.status === 'disetujui' && g.jenis === 'lembur' ? `<button class="btn btn-sm btn-light text-danger g-putus" data-id="${g.id}" data-k="cabut">Batalkan</button>` : ''}</div></td></tr>`).join('')
        : '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pengajuan.</td></tr>');
    }
    $('#filter').on('click', 'button', function() {
      status = String($(this).data('s'));
      $('#filter button').removeClass('btn-primary').addClass('btn-light');
      $(this).removeClass('btn-light').addClass('btn-primary');
      muat();
    });
    $('#qJenis').on('change', muat);

    $(document).on('click', '.g-putus', async function() {
      const k = $(this).data('k'), id = $(this).data('id'), wajib = k !== 'disetujui';
      const r = await Swal.fire({
        icon: wajib ? 'warning' : 'question', title: { disetujui: 'Setujui pengajuan?', ditolak: 'Tolak pengajuan?', cabut: 'Batalkan lembur yang sudah disetujui?' }[k],
        input: 'text', inputPlaceholder: wajib ? 'Alasan (wajib)' : 'Catatan (opsional)', inputValidator: v => wajib && !v.trim() ? 'Isi alasannya' : undefined,
        showCancelButton: true, confirmButtonText: { disetujui: 'Setujui', ditolak: 'Tolak', cabut: 'Batalkan lembur' }[k], cancelButtonText: 'Tutup'
      });
      if (!r.isConfirmed) return;
      const h = await kirim(k === 'cabut' ? { aksi: 'pengajuan_cabut', id, catatan: r.value } : { aksi: 'pengajuan_putus', id, keputusan: k, catatan: r.value || '' });
      if (h) sukses(h.message);
      muat();
    });

    $('#btnInput').on('click', () => {
      fI.reset();
      fI.tanggal.value = hariIni();
      $('#inPegawai').html('<option value="">Pilih pegawai</option>' + pegawai.map(p => `<option value="${p.id}">${esc(p.nama)}</option>`).join(''));
      mInput.show();
    });
    $(fI).on('submit', async function(e) {
      e.preventDefault();
      const h = await kirim({ ...Object.fromEntries(new FormData(fI)), aksi: 'pengajuan_ajukan' });
      if (!h) return;
      mInput.hide();
      sukses('Pengajuan dicatat');
      muat();
    });
    muat();
  })();
</script>
</body>

</html>
