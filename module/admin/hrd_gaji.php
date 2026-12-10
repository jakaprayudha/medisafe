<?php
$title = 'Penggajian';
$hrdJudul = 'Penggajian';
$hrdSub = 'Draft dibuat dari gaji pokok + tunjangan/potongan tetap tiap pegawai, lengkap dengan rekap kehadiran. Ubah per pegawai, lalu finalkan agar slip bisa dilihat pegawai.';
$hrdIkon = 'fa-wallet';
$hrdCss = '.g-row{cursor:pointer}.g-row.aktif{background:#f5f8ff}';
ob_start(); ?>
<div class="modal fade" id="mDetail" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" id="fDetail" autocomplete="off">
      <div class="modal-header"><h5 class="modal-title" id="dJudul">Rincian Gaji</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <div class="hrd-kecil mb-3" id="dHadir"></div>
        <div class="row g-3 mb-3">
          <div class="col-md-5"><label class="form-label">Gaji pokok</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control text-end uang" name="gaji_pokok" inputmode="numeric"></div></div>
        </div>
        <div class="d-flex justify-content-between align-items-center mb-2">
          <b>Tunjangan &amp; potongan bulan ini</b>
          <button type="button" class="btn btn-sm btn-light" id="dTambah"><i class="fas fa-plus me-1"></i>Tambah baris</button>
        </div>
        <div id="dRinci"></div>
        <div class="d-flex justify-content-end gap-4 mt-3 fw-semibold"><span>Gaji bersih:</span><span id="dBersih">Rp 0</span></div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Simpan</button></div>
    </form>
  </div>
