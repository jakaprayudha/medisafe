<?php
$title = 'Kesehatan Klien';
require '../../controller/view.php';

// Data semua faskes: hanya superadmin/administrator.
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
    .kk-kpi { border: 0; border-radius: 14px; cursor: pointer; transition: transform .12s, box-shadow .12s; }
    .kk-kpi:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(17, 24, 39, .08) !important; }
    .kk-kpi.pilih { outline: 2px solid #5d87ff; }
    .kk-kpi .ico { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .kk-kpi .angka { font-size: 1.45rem; font-weight: 700; line-height: 1.1; color: #111827; }
    .kk-kpi .ket { font-size: .78rem; color: #6b7280; }
    .kk-notif { max-height: 330px; overflow: auto; display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); column-gap: 18px; }
    .kk-notif > .text-center { grid-column: 1 / -1; }
    .kk-notif .item { display: flex; gap: 10px; padding: 10px 4px; border-bottom: 1px solid #f1f3f6; }
        .kk-notif .titik { width: 34px; height: 34px; flex: 0 0 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; }
    .kk-notif .baru { font-size: .65rem; }
    .t-kritis { background: #fee2e2; color: #dc2626; }
    .t-peringatan { background: #ffedd5; color: #ea580c; }
    .t-info { background: #e0f2fe; color: #0284c7; }
    .t-sehat { background: #dcfce7; color: #16a34a; }
    .t-nonaktif { background: #f1f5f9; color: #64748b; }
    .kk-tabel td, .kk-tabel th { font-size: .82rem; vertical-align: middle; }
    .kk-tabel .mini { font-size: .72rem; color: #6b7280; }
    .kk-chip { display: inline-block; border-radius: 20px; padding: 2px 8px; font-size: .7rem; font-weight: 600; margin: 1px 2px 1px 0; }
    .kk-tabel td:first-child { min-width: 210px; }
    .kk-tabel td:nth-child(6) { min-width: 170px; }
    .kk-tab .nav-link { font-size: .82rem; padding: .35rem .75rem; }
    .kk-tab .nav-link .badge { font-size: .65rem; }
    .kk-kode { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .75rem; word-break: break-all; }
    .kk-var code { cursor: pointer; }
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
              <h4 class="fw-semibold mb-1"><i class="fas fa-heart-pulse text-danger me-2"></i>Monitoring Kesehatan Klien</h4>
              <div class="text-muted small">Klinik tanpa kunjungan, kontrak hampir habis, dan koneksi Satu Sehat / BPJS yang gagal. <span id="kkWaktu"></span></div>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <button class="btn btn-sm btn-light" id="kkNotifIzin" title="Notifikasi browser"><i class="fas fa-bell me-1"></i><span>Notifikasi browser</span></button>
              <button class="btn btn-sm btn-light" id="kkRiwayatBtn"><i class="fas fa-clock-rotate-left me-1"></i>Riwayat pengingat</button>
              <button class="btn btn-sm btn-outline-primary" id="kkSettingBtn"><i class="fas fa-gear me-1"></i>Pengingat kontrak</button>
              <button class="btn btn-sm btn-primary" id="kkMuat" title="Hitung ulang sekarang"><i class="fas fa-sync-alt"></i></button>
            </div>
          </div>

          <div class="alert alert-warning border-0 small d-none" id="kkPengingatMati">
            <i class="fas fa-triangle-exclamation me-1"></i>Pengingat kontrak otomatis ke PIC klinik <b>belum aktif</b>.
            <a href="#" id="kkAktifkanLink">Atur WhatsApp / email &amp; aktifkan</a>.
          </div>

          <div class="row g-3 mb-3" id="kkKpi">
            <div class="col-6 col-md-4 col-xl"><div class="card kk-kpi shadow-sm mb-0" data-f="kritis"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico t-kritis"><i class="fas fa-circle-exclamation"></i></div><div><div class="angka" id="kKritis">-</div><div class="ket">Kritis</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card kk-kpi shadow-sm mb-0" data-f="peringatan"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico t-peringatan"><i class="fas fa-triangle-exclamation"></i></div><div><div class="angka" id="kPeringatan">-</div><div class="ket">Perlu perhatian</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card kk-kpi shadow-sm mb-0" data-f="sehat"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico t-sehat"><i class="fas fa-circle-check"></i></div><div><div class="angka" id="kSehat">-</div><div class="ket">Sehat</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card kk-kpi shadow-sm mb-0" data-f="kontrak"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#ede9fe;color:#7c3aed"><i class="fas fa-file-signature"></i></div><div><div class="angka" id="kKontrak">-</div><div class="ket">Kontrak ≤ 30 hari / habis</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card kk-kpi shadow-sm mb-0" data-f="sepi"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#fef9c3;color:#ca8a04"><i class="fas fa-user-clock"></i></div><div><div class="angka" id="kSepi">-</div><div class="ket">Sepi / kunjungan menurun</div></div></div></div></div>
            <div class="col-6 col-md-4 col-xl"><div class="card kk-kpi shadow-sm mb-0" data-f="koneksi"><div class="card-body d-flex gap-3 align-items-center p-3">
              <div class="ico" style="background:#e0f2fe;color:#0284c7"><i class="fas fa-plug"></i></div><div><div class="angka" id="kKoneksi">-</div><div class="ket">Satu Sehat / BPJS gagal</div></div></div></div></div>
          </div>

          <div class="row g-3">
            <div class="col-12">
              <div class="card shadow-sm border-0 mb-0">
                <div class="card-body">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="fw-semibold mb-0"><i class="fas fa-bell text-warning me-2"></i>Notifikasi</h5>
                    <button class="btn btn-sm btn-link text-decoration-none p-0" id="kkTandai">Tandai sudah dibaca</button>
                  </div>
                  <div class="kk-notif" id="kkNotif"><div class="text-muted small py-4 text-center">Memuat…</div></div>
                </div>
              </div>
            </div>
            <div class="col-12">
              <div class="card shadow-sm border-0 mb-0">
                <div class="card-body">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <ul class="nav nav-pills kk-tab" id="kkTab"></ul>
                    <input type="search" class="form-control form-control-sm" id="kkCari" placeholder="Cari klinik / kota / PIC…" style="width:220px">
                  </div>
                  <div class="table-responsive">
                    <table class="table kk-tabel mb-0">
                      <thead>
                        <tr class="text-muted">
                          <th>Klinik</th>
                          <th class="text-center">Kunjungan<br><span class="mini">7 hr / 30 hr</span></th>
                          <th>Kontrak</th>
                          <th class="text-center">Satu Sehat<br><span class="mini">7 hari</span></th>
                          <th class="text-center">BPJS PCare<br><span class="mini">7 hari</span></th>
                          <th>Masalah</th>
                          <th class="text-end">Aksi</th>
                        </tr>
                      </thead>
                      <tbody id="kkTabel"><tr><td colspan="7" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
                    </table>
                  </div>
                </div>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- Pengaturan pengingat -->
  <div class="modal fade" id="kkSetModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <form class="modal-content" id="kkSetForm" autocomplete="off">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-bell me-2 text-primary"></i>Pengingat Kontrak ke PIC Klinik</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button type="button" class="nav-link active" data-bs-toggle="tab" data-bs-target="#kkT1">Jadwal &amp; pesan</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#kkT2">WhatsApp</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#kkT3">Email</button></li>
            <li class="nav-item"><button type="button" class="nav-link" data-bs-toggle="tab" data-bs-target="#kkT4">Cron</button></li>
          </ul>
          <div class="tab-content">
            <div class="tab-pane fade show active" id="kkT1">
              <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="kkAktif">
                <label class="form-check-label fw-semibold" for="kkAktif">Kirim pengingat otomatis setiap hari</label>
                <div class="small text-muted">Dikirim oleh cron harian ke nomor HP &amp; email PIC di Data Faskes. Satu tahap hanya dikirim sekali per tanggal kontrak.</div>
              </div>
              <div class="row g-3 mb-3">
                <div class="col-md-4">
                  <label class="form-label">Hari sebelum kontrak berakhir</label>
                  <input type="text" class="form-control" name="hari" placeholder="30,7">
                  <div class="form-text">Pisahkan dengan koma, mis. <code>30,7</code> atau <code>60,30,7,1</code>.</div>
                </div>
                <div class="col-md-8">
                  <label class="form-label">Kanal</label>
                  <div class="d-flex gap-4 pt-1">
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="kkKanalWa"><label class="form-check-label" for="kkKanalWa"><i class="fab fa-whatsapp text-success me-1"></i>WhatsApp</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="kkKanalEmail"><label class="form-check-label" for="kkKanalEmail"><i class="fas fa-envelope text-primary me-1"></i>Email</label></div>
                  </div>
                </div>
              </div>
              <div class="small text-muted mb-2 kk-var">Variabel (klik untuk menyisipkan): <code>{klinik}</code> <code>{pic}</code> <code>{sisa_hari}</code> <code>{tanggal_berakhir}</code> <code>{kode}</code> <code>{info_tagihan}</code> <span class="text-muted">(tagihan terbit yang belum dibayar, kosong bila tidak ada)</span></div>
              <div class="mb-3">
                <label class="form-label">Pesan WhatsApp</label>
                <textarea class="form-control kk-tpl" name="tpl_wa" rows="6"></textarea>
              </div>
              <div class="mb-2">
                <label class="form-label">Subjek email</label>
                <input type="text" class="form-control kk-tpl" name="tpl_subjek" maxlength="200">
              </div>
              <div>
                <label class="form-label">Isi email</label>
                <textarea class="form-control kk-tpl" name="tpl_email" rows="7"></textarea>
              </div>
            </div>
            <div class="tab-pane fade" id="kkT2">
              <div class="row g-3">
                <div class="col-md-5">
                  <label class="form-label">Penyedia WhatsApp gateway</label>
                  <select class="form-select" name="wa_provider">
                    <option value="fonnte">Fonnte (api.fonnte.com)</option>
                    <option value="watzap">Watzap (api.watzap.id)</option>
                    <option value="wablas">Wablas</option>
                    <option value="webhook">Webhook / gateway sendiri</option>
                  </select>
                </div>
                <div class="col-md-7" id="kkWaUrlBox">
                  <label class="form-label" id="kkWaUrlLbl">URL server</label>
                  <input type="url" class="form-control" name="wa_url" placeholder="https://tegal.wablas.com">
                  <div class="form-text" id="kkWaUrlInfo"></div>
                </div>
                <div class="col-md-7" id="kkWaNumBox">
                  <label class="form-label">Number Key Watzap</label>
                  <input type="text" class="form-control kk-kode" name="wa_number_key" placeholder="Number Key atau ALL" autocomplete="off">
                  <div class="form-text">Dashboard Watzap → menu WhatsApp → tab API → kolom Kunci nomor. Isi ALL untuk memakai semua nomor API yang terhubung.</div>
                </div>
                <div class="col-12">
                  <label class="form-label" id="kkWaTokenLbl">Token API</label>
                  <input type="password" class="form-control kk-kode" name="wa_token" autocomplete="new-password">
                  <div class="form-text" id="kkWaTokenInfo"></div>
                </div>
                <div class="col-12">
                  <label class="form-label">Kirim pesan uji ke nomor</label>
                  <div class="input-group">
                    <input type="text" class="form-control" id="kkTesWa" placeholder="08xxxxxxxxxx">
                    <button type="button" class="btn btn-outline-success" data-tes="wa"><i class="fab fa-whatsapp me-1"></i>Kirim uji</button>
                  </div>
                  <div class="form-text">Pengaturan disimpan dulu sebelum pesan uji dikirim.</div>
                </div>
              </div>
            </div>
            <div class="tab-pane fade" id="kkT3">
              <div class="row g-3">
                <div class="col-md-6">
                  <label class="form-label">Server SMTP</label>
                  <input type="text" class="form-control" name="smtp_host" placeholder="smtp.gmail.com">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Port</label>
                  <input type="text" class="form-control" name="smtp_port" placeholder="587">
                </div>
                <div class="col-md-3">
                  <label class="form-label">Keamanan</label>
                  <select class="form-select" name="smtp_secure">
                    <option value="tls">STARTTLS (587)</option>
                    <option value="ssl">SSL (465)</option>
                    <option value="none">Tanpa enkripsi</option>
                  </select>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Username SMTP</label>
                  <input type="text" class="form-control" name="smtp_user" autocomplete="off">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Password SMTP</label>
                  <input type="password" class="form-control" name="smtp_pass" autocomplete="new-password">
                  <div class="form-text" id="kkSmtpPassInfo"></div>
                </div>
                <div class="col-md-6">
                  <label class="form-label">Email pengirim</label>
                  <input type="email" class="form-control" name="email_dari" placeholder="noreply@domain.com">
                </div>
                <div class="col-md-6">
                  <label class="form-label">Nama pengirim</label>
                  <input type="text" class="form-control" name="email_nama" maxlength="80">
                </div>
                <div class="col-12">
                  <label class="form-label">CC (opsional)</label>
                  <input type="text" class="form-control" name="email_cc" placeholder="sales@domain.com, finance@domain.com">
                  <div class="form-text">Mis. tim sales/finance agar ikut menerima salinan pengingat.</div>
                </div>
                <div class="col-12">
                  <label class="form-label">Kirim email uji ke</label>
                  <div class="input-group">
                    <input type="email" class="form-control" id="kkTesEmail" placeholder="nama@domain.com">
                    <button type="button" class="btn btn-outline-primary" data-tes="email"><i class="fas fa-paper-plane me-1"></i>Kirim uji</button>
                  </div>
                  <div class="form-text">Gmail: aktifkan verifikasi 2 langkah lalu pakai <i>App Password</i> sebagai password SMTP.</div>
                </div>
              </div>
            </div>
            <div class="tab-pane fade" id="kkT4">
              <p class="small mb-2">Jalankan sekali sehari (mis. pukul 08.00). Pilih salah satu:</p>
              <label class="form-label small fw-semibold mb-1">Crontab server (disarankan)</label>
              <div class="input-group input-group-sm mb-3">
                <input type="text" class="form-control kk-kode" id="kkCronCli" readonly>
                <button type="button" class="btn btn-outline-secondary" data-salin="#kkCronCli"><i class="fas fa-copy"></i></button>
              </div>
              <label class="form-label small fw-semibold mb-1">URL (cPanel cron / layanan cron online)</label>
              <div class="input-group input-group-sm mb-1">
                <input type="text" class="form-control kk-kode" id="kkCronUrl" readonly>
                <button type="button" class="btn btn-outline-secondary" data-salin="#kkCronUrl"><i class="fas fa-copy"></i></button>
              </div>
              <div class="form-text mb-3">URL memuat kunci rahasia, jangan dibagikan. <a href="#" id="kkKunciBaru">Buat kunci baru</a> bila bocor.</div>
              <div class="d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-sm btn-light" id="kkPratinjau"><i class="fas fa-eye me-1"></i>Pratinjau kiriman hari ini</button>
                <button type="button" class="btn btn-sm btn-warning" id="kkJalankan"><i class="fas fa-play me-1"></i>Jalankan sekarang</button>
              </div>
              <div id="kkPratinjauHasil" class="mt-3"></div>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Simpan</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Tren kunjungan -->
  <div class="modal fade" id="kkTrenModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-chart-column me-2 text-primary"></i>Tren Kunjungan 12 Minggu <span class="text-muted fs-6" id="kkTrenJudul"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-2 small" id="kkTrenInfo"></div>
          <div id="kkTrenGrafik" style="min-height:300px"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- Riwayat pengingat -->
  <div class="modal fade" id="kkLogModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-clock-rotate-left me-2 text-primary"></i>Riwayat Pengingat Kontrak <span class="text-muted fs-6" id="kkLogJudul"></span></h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <div class="table-responsive">
            <table class="table table-sm kk-tabel mb-0">
              <thead><tr class="text-muted"><th>Waktu</th><th>Klinik</th><th>Tahap</th><th>Kanal</th><th>Tujuan</th><th>Status</th><th>Keterangan</th><th>Oleh</th></tr></thead>
              <tbody id="kkLog"></tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>

  <script>
    (function() {
      const API = 'controller/master/kesehatanKlienController.php';
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const angka = n => Number(n || 0).toLocaleString('id-ID');
      const tgl = s => { if (!s) return '-'; const d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }); };
      const jam = s => { if (!s) return '-'; const d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }); };
      const KUNCI_BACA = 'kk_dibaca';
      const TINGKAT = { kritis: ['Kritis', 't-kritis', 'fa-circle-exclamation'], peringatan: ['Perhatian', 't-peringatan', 'fa-triangle-exclamation'], info: ['Info', 't-info', 'fa-circle-info'], sehat: ['Sehat', 't-sehat', 'fa-circle-check'], nonaktif: ['Nonaktif', 't-nonaktif', 'fa-power-off'] };
      const IKON = { sepi_30: 'fa-user-clock', sepi_7: 'fa-user-clock', kontrak_habis: 'fa-calendar-xmark', kontrak_7: 'fa-file-signature', kontrak_30: 'fa-file-signature', kontrak_kosong: 'fa-file-contract', ss_gagal: 'fa-link-slash', ss_diam: 'fa-link-slash', bpjs_gagal: 'fa-id-card', tren_turun: 'fa-arrow-trend-down', tagihan_telat: 'fa-file-invoice-dollar' };
      const TAB = [
        ['masalah', 'Bermasalah', d => d.tingkat === 'kritis' || d.tingkat === 'peringatan'],
        ['sepi', 'Kunjungan', d => d.masalah.some(m => m.kode.startsWith('sepi'))],
        ['tren', 'Tren turun', d => d.masalah.some(m => m.kode === 'tren_turun')],
        ['kontrak', 'Kontrak', d => d.masalah.some(m => /^kontrak_(habis|7|30)$/.test(m.kode))],
        ['ss', 'Satu Sehat', d => d.masalah.some(m => m.kode.startsWith('ss_'))],
        ['bpjs', 'BPJS', d => d.masalah.some(m => m.kode === 'bpjs_gagal')],
        ['tagihan', 'Tagihan', d => d.masalah.some(m => m.kode === 'tagihan_telat')],
        ['semua', 'Semua klinik', () => true],
      ];
      const tabF = k => TAB.find(t => t[0] === k)[2];
      const KPI_F = { kritis: d => d.tingkat === 'kritis', peringatan: d => d.tingkat === 'peringatan', sehat: d => d.tingkat === 'sehat',
        kontrak: tabF('kontrak'), sepi: d => tabF('sepi')(d) || tabF('tren')(d), koneksi: d => tabF('ss')(d) || tabF('bpjs')(d) };
      let data = [], tab = 'masalah', kpi = '', setting = null;
      const setModal = new bootstrap.Modal(document.getElementById('kkSetModal'));
      const logModal = new bootstrap.Modal(document.getElementById('kkLogModal'));
      const trenModal = new bootstrap.Modal(document.getElementById('kkTrenModal'));
      let grafik = null;

      function api(d, post) {
        const o = { cache: 'no-store', credentials: 'same-origin' };
        let url = API;
        if (post) { o.method = 'POST'; o.body = new URLSearchParams(d); } else url += '?' + new URLSearchParams(d);
        return fetch(url, o).then(r => r.json().catch(() => ({ success: false, message: 'Respons server tidak valid (HTTP ' + r.status + ')' })))
          .catch(() => ({ success: false, message: 'Tidak dapat terhubung ke server' }));
      }

      const kunciNotif = (d, m) => d.id + ':' + m.kode + ':' + (m.kode.startsWith('kontrak') ? d.kontrak_akhir : '');
      const dibaca = () => { try { return new Set(JSON.parse(localStorage.getItem(KUNCI_BACA) || '[]')); } catch (e) { return new Set(); } };

      function muat(segar) {
        $('#kkMuat i').addClass('fa-spin');
        api({ aksi: 'data', refresh: segar ? 1 : '' }).then(j => {
          $('#kkMuat i').removeClass('fa-spin');
          if (!j.success) {
            $('#kkTabel').html(`<tr><td colspan="7" class="text-danger text-center py-4">${esc(j.message)}</td></tr>`);
            $('#kkNotif').html(`<div class="text-danger small py-4 text-center">${esc(j.message)}</div>`);
            return;
          }
          data = j.data || [];
          $('#kkWaktu').html(`Diperbarui ${esc(jam(j.dibuat))}${j.cache_detik ? ' <span class="text-muted">(cache ' + Math.round(j.cache_detik / 60) + ' mnt)</span>' : ''}.`);
          $('#kkPengingatMati').toggleClass('d-none', !!j.pengingat_aktif);
          const hit = f => data.filter(f).length;
          $('#kKritis').text(angka(j.ringkas.kritis));
          $('#kPeringatan').text(angka(j.ringkas.peringatan));
          $('#kSehat').text(angka(j.ringkas.sehat));
          $('#kKontrak').text(angka(hit(KPI_F.kontrak)));
          $('#kSepi').text(angka(hit(KPI_F.sepi)));
          $('#kKoneksi').text(angka(hit(KPI_F.koneksi)));
          renderTab();
          renderTabel();
          renderNotif(true);
        });
      }

      function renderTab() {
        $('#kkTab').html(TAB.map(([k, l, f]) => {
          const n = data.filter(d => d.aktif || k === 'semua').filter(f).length;
          return `<li class="nav-item"><a href="#" class="nav-link ${tab === k && !kpi ? 'active' : ''}" data-tab="${k}">${l} <span class="badge ${k === 'semua' ? 'bg-secondary' : 'bg-danger'} rounded-pill">${n}</span></a></li>`;
        }).join(''));
      }

      /* sparkline 12 minggu (SVG) */
      function spark(t) {
        if (!t || !t.length) return '';
        const w = 84, h = 22, mx = Math.max(1, ...t), st = w / (t.length - 1);
        const pts = t.map((v, i) => [+(i * st).toFixed(1), +(h - 2 - v / mx * (h - 4)).toFixed(1)]);
        const a4 = t.slice(-4).reduce((a, b) => a + b, 0), a8 = t.slice(0, -4).reduce((a, b) => a + b, 0) / 2;
        const warna = a8 > 0 && a4 < a8 * .6 ? '#dc2626' : a4 > a8 * 1.2 ? '#16a34a' : '#5d87ff';
        return `<svg width="${w}" height="${h}" viewBox="0 0 ${w} ${h}" style="vertical-align:middle"><polyline fill="none" stroke="${warna}" stroke-width="1.8" stroke-linejoin="round" points="${pts.map(p => p.join(',')).join(' ')}"/>
          <circle cx="${pts[pts.length - 1][0]}" cy="${pts[pts.length - 1][1]}" r="2.4" fill="${warna}"/></svg>`;
      }
      const trenLbl = d => d.tren_persen == null ? '' : `<span class="mini ms-1 ${d.tren_persen <= -40 ? 'text-danger' : d.tren_persen >= 20 ? 'text-success' : ''}">${d.tren_persen > 0 ? '+' : ''}${d.tren_persen}%</span>`;

      function kontrakSel(d) {
        if (!d.kontrak_akhir) return '<span class="text-muted">Belum diisi</span>';
        const s = d.sisa_hari;
        const kls = s < 0 ? 'text-danger fw-semibold' : s <= 7 ? 'text-danger' : s <= 30 ? 'text-warning' : '';
        const ket = s < 0 ? 'berakhir ' + Math.abs(s) + ' hari lalu' : s === 0 ? 'berakhir hari ini' : 'sisa ' + angka(s) + ' hari';
        return `<div>${esc(tgl(d.kontrak_akhir))}</div><div class="mini ${kls}">${ket}</div>`;
      }

      function ssSel(d) {
        const tot = d.ss_ok + d.ss_gagal;
        if (!tot) return d.ss_terhubung ? '<span class="mini">tidak ada kiriman</span>' : '<span class="mini">belum terhubung</span>';
        const p = Math.round(d.ss_ok * 100 / tot);
        return `<div class="fw-semibold ${p < 50 ? 'text-danger' : p < 80 ? 'text-warning' : 'text-success'}">${p}%</div><div class="mini">${angka(d.ss_gagal)} gagal / ${angka(tot)}</div>`;
      }

      function bpjsSel(d) {
        if (!d.bpjs) return '<span class="kk-chip t-nonaktif">Umum</span>';
        if (!d.bpjs_kunjungan) return '<span class="mini">-</span>';
        const ok = d.bpjs_kunjungan - d.bpjs_gagal;
        return `<div class="fw-semibold ${d.bpjs_gagal ? (d.bpjs_gagal === d.bpjs_kunjungan ? 'text-danger' : 'text-warning') : 'text-success'}">${angka(ok)}/${angka(d.bpjs_kunjungan)}</div><div class="mini">terdaftar PCare</div>`;
      }

      function aksiSel(d) {
        const wa = (d.telp || '').replace(/\D/g, '').replace(/^0/, '62');
        const adaKontrak = d.aktif && d.kontrak_akhir;
        return `<div class="btn-group btn-group-sm">
            ${adaKontrak ? `<button class="btn btn-light" data-kirim="${d.id}" title="Kirim pengingat kontrak sekarang"><i class="fas fa-paper-plane text-primary"></i></button>` : ''}
            ${wa.length >= 10 ? `<a class="btn btn-light" href="https://wa.me/${wa}" target="_blank" rel="noopener" title="Chat PIC (${esc(d.pic || d.telp)})"><i class="fab fa-whatsapp text-success"></i></a>` : ''}
            <button class="btn btn-light" data-log="${d.id}" title="Riwayat pengingat"><i class="fas fa-clock-rotate-left"></i></button>
          </div>`;
      }

      function renderTabel() {
        const q = ($('#kkCari').val() || '').toLowerCase().trim();
        const f = kpi ? KPI_F[kpi] : TAB.find(t => t[0] === tab)[2];
        const urut = { kritis: 0, peringatan: 1, info: 2, sehat: 3, nonaktif: 4 };
        const rows = data.filter(d => d.aktif || tab === 'semua')
          .filter(f)
          .filter(d => !q || [d.nama, d.kota, d.pic, d.kode].join(' ').toLowerCase().includes(q))
          .sort((a, b) => urut[a.tingkat] - urut[b.tingkat] || a.nama.localeCompare(b.nama));
        $('.kk-kpi').removeClass('pilih');
        if (kpi) $(`.kk-kpi[data-f="${kpi}"]`).addClass('pilih');
        if (!rows.length) {
          $('#kkTabel').html(`<tr><td colspan="7" class="text-center text-muted py-4"><i class="fas fa-circle-check text-success me-1"></i>${data.length ? 'Tidak ada klinik pada kategori ini' : 'Belum ada data klinik'}</td></tr>`);
          return;
        }
        $('#kkTabel').html(rows.map(d => {
          const t = TINGKAT[d.tingkat];
          const chip = d.masalah.length ? d.masalah.map(m => `<span class="kk-chip ${TINGKAT[m.tingkat][1]}" title="${esc(m.detail)}">${esc(m.judul)}</span>`).join('') : `<span class="kk-chip ${t[1]}">${t[0]}</span>`;
          return `<tr>
            <td><div class="d-flex gap-2 align-items-center"><span class="kk-chip ${t[1]}" title="${t[0]}"><i class="fas ${t[2]}"></i></span>
              <div><div class="fw-semibold">${esc(d.nama)}</div><div class="mini">${esc([d.kota, d.pic && 'PIC ' + d.pic].filter(Boolean).join(' · ') || '-')}</div></div></div></td>
            <td class="text-center"><span class="fw-semibold ${d.kunjungan_7 ? '' : 'text-warning'}">${angka(d.kunjungan_7)}</span> / <span class="${d.kunjungan_30 ? '' : 'text-danger fw-semibold'}">${angka(d.kunjungan_30)}</span>
              <div class="mini">${d.kunjungan_akhir ? 'terakhir ' + esc(tgl(d.kunjungan_akhir)) : 'belum ada'}</div>
              <a href="#" class="kk-spark d-inline-block mt-1" data-tren="${d.id}" title="Tren 12 minggu — klik untuk detail">${spark(d.tren)}${trenLbl(d)}</a></td>
            <td>${kontrakSel(d)}</td>
            <td class="text-center">${ssSel(d)}</td>
            <td class="text-center">${bpjsSel(d)}</td>
            <td>${chip}</td>
            <td class="text-end text-nowrap">${aksiSel(d)}</td>
          </tr>`;
        }).join(''));
      }

      function renderNotif(awal) {
        const baca = dibaca();
        const urut = { kritis: 0, peringatan: 1, info: 2 };
        const list = [];
        data.forEach(d => d.masalah.forEach(m => { if (m.tingkat !== 'info') list.push({ d, m, baru: !baca.has(kunciNotif(d, m)) }); }));
        list.sort((a, b) => (b.baru - a.baru) || urut[a.m.tingkat] - urut[b.m.tingkat] || a.d.nama.localeCompare(b.d.nama));
        const nBaru = list.filter(x => x.baru).length;
        $('#kkTandai').toggle(nBaru > 0).text(`Tandai ${nBaru} sudah dibaca`);
        if (!list.length) { $('#kkNotif').html('<div class="text-center py-5 text-muted small"><i class="fas fa-circle-check fa-2x text-success mb-2 d-block"></i>Semua klinik sehat.</div>'); }
        else $('#kkNotif').html(list.map(({ d, m, baru }) => `<div class="item">
            <div class="titik ${TINGKAT[m.tingkat][1]}"><i class="fas ${IKON[m.kode] || 'fa-circle-exclamation'}"></i></div>
            <div class="flex-grow-1 small">
              <div><b>${esc(m.judul)}</b> ${baru ? '<span class="badge bg-danger baru">Baru</span>' : ''}</div>
              <div class="text-dark">${esc(d.nama)}</div>
              <div class="text-muted">${esc(m.detail)}</div>
              ${m.kode.startsWith('kontrak_') && m.kode !== 'kontrak_kosong' ? `<a href="#" class="small" data-kirim="${d.id}"><i class="fas fa-paper-plane me-1"></i>Kirim pengingat ke PIC</a>` : ''}
              ${m.kode === 'tagihan_telat' ? `<a href="module/administrator/tagihan?status=telat&id_customer=${d.id}" class="small"><i class="fas fa-file-invoice-dollar me-1"></i>Lihat tagihan</a>` : ''}
            </div></div>`).join(''));
        // notifikasi browser untuk masalah kritis baru
        if (awal && 'Notification' in window && Notification.permission === 'granted') {
          const kritis = list.filter(x => x.baru && x.m.tingkat === 'kritis');
          const sudah = new Set(JSON.parse(sessionStorage.getItem('kk_notif_tampil') || '[]'));
          const tampil = kritis.filter(x => !sudah.has(kunciNotif(x.d, x.m)));
          if (tampil.length) {
            const n = new Notification('MediSafe — ' + tampil.length + ' masalah kritis klien', { body: tampil.slice(0, 4).map(x => x.d.nama + ': ' + x.m.judul).join('\n'), tag: 'kk-kritis' });
            n.onclick = () => { window.focus(); n.close(); };
            tampil.forEach(x => sudah.add(kunciNotif(x.d, x.m)));
            sessionStorage.setItem('kk_notif_tampil', JSON.stringify([...sudah]));
          }
        }
      }

      function izinNotif() {
        const b = $('#kkNotifIzin');
        if (!('Notification' in window)) { b.hide(); return; }
        const p = Notification.permission;
        b.toggleClass('btn-light', p !== 'granted').toggleClass('btn-outline-success', p === 'granted')
          .find('span').text(p === 'granted' ? 'Notifikasi aktif' : p === 'denied' ? 'Notifikasi diblokir' : 'Aktifkan notifikasi');
      }

      /* ===== pengaturan ===== */
      function isiSetting(s) {
        setting = s;
        const f = $('#kkSetForm')[0];
        ['hari', 'tpl_wa', 'tpl_subjek', 'tpl_email', 'wa_provider', 'wa_url', 'wa_number_key', 'smtp_host', 'smtp_port', 'smtp_secure', 'smtp_user', 'email_dari', 'email_nama', 'email_cc'].forEach(k => { if (f[k]) f[k].value = s[k] || ''; });
        f.wa_token.value = ''; f.smtp_pass.value = '';
        f.wa_token.placeholder = s.wa_token_ada ? '•••••••• (tersimpan — kosongkan bila tidak diubah)' : 'Belum diisi';
        f.smtp_pass.placeholder = s.smtp_pass_ada ? '•••••••• (tersimpan)' : 'Belum diisi';
        $('#kkAktif').prop('checked', s.aktif === '1');
        $('#kkKanalWa').prop('checked', s.kanal_wa === '1');
        $('#kkKanalEmail').prop('checked', s.kanal_email === '1');
        $('#kkCronCli').val('0 8 * * * ' + s.cron_cli + ' >> /tmp/pengingat-kontrak.log 2>&1');
        $('#kkCronUrl').val(s.cron_url);
        provider();
      }

      function provider() {
        const p = $('[name="wa_provider"]').val();
        $('#kkWaUrlBox').toggle(p === 'wablas' || p === 'webhook');
        $('#kkWaNumBox').toggle(p === 'watzap');
        $('#kkWaTokenLbl').text(p === 'watzap' ? 'API Key Watzap' : 'Token API');
        $('#kkWaUrlLbl').text(p === 'wablas' ? 'URL server Wablas' : 'URL webhook');
        $('[name="wa_url"]').attr('placeholder', p === 'wablas' ? 'https://tegal.wablas.com' : 'https://gateway.domain.com/send');
        $('#kkWaUrlInfo').text(p === 'wablas' ? 'Lihat di dashboard Wablas (domain server perangkat Anda).' : 'Dikirim POST JSON {"phone":"62…","message":"…"} dengan header Authorization: Bearer <token>.');
        $('#kkWaTokenInfo').text(p === 'fonnte' ? 'Dari dashboard fonnte.com → Device → Token.' : p === 'watzap' ? 'Dari app.watzap.id → API & MCP → Credentials (butuh paket Plus/Premium).' : p === 'wablas' ? 'Dari dashboard Wablas → Device → Token (format token.secret_key bila diminta).' : '');
      }

      function bukaSetting(tabId) {
        api({ aksi: 'setting' }).then(j => {
          if (!j.success) return Swal.fire('Gagal', j.message, 'error');
          isiSetting(j.data);
          $('#kkPratinjauHasil').empty();
          if (tabId) bootstrap.Tab.getOrCreateInstance(document.querySelector(`[data-bs-target="${tabId}"]`)).show();
          setModal.show();
        });
      }

      function dataForm() {
        const d = Object.fromEntries(new FormData($('#kkSetForm')[0]));
        d.aksi = 'setting_simpan';
        d.aktif = $('#kkAktif').is(':checked') ? '1' : '0';
        d.kanal_wa = $('#kkKanalWa').is(':checked') ? '1' : '0';
        d.kanal_email = $('#kkKanalEmail').is(':checked') ? '1' : '0';
        return d;
      }

      async function simpan(diam) {
        const h = await api(dataForm(), true);
        if (!h.success) { Swal.fire('Gagal', h.message, 'error'); return false; }
        const j = await api({ aksi: 'setting' });
        if (j.success) isiSetting(j.data);
        if (!diam) {
          Swal.fire({ icon: 'success', title: 'Tersimpan', timer: 1200, showConfirmButton: false });
          muat(false);
        }
        return true;
      }

      function tabelHasil(hasil) {
        if (!hasil.length) return '<div class="text-muted small">Tidak ada pengingat yang jatuh tempo hari ini.</div>';
        const W = { akan: 'bg-primary', terkirim: 'bg-success', gagal: 'bg-danger', sudah: 'bg-secondary', lewati: 'bg-warning text-dark' };
        return `<div class="table-responsive"><table class="table table-sm kk-tabel mb-0"><thead><tr class="text-muted"><th>Klinik</th><th>Tahap</th><th>Kanal</th><th>Tujuan</th><th>Status</th></tr></thead><tbody>${hasil.map(h =>
          `<tr><td>${esc(h.nama)}</td><td>${esc(h.tahap || '-')}</td><td>${h.kanal === 'wa' ? 'WhatsApp' : h.kanal === 'email' ? 'Email' : '-'}</td><td class="kk-kode">${esc(h.tujuan || '-')}</td>
           <td><span class="badge ${W[h.status] || 'bg-secondary'}">${esc(h.status)}</span> <span class="mini">${esc(h.pesan || '')}</span></td></tr>`).join('')}</tbody></table></div>`;
      }

      /* ===== event ===== */
      $('#kkMuat').on('click', () => muat(true));
      $('#kkCari').on('input', renderTabel);
      $(document).on('click', '[data-tab]', function(e) { e.preventDefault(); tab = $(this).data('tab'); kpi = ''; renderTab(); renderTabel(); });
      $('.kk-kpi').on('click', function() { const f = $(this).data('f'); kpi = kpi === f ? '' : f; if (kpi) tab = ''; else tab = 'masalah'; renderTab(); renderTabel(); });
      $('#kkTandai').on('click', function() {
        const s = dibaca();
        data.forEach(d => d.masalah.forEach(m => s.add(kunciNotif(d, m))));
        localStorage.setItem(KUNCI_BACA, JSON.stringify([...s].slice(-2000)));
        renderNotif(false);
      });
      $('#kkNotifIzin').on('click', () => {
        if (!('Notification' in window)) return;
        if (Notification.permission === 'denied') return Swal.fire('Notifikasi diblokir', 'Izinkan notifikasi untuk situs ini di pengaturan browser.', 'info');
        Notification.requestPermission().then(() => { izinNotif(); renderNotif(true); });
      });
      $('#kkSettingBtn').on('click', () => bukaSetting());
      $('#kkAktifkanLink').on('click', e => { e.preventDefault(); bukaSetting('#kkT2'); });
      $('[name="wa_provider"]').on('change', provider);
      $(document).on('click', '.kk-var code', function() {
        const el = document.activeElement && document.activeElement.classList.contains('kk-tpl') ? document.activeElement : $('[name="tpl_wa"]')[0];
        const v = $(this).text(), a = el.selectionStart ?? el.value.length, b = el.selectionEnd ?? a;
        el.value = el.value.slice(0, a) + v + el.value.slice(b);
        el.focus(); el.selectionStart = el.selectionEnd = a + v.length;
      });
      $(document).on('mousedown', '.kk-var code', e => e.preventDefault()); // fokus tetap di textarea
      $('#kkSetForm').on('submit', async function(e) { e.preventDefault(); if (await simpan(false)) setModal.hide(); });
      $('[data-tes]').on('click', async function() {
        const kanal = $(this).data('tes');
        const tujuan = $(kanal === 'wa' ? '#kkTesWa' : '#kkTesEmail').val().trim();
        if (!tujuan) return Swal.fire('Isi tujuan', kanal === 'wa' ? 'Isi nomor WhatsApp tujuan uji.' : 'Isi email tujuan uji.', 'info');
        const b = $(this).prop('disabled', true);
        try {
          if (!await simpan(true)) return;
          const h = await api({ aksi: 'tes', kanal, tujuan }, true);
          Swal.fire(h.success ? 'Berhasil' : 'Gagal', h.message, h.success ? 'success' : 'error');
        } finally { b.prop('disabled', false); }
      });
      $(document).on('click', '[data-salin]', function() {
        const el = $($(this).data('salin'))[0];
        el.select();
        (navigator.clipboard ? navigator.clipboard.writeText(el.value) : Promise.reject()).catch(() => document.execCommand('copy'));
        Swal.fire({ icon: 'success', title: 'Disalin', timer: 900, showConfirmButton: false });
      });
      $('#kkKunciBaru').on('click', async e => {
        e.preventDefault();
        const r = await Swal.fire({ icon: 'warning', title: 'Buat kunci baru?', text: 'URL cron lama tidak akan berlaku lagi.', showCancelButton: true, confirmButtonText: 'Buat', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        const h = await api({ aksi: 'setting_simpan', kunci_baru: 1 }, true);
        if (!h.success) return Swal.fire('Gagal', h.message, 'error');
        const j = await api({ aksi: 'setting' });
        if (j.success) { $('#kkCronUrl').val(j.data.cron_url); setting.cron_kunci = j.data.cron_kunci; }
      });
      $('#kkPratinjau').on('click', async () => {
        $('#kkPratinjauHasil').html('<div class="small text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Menghitung…</div>');
        if (!await simpan(true)) return $('#kkPratinjauHasil').empty();
        const j = await api({ aksi: 'pratinjau' });
        $('#kkPratinjauHasil').html(j.success ? (j.aktif ? '' : '<div class="alert alert-warning small py-2">Pengingat otomatis belum aktif — ini hanya pratinjau.</div>') + tabelHasil(j.hasil) : `<div class="text-danger small">${esc(j.message)}</div>`);
      });
      $('#kkJalankan').on('click', async () => {
        if (!await simpan(true)) return;
        const r = await Swal.fire({ icon: 'question', title: 'Jalankan pengingat sekarang?', text: 'Pengingat yang jatuh tempo dan belum pernah terkirim akan dikirim ke PIC klinik.', showCancelButton: true, confirmButtonText: 'Jalankan', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        $('#kkPratinjauHasil').html('<div class="small text-muted"><span class="spinner-border spinner-border-sm me-1"></span>Mengirim…</div>');
        const j = await api({ aksi: 'jalankan' }, true);
        $('#kkPratinjauHasil').html(j.success ? tabelHasil(j.hasil) : `<div class="text-danger small">${esc(j.message)}</div>`);
      });
      $(document).on('click', '[data-kirim]', async function(e) {
        e.preventDefault();
        const d = data.find(x => x.id === +$(this).data('kirim'));
        if (!d) return;
        const opsi = {};
        if (d.telp) opsi.wa = 'WhatsApp — ' + d.telp;
        if (d.email) opsi.email = 'Email — ' + d.email;
        if (!Object.keys(opsi).length) return Swal.fire('Kontak PIC kosong', 'Isi nomor HP / email PIC di Data Faskes terlebih dahulu.', 'info');
        if (Object.keys(opsi).length > 1) opsi.semua = 'WhatsApp + Email';
        const r = await Swal.fire({
          title: 'Kirim pengingat kontrak', html: `<div class="small mb-2"><b>${esc(d.nama)}</b><br>PIC: ${esc(d.pic || '-')} · kontrak berakhir ${esc(tgl(d.kontrak_akhir))}</div>`,
          input: 'select', inputOptions: opsi, inputValue: opsi.semua ? 'semua' : Object.keys(opsi)[0], showCancelButton: true, confirmButtonText: 'Kirim', cancelButtonText: 'Batal'
        });
        if (!r.isConfirmed) return;
        Swal.fire({ title: 'Mengirim…', allowOutsideClick: false, didOpen: () => Swal.showLoading() });
        const h = await api({ aksi: 'kirim', id_customer: d.id, kanal: r.value }, true);
        Swal.fire({ icon: h.success ? 'success' : 'error', title: h.message || (h.success ? 'Terkirim' : 'Gagal'), html: (h.hasil || []).map(x => `<div class="small">${x.kanal === 'wa' ? 'WhatsApp' : 'Email'}: ${esc(x.pesan)}</div>`).join('') });
      });
      $(document).on('click', '[data-tren]', function(e) {
        e.preventDefault();
        const d = data.find(x => x.id === +$(this).data('tren'));
        if (!d) return;
        const t = d.tren || [];
        // label: tanggal awal tiap minggu (minggu terakhir = 7 hari s.d. hari ini)
        const lbl = t.map((_, i) => { const x = new Date(); x.setDate(x.getDate() - (t.length - i) * 7 + 1); return x.toLocaleDateString('id-ID', { day: '2-digit', month: 'short' }); });
        const a4 = t.slice(-4).reduce((a, b) => a + b, 0) / 4, a8 = t.slice(0, -4).reduce((a, b) => a + b, 0) / Math.max(1, t.length - 4);
        $('#kkTrenJudul').text('— ' + d.nama);
        $('#kkTrenInfo').html([
          ['Total 12 minggu', angka(t.reduce((a, b) => a + b, 0))], ['Rata-rata 4 minggu terakhir', a4.toFixed(1) + '/minggu'],
          ['Rata-rata 8 minggu sebelumnya', a8.toFixed(1) + '/minggu'], ['Perubahan', d.tren_persen == null ? '-' : (d.tren_persen > 0 ? '+' : '') + d.tren_persen + '%']
        ].map(([k, v]) => `<div class="col-6 col-md-3"><div class="border rounded-3 p-2"><div class="text-muted">${k}</div><div class="fw-semibold fs-6">${v}</div></div></div>`).join(''));
        trenModal.show();
        if (grafik) { grafik.destroy(); grafik = null; }
        if (typeof ApexCharts === 'undefined') { $('#kkTrenGrafik').html('<div class="text-muted small">Pustaka grafik tidak termuat.</div>'); return; }
        setTimeout(() => {
          grafik = new ApexCharts(document.getElementById('kkTrenGrafik'), {
            chart: { type: 'bar', height: 300, toolbar: { show: false }, fontFamily: 'inherit' },
            series: [{ name: 'Kunjungan', data: t }],
            xaxis: { categories: lbl, labels: { rotate: -45, style: { fontSize: '11px' } } },
            yaxis: { labels: { formatter: v => Math.round(v) }, min: 0 },
            colors: [({ dataPointIndex }) => dataPointIndex >= t.length - 4 ? (d.tren_persen != null && d.tren_persen <= -40 ? '#ef4444' : '#5d87ff') : '#c7d2fe'],
            plotOptions: { bar: { borderRadius: 4, columnWidth: '60%', dataLabels: { position: 'top' } } },
            dataLabels: { enabled: true, style: { fontSize: '10px', colors: ['#334155'] }, offsetY: -18 },
            annotations: { yaxis: a8 > 0 ? [{ y: a8, borderColor: '#94a3b8', strokeDashArray: 4, label: { text: 'rata-rata 8 minggu sebelumnya', style: { fontSize: '10px', background: '#f1f5f9' } } }] : [] },
            grid: { borderColor: '#f1f5f9' }, tooltip: { y: { formatter: v => angka(v) + ' kunjungan' } }
          });
          grafik.render();
        }, 200);
      });
      $(document).on('click', '[data-log]', function() { bukaLog(+$(this).data('log')); });
      $('#kkRiwayatBtn').on('click', () => bukaLog(0));

      function bukaLog(id) {
        const d = data.find(x => x.id === id);
        $('#kkLogJudul').text(d ? '— ' + d.nama : '');
        $('#kkLog').html('<tr><td colspan="8" class="text-center text-muted py-3">Memuat…</td></tr>');
        logModal.show();
        api({ aksi: 'log', id_customer: id }).then(j => {
          if (!j.success) return $('#kkLog').html(`<tr><td colspan="8" class="text-danger text-center py-3">${esc(j.message)}</td></tr>`);
          $('#kkLog').html(j.data.length ? j.data.map(x => `<tr>
              <td class="text-nowrap">${esc(jam(x.created_at))}</td><td>${esc(x.nama || '#' + x.id_customer)}<div class="mini">kontrak ${esc(tgl(x.contract_end))}</div></td>
              <td>${esc(x.tahap)}</td><td>${x.kanal === 'wa' ? '<i class="fab fa-whatsapp text-success"></i> WA' : '<i class="fas fa-envelope text-primary"></i> Email'}</td>
              <td class="kk-kode">${esc(x.tujuan)}</td>
              <td><span class="badge ${x.status === 'terkirim' ? 'bg-success' : 'bg-danger'}">${esc(x.status)}</span></td>
              <td class="mini">${esc(x.pesan)}</td><td class="mini">${esc(x.oleh)}</td></tr>`).join('')
            : '<tr><td colspan="8" class="text-center text-muted py-3">Belum ada pengingat terkirim.</td></tr>');
        });
      }

      izinNotif();
      muat(false);
      // segarkan otomatis tiap 5 menit selama halaman terbuka
      setInterval(() => { if (!document.hidden) muat(false); }, 300000);
    })();
  </script>
</body>

</html>
