<?php
$title = 'Laporan HRD';
$hrdJudul = 'Laporan HRD';
$hrdSub = 'Unduh PDF dengan kop klinik atau Excel. Angkanya sama dengan laporan di aplikasi mobile.';
$hrdIkon = 'fa-file-alt';
require '_hrd_atas.php'; ?>
<div class="row g-3">
  <?php foreach ([
    ['rekap', 'Rekap absensi bulanan', 'Hadir, telat, izin, sakit, cuti, alpa, jam kerja, dan lembur tiap pegawai.', 'bulan', true],
    ['rincian', 'Rincian absensi', 'Jam masuk dan pulang per tanggal, telat, jam kerja, lokasi, dan keterangan.', 'rentang', true],
    ['cuti', 'Cuti dan izin', 'Semua pengajuan beserta status dan siapa yang memutuskan.', 'rentang', true],
    ['lembur', 'Lembur', 'Jam mulai, selesai, lama, dan status persetujuan.', 'rentang', true],
    ['jadwal', 'Jadwal shift', 'Jadwal sebulan semua pegawai aktif, siap ditempel.', 'bulan', false],
    ['pegawai', 'Daftar pegawai', 'Jabatan, status kerja, dan masa berlaku STR/SIP. Tanpa NIK dan gaji.', '', false],
    ['gaji', 'Rekap penggajian', 'Gaji pokok, tunjangan, potongan, dan gaji bersih per periode.', 'gaji', false],
  ] as [$kode, $nama, $ket, $filter, $perPegawai]): ?>
    <div class="col-md-6 col-xl-4">
      <div class="card hrd-card h-100 mb-0">
        <form class="card-body d-flex flex-column gap-2" data-lap="<?= $kode ?>">
          <h5 class="fw-semibold mb-0"><?= $nama ?></h5>
          <div class="hrd-kecil mb-1"><?= $ket ?></div>
          <?php if ($filter === 'bulan'): ?>
            <input type="month" class="form-control form-control-sm" name="bulan" aria-label="Bulan">
          <?php elseif ($filter === 'rentang'): ?>
            <div class="d-flex gap-2 align-items-center"><input type="date" class="form-control form-control-sm px-2" style="min-width:0" name="dari" aria-label="Dari tanggal"><span class="hrd-kecil">s/d</span><input type="date" class="form-control form-control-sm px-2" style="min-width:0" name="sampai" aria-label="Sampai tanggal"></div>
          <?php elseif ($filter === 'gaji'): ?>
            <select class="form-select form-select-sm" name="id" aria-label="Periode gaji"></select>
          <?php endif;
          if ($perPegawai): ?>
            <select class="form-select form-select-sm l-pegawai" name="id_pegawai" aria-label="Pegawai"><option value="">Semua pegawai</option></select>
          <?php endif; ?>
          <div class="d-flex gap-2 mt-auto pt-2 l-tombol"></div>
        </form>
      </div>
    </div>
  <?php endforeach; ?>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (async function() {
    const { api, esc, namaBulan, bulanIni, hariIni, tombolUnduh } = HRD;
    $('[name=bulan]').val(bulanIni());
    $('[name=dari]').val(bulanIni() + '-01');
    $('[name=sampai]').val(hariIni());
    $('[data-lap]').on('submit', e => e.preventDefault()).each(function() {
      const f = this;
      tombolUnduh($(f).find('.l-tombol'), () => {
        const d = Object.fromEntries(new FormData(f));
        const kosong = ['bulan', 'dari', 'sampai', 'id'].find(k => k in d && !d[k]);
        if (kosong || (f.dataset.lap === 'gaji' && !d.id)) { Swal.fire('Belum lengkap', f.dataset.lap === 'gaji' ? 'Belum ada periode penggajian.' : 'Pilih periodenya dulu.', 'warning'); return null; }
        return { ...d, jenis: f.dataset.lap };
      });
    });
    const [p, g] = await Promise.all([api({ aksi: 'pegawai_list' }), api({ aksi: 'gaji_list' })]);
    if (p.success) $('.l-pegawai').append(p.data.map(x => `<option value="${x.id}">${esc(x.nama)}${+x.aktif ? '' : ' (nonaktif)'}</option>`).join(''));
    if (g.success) $('[name=id]').html(g.data.map(x => `<option value="${x.id}">${esc(namaBulan(x.periode))}${x.status === 'final' ? '' : ' (draft)'}</option>`).join('') || '<option value="">Belum ada penggajian</option>');
  })();
</script>
</body>

</html>
