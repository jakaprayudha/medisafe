<?php
$title = 'HRD Dashboard';
$hrdJudul = 'Dashboard HRD';
$hrdSub = 'Ringkasan pegawai, kehadiran hari ini, pengajuan cuti, dan dokumen STR/SIP yang akan habis.';
$hrdIkon = 'fa-chart-pie';
require '_hrd_atas.php';
?>
<div class="row g-3 mb-3">
  <div class="col-6 col-lg-3"><a href="module/admin/hrd_pegawai" class="text-reset"><div class="hrd-stat"><div class="n text-primary" id="sPegawai">-</div><div class="l">Pegawai aktif</div></div></a></div>
  <div class="col-6 col-lg-3"><a href="module/admin/hrd_absensi" class="text-reset"><div class="hrd-stat"><div class="n text-success" id="sHadir">-</div><div class="l">Hadir hari ini <span id="sTelat"></span></div></div></a></div>
  <div class="col-6 col-lg-3"><a href="module/admin/hrd_jadwal" class="text-reset"><div class="hrd-stat"><div class="n text-info" id="sJadwal">-</div><div class="l">Terjadwal hari ini <span id="sBelum"></span></div></div></a></div>
  <div class="col-6 col-lg-3"><a href="module/admin/hrd_cuti" class="text-reset"><div class="hrd-stat"><div class="n text-warning" id="sCuti">-</div><div class="l">Cuti/izin menunggu persetujuan</div></div></a></div>
  <div class="col-12"><a href="module/admin/hrd_pengajuan" class="text-reset d-none" id="kPengajuan"><div class="hrd-stat d-flex align-items-center gap-3 py-3"><i class="fas fa-clipboard-check text-warning"></i><span><b id="sPengajuan"></b> pengajuan koreksi absensi atau lembur menunggu persetujuan</span></div></a></div>
</div>
<div class="card hrd-card d-none" id="kLupa">
  <div class="card-body">
    <h5 class="fw-semibold mb-1">Belum absen pulang (7 hari terakhir)</h5>
    <div class="hrd-kecil mb-3">Jam kerjanya belum terhitung. Koreksi di menu Absensi, atau minta pegawai mengajukan koreksi.</div>
    <div class="table-responsive"><table class="table hrd-table mb-0"><thead><tr><th>Pegawai</th><th>Tanggal</th><th>Masuk</th><th></th></tr></thead><tbody id="tLupa"></tbody></table></div>
  </div>
</div>
<div class="card hrd-card">
  <div class="card-body">
    <h5 class="fw-semibold mb-1">STR / SIP habis dalam 60 hari</h5>
    <div class="hrd-kecil mb-3">Termasuk yang sudah lewat masa berlaku. Perbarui di Data Pegawai.</div>
    <div class="table-responsive">
      <table class="table hrd-table mb-0">
        <thead><tr><th>Pegawai</th><th>STR</th><th>Berlaku s/d</th><th>SIP</th><th>Berlaku s/d</th></tr></thead>
        <tbody id="tDok"><tr><td colspan="5" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
      </table>
    </div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (async function() {
    const { api, esc, tgl, jam, hariIni } = HRD;
    const j = await api({ aksi: 'ringkasan' });
    if (!j.success) { $('#tDok').html(`<tr><td colspan="5" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
    $('#sPegawai').text(j.pegawai_aktif);
    $('#sHadir').text(j.hadir_hari_ini);
    $('#sJadwal').text(j.jadwal_hari_ini);
    $('#sCuti').text(j.cuti_menunggu);
    if (+j.telat_hari_ini) $('#sTelat').text('(' + j.telat_hari_ini + ' terlambat)');
    if (+j.belum_absen) $('#sBelum').text('(' + j.belum_absen + ' belum absen)');
    if (+j.pengajuan_menunggu) { $('#sPengajuan').text(j.pengajuan_menunggu); $('#kPengajuan').removeClass('d-none'); }
    if (j.lupa_pulang.length) {
      $('#kLupa').removeClass('d-none');
      $('#tLupa').html(j.lupa_pulang.map(x => `<tr><td>${esc(x.nama)}</td><td>${tgl(x.tanggal)}</td><td>${jam(x.jam_masuk)}</td><td class="text-end"><a class="btn btn-sm btn-light" href="module/admin/hrd_absensi?tgl=${x.tanggal}">Koreksi</a></td></tr>`).join(''));
    }
    const batas = hariIni();
    const sel = d => !d ? '-' : `<span class="${d < batas ? 'text-danger fw-semibold' : 'text-warning fw-semibold'}">${tgl(d)}${d < batas ? ' (lewat)' : ''}</span>`;
    $('#tDok').html(j.dokumen_habis.length ? j.dokumen_habis.map(p => `<tr>
        <td><a href="module/admin/hrd_pegawai?id=${p.id}">${esc(p.nama)}</a></td>
        <td>${esc(p.no_str || '-')}</td><td>${sel(p.str_berlaku)}</td>
        <td>${esc(p.no_sip || '-')}</td><td>${sel(p.sip_berlaku)}</td></tr>`).join('')
      : '<tr><td colspan="5" class="text-center text-muted py-4">Tidak ada dokumen yang akan habis.</td></tr>');
  })();
</script>
</body>

</html>
