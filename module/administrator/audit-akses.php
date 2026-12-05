<?php
$title = 'Audit Akses';
require '../../controller/view.php';

if (!isset($_SESSION['uid_user']) || !in_array($_SESSION['roles'] ?? '', ['superadmin', 'administrator'], true)) {
  header('Location: ../../');
  exit;
}
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .aa-kpi { border: 0; border-radius: 14px; }
    .aa-kpi .ico { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .aa-kpi .angka { font-size: 1.45rem; font-weight: 700; line-height: 1.1; color: #111827; }
    .aa-kpi .ket { font-size: .78rem; color: #6b7280; }
    .aa-tabel td, .aa-tabel th { font-size: .8rem; vertical-align: top; padding: .5rem .45rem; }
    .aa-tabel td:nth-child(1) { white-space: nowrap; }
    .aa-tabel td:nth-child(2) { min-width: 150px; }
    .aa-tabel td:nth-child(3) { min-width: 140px; }
    .aa-tabel td:nth-child(5) { min-width: 280px; }
    .aa-tabel td:nth-child(6) { white-space: nowrap; }
    .aa-kode { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .72rem; color: #475569; overflow-wrap: anywhere; }
    .aa-chip { display: inline-block; border-radius: 20px; padding: 2px 8px; font-size: .7rem; font-weight: 600; white-space: nowrap; }
    .aa-daftar .baris { display: flex; justify-content: space-between; gap: 8px; padding: 6px 0; border-bottom: 1px solid #f1f3f6; font-size: .8rem; cursor: pointer; }
    .aa-daftar .baris:hover { background: #f8faff; }
    .aa-daftar .baris:last-child { border-bottom: 0; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require '../admin/sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require '../admin/navbar-master.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1"><i class="fas fa-user-shield text-primary me-2"></i>Audit Akses Superadmin</h4>
              <div class="text-muted small">Jejak superadmin/administrator membuka atau mengubah data klinik, termasuk saat "masuk sebagai" user klinik.</div>
            </div>
            <button class="btn btn-sm btn-outline-success" id="aaCsv"><i class="fas fa-file-csv me-1"></i>Unduh CSV</button>
          </div>

          <div class="card shadow-sm border-0 mb-3">
            <div class="card-body py-3">
              <div class="row g-2 align-items-end">
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Dari</label><input type="date" class="form-control form-control-sm" id="aaDari"></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Sampai</label><input type="date" class="form-control form-control-sm" id="aaSampai"></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Pelaku</label><select class="form-select form-select-sm" id="aaUser"><option value="">Semua</option></select></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Klinik</label><select class="form-select form-select-sm" id="aaKlinik"><option value="">Semua</option></select></div>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Jenis</label>
                  <select class="form-select form-select-sm" id="aaAksi">
                    <option value="">Semua</option>
                    <option value="perubahan">Mengubah / menghapus</option>
                    <option value="masuk_sebagai">Masuk sebagai user klinik</option>
                    <option value="lihat">Melihat data (endpoint)</option>
                    <option value="buka_halaman">Membuka halaman</option>
                    <option value="lihat_kontrak">Membuka kontrak</option>
                  </select>
                </div>
                <div class="col-6 col-md-2"><label class="form-label small mb-1">Cari</label><input type="search" class="form-control form-control-sm" id="aaQ" placeholder="halaman / parameter…"></div>
              </div>
            </div>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3"><div class="card aa-kpi shadow-sm mb-0"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#ecf2ff;color:#5d87ff"><i class="fas fa-list-check"></i></div><div><div class="angka" id="kTotal">-</div><div class="ket">Total akses</div></div></div></div></div>
            <div class="col-6 col-xl-3"><div class="card aa-kpi shadow-sm mb-0"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#fee2e2;color:#dc2626"><i class="fas fa-pen-to-square"></i></div><div><div class="angka" id="kUbah">-</div><div class="ket">Mengubah / menghapus</div></div></div></div></div>
            <div class="col-6 col-xl-3"><div class="card aa-kpi shadow-sm mb-0"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#ffedd5;color:#ea580c"><i class="fas fa-user-secret"></i></div><div><div class="angka" id="kMasuk">-</div><div class="ket">Masuk sebagai user klinik</div></div></div></div></div>
            <div class="col-6 col-xl-3"><div class="card aa-kpi shadow-sm mb-0"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#dcfce7;color:#16a34a"><i class="fas fa-users"></i></div><div><div class="angka" id="kOrang">-</div><div class="ket">Pelaku berbeda</div></div></div></div></div>
          </div>

          <div class="row g-3">
            <div class="col-xl-9">
              <div class="card shadow-sm border-0 mb-0">
                <div class="card-body">
                  <div class="table-responsive">
                    <table class="table aa-tabel mb-0">
                      <thead><tr class="text-muted"><th>Waktu</th><th>Pelaku</th><th>Klinik</th><th>Aksi</th><th>Halaman / endpoint</th><th>IP</th></tr></thead>
                      <tbody id="aaTabel"><tr><td colspan="6" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
                    </table>
                  </div>
                  <div class="d-flex justify-content-between align-items-center mt-3 small">
                    <span class="text-muted" id="aaInfo"></span>
                    <div class="btn-group btn-group-sm"><button class="btn btn-light" id="aaPrev"><i class="fas fa-chevron-left"></i></button><button class="btn btn-light" id="aaNext"><i class="fas fa-chevron-right"></i></button></div>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-xl-3">
              <div class="card shadow-sm border-0 mb-3">
                <div class="card-body">
                  <h6 class="fw-semibold mb-2">Per pelaku</h6>
                  <div class="aa-daftar" id="aaPerUser"></div>
                </div>
              </div>
              <div class="card shadow-sm border-0 mb-0">
                <div class="card-body">
                  <h6 class="fw-semibold mb-2">Klinik paling sering diakses</h6>
                  <div class="aa-daftar" id="aaPerKlinik"></div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>

  <script>
    (function() {
      const API = 'controller/master/auditAksesController.php';
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const angka = n => Number(n || 0).toLocaleString('id-ID');
      const jam = s => { const d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', second: '2-digit' }); };
      const AKSI = {
        lihat: ['Melihat', '#e0f2fe', '#0369a1'], buka_halaman: ['Buka halaman', '#f1f5f9', '#475569'], buka_halaman_klinik: ['Halaman klinik', '#ffedd5', '#c2410c'],
        ubah: ['Mengubah', '#fee2e2', '#b91c1c'], hapus: ['Menghapus', '#fecaca', '#991b1b'], masuk_sebagai: ['Masuk sebagai', '#fde68a', '#92400e'],
        kembali_akun: ['Kembali ke akun', '#e2e8f0', '#334155'], lihat_kontrak: ['Buka kontrak', '#ede9fe', '#6d28d9'], kirim_tagihan: ['Kirim tagihan', '#dcfce7', '#15803d']
      };
      const hariIni = new Date(), awal = new Date(Date.now() - 6 * 864e5);
      const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 6e4).toISOString().slice(0, 10);
      $('#aaDari').val(iso(awal)); $('#aaSampai').val(iso(hariIni));
      let hal = 1, total = 0, perHal = 100, pilihanTerisi = false, tunda = null;

      const filter = () => ({ dari: $('#aaDari').val(), sampai: $('#aaSampai').val(), username: $('#aaUser').val(), id_customer: $('#aaKlinik').val(), aksi: $('#aaAksi').val(), q: $('#aaQ').val().trim() });

      function chip(a) { const x = AKSI[a] || [a, '#f1f5f9', '#475569']; return `<span class="aa-chip" style="background:${x[1]};color:${x[2]}">${esc(x[0])}</span>`; }

      function muat() {
        $('#aaTabel').html('<tr><td colspan="6" class="text-center text-muted py-4">Memuat…</td></tr>');
        fetch(API + '?' + new URLSearchParams({ ...filter(), halaman: hal }), { cache: 'no-store', credentials: 'same-origin' })
          .then(r => r.json()).catch(() => ({ success: false, message: 'Respons server tidak valid' }))
          .then(j => {
            if (!j.success) return $('#aaTabel').html(`<tr><td colspan="6" class="text-center text-danger py-4">${esc(j.message)}</td></tr>`);
            total = j.total; perHal = j.per_halaman;
            if (!pilihanTerisi) {
              pilihanTerisi = true;
              $('#aaUser').append(j.pilihan.pengguna.map(u => `<option value="${esc(u)}">${esc(u)}</option>`).join(''));
              $('#aaKlinik').append(j.pilihan.klinik.map(k => `<option value="${k.id_customer}">${esc(k.nama)}</option>`).join(''));
            }
            const n = a => (j.per_aksi.find(x => x.aksi === a) || { n: 0 }).n;
            $('#kTotal').text(angka(j.total));
            $('#kUbah').text(angka(+n('ubah') + +n('hapus')));
            $('#kMasuk').text(angka(n('masuk_sebagai')));
            $('#kOrang').text(angka(j.per_user.length));
            $('#aaPerUser').html(j.per_user.length ? j.per_user.map(u => `<div class="baris" data-user="${esc(u.username)}"><span><b>${esc(u.fullname || u.username)}</b><div class="text-muted">${esc(u.username)} · ${angka(u.klinik)} klinik</div></span><span class="fw-semibold">${angka(u.n)}</span></div>`).join('') : '<div class="text-muted small">-</div>');
            $('#aaPerKlinik').html(j.per_klinik.length ? j.per_klinik.map(k => `<div class="baris" data-klinik="${k.id_customer}"><span>${esc(k.clinic_name || '#' + k.id_customer)}<div class="text-muted">${angka(k.orang)} orang</div></span><span class="fw-semibold">${angka(k.n)}</span></div>`).join('') : '<div class="text-muted small">-</div>');
            $('#aaTabel').html(j.data.length ? j.data.map(r => `<tr>
                <td class="text-nowrap">${esc(jam(r.created_at))}</td>
                <td><b>${esc(r.fullname || r.username)}</b><div class="text-muted">${esc(r.username)} · ${esc(r.roles)}</div>${r.lewat_akun ? `<div class="text-warning"><i class="fas fa-user-secret me-1"></i>sebagai ${esc(r.lewat_akun)}</div>` : ''}</td>
                <td>${r.id_customer ? esc(r.clinic_name || '#' + r.id_customer) : '<span class="text-muted">Lintas klinik</span>'}</td>
                <td>${chip(r.aksi)}</td>
                <td><div class="aa-kode">${esc(r.objek)}</div>${r.ref ? `<div class="aa-kode text-muted">${esc(r.ref)}</div>` : ''}${r.keterangan ? `<div class="small">${esc(r.keterangan)}</div>` : ''}</td>
                <td><span class="aa-kode">${esc(r.ip)}</span></td></tr>`).join('')
              : '<tr><td colspan="6" class="text-center text-muted py-4">Tidak ada akses pada periode ini.</td></tr>');
            const a = total ? (hal - 1) * perHal + 1 : 0, b = Math.min(total, hal * perHal);
            $('#aaInfo').text(`${angka(a)}–${angka(b)} dari ${angka(total)}`);
            $('#aaPrev').prop('disabled', hal <= 1);
            $('#aaNext').prop('disabled', hal * perHal >= total);
          });
      }

      $('#aaDari, #aaSampai, #aaUser, #aaKlinik, #aaAksi').on('change', () => { hal = 1; muat(); });
      $('#aaQ').on('input', () => { clearTimeout(tunda); tunda = setTimeout(() => { hal = 1; muat(); }, 400); });
      $('#aaPrev').on('click', () => { if (hal > 1) { hal--; muat(); } });
      $('#aaNext').on('click', () => { if (hal * perHal < total) { hal++; muat(); } });
      $(document).on('click', '[data-user]', function() { $('#aaUser').val($(this).data('user')).trigger('change'); });
      $(document).on('click', '[data-klinik]', function() { $('#aaKlinik').val(String($(this).data('klinik'))).trigger('change'); });
      $('#aaCsv').on('click', () => { window.location = API + '?' + new URLSearchParams({ ...filter(), export: 'csv' }); });
      muat();
    })();
  </script>
</body>

</html>
