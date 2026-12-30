<?php
/**
 * Indikator kepatuhan: pemanfaatan antrean Mobile JKN.
 * Persentase kunjungan yang mengambil antrean lewat aplikasi Mobile JKN dibanding total kunjungan (target BPJS saat ini minimal 30%).
 * Merah bila di bawah target, hijau bila tercapai. Data & aturan hitung: controller/kepatuhan/kepatuhanController.php.
 */
$title = 'Indikator Mobile JKN';
require '../../controller/view.php';
$isSuper = ($_SESSION['roles'] ?? '') === 'superadmin';
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .kp-card { border: 0; border-radius: 14px; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); }
    .kp-utama { border-left: 6px solid #94a3b8; }
    .kp-utama.hijau { border-left-color: #16a34a; }
    .kp-utama.merah { border-left-color: #dc2626; }
    .kp-angka { font-size: 3rem; font-weight: 800; line-height: 1; }
    .hijau .kp-angka, .kp-hijau { color: #16a34a; }
    .merah .kp-angka, .kp-merah { color: #dc2626; }
    .kp-status { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; font-weight: 600; font-size: .85rem; }
    .kp-status.hijau { background: #dcfce7; color: #15803d; }
    .kp-status.merah { background: #fee2e2; color: #b91c1c; }
    .kp-status.abu { background: #f1f5f9; color: #64748b; }
    .kp-bar { position: relative; height: 14px; background: #f1f5f9; border-radius: 999px; overflow: visible; }
    .kp-bar .isi { height: 100%; border-radius: 999px; transition: width .4s; }
    .kp-bar .garis { position: absolute; top: -6px; bottom: -6px; width: 2px; background: #0f172a; }
    .kp-bar .garis span { position: absolute; top: -20px; left: 50%; transform: translateX(-50%); font-size: .7rem; white-space: nowrap; color: #334155; font-weight: 600; }
    .kp-kecil { font-size: .8rem; color: #7b8494; }
    .kp-stat .nilai { font-size: 1.4rem; font-weight: 700; }
    .kp-table th { font-size: .75rem; text-transform: uppercase; color: #7b8494; font-weight: 600; white-space: nowrap; }
    .kp-tren { display: flex; }
    .kp-tren .kol { flex: 1; min-width: 0; cursor: pointer; text-align: center; }
    .kp-tren .area { position: relative; height: 150px; display: flex; align-items: flex-end; justify-content: center; padding: 0 4px; border-bottom: 1px solid #e2e8f0; }
    .kp-tren .batang { position: relative; width: 100%; max-width: 40px; border-radius: 6px 6px 0 0; min-height: 2px; }
    .kp-tren .batang .pct { position: absolute; bottom: 100%; left: 50%; transform: translateX(-50%); font-size: .68rem; font-weight: 700; white-space: nowrap; padding-bottom: 2px; }
    .kp-tren .kol.aktif .batang { box-shadow: 0 0 0 2px #fff, 0 0 0 4px #0f172a; }
    .kp-tren .kol:hover .area { background: #f8fafc; }
    .kp-tren .garis-t { position: absolute; left: 0; right: 0; border-top: 2px dashed rgba(15, 23, 42, .45); pointer-events: none; z-index: 1; }
    .kp-tren .lbl { font-size: .68rem; color: #7b8494; margin-top: 4px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .kp-tren-ket { font-size: .7rem; font-weight: 600; color: #334155; }
    .bg-hijau { background: #22c55e; }
    .bg-merah { background: #ef4444; }
    .bg-abu { background: #cbd5e1; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1"><i class="fas fa-mobile-screen-button text-primary me-2"></i>Indikator Pemanfaatan Antrean Mobile JKN</h4>
              <div class="text-muted small">Indikator kepatuhan BPJS: persentase pasien yang mengambil antrean lewat aplikasi Mobile JKN dari total kunjungan. <span id="kpFaskesNama" class="fw-semibold"></span></div>
            </div>
            <div class="d-flex flex-wrap gap-2 align-items-center">
              <?php if ($isSuper): ?>
                <select id="kpFaskes" class="form-select form-select-sm" style="min-width:220px"><option value="">Pilih faskes…</option></select>
              <?php endif; ?>
              <input type="month" id="kpBulan" class="form-control form-control-sm" style="width:auto" value="<?= date('Y-m') ?>" max="<?= date('Y-m') ?>">
              <button class="btn btn-sm btn-outline-primary" id="kpBtnTarget"><i class="fas fa-bullseye me-1"></i>Atur Target</button>
            </div>
          </div>

          <div id="kpPesan" class="d-none"><div class="card kp-card"><div class="card-body text-center py-5 text-muted" id="kpPesanTeks"></div></div></div>

          <div id="kpIsi" class="d-none">
            <div class="row g-3 mb-3">
              <div class="col-lg-7">
                <div class="card kp-card kp-utama h-100" id="kpUtama">
                  <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2">
                      <div>
                        <div class="kp-kecil" id="kpPeriode"></div>
                        <div class="d-flex align-items-end gap-3 mt-1">
                          <div class="kp-angka" id="kpPersen">–</div>
                          <div class="pb-1"><span class="kp-status abu" id="kpStatus"></span></div>
                        </div>
                      </div>
                      <div class="text-end">
                        <div class="kp-kecil">Target BPJS</div>
                        <div class="fs-5 fw-bold" id="kpTargetTeks"></div>
                        <div class="kp-kecil" id="kpTargetInfo"></div>
                      </div>
                    </div>
                    <div class="kp-bar mt-4 mb-2"><div class="isi" id="kpBarIsi" style="width:0"></div><div class="garis" id="kpBarGaris"><span></span></div></div>
                    <div class="small mt-3" id="kpKeterangan"></div>
                  </div>
                </div>
              </div>
              <div class="col-lg-5">
                <div class="row g-3 h-100">
                  <div class="col-6"><div class="card kp-card kp-stat h-100"><div class="card-body"><div class="kp-kecil">Antrean via Mobile JKN</div><div class="nilai text-primary" id="kpMjkn">0</div></div></div></div>
                  <div class="col-6"><div class="card kp-card kp-stat h-100"><div class="card-body"><div class="kp-kecil" id="kpTotalLabel">Total kunjungan</div><div class="nilai" id="kpTotal">0</div></div></div></div>
                  <div class="col-6"><div class="card kp-card kp-stat h-100"><div class="card-body"><div class="kp-kecil">Daftar di loket / lainnya</div><div class="nilai text-secondary" id="kpNon">0</div></div></div></div>
                  <div class="col-6"><div class="card kp-card kp-stat h-100"><div class="card-body"><div class="kp-kecil">Kunjungan peserta BPJS</div><div class="nilai text-secondary" id="kpBpjs">0</div></div></div></div>
                </div>
              </div>
            </div>

            <div class="card kp-card mb-3">
              <div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h5 class="fw-semibold mb-0">Tren 12 bulan</h5>
                  <span class="kp-kecil"><span class="badge bg-hijau">&nbsp;</span> tercapai &nbsp; <span class="badge bg-merah">&nbsp;</span> di bawah target &nbsp; klik batang untuk membuka bulannya</span>
                </div>
                <div class="kp-tren" id="kpTren"></div>
                <div class="kp-tren-ket mt-2"><span style="display:inline-block;width:22px;border-top:2px dashed rgba(15,23,42,.45);vertical-align:middle"></span> garis target <span id="kpTrenTarget"></span> · skala 0–<span id="kpTrenMaks"></span>%</div>
              </div>
            </div>

            <div class="row g-3">
              <div class="col-lg-7">
                <div class="card kp-card">
                  <div class="card-body">
                    <h5 class="fw-semibold mb-2">Per hari</h5>
                    <div class="table-responsive" style="max-height:480px">
                      <table class="table table-sm kp-table align-middle mb-0">
                        <thead><tr><th>Tanggal</th><th class="text-end">Mobile JKN</th><th class="text-end">Total</th><th class="text-end">Persentase</th><th>Status</th></tr></thead>
                        <tbody id="kpHarian"></tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-lg-5">
                <div class="card kp-card">
                  <div class="card-body">
                    <h5 class="fw-semibold mb-2">Per poli</h5>
                    <div class="table-responsive" style="max-height:480px">
                      <table class="table table-sm kp-table align-middle mb-0">
                        <thead><tr><th>Poli</th><th class="text-end">MJKN</th><th class="text-end">Total</th><th class="text-end">%</th></tr></thead>
                        <tbody id="kpPoli"></tbody>
                      </table>
                    </div>
                  </div>
                </div>
                <div class="card kp-card mt-3">
                  <div class="card-body small">
                    <h6 class="fw-semibold">Cara hitung</h6>
                    <ul class="ps-3 mb-0">
                      <li>Pembilang: kunjungan yang antreannya diambil dari aplikasi Mobile JKN.</li>
                      <li>Pembagi: <span id="kpCaraPembagi">seluruh kunjungan rawat jalan</span> pada periode yang sama.</li>
                      <li>Hanya kunjungan yang sudah selesai dilayani yang dihitung; booking belum check-in, pasien belum selesai, kunjungan batal, dan rawat inap tidak dihitung.</li>
                      <li>Bandingkan dengan angka di aplikasi BPJS bila ada selisih; data BPJS yang menjadi acuan resmi.</li>
                    </ul>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="kpModalTarget" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
      <form class="modal-content" id="kpFormTarget">
        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-bullseye me-2 text-primary"></i>Target Indikator Mobile JKN</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <label class="form-label" for="kpInTarget">Target minimal (%)</label>
          <div class="input-group mb-1"><input type="number" class="form-control" id="kpInTarget" min="1" max="100" step="0.01" required><span class="input-group-text">%</span></div>
          <div class="kp-kecil mb-3">Ketentuan BPJS saat ini: minimal 30%. Ubah bila BPJS menetapkan target lain.</div>
          <label class="form-label">Pembagi (total kunjungan)</label>
          <div class="form-check"><input class="form-check-input" type="radio" name="kpPembagi" id="kpPbSemua" value="semua"><label class="form-check-label" for="kpPbSemua">Semua kunjungan rawat jalan</label></div>
          <div class="form-check"><input class="form-check-input" type="radio" name="kpPembagi" id="kpPbBpjs" value="bpjs"><label class="form-check-label" for="kpPbBpjs">Hanya kunjungan peserta BPJS</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary" id="kpBtnSimpanTarget" data-vs-lewati>Simpan</button></div>
      </form>
    </div>
  </div>

  <?php require 'library.php'; ?>
  <script>
    (function() {
      const API = 'controller/kepatuhan/kepatuhanController.php';
      const isSuper = <?= $isSuper ? 'true' : 'false' ?>;
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const num = n => (+n || 0).toLocaleString('id-ID');
      const pct = p => p == null ? '–' : p.toLocaleString('id-ID', { minimumFractionDigits: 1, maximumFractionDigits: 1 }) + '%';
      const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      const namaBulan = b => { const [y, m] = b.split('-'); return BULAN[+m - 1] + ' ' + y; };
      const warna = r => r.persen == null ? 'abu' : r.tercapai ? 'hijau' : 'merah';
      const modal = new bootstrap.Modal(document.getElementById('kpModalTarget'));
      let terakhir = null;

      function pesan(teks) {
        $('#kpIsi').addClass('d-none');
        $('#kpPesan').removeClass('d-none');
        $('#kpPesanTeks').html(teks);
      }

      function param() {
        const p = { aksi: 'data', bulan: $('#kpBulan').val() };
        if (isSuper) p.id_customer = $('#kpFaskes').val();
        return p;
      }

      function muat() {
        if (isSuper && !$('#kpFaskes').val()) return pesan('Pilih faskes terlebih dahulu.');
        $.getJSON(API, param()).done(tampil).fail(x => pesan(esc((x.responseJSON && x.responseJSON.message) || 'Gagal memuat data.')));
      }

      function tampil(d) {
        if (!d.success) return pesan(esc(d.message || 'Gagal memuat data.'));
        terakhir = d;
        $('#kpPesan').addClass('d-none');
        $('#kpIsi').removeClass('d-none');
        const r = d.ringkasan, t = d.target.target, w = warna(r);
        $('#kpFaskesNama').text(d.faskes.nama ? '· ' + d.faskes.nama : '');
        $('#kpUtama').removeClass('hijau merah').addClass(w === 'abu' ? '' : w);
        $('#kpPeriode').text('Periode ' + namaBulan(d.periode.bulan));
        $('#kpPersen').text(pct(r.persen));
        $('#kpStatus').attr('class', 'kp-status ' + w).html(w === 'hijau' ? '<i class="fas fa-circle-check"></i> Target tercapai'
          : w === 'merah' ? '<i class="fas fa-circle-exclamation"></i> Di bawah target' : 'Belum ada kunjungan');
        $('#kpTargetTeks').text('≥ ' + pct(t));
        $('#kpTargetInfo').text(d.target.bawaan ? 'ketentuan bawaan' : 'diatur ' + (d.target.diubah_oleh || ''));
        $('#kpBarIsi').css('width', Math.min(100, r.persen || 0) + '%').attr('class', 'isi bg-' + w);
        $('#kpBarGaris').css('left', Math.min(100, t) + '%').find('span').text('target ' + pct(t));
        $('#kpKeterangan').html(r.total === 0 ? 'Belum ada kunjungan pada periode ini.'
          : `<b>${num(r.mjkn)}</b> dari <b>${num(r.total)}</b> kunjungan mengambil antrean lewat Mobile JKN. ` +
            (r.tercapai ? '<span class="kp-hijau fw-semibold">Target sudah tercapai.</span>'
              : `<span class="kp-merah fw-semibold">Butuh ${num(r.kurang)} kunjungan lagi via Mobile JKN</span> (dari total kunjungan yang sama) untuk mencapai ${pct(t)}. Arahkan pasien BPJS mendaftar lewat aplikasi Mobile JKN sebelum datang.`));
        const semua = d.target.pembagi !== 'bpjs';
        $('#kpMjkn').text(num(r.mjkn));
        $('#kpTotal').text(num(r.total));
        $('#kpTotalLabel').text(semua ? 'Total kunjungan' : 'Total kunjungan BPJS');
        $('#kpNon').text(num(r.non_mjkn));
        $('#kpBpjs').text(num(r.kunjungan_bpjs));
        $('#kpCaraPembagi').text(semua ? 'seluruh kunjungan rawat jalan' : 'kunjungan rawat jalan peserta BPJS');

        // tren
        // skala: cukup tinggi untuk target & nilai tertinggi, dibulatkan ke atas per 10%, maks 100%
        const maks = Math.min(100, Math.max(10, Math.ceil(Math.max(t * 1.5, ...d.tren.map(b => b.persen || 0)) / 10) * 10));
        const tinggi = p => Math.min(100, (p || 0) / maks * 100);
        $('#kpTrenTarget').text(pct(t));
        $('#kpTrenMaks').text(maks);
        $('#kpTren').html(d.tren.map(b => `<div class="kol${b.bulan === d.periode.bulan ? ' aktif' : ''}" data-bulan="${esc(b.bulan)}" title="${esc(namaBulan(b.bulan))}: ${num(b.mjkn)} dari ${num(b.total)} kunjungan">
            <div class="area"><div class="garis-t" style="bottom:${tinggi(t)}%"></div>
              <div class="batang bg-${warna(b)}" style="height:${b.persen == null ? 0 : Math.max(1.5, tinggi(b.persen))}%"><span class="pct ${b.tercapai ? 'kp-hijau' : 'kp-merah'}">${b.persen == null ? '' : pct(b.persen)}</span></div></div>
            <div class="lbl">${esc(namaBulan(b.bulan))}</div></div>`).join(''));

        const badge = x => x.persen == null ? '<span class="kp-status abu">-</span>'
          : `<span class="kp-status ${warna(x)}">${x.tercapai ? 'Tercapai' : 'Di bawah'}</span>`;
        $('#kpHarian').html(d.harian.length ? d.harian.slice().reverse().map(h => `<tr>
            <td class="text-nowrap">${esc(new Date(h.tanggal + 'T00:00').toLocaleDateString('id-ID', { weekday: 'short', day: '2-digit', month: 'short' }))}</td>
            <td class="text-end">${num(h.mjkn)}</td><td class="text-end">${num(h.total)}</td>
            <td class="text-end fw-semibold ${h.tercapai ? 'kp-hijau' : 'kp-merah'}">${pct(h.persen)}</td><td>${badge(h)}</td></tr>`).join('')
          : '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada kunjungan.</td></tr>');
        $('#kpPoli').html(d.poli.length ? d.poli.map(p => `<tr><td>${esc(p.poli)}</td><td class="text-end">${num(p.mjkn)}</td><td class="text-end">${num(p.total)}</td>
            <td class="text-end fw-semibold ${p.tercapai ? 'kp-hijau' : 'kp-merah'}">${pct(p.persen)}</td></tr>`).join('')
          : '<tr><td colspan="4" class="text-center text-muted py-4">-</td></tr>');
      }

      $('#kpTren').on('click', '.kol', function() {
        const b = $(this).data('bulan');
        if (b && b <= $('#kpBulan').attr('max')) { $('#kpBulan').val(b); muat(); }
      });
      $('#kpBulan').on('change', muat);

      $('#kpBtnTarget').on('click', function() {
        if (!terakhir) return;
        $('#kpInTarget').val(terakhir.target.target);
        $(terakhir.target.pembagi === 'bpjs' ? '#kpPbBpjs' : '#kpPbSemua').prop('checked', true);
        modal.show();
      });
      $('#kpFormTarget').on('submit', function(e) {
        e.preventDefault();
        const b = $('#kpBtnSimpanTarget').prop('disabled', true);
        const data = { aksi: 'target', target: $('#kpInTarget').val(), pembagi: $('input[name=kpPembagi]:checked').val() || 'semua' };
        if (isSuper) data.id_customer = $('#kpFaskes').val();
        $.post(API, data, null, 'json').done(d => {
          if (!d.success) return Swal.fire('Gagal', d.message, 'error');
          modal.hide();
          Swal.fire({ icon: 'success', title: 'Target disimpan', timer: 1400, showConfirmButton: false });
          muat();
        }).fail(x => Swal.fire('Gagal', (x.responseJSON && x.responseJSON.message) || 'Gagal menyimpan target.', 'error'))
          .always(() => b.prop('disabled', false));
      });

      if (isSuper) {
        $.getJSON(API, { aksi: 'faskes' }).done(d => {
          if (!d.success) return;
          $('#kpFaskes').append(d.data.map(f => `<option value="${esc(f.id_customer)}">${esc(f.clinic_name)}</option>`).join('')).on('change', muat);
        });
      }
      muat();
    })();
  </script>
</body>

</html>
