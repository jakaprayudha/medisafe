<?php
$title = 'Payment Gateway';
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
    .pg-pilih { border: 2px solid #e5eaef; border-radius: 14px; padding: 14px 16px; cursor: pointer; height: 100%; transition: border-color .15s, box-shadow .15s; background: #fff; }
    .pg-pilih:hover { border-color: #c9d2dc; }
    .pg-pilih.on { border-color: #5d87ff; box-shadow: 0 0 0 3px rgba(93, 135, 255, .15); }
    .pg-pilih .nm { font-weight: 700; color: #2a3547; }
    .pg-pilih .ket { font-size: .78rem; color: #6b7280; }
    .pg-kunci .form-text { font-size: .72rem; }
    .pg-url { font-family: SFMono-Regular, Menlo, Consolas, monospace; font-size: .78rem; word-break: break-all; background: #f6f8fb; border-radius: 8px; padding: 6px 10px; }
    .pg-tabel td, .pg-tabel th { font-size: .8rem; vertical-align: middle; white-space: nowrap; }
    .pg-st { display: inline-block; border-radius: 20px; padding: 2px 9px; font-size: .7rem; font-weight: 600; }
    .st-pending { background: #fef3c7; color: #b45309; } .st-lunas { background: #dcfce7; color: #15803d; }
    .st-kedaluwarsa, .st-gagal { background: #e2e8f0; color: #64748b; }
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

          <div class="mb-3">
            <h4 class="fw-semibold mb-1"><i class="fas fa-credit-card text-primary me-2"></i>Payment Gateway</h4>
            <div class="text-muted small">Gateway yang dipakai admin klinik untuk membayar <a href="module/administrator/tagihan">tagihan langganan</a> secara online (menu Pengaturan &gt; Tagihan Langganan di akun admin klinik). Tagihan otomatis lunas setelah pembayaran berhasil.</div>
          </div>

          <form id="pgForm" autocomplete="off">
            <div class="card border-0 shadow-sm mb-3"><div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-semibold mb-0">Gateway aktif</h6>
                <span id="pgStatus" class="small"></span>
              </div>
              <div class="row g-3">
                <div class="col-md-4"><label class="pg-pilih d-block" data-gw=""><input type="radio" name="pg_aktif" value="" class="d-none">
                  <div class="nm"><i class="fas fa-ban me-1 text-muted"></i>Nonaktif</div><div class="ket">Klinik membayar manual (transfer) seperti biasa; tombol bayar online tidak tampil.</div></label></div>
                <div class="col-md-4"><label class="pg-pilih d-block" data-gw="xendit"><input type="radio" name="pg_aktif" value="xendit" class="d-none">
                  <div class="nm">Xendit</div><div class="ket">Halaman invoice Xendit: VA bank, e-wallet, QRIS, retail, kartu (sesuai channel aktif di akun Xendit).</div></label></div>
                <div class="col-md-4"><label class="pg-pilih d-block" data-gw="midtrans"><input type="radio" name="pg_aktif" value="midtrans" class="d-none">
                  <div class="nm">Midtrans</div><div class="ket">Halaman Snap Midtrans: VA bank, GoPay/QRIS, ShopeePay, kartu (sesuai channel aktif di akun Midtrans).</div></label></div>
              </div>
              <div class="row g-3 mt-1">
                <div class="col-md-4"><label class="form-label small mb-1" for="pg_mode">Mode</label>
                  <select class="form-select form-select-sm" id="pg_mode" name="pg_mode"><option value="sandbox">Sandbox (uji coba, uang tidak sungguhan)</option><option value="production">Production (pembayaran sungguhan)</option></select></div>
                <div class="col-md-4"><label class="form-label small mb-1" for="pg_kedaluwarsa_jam">Batas waktu bayar (jam)</label>
                  <input type="number" class="form-control form-control-sm" id="pg_kedaluwarsa_jam" name="pg_kedaluwarsa_jam" min="1" max="168"></div>
              </div>
            </div></div>

            <div class="row g-3 mb-3 pg-kunci">
              <div class="col-lg-6"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="fw-semibold mb-0">Xendit</h6>
                  <button type="button" class="btn btn-sm btn-outline-primary" data-uji="xendit"><i class="fas fa-plug me-1"></i>Uji kunci</button></div>
                <div class="mb-2"><label class="form-label small mb-1" for="pg_xendit_secret">Secret Key</label>
                  <input type="password" class="form-control form-control-sm" id="pg_xendit_secret" name="pg_xendit_secret" placeholder="xnd_development_… / xnd_production_…">
                  <div class="form-text" data-info="pg_xendit_secret"></div></div>
                <div class="mb-2"><label class="form-label small mb-1" for="pg_xendit_token">Webhook Verification Token</label>
                  <input type="password" class="form-control form-control-sm" id="pg_xendit_token" name="pg_xendit_token" placeholder="Dari Settings &gt; Webhooks">
                  <div class="form-text" data-info="pg_xendit_token"></div></div>
                <div class="small text-muted mb-1">Webhook "Invoices paid" di Xendit Dashboard &gt; Settings &gt; Webhooks:</div>
                <div class="pg-url" id="whXendit">-</div>
                <div class="small text-muted mt-2">Secret Key perlu izin tulis <b>Money-in</b> (invoice).</div>
              </div></div></div>
              <div class="col-lg-6"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
                <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="fw-semibold mb-0">Midtrans</h6>
                  <button type="button" class="btn btn-sm btn-outline-primary" data-uji="midtrans"><i class="fas fa-plug me-1"></i>Uji kunci</button></div>
                <div class="mb-2"><label class="form-label small mb-1" for="pg_midtrans_server">Server Key</label>
                  <input type="password" class="form-control form-control-sm" id="pg_midtrans_server" name="pg_midtrans_server" placeholder="SB-Mid-server-… / Mid-server-…">
                  <div class="form-text" data-info="pg_midtrans_server"></div></div>
                <div class="small text-muted mb-1">Payment Notification URL di Midtrans Dashboard &gt; Settings &gt; Payment:</div>
                <div class="pg-url" id="whMidtrans">-</div>
                <div class="small text-muted mt-2">Kunci sandbox (SB-Mid-server-…) hanya berlaku di mode Sandbox, kunci production di mode Production.</div>
              </div></div></div>
            </div>
            <div class="small text-muted mb-2"><i class="fas fa-lock me-1"></i>Kunci tidak pernah ditampilkan lagi setelah disimpan. Kosongkan isian untuk tetap memakai kunci lama. Simpan dulu sebelum menekan "Uji kunci".</div>
            <div class="text-end mb-4"><button type="submit" class="btn btn-primary" id="pgSimpan"><i class="fas fa-save me-1"></i>Simpan pengaturan</button></div>
          </form>

          <div class="card border-0 shadow-sm mb-3"><div class="card-body">
            <h6 class="fw-semibold mb-2">Transaksi pembayaran online</h6>
            <div class="table-responsive"><table class="table table-hover pg-tabel mb-0">
              <thead><tr><th>Dibuat</th><th>Klinik</th><th>Tagihan</th><th>Gateway</th><th class="text-end">Jumlah</th><th>Status</th><th>Metode</th><th>Dibayar</th><th></th></tr></thead>
              <tbody id="pgTrx"><tr><td colspan="9" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
            </table></div>
          </div></div>

        </div>
      </div>
    </div>
  </div>
  <?php require '../admin/library.php'; ?>
  <script>
    (function() {
      const API = 'controller/master/paymentGatewayController.php';
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + Number(n || 0).toLocaleString('id-ID');
      const tgl = s => s ? new Date(String(s).replace(' ', 'T')).toLocaleString('id-ID', { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }) : '-';
      let D = null;
      const post = async data => {
        const fd = data instanceof FormData ? data : Object.entries(data).reduce((f, [k, v]) => (f.append(k, v), f), new FormData());
        const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        const j = await r.json().catch(() => ({ success: false, message: 'Jawaban server tidak valid (HTTP ' + r.status + ')' }));
        return j;
      };

      function pilih(gw) {
        document.querySelectorAll('.pg-pilih').forEach(el => { const on = el.dataset.gw === gw; el.classList.toggle('on', on); el.querySelector('input').checked = on; });
      }
      function isi(s, siap) {
        pilih(s.pg_aktif);
        $('#pg_mode').val(s.pg_mode);
        $('#pg_kedaluwarsa_jam').val(s.pg_kedaluwarsa_jam);
        ['pg_xendit_secret', 'pg_xendit_token', 'pg_midtrans_server'].forEach(k => {
          $('#' + k).val('');
          $(`[data-info="${k}"]`).html(s[k + '_ada'] ? `<i class="fas fa-check-circle text-success me-1"></i>Tersimpan (…${esc(s[k + '_akhir'])}). <a href="#" data-hapus="${k}" class="text-danger">Hapus</a>` : '<span class="text-muted">Belum diisi</span>');
        });
        $('#pgStatus').html(s.pg_aktif === '' ? '<span class="text-muted">Pembayaran online nonaktif</span>'
          : (siap ? `<span class="text-success"><i class="fas fa-circle me-1"></i>${esc(D.gateway[s.pg_aktif])} aktif · ${s.pg_mode === 'production' ? 'Production' : 'Sandbox'}</span>` : '<span class="text-danger">Kunci belum lengkap</span>'));
      }
      function tabel(rows) {
        $('#pgTrx').html(rows.length ? rows.map(r => `<tr>
          <td>${tgl(r.created_at)}<div class="small text-muted">${esc(r.dibuat_oleh || '')}</div></td>
          <td>${esc(r.clinic_name || '-')}</td><td>${esc(r.nomor || '#' + r.id_tagihan)}<div class="small text-muted">${esc(r.order_id)}</div></td>
          <td>${esc(D.gateway[r.gateway] || r.gateway)}${r.mode === 'sandbox' ? ' <span class="badge bg-light text-muted">sandbox</span>' : ''}</td>
          <td class="text-end">${rp(r.jumlah)}</td>
          <td><span class="pg-st st-${esc(r.status)}">${esc(D.status[r.status] || r.status)}</span>${r.catatan ? `<div class="small text-danger text-wrap" style="max-width:260px">${esc(r.catatan)}</div>` : ''}</td>
          <td>${esc(r.metode || '-')}</td><td>${r.dibayar_at ? tgl(r.dibayar_at) : '-'}</td>
          <td>${r.status === 'pending' ? `<button class="btn btn-sm btn-light" data-cek="${r.id}" title="Tanya status ke gateway"><i class="fas fa-sync"></i></button>` : ''}</td></tr>`).join('')
          : '<tr><td colspan="9" class="text-center text-muted py-4">Belum ada transaksi.</td></tr>');
      }
      async function muat() {
        const r = await fetch(API + '?aksi=setting', { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => null);
        if (!j || !j.success) { Swal.fire('Gagal', (j && j.message) || 'Gagal memuat pengaturan', 'error'); return; }
        D = j;
        $('#whXendit').text(j.webhook.xendit);
        $('#whMidtrans').text(j.webhook.midtrans);
        isi(j.setting, j.siap);
        tabel(j.transaksi);
      }

      document.querySelectorAll('.pg-pilih').forEach(el => el.addEventListener('click', () => pilih(el.dataset.gw)));
      $('#pgForm').on('submit', async function(e) {
        e.preventDefault();
        const fd = new FormData(this);
        fd.append('aksi', 'simpan');
        if ($('#pg_mode').val() === 'production' && fd.get('pg_aktif')) {
          const ok = await Swal.fire({ icon: 'warning', title: 'Mode Production', text: 'Klinik akan membayar dengan uang sungguhan. Lanjutkan?', showCancelButton: true, confirmButtonText: 'Ya, simpan', cancelButtonText: 'Batal' });
          if (!ok.isConfirmed) return;
        }
        $('#pgSimpan').prop('disabled', true);
        const j = await post(fd);
        $('#pgSimpan').prop('disabled', false);
        if (!j.success) return Swal.fire('Belum tersimpan', j.message, 'error');
        D.setting = j.setting;
        isi(j.setting, j.siap);
        Swal.fire({ icon: 'success', title: j.message, timer: 1400, showConfirmButton: false });
      });
      $(document).on('click', '[data-hapus]', async function(e) {
        e.preventDefault();
        const k = this.dataset.hapus;
        const ok = await Swal.fire({ icon: 'warning', title: 'Hapus kunci?', text: 'Kunci tersimpan akan dihapus. Gateway yang memakainya tidak bisa dipakai sampai kunci diisi lagi.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
        if (!ok.isConfirmed) return;
        const fd = new FormData(document.getElementById('pgForm'));
        fd.append('aksi', 'simpan');
        fd.append('hapus[]', k);
        if (k.startsWith('pg_' + fd.get('pg_aktif'))) fd.set('pg_aktif', '');
        const j = await post(fd);
        if (!j.success) return Swal.fire('Gagal', j.message, 'error');
        D.setting = j.setting;
        isi(j.setting, j.siap);
      });
      $(document).on('click', '[data-uji]', async function() {
        const b = $(this).prop('disabled', true);
        const j = await post({ aksi: 'uji', gateway: this.dataset.uji });
        b.prop('disabled', false);
        Swal.fire(j.success ? 'Berhasil' : 'Gagal', j.message, j.success ? 'success' : 'error');
      });
      $(document).on('click', '[data-cek]', async function() {
        const b = $(this).prop('disabled', true);
        const j = await post({ aksi: 'cek', id: this.dataset.cek });
        b.prop('disabled', false);
        if (!j.success) return Swal.fire('Gagal', j.message, 'error');
        muat();
      });
      muat();
    })();
  </script>
</body>

</html>