</div>
<?php $hrdModal = ob_get_clean();
require '_hrd_atas.php'; ?>
<div class="row g-3">
  <div class="col-lg-3">
    <div class="card hrd-card">
      <div class="card-body">
        <label class="form-label fw-semibold">Buat draft periode</label>
        <div class="input-group mb-3">
          <input type="month" class="form-control" id="qPeriode">
          <button class="btn btn-primary" id="bBuat">Buat</button>
        </div>
        <div class="list-group list-group-flush" id="lPeriode"></div>
      </div>
    </div>
  </div>
  <div class="col-lg-9">
    <div class="card hrd-card">
      <div class="card-body" id="panel">
        <div class="text-center text-muted py-5">Pilih atau buat periode penggajian.</div>
      </div>
    </div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, rupiah, angka, namaBulan, bulanIni, tgl, csv } = HRD;
    let aktif = null, G = null, detail = [];
    const mDetail = new bootstrap.Modal(document.getElementById('mDetail'));
    const fD = document.getElementById('fDetail');
    $('#qPeriode').val(bulanIni());

    async function muatList(pilih) {
      const j = await api({ aksi: 'gaji_list' });
      if (!j.success) return $('#lPeriode').html(`<div class="text-danger small">${esc(j.message)}</div>`);
      $('#lPeriode').html(j.data.length ? j.data.map(g => `<a href="javascript:;" class="list-group-item list-group-item-action g-row ${String(g.id) === String(pilih) ? 'aktif' : ''}" data-id="${g.id}">
          <div class="d-flex justify-content-between"><b>${esc(namaBulan(g.periode))}</b>${g.status === 'final' ? '<span class="badge bg-success-subtle text-success">Final</span>' : '<span class="badge bg-warning-subtle text-warning">Draft</span>'}</div>
          <div class="hrd-kecil">${g.jumlah} pegawai · ${rupiah(g.total)}</div></a>`).join('')
        : '<div class="text-muted small">Belum ada penggajian.</div>');
      if (pilih) buka(pilih);
    }
    $('#lPeriode').on('click', '.g-row', function() {
      $('.g-row').removeClass('aktif');
      $(this).addClass('aktif');
      buka($(this).data('id'));
    });

    $('#bBuat').on('click', async () => {
      const p = $('#qPeriode').val();
      if (!p) return;
      const r = await Swal.fire({ icon: 'question', title: 'Buat draft ' + namaBulan(p) + '?', text: 'Diisi dari gaji pokok, komponen tetap, dan rekap absensi bulan itu.', showCancelButton: true, confirmButtonText: 'Buat', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      const h = await kirim({ aksi: 'gaji_buat', periode: p });
      if (!h) return;
      sukses(h.message);
      muatList(h.id);
    });

    async function buka(id) {
      const j = await api({ aksi: 'gaji_get', id });
      if (!j.success) return $('#panel').html(`<div class="text-danger">${esc(j.message)}</div>`);
      aktif = id; G = j.gaji; detail = j.detail;
      const draft = G.status === 'draft';
      const tot = k => detail.reduce((a, d) => a + (+d[k] || 0), 0);
      const hadir = h => `${h.hadir || 0}/${h.jadwal || 0} hadir${+h.telat_kali ? ` · telat ${h.telat_kali}x` : ''}${+h.alpa ? ` · <span class="text-danger">alpa ${h.alpa}</span>` : ''}${(+h.izin + +h.sakit + +h.cuti) ? ` · izin/sakit/cuti ${+h.izin + +h.sakit + +h.cuti}` : ''}`;
      $('#panel').html(`
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
          <div><h5 class="fw-semibold mb-0">Gaji ${esc(namaBulan(G.periode))}</h5>
            <div class="hrd-kecil">${draft ? 'Draft dibuat ' + esc(G.dibuat_oleh || '') : 'Final oleh ' + esc(G.final_oleh || '') + ' · ' + tgl(G.final_at)}</div></div>
          <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-outline-success" id="bCsv"><i class="fas fa-file-excel me-1"></i>CSV</button>
            <a class="btn btn-sm btn-light" target="_blank" href="module/admin/hrd_slip?gaji=${G.id}"><i class="fas fa-print me-1"></i>Cetak semua slip</a>
            ${draft ? '<button class="btn btn-sm btn-outline-danger" id="bHapus">Hapus draft</button><button class="btn btn-sm btn-success" id="bFinal"><i class="fas fa-lock me-1"></i>Finalkan</button>' : ''}
          </div>
        </div>
        <div class="table-responsive"><table class="table hrd-table mb-0">
          <thead><tr><th>Pegawai</th><th>Kehadiran</th><th class="text-end">Gaji pokok</th><th class="text-end">Tunjangan</th><th class="text-end">Potongan</th><th class="text-end">Bersih</th><th></th></tr></thead>
          <tbody>${detail.map((d, i) => `<tr>
            <td style="min-width:150px"><div class="fw-semibold">${esc(d.nama)}</div><div class="hrd-kecil">${esc(d.jabatan || '')}${d.no_rekening ? ' · ' + esc(d.bank || '') + ' ' + esc(d.no_rekening) : ''}</div></td>
            <td class="small" style="min-width:150px">${hadir(d.kehadiran)}</td>
            <td class="text-end">${rupiah(d.gaji_pokok)}</td><td class="text-end text-success">${rupiah(d.total_tunjangan)}</td>
            <td class="text-end text-danger">${rupiah(d.total_potongan)}</td><td class="text-end fw-semibold">${rupiah(d.gaji_bersih)}</td>
            <td class="text-end text-nowrap">${draft ? `<button class="btn btn-sm btn-light d-edit" data-i="${i}"><i class="fas fa-pen"></i></button>` : ''}
              <a class="btn btn-sm btn-light" target="_blank" href="module/admin/hrd_slip?id=${d.id}" title="Slip"><i class="fas fa-file-invoice"></i></a></td></tr>`).join('')}</tbody>
          <tfoot><tr class="fw-semibold"><td colspan="2">Total ${detail.length} pegawai</td><td class="text-end">${rupiah(tot('gaji_pokok'))}</td><td class="text-end">${rupiah(tot('total_tunjangan'))}</td><td class="text-end">${rupiah(tot('total_potongan'))}</td><td class="text-end">${rupiah(tot('gaji_bersih'))}</td><td></td></tr></tfoot>
        </table></div>`);
    }

    $('#panel').on('click', '#bFinal', async () => {
      const r = await Swal.fire({ icon: 'warning', title: 'Finalkan penggajian?', text: 'Setelah final, angka tidak bisa diubah dan slip bisa dilihat pegawai.', showCancelButton: true, confirmButtonText: 'Finalkan', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      const h = await kirim({ aksi: 'gaji_final', id: aktif });
      if (h) { sukses(h.message); muatList(aktif); }
    });
    $('#panel').on('click', '#bHapus', async () => {
      const r = await Swal.fire({ icon: 'warning', title: 'Hapus draft?', text: 'Bisa dibuat ulang (mengambil data pegawai terbaru).', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      if (await kirim({ aksi: 'gaji_hapus', id: aktif })) { aktif = null; $('#panel').html('<div class="text-center text-muted py-5">Draft dihapus.</div>'); muatList(); }
    });
    $('#panel').on('click', '#bCsv', () => {
      const rows = [];
      detail.forEach(d => rows.push([d.nama, d.nip, d.jabatan, d.bank, d.no_rekening, d.kehadiran.hadir, d.kehadiran.alpa, d.gaji_pokok, d.total_tunjangan, d.total_potongan, d.gaji_bersih]));
      csv(`gaji-${G.periode}.csv`, ['Nama', 'NIP', 'Jabatan', 'Bank', 'No. rekening', 'Hadir', 'Alpa', 'Gaji pokok', 'Tunjangan', 'Potongan', 'Gaji bersih'], rows);
    });

    // ===== edit rincian =====
    function baris(k = {}) {
      return `<div class="row g-2 mb-2 r-row">
        <div class="col-3"><select class="form-select form-select-sm r-jenis"><option value="tunjangan">Tunjangan</option><option value="potongan" ${k.jenis === 'potongan' ? 'selected' : ''}>Potongan</option></select></div>
        <div class="col-5"><input class="form-control form-control-sm r-nama" maxlength="80" placeholder="cth. Lembur / Potongan alpa" value="${esc(k.nama || '')}"></div>
        <div class="col-3"><input class="form-control form-control-sm text-end uang r-nom" inputmode="numeric" value="${k.nominal ? (+k.nominal).toLocaleString('id-ID') : ''}"></div>
        <div class="col-1"><button type="button" class="btn btn-sm btn-light text-danger r-hapus"><i class="fas fa-times"></i></button></div></div>`;
    }
    function hitung() {
      let n = angka(fD.gaji_pokok.value);
      $('.r-row').each(function() { const v = angka($(this).find('.r-nom').val()); n += $(this).find('.r-jenis').val() === 'potongan' ? -v : v; });
      $('#dBersih').text(rupiah(n)).toggleClass('text-danger', n < 0);
    }
    $(document).on('input', '.uang', function() { const n = angka(this.value); this.value = n ? n.toLocaleString('id-ID') : ''; hitung(); });
    $(document).on('change', '.r-jenis', hitung);
    $(document).on('click', '.r-hapus', function() { $(this).closest('.r-row').remove(); hitung(); });
    $('#dTambah').on('click', () => $('#dRinci').append(baris()));
    $('#panel').on('click', '.d-edit', function() {
      const d = detail[$(this).data('i')];
      fD.id.value = d.id;
      fD.gaji_pokok.value = (+d.gaji_pokok).toLocaleString('id-ID');
      $('#dJudul').text('Rincian Gaji — ' + d.nama);
      const h = d.kehadiran || {};
      $('#dHadir').text(`Kehadiran: ${h.hadir || 0} hadir dari ${h.jadwal || 0} hari berjadwal · telat ${h.telat_kali || 0}x (${h.telat_menit || 0} mnt) · izin ${h.izin || 0} · sakit ${h.sakit || 0} · cuti ${h.cuti || 0} · alpa ${h.alpa || 0}`);
      $('#dRinci').html((d.rincian || []).map(baris).join(''));
      hitung();
      mDetail.show();
    });
    $(fD).on('submit', async function(e) {
      e.preventDefault();
      const rincian = $('.r-row').map(function() { return { jenis: $(this).find('.r-jenis').val(), nama: $(this).find('.r-nama').val(), nominal: angka($(this).find('.r-nom').val()) }; }).get().filter(r => r.nama.trim());
      const h = await kirim({ aksi: 'gaji_detail_simpan', id: fD.id.value, gaji_pokok: angka(fD.gaji_pokok.value), rincian: JSON.stringify(rincian) });
      if (!h) return;
      mDetail.hide();
      muatList(aktif);
    });

    muatList();
  })();
</script>
</body>

</html>
