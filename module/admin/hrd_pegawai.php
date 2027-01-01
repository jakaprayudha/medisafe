<?php
$title = 'Data Pegawai';
$hrdJudul = 'Data Pegawai';
$hrdSub = 'Master pegawai, tautan akun login (untuk absen mandiri), dokumen STR/SIP, dan komponen gaji tetap.';
$hrdIkon = 'fa-users';
$hrdAksi = '<span class="d-flex gap-2 align-items-center" id="bUnduh"></span><button class="btn btn-primary" id="btnTambah"><i class="fas fa-plus me-1"></i>Tambah Pegawai</button>';
$hrdCss = '.komp-row .form-control{font-size:.85rem}';
ob_start(); ?>
<div class="modal fade" id="mPeg" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <form class="modal-content" id="fPeg" autocomplete="off">
      <div class="modal-header">
        <h5 class="modal-title" id="mPegJudul">Tambah Pegawai</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id">
        <ul class="nav nav-tabs mb-3" role="tablist">
          <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tIdentitas" type="button">Identitas</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tKerja" type="button">Kepegawaian</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tDokumen" type="button">STR / SIP</button></li>
          <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tGaji" type="button">Gaji</button></li>
        </ul>
        <div class="tab-content">
          <div class="tab-pane fade show active" id="tIdentitas">
            <div class="row g-3">
              <div class="col-md-8"><label class="form-label required">Nama lengkap</label><input class="form-control" name="nama" maxlength="120" required></div>
              <div class="col-md-4"><label class="form-label">Jenis kelamin</label><select class="form-select" name="jk"><option value="">-</option><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></div>
              <div class="col-md-6"><label class="form-label">NIK</label><input class="form-control" name="nik" maxlength="16" inputmode="numeric" pattern="\d{16}" title="16 digit angka"></div>
              <div class="col-md-6"><label class="form-label">No. HP</label><input class="form-control" name="telp" maxlength="30"></div>
              <div class="col-md-6"><label class="form-label">Tempat lahir</label><input class="form-control" name="tempat_lahir" maxlength="80"></div>
              <div class="col-md-6"><label class="form-label">Tanggal lahir</label><input type="date" class="form-control" name="tgl_lahir"></div>
              <div class="col-md-6"><label class="form-label">Email</label><input type="email" class="form-control" name="email" maxlength="120"></div>
              <div class="col-12"><label class="form-label">Alamat</label><textarea class="form-control" name="alamat" rows="2" maxlength="255"></textarea></div>
            </div>
          </div>
          <div class="tab-pane fade" id="tKerja">
            <div class="row g-3">
              <div class="col-md-4"><label class="form-label">NIP / No. pegawai</label><input class="form-control" name="nip" maxlength="40"></div>
              <div class="col-md-4"><label class="form-label">Jabatan</label><input class="form-control" name="jabatan" maxlength="80" list="dlJabatan" placeholder="cth. Perawat"></div>
              <div class="col-md-4"><label class="form-label">Unit</label><input class="form-control" name="unit" maxlength="80" list="dlUnit" placeholder="cth. Poli Umum"></div>
              <div class="col-md-4"><label class="form-label">Status kerja</label><select class="form-select" name="status_kerja" id="selStatus"></select></div>
              <div class="col-md-4"><label class="form-label">Tanggal masuk</label><input type="date" class="form-control" name="tgl_masuk"></div>
              <div class="col-md-4"><label class="form-label">Tanggal keluar</label><input type="date" class="form-control" name="tgl_keluar"></div>
              <div class="col-md-8">
                <label class="form-label">Akun login</label>
                <select class="form-select" name="id_user" id="selAkun"></select>
                <div class="form-text">Tautkan agar pegawai bisa absen masuk/pulang dan mengajukan cuti sendiri dari menu <b>Absensi &amp; Cuti Saya</b>.</div>
              </div>
              <div class="col-md-4"><label class="form-label">Kuota cuti tahunan</label><div class="input-group"><input type="number" class="form-control" name="kuota_cuti" min="0" max="60"><span class="input-group-text">hari</span></div></div>
              <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="cAktif" checked><label class="form-check-label" for="cAktif">Pegawai aktif</label></div></div>
            </div>
          </div>
          <div class="tab-pane fade" id="tDokumen">
            <div class="row g-3">
              <div class="col-md-7"><label class="form-label">No. STR</label><input class="form-control" name="no_str" maxlength="60"></div>
              <div class="col-md-5"><label class="form-label">STR berlaku s/d</label><input type="date" class="form-control" name="str_berlaku"></div>
              <div class="col-md-7"><label class="form-label">No. SIP</label><input class="form-control" name="no_sip" maxlength="60"></div>
              <div class="col-md-5"><label class="form-label">SIP berlaku s/d</label><input type="date" class="form-control" name="sip_berlaku"></div>
              <div class="col-12 hrd-kecil">STR seumur hidup: kosongkan tanggal berlaku. Dokumen yang habis dalam 60 hari tampil di Dashboard HRD.</div>
            </div>
          </div>
          <div class="tab-pane fade" id="tGaji">
            <div class="row g-3">
              <div class="col-md-4"><label class="form-label">Gaji pokok / bulan</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control text-end uang" name="gaji_pokok" inputmode="numeric"></div></div>
              <div class="col-md-4"><label class="form-label">Bank</label><input class="form-control" name="bank" maxlength="60"></div>
              <div class="col-md-4"><label class="form-label">No. rekening</label><input class="form-control" name="no_rekening" maxlength="40"></div>
              <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <div><b>Tunjangan &amp; potongan tetap</b><div class="hrd-kecil">Otomatis masuk ke draft penggajian tiap bulan (masih bisa diubah per bulan).</div></div>
                  <button type="button" class="btn btn-sm btn-light" id="btnKomp"><i class="fas fa-plus me-1"></i>Tambah baris</button>
                </div>
                <div id="kompList"></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-danger me-auto d-none" id="btnHapus">Hapus</button>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<datalist id="dlJabatan"></datalist><datalist id="dlUnit"></datalist>
