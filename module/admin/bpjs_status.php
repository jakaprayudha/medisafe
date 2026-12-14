<?php
$title = 'Status Koneksi BPJS';
require '../../controller/view.php';
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .bs-card { border: 0; border-radius: 14px; box-shadow: 0 1px 3px rgba(15, 23, 42, .06); }
    .bs-layanan { border-left: 5px solid #94a3b8; }
    .bs-layanan.ok { border-left-color: #16a34a; }
    .bs-layanan.lambat { border-left-color: #f59e0b; }
    .bs-layanan.error { border-left-color: #dc2626; }
    .bs-status { font-size: 1.25rem; font-weight: 700; }
    .bs-kecil { font-size: .8rem; color: #7b8494; }
    .bs-table th { font-size: .75rem; text-transform: uppercase; color: #7b8494; font-weight: 600; white-space: nowrap; }
    .bs-tips li { margin-bottom: 6px; }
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
              <h4 class="fw-semibold mb-1"><i class="fas fa-plug-circle-check text-primary me-2"></i>Status Koneksi BPJS</h4>
              <div class="text-muted small">Pemeriksaan otomatis tiap 5 menit ke PCare dan Antrean Online. Status juga tampil di navbar.</div>
            </div>
            <button class="btn btn-primary" id="btnCek"><i class="fas fa-rotate me-1"></i>Cek Sekarang</button>
          </div>

          <div id="bsTidak" class="d-none">
            <div class="card bs-card"><div class="card-body text-center py-5 text-muted" id="bsTidakTeks"></div></div>
          </div>

          <div id="bsIsi" class="d-none">
            <div class="row g-3 mb-3" id="bsLayanan"></div>
            <div class="row g-3">
              <div class="col-lg-8">
                <div class="card bs-card">
                  <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                      <h5 class="fw-semibold mb-0">Riwayat pemeriksaan</h5>
                      <span class="bs-kecil" id="bsRingkas"></span>
                    </div>
                    <div class="table-responsive" style="max-height:520px">
                      <table class="table table-sm bs-table align-middle mb-0">
                        <thead><tr><th>Waktu</th><th>Layanan</th><th>Status</th><th class="text-end">Respons</th><th>Keterangan</th><th>Oleh</th></tr></thead>
                        <tbody id="bsRiwayat"></tbody>
                      </table>
                    </div>
                  </div>
                </div>
              </div>
              <div class="col-lg-4">
                <div class="card bs-card">
                  <div class="card-body">
                    <h5 class="fw-semibold mb-3">Bila ada gangguan</h5>
                    <ul class="bs-tips small ps-3 mb-0">
                      <li><b>Timeout / tidak merespons</b>: biasanya gangguan di server BPJS. Cek ulang beberapa menit lagi; pelayanan tetap jalan, kirim data ke PCare menyusul.</li>
                      <li><b>DNS / tidak bisa terhubung</b>: periksa koneksi internet server klinik.</li>
                      <li><b>BPJS menolak (kredensial)</b>: cons id, secret key, user key, atau user/password PCare salah, kedaluwarsa, atau akun PCare terkunci. Perbarui di <a href="module/admin/setting_bpjs">Setting BPJS</a> (admin).</li>
                      <li><b>Timestamp</b>: jam server tidak sinkron; hubungi tim IT.</li>
                      <li><b>Lambat</b>: respons di atas 5 detik. Layanan masih bisa dipakai, tapi pendaftaran bisa terasa lama.</li>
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

  <?php require 'library.php'; ?>
  <script>
    (function() {
      const API = 'controller/master/bpjsStatusController.php';
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const LABEL = { ok: ['Normal', 'success'], lambat: ['Lambat', 'warning'], error: ['Gangguan', 'danger'], memeriksa: ['Memeriksa…', 'info'], belum_diatur: ['Belum diatur', 'secondary'] };
      const NAMA = { pcare: 'PCare', antrol: 'Antrean Online' };
      const badge = s => { const l = LABEL[s] || [s, 'secondary']; return `<span class="badge bg-${l[1]}-subtle text-${l[1]}">${esc(l[0])}</span>`; };
      const waktu = t => t ? new Date(t.replace(' ', 'T')).toLocaleString('id-ID', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit', second: '2-digit' }) : '-';

      function tampilStatus(d) {
        if (!d.success) return Swal.fire('Gagal', d.message || 'Terjadi kesalahan', 'error');
        if (!d.dipakai) {
          $('#bsIsi').addClass('d-none');
          $('#btnCek').addClass('d-none');
          $('#bsTidak').removeClass('d-none');
          $('#bsTidakTeks').html(d.alasan === 'nonaktif' ? 'Layanan BPJS tidak aktif di klinik ini (klinik umum).'
            : d.alasan === 'belum_diatur' ? 'Kredensial PCare dan Antrean Online belum diatur. Atur di <a href="module/admin/setting_bpjs">Setting BPJS</a>.'
            : 'Akun ini tidak terikat ke faskes.');
          return;
        }
        $('#bsTidak').addClass('d-none');
        $('#bsIsi').removeClass('d-none');
        $('#bsLayanan').html(d.layanan.map(l => {
          const lb = LABEL[l.status] || [l.status, 'secondary'];
          return `<div class="col-md-6"><div class="card bs-card bs-layanan ${esc(l.status)} h-100"><div class="card-body">
            <div class="d-flex justify-content-between align-items-start">
              <div><div class="bs-kecil">${esc(l.nama)}</div><div class="bs-status text-${lb[1]}">${esc(lb[0])}</div></div>
              <div class="text-end">${l.ms != null ? `<div class="fw-semibold">${l.ms.toLocaleString('id-ID')} ms</div>` : ''}<div class="bs-kecil">${l.dicek_at ? 'dicek ' + waktu(l.dicek_at) : ''}</div></div>
            </div>
            <div class="small mt-2">${esc(l.pesan || '')}${l.kode && l.status === 'error' ? ` <span class="bs-kecil">(kode ${esc(l.kode)})</span>` : ''}</div>
          </div></div></div>`;
        }).join(''));
        if (window.bpjsStatusNavbar) window.bpjsStatusNavbar.tampil(d);
        try { sessionStorage.setItem('bpjsStatus', JSON.stringify({ t: Date.now(), d })); } catch (e) {}
      }

      function muatRiwayat() {
        $.getJSON(API, { aksi: 'riwayat' }).done(d => {
          if (!d.success) return;
          $('#bsRingkas').text((d.ringkasan_24jam || []).map(r => `${NAMA[r.layanan] || r.layanan} 24 jam: ${r.n - r.gagal}/${r.n} berhasil${r.rata_ms ? ', rata-rata ' + r.rata_ms + ' ms' : ''}`).join(' · '));
          $('#bsRiwayat').html(d.data.length ? d.data.map(r => `<tr>
              <td class="text-nowrap small">${waktu(r.dicek_at)}</td><td>${esc(NAMA[r.layanan] || r.layanan)}</td><td>${badge(r.status)}</td>
              <td class="text-end small">${r.ms != null ? (+r.ms).toLocaleString('id-ID') + ' ms' : '-'}</td>
              <td class="small">${esc(r.pesan || '')}${r.kode && r.status === 'error' ? ` <span class="bs-kecil">(${esc(r.kode)})</span>` : ''}</td>
              <td class="small text-muted">${esc(r.oleh || '')}</td></tr>`).join('')
            : '<tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat pemeriksaan.</td></tr>');
        });
      }

      function muat() {
        $.getJSON(API, { aksi: 'status' }).done(d => {
          tampilStatus(d);
          muatRiwayat();
          if (d.ringkas === 'memeriksa') setTimeout(muat, 10000);
        }).fail(() => Swal.fire('Gagal', 'Tidak bisa memuat status.', 'error'));
      }

      $('#btnCek').on('click', function() {
        const b = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Memeriksa…');
        $.post(API, { aksi: 'cek' }, null, 'json').done(d => {
          tampilStatus(d);
          muatRiwayat();
          if (d.success && d.diperiksa_ulang === false) Swal.fire({ icon: 'info', title: 'Baru saja diperiksa', text: 'Pemeriksaan ulang bisa dilakukan 30 detik setelah pemeriksaan terakhir.', timer: 2500, showConfirmButton: false });
        }).fail(() => Swal.fire('Gagal', 'Pemeriksaan gagal dijalankan.', 'error'))
          .always(() => b.prop('disabled', false).html('<i class="fas fa-rotate me-1"></i>Cek Sekarang'));
      });

      muat();
      setInterval(muat, 60000);
    })();
  </script>
</body>

</html>
