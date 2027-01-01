/* Helper bersama halaman HRD (module/admin/hrd_*.php). API: controller/hrd/hrdController.php */
window.HRD = (function () {
  const API = 'controller/hrd/hrdController.php';
  const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
  const JENIS_CUTI = { cuti_tahunan: 'Cuti tahunan', cuti_khusus: 'Cuti khusus', izin: 'Izin', sakit: 'Sakit' };
  const STATUS_ABSEN = { hadir: 'Hadir', izin: 'Izin', sakit: 'Sakit', cuti: 'Cuti', alpa: 'Alpa', libur: 'Libur' };
  const STATUS_KERJA = { tetap: 'Tetap', kontrak: 'Kontrak', honorer: 'Honorer', magang: 'Magang/PKL', mitra: 'Mitra' };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  }
  function api(d, post) {
    const o = { cache: 'no-store', credentials: 'same-origin' };
    let url = API;
    if (post) { o.method = 'POST'; o.body = new URLSearchParams(d); } else url += '?' + new URLSearchParams(d);
    return fetch(url, o).then(r => r.json().catch(() => ({ success: false, message: 'Respons server tidak valid (HTTP ' + r.status + ')' })))
      .catch(() => ({ success: false, message: 'Tidak bisa terhubung ke server.' }));
  }
  /** POST + tampilkan pesan gagal; kembalikan respons bila berhasil, null bila gagal */
  async function kirim(d) {
    const h = await api(d, true);
    if (!h.success) { Swal.fire('Gagal', h.message || 'Terjadi kesalahan', 'error'); return null; }
    return h;
  }
  function sukses(pesan) {
    Swal.fire({ icon: 'success', title: pesan || 'Tersimpan', timer: 1400, showConfirmButton: false });
  }
  function rupiah(n) {
    return 'Rp ' + (Number(n) || 0).toLocaleString('id-ID');
  }
  function angka(v) {
    return parseInt(String(v == null ? '' : v).replace(/[^0-9]/g, ''), 10) || 0;
  }
  function tgl(s) {
    if (!s) return '-';
    const d = new Date(String(s).slice(0, 10) + 'T00:00:00');
    if (isNaN(d)) return esc(s);
    return d.getDate() + ' ' + BULAN[d.getMonth()].slice(0, 3) + ' ' + d.getFullYear();
  }
  function jam(s) {
    return s ? String(s).slice(11, 16) || String(s).slice(0, 5) : '-';
  }
  function namaBulan(ym) {
    const [y, m] = String(ym).split('-');
    return BULAN[(+m || 1) - 1] + ' ' + y;
  }
  function bulanIni() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
  }
  function hariIni() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }
  function durasi(menit) {
    menit = +menit || 0;
    return Math.floor(menit / 60) + 'j ' + (menit % 60) + 'm';
  }
  function badgeCuti(st) {
    const m = { diajukan: ['warning', 'Menunggu'], disetujui: ['success', 'Disetujui'], ditolak: ['danger', 'Ditolak'], dibatalkan: ['secondary', 'Dibatalkan'] }[st] || ['secondary', st];
    return `<span class="badge bg-${m[0]}-subtle text-${m[0]}">${esc(m[1])}</span>`;
  }
  function badgeAbsen(st) {
    const w = { hadir: 'success', izin: 'info', sakit: 'warning', cuti: 'primary', alpa: 'danger', libur: 'secondary' }[st] || 'secondary';
    return `<span class="badge bg-${w}-subtle text-${w}">${esc(STATUS_ABSEN[st] || st)}</span>`;
  }
  /** Unduh laporan dari controller/hrd/laporan.php; pesan gagal dari server ditampilkan. d: { jenis, format, ... } */
  async function unduh(d, tombol) {
    const t = tombol && $(tombol).prop('disabled', true);
    try {
      const r = await fetch('controller/hrd/laporan.php?' + new URLSearchParams(d), { cache: 'no-store', credentials: 'same-origin' });
      if (!r.ok || !/pdf|spreadsheet/.test(r.headers.get('Content-Type') || '')) {
        const j = await r.json().catch(() => ({}));
        throw new Error(j.message || 'Laporan gagal dibuat (HTTP ' + r.status + ').');
      }
      const a = document.createElement('a');
      a.href = URL.createObjectURL(await r.blob());
      a.download = (/filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '') || [])[1] || 'laporan-hrd.' + d.format;
      a.click();
      setTimeout(() => URL.revokeObjectURL(a.href), 60000);
    } catch (e) {
      Swal.fire('Gagal', e.message || 'Tidak bisa terhubung ke server.', 'error');
    } finally {
      if (t) t.prop('disabled', false);
    }
  }
  /** Dua tombol PDF & Excel. isi() mengembalikan parameter laporan, atau null untuk membatalkan. */
  function tombolUnduh(wadah, isi) {
    $(wadah).html('<button type="button" class="btn btn-sm btn-outline-danger" data-unduh="pdf"><i class="fas fa-file-pdf me-1"></i>PDF</button> <button type="button" class="btn btn-sm btn-outline-success" data-unduh="xlsx"><i class="fas fa-file-excel me-1"></i>Excel</button>')
      .off('click.unduh').on('click.unduh', '[data-unduh]', function () { const d = isi(); if (d) unduh({ ...d, format: $(this).data('unduh') }, this); });
  }

  const JENIS_PENGAJUAN = { koreksi: 'Koreksi absensi', lembur: 'Lembur' };
  /** isi pengajuan koreksi/lembur dalam satu baris (sudah aman untuk HTML) */
  function isiPengajuan(g) {
    if (g.jenis === 'lembur') return `${jam(g.jam_mulai)}–${jam(g.jam_selesai)} (${durasi(g.menit)})`;
    return [g.jam_mulai && 'masuk ' + jam(g.jam_mulai), g.jam_selesai && 'pulang ' + jam(g.jam_selesai)].filter(Boolean).join(', ');
  }
  /** periksa isian koreksi/lembur sebelum dikirim; mengembalikan pesan kesalahan atau '' */
  function salahPengajuan(d) {
    if (d.jenis === 'lembur' && (!d.jam_mulai || !d.jam_selesai)) return 'Isi jam mulai dan jam selesai lembur.';
    if (d.jenis === 'koreksi' && !d.jam_mulai && !d.jam_selesai) return 'Isi jam masuk atau jam pulang yang benar.';
    return '';
  }

  return { JENIS_PENGAJUAN, isiPengajuan, salahPengajuan, unduh, tombolUnduh, API, BULAN, HARI, JENIS_CUTI, STATUS_ABSEN, STATUS_KERJA, esc, api, kirim, sukses, rupiah, angka, tgl, jam, namaBulan, bulanIni, hariIni, durasi, badgeCuti, badgeAbsen };
})();