<?php $hrdModal = ob_get_clean();
require '_hrd_atas.php';
$kuotaDefault = hrdSetting($koneksi, (int) ($_SESSION['id_customer'] ?? 0))['kuota_cuti'];
?>
<div class="card hrd-card">
  <div class="card-body">
    <div class="d-flex flex-wrap gap-2 mb-3">
      <input type="search" class="form-control" id="qCari" placeholder="Cari nama, NIP, jabatan, unit…" style="max-width:320px">
      <select class="form-select" id="qAktif" style="max-width:180px">
        <option value="1">Aktif</option>
        <option value="0">Nonaktif</option>
        <option value="">Semua</option>
      </select>
      <span class="ms-auto hrd-kecil align-self-center" id="jumlah"></span>
    </div>
    <div class="table-responsive">
      <table class="table hrd-table mb-0">
        <thead><tr><th>Nama</th><th>Jabatan / Unit</th><th>Status</th><th>Masuk</th><th>Akun login</th><th>STR / SIP</th><th></th></tr></thead>
        <tbody id="tPeg"><tr><td colspan="7" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
      </table>
    </div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, tgl, rupiah, angka, STATUS_KERJA, hariIni, tombolUnduh } = HRD;
    tombolUnduh('#bUnduh', () => ({ jenis: 'pegawai' }));
    const KUOTA_DEFAULT = <?= (int) $kuotaDefault ?>;
    const modal = new bootstrap.Modal(document.getElementById('mPeg'));
    const f = document.getElementById('fPeg');
    let data = [];

    $('#selStatus').html(Object.entries(STATUS_KERJA).map(([k, v]) => `<option value="${k}">${v}</option>`).join(''));

    function formatUang(el) { const n = angka(el.value); el.value = n ? n.toLocaleString('id-ID') : ''; }
    $(document).on('input', '.uang', function() { formatUang(this); });

    function barisKomp(k = {}) {
      return `<div class="row g-2 mb-2 komp-row">
        <div class="col-3"><select class="form-select form-select-sm k-jenis"><option value="tunjangan">Tunjangan</option><option value="potongan" ${k.jenis === 'potongan' ? 'selected' : ''}>Potongan</option></select></div>
        <div class="col-5"><input class="form-control form-control-sm k-nama" maxlength="80" placeholder="cth. Tunjangan transport / BPJS TK" value="${esc(k.nama || '')}"></div>
        <div class="col-3"><input class="form-control form-control-sm text-end uang k-nom" inputmode="numeric" value="${k.nominal ? (+k.nominal).toLocaleString('id-ID') : ''}"></div>
        <div class="col-1"><button type="button" class="btn btn-sm btn-light text-danger k-hapus"><i class="fas fa-times"></i></button></div></div>`;
    }
    $('#btnKomp').on('click', () => $('#kompList').append(barisKomp()));
    $(document).on('click', '.k-hapus', function() { $(this).closest('.komp-row').remove(); });

    async function isiAkun(idPegawai, pilih) {
      const j = await api({ aksi: 'akun_list', id_pegawai: idPegawai || 0 });
      const opsi = (j.data || []).map(u => `<option value="${u.id_user}">${esc(u.fullname || u.username)} — ${esc(u.username)} (${esc(u.roles)})</option>`).join('');
      $('#selAkun').html('<option value="">— tidak ditautkan —</option>' + opsi).val(pilih || '');
    }

    function muat() {
      api({ aksi: 'pegawai_list' }).then(j => {
        if (!j.success) { $('#tPeg').html(`<tr><td colspan="7" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
        data = j.data || [];
        const uniq = k => [...new Set(data.map(d => d[k]).filter(Boolean))].sort();
        $('#dlJabatan').html(uniq('jabatan').map(v => `<option value="${esc(v)}">`).join(''));
        $('#dlUnit').html(uniq('unit').map(v => `<option value="${esc(v)}">`).join(''));
        tampil();
        const idUrl = new URLSearchParams(location.search).get('id');
        if (idUrl) { buka(idUrl); history.replaceState(null, '', location.pathname); }
      });
    }

    function tampil() {
      const q = $('#qCari').val().toLowerCase().trim();
      const a = $('#qAktif').val();
      const now = hariIni();
      const rows = data.filter(d => (a === '' || String(d.aktif) === a) && (!q || [d.nama, d.nip, d.jabatan, d.unit].join(' ').toLowerCase().includes(q)));
      $('#jumlah').text(rows.length + ' pegawai');
      const dok = (d, label) => !d ? '' : `<div class="${d < now ? 'text-danger' : ''}">${label} ${tgl(d)}</div>`;
      $('#tPeg').html(rows.length ? rows.map(d => `<tr class="${+d.aktif ? '' : 'opacity-50'}">
          <td><div class="fw-semibold">${esc(d.nama)}</div><div class="hrd-kecil">${esc(d.nip || '')}${d.telp ? ' · ' + esc(d.telp) : ''}</div></td>
          <td>${esc(d.jabatan || '-')}<div class="hrd-kecil">${esc(d.unit || '')}</div></td>
          <td>${esc(STATUS_KERJA[d.status_kerja] || d.status_kerja)}${+d.aktif ? '' : ' <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>'}</td>
          <td>${tgl(d.tgl_masuk)}</td>
          <td>${d.username ? `<span class="badge bg-success-subtle text-success"><i class="fas fa-link me-1"></i>${esc(d.username)}</span>` : '<span class="hrd-kecil">belum</span>'}</td>
          <td class="small">${dok(d.str_berlaku, 'STR') + dok(d.sip_berlaku, 'SIP') || '<span class="hrd-kecil">-</span>'}</td>
          <td class="text-end"><button class="btn btn-sm btn-light p-edit" data-id="${d.id}"><i class="fas fa-pen"></i></button></td></tr>`).join('')
        : '<tr><td colspan="7" class="text-center text-muted py-4">Belum ada pegawai. Klik <b>Tambah Pegawai</b>.</td></tr>');
    }
    $('#qCari').on('input', tampil);
    $('#qAktif').on('change', tampil);

    function resetForm() {
      f.reset();
      f.id.value = '';
      f.kuota_cuti.value = KUOTA_DEFAULT;
      $('#cAktif').prop('checked', true);
      $('#kompList').html('');
      bootstrap.Tab.getOrCreateInstance(document.querySelector('[data-bs-target="#tIdentitas"]')).show();
    }

    $('#btnTambah').on('click', async () => {
      resetForm();
      $('#mPegJudul').text('Tambah Pegawai');
      $('#btnHapus').addClass('d-none');
      await isiAkun(0, '');
      modal.show();
    });

    async function buka(id) {
      const j = await api({ aksi: 'pegawai_get', id });
      if (!j.success) return Swal.fire('Gagal', j.message, 'error');
      const p = j.data;
      resetForm();
      await isiAkun(p.id, p.id_user || '');
      Object.keys(p).forEach(k => { if (f.elements[k] && k !== 'id_user' && f.elements[k].type !== 'checkbox') f.elements[k].value = p[k] == null ? '' : p[k]; });
      f.gaji_pokok.value = +p.gaji_pokok ? (+p.gaji_pokok).toLocaleString('id-ID') : '';
      $('#cAktif').prop('checked', +p.aktif === 1);
      $('#kompList').html((p.komponen || []).map(barisKomp).join(''));
      $('#mPegJudul').text('Ubah Pegawai');
      $('#btnHapus').removeClass('d-none');
      modal.show();
    }
    $(document).on('click', '.p-edit', function() { buka($(this).data('id')); });

    $(f).on('submit', async function(e) {
      e.preventDefault();
      if (!f.checkValidity()) { f.reportValidity(); return; }
      const d = Object.fromEntries(new FormData(f));
      d.aksi = 'pegawai_simpan';
      d.aktif = $('#cAktif').is(':checked') ? '1' : '0';
      d.gaji_pokok = angka(d.gaji_pokok);
      d.komponen = JSON.stringify($('.komp-row').map(function() {
        return { jenis: $(this).find('.k-jenis').val(), nama: $(this).find('.k-nama').val(), nominal: angka($(this).find('.k-nom').val()) };
      }).get().filter(k => k.nama.trim()));
      const h = await kirim(d);
      if (!h) return;
      modal.hide();
      sukses(h.message);
      muat();
    });

    // field wajib di tab tersembunyi: pindah ke tab-nya agar pesan validasi terlihat
    f.addEventListener('invalid', e => {
      const pane = e.target.closest('.tab-pane');
      if (pane) bootstrap.Tab.getOrCreateInstance(document.querySelector(`[data-bs-target="#${pane.id}"]`)).show();
    }, true);

    $('#btnHapus').on('click', async () => {
      const r = await Swal.fire({ icon: 'warning', title: 'Hapus pegawai?', text: 'Hanya bisa bila belum ada riwayat absensi, cuti, atau gaji. Selain itu, nonaktifkan saja.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      const h = await kirim({ aksi: 'pegawai_hapus', id: f.id.value });
      if (!h) return;
      modal.hide();
      sukses(h.message);
      muat();
    });

    muat();
  })();
</script>
</body>

</html>
