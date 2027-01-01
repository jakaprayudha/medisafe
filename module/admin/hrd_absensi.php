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
<div class="modal fade" id="mBukti" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title" id="bkJudul">Bukti absen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body"><div class="row g-4" id="bkIsi"></div></div>
    </div>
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
          <a class="btn btn-sm btn-light" href="module/admin/hrd_laporan"><i class="fas fa-file-alt me-1"></i>Laporan per tanggal</a>
        </div>
        <div class="table-responsive">
          <table class="table hrd-table mb-0">
            <thead><tr><th>Pegawai</th><th>Jadwal</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Telat</th><th>Bukti</th><th>Keterangan</th><th></th></tr></thead>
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
          <div class="ms-auto d-flex gap-2" id="bRekap"></div>
        </div>
        <div class="table-responsive">
          <table class="table hrd-table mb-0">
            <thead><tr><th>Pegawai</th><th class="text-center">Jadwal</th><th class="text-center">Hadir</th><th class="text-center">Telat</th><th class="text-center">Izin</th><th class="text-center">Sakit</th><th class="text-center">Cuti</th><th class="text-center">Alpa</th><th class="text-end">Jam kerja</th><th class="text-end">Lembur</th></tr></thead>
            <tbody id="tRekap"></tbody>
          </table>
        </div>
        <div class="hrd-kecil mt-2">Alpa = hari berjadwal yang sudah lewat tanpa absensi dan tanpa cuti/izin yang disetujui. Tanpa jadwal shift, alpa tidak dihitung. Lembur diambil dari pengajuan yang disetujui.</div>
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
          <div class="mb-3">
            <label class="form-label fw-semibold">Lokasi klinik untuk absen</label>
            <div class="row g-2">
              <div class="col-sm-4"><input class="form-control" name="lat" inputmode="decimal" aria-label="Latitude" placeholder="Latitude"></div>
              <div class="col-sm-4"><input class="form-control" name="lng" inputmode="decimal" aria-label="Longitude" placeholder="Longitude"></div>
              <div class="col-sm-4"><div class="input-group"><span class="input-group-text">Radius</span><input type="number" class="form-control" name="radius" min="20" max="5000" value="100" aria-label="Radius"><span class="input-group-text">m</span></div></div>
            </div>
            <div class="form-text"><span id="infoLokasi"></span> <a href="javascript:;" id="pakaiLokasi">Pakai lokasi saya sekarang</a> · <a href="#" target="_blank" rel="noopener" id="lihatPeta">Lihat di peta</a></div>
            <div class="form-check form-switch mt-3"><input class="form-check-input" type="checkbox" name="wajib_foto" value="1" id="sFoto"><label class="form-check-label" for="sFoto">Wajib foto wajah saat absen dari aplikasi mobile</label></div>
            <div class="form-check form-switch mt-2"><input class="form-check-input" type="checkbox" name="tolak_luar" value="1" id="sTolak"><label class="form-check-label" for="sTolak">Tolak absen dari luar radius</label></div>
            <div class="form-text">Bila tidak dicentang, absen dari luar radius tetap diterima dan ditandai di tab Harian. Bila dicentang, absen lewat web ikut ditolak karena tidak mengirim lokasi. Pastikan titik di peta sudah benar sebelum mengaktifkannya.</div>
          </div>
          <div class="mb-3" style="max-width:260px">
            <label class="form-label fw-semibold">Kuota cuti tahunan bawaan</label>
            <div class="input-group"><input type="number" class="form-control" name="kuota_cuti" min="0" max="60"><span class="input-group-text">hari</span></div>
            <div class="form-text">Untuk pegawai baru; kuota per pegawai bisa diubah di Data Pegawai.</div>
          </div>
          <div class="mb-3">
            <label class="form-label fw-semibold">Lembur dan potongan kehadiran di draft gaji</label>
            <div class="row g-2">
              <div class="col-sm-4"><label class="form-label small" for="tLembur">Upah lembur per jam</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control text-end uang" name="upah_lembur_jam" id="tLembur" inputmode="numeric" placeholder="0"></div></div>
              <div class="col-sm-4"><label class="form-label small" for="tAlpa">Potongan per hari alpa</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control text-end uang" name="potongan_alpa_hari" id="tAlpa" inputmode="numeric" placeholder="0"></div></div>
              <div class="col-sm-4"><label class="form-label small" for="tTelat">Potongan per menit telat</label><div class="input-group"><span class="input-group-text">Rp</span><input class="form-control text-end uang" name="potongan_telat_menit" id="tTelat" inputmode="numeric" placeholder="0"></div></div>
            </div>
            <div class="form-text">Dikosongkan = tidak dihitung otomatis. Berlaku untuk draft gaji yang dibuat setelah ini, dan tetap bisa diubah per pegawai selama masih draft.</div>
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
    const { api, kirim, sukses, esc, jam, durasi, badgeAbsen, STATUS_ABSEN, JENIS_CUTI, hariIni, bulanIni, namaBulan, angka, tombolUnduh } = HRD;
    let harian = [], rekap = [];
    const modal = new bootstrap.Modal(document.getElementById('mAbsen'));
    const f = document.getElementById('fAbsen');
    $('#abStatus').html(Object.entries(STATUS_ABSEN).map(([k, v]) => `<option value="${k}">${v}</option>`).join(''));
    const tglUrl = new URLSearchParams(location.search).get('tgl');
    $('#qTgl').val(/^\d{4}-\d{2}-\d{2}$/.test(tglUrl || '') ? tglUrl : hariIni());
    $('#qBulan').val(bulanIni());

    // ===== bukti absen dari aplikasi mobile: foto, lokasi, perangkat =====
    const mBukti = new bootstrap.Modal(document.getElementById('mBukti'));
    const urlFoto = b => `${HRD.API}?aksi=absensi_foto&id=${+b.id}`;
    const meter = m => m >= 1000 ? (m / 1000).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' km' : m + ' m';
    // hal yang perlu dicek HRD pada satu bukti absen
    function catatanBukti(b) {
      const c = [];
      if (b.dalam_area !== null && !+b.dalam_area) c.push(`Di luar area klinik (${meter(+b.jarak)})`);
      if (b.lat === null) c.push('Tanpa lokasi');
      if (!+b.ada_foto) c.push('Tanpa foto');
      else if (b.wajah !== null && !+b.wajah) c.push('Wajah tidak terdeteksi');
      if (b.perangkat_bersama) c.push('HP sama dengan ' + b.perangkat_bersama);
      if (+b.perangkat_baru) c.push('Perangkat baru');
      return c;
    }
    function selBukti(r, i) {
      const ada = ['masuk', 'pulang'].map(t => r.bukti && r.bukti[t]).filter(Boolean);
      if (!ada.length) return '<span class="hrd-kecil">-</span>';
      const c = [...new Set(ada.flatMap(catatanBukti))];
      return `<a href="javascript:;" class="a-bukti d-inline-flex align-items-center gap-1 text-reset" data-i="${i}" title="Lihat bukti absen">
        ${ada.map(b => +b.ada_foto ? `<img src="${urlFoto(b)}" alt="Foto absen ${b.tipe}" loading="lazy" style="width:34px;height:44px;object-fit:cover;border-radius:8px">` : '').join('')}
        <span class="small ms-1 ${c.length ? 'text-warning-emphasis' : 'text-success'}">${c.length ? esc(c[0]) + (c.length > 1 ? ` <b>+${c.length - 1}</b>` : '') : (ada.every(b => b.jarak === null) ? 'Lihat' : 'Di area klinik')}</span></a>`;
    }
    $(document).on('click', '.a-bukti', function() {
      const r = harian[$(this).data('i')];
      $('#bkJudul').text('Bukti absen · ' + r.nama);
      $('#bkIsi').html(['masuk', 'pulang'].map(t => {
        const b = r.bukti[t];
        const j = `<h6 class="fw-semibold">Absen ${t} ${jam(t === 'masuk' ? r.jam_masuk : r.jam_pulang)}</h6>`;
        if (!b) return `<div class="col-md-6">${j}<div class="text-muted small">Tidak ada bukti.</div></div>`;
        const baris = (l, v) => `<div class="d-flex justify-content-between gap-3 border-bottom py-2 small"><span class="text-muted">${l}</span><span class="text-end">${v}</span></div>`;
        const c = catatanBukti(b);
        return `<div class="col-md-6">${j}
          ${+b.ada_foto ? `<img src="${urlFoto(b)}" alt="Foto absen ${t}" class="w-100 mb-2" style="max-height:360px;object-fit:contain;background:#f4f7fa;border-radius:12px">` : ''}
          ${c.length ? `<div class="alert alert-warning py-2 px-3 small mb-2">${c.map(esc).join('<br>')}</div>` : ''}
          ${baris('Jarak ke klinik', b.jarak === null ? '-' : meter(+b.jarak))}
          ${baris('Lokasi', b.lat === null ? '-' : `<a target="_blank" rel="noopener" href="https://www.google.com/maps?q=${encodeURIComponent(b.lat + ',' + b.lng)}">Buka di peta</a>${b.akurasi === null ? '' : ` (akurasi ±${meter(+b.akurasi)})`}`)}
          ${baris('Perangkat', esc(b.perangkat || '-'))}
          ${baris('IP', esc(b.ip || '-'))}</div>`;
      }).join(''));
      mBukti.show();
    });

    // ===== harian =====
    async function muatHarian() {
      const j = await api({ aksi: 'absensi_harian', tanggal: $('#qTgl').val() });
      if (!j.success) { $('#tHarian').html(`<tr><td colspan="9" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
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
          <td>${selBukti(r, harian.indexOf(r))}</td>
          <td class="small">${esc(r.keterangan || '')}${sumber}</td>
          <td class="text-end"><button class="btn btn-sm btn-light a-edit" data-i="${harian.indexOf(r)}"><i class="fas fa-pen"></i></button></td></tr>`;
      }).join('') : '<tr><td colspan="9" class="text-center text-muted py-4">Belum ada pegawai aktif.</td></tr>');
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
      if (!j.success) { $('#tRekap').html(`<tr><td colspan="10" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
      rekap = j.data || [];
      const c = (v, w) => +v ? `<span class="text-${w} fw-semibold">${v}</span>` : '<span class="text-muted">0</span>';
      $('#tRekap').html(rekap.length ? rekap.map(r => `<tr>
          <td><div class="fw-semibold">${esc(r.nama)}${+r.aktif ? '' : ' <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>'}</div><div class="hrd-kecil">${esc([r.jabatan, r.unit].filter(Boolean).join(' · '))}</div></td>
          <td class="text-center">${r.jadwal}</td><td class="text-center">${c(r.hadir, 'success')}${+r.lupa_pulang ? `<div class="hrd-kecil">${r.lupa_pulang} tanpa pulang</div>` : ''}</td>
          <td class="text-center">${+r.telat_kali ? `<span class="text-warning fw-semibold">${r.telat_kali}x</span><div class="hrd-kecil">${r.telat_menit} mnt</div>` : '<span class="text-muted">0</span>'}</td>
          <td class="text-center">${c(r.izin, 'info')}</td><td class="text-center">${c(r.sakit, 'warning')}</td><td class="text-center">${c(r.cuti, 'primary')}</td>
          <td class="text-center">${c(r.alpa, 'danger')}</td><td class="text-end">${durasi(r.menit_kerja)}</td><td class="text-end">${+r.lembur_menit ? durasi(r.lembur_menit) : '<span class="text-muted">-</span>'}</td></tr>`).join('')
        : '<tr><td colspan="10" class="text-center text-muted py-4">Belum ada pegawai aktif.</td></tr>');
    }
    $('#tabRekap').on('shown.bs.tab', muatRekap);
    $('#qBulan').on('change', muatRekap);
    tombolUnduh('#bRekap', () => $('#qBulan').val() ? { jenis: 'rekap', bulan: $('#qBulan').val() } : null);

    // ===== pengaturan =====
    const fS = document.getElementById('fSet');
    $('#tabSet').on('shown.bs.tab', async () => {
      const j = await api({ aksi: 'setting_get' });
      if (!j.success) return;
      fS.ip_absen.value = j.data.ip_absen;
      fS.kuota_cuti.value = j.data.kuota_cuti;
      $('#ipAnda').text(j.ip_anda);
      Object.entries(j.gaji).forEach(([k, v]) => { fS[k].value = +v ? (+v).toLocaleString('id-ID') : ''; });
      const l = j.lokasi;
      satusehat = l.satusehat;
      fS.lat.value = l.sumber === 'hrd' ? l.lat : '';
      fS.lng.value = l.sumber === 'hrd' ? l.lng : '';
      fS.radius.value = l.radius;
      fS.wajib_foto.checked = l.wajib_foto;
      fS.tolak_luar.checked = l.tolak_luar;
      infoLokasi();
    });
    let satusehat = null;
    function infoLokasi() {
      const sendiri = fS.lat.value.trim() && fS.lng.value.trim();
      const t = sendiri ? fS.lat.value.trim() + ',' + fS.lng.value.trim() : satusehat ? satusehat.lat + ',' + satusehat.lng : '';
      $('#infoLokasi').text(sendiri ? 'Memakai titik yang diisi di sini.' : satusehat ? `Dikosongkan = memakai koordinat Satu Sehat (${satusehat.lat}, ${satusehat.lng}).` : 'Koordinat klinik belum ada, jadi jarak belum bisa dihitung.');
      $('#lihatPeta').toggleClass('d-none', !t).attr('href', 'https://www.google.com/maps?q=' + encodeURIComponent(t));
    }
    $(fS).on('input', '[name=lat],[name=lng]', infoLokasi);
    $(fS).on('input', '.uang', function() { const n = angka(this.value); this.value = n ? n.toLocaleString('id-ID') : ''; });
    $('#pakaiLokasi').on('click', () => {
      if (!navigator.geolocation) return Swal.fire('Gagal', 'Browser ini tidak mendukung lokasi.', 'error');
      navigator.geolocation.getCurrentPosition(p => {
        fS.lat.value = p.coords.latitude.toFixed(7);
        fS.lng.value = p.coords.longitude.toFixed(7);
        infoLokasi();
        if (p.coords.accuracy > 50) Swal.fire('Periksa titiknya', `Akurasi lokasi perangkat ini ±${Math.round(p.coords.accuracy)} m. Cek dengan "Lihat di peta", atau ambil dari HP di dalam klinik.`, 'warning');
      }, () => Swal.fire('Gagal', 'Lokasi tidak terbaca. Izinkan akses lokasi di browser.', 'error'), { enableHighAccuracy: true, timeout: 15000 });
    });
    $('#pakaiIp').on('click', () => {
      const ip = $('#ipAnda').text();
      if (ip && !fS.ip_absen.value.split(/\s+/).includes(ip)) fS.ip_absen.value = (fS.ip_absen.value.trim() + '\n' + ip).trim();
    });
    $(fS).on('submit', async function(e) {
      e.preventDefault();
      const h = await kirim({ aksi: 'setting_simpan', ip_absen: fS.ip_absen.value, kuota_cuti: fS.kuota_cuti.value,
        lat: fS.lat.value, lng: fS.lng.value, radius: fS.radius.value, wajib_foto: fS.wajib_foto.checked ? 1 : '', tolak_luar: fS.tolak_luar.checked ? 1 : '',
        upah_lembur_jam: angka(fS.upah_lembur_jam.value), potongan_alpa_hari: angka(fS.potongan_alpa_hari.value), potongan_telat_menit: angka(fS.potongan_telat_menit.value) });
      if (h) sukses(h.message);
    });

    muatHarian();
  })();
</script>
</body>

</html>
