<?php
$title = 'Pendaftaran Poliklinik';
require '../../controller/view.php';

$idcustomer = (int) ($_SESSION['id_customer'] ?? 0);
$st = $koneksi->prepare("SELECT 1 FROM setting_antrol WHERE id_customer = ? LIMIT 1");
$st->bind_param('i', $idcustomer);
$st->execute();
$useLocalDokter = (bool) $st->get_result()->fetch_row();
$st->close();
// klinik umum (layanan BPJS nonaktif): dokter selalu dari master lokal, tanpa kunjungan sehat / cek peserta BPJS
require_once __DIR__ . '/../../utility/layananBpjs.php';
$layananBpjs = bpjsAktif($koneksi, $idcustomer);
if (!$layananBpjs) $useLocalDokter = true;
// Klinik Hewan: pasien = hewan (utility/hewan.php). Tanpa BPJS; pasien baru = "Hewan baru" (pemilik + hewan), bukan form pasien manusia.
require_once __DIR__ . '/../../utility/liniProduk.php';
$klinikHewan = klinikHewan($koneksi, $idcustomer);
if ($klinikHewan) {
  require_once __DIR__ . '/../../utility/hewan.php';
  $layananBpjs = false;
  $useLocalDokter = true;
}
session_write_close();
date_default_timezone_set('Asia/Jakarta');
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .min-w-0 { min-width: 0; }
    .pd-icon { width: 40px; height: 40px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
    .pd-cari { position: relative; }
    .pd-cari input { height: 52px; font-size: 1rem; padding-left: 46px; border-radius: 12px; }
    .pd-cari .fa-search { position: absolute; left: 17px; top: 50%; transform: translateY(-50%); color: #94a3b8; }
    .pd-hasil { position: absolute; z-index: 50; left: 0; right: 0; top: calc(100% + 6px); background: #fff; border: 1px solid #e5eaef; border-radius: 12px; box-shadow: 0 12px 30px rgba(15, 23, 42, .12); max-height: 420px; overflow-y: auto; }
    .pd-item { display: flex; align-items: center; gap: 12px; padding: 10px 14px; border-bottom: 1px solid #f1f5f9; cursor: pointer; }
    .pd-item:last-child { border-bottom: 0; }
    .pd-item.aktif, .pd-item:hover { background: #f5f8ff; }
    .pd-ava { width: 40px; height: 40px; border-radius: 50%; display: inline-flex; align-items: center; justify-content: center; font-weight: 700; font-size: .85rem; flex-shrink: 0; background: #ecf2ff; color: #5d87ff; }
    .pd-ava.p { background: #fdeef5; color: #e05297; }
    .pd-rm { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .74rem; background: #f1f5f9; border-radius: 5px; padding: 0 6px; color: #334155; }
    .pd-mark { background: #fff3c4; padding: 0 1px; border-radius: 2px; }
    .pd-kosong { padding: 18px; text-align: center; color: #64748b; font-size: .9rem; }
    .pd-sec { font-size: .72rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 8px; }
    .pd-info dt { font-size: .7rem; color: #94a3b8; font-weight: 400; margin-top: 8px; }
    .pd-info dd { margin: 0; font-weight: 600; color: #2a3547; font-size: .88rem; word-break: break-word; }
    .pd-bpjs { border-radius: 12px; padding: 12px 14px; border: 1px solid #e5eaef; }
    .pd-bpjs.ok { background: #f0fdf9; border-color: #a7f3d0; }
    .pd-bpjs.no { background: #fff5f5; border-color: #fecaca; }
    .pd-bpjs.info { background: #f8fafc; }
    #pdBpjsBox.ok, #pdBpjsBox.no { padding: 16px 18px; font-size: .95rem; color: #111827; }
    .pd-bpjs-judul { font-size: 1.05rem; font-weight: 700; }
    .pd-bpjs-noka { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .95rem; font-weight: 600; color: #111827; letter-spacing: .02em; }
    .pd-bpjs-row { display: flex; gap: 12px; padding: 3px 0; line-height: 1.4; }
    .pd-bpjs-row span { flex: 0 0 130px; color: #111827; }
    .pd-bpjs-row b { font-weight: 600; color: #111827; min-width: 0; overflow-wrap: anywhere; }
    .pd-bpjs-row + .pd-bpjs-row { border-top: 1px dashed rgba(17, 24, 39, .1); }
    .pd-bpjs .badge.bg-warning-subtle { color: #1f2937 !important; }
    .pd-seg { display: flex; gap: 6px; }
    .pd-seg input { display: none; }
    .pd-seg label { flex: 1; border: 1px solid #e5eaef; border-radius: 10px; padding: 10px 12px; cursor: pointer; background: #fff; font-size: .85rem; }
    .pd-seg label b { display: block; font-size: .9rem; color: #2a3547; }
    .pd-seg label small { color: #94a3b8; }
    .pd-seg input:checked + label { border-color: #5d87ff; background: #ecf2ff; }
    .pd-seg input:checked + label b { color: #5d87ff; }
    .pd-dokter { display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 8px; }
    .pd-dk { border: 1px solid #e5eaef; border-radius: 10px; padding: 9px 11px; cursor: pointer; background: #fff; display: flex; gap: 9px; align-items: center; text-align: left; width: 100%; }
    .pd-dk:hover:not(:disabled) { border-color: #b9c8e6; }
    .pd-dk.pilih { border-color: #5d87ff; background: #ecf2ff; }
    .pd-dk:disabled { opacity: .5; cursor: not-allowed; }
    .pd-dk .pd-ava { width: 32px; height: 32px; font-size: .72rem; }
    .pd-sticky { position: sticky; top: 90px; }
    .pd-sk { border-radius: 10px; background: linear-gradient(90deg, #eef1f4 25%, #f6f8fb 50%, #eef1f4 75%); background-size: 200% 100%; animation: pdsk 1.2s infinite; }
    @keyframes pdsk { to { background-position: -200% 0; } }
    #pdForm .is-invalid + .select2 .select2-selection { border-color: #dc3545 !important; }
    #pdFktp { color: #1f2937; border-color: #fcd34d; background: #fffbeb; }
    .pd-fk { text-align: left; font-size: .92rem; color: #1f2937; }
    .pd-fk-box { border: 1px solid #e5eaef; border-radius: 10px; padding: 10px 12px; margin-bottom: 8px; }
    .pd-fk-box.lain { background: #fff7ed; border-color: #fed7aa; }
    .pd-fk-box small { display: block; color: #64748b; font-size: .72rem; text-transform: uppercase; letter-spacing: .04em; }
    .pd-fk-box b { display: block; font-size: .98rem; }
    .pd-fk-kode { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: .8rem; color: #475569; }
    .pd-fk ul { padding-left: 18px; margin: 10px 0 0; }
    .pd-fk li + li { margin-top: 4px; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require '../admin/sidebar.php' ?>
    <div class="body-wrapper">
      <?php require '../admin/navbar.php' ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">

          <!-- HEADER -->
          <div class="card border-0 shadow-sm mb-3">
            <div class="card-body py-3">
              <div class="d-flex flex-wrap align-items-center gap-3">
                <span class="pd-icon bg-success-subtle text-success"><i class="fas fa-stethoscope"></i></span>
                <div class="min-w-0 flex-grow-1">
                  <h5 class="fw-semibold mb-0">Pendaftaran Poliklinik</h5>
                  <div class="text-muted small"><?= $klinikHewan ? 'Cari hewan atau pemiliknya, lalu daftarkan ke poli &amp; dokter hewan.' : 'Cari pasien, cek kepesertaan BPJS, lalu daftarkan ke poli &amp; dokter.' ?></div>
                </div>
                <?php if ($klinikHewan): ?>
                <button type="button" class="btn btn-primary btn-sm" id="btnHewanBaru"><i class="fas fa-paw me-1"></i>Hewan baru</button>
                <a class="btn btn-outline-secondary btn-sm" href="module/admin/hw_pasien"><i class="fas fa-users me-1"></i>Pemilik &amp; Hewan</a>
                <?php else: ?>
                <button type="button" class="btn btn-outline-primary btn-sm" id="btnCariBPJS"><i class="fas fa-id-card me-1"></i>Pasien baru (cek BPJS)</button>
                <a class="btn btn-outline-secondary btn-sm" href="module/admisi/registrasi-new"><i class="fas fa-user-plus me-1"></i>Pasien baru (manual)</a>
                <?php endif; ?>
                <a class="btn btn-light btn-sm" href="module/admisi/registrasi-poliklinik"><i class="fas fa-list me-1"></i>Daftar registrasi</a>
              </div>
            </div>
          </div>

          <!-- CARI -->
          <div class="card border-0 shadow-sm mb-3" id="pdCariCard">
            <div class="card-body">
              <div class="pd-cari">
                <i class="fas fa-search"></i>
                <input type="search" id="pdCari" class="form-control" placeholder="<?= $klinikHewan ? 'Cari hewan: nama hewan, nomor RM, nama / telepon pemilik, atau microchip…' : 'Cari pasien: nama, nomor RM, NIK, atau no. BPJS…' ?>" autocomplete="off" autofocus>
                <div class="pd-hasil d-none" id="pdHasil"></div>
              </div>
              <div class="small text-muted mt-2"><i class="fas fa-keyboard me-1"></i>Gunakan ↑ ↓ lalu Enter untuk memilih. <?= $klinikHewan ? 'Hewan belum terdaftar? Klik <b>Hewan baru</b> di atas.' : 'Pasien belum ada? Klik <b>Pasien baru</b> di atas.' ?></div>
            </div>
          </div>

          <div id="pdArea" class="d-none">
            <div class="row g-3">
              <!-- PASIEN -->
              <div class="col-lg-4">
                <div class="pd-sticky">
                  <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                      <div class="d-flex align-items-center gap-3 mb-2">
                        <span class="pd-ava" id="pdAva" style="width:52px;height:52px;font-size:1rem">-</span>
                        <div class="min-w-0 flex-grow-1">
                          <h5 class="mb-0 fw-semibold text-truncate" id="pdNama">-</h5>
                          <div class="small text-muted" id="pdSub">-</div>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" id="pdGanti" title="Ganti pasien"><i class="fas fa-rotate"></i></button>
                      </div>
                      <dl class="pd-info row g-0 mb-0">
                        <div class="col-6"><dt><?= $klinikHewan ? 'Pemilik' : 'NIK' ?></dt><dd id="pdNik">-</dd></div>
                        <div class="col-6"><dt><?= $klinikHewan ? 'Spesies' : 'No. BPJS' ?></dt><dd id="pdBpjs">-</dd></div>
                        <div class="col-6"><dt>Tanggal lahir</dt><dd id="pdLahir">-</dd></div>
                        <div class="col-6"><dt>Jenis kelamin</dt><dd id="pdJk">-</dd></div>
                      </dl>
                      <label class="form-label small fw-semibold mt-3 mb-1" for="pdHp"><?= $klinikHewan ? 'No. HP pemilik' : 'No. HP <span class="text-muted fw-normal">(wajib untuk antrean BPJS)</span>' ?></label>
                      <input type="tel" inputmode="tel" id="pdHp" class="form-control form-control-sm" placeholder="08xxxxxxxxxx" maxlength="15">
                    </div>
                  </div>
                  <div id="pdSidikJari" class="mb-3"></div>
                  <div class="pd-bpjs info mb-3" id="pdBpjsBox"></div>
                  <div class="alert alert-warning small d-none mb-3" id="pdFktp" role="alert"></div>
                  <div class="alert alert-warning small d-none" id="pdHariIni"></div>
                </div>
              </div>

              <!-- FORM -->
              <div class="col-lg-8">
                <form id="pdForm" class="card border-0 shadow-sm" novalidate autocomplete="off">
                  <input type="hidden" name="noNik" id="noNIK">
                  <input type="hidden" name="nama" id="namapatient">
                  <input type="hidden" name="jnsKlamin" id="Kelamin">
                  <input type="hidden" name="tglLahir" id="tgllahir">
                  <input type="hidden" name="typePatient" id="typePasien">
                  <input type="hidden" name="noHp" id="nohp">
                  <input type="hidden" name="norm" id="norm">
                  <input type="hidden" name="SProlanis" id="SProlanis">
                  <input type="hidden" name="SPRB" id="SPRB">
                  <input type="hidden" name="id_patient" id="id_patient">
                  <input type="hidden" name="noKartu" id="noKartu">
                  <input type="hidden" name="kdProviderPeserta" id="kdProviderPeserta">
                  <input type="hidden" name="kunjSakit" id="kunjSakit" value="true">
                  <input type="hidden" name="kdTkp" id="kunjungan" value="10">
                  <input type="hidden" name="nmPoli" id="nmPoli">
                  <input type="hidden" name="kdDokter" id="kodedokter">
                  <input type="hidden" name="nmDokter" id="namadokter">
                  <input type="hidden" name="nmDokterPcare" id="namadokterPcare">
                  <input type="hidden" name="jampraktek" id="jampraktek">
                  <input type="hidden" name="paksa" id="paksa" value="0">
                  <input type="hidden" name="lewati_antrol" id="lewati_antrol" value="0">
                  <div class="card-body">
                    <div class="pd-sec<?= $layananBpjs ? '' : ' d-none' ?>">Jenis kunjungan</div>
                    <div class="pd-seg mb-3<?= $layananBpjs ? '' : ' d-none' ?>" id="pdJenis">
                      <input type="radio" name="_jenis" id="jSakit" value="true" checked><label for="jSakit"><b><i class="fas fa-notes-medical me-1"></i>Kunjungan sakit</b><small>Berobat ke poli</small></label>
                      <input type="radio" name="_jenis" id="jSehat" value="false"><label for="jSehat"><b><i class="fas fa-heart me-1"></i>Kunjungan sehat</b><small>Promotif / preventif BPJS</small></label>
                    </div>

                    <div class="row g-3 mb-3">
                      <div class="col-md-4" id="pdTkpWrap">
                        <label class="form-label small fw-semibold" for="pdTkp">Perawatan</label>
                        <select class="form-select" id="pdTkp">
                          <option value="10">Rawat jalan</option>
                          <option value="50">Promotif preventif</option>
                        </select>
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="tanggalKunjung">Tanggal kunjungan</label>
                        <input type="date" class="form-control" name="tglDaftar" id="tanggalKunjung">
                      </div>
                      <div class="col-md-4">
                        <label class="form-label small fw-semibold" for="kodepoli">Poli tujuan <span class="text-danger">*</span></label>
                        <select class="form-select" id="kodepoli" name="kdPoli"><option value="">Memuat…</option></select>
                      </div>
                    </div>

                    <div id="statusKsehat">
                      <div class="d-flex align-items-center mb-2">
                        <div class="pd-sec mb-0">Dokter <span class="text-danger">*</span></div>
                        <span class="small text-muted ms-2" id="pdDokterInfo"></span>
                      </div>
                      <div class="pd-dokter mb-3" id="pdDokter"><div class="small text-muted">Pilih poli terlebih dahulu.</div></div>
                      <div class="row g-3 mb-3">
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold" for="kodeprov">Penjamin <span class="text-danger">*</span></label>
                          <select class="form-select" id="kodeprov" name="kdProv"></select>
                          <div class="form-text" id="pdTipeInfo"></div>
                        </div>
                      </div>
                    </div>

                    <div class="mb-3">
                      <label class="form-label small fw-semibold" for="keluhan">Keluhan <span class="text-danger">*</span></label>
                      <textarea class="form-control" id="keluhan" name="keluhan" rows="2" placeholder="Keluhan utama pasien"></textarea>
                    </div>

                    <!-- Urutan & susunan mengikuti form lama (controller/admisi/pages/viewpendaftaran.php):
                         Pemeriksaan Fisik lalu Tanda Vital. Opsional; bila diisi harus dalam rentang wajar. -->
                    <div id="pdVitalBox"<?= $klinikHewan ? ' data-vs-off' : '' ?>><?php /* hewan: rentang manusia vitalSign.js tidak berlaku, dicek pendaftaran.js + server */ ?>
                      <hr>
                      <h6 class="text-primary fw-semibold mb-3">Pemeriksaan Fisik</h6>
                      <div class="row g-3 mb-3">
                        <div class="col-md-4">
                          <label class="form-label small fw-semibold" for="suhu">Suhu</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="suhu" id="suhu" step="0.1" min="30" max="45">
                            <span class="input-group-text">°C</span>
                          </div>
                        </div>
                        <?php if (!$klinikHewan): ?>
                        <div class="col-md-4">
                          <label class="form-label small fw-semibold" for="tinggiBadan">Tinggi Badan</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="tinggiBadan" id="tinggiBadan" step="0.1" min="30" max="250">
                            <span class="input-group-text">cm</span>
                          </div>
                        </div>
                        <?php endif; ?>
                        <div class="col-md-4">
                          <label class="form-label small fw-semibold" for="beratBadan">Berat Badan</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="beratBadan" id="beratBadan" step="<?= $klinikHewan ? '0.01' : '0.1' ?>" min="<?= $klinikHewan ? '0.01' : '0.5' ?>" max="<?= $klinikHewan ? '1500' : '350' ?>">
                            <span class="input-group-text">kg</span>
                          </div>
                        </div>
                        <?php if (!$klinikHewan): ?>
                        <div class="col-md-4">
                          <label class="form-label small fw-semibold" for="bmi">BMI</label>
                          <input type="text" class="form-control bg-light" id="bmi" name="bmi" readonly tabindex="-1">
                        </div>
                        <div class="col-md-4">
                          <label class="form-label small fw-semibold" for="bmiKet">Keterangan BMI</label>
                          <input type="text" class="form-control bg-light" id="bmiKet" name="bmiKet" readonly tabindex="-1">
                        </div>
                        <div class="col-md-4">
                          <label class="form-label small fw-semibold" for="lingkarPerut">Lingkar Perut</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="lingkarPerut" id="lingkarPerut" min="20" max="250">
                            <span class="input-group-text">cm</span>
                          </div>
                        </div>
                        <?php endif; ?>
                      </div>
                      <hr>
                      <h6 class="text-primary fw-semibold mb-3">Tanda Vital</h6>
                      <div class="row g-3">
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold" for="sistole">Sistole</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="sistole" id="sistole" min="50" max="300">
                            <span class="input-group-text">mmHg</span>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold" for="diastole">Diastole</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="diastole" id="diastole" min="20" max="200">
                            <span class="input-group-text">mmHg</span>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold" for="respRate">Respiratory Rate</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="respRate" id="respRate" min="4" max="<?= $klinikHewan ? 200 : 80 ?>">
                            <span class="input-group-text">/menit</span>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold" for="heartRate">Heart Rate</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="heartRate" id="heartRate" min="20" max="<?= $klinikHewan ? 600 : 250 ?>">
                            <span class="input-group-text">BPM</span>
                          </div>
                        </div>
                        <div class="col-md-6">
                          <label class="form-label small fw-semibold" for="saturasiOksigen">Saturasi Oksigen</label>
                          <div class="input-group">
                            <input type="number" inputmode="decimal" class="form-control" name="saturasiOksigen" id="saturasiOksigen" min="50" max="100">
                            <span class="input-group-text">%</span>
                          </div>
                        </div>
                      </div>
                    </div>
                    <div class="small text-danger mt-3 d-none" id="pdError"></div>
                  </div>
                  <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-2">
                    <span class="small text-muted me-auto" id="pdRingkas"></span>
                    <button type="button" class="btn btn-light" id="pdReset">Batal</button>
                    <button class="btn btn-success px-4" type="submit" id="create"><i class="fas fa-check me-1"></i>Daftarkan</button>
                  </div>
                </form>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <!-- MODAL PASIEN BARU (CEK BPJS) -->
  <div class="modal fade" id="modalCariBPJS" tabindex="-1" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <div><h5 class="modal-title mb-0"><i class="fas fa-id-card text-primary me-2"></i>Pasien baru — cek peserta BPJS</h5><div class="small text-muted">Data peserta diambil dari BPJS lalu disimpan sebagai pasien baru.</div></div>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <label class="form-label small fw-semibold" for="inputNIK">NIK (16 digit) atau no. BPJS (13 digit)</label>
          <div class="input-group">
            <input type="text" inputmode="numeric" id="inputNIK" class="form-control form-control-lg" placeholder="Ketik nomor…" maxlength="16">
            <button id="btnSearchBPJS" class="btn btn-primary px-4" type="button">Cek</button>
          </div>
          <div class="small text-muted mt-1" id="nbHint">&nbsp;</div>
          <form id="formBPJS" class="d-none mt-3">
            <input type="hidden" id="noKartuDaftar" name="noKartu">
            <input type="hidden" id="regNik" name="nik">
            <div class="pd-bpjs ok">
              <div class="fw-semibold mb-1" id="nbNama">-</div>
              <div class="small text-muted" id="nbDetail">-</div>
              <div class="small mt-1" id="nbStatus"></div>
            </div>
            <input type="hidden" id="regNama" name="nama"><input type="hidden" id="regTglLahir" name="tgl_lahir">
            <input type="hidden" id="regJnsKelamin" name="jenis_kelamin"><input type="hidden" id="regNoBPJS" name="no_bpjs">
          </form>
        </div>
        <div class="modal-footer">
          <a class="btn btn-link me-auto px-0 small" href="module/admisi/registrasi-new">Daftar manual (tanpa BPJS)</a>
          <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
          <button id="btnTambahPasien" type="button" class="btn btn-success d-none"><i class="fas fa-user-plus me-1"></i>Simpan &amp; daftarkan</button>
        </div>
      </div>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>
  <script src="controller/admisi/helper.js"></script>
  <script>window.USE_LOCAL_DOKTER = <?= $useLocalDokter ? 'true' : 'false' ?>; window.LAYANAN_BPJS = <?= $layananBpjs ? 'true' : 'false' ?>; window.KLINIK_HEWAN = <?= $klinikHewan ? 'true' : 'false' ?>;</script>
  <script src="assets/js/sidikJari.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/sidikJari.js') ?>"></script>
  <script src="controller/admisi/pendaftaran.js?v=<?= @filemtime(__DIR__ . '/../../controller/admisi/pendaftaran.js') ?>"></script>
<?php if ($klinikHewan): ?>
  <!-- Klinik Hewan: Hewan baru = pemilik (terdaftar / baru) + hewan -> controller/master/hwPasienController.php, lalu langsung dipilih untuk didaftarkan -->
  <div class="modal fade" id="hbModal" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg"><form class="modal-content" id="hbForm" autocomplete="off" novalidate>
      <div class="modal-header"><h5 class="modal-title"><i class="fas fa-paw text-primary me-2"></i>Hewan baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
      <div class="modal-body">
        <div class="fw-semibold mb-2">1. Pemilik</div>
        <div class="btn-group btn-group-sm mb-2" role="group">
          <input type="radio" class="btn-check" name="hb_mode" id="hbLama" value="lama" checked><label class="btn btn-outline-primary" for="hbLama">Pemilik terdaftar</label>
          <input type="radio" class="btn-check" name="hb_mode" id="hbBaruP" value="baru"><label class="btn btn-outline-primary" for="hbBaruP">Pemilik baru</label>
        </div>
        <div id="hbPLama">
          <input type="search" class="form-control form-control-sm" id="hbCariP" placeholder="Cari nama atau telepon pemilik (min. 2 huruf)…">
          <div class="list-group list-group-flush border rounded mt-1" id="hbListP" style="max-height:180px;overflow:auto"></div>
          <div class="small mt-1" id="hbPilihP"></div>
        </div>
        <div class="row g-2 d-none" id="hbPBaru">
          <div class="col-md-5"><label class="form-label small mb-1">Nama pemilik *</label><input class="form-control form-control-sm" name="p_nama" maxlength="100"></div>
          <div class="col-md-3"><label class="form-label small mb-1">Telepon / WA *</label><input class="form-control form-control-sm" name="p_telepon" inputmode="tel" maxlength="20" placeholder="08…"></div>
          <div class="col-md-4"><label class="form-label small mb-1">Alamat</label><input class="form-control form-control-sm" name="p_alamat" maxlength="255"></div>
        </div>
        <hr>
        <div class="fw-semibold mb-2">2. Hewan</div>
        <div class="row g-2">
          <div class="col-md-4"><label class="form-label small mb-1">Nama hewan *</label><input class="form-control form-control-sm" name="nama" maxlength="100"></div>
          <div class="col-md-4"><label class="form-label small mb-1">Spesies *</label><select class="form-select form-select-sm" name="spesies"><option value="">Pilih…</option>
            <?php foreach (HW_SPESIES as $sp): ?><option><?= htmlspecialchars($sp) ?></option><?php endforeach; ?></select></div>
          <div class="col-md-4"><label class="form-label small mb-1">Jenis kelamin *</label><select class="form-select form-select-sm" name="jk"><option value="">Pilih…</option><option value="J">Jantan</option><option value="B">Betina</option></select></div>
          <div class="col-md-4"><label class="form-label small mb-1">Tanggal lahir</label><input type="date" class="form-control form-control-sm" name="tgl_lahir" max="<?= date('Y-m-d') ?>"></div>
          <div class="col-md-4"><label class="form-label small mb-1">atau perkiraan umur</label><div class="input-group input-group-sm"><input type="number" class="form-control" name="umur_tahun" min="0" max="60" placeholder="th"><input type="number" class="form-control" name="umur_bulan" min="0" max="11" placeholder="bl"></div></div>
          <div class="col-md-4"><label class="form-label small mb-1">Ras</label><input class="form-control form-control-sm" name="ras" maxlength="100"></div>
          <div class="col-md-4"><label class="form-label small mb-1">Warna</label><input class="form-control form-control-sm" name="warna" maxlength="50"></div>
          <div class="col-md-4"><label class="form-label small mb-1">Microchip</label><input class="form-control form-control-sm" name="microchip" maxlength="30"></div>
          <div class="col-md-4"><label class="form-label small mb-1">Alergi</label><input class="form-control form-control-sm" name="alergi" maxlength="255"></div>
        </div>
        <div class="small text-muted mt-2">Nomor RM dibuat otomatis. Data lengkap (steril, tanda khusus) bisa dilengkapi di menu Pemilik &amp; Hewan.</div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button class="btn btn-primary" id="hbSimpan"><i class="fas fa-check me-1"></i>Simpan &amp; daftarkan</button></div>
    </form></div>
  </div>
  <script>
    (function() {
      'use strict';
      const API = 'controller/master/hwPasienController.php';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const f = $id('hbForm'), modal = new bootstrap.Modal($id('hbModal'));
      let pemilik = null, tCari = null;   // pemilik terpilih {id, nama, telepon}; tetap dipakai bila hewan gagal disimpan (tidak dobel)
      async function post(data) {
        const r = await fetch(API, { method: 'POST', body: new URLSearchParams(data), credentials: 'same-origin' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid (HTTP ' + r.status + ').' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal menyimpan.');
        return j;
      }
      const mode = () => f.querySelector('[name=hb_mode]:checked').value;
      function aturMode() {
        $id('hbPLama').classList.toggle('d-none', mode() !== 'lama');
        $id('hbPBaru').classList.toggle('d-none', mode() !== 'baru');
      }
      function tampilPilih() {
        $id('hbPilihP').innerHTML = pemilik ? `<span class="badge bg-success-subtle text-success"><i class="fas fa-check me-1"></i>${esc(pemilik.nama)}${pemilik.telepon ? ' · ' + esc(pemilik.telepon) : ''}</span>` : '<span class="text-muted">Belum memilih pemilik.</span>';
      }
      async function cariP() {
        const q = $id('hbCariP').value.trim();
        if (q.length < 2) { $id('hbListP').innerHTML = ''; return; }
        try {
          const r = await fetch(API + '?aksi=daftar&cari=' + encodeURIComponent(q), { credentials: 'same-origin', cache: 'no-store' });
          const j = await r.json();
          if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal mencari.');
          $id('hbListP').innerHTML = j.data.length ? j.data.map(o => `<button type="button" class="list-group-item list-group-item-action py-1 small" data-p='${esc(JSON.stringify({ id: o.id, nama: o.nama, telepon: o.telepon }))}'>
              <b>${esc(o.nama)}</b> <span class="text-muted">${esc(o.telepon || '')}</span><div class="text-muted">${o.hewan.length ? o.hewan.map(h => esc(h.nama) + ' (' + esc(h.spesies) + ')').join(', ') : 'belum ada hewan'}</div></button>`).join('')
            : '<div class="list-group-item small text-muted">Tidak ditemukan. Pilih "Pemilik baru".</div>';
        } catch (e) { $id('hbListP').innerHTML = `<div class="list-group-item small text-danger">${esc(e.message)}</div>`; }
      }
      $id('hbCariP').addEventListener('input', () => { clearTimeout(tCari); tCari = setTimeout(cariP, 250); });
      $id('hbListP').addEventListener('click', e => {
        const b = e.target.closest('[data-p]'); if (!b) return;
        pemilik = JSON.parse(b.dataset.p); tampilPilih();
      });
      f.querySelectorAll('[name=hb_mode]').forEach(x => x.addEventListener('change', aturMode));
      window.HB_BUKA = function(q) {
        f.reset(); pemilik = null; tampilPilih(); aturMode();
        $id('hbListP').innerHTML = '';
        q = String(q || '').trim();
        if (q) {
          // teks pencarian: angka -> telepon pemilik baru, selain itu dicoba sebagai nama pemilik terdaftar
          if (/^[0-9+\s-]{6,}$/.test(q)) { $id('hbBaruP').checked = true; aturMode(); f.p_telepon.value = q; }
          else { $id('hbCariP').value = q; cariP(); }
        }
        modal.show();
      };
      $id('btnHewanBaru').addEventListener('click', () => window.HB_BUKA(''));
      f.addEventListener('submit', async e => {
        e.preventDefault();
        const b = $id('hbSimpan'); b.disabled = true;
        try {
          if (mode() === 'baru' && !pemilik) {
            const j = await post({ aksi: 'simpan_pemilik', id: 0, nama: f.p_nama.value, telepon: f.p_telepon.value, alamat: f.p_alamat.value });
            pemilik = { id: j.id, nama: f.p_nama.value.trim(), telepon: f.p_telepon.value.trim() };
            // pemilik sudah tersimpan: bila hewan gagal, simpan ulang memakai pemilik ini (tidak membuat pemilik dobel)
            $id('hbLama').checked = true; aturMode(); tampilPilih();
          }
          if (!pemilik) throw new Error('Pilih pemilik terdaftar atau isi pemilik baru.');
          const d = { aksi: 'simpan_hewan', id_patient: '', id_pemilik: pemilik.id };
          ['nama', 'spesies', 'jk', 'tgl_lahir', 'umur_tahun', 'umur_bulan', 'ras', 'warna', 'microchip', 'alergi'].forEach(k => d[k] = f[k].value);
          const j = await post(d);
          modal.hide();
          Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: j.message, showConfirmButton: false, timer: 2500 });
          if (typeof window.PD_PILIH === 'function') window.PD_PILIH(j.id_patient);
        } catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { b.disabled = false; }
      });
      if (new URLSearchParams(location.search).get('hewan_baru') === '1') window.HB_BUKA('');
    })();
  </script>
  <?php endif; ?>
</body>

</html>
