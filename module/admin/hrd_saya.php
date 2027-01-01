<?php
$title = 'Absensi Saya';
$hrdJudul = 'Absensi & Cuti Saya';
$hrdSub = 'Absen masuk/pulang, lihat jadwal, ajukan cuti/izin, dan unduh slip gaji.';
$hrdIkon = 'fa-user-check';
$hrdSemuaRole = true;
$hrdCss = '
  .jam-besar{font-size:2.6rem;font-weight:700;letter-spacing:.02em;line-height:1}
  .btn-absen{min-width:170px;padding:12px 20px;font-size:1.05rem;border-radius:12px}
  .hari-chip{border:1px solid #eef0f4;border-radius:10px;padding:8px 6px;text-align:center;min-width:72px;font-size:.78rem}
  .hari-chip .k{display:inline-block;margin-top:4px;padding:1px 8px;border-radius:6px;color:#fff;font-weight:700}
';
ob_start(); ?>
<div class="modal fade" id="mCuti" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="fCuti">
      <div class="modal-header"><h5 class="modal-title">Ajukan Cuti / Izin</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-12"><label class="form-label">Jenis</label><select class="form-select" name="jenis" id="cJenis"></select></div>
          <div class="col-6"><label class="form-label">Mulai</label><input type="date" class="form-control" name="tgl_mulai" required></div>
          <div class="col-6"><label class="form-label">Selesai</label><input type="date" class="form-control" name="tgl_selesai" required></div>
          <div class="col-12"><label class="form-label">Alasan</label><textarea class="form-control" name="alasan" rows="3" maxlength="500" required></textarea></div>
          <div class="col-12 hrd-kecil" id="cInfo"></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Kirim Pengajuan</button></div>
    </form>
  </div>
</div>
<div class="modal fade" id="mPengajuan" tabindex="-1">
  <div class="modal-dialog">
    <form class="modal-content" id="fPengajuan" autocomplete="off">
      <div class="modal-header"><h5 class="modal-title">Koreksi Absensi / Lembur</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-6"><label class="form-label">Jenis</label><select class="form-select" name="jenis" id="pJenis"><option value="koreksi">Koreksi absensi</option><option value="lembur">Lembur</option></select></div>
          <div class="col-6"><label class="form-label">Tanggal</label><input type="date" class="form-control" name="tanggal" required></div>
          <div class="col-6"><label class="form-label" id="pMulai">Jam masuk</label><input type="time" class="form-control" name="jam_mulai"></div>
          <div class="col-6"><label class="form-label" id="pSelesai">Jam pulang</label><input type="time" class="form-control" name="jam_selesai"></div>
          <div class="col-12 hrd-kecil" id="pInfo"></div>
          <div class="col-12"><label class="form-label">Alasan</label><textarea class="form-control" name="alasan" rows="2" maxlength="500" required></textarea></div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" type="submit">Kirim Pengajuan</button></div>
    </form>
  </div>
</div>
<?php $hrdModal = ob_get_clean();
require '_hrd_atas.php'; ?>
<div id="belum" class="d-none">
  <div class="card hrd-card"><div class="card-body text-center py-5">
    <i class="fas fa-user-slash fa-2x text-muted mb-3"></i>
    <h5 class="fw-semibold">Akun Anda belum ditautkan ke data pegawai</h5>
    <div class="text-muted">Minta HRD/admin membuka <b>HRD &gt; Data Pegawai</b>, lalu memilih akun login Anda di tab Kepegawaian.</div>
    <a href="module/admin/hrd_pegawai" class="btn btn-primary mt-3 d-none" id="kePegawai">Buka Data Pegawai</a>
  </div></div>
</div>
<div id="isi" class="d-none">
  <div class="alert alert-warning d-none d-flex flex-wrap justify-content-between align-items-center gap-2" id="lupa"></div>
  <div class="row g-3 mb-3">
    <div class="col-lg-5">
      <div class="card hrd-card h-100">
        <div class="card-body text-center">
          <div class="hrd-kecil" id="tglHariIni"></div>
          <div class="jam-besar my-2" id="jam">--:--</div>
          <div class="mb-3" id="shiftInfo"></div>
          <div id="statusAbsen" class="mb-3"></div>
          <button class="btn btn-success btn-absen d-none" id="bMasuk"><i class="fas fa-sign-in-alt me-2"></i>Absen Masuk</button>
          <button class="btn btn-danger btn-absen d-none" id="bPulang"><i class="fas fa-sign-out-alt me-2"></i>Absen Pulang</button>
          <div class="small text-danger mt-3 d-none" id="ipInfo"></div>
        </div>
      </div>
    </div>
    <div class="col-lg-7">
      <div class="card hrd-card h-100">
        <div class="card-body">
          <div class="d-flex justify-content-between"><h5 class="fw-semibold mb-1" id="nama"></h5><span class="hrd-kecil" id="jabatan"></span></div>
          <div class="hrd-kecil mb-3">Bulan ini</div>
          <div class="row g-2 text-center mb-3" id="rekap"></div>
          <div class="fw-semibold small mb-2">Jadwal 7 hari ke depan</div>
          <div class="d-flex flex-wrap gap-2" id="jadwal"></div>
        </div>
      </div>
    </div>
  </div>
  <div class="row g-3">
    <div class="col-lg-7">
      <div class="card hrd-card">
        <div class="card-body">
          <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="fw-semibold mb-0">Riwayat absensi</h5>
            <div class="d-flex flex-wrap gap-2"><input type="month" class="form-control form-control-sm" id="rBulan" aria-label="Bulan" style="width:150px"><span class="d-flex gap-2" id="rUnduh"></span></div>
          </div>
          <div class="table-responsive"><table class="table hrd-table mb-0">
            <thead><tr><th>Tanggal</th><th>Shift</th><th>Status</th><th>Masuk</th><th>Pulang</th><th>Telat</th></tr></thead>
            <tbody id="riwayat"></tbody>
          </table></div>
        </div>
      </div>
    </div>
    <div class="col-lg-5">
      <div class="card hrd-card mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="fw-semibold mb-0">Cuti &amp; izin</h5>
            <button class="btn btn-sm btn-primary" id="bAjukan"><i class="fas fa-plus me-1"></i>Ajukan</button>
          </div>
          <div class="hrd-kecil mb-3" id="saldo"></div>
          <div id="cutiList"></div>
        </div>
      </div>
      <div class="card hrd-card mb-3">
        <div class="card-body">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="fw-semibold mb-0">Koreksi absensi &amp; lembur</h5>
            <button class="btn btn-sm btn-primary" id="bPengajuan"><i class="fas fa-plus me-1"></i>Ajukan</button>
          </div>
          <div id="pengajuanList"></div>
        </div>
      </div>
      <div class="card hrd-card">
        <div class="card-body">
          <h5 class="fw-semibold mb-3">Slip gaji</h5>
          <div id="slip"></div>
        </div>
      </div>
    </div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, tgl, jam, badgeAbsen, badgeCuti, JENIS_CUTI, HARI, BULAN, rupiah, namaBulan, hariIni, bulanIni, JENIS_PENGAJUAN, isiPengajuan, salahPengajuan, tombolUnduh } = HRD;
    const mPeng = new bootstrap.Modal(document.getElementById('mPengajuan')), fP = document.getElementById('fPengajuan');
    const mCuti = new bootstrap.Modal(document.getElementById('mCuti'));
    const fC = document.getElementById('fCuti');
    let D = null, selisih = 0; // selisih jam browser vs server
    $('#cJenis').html(Object.entries(JENIS_CUTI).map(([k, v]) => `<option value="${k}">${v}</option>`).join(''));

    setInterval(() => {
      const d = new Date(Date.now() + selisih);
      $('#jam').text(String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0') + ':' + String(d.getSeconds()).padStart(2, '0'));
      $('#tglHariIni').text(['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'][d.getDay()] + ', ' + d.getDate() + ' ' + BULAN[d.getMonth()] + ' ' + d.getFullYear());
    }, 1000);

    async function muat() {
      const j = await api({ aksi: 'saya' });
      if (!j.success) return Swal.fire('Gagal', j.message, 'error');
      if (!j.terdaftar) {
        $('#belum').removeClass('d-none');
        $('#kePegawai').toggleClass('d-none', !j.kelola);
        return;
      }
      D = j;
      selisih = new Date(j.server_waktu.replace(' ', 'T')).getTime() - Date.now();
      $('#isi').removeClass('d-none');
      $('#nama').text(j.pegawai.nama);
      $('#jabatan').text([j.pegawai.jabatan, j.pegawai.unit].filter(Boolean).join(' · '));

      const s = j.shift_hari_ini;
      $('#shiftInfo').html(s ? `<span class="badge" style="background:${esc(s.warna)}">${esc(s.kode)}</span> Shift ${esc(s.nama)} ${s.jam_masuk.slice(0, 5)}–${s.jam_pulang.slice(0, 5)}` : '<span class="hrd-kecil">Tidak ada jadwal shift hari ini</span>');
      const h = j.hari_ini, b = j.absen_terbuka;
      let st = '';
      if (b) st = `Masuk <b>${jam(b.jam_masuk)}</b>${b.tanggal !== hariIni() ? ' (kemarin)' : ''}${+b.telat_menit ? ` <span class="text-warning">· telat ${b.telat_menit} mnt</span>` : ''}`;
      else if (h && h.jam_pulang) st = `Masuk <b>${jam(h.jam_masuk)}</b> · Pulang <b>${jam(h.jam_pulang)}</b> <span class="text-success">· selesai</span>`;
      else if (h) st = 'Hari ini tercatat ' + badgeAbsen(h.status);
      $('#statusAbsen').html(st);
      $('#bMasuk').toggleClass('d-none', !!b || !!h);
      $('#bPulang').toggleClass('d-none', !b);
      $('#ipInfo').toggleClass('d-none', j.ip_boleh).text(`Absen hanya bisa dari jaringan klinik. IP Anda: ${j.ip}`);
      $('#bMasuk, #bPulang').prop('disabled', !j.ip_boleh);

      const r = j.rekap || {};
      const kotak = (n, l, w) => `<div class="col"><div class="border rounded py-2"><div class="fw-bold fs-5 text-${w}">${n || 0}</div><div class="hrd-kecil">${l}</div></div></div>`;
      $('#rekap').html(kotak(r.hadir, 'Hadir', 'success') + kotak(r.telat_kali, 'Telat', 'warning') + kotak((+r.izin || 0) + (+r.sakit || 0), 'Izin/Sakit', 'info') + kotak(r.cuti, 'Cuti', 'primary') + kotak(r.alpa, 'Alpa', 'danger'));

      const peta = {};
      j.jadwal.forEach(x => peta[x.tanggal] = x);
      let chip = '';
      for (let i = 0; i < 7; i++) {
        const d = new Date(Date.now() + selisih + i * 86400000);
        const t = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        const x = peta[t];
        chip += `<div class="hari-chip"><div>${HARI[d.getDay()]} ${d.getDate()}</div>${x ? (x.kode ? `<span class="k" style="background:${esc(x.warna)}" title="${esc(x.nama)} ${x.jam_masuk.slice(0, 5)}–${x.jam_pulang.slice(0, 5)}">${esc(x.kode)}</span><div class="hrd-kecil">${x.jam_masuk.slice(0, 5)}</div>` : '<span class="k bg-secondary">L</span>') : '<div class="hrd-kecil mt-1">-</div>'}</div>`;
      }
      $('#jadwal').html(chip);

      if ($('#rBulan').val() && $('#rBulan').val() !== bulanIni()) muatRiwayat(); else { $('#rBulan').val(bulanIni()); tampilRiwayat(j.riwayat); }

      const lp = j.lupa_pulang || [];
      $('#lupa').toggleClass('d-none', !lp.length).html(lp.length ? `<span>Anda belum absen pulang pada <b>${tgl(lp[0].tanggal)}</b>${lp.length > 1 ? ` dan ${lp.length - 1} hari lain` : ''}. Jam kerjanya belum terhitung.</span><button class="btn btn-sm btn-warning p-koreksi" data-t="${lp[0].tanggal}">Ajukan koreksi</button>` : '');
      $('#pengajuanList').html(j.pengajuan.length ? j.pengajuan.map(g => `<div class="d-flex justify-content-between align-items-start border-bottom py-2">
          <div><div class="fw-semibold small">${JENIS_PENGAJUAN[g.jenis]} · ${tgl(g.tanggal)}</div><div class="hrd-kecil">${isiPengajuan(g)}</div>${g.catatan ? `<div class="hrd-kecil">Catatan: ${esc(g.catatan)}</div>` : ''}</div>
          <div class="text-end">${badgeCuti(g.status)}${g.status === 'diajukan' ? `<div><a href="javascript:;" class="small text-danger p-batal" data-id="${g.id}">Batalkan</a></div>` : ''}</div></div>`).join('')
        : '<div class="text-muted small">Belum ada pengajuan.</div>');

      const sc = j.saldo_cuti;
      $('#saldo').html(`Cuti tahunan ${new Date().getFullYear()}: sisa <b>${sc.kuota - sc.pakai}</b> dari ${sc.kuota} hari${sc.tunggu ? ` (${sc.tunggu} hari menunggu persetujuan)` : ''}`);
      $('#cutiList').html(j.cuti.length ? j.cuti.map(c => `<div class="d-flex justify-content-between align-items-start border-bottom py-2">
          <div><div class="fw-semibold small">${esc(JENIS_CUTI[c.jenis] || c.jenis)} · ${c.hari} hari</div>
            <div class="hrd-kecil">${tgl(c.tgl_mulai)}${c.tgl_selesai !== c.tgl_mulai ? ' – ' + tgl(c.tgl_selesai) : ''}</div>
            ${c.catatan ? `<div class="hrd-kecil">Catatan: ${esc(c.catatan)}</div>` : ''}</div>
          <div class="text-end">${badgeCuti(c.status)}${c.status === 'diajukan' ? `<div><a href="javascript:;" class="small text-danger c-batal" data-id="${c.id}">Batalkan</a></div>` : ''}</div></div>`).join('')
        : '<div class="text-muted small">Belum ada pengajuan.</div>');

      $('#slip').html(j.slip.length ? j.slip.map(x => `<a class="d-flex justify-content-between border-bottom py-2 text-reset" target="_blank" href="module/admin/hrd_slip?id=${x.id}">
          <span><i class="fas fa-file-invoice text-primary me-2"></i>${esc(namaBulan(x.periode))}</span><span class="fw-semibold">${rupiah(x.gaji_bersih)}</span></a>`).join('')
        : '<div class="text-muted small">Belum ada slip gaji.</div>');
    }

    function tampilRiwayat(rows) {
      $('#riwayat').html(rows.length ? rows.map(a => `<tr><td>${tgl(a.tanggal)}</td><td>${esc(a.shift || '-')}</td><td>${badgeAbsen(a.status)}</td>
          <td>${jam(a.jam_masuk)}</td><td>${jam(a.jam_pulang)}</td><td>${+a.telat_menit ? `<span class="text-warning">${a.telat_menit} mnt</span>` : '-'}</td></tr>`).join('')
        : '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada absensi pada bulan ini.</td></tr>');
    }
    async function muatRiwayat() {
      const b = $('#rBulan').val();
      if (!b) return;
      const j = await api({ aksi: 'riwayat', bulan: b });
      if (j.success) tampilRiwayat(j.riwayat); else Swal.fire('Gagal', j.message, 'error');
    }
    $('#rBulan').on('change', muatRiwayat);
    tombolUnduh('#rUnduh', () => {
      const b = $('#rBulan').val();
      if (!b) return null;
      const [y, m] = b.split('-').map(Number);
      return { jenis: 'rincian', saya: 1, dari: b + '-01', sampai: b + '-' + String(new Date(y, m, 0).getDate()).padStart(2, '0') };
    });

    // ===== koreksi absensi & lembur =====
    function aturPengajuan() {
      const l = fP.jenis.value === 'lembur';
      $('#pMulai').text(l ? 'Mulai' : 'Jam masuk');
      $('#pSelesai').text(l ? 'Selesai' : 'Jam pulang');
      $('#pInfo').text(l ? 'Jam selesai lebih kecil dari jam mulai berarti selesai keesokan harinya.' : 'Isi hanya jam yang salah atau belum tercatat. Absensi berubah setelah disetujui HRD.');
    }
    function bukaPengajuan(jenis, t) { fP.reset(); fP.jenis.value = jenis; fP.tanggal.value = t || hariIni(); aturPengajuan(); mPeng.show(); }
    $('#pJenis').on('change', aturPengajuan);
    $('#bPengajuan').on('click', () => bukaPengajuan('koreksi'));
    $(document).on('click', '.p-koreksi', function() { bukaPengajuan('koreksi', $(this).data('t')); });
    $(fP).on('submit', async function(e) {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(fP)), salah = salahPengajuan(d);
      if (salah) return Swal.fire('Belum lengkap', salah, 'warning');
      const h = await kirim({ ...d, aksi: 'pengajuan_ajukan' });
      if (!h) return;
      mPeng.hide();
      sukses(h.message);
      muat();
    });
    $(document).on('click', '.p-batal', async function() {
      const r = await Swal.fire({ icon: 'warning', title: 'Batalkan pengajuan?', showCancelButton: true, confirmButtonText: 'Batalkan', cancelButtonText: 'Tidak' });
      if (r.isConfirmed && await kirim({ aksi: 'pengajuan_batal', id: $(this).data('id') })) muat();
    });

    async function absen(tipe) {
      const r = await Swal.fire({ icon: 'question', title: tipe === 'masuk' ? 'Absen masuk sekarang?' : 'Absen pulang sekarang?', text: 'Jam tercatat ' + $('#jam').text(), showCancelButton: true, confirmButtonText: 'Ya', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      const h = await kirim({ aksi: 'absen', tipe });
      if (!h) return;
      Swal.fire({ icon: 'success', title: h.message, timer: 2500, showConfirmButton: false });
      muat();
    }
    $('#bMasuk').on('click', () => absen('masuk'));
    $('#bPulang').on('click', () => absen('pulang'));

    function infoCuti() {
      if (!D) return;
      const sc = D.saldo_cuti;
      const m = fC.tgl_mulai.value, s = fC.tgl_selesai.value;
      const n = m && s && s >= m ? Math.round((new Date(s) - new Date(m)) / 86400000) + 1 : 0;
      $('#cInfo').html((n ? `${n} hari kalender. ` : '') + ($('#cJenis').val() === 'cuti_tahunan' ? `Sisa cuti tahunan ${sc.kuota - sc.pakai - sc.tunggu} hari.` : ''));
    }
    $('#cJenis, #fCuti input[type=date]').on('change', infoCuti);
    $('#bAjukan').on('click', () => { fC.reset(); fC.tgl_mulai.value = fC.tgl_selesai.value = hariIni(); infoCuti(); mCuti.show(); });
    $(fC).on('submit', async function(e) {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(fC));
      d.aksi = 'cuti_ajukan';
      const h = await kirim(d);
      if (!h) return;
      mCuti.hide();
      sukses(h.message);
      muat();
    });
    $(document).on('click', '.c-batal', async function() {
      const r = await Swal.fire({ icon: 'warning', title: 'Batalkan pengajuan?', showCancelButton: true, confirmButtonText: 'Batalkan', cancelButtonText: 'Tidak' });
      if (!r.isConfirmed) return;
      if (await kirim({ aksi: 'cuti_batal', id: $(this).data('id') })) muat();
    });

    muat();
  })();
</script>
</body>

</html>
