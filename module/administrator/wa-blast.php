<?php
$title = 'WA Blast';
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
    .wb-gw { border: 2px solid #e5eaef; border-radius: 14px; padding: 12px 14px; cursor: pointer; height: 100%; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .wb-gw:hover { border-color: #c9d2dc; }
    .wb-gw.on { border-color: #25d366; box-shadow: 0 0 0 3px rgba(37, 211, 102, .15); }
    .wb-gw .nm { font-weight: 700; color: #2a3547; }
    .wb-gw .ket { font-size: .76rem; color: #6b7280; }
    .wb-daftar { max-height: 380px; overflow: auto; border: 1px solid #e5eaef; border-radius: 10px; }
    .wb-daftar table td, .wb-daftar table th { font-size: .78rem; vertical-align: middle; white-space: nowrap; }
    .wb-daftar thead th { position: sticky; top: 0; background: #f6f8fb; z-index: 1; }
    .wb-chip { cursor: pointer; user-select: none; }
    .wb-chip.on { background: #5d87ff !important; color: #fff !important; }
    .wb-hp { background: #e5ddd5; border-radius: 12px; padding: 14px; min-height: 140px; }
    .wb-bubble { background: #dcf8c6; border-radius: 10px 10px 2px 10px; padding: 8px 10px; font-size: .82rem; white-space: pre-wrap; word-break: break-word; max-width: 92%; margin-left: auto; box-shadow: 0 1px 1px rgba(0, 0, 0, .08); }
    .wb-st { display: inline-block; border-radius: 20px; padding: 2px 9px; font-size: .7rem; font-weight: 600; }
    .st-berjalan, .st-proses { background: #dbeafe; color: #1d4ed8; } .st-jeda, .st-antri { background: #fef3c7; color: #b45309; }
    .st-selesai, .st-terkirim { background: #dcfce7; color: #15803d; } .st-batal, .st-gagal { background: #fee2e2; color: #b91c1c; }
    .wb-tabel td, .wb-tabel th { font-size: .8rem; vertical-align: middle; }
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

          <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
              <h4 class="fw-semibold mb-1"><i class="fab fa-whatsapp text-success me-2"></i>WA Blast</h4>
              <div class="text-muted small">Kirim pesan WhatsApp ke PIC faskes dan/atau nomor lain sekaligus. Pesan dikirim bertahap sesuai jeda agar nomor pengirim tidak diblokir.</div>
            </div>
            <span id="wbGwInfo" class="small"></span>
          </div>

          <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tKirim" type="button"><i class="fas fa-paper-plane me-1"></i>Kirim Blast</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tRiwayat" type="button" id="tabRiwayat"><i class="fas fa-history me-1"></i>Riwayat</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tGateway" type="button"><i class="fas fa-plug me-1"></i>Pengaturan Gateway</button></li>
          </ul>

          <div class="tab-content">
            <!-- ================= KIRIM ================= -->
            <div class="tab-pane fade show active" id="tKirim">
              <div class="row g-3">
                <div class="col-lg-7">
                  <div class="card border-0 shadow-sm"><div class="card-body">
                    <h6 class="fw-semibold mb-2">1. Penerima — PIC faskes</h6>
                    <div class="d-flex flex-wrap gap-1 mb-2" id="wbFilter">
                      <span class="badge bg-light text-dark wb-chip on" data-f="semua">Semua</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="aktif">Faskes aktif</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="bpjs">Rekanan BPJS</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="umum">Klinik umum</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="praktik">Praktik mandiri</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="gigi">Klinik gigi</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="puskesmas">Puskesmas</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="kecantikan">Klinik kecantikan</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="hewan">Klinik hewan</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="kontrak_aktif">Kontrak aktif</span>
                      <span class="badge bg-light text-dark wb-chip" data-f="kontrak_habis">Kontrak habis</span>
                    </div>
                    <div class="input-group input-group-sm mb-2">
                      <span class="input-group-text"><i class="fas fa-search"></i></span>
                      <input type="text" class="form-control" id="wbCari" placeholder="Cari klinik / PIC / nomor">
                    </div>
                    <div class="wb-daftar">
                      <table class="table table-sm table-hover mb-0">
                        <thead><tr>
                          <th style="width:28px"><input type="checkbox" class="form-check-input" id="wbSemua" title="Pilih semua yang tampil & punya nomor"></th>
                          <th>Klinik</th><th>PIC</th><th>Nomor WA</th><th>Keterangan</th>
                        </tr></thead>
                        <tbody id="wbFaskes"><tr><td colspan="5" class="text-center text-muted py-3">Memuat…</td></tr></tbody>
                      </table>
                    </div>
                    <div class="small text-muted mt-1" id="wbFaskesInfo"></div>

                    <h6 class="fw-semibold mt-3 mb-1">Nomor lain (opsional)</h6>
                    <textarea class="form-control form-control-sm font-monospace" id="wbManual" rows="3" placeholder="Satu nomor per baris, boleh dengan nama:&#10;081234567890,Budi&#10;6285700001111"></textarea>
                    <div class="small text-muted mt-1" id="wbManualInfo">Format 08… atau 62…; nama opsional setelah koma.</div>
                  </div></div>
                </div>

                <div class="col-lg-5">
                  <div class="card border-0 shadow-sm"><div class="card-body">
                    <h6 class="fw-semibold mb-2">2. Pesan</h6>
                    <div class="mb-2">
                      <label class="form-label small mb-1">Judul (untuk riwayat)</label>
                      <input type="text" class="form-control form-control-sm" id="wbJudul" maxlength="150" placeholder="mis. Info pemeliharaan server 28 Des">
                    </div>
                    <div class="mb-1">
                      <label class="form-label small mb-1">Isi pesan</label>
                      <textarea class="form-control form-control-sm" id="wbPesan" rows="7" maxlength="4000" placeholder="Yth. {nama},&#10;&#10;…"></textarea>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                      <span class="text-muted">Variabel:
                        <a href="javascript:;" class="wb-var" data-v="{nama}">{nama}</a>
                        <a href="javascript:;" class="wb-var" data-v="{klinik}">{klinik}</a> · *tebal* _miring_</span>
                      <span class="text-muted" id="wbHitung">0/4000</span>
                    </div>
                    <div class="wb-hp mb-2"><div class="wb-bubble" id="wbPratinjau"><span class="text-muted">Pratinjau pesan…</span></div></div>
                    <div class="row g-2 align-items-end">
                      <div class="col-6">
                        <label class="form-label small mb-1">Jeda antar pesan (detik)</label>
                        <input type="number" class="form-control form-control-sm" id="wbJeda" min="3" max="300" value="10">
                      </div>
                      <div class="col-6 small text-muted" id="wbEstimasi"></div>
                    </div>
                    <div class="input-group input-group-sm mt-2">
                      <input type="text" class="form-control" id="wbTesNo" placeholder="Nomor uji, mis. 0812…">
                      <button class="btn btn-outline-success" type="button" id="wbTes"><i class="fas fa-vial me-1"></i>Kirim uji</button>
                    </div>
                    <button class="btn btn-success w-100 mt-3" type="button" id="wbMulai"><i class="fab fa-whatsapp me-1"></i>Mulai Blast (<span id="wbJumlah">0</span> nomor)</button>
                  </div></div>
                </div>
              </div>
            </div>

            <!-- ================= RIWAYAT ================= -->
            <div class="tab-pane fade" id="tRiwayat">
              <div class="card border-0 shadow-sm"><div class="card-body">
                <div class="table-responsive">
                  <table class="table table-hover wb-tabel mb-0">
                    <thead><tr><th>#</th><th>Judul</th><th>Gateway</th><th>Progres</th><th>Status</th><th>Dibuat</th><th></th></tr></thead>
                    <tbody id="wbRiwayat"><tr><td colspan="7" class="text-center text-muted py-3">Memuat…</td></tr></tbody>
                  </table>
                </div>
              </div></div>
            </div>

            <!-- ================= GATEWAY ================= -->
            <div class="tab-pane fade" id="tGateway">
              <form id="wbGwForm" autocomplete="off">
                <div class="card border-0 shadow-sm"><div class="card-body">
                  <div class="text-muted small mb-2">Gateway ini dipakai bersama oleh WA Blast, pengingat kontrak (Kesehatan Klien) dan kirim tagihan langganan.</div>
                  <div class="row g-3 mb-3">
                    <div class="col-md-3 col-6"><label class="wb-gw d-block" data-gw="fonnte"><input type="radio" name="wa_provider" value="fonnte" class="d-none">
                      <div class="nm">Fonnte</div><div class="ket">api.fonnte.com — cukup Token device.</div></label></div>
                    <div class="col-md-3 col-6"><label class="wb-gw d-block" data-gw="watzap"><input type="radio" name="wa_provider" value="watzap" class="d-none">
                      <div class="nm">Watzap</div><div class="ket">api.watzap.id — API Key + Number Key (paket Plus/Premium).</div></label></div>
                    <div class="col-md-3 col-6"><label class="wb-gw d-block" data-gw="wablas"><input type="radio" name="wa_provider" value="wablas" class="d-none">
                      <div class="nm">Wablas</div><div class="ket">URL server + Token device.</div></label></div>
                    <div class="col-md-3 col-6"><label class="wb-gw d-block" data-gw="webhook"><input type="radio" name="wa_provider" value="webhook" class="d-none">
                      <div class="nm">Webhook</div><div class="ket">Gateway sendiri: POST JSON {phone, message}.</div></label></div>
                  </div>
                  <div class="row g-3">
                    <div class="col-md-6 gw-url">
                      <label class="form-label small mb-1" id="lblUrl">URL server</label>
                      <input type="url" class="form-control" name="wa_url" placeholder="https://tegal.wablas.com">
                    </div>
                    <div class="col-md-6 gw-num">
                      <label class="form-label small mb-1">Number Key Watzap</label>
                      <input type="text" class="form-control font-monospace" name="wa_number_key" placeholder="Number Key atau ALL">
                      <div class="form-text">Dashboard Watzap → menu WhatsApp → tab API → kolom Kunci nomor. ALL = semua nomor API yang terhubung.</div>
                    </div>
                    <div class="col-md-6">
                      <label class="form-label small mb-1" id="lblToken">Token</label>
                      <input type="password" class="form-control font-monospace" name="wa_token" autocomplete="new-password">
                      <div class="form-text" id="infoToken"></div>
                      <div class="form-check mt-1 d-none" id="boxHapus"><input class="form-check-input" type="checkbox" name="hapus_wa_token" value="1" id="hapusToken"><label class="form-check-label small" for="hapusToken">Hapus token tersimpan</label></div>
                    </div>
                  </div>
                  <div class="d-flex flex-wrap gap-2 mt-3">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-save me-1"></i>Simpan</button>
                    <div class="input-group" style="max-width:360px">
                      <input type="text" class="form-control" id="gwTesNo" placeholder="Nomor uji, mis. 0812…">
                      <button class="btn btn-outline-success" type="button" id="gwTes">Kirim tes</button>
                    </div>
                  </div>
                </div></div>
              </form>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- detail / progres blast -->
  <div class="modal fade" id="wbModal" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title" id="wbmJudul">Blast</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="d-flex justify-content-between small mb-1"><span id="wbmStatus"></span><span id="wbmAngka"></span></div>
          <div class="progress mb-2" style="height:10px">
            <div class="progress-bar bg-success" id="wbmOk" style="width:0"></div>
            <div class="progress-bar bg-danger" id="wbmGagal" style="width:0"></div>
          </div>
          <div class="small text-muted mb-2" id="wbmInfo"></div>
          <div class="d-flex flex-wrap gap-1 mb-2" id="wbmFilter">
            <span class="badge bg-light text-dark wb-chip on" data-s="">Semua</span>
            <span class="badge bg-light text-dark wb-chip" data-s="antri">Antri</span>
            <span class="badge bg-light text-dark wb-chip" data-s="terkirim">Terkirim</span>
            <span class="badge bg-light text-dark wb-chip" data-s="gagal">Gagal</span>
          </div>
          <div class="table-responsive" style="max-height:340px">
            <table class="table table-sm wb-tabel mb-0">
              <thead><tr><th>Nomor</th><th>Nama</th><th>Klinik</th><th>Status</th><th>Keterangan</th></tr></thead>
              <tbody id="wbmTarget"></tbody>
            </table>
          </div>
        </div>
        <div class="modal-footer justify-content-between">
          <div class="small text-muted">Biarkan jendela ini terbuka selama pengiriman berjalan.</div>
          <div class="d-flex gap-2" id="wbmTombol"></div>
        </div>
      </div>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>
  <script>
    (function() {
      const API = 'controller/master/waBlastController';
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const LBL_ST = { berjalan: 'Berjalan', jeda: 'Dijeda', selesai: 'Selesai', batal: 'Dibatalkan', antri: 'Antri', proses: 'Proses', terkirim: 'Terkirim', gagal: 'Gagal' };
      const st = s => `<span class="wb-st st-${esc(s)}">${esc(LBL_ST[s] || s)}</span>`;
      let FASKES = [], PILIH = new Set(), FILTER = 'semua', GW = null, SIAP = '';
      let AKTIF = null, LOOP = null, TARGET_FILTER = '';

      const get = p => $.getJSON(API, p);
      const post = d => $.ajax({ url: API, method: 'POST', data: d, dataType: 'json', traditional: false });
      const gagal = x => (x && x.responseJSON && x.responseJSON.message) || 'Gagal menghubungi server';

      /* ---------- gateway ---------- */
      function tampilGw(g, siap) {
        GW = g; SIAP = siap;
        const nama = g.provider[g.wa_provider] || g.wa_provider;
        $('#wbGwInfo').html(siap
          ? `<span class="text-danger"><i class="fas fa-exclamation-circle me-1"></i>${esc(siap)}</span>`
          : `<span class="text-success"><i class="fas fa-check-circle me-1"></i>Gateway: <b>${esc(nama)}</b></span>`);
        const f = $('#wbGwForm')[0];
        f.wa_url.value = g.wa_url || ''; f.wa_number_key.value = g.wa_number_key || ''; f.wa_token.value = '';
        f.wa_token.placeholder = g.wa_token_ada ? '•••••••• (tersimpan — kosongkan bila tidak diubah)' : 'Belum diisi';
        $('#boxHapus').toggleClass('d-none', !g.wa_token_ada); $('#hapusToken').prop('checked', false);
        $(`#wbGwForm input[name="wa_provider"][value="${g.wa_provider}"]`).prop('checked', true);
        aturGw();
      }
      function aturGw() {
        const p = $('#wbGwForm input[name="wa_provider"]:checked').val();
        $('.wb-gw').each(function() { $(this).toggleClass('on', $(this).data('gw') === p); });
        $('.gw-url').toggle(p === 'wablas' || p === 'webhook');
        $('.gw-num').toggle(p === 'watzap');
        $('#lblUrl').text(p === 'wablas' ? 'URL server Wablas' : 'URL webhook');
        $('#wbGwForm [name="wa_url"]').attr('placeholder', p === 'wablas' ? 'https://tegal.wablas.com' : 'https://gateway.domain.com/send');
        $('#lblToken').text(p === 'watzap' ? 'API Key Watzap' : p === 'webhook' ? 'Bearer token' : 'Token device');
        $('#infoToken').text(p === 'fonnte' ? 'Dashboard fonnte.com → Device → Token.' : p === 'watzap' ? 'app.watzap.id → API & MCP → Credentials.' : p === 'wablas' ? 'Dashboard Wablas → Device → Token.' : 'Dikirim sebagai header Authorization: Bearer <token>.');
      }
      $(document).on('change', '#wbGwForm input[name="wa_provider"]', aturGw);
      $('#wbGwForm').on('submit', function(e) {
        e.preventDefault();
        const d = Object.fromEntries(new FormData(this)); d.aksi = 'gateway_simpan';
        if (!d.wa_provider) return Swal.fire('Perhatian', 'Pilih penyedia gateway.', 'warning');
        post(d).done(j => { if (!j.success) return Swal.fire('Gagal', j.message, 'error'); tampilGw(j.gateway, j.siap); Swal.fire({ icon: 'success', title: 'Tersimpan', timer: 1300, showConfirmButton: false }); })
          .fail(x => Swal.fire('Gagal', gagal(x), 'error'));
      });
      function tes(no, pesan, btn) {
        if (!no.trim()) return Swal.fire('Perhatian', 'Isi nomor uji.', 'warning');
        const asli = btn.html(); btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span>');
        post({ aksi: 'tes', tujuan: no, pesan: pesan || '' }).done(j => Swal.fire(j.success ? 'Terkirim' : 'Gagal', j.message, j.success ? 'success' : 'error'))
          .fail(x => Swal.fire('Gagal', gagal(x), 'error')).always(() => btn.prop('disabled', false).html(asli));
      }
      $('#gwTes').on('click', function() { tes($('#gwTesNo').val(), '', $(this)); });
      $('#wbTes').on('click', function() { tes($('#wbTesNo').val(), $('#wbPesan').val(), $(this)); });

      /* ---------- penerima ---------- */
      function lolos(f) {
        if (FILTER === 'aktif') return f.aktif;
        if (FILTER === 'bpjs') return f.bpjs;
        if (FILTER === 'umum') return !f.bpjs;
        if (FILTER === 'praktik') return f.lini === 'praktik';
        if (FILTER === 'gigi') return f.lini === 'gigi';
        if (FILTER === 'puskesmas') return f.lini === 'puskesmas';
        if (FILTER === 'kecantikan') return f.lini === 'kecantikan';
        if (FILTER === 'hewan') return f.lini === 'hewan';
        if (FILTER === 'kontrak_aktif') return f.kontrak === 'aktif';
        if (FILTER === 'kontrak_habis') return f.kontrak === 'habis';
        return true;
      }
      function tampak() {
        const q = $('#wbCari').val().toLowerCase().trim();
        return FASKES.filter(f => lolos(f) && (!q || (f.klinik + ' ' + f.pic + ' ' + f.nomor).toLowerCase().includes(q)));
      }
      function renderFaskes() {
        const rows = tampak();
        $('#wbFaskes').html(rows.length ? rows.map(f => {
          const ket = [f.aktif ? '' : '<span class="badge bg-secondary-subtle text-secondary">nonaktif</span>',
            f.lini === 'praktik' ? '<span class="badge bg-primary-subtle text-primary">praktik</span>' : f.lini === 'gigi' ? '<span class="badge bg-info-subtle text-info">gigi</span>' : f.lini === 'puskesmas' ? '<span class="badge bg-warning-subtle text-warning">puskesmas</span>' : f.lini === 'kecantikan' ? '<span class="badge bg-danger-subtle text-danger">kecantikan</span>' : f.lini === 'hewan' ? '<span class="badge bg-success-subtle text-success">hewan</span>' : '',
            f.bpjs ? '<span class="badge bg-success-subtle text-success">BPJS</span>' : '',
            f.kontrak === 'habis' ? '<span class="badge bg-danger-subtle text-danger">kontrak habis</span>' : ''].join(' ');
          return `<tr class="${f.nomor ? '' : 'text-muted'}">
            <td><input type="checkbox" class="form-check-input wb-p" data-idc="${f.id_customer}" ${f.nomor ? '' : 'disabled title="Nomor PIC belum diisi"'} ${PILIH.has(f.id_customer) ? 'checked' : ''}></td>
            <td>${esc(f.klinik)}</td><td>${esc(f.pic || '-')}</td><td class="font-monospace">${f.nomor ? esc(f.nomor) : '<i>belum ada</i>'}</td><td>${ket}</td></tr>`;
        }).join('') : '<tr><td colspan="5" class="text-center text-muted py-3">Tidak ada faskes</td></tr>');
        const bisa = rows.filter(f => f.nomor);
        $('#wbSemua').prop('checked', bisa.length > 0 && bisa.every(f => PILIH.has(f.id_customer)));
        const tanpa = FASKES.filter(f => !f.nomor).length;
        $('#wbFaskesInfo').text(`${PILIH.size} faskes dipilih · ${rows.length} tampil` + (tanpa ? ` · ${tanpa} faskes belum punya nomor PIC (isi di Data Faskes)` : ''));
        hitungJumlah();
      }
      function manualValid() {
        const ok = [], salah = [];
        $('#wbManual').val().split(/\r?\n/).forEach(b => {
          b = b.trim(); if (!b) return;
          let no = b.split(/[,;\t]/)[0].replace(/\D+/g, '');
          if (no.startsWith('0')) no = '62' + no.slice(1); else if (no.startsWith('8')) no = '62' + no;
          (no.length >= 10 && no.length <= 15 ? ok : salah).push(no || b);
        });
        return { ok, salah };
      }
      function hitungJumlah() {
        const set = new Set(FASKES.filter(f => PILIH.has(f.id_customer) && f.nomor).map(f => f.nomor));
        const m = manualValid(); m.ok.forEach(n => set.add(n));
        $('#wbManualInfo').html(m.ok.length || m.salah.length ? `${m.ok.length} nomor valid` + (m.salah.length ? ` · <span class="text-danger">${m.salah.length} tidak valid</span>` : '') : 'Format 08… atau 62…; nama opsional setelah koma.');
        $('#wbJumlah').text(set.size);
        const jeda = Math.max(3, +$('#wbJeda').val() || 10), dtk = Math.max(0, set.size - 1) * jeda;
        $('#wbEstimasi').text(set.size ? `Perkiraan selesai ± ${dtk < 60 ? dtk + ' detik' : Math.ceil(dtk / 60) + ' menit'}` : '');
        return set.size;
      }
      $(document).on('change', '.wb-p', function() { const id = +$(this).data('idc'); this.checked ? PILIH.add(id) : PILIH.delete(id); renderFaskes(); });
      $('#wbSemua').on('change', function() { tampak().filter(f => f.nomor).forEach(f => this.checked ? PILIH.add(f.id_customer) : PILIH.delete(f.id_customer)); renderFaskes(); });
      $('#wbFilter').on('click', '.wb-chip', function() { FILTER = $(this).data('f'); $('#wbFilter .wb-chip').removeClass('on'); $(this).addClass('on'); renderFaskes(); });
      $('#wbCari').on('input', renderFaskes);
      $('#wbManual, #wbJeda').on('input', hitungJumlah);

      /* ---------- pesan ---------- */
      function waFormat(t) {
        return esc(t).replace(/\*([^*\n]+)\*/g, '<b>$1</b>').replace(/_([^_\n]+)_/g, '<i>$1</i>').replace(/~([^~\n]+)~/g, '<s>$1</s>');
      }
      function pratinjau() {
        const t = $('#wbPesan').val();
        $('#wbHitung').text(t.length + '/4000');
        const f = FASKES.find(x => PILIH.has(x.id_customer) && x.nomor);
        const isi = t.replaceAll('{nama}', (f && f.pic) || 'Bapak/Ibu').replaceAll('{pic}', (f && f.pic) || 'Bapak/Ibu').replaceAll('{klinik}', (f && f.klinik) || 'Klinik Contoh');
        $('#wbPratinjau').html(t.trim() ? waFormat(isi) : '<span class="text-muted">Pratinjau pesan…</span>');
      }
      $('#wbPesan').on('input', pratinjau);
      $('.wb-var').on('click', function() {
        const el = $('#wbPesan')[0], v = $(this).data('v'), a = el.selectionStart, b = el.selectionEnd;
        el.value = el.value.slice(0, a) + v + el.value.slice(b); el.focus(); el.selectionStart = el.selectionEnd = a + v.length; pratinjau();
      });

      $('#wbMulai').on('click', async function() {
        if (SIAP) return Swal.fire('Gateway belum siap', SIAP + ' Atur di tab Pengaturan Gateway.', 'warning');
        const n = hitungJumlah(), judul = $('#wbJudul').val().trim(), pesan = $('#wbPesan').val().trim();
        if (!n) return Swal.fire('Perhatian', 'Pilih minimal satu penerima.', 'warning');
        if (!judul || !pesan) return Swal.fire('Perhatian', 'Judul dan isi pesan wajib diisi.', 'warning');
        const r = await Swal.fire({ icon: 'question', title: `Kirim ke ${n} nomor?`, html: `Lewat <b>${esc(GW.provider[GW.wa_provider] || GW.wa_provider)}</b>, jeda ${esc($('#wbJeda').val())} detik per pesan.<br><small class="text-muted">Pesan yang sudah terkirim tidak bisa ditarik kembali.</small>`, showCancelButton: true, confirmButtonText: 'Ya, mulai', cancelButtonText: 'Batal', confirmButtonColor: '#25d366' });
        if (!r.isConfirmed) return;
        const btn = $(this).prop('disabled', true);
        post({ aksi: 'buat', judul, pesan, jeda: $('#wbJeda').val(), manual: $('#wbManual').val(), 'faskes[]': [...PILIH] })
          .done(j => {
            if (!j.success) return Swal.fire('Gagal', j.message, 'error');
            const cat = [j.tanpa_nomor ? `${j.tanpa_nomor} faskes dilewati (tanpa nomor)` : '', (j.manual_salah || []).length ? `${j.manual_salah.length} nomor manual tidak valid dilewati` : ''].filter(Boolean).join(' · ');
            if (cat) Swal.fire({ icon: 'info', title: 'Blast dimulai', text: cat, timer: 2500, showConfirmButton: false });
            $('#wbJudul, #wbPesan, #wbManual').val(''); PILIH.clear(); renderFaskes(); pratinjau();
            bukaBlast(j.id, true);
          })
          .fail(x => Swal.fire('Gagal', gagal(x), 'error'))
          .always(() => btn.prop('disabled', false));
      });

      /* ---------- progres & detail ---------- */
      function renderBlast(b, target) {
        $('#wbmJudul').text(b.judul);
        $('#wbmStatus').html(st(b.status) + ` <span class="text-muted ms-1">${esc((GW && GW.provider[b.gateway]) || b.gateway)} · jeda ${b.jeda_detik} dtk</span>`);
        const tot = +b.total || 1, ok = +b.terkirim, gg = +b.gagal;
        $('#wbmAngka').text(`${ok} terkirim · ${gg} gagal · ${Math.max(0, b.total - ok - gg)} sisa dari ${b.total}`);
        $('#wbmOk').css('width', (ok / tot * 100) + '%'); $('#wbmGagal').css('width', (gg / tot * 100) + '%');
        const tb = [];
        if (b.status === 'berjalan') tb.push('<button class="btn btn-warning btn-sm" data-a="jeda"><i class="fas fa-pause me-1"></i>Jeda</button>');
        if (b.status === 'jeda') tb.push('<button class="btn btn-success btn-sm" data-a="lanjut"><i class="fas fa-play me-1"></i>Lanjutkan</button>');
        if (b.status === 'berjalan' || b.status === 'jeda') tb.push('<button class="btn btn-outline-danger btn-sm" data-a="batal"><i class="fas fa-stop me-1"></i>Batalkan</button>');
        if ((b.status === 'selesai' || b.status === 'batal') && gg > 0) tb.push('<button class="btn btn-outline-primary btn-sm" data-a="ulang"><i class="fas fa-redo me-1"></i>Kirim ulang yang gagal</button>');
        $('#wbmTombol').html(tb.join(''));
        if (target) {
          AKTIF.target = target;
          renderTarget();
        }
      }
      function renderTarget() {
        const t = (AKTIF.target || []).filter(x => !TARGET_FILTER || x.status === TARGET_FILTER || (TARGET_FILTER === 'antri' && x.status === 'proses'));
        $('#wbmTarget').html(t.length ? t.map(x => `<tr><td class="font-monospace">${esc(x.nomor)}</td><td>${esc(x.nama || '-')}</td><td>${esc(x.klinik || '-')}</td><td>${st(x.status)}</td><td class="small text-muted">${esc(x.keterangan || '')}</td></tr>`).join('')
          : '<tr><td colspan="5" class="text-center text-muted py-2">Tidak ada</td></tr>');
      }
      $('#wbmFilter').on('click', '.wb-chip', function() { TARGET_FILTER = $(this).data('s'); $('#wbmFilter .wb-chip').removeClass('on'); $(this).addClass('on'); renderTarget(); });

      function muatDetail() {
        return get({ aksi: 'detail', id: AKTIF.id }).done(j => { if (j.success) { AKTIF.blast = j.blast; renderBlast(j.blast, j.target); } });
      }
      function bukaBlast(id, jalankan) {
        berhentiLoop();
        AKTIF = { id, blast: null, target: [] };
        TARGET_FILTER = ''; $('#wbmFilter .wb-chip').removeClass('on').first().addClass('on');
        $('#wbmInfo').text(''); $('#wbmTarget').html('<tr><td colspan="5" class="text-center text-muted py-2">Memuat…</td></tr>');
        $('#wbModal').modal('show');
        muatDetail().done(() => { if (AKTIF && AKTIF.blast && AKTIF.blast.status === 'berjalan' && jalankan !== false) mulaiLoop(); });
      }
      function berhentiLoop() { clearTimeout(LOOP); LOOP = null; }
      function mulaiLoop() {
        berhentiLoop();
        const langkah = () => {
          if (!AKTIF) return;
          post({ aksi: 'kirim', id: AKTIF.id }).done(j => {
            if (!AKTIF) return;
            if (!j.success) { $('#wbmInfo').html(`<span class="text-danger">${esc(j.message)}</span>`); return; }
            AKTIF.blast = j.blast;
            if (j.target) {
              const x = (AKTIF.target || []).find(t => t.nomor === j.target.nomor);
              if (x) { x.status = j.hasil; x.keterangan = j.pesan; }
              $('#wbmInfo').html(j.hasil === 'terkirim' ? `<i class="fas fa-check text-success me-1"></i>${esc(j.target.nomor)} ${esc(j.target.nama || '')}` : `<i class="fas fa-times text-danger me-1"></i>${esc(j.target.nomor)}: ${esc(j.pesan)}`);
            }
            renderBlast(j.blast, null); renderTarget();
            if (j.hasil === 'habis' || j.hasil === 'berhenti' || j.blast.status !== 'berjalan') {
              berhentiLoop(); muatDetail(); muatRiwayat();
              if (j.blast.status === 'selesai') $('#wbmInfo').html(`<span class="text-success fw-semibold">Selesai: ${j.blast.terkirim} terkirim, ${j.blast.gagal} gagal.</span>`);
              return;
            }
            const jeda = Math.max(3, +j.blast.jeda_detik) * 1000;
            LOOP = setTimeout(langkah, j.hasil === 'tunggu' ? 1500 : jeda + Math.floor(Math.random() * 1500)); // sedikit acak agar tidak terlihat seperti robot
          }).fail(x => { $('#wbmInfo').html(`<span class="text-danger">${esc(gagal(x))} — mencoba lagi…</span>`); LOOP = setTimeout(langkah, 8000); });
        };
        langkah();
      }
      $('#wbmTombol').on('click', 'button', async function() {
        const a = $(this).data('a');
        if (a === 'batal') {
          const r = await Swal.fire({ icon: 'warning', title: 'Batalkan blast?', text: 'Nomor yang belum terkirim tidak akan dikirimi.', showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak' });
          if (!r.isConfirmed) return;
        }
        post({ aksi: a, id: AKTIF.id }).done(j => {
          if (!j.success) return Swal.fire('Gagal', j.message, 'error');
          if (a === 'jeda' || a === 'batal') berhentiLoop();
          muatDetail().done(() => { if (AKTIF.blast.status === 'berjalan') mulaiLoop(); });
          muatRiwayat();
        }).fail(x => Swal.fire('Gagal', gagal(x), 'error'));
      });
      $('#wbModal').on('hide.bs.modal', e => {
        if (LOOP && AKTIF && AKTIF.blast && AKTIF.blast.status === 'berjalan') {
          // pengiriman hanya berjalan selama jendela terbuka: tutup = jeda otomatis
          berhentiLoop(); post({ aksi: 'jeda', id: AKTIF.id }).always(muatRiwayat);
          Swal.fire({ icon: 'info', title: 'Blast dijeda', text: 'Buka dari tab Riwayat lalu klik Lanjutkan untuk meneruskan.', timer: 2500, showConfirmButton: false });
        }
        AKTIF = null;
      });
      window.addEventListener('beforeunload', e => { if (LOOP) { e.preventDefault(); e.returnValue = ''; } });

      /* ---------- riwayat ---------- */
      function muatRiwayat() {
        get({ aksi: 'riwayat' }).done(j => {
          const d = (j && j.data) || [];
          $('#wbRiwayat').html(d.length ? d.map(b => {
            const pr = Math.round((+b.terkirim + +b.gagal) / Math.max(1, +b.total) * 100);
            return `<tr><td>${b.id}</td><td>${esc(b.judul)}<div class="small text-muted">${esc(b.dibuat_oleh || '')}</div></td><td>${esc((GW && GW.provider[b.gateway]) || b.gateway)}</td>
              <td style="min-width:150px"><div class="progress" style="height:6px"><div class="progress-bar bg-success" style="width:${+b.terkirim / Math.max(1, +b.total) * 100}%"></div><div class="progress-bar bg-danger" style="width:${+b.gagal / Math.max(1, +b.total) * 100}%"></div></div>
                <div class="small text-muted">${b.terkirim}/${b.total} terkirim${+b.gagal ? ', ' + b.gagal + ' gagal' : ''} (${pr}%)</div></td>
              <td>${st(b.status)}</td><td class="small">${esc(b.created_at)}</td>
              <td><button class="btn btn-sm btn-light wb-buka" data-id="${b.id}">${b.status === 'jeda' || b.status === 'berjalan' ? '<i class="fas fa-play text-success me-1"></i>Buka' : 'Detail'}</button></td></tr>`;
          }).join('') : '<tr><td colspan="7" class="text-center text-muted py-3">Belum ada blast</td></tr>');
        });
      }
      $(document).on('click', '.wb-buka', function() { bukaBlast(+$(this).data('id'), true); });
      $('#tabRiwayat').on('shown.bs.tab', muatRiwayat);

      /* ---------- awal ---------- */
      get({ aksi: 'gateway' }).done(j => { if (j.success) tampilGw(j.gateway, j.siap); muatRiwayat(); });
      get({ aksi: 'faskes' }).done(j => { FASKES = (j && j.data) || []; renderFaskes(); })
        .fail(() => $('#wbFaskes').html('<tr><td colspan="5" class="text-center text-danger py-3">Gagal memuat faskes</td></tr>'));
    })();
  </script>
</body>

</html>
