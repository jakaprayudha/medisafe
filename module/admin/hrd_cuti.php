<?php
$title = 'Cuti & Izin';
$hrdJudul = 'Cuti & Izin';
$hrdSub = 'Persetujuan pengajuan cuti, izin, dan sakit. Yang disetujui otomatis tercatat di jadwal dan rekap absensi.';
$hrdIkon = 'fa-suitcase';
$hrdAksi = '<button class="btn btn-primary" id="btnInput"><i class="fas fa-plus me-1"></i>Input untuk Pegawai</button>';
ob_start(); ?>
<div class="modal fade" id="mInput" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="fInput">
      <div class="modal-header"><h5 class="modal-title">Input Cuti / Izin Pegawai</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Pegawai</label><select class="form-select" name="id_pegawai" id="inPegawai" required></select></div>
          <div class="col-12"><label class="form-label">Jenis</label><select class="form-select" name="jenis" id="inJenis"></select></div>
          <div class="col-6"><label class="form-label">Mulai</label><input type="date" class="form-control" name="tgl_mulai" required></div>
          <div class="col-6"><label class="form-label">Selesai</label><input type="date" class="form-control" name="tgl_selesai" required></div>
          <div class="col-12"><label class="form-label">Alasan</label><textarea class="form-control" name="alasan" rows="2" maxlength="500" required></textarea></div>
          <div class="col-12 hrd-kecil">Masuk sebagai pengajuan, lalu setujui dari daftar.</div>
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
    <div class="d-flex flex-wrap gap-2 mb-3" id="filter">
      <button class="btn btn-sm btn-primary" data-s="diajukan">Menunggu</button>
      <button class="btn btn-sm btn-light" data-s="disetujui">Disetujui</button>
      <button class="btn btn-sm btn-light" data-s="ditolak">Ditolak</button>
      <button class="btn btn-sm btn-light" data-s="dibatalkan">Dibatalkan</button>
      <button class="btn btn-sm btn-light" data-s="">Semua</button>
    </div>
    <div class="table-responsive">
      <table class="table hrd-table mb-0">
        <thead><tr><th>Pegawai</th><th>Jenis</th><th>Tanggal</th><th class="text-center">Hari</th><th>Alasan</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
        <tbody id="tCuti"></tbody>
      </table>
    </div>
    <div class="hrd-kecil mt-2">Jumlah hari dihitung per hari kalender (termasuk akhir pekan).</div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, tgl, badgeCuti, JENIS_CUTI } = HRD;
    let status = 'diajukan', pegawai = [];
    const mInput = new bootstrap.Modal(document.getElementById('mInput'));
    $('#inJenis').html(Object.entries(JENIS_CUTI).map(([k, v]) => `<option value="${k}">${v}</option>`).join(''));

    async function muat() {
      const j = await api({ aksi: 'cuti_list', status });
      if (!j.success) { $('#tCuti').html(`<tr><td colspan="7" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
      pegawai = j.pegawai || [];
      const rows = j.data || [];
      $('#tCuti').html(rows.length ? rows.map(c => `<tr>
          <td><div class="fw-semibold">${esc(c.nama)}</div><div class="hrd-kecil">${esc([c.jabatan, c.unit].filter(Boolean).join(' · '))}</div></td>
          <td>${esc(JENIS_CUTI[c.jenis] || c.jenis)}${c.jenis === 'cuti_tahunan' ? `<div class="hrd-kecil">sisa ${c.sisa_cuti} dari ${c.kuota_cuti} hari</div>` : ''}</td>
          <td class="text-nowrap">${tgl(c.tgl_mulai)}${c.tgl_selesai !== c.tgl_mulai ? ' – ' + tgl(c.tgl_selesai) : ''}</td>
          <td class="text-center">${c.hari}</td>
          <td class="small" style="max-width:280px">${esc(c.alasan || '')}<div class="hrd-kecil">diajukan ${esc(c.diajukan_oleh || '')}</div></td>
          <td>${badgeCuti(c.status)}${c.diputuskan_oleh ? `<div class="hrd-kecil">${esc(c.diputuskan_oleh)}</div>` : ''}${c.catatan ? `<div class="hrd-kecil">${esc(c.catatan)}</div>` : ''}</td>
          <td class="text-end text-nowrap">${c.status === 'diajukan' ? `
            <button class="btn btn-sm btn-success c-putus" data-id="${c.id}" data-k="disetujui"><i class="fas fa-check me-1"></i>Setujui</button>
            <button class="btn btn-sm btn-outline-danger c-putus" data-id="${c.id}" data-k="ditolak">Tolak</button>` : c.status === 'disetujui' ? `<button class="btn btn-sm btn-light text-danger c-cabut" data-id="${c.id}">Batalkan</button>` : ''}</td></tr>`).join('')
        : '<tr><td colspan="7" class="text-center text-muted py-4">Tidak ada pengajuan.</td></tr>');
    }

    $('#filter').on('click', 'button', function() {
      status = String($(this).data('s'));
      $('#filter button').removeClass('btn-primary').addClass('btn-light');
      $(this).removeClass('btn-light').addClass('btn-primary');
      muat();
    });

    $(document).on('click', '.c-putus', async function() {
      const k = $(this).data('k');
      const r = await Swal.fire({
        icon: k === 'disetujui' ? 'question' : 'warning',
        title: k === 'disetujui' ? 'Setujui pengajuan?' : 'Tolak pengajuan?',
        input: 'text', inputPlaceholder: k === 'disetujui' ? 'Catatan (opsional)' : 'Alasan penolakan (wajib)',
        inputValidator: v => k === 'ditolak' && !v.trim() ? 'Isi alasan penolakan' : undefined,
        showCancelButton: true, confirmButtonText: k === 'disetujui' ? 'Setujui' : 'Tolak', cancelButtonText: 'Batal'
      });
      if (!r.isConfirmed) return;
      const h = await kirim({ aksi: 'cuti_putus', id: $(this).data('id'), keputusan: k, catatan: r.value || '' });
      if (!h) return;
      sukses(h.message);
      muat();
    });

    $(document).on('click', '.c-cabut', async function() {
      const r = await Swal.fire({
        icon: 'warning', title: 'Batalkan cuti yang sudah disetujui?', text: 'Kuota cutinya dikembalikan dan tanggalnya dihitung sebagai hari kerja lagi.',
        input: 'text', inputPlaceholder: 'Alasan pembatalan (wajib)', inputValidator: v => !v.trim() ? 'Isi alasan pembatalan' : undefined,
        showCancelButton: true, confirmButtonText: 'Batalkan cuti', cancelButtonText: 'Tidak'
      });
      if (!r.isConfirmed) return;
      const h = await kirim({ aksi: 'cuti_cabut', id: $(this).data('id'), catatan: r.value });
      if (!h) return;
      sukses(h.message);
      muat();
    });

    $('#btnInput').on('click', () => {
      const f = document.getElementById('fInput');
      f.reset();
      $('#inPegawai').html('<option value="">— pilih pegawai —</option>' + pegawai.map(p => `<option value="${p.id}">${esc(p.nama)}</option>`).join(''));
      mInput.show();
    });
    $('#fInput').on('submit', async function(e) {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(this));
      d.aksi = 'cuti_ajukan';
      const h = await kirim(d);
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
