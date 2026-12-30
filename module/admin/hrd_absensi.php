<?php
$title = 'Absensi';
$hrdJudul = 'Absensi Pegawai';
$hrdSub = 'Pegawai absen sendiri lewat menu <b>Absensi &amp; Cuti Saya</b>. HRD bisa melengkapi/mengoreksi di sini.';
$hrdIkon = 'fa-user-clock';
ob_start(); ?>
<div class="modal fade" id="mAbsen" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="fAbsen" autocomplete="off">
      <div class="modal-header"><h5 class="modal-title">Ubah Absensi</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="id_pegawai"><input type="hidden" name="tanggal">
        <div class="mb-3"><div class="fw-semibold" id="abNama"></div><div class="hrd-kecil" id="abInfo"></div></div>
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Status</label><select class="form-select" name="status" id="abStatus"></select></div>
          <div class="col-6 ab-jam"><label class="form-label">Jam masuk</label><input type="time" class="form-control" name="jam_masuk"></div>
          <div class="col-6 ab-jam"><label class="form-label">Jam pulang</label><input type="time" class="form-control" name="jam_pulang"><div class="form-text">Lebih kecil dari jam masuk = keesokan hari.</div></div>
          <div class="col-12"><label class="form-label">Keterangan</label><input class="form-control" name="keterangan" maxlength="255" placeholder="cth. lupa absen, dikoreksi HRD"></div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-danger me-auto d-none" id="abHapus">Hapus</button>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php $hrdModal = ob_get_clean();
require '_hrd_atas.php'; ?>
<ul class="nav nav-pills mb-3 gap-2">
  <li class="nav-item"><button class="nav-link active" data-bs-toggle="pill" data-bs-target="#pHarian">Harian</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#pRekap" id="tabRekap">Rekap Bulanan</button></li>
  <li class="nav-item"><button class="nav-link" data-bs-toggle="pill" data-bs-target="#pSet" id="tabSet">Pengaturan</button></li>
