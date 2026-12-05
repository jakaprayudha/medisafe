<?php
$title = 'Sidik Jari';
require '../../controller/view.php';
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .sj-langkah { counter-reset: l; list-style: none; padding: 0; margin: 0; }
    .sj-langkah li { position: relative; padding: 0 0 12px 38px; }
    .sj-langkah li::before { counter-increment: l; content: counter(l); position: absolute; left: 0; top: -1px; width: 26px; height: 26px; border-radius: 50%; background: #ecf2ff; color: #5d87ff; font-weight: 700; display: flex; align-items: center; justify-content: center; font-size: .85rem; }
    .sj-kode { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; word-break: break-all; }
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
              <h4 class="fw-semibold mb-1"><i class="fas fa-fingerprint text-primary me-2"></i>Sidik Jari Pasien (Fingerspot)</h4>
              <div class="text-muted small">Scanner USB Fingerspot + aplikasi FlexCode SDK di PC loket. Rekam &amp; verifikasi sidik jari pasien di halaman Pendaftaran Poliklinik.</div>
            </div>
            <button class="btn btn-primary" id="btnTambah"><i class="fas fa-plus me-1"></i>Tambah Alat</button>
          </div>

          <div class="row g-3">
            <div class="col-lg-8">
              <div class="card shadow-sm border-0">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center mb-3">
                    <h5 class="fw-semibold mb-0">Alat terdaftar</h5>
                    <span class="badge bg-primary-subtle text-primary" id="sjJumlah">-</span>
                  </div>
                  <div class="table-responsive">
                    <table class="table align-middle mb-0">
                      <thead>
                        <tr class="small text-muted">
                          <th>Nama alat</th>
                          <th>SN</th>
                          <th>VC</th>
                          <th class="text-center">Status</th>
                          <th class="text-end">Aksi</th>
                        </tr>
                      </thead>
                      <tbody id="sjTabel">
                        <tr><td colspan="5" class="text-center text-muted py-4">Memuat…</td></tr>
                      </tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="card shadow-sm border-0">
                <div class="card-body">
                  <h5 class="fw-semibold mb-3">Cara pasang</h5>
                  <ol class="sj-langkah small">
                    <li>Pasang <b>driver scanner</b> dan aplikasi <b>FlexCode SDK</b> (FlexCodeSDK.exe) dari Fingerspot di PC Windows loket. Jalankan sebagai administrator.</li>
                    <li>Isi lisensi alat dari Fingerspot: <b>SN</b> (serial number), <b>VC</b> (verification code), <b>AC</b> (activation code) dan <b>VKey</b>, lalu simpan di halaman ini.</li>
                    <li>Buka <b>Pendaftaran Poliklinik</b>, pilih pasien, klik <b>Rekam sidik jari</b>. Browser akan meminta izin membuka aplikasi Fingerspot — centang "selalu izinkan".</li>
                    <li>Pasien menempelkan jari <b>4 kali</b>. Saat kunjungan berikutnya klik <b>Verifikasi</b>.</li>
                  </ol>
                  <div class="alert alert-light border small mb-0">
                    FlexCode SDK versi web hanya mendukung <b>verifikasi 1:1</b> (cocokkan jari dengan pasien yang dipilih), bukan pencarian pasien dari sidik jari.
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="sjModal" tabindex="-1">
    <div class="modal-dialog">
      <form class="modal-content" id="sjForm" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title" id="sjModalJudul">Tambah Alat</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="id" id="sjId">
          <div class="mb-3">
            <label class="form-label required">Nama alat</label>
            <input type="text" class="form-control" name="nama" maxlength="100" placeholder="cth. Scanner Loket 1" required>
          </div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label required">SN (serial number)</label>
              <input type="text" class="form-control sj-kode" name="sn" maxlength="64" required>
            </div>
            <div class="col-md-6">
              <label class="form-label required">VC (verification code)</label>
              <input type="text" class="form-control sj-kode" name="vc" maxlength="64" required>
            </div>
            <div class="col-12">
              <label class="form-label required">AC (activation code)</label>
              <input type="text" class="form-control sj-kode" name="ac" maxlength="128" required>
            </div>
            <div class="col-12">
              <label class="form-label required">VKey (verification key)</label>
              <input type="text" class="form-control sj-kode" name="vkey" maxlength="128" required>
            </div>
            <div class="col-12">
              <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="sjAktif" checked>
                <label class="form-check-label" for="sjAktif">Aktif</label>
              </div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <?php require 'library.php'; ?>

  <script>
    (function() {
      const API = 'controller/admisi/sidikJariController.php';
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      let data = [];
      const modal = new bootstrap.Modal(document.getElementById('sjModal'));

      function api(d, post) {
        const o = { cache: 'no-store' };
        let url = API;
        if (post) { o.method = 'POST'; o.body = new URLSearchParams(d); } else url += '?' + new URLSearchParams(d);
        return fetch(url, o).then(r => r.json().catch(() => ({ success: false, message: 'Respons server tidak valid (HTTP ' + r.status + ')' })));
      }

      function muat() {
        api({ aksi: 'alat' }).then(j => {
          if (!j.success) { $('#sjTabel').html(`<tr><td colspan="5" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`); return; }
          data = j.data || [];
          $('#sjJumlah').text(j.jumlah_pasien.toLocaleString('id-ID') + ' pasien terekam');
          $('#sjTabel').html(data.length ? data.map(d => `<tr>
              <td class="fw-semibold">${esc(d.nama)}</td>
              <td class="sj-kode">${esc(d.sn)}</td>
              <td class="sj-kode">${esc(d.vc)}</td>
              <td class="text-center">${+d.aktif ? '<span class="badge bg-success-subtle text-success">Aktif</span>' : '<span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>'}</td>
              <td class="text-end text-nowrap">
                <button class="btn btn-sm btn-light sj-edit" data-id="${d.id}" title="Ubah"><i class="fas fa-pen"></i></button>
                <button class="btn btn-sm btn-light text-danger sj-hapus" data-id="${d.id}" title="Hapus"><i class="fas fa-trash"></i></button>
              </td></tr>`).join('')
            : '<tr><td colspan="5" class="text-center text-muted py-4">Belum ada alat. Klik <b>Tambah Alat</b> dan isi lisensi dari Fingerspot.</td></tr>');
        });
      }

      $('#btnTambah').on('click', () => {
        $('#sjForm')[0].reset();
        $('#sjId').val('');
        $('#sjAktif').prop('checked', true);
        $('#sjModalJudul').text('Tambah Alat');
        modal.show();
      });
      $(document).on('click', '.sj-edit', function() {
        const d = data.find(x => String(x.id) === String($(this).data('id')));
        if (!d) return;
        const f = $('#sjForm')[0];
        ['nama', 'sn', 'vc', 'ac', 'vkey'].forEach(k => f[k].value = d[k] || '');
        $('#sjId').val(d.id);
        $('#sjAktif').prop('checked', +d.aktif === 1);
        $('#sjModalJudul').text('Ubah Alat');
        modal.show();
      });
      $(document).on('click', '.sj-hapus', async function() {
        const id = $(this).data('id');
        const r = await Swal.fire({ icon: 'warning', title: 'Hapus alat?', text: 'Sidik jari pasien yang sudah terekam tidak ikut terhapus.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        const h = await api({ aksi: 'alat_hapus', id }, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        muat();
      });
      $('#sjForm').on('submit', async function(e) {
        e.preventDefault();
        const d = Object.fromEntries(new FormData(this));
        d.aksi = 'alat_simpan';
        d.aktif = $('#sjAktif').is(':checked') ? '1' : '0';
        const h = await api(d, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        modal.hide();
        Swal.fire({ icon: 'success', title: 'Tersimpan', timer: 1200, showConfirmButton: false });
        muat();
      });
      muat();
    })();
  </script>
</body>

</html>
