<?php
$title = 'Tagihan Langganan';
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
    .tg-kpi { border: 0; border-radius: 14px; cursor: pointer; transition: transform .12s; }
    .tg-kpi:hover { transform: translateY(-2px); }
    .tg-kpi.pilih { outline: 2px solid #5d87ff; }
    .tg-kpi .ico { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .tg-kpi .angka { font-size: 1.2rem; font-weight: 700; line-height: 1.15; color: #111827; }
    .tg-kpi .ket { font-size: .76rem; color: #6b7280; }
    .tg-tabel td, .tg-tabel th { font-size: .82rem; vertical-align: middle; padding: .55rem .5rem; }
    .tg-tabel td:nth-child(2) { min-width: 190px; }
    .tg-tabel .mini { font-size: .72rem; color: #6b7280; }
    .tg-st { display: inline-block; border-radius: 20px; padding: 3px 10px; font-size: .72rem; font-weight: 600; white-space: nowrap; }
    .st-draft { background: #f1f5f9; color: #475569; } .st-terbit { background: #fef3c7; color: #b45309; } .st-telat { background: #fee2e2; color: #b91c1c; }
    .st-lunas { background: #dcfce7; color: #15803d; } .st-batal { background: #e2e8f0; color: #64748b; text-decoration: line-through; }
    .tg-total { font-size: 1.25rem; font-weight: 700; color: #4f46e5; }
    .tg-var code { cursor: pointer; }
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
              <h4 class="fw-semibold mb-1"><i class="fas fa-file-invoice-dollar text-primary me-2"></i>Tagihan Langganan</h4>
              <div class="text-muted small">Invoice langganan MediSafe per klinik. Pelunasan otomatis tercatat di tab Pembayaran Data Faskes.</div>
            </div>
            <div class="d-flex gap-2">
              <button class="btn btn-sm btn-outline-primary" id="tgSetBtn"><i class="fas fa-gear me-1"></i>Pengaturan</button>
              <button class="btn btn-sm btn-primary" id="tgBaru"><i class="fas fa-plus me-1"></i>Buat tagihan</button>
            </div>
          </div>

          <div class="alert alert-warning border-0 small d-none" id="tgBelumAtur">
            <i class="fas fa-triangle-exclamation me-1"></i>Data penerbit / rekening pembayaran belum diisi. <a href="#" id="tgAturLink">Lengkapi pengaturan</a> agar tampil di invoice.
          </div>

          <div class="row g-3 mb-3">
            <div class="col-6 col-md-4 col-xl"><div class="card tg-kpi shadow-sm mb-0" data-st="terbit"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico st-terbit"><i class="fas fa-hourglass-half"></i></div><div><div class="angka" id="kTerbitRp">-</div><div class="ket"><span id="kTerbitN">-</span> belum dibayar</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card tg-kpi shadow-sm mb-0" data-st="telat"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico st-telat"><i class="fas fa-circle-exclamation"></i></div><div><div class="angka" id="kTelatRp">-</div><div class="ket"><span id="kTelatN">-</span> lewat jatuh tempo</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card tg-kpi shadow-sm mb-0" data-st="lunas"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico st-lunas"><i class="fas fa-circle-check"></i></div><div><div class="angka" id="kLunasBln">-</div><div class="ket">Lunas bulan ini (<span id="kLunasBlnN">-</span>)</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card tg-kpi shadow-sm mb-0" data-st="lunas"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#ede9fe;color:#6d28d9"><i class="fas fa-money-bill-wave"></i></div><div><div class="angka" id="kLunasThn">-</div><div class="ket">Pendapatan tahun ini</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card tg-kpi shadow-sm mb-0" data-st="draft"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico st-draft"><i class="fas fa-file-signature"></i></div><div><div class="angka" id="kDraft">-</div><div class="ket">Draft perlu ditinjau</div></div></div></div></div>
          </div>

          <div class="card shadow-sm border-0">
            <div class="card-body">
              <div class="row g-2 mb-3">
                <div class="col-6 col-md-2">
                  <select class="form-select form-select-sm" id="fStatus">
                    <option value="">Semua status</option><option value="draft">Draft</option><option value="terbit">Belum dibayar</option>
                    <option value="telat">Lewat jatuh tempo</option><option value="lunas">Lunas</option><option value="batal">Batal</option>
                  </select>
                </div>
                <div class="col-6 col-md-3"><select class="form-select form-select-sm" id="fKlinik"><option value="">Semua klinik</option></select></div>
                <div class="col-6 col-md-2"><select class="form-select form-select-sm" id="fTahun"><option value="">Semua tahun</option></select></div>
                <div class="col-6 col-md-3"><input type="search" class="form-control form-control-sm" id="fCari" placeholder="Cari nomor / klinik…"></div>
              </div>
              <div class="table-responsive">
                <table class="table tg-tabel mb-0">
                  <thead><tr class="text-muted"><th>Nomor</th><th>Klinik</th><th>Periode</th><th class="text-end">Total</th><th>Jatuh tempo</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                  <tbody id="tgTabel"><tr><td colspan="7" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- Form tagihan -->
  <div class="modal fade" id="tgModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <form class="modal-content" id="tgForm" autocomplete="off">
        <div class="modal-header"><h5 class="modal-title" id="tgJudul">Buat Tagihan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="id">
          <div class="row g-3">
            <div class="col-md-8"><label class="form-label required">Klinik</label><select class="form-select" name="id_customer" required></select>
              <div class="form-text" id="tgKontrakInfo"></div><div class="d-flex flex-wrap gap-1 mt-1" id="tgPaket"></div></div>
            <div class="col-md-4"><label class="form-label required">Tanggal invoice</label><input type="date" class="form-control" name="tanggal" required></div>
            <div class="col-md-4"><label class="form-label required">Periode mulai</label><input type="date" class="form-control" name="periode_mulai" required></div>
            <div class="col-md-4"><label class="form-label required">Periode akhir</label><input type="date" class="form-control" name="periode_akhir" required></div>
            <div class="col-md-4"><label class="form-label required">Jatuh tempo</label><input type="date" class="form-control" name="jatuh_tempo" required></div>
            <div class="col-12"><label class="form-label">Uraian</label><input type="text" class="form-control" name="uraian" maxlength="255" placeholder="Kosongkan: Langganan Sistem Informasi Klinik MediSafe"></div>
            <div class="col-md-4"><label class="form-label required">Jumlah (Rp)</label><input type="number" class="form-control tg-hit" name="jumlah" min="0" step="1" required></div>
            <div class="col-md-4"><label class="form-label">Diskon (Rp)</label><input type="number" class="form-control tg-hit" name="diskon" min="0" step="1" value="0"></div>
            <div class="col-md-4"><label class="form-label">PPN (%)</label><input type="number" class="form-control tg-hit" name="ppn_persen" min="0" max="100" step="0.01" value="0"></div>
            <div class="col-12"><label class="form-label">Catatan internal</label><textarea class="form-control" name="catatan" rows="2" maxlength="500"></textarea></div>
          </div>
          <div class="d-flex justify-content-end align-items-baseline gap-2 mt-3"><span class="text-muted small" id="tgRinci"></span><span class="tg-total" id="tgTotal">Rp 0</span></div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button type="submit" class="btn btn-outline-primary" data-status="draft">Simpan draft</button>
          <button type="submit" class="btn btn-primary" data-status="terbit">Simpan &amp; terbitkan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Lunas -->
  <div class="modal fade" id="tgLunasModal" tabindex="-1">
    <div class="modal-dialog">
      <form class="modal-content" id="tgLunasForm">
        <div class="modal-header"><h5 class="modal-title">Catat Pembayaran</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <input type="hidden" name="id">
          <div class="alert alert-light border small" id="tgLunasInfo"></div>
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label required">Tanggal bayar</label><input type="date" class="form-control" name="tanggal" required></div>
            <div class="col-md-6"><label class="form-label required">Metode</label>
              <select class="form-select" name="metode"><option>Transfer</option><option>Tunai</option><option>QRIS</option><option>Virtual Account</option><option>Lainnya</option></select></div>
            <div class="col-12"><label class="form-label">Catatan</label><input type="text" class="form-control" name="catatan" maxlength="200" placeholder="mis. Transfer BCA a.n. Klinik …"></div>
          </div>
          <div class="form-text mt-2">Pembayaran juga dicatat di tab Pembayaran pada Data Faskes.</div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success"><i class="fas fa-check me-1"></i>Tandai lunas</button></div>
      </form>
    </div>
  </div>

  <!-- Pengaturan -->
  <div class="modal fade" id="tgSetModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <form class="modal-content" id="tgSetForm" autocomplete="off">
        <div class="modal-header"><h5 class="modal-title"><i class="fas fa-gear me-2 text-primary"></i>Pengaturan Tagihan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
          <ul class="nav nav-tabs mb-3">
            <li class="nav-item"><button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#tgS1">Invoice</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tgS2">Otomatis</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#tgS3">Pesan kirim tagihan</button></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="tgS1">
              <div class="row g-3">
                <div class="col-md-7"><label class="form-label">Nama penerbit</label><input type="text" class="form-control" name="tagihan_penerbit" maxlength="120"></div>
                <div class="col-md-5"><label class="form-label">NPWP</label><input type="text" class="form-control" name="tagihan_npwp" maxlength="40"></div>
                <div class="col-12"><label class="form-label">Alamat penerbit</label><textarea class="form-control" name="tagihan_alamat" rows="2"></textarea></div>
                <div class="col-12"><label class="form-label">Rekening pembayaran</label><textarea class="form-control" name="tagihan_rekening" rows="3" placeholder="Bank BCA 1234567890&#10;a.n. PT …"></textarea></div>
                <div class="col-12"><label class="form-label">Catatan di invoice</label><textarea class="form-control" name="tagihan_catatan" rows="2"></textarea></div>
                <div class="col-md-4"><label class="form-label">PPN bawaan (%)</label><input type="number" class="form-control" name="tagihan_ppn" min="0" max="100" step="0.01"></div>
                <div class="col-md-4"><label class="form-label">Jatuh tempo (hari)</label><input type="number" class="form-control" name="tagihan_jatuh_tempo" min="0" max="365"></div>
              </div>
            </div>
            <div class="tab-pane fade" id="tgS2">
              <label class="form-label">Buat tagihan otomatis</label>
              <select class="form-select mb-2" name="tagihan_otomatis">
                <option value="draft">Ya, sebagai draft (ditinjau dulu sebelum terbit)</option>
                <option value="terbit">Ya, langsung terbit (ikut dikirim di pengingat kontrak)</option>
                <option value="0">Tidak</option>
              </select>
              <div class="small text-muted">
                Tagihan dibuat dengan nilai kontrak (<i>Contract Amount</i>) di Data Faskes, saat:
                <ul class="mb-0">
                  <li>tanggal akhir kontrak di Data Faskes diperpanjang → tagihan untuk periode tambahan;</li>
                  <li>kontrak masuk masa pengingat (H-30/H-7 di Kesehatan Klien) → tagihan periode berikutnya.</li>
                </ul>
                Tagihan berstatus <b>terbit</b> yang belum dibayar otomatis disebut di pesan pengingat kontrak, dan PDF-nya dilampirkan di email.
              </div>
            </div>
            <div class="tab-pane fade" id="tgS3">
              <div class="small text-muted mb-2 tg-var">Variabel: <code>{klinik}</code> <code>{pic}</code> <code>{invoice}</code> <code>{periode}</code> <code>{total_tagihan}</code> <code>{jatuh_tempo}</code> <code>{rekening}</code></div>
              <div class="mb-3"><label class="form-label">Pesan WhatsApp</label><textarea class="form-control tg-tpl" name="tpl_wa_tagihan" rows="7"></textarea></div>
              <div class="mb-2"><label class="form-label">Subjek email</label><input type="text" class="form-control tg-tpl" name="tpl_subjek_tagihan"></div>
              <div><label class="form-label">Isi email <span class="text-muted small">(PDF invoice dilampirkan)</span></label><textarea class="form-control tg-tpl" name="tpl_email_tagihan" rows="8"></textarea></div>
              <div class="form-text">Penyedia WhatsApp &amp; SMTP diatur di Kesehatan Klien → Pengingat kontrak.</div>
            </div>
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button><button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Simpan</button></div>
      </form>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>

  <script>
    (function() {
      const API = 'controller/master/tagihanController.php';
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp ' + Math.round(Number(n || 0)).toLocaleString('id-ID');
      const rpS = n => { n = Number(n || 0); return n >= 1e9 ? 'Rp ' + (n / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M' : n >= 1e6 ? 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt' : rp(n); };
      const tgl = s => { if (!s) return '-'; const d = new Date(String(s).slice(0, 10) + 'T00:00'); return isNaN(d) ? s : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }); };
      const iso = d => new Date(d.getTime() - d.getTimezoneOffset() * 6e4).toISOString().slice(0, 10);
      const tambahHari = (s, n) => { const d = new Date(s + 'T00:00'); d.setDate(d.getDate() + n); return iso(d); };
      const ST = { draft: 'Draft', terbit: 'Belum dibayar', lunas: 'Lunas', batal: 'Batal' };
      let data = [], klinik = [], hargaProduk = {}, setting = {}, tunda = null, statusSimpan = 'draft';
      const mTg = new bootstrap.Modal(document.getElementById('tgModal'));
      const mLunas = new bootstrap.Modal(document.getElementById('tgLunasModal'));
      const mSet = new bootstrap.Modal(document.getElementById('tgSetModal'));

      function api(d, post) {
        const o = { cache: 'no-store', credentials: 'same-origin' };
        let url = API;
        if (post) { o.method = 'POST'; o.body = new URLSearchParams(d); } else url += '?' + new URLSearchParams(d);
        return fetch(url, o).then(r => r.json().catch(() => ({ success: false, message: 'Respons server tidak valid (HTTP ' + r.status + ')' })))
          .catch(() => ({ success: false, message: 'Tidak dapat terhubung ke server' }));
      }

      function muat() {
        api({ aksi: 'daftar', status: $('#fStatus').val(), id_customer: $('#fKlinik').val(), tahun: $('#fTahun').val(), q: $('#fCari').val().trim() }).then(j => {
          if (!j.success) return $('#tgTabel').html(`<tr><td colspan="7" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`);
          data = j.data;
          const r = j.ringkas;
          $('#kTerbitRp').text(rpS(r.terbit_rp)); $('#kTerbitN').text(r.terbit_n || 0);
          $('#kTelatRp').text(rpS(r.telat_rp)); $('#kTelatN').text(r.telat_n || 0);
          $('#kLunasBln').text(rpS(r.lunas_bln_rp)); $('#kLunasBlnN').text(r.lunas_bln_n || 0);
          $('#kLunasThn').text(rpS(r.lunas_thn_rp)); $('#kDraft').text(r.draft_n || 0);
          $('.tg-kpi').removeClass('pilih');
          if ($('#fStatus').val()) $(`.tg-kpi[data-st="${$('#fStatus').val()}"]`).first().addClass('pilih');
          render();
        });
      }

      function aksiBtn(t) {
        const b = [`<a class="btn btn-light" href="module/administrator/tagihan-cetak.php?id=${t.id}" target="_blank" title="Cetak / PDF"><i class="fas fa-print"></i></a>`];
        if (t.status === 'draft') {
          b.push(`<button class="btn btn-light" data-ubah="${t.id}" title="Ubah"><i class="fas fa-pen"></i></button>`);
          b.push(`<button class="btn btn-light text-primary" data-terbit="${t.id}" title="Terbitkan"><i class="fas fa-paper-plane"></i></button>`);
        }
        if (t.status === 'terbit' || t.status === 'lunas') b.push(`<button class="btn btn-light text-success" data-kirim="${t.id}" title="Kirim ke PIC (WA / email + PDF)"><i class="fab fa-whatsapp"></i></button>`);
        if (t.status === 'terbit') b.push(`<button class="btn btn-success" data-lunas="${t.id}" title="Catat pembayaran"><i class="fas fa-check"></i></button>`);
        if (t.status === 'draft' || t.status === 'terbit') b.push(`<button class="btn btn-light text-danger" data-batal="${t.id}" title="Batalkan"><i class="fas fa-ban"></i></button>`);
        return `<div class="btn-group btn-group-sm">${b.join('')}</div>`;
      }

      function render() {
        if (!data.length) return $('#tgTabel').html('<tr><td colspan="7" class="text-center text-muted py-4">Belum ada tagihan. Klik <b>Buat tagihan</b>.</td></tr>');
        $('#tgTabel').html(data.map(t => {
          const telat = +t.telat === 1;
          const st = telat ? `<span class="tg-st st-telat">Telat ${t.hari_telat} hari</span>` : `<span class="tg-st st-${t.status}">${ST[t.status] || t.status}</span>`;
          const sumber = t.sumber !== 'manual' ? `<span class="mini"> · otomatis</span>` : '';
          return `<tr>
            <td><div class="fw-semibold">${esc(t.nomor)}</div><div class="mini">${esc(tgl(t.tanggal))}${sumber}</div></td>
            <td><div class="fw-semibold">${esc(t.clinic_name || '#' + t.id_customer)}</div><div class="mini">${esc(t.pic_name || '-')}</div></td>
            <td class="text-nowrap">${esc(tgl(t.periode_mulai))}<div class="mini">s.d. ${esc(tgl(t.periode_akhir))}</div></td>
            <td class="text-end fw-semibold text-nowrap">${rp(t.total)}${+t.diskon > 0 || +t.ppn > 0 ? `<div class="mini">${+t.diskon > 0 ? 'diskon ' + rp(t.diskon) : ''}${+t.ppn > 0 ? ' PPN ' + rp(t.ppn) : ''}</div>` : ''}</td>
            <td class="text-nowrap ${telat ? 'text-danger fw-semibold' : ''}">${esc(tgl(t.jatuh_tempo))}</td>
            <td>${st}${t.status === 'lunas' ? `<div class="mini">${esc(tgl(t.tanggal_lunas))} · ${esc(t.metode_bayar || '')}</div>` : ''}${t.status === 'batal' && t.alasan_batal ? `<div class="mini">${esc(t.alasan_batal)}</div>` : ''}${t.terkirim_at ? `<div class="mini"><i class="fas fa-paper-plane me-1"></i>dikirim ${esc(tgl(t.terkirim_at))}</div>` : ''}</td>
            <td class="text-end text-nowrap">${aksiBtn(t)}</td></tr>`;
        }).join(''));
      }

      function muatKlinik() {
        return api({ aksi: 'klinik' }).then(j => {
          if (!j.success) return;
          klinik = j.data;
          hargaProduk = j.harga || {};
          const opsi = klinik.map(k => `<option value="${k.id_customer}">${esc(k.clinic_name)}</option>`).join('');
          $('#fKlinik').append(opsi);
          $('[name="id_customer"]').html('<option value="">-- pilih klinik --</option>' + opsi);
        });
      }

      function hitung() {
        const f = $('#tgForm')[0];
        const j = +f.jumlah.value || 0, d = +f.diskon.value || 0, p = +f.ppn_persen.value || 0;
        const dasar = Math.max(0, j - d), ppn = Math.round(dasar * p / 100);
        $('#tgTotal').text(rp(dasar + ppn));
        $('#tgRinci').text((d ? 'setelah diskon ' + rp(dasar) : '') + (ppn ? ' + PPN ' + rp(ppn) : ''));
      }

      function isiDariKlinik(idc) {
        const k = klinik.find(x => String(x.id_customer) === String(idc));
        const f = $('#tgForm')[0];
        if (!k) { $('#tgKontrakInfo').text(''); $('#tgPaket').empty(); return; }
        $('#tgKontrakInfo').html(`Produk: <b>${esc(k.produk || '-')}</b> · Kontrak: ${k.contract_end ? esc(tgl(k.contract_start)) + ' – ' + esc(tgl(k.contract_end)) : 'belum diisi'} · nilai ${+k.contract_amount ? rp(k.contract_amount) : '-'}`);
        renderPaket(k);
        if (f.id.value) return;
        f.periode_mulai.value = k.usul_mulai;
        f.periode_akhir.value = k.usul_akhir;
        if (+k.contract_amount) f.jumlah.value = Math.round(+k.contract_amount);
        hitung();
      }

      // paket harga produk (Produk & Harga) -> isi jumlah sesuai lama periode; perhitungan sama dengan phJumlahPeriode()
      const PER = { bulan: '/bln', tahun: '/thn', sekali: 'sekali' };
      function bulanPeriode() {
        const f = $('#tgForm')[0];
        if (!f.periode_mulai.value || !f.periode_akhir.value || f.periode_akhir.value < f.periode_mulai.value) return 1;
        const a = new Date(f.periode_mulai.value + 'T00:00:00'), b = new Date(f.periode_akhir.value + 'T00:00:00');
        b.setDate(b.getDate() + 1);
        let bln = (b.getFullYear() - a.getFullYear()) * 12 + (b.getMonth() - a.getMonth()), hr = b.getDate() - a.getDate();
        if (hr < 0) { bln--; hr += new Date(b.getFullYear(), b.getMonth(), 0).getDate(); }
        return Math.max(1, Math.min(60, bln + (hr >= 15 ? 1 : 0)));
      }
      function renderPaket(k) {
        const L = hargaProduk[k.lini] || [];
        $('#tgPaket').html(L.length ? '<span class="small text-muted me-1">Pakai harga:</span>' + L.map(p => `<button type="button" class="btn btn-sm btn-outline-secondary py-0" data-paket="${p.id}" title="${esc(p.keterangan || '')}">${esc(p.nama_paket)} · ${rp(p.harga)} ${PER[p.periode] || ''}</button>`).join('')
          : `<span class="small text-muted">Belum ada harga untuk produk ${esc(k.produk || '')} — atur di menu Produk &amp; Harga.</span>`);
      }
      $(document).on('click', '#tgPaket [data-paket]', function() {
        const f = $('#tgForm')[0];
        const k = klinik.find(x => String(x.id_customer) === String(f.id_customer.value)); if (!k) return;
        const p = (hargaProduk[k.lini] || []).find(x => String(x.id) === this.dataset.paket); if (!p) return;
        const bln = bulanPeriode();
        f.jumlah.value = p.periode === 'bulan' ? Math.round(p.harga * bln) : p.periode === 'tahun' ? Math.round(p.harga * bln / 12) : Math.round(p.harga);
        if (!f.uraian.value.trim()) f.uraian.value = `Langganan MediSafe ${k.produk} – Paket ${p.nama_paket}`.slice(0, 255);
        hitung();
        Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: p.periode === 'sekali' ? 'Jumlah diisi biaya sekali bayar' : `Jumlah diisi untuk ${bln} bulan`, showConfirmButton: false, timer: 2200 });
      });

      function bukaForm(t) {
        const f = $('#tgForm')[0];
        f.reset();
        f.id.value = t ? t.id : '';
        $('#tgJudul').text(t ? 'Ubah Tagihan ' + t.nomor : 'Buat Tagihan');
        const hari = iso(new Date());
        if (t) {
          ['id_customer', 'periode_mulai', 'periode_akhir', 'uraian', 'tanggal', 'jatuh_tempo', 'catatan'].forEach(k => f[k].value = t[k] || '');
          f.jumlah.value = Math.round(+t.jumlah); f.diskon.value = Math.round(+t.diskon); f.ppn_persen.value = +t.ppn_persen;
          isiDariKlinik(t.id_customer);
        } else {
          f.tanggal.value = hari;
          f.jatuh_tempo.value = tambahHari(hari, +setting.tagihan_jatuh_tempo || 14);
          f.ppn_persen.value = +setting.tagihan_ppn || 0;
          $('#tgKontrakInfo').text(''); $('#tgPaket').empty();
        }
        hitung();
        mTg.show();
      }

      async function simpan(abaikan) {
        const d = Object.fromEntries(new FormData($('#tgForm')[0]));
        d.aksi = 'simpan'; d.status = statusSimpan;
        if (abaikan) d.abaikan_irisan = 1;
        const h = await api(d, true);
        if (!h.success && h.irisan) {
          const r = await Swal.fire({ icon: 'warning', title: 'Periode beririsan', text: h.message + ' Tetap simpan?', showCancelButton: true, confirmButtonText: 'Tetap simpan', cancelButtonText: 'Batal' });
          if (r.isConfirmed) return simpan(true);
          return;
        }
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        mTg.hide();
        Swal.fire({ icon: 'success', title: h.data.nomor, text: statusSimpan === 'terbit' ? 'Tagihan diterbitkan' : 'Draft tersimpan', timer: 1500, showConfirmButton: false });
        muat();
      }

      function muatSetting() {
        return api({ aksi: 'setting' }).then(j => {
          if (!j.success) return;
          setting = j.data;
          $('#tgBelumAtur').toggleClass('d-none', !!(setting.tagihan_rekening && setting.tagihan_alamat));
        });
      }

      /* ===== event ===== */
      $('#fStatus, #fKlinik, #fTahun').on('change', muat);
      $('#fCari').on('input', () => { clearTimeout(tunda); tunda = setTimeout(muat, 350); });
      $('.tg-kpi').on('click', function() { const s = $(this).data('st'); $('#fStatus').val($('#fStatus').val() === s ? '' : s); muat(); });
      $('#tgBaru').on('click', () => bukaForm(null));
      $('[name="id_customer"]').on('change', function() { isiDariKlinik(this.value); });
      $('.tg-hit').on('input', hitung);
      $('[name="tanggal"]').on('change', function() { const f = $('#tgForm')[0]; if (!f.id.value) f.jatuh_tempo.value = tambahHari(this.value, +setting.tagihan_jatuh_tempo || 14); });
      $('#tgForm [type="submit"]').on('click', function() { statusSimpan = $(this).data('status'); });
      $('#tgForm').on('submit', e => { e.preventDefault(); simpan(false); });
      $(document).on('click', '[data-ubah]', function() { bukaForm(data.find(t => t.id == $(this).data('ubah'))); });
      $(document).on('click', '[data-terbit]', async function() {
        const t = data.find(x => x.id == $(this).data('terbit'));
        const r = await Swal.fire({ icon: 'question', title: 'Terbitkan ' + t.nomor + '?', html: `${esc(t.clinic_name)}<br><b>${rp(t.total)}</b><div class="small text-muted mt-2">Tagihan terbit tidak bisa diubah lagi (hanya dibatalkan).</div>`, showCancelButton: true, confirmButtonText: 'Terbitkan', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        const h = await api({ aksi: 'terbitkan', id: t.id }, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        muat();
      });
      $(document).on('click', '[data-lunas]', function() {
        const t = data.find(x => x.id == $(this).data('lunas'));
        const f = $('#tgLunasForm')[0];
        f.reset(); f.id.value = t.id; f.tanggal.value = iso(new Date());
        $('#tgLunasInfo').html(`<b>${esc(t.nomor)}</b> · ${esc(t.clinic_name)}<br>Total <b>${rp(t.total)}</b>`);
        mLunas.show();
      });
      $('#tgLunasForm').on('submit', async function(e) {
        e.preventDefault();
        const d = Object.fromEntries(new FormData(this)); d.aksi = 'lunas';
        const h = await api(d, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        mLunas.hide();
        Swal.fire({ icon: 'success', title: 'Lunas', text: h.data.nomor, timer: 1300, showConfirmButton: false });
        muat();
      });
      $(document).on('click', '[data-batal]', async function() {
        const t = data.find(x => x.id == $(this).data('batal'));
        const r = await Swal.fire({ icon: 'warning', title: 'Batalkan ' + t.nomor + '?', input: 'text', inputPlaceholder: 'Alasan pembatalan', showCancelButton: true, confirmButtonText: 'Batalkan tagihan', cancelButtonText: 'Kembali',
          inputValidator: v => !v.trim() && 'Isi alasan' });
        if (!r.isConfirmed) return;
        const h = await api({ aksi: 'batal', id: t.id, alasan: r.value }, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        muat();
      });
      $(document).on('click', '[data-kirim]', async function() {
        const t = data.find(x => x.id == $(this).data('kirim'));
        const opsi = {};
        if (t.pic_phone) opsi.wa = 'WhatsApp — ' + t.pic_phone;
        if (t.pic_email) opsi.email = 'Email + PDF — ' + t.pic_email;
        if (!Object.keys(opsi).length) return Swal.fire('Kontak PIC kosong', 'Isi nomor HP / email PIC di Data Faskes.', 'info');
        if (Object.keys(opsi).length > 1) opsi.semua = 'WhatsApp + Email';
        const r = await Swal.fire({ title: 'Kirim ' + t.nomor, html: `${esc(t.clinic_name)} · <b>${rp(t.total)}</b>`, input: 'select', inputOptions: opsi, inputValue: opsi.semua ? 'semua' : Object.keys(opsi)[0], showCancelButton: true, confirmButtonText: 'Kirim', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        Swal.fire({ title: 'Mengirim…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const h = await api({ aksi: 'kirim', id: t.id, kanal: r.value }, true);
        Swal.fire({ icon: h.success ? 'success' : 'error', title: h.message, html: (h.hasil || []).map(x => `<div class="small">${x.kanal === 'wa' ? 'WhatsApp' : 'Email'}: ${esc(x.pesan)}</div>`).join('') });
        muat();
      });
      $('#tgSetBtn, #tgAturLink').on('click', e => {
        e.preventDefault();
        muatSetting().then(() => {
          const f = $('#tgSetForm')[0];
          Object.keys(setting).forEach(k => { if (f[k]) f[k].value = setting[k]; });
          mSet.show();
        });
      });
      $(document).on('mousedown', '.tg-var code', e => e.preventDefault());
      $(document).on('click', '.tg-var code', function() {
        const el = document.activeElement && document.activeElement.classList.contains('tg-tpl') ? document.activeElement : $('[name="tpl_wa_tagihan"]')[0];
        const v = $(this).text(), a = el.selectionStart ?? el.value.length, b = el.selectionEnd ?? a;
        el.value = el.value.slice(0, a) + v + el.value.slice(b); el.focus(); el.selectionStart = el.selectionEnd = a + v.length;
      });
      $('#tgSetForm').on('submit', async function(e) {
        e.preventDefault();
        const d = Object.fromEntries(new FormData(this)); d.aksi = 'setting_simpan';
        const h = await api(d, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        mSet.hide();
        Swal.fire({ icon: 'success', title: 'Tersimpan', timer: 1100, showConfirmButton: false });
        muatSetting();
      });

      const th = new Date().getFullYear();
      for (let y = th; y >= th - 4; y--) $('#fTahun').append(`<option value="${y}">${y}</option>`);
      const qs = new URLSearchParams(location.search);
      if (qs.get('status')) $('#fStatus').val(qs.get('status'));
      Promise.all([muatKlinik(), muatSetting()]).then(() => {
        if (qs.get('id_customer')) $('#fKlinik').val(qs.get('id_customer'));
        muat();
      });
    })();
  </script>
</body>

</html>