</ul>
<div class="tab-content">
  <div class="tab-pane fade show active" id="pHarian">
    <div class="card hrd-card">
      <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
          <input type="date" class="form-control form-control-sm" id="qTgl" style="max-width:170px">
          <button class="btn btn-sm btn-light" id="bHariIni">Hari ini</button>
          <input type="search" class="form-control form-control-sm" id="qCari" placeholder="Cari pegawai…" style="max-width:220px">
          <div class="ms-auto d-flex gap-3 small" id="ringkas"></div>
        </div>
        <div class="table-responsive">
          <table class="table hrd-table mb-0">
            <thead><tr><th>Pegawai</th><th>Jadwal</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Telat</th><th>Keterangan</th><th></th></tr></thead>
            <tbody id="tHarian"></tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
  <div class="tab-pane fade" id="pRekap">
    <div class="card hrd-card">
      <div class="card-body">
        <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
          <input type="month" class="form-control form-control-sm" id="qBulan" style="max-width:170px">
          <button class="btn btn-sm btn-outline-success ms-auto" id="bCsv"><i class="fas fa-file-excel me-1"></i>Unduh CSV</button>
        </div>
        <div class="table-responsive">
          <table class="table hrd-table mb-0">
            <thead><tr><th>Pegawai</th><th class="text-center">Jadwal</th><th class="text-center">Hadir</th><th class="text-center">Telat</th><th class="text-center">Izin</th><th class="text-center">Sakit</th><th class="text-center">Cuti</th><th class="text-center">Alpa</th><th class="text-end">Jam kerja</th></tr></thead>
            <tbody id="tRekap"></tbody>
          </table>
        </div>
        <div class="hrd-kecil mt-2">Alpa = hari berjadwal yang sudah lewat tanpa absensi dan tanpa cuti/izin yang disetujui. Tanpa jadwal shift, alpa tidak dihitung.</div>
      </div>
    </div>
  </div>
  <div class="tab-pane fade" id="pSet">
    <div class="card hrd-card" style="max-width:720px">
      <div class="card-body">
        <form id="fSet">
          <div class="mb-3">
            <label class="form-label fw-semibold">Batasi absen mandiri dari IP</label>
            <textarea class="form-control font-monospace" name="ip_absen" rows="3" placeholder="Kosongkan = boleh dari mana saja.&#10;Contoh: 103.20.10.5&#10;192.168.1.*"></textarea>
            <div class="form-text">Satu IP per baris. Isi dengan IP publik internet klinik agar absen hanya bisa dari jaringan klinik. IP Anda sekarang: <b id="ipAnda">-</b> <a href="javascript:;" id="pakaiIp">(pakai IP ini)</a></div>
          </div>
          <div class="mb-3" style="max-width:260px">
            <label class="form-label fw-semibold">Kuota cuti tahunan bawaan</label>
            <div class="input-group"><input type="number" class="form-control" name="kuota_cuti" min="0" max="60"><span class="input-group-text">hari</span></div>
            <div class="form-text">Untuk pegawai baru; kuota per pegawai bisa diubah di Data Pegawai.</div>
          </div>
          <button class="btn btn-primary" type="submit">Simpan Pengaturan</button>
        </form>
      </div>
    </div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, jam, durasi, badgeAbsen, STATUS_ABSEN, JENIS_CUTI, hariIni, bulanIni, namaBulan, csv } = HRD;
    let harian = [], rekap = [];
    const modal = new bootstrap.Modal(document.getElementById('mAbsen'));
    const f = document.getElementById('fAbsen');
    $('#abStatus').html(Object.entries(STATUS_ABSEN).map(([k, v]) => `<option value="${k}">${v}</option>`).join(''));
    $('#qTgl').val(hariIni());
    $('#qBulan').val(bulanIni());

    // ===== harian =====
    async function muatHarian() {
      const j = await api({ aksi: 'absensi_harian', tanggal: $('#qTgl').val() });
      if (!j.success) { $('#tHarian').html(`<tr><td colspan="8" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
      harian = j.data || [];
      tampilHarian();
    }
    function tampilHarian() {
      const q = $('#qCari').val().toLowerCase().trim();
      const rows = harian.filter(r => !q || (r.nama + ' ' + (r.unit || '')).toLowerCase().includes(q));
      const n = s => harian.filter(r => r.status === s).length;
      const belum = harian.filter(r => r.shift && !r.status && !r.cuti).length;
      $('#ringkas').html(`<span class="text-success">Hadir <b>${n('hadir')}</b></span><span class="text-warning">Telat <b>${harian.filter(r => +r.telat_menit > 0).length}</b></span><span class="text-info">Cuti/izin <b>${harian.filter(r => r.cuti || ['izin', 'sakit', 'cuti'].includes(r.status)).length}</b></span><span class="text-danger">Belum absen (berjadwal) <b>${belum}</b></span>`);
      $('#tHarian').html(rows.length ? rows.map((r, i) => {
        const jadwal = r.shift ? `${esc(r.shift)}<div class="hrd-kecil">${r.shift_masuk.slice(0, 5)}–${r.shift_pulang.slice(0, 5)}</div>` : (+r.libur ? '<span class="text-muted">Libur</span>' : '<span class="hrd-kecil">-</span>');
        const status = r.status ? badgeAbsen(r.status) : r.cuti ? `<span class="badge bg-info-subtle text-info">${esc(JENIS_CUTI[r.cuti])}</span>` : r.shift ? '<span class="badge bg-danger-subtle text-danger">Belum absen</span>' : '<span class="hrd-kecil">-</span>';
        const sumber = r.sumber === 'manual' ? `<div class="hrd-kecil" title="Diisi/diubah HRD"><i class="fas fa-user-edit"></i> ${esc(r.diubah_oleh || 'HRD')}</div>`
          : r.sumber === 'mobile' ? `<div class="hrd-kecil" title="Absen dari aplikasi mobile"><span class="badge bg-primary-subtle text-primary"><i class="fas fa-mobile-alt"></i> Mobile</span>${r.ip_masuk ? ' IP ' + esc(r.ip_masuk) : ''}</div>`
          : (r.ip_masuk ? `<div class="hrd-kecil">IP ${esc(r.ip_masuk)}</div>` : '');
        return `<tr>
          <td><div class="fw-semibold">${esc(r.nama)}</div><div class="hrd-kecil">${esc([r.jabatan, r.unit].filter(Boolean).join(' · '))}</div></td>
          <td>${jadwal}</td><td>${status}</td><td>${jam(r.jam_masuk)}</td>
          <td>${jam(r.jam_pulang)}${r.jam_pulang && r.jam_pulang.slice(0, 10) !== r.jam_masuk?.slice(0, 10) ? ' <span class="hrd-kecil">(+1)</span>' : ''}</td>
          <td>${+r.telat_menit ? `<span class="text-warning fw-semibold">${r.telat_menit} mnt</span>` : '-'}</td>
          <td class="small">${esc(r.keterangan || '')}${sumber}</td>
          <td class="text-end"><button class="btn btn-sm btn-light a-edit" data-i="${harian.indexOf(r)}"><i class="fas fa-pen"></i></button></td></tr>`;
      }).join('') : '<tr><td colspan="8" class="text-center text-muted py-4">Belum ada pegawai aktif.</td></tr>');
    }
    $('#qTgl').on('change', muatHarian);
    $('#bHariIni').on('click', () => { $('#qTgl').val(hariIni()); muatHarian(); });
    $('#qCari').on('input', tampilHarian);

    function aturJam() { $('.ab-jam').toggle($('#abStatus').val() === 'hadir'); }
    $('#abStatus').on('change', aturJam);
    $(document).on('click', '.a-edit', function() {
      const r = harian[$(this).data('i')];
      f.reset();
      f.id_pegawai.value = r.id_pegawai;
      f.tanggal.value = $('#qTgl').val();
      $('#abNama').text(r.nama);
      $('#abInfo').text($('#qTgl').val() + (r.shift ? ` · ${r.shift} ${r.shift_masuk.slice(0, 5)}–${r.shift_pulang.slice(0, 5)}` : ''));
      f.status.value = r.status || (r.cuti ? (r.cuti === 'izin' || r.cuti === 'sakit' ? r.cuti : 'cuti') : 'hadir');
      f.jam_masuk.value = r.jam_masuk ? r.jam_masuk.slice(11, 16) : '';
      f.jam_pulang.value = r.jam_pulang ? r.jam_pulang.slice(11, 16) : '';
      f.keterangan.value = r.keterangan || '';
      $('#abHapus').toggleClass('d-none', !r.id).data('id', r.id);
      aturJam();
      modal.show();
    });
    $(f).on('submit', async function(e) {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(f));
      d.aksi = 'absensi_simpan';
      const h = await kirim(d);
      if (!h) return;
      modal.hide();
      sukses(h.message);
      muatHarian();
    });
    $('#abHapus').on('click', async function() {
      const r = await Swal.fire({ icon: 'warning', title: 'Hapus absensi ini?', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      if (await kirim({ aksi: 'absensi_hapus', id: $(this).data('id') })) { modal.hide(); muatHarian(); }
    });

    // ===== rekap =====
    async function muatRekap() {
      const j = await api({ aksi: 'rekap', bulan: $('#qBulan').val() });
      if (!j.success) { $('#tRekap').html(`<tr><td colspan="9" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
      rekap = j.data || [];
      const c = (v, w) => +v ? `<span class="text-${w} fw-semibold">${v}</span>` : '<span class="text-muted">0</span>';
      $('#tRekap').html(rekap.length ? rekap.map(r => `<tr>
          <td><div class="fw-semibold">${esc(r.nama)}</div><div class="hrd-kecil">${esc([r.jabatan, r.unit].filter(Boolean).join(' · '))}</div></td>
          <td class="text-center">${r.jadwal}</td><td class="text-center">${c(r.hadir, 'success')}</td>
          <td class="text-center">${+r.telat_kali ? `<span class="text-warning fw-semibold">${r.telat_kali}x</span><div class="hrd-kecil">${r.telat_menit} mnt</div>` : '<span class="text-muted">0</span>'}</td>
          <td class="text-center">${c(r.izin, 'info')}</td><td class="text-center">${c(r.sakit, 'warning')}</td><td class="text-center">${c(r.cuti, 'primary')}</td>
          <td class="text-center">${c(r.alpa, 'danger')}</td><td class="text-end">${durasi(r.menit_kerja)}</td></tr>`).join('')
        : '<tr><td colspan="9" class="text-center text-muted py-4">Belum ada pegawai aktif.</td></tr>');
    }
    $('#tabRekap').on('shown.bs.tab', muatRekap);
    $('#qBulan').on('change', muatRekap);
    $('#bCsv').on('click', () => {
      csv(`rekap-absensi-${$('#qBulan').val()}.csv`, ['Nama', 'NIP', 'Jabatan', 'Unit', 'Hari berjadwal', 'Hadir', 'Telat (kali)', 'Telat (menit)', 'Izin', 'Sakit', 'Cuti', 'Alpa', 'Jam kerja'],
        rekap.map(r => [r.nama, r.nip, r.jabatan, r.unit, r.jadwal, r.hadir, r.telat_kali, r.telat_menit, r.izin, r.sakit, r.cuti, r.alpa, (r.menit_kerja / 60).toFixed(1)]));
    });

    // ===== pengaturan =====
    const fS = document.getElementById('fSet');
    $('#tabSet').on('shown.bs.tab', async () => {
      const j = await api({ aksi: 'setting_get' });
      if (!j.success) return;
      fS.ip_absen.value = j.data.ip_absen;
      fS.kuota_cuti.value = j.data.kuota_cuti;
      $('#ipAnda').text(j.ip_anda);
    });
    $('#pakaiIp').on('click', () => {
      const ip = $('#ipAnda').text();
      if (ip && !fS.ip_absen.value.split(/\s+/).includes(ip)) fS.ip_absen.value = (fS.ip_absen.value.trim() + '\n' + ip).trim();
    });
    $(fS).on('submit', async function(e) {
      e.preventDefault();
      const h = await kirim({ aksi: 'setting_simpan', ip_absen: fS.ip_absen.value, kuota_cuti: fS.kuota_cuti.value });
      if (h) sukses(h.message);
    });

    muatHarian();
  })();
</script>
</body>

</html>
