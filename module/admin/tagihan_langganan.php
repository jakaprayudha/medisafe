<?php
$title = 'Tagihan Langganan';
require '../../controller/view.php';
if (($_SESSION['roles'] ?? '') !== 'admin') {
  header('Location: ../../module/admin/?akses=ditolak');
  exit;
}
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .tl-st { display: inline-block; border-radius: 20px; padding: 3px 10px; font-size: .72rem; font-weight: 600; white-space: nowrap; }
    .st-terbit { background: #fef3c7; color: #b45309; } .st-telat { background: #fee2e2; color: #b91c1c; }
    .st-lunas { background: #dcfce7; color: #15803d; } .st-batal { background: #e2e8f0; color: #64748b; text-decoration: line-through; }
    .tl-kartu { border: 1px solid #e5eaef; border-radius: 14px; background: #fff; padding: 16px 18px; margin-bottom: 12px; }
    .tl-kartu.terbit { border-left: 4px solid #f59e0b; }
    .tl-total { font-size: 1.3rem; font-weight: 700; color: #2a3547; }
    .tl-trx { font-size: .76rem; color: #6b7280; }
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

          <div class="mb-3">
            <h4 class="fw-semibold mb-1"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Tagihan Langganan MediSafe</h4>
            <div class="text-muted small">Invoice langganan klinik Anda. <span id="tlInfoBayar"></span></div>
          </div>
          <div class="alert border-0 small d-none" id="tlPesan"></div>
          <div id="tlIsi"><div class="text-center text-muted py-5">Memuat…</div></div>

        </div>
      </div>
    </div>
  </div>
  <?php require 'library.php'; ?>
  <script>
    (function() {
      const API = 'controller/master/tagihanKlinikController.php';
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + Math.round(Number(n || 0)).toLocaleString('id-ID');
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }) : '-';
      const jam = s => s ? new Date(String(s).replace(' ', 'T')).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) : '';
      const hariIni = new Date().toISOString().slice(0, 10);
      let D = null;
      const post = async data => {
        const fd = new FormData();
        Object.entries(data).forEach(([k, v]) => fd.append(k, v));
        const r = await fetch(API, { method: 'POST', body: fd, credentials: 'same-origin' });
        return r.json().catch(() => ({ success: false, message: 'Jawaban server tidak valid (HTTP ' + r.status + ')' }));
      };
      const pesan = (jenis, html) => $('#tlPesan').removeClass('d-none alert-success alert-warning alert-danger alert-info').addClass('alert-' + jenis).html(html);

      async function muat() {
        const r = await fetch(API + '?aksi=daftar', { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => null);
        if (!j || !j.success) { $('#tlIsi').html(`<div class="text-center text-danger py-5">${esc((j && j.message) || 'Gagal memuat tagihan')}</div>`); return; }
        D = j;
        $('#tlInfoBayar').html(j.gateway ? `Tagihan yang belum dibayar bisa dibayar online lewat <b>${esc(j.gateway.nama)}</b>${j.gateway.sandbox ? ' <span class="badge bg-warning-subtle text-warning">mode uji coba</span>' : ''}.`
          : 'Pembayaran melalui transfer ke rekening yang tertera di invoice.');
        tampil();
      }

      function tampil() {
        const T = D.tagihan;
        if (!T.length) { $('#tlIsi').html('<div class="text-center text-muted py-5"><i class="fas fa-file-invoice fa-2x d-block mb-2"></i>Belum ada tagihan untuk klinik Anda.</div>'); return; }
        $('#tlIsi').html(T.map(t => {
          const telat = t.status === 'terbit' && t.jatuh_tempo < hariIni;
          const st = t.status === 'terbit' ? (telat ? ['st-telat', 'Lewat jatuh tempo'] : ['st-terbit', 'Belum dibayar']) : (t.status === 'lunas' ? ['st-lunas', 'Lunas'] : ['st-batal', 'Dibatalkan']);
          const pending = t.transaksi.find(x => x.status === 'pending' && x.url);
          const riwayat = t.transaksi.slice(0, 3).map(x => `<div class="tl-trx">${jam(x.created_at)} · ${esc(({ xendit: 'Xendit', midtrans: 'Midtrans' })[x.gateway] || x.gateway)} · ${esc(D.status_trx[x.status] || x.status)}${x.metode ? ' · ' + esc(x.metode) : ''}
              ${x.status === 'pending' ? ` <a href="#" data-cek="${esc(x.order_id)}">cek status</a>` : ''}</div>`).join('');
          return `<div class="tl-kartu ${t.status === 'terbit' ? 'terbit' : ''}">
            <div class="d-flex flex-wrap justify-content-between gap-3">
              <div class="min-w-0">
                <div class="d-flex align-items-center gap-2 mb-1"><span class="fw-semibold">${esc(t.nomor)}</span><span class="tl-st ${st[0]}">${st[1]}</span></div>
                <div>${esc(t.uraian)}</div>
                <div class="small text-muted">Periode ${tgl(t.periode_mulai)} – ${tgl(t.periode_akhir)} · Terbit ${tgl(t.tanggal)} · Jatuh tempo <span class="${telat ? 'text-danger fw-semibold' : ''}">${tgl(t.jatuh_tempo)}</span></div>
                ${t.status === 'lunas' ? `<div class="small text-success mt-1"><i class="fas fa-check-circle me-1"></i>Dibayar ${tgl(t.tanggal_lunas)}${t.metode_bayar ? ' · ' + esc(t.metode_bayar) : ''}</div>` : ''}
                ${riwayat ? `<div class="mt-2">${riwayat}</div>` : ''}
              </div>
              <div class="text-end">
                <div class="tl-total">${rp(t.total)}</div>
                ${Number(t.ppn) > 0 ? `<div class="small text-muted">termasuk PPN ${esc(t.ppn_persen)}%</div>` : ''}
                <div class="d-flex gap-2 justify-content-end mt-2">
                  <a class="btn btn-sm btn-light" href="module/administrator/tagihan-cetak?id=${t.id}" target="_blank" rel="noopener"><i class="fas fa-file-invoice me-1"></i>Invoice</a>
                  ${t.status === 'terbit' && D.gateway ? `<button class="btn btn-sm btn-primary" data-bayar="${t.id}"><i class="fas fa-credit-card me-1"></i>${pending ? 'Lanjutkan pembayaran' : 'Bayar online'}</button>` : ''}
                </div>
              </div>
            </div>
          </div>`;
        }).join('') + (!D.gateway && D.rekening ? `<div class="small text-muted"><b>Rekening pembayaran:</b> ${esc(D.rekening)}<br>${esc(D.catatan || '')}</div>` : ''));
      }

      $(document).on('click', '[data-bayar]', async function() {
        const t = D.tagihan.find(x => String(x.id) === this.dataset.bayar);
        const ok = await Swal.fire({ icon: 'question', title: 'Bayar ' + rp(t.total) + '?', html: `Tagihan <b>${esc(t.nomor)}</b> akan dibayar lewat <b>${esc(D.gateway.nama)}</b>. Anda akan diarahkan ke halaman pembayaran ${esc(D.gateway.nama)}.`, showCancelButton: true, confirmButtonText: 'Lanjut bayar', cancelButtonText: 'Batal' });
        if (!ok.isConfirmed) return;
        const b = $(this).prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan…');
        const j = await post({ aksi: 'bayar', id: t.id });
        if (!j.success) { b.prop('disabled', false).html('<i class="fas fa-credit-card me-1"></i>Bayar online'); return Swal.fire('Belum bisa bayar', j.message, 'error'); }
        location.href = j.url;
      });

      async function cek(orderId, diam) {
        const j = await post({ aksi: 'cek', order_id: orderId });
        if (!j.success) { if (!diam) Swal.fire('Gagal cek status', j.message, 'error'); return null; }
        return j;
      }
      $(document).on('click', '[data-cek]', async function(e) {
        e.preventDefault();
        const j = await cek(this.dataset.cek);
        if (j) { Swal.fire({ icon: j.status === 'lunas' ? 'success' : 'info', title: j.label, timer: 1800, showConfirmButton: false }); muat(); }
      });

      // kembali dari halaman gateway: ?bayar=<order_id> -> cek status (webhook bisa sedikit terlambat)
      const u = new URLSearchParams(location.search);
      const kembali = u.get('bayar');
      if (kembali) {
        try { history.replaceState(null, '', location.pathname); } catch (e) {}
        pesan('info', '<span class="spinner-border spinner-border-sm me-1"></span>Memeriksa status pembayaran…');
        (async () => {
          for (let i = 0; i < 6; i++) {
            const j = await cek(kembali, true);
            if (j && j.status === 'lunas') { pesan('success', '<i class="fas fa-check-circle me-1"></i>Pembayaran berhasil. Tagihan sudah lunas, terima kasih.'); muat(); return; }
            if (j && j.status !== 'pending') { pesan('warning', 'Pembayaran ' + esc(j.label.toLowerCase()) + '. Silakan coba bayar lagi.'); muat(); return; }
            await new Promise(r => setTimeout(r, 4000));
          }
          pesan('warning', 'Pembayaran belum terkonfirmasi. Bila sudah membayar, status akan berubah otomatis dalam beberapa menit; tekan "cek status" untuk memeriksa ulang.');
          muat();
        })();
      }
      muat();
    })();
  </script>
</body>

</html>
