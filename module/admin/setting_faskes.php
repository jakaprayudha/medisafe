<?php
$title = 'Setting Bisnis';
require '../../controller/view.php';
// pratinjau logo klinik ($logoPath dulu tidak pernah diisi -> gambar rusak)
$stLogo = $koneksi->prepare("SELECT image_clinic FROM setting_clinic WHERE id_customer = ? LIMIT 1");
$idcLogo = (int) ($_SESSION['id_customer'] ?? 0);
$stLogo->bind_param('i', $idcLogo);
$stLogo->execute();
$imgClinic = (string) ($stLogo->get_result()->fetch_assoc()['image_clinic'] ?? '');
$stLogo->close();
$logoPath = $imgClinic !== '' ? 'uploads/' . rawurlencode($imgClinic) : 'assets/images/logos/default.png';
?>
<!doctype html>
<html lang="en">

<head>
  <base href="../../">
  <?php
  require '../../assets/template/head.php';
  ?>
  <style>
    .logo-wrapper {
      background: #f8f9fa;
      border: 2px dashed #ddd;
      padding: 20px;
      border-radius: 12px;
    }

    .logo-wrapper img {
      max-height: 120px;
      object-fit: contain;
    }

    .card {
      border-radius: 16px;
    }

    .form-control {
      border-radius: 10px;
    }

    .btn {
      border-radius: 10px;
    }

    /* pilihan model cetakan */
    .mc-opsi { display: block; position: relative; border: 2px solid #e5eaef; border-radius: 14px; padding: 14px 14px 12px 46px; cursor: pointer; text-align: left; transition: border-color .15s, box-shadow .15s, background .15s; }
    .mc-opsi:hover { border-color: #b4c6ff; }
    .mc-opsi input { position: absolute; left: 16px; top: 17px; width: 18px; height: 18px; accent-color: #5d87ff; }
    .mc-opsi.aktif { border-color: #5d87ff; background: #f5f8ff; box-shadow: 0 4px 14px rgba(93, 135, 255, .15); }
    .mc-opsi .mc-judul { font-weight: 700; color: #111827; }
    .mc-opsi .mc-ket { font-size: .8rem; color: #64748b; margin-top: 2px; }
    .mc-opsi .mc-mini { display: flex; gap: 8px; margin-top: 10px; }
    .mc-mini .hal { width: 54px; height: 70px; border-radius: 4px; border: 1px solid #cbd5e1; background: #fff; padding: 5px; display: flex; flex-direction: column; gap: 3px; }
    .mc-mini .hal i { display: block; height: 3px; border-radius: 2px; background: #cbd5e1; }
    .mc-mini .hal .kop { height: 8px; background: #94a3b8; }
    .mc-mini.v2 .hal .kop { background: linear-gradient(90deg, #5d87ff, #7c3aed); }
    .mc-mini .hal .qr { margin-top: auto; align-self: flex-end; width: 14px; height: 14px; background: repeating-linear-gradient(45deg, #111 0 2px, #fff 2px 4px); }
    .mc-mini .hal .ttd { margin-top: auto; align-self: flex-end; width: 18px; height: 6px; border-bottom: 2px solid #475569; border-radius: 0 0 50% 50%; }
  </style>
</head>

<body>
  <!--  Body Wrapper -->
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <!-- Sidebar Start -->
    <?php
    require 'sidebar.php';
    ?>
    <!--  Sidebar End -->
    <!--  Main wrapper -->
    <div class="body-wrapper">
      <!--  Header Start -->
      <?php
      require 'navbar.php';
      ?>
      <!--  Header End -->
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <div class="row g-2">
            <!-- 🔹 FORM -->
            <div class="col-lg-8">
              <div class="card shadow-sm border-0">
                <div class="card-body p-4">

                  <h5 class="fw-bold mb-4">🏥 Informasi Klinik</h5>

                  <form id="updateForm">

                    <!-- BASIC -->
                    <div class="row">
                      <div class="col-md-6 mb-3">
                        <label>Nama Klinik</label>
                        <input type="text" class="form-control" require_once name="clinic_name">
                      </div>

                      <div class="col-md-6 mb-3">
                        <label>Nama PIC</label>
                        <input type="text" class="form-control" name="pic_name">
                      </div>
                    </div>

                    <!-- CONTACT -->
                    <h6 class="mt-3 fw-semibold text-primary">Kontak</h6>
                    <div class="row">
                      <div class="col-md-6 mb-3">
                        <input type="text" class="form-control" name="pic_phone" placeholder="No HP">
                      </div>

                      <div class="col-md-6 mb-3">
                        <input type="email" class="form-control" name="pic_email" placeholder="Email">
                      </div>
                    </div>

                    <!-- ADDRESS -->
                    <h6 class="mt-3 fw-semibold text-primary">Alamat</h6>
                    <div class="mb-3">
                      <textarea class="form-control" name="faskes_address" rows="3"></textarea>
                    </div>

                    <div class="row">
                      <div class="col-md-3 mb-3">
                        <input type="text" class="form-control" name="faskes_prov" placeholder="Provinsi">
                      </div>
                      <div class="col-md-3 mb-3">
                        <input type="text" class="form-control" name="faskes_city" placeholder="Kota">
                      </div>
                      <div class="col-md-3 mb-3">
                        <input type="text" class="form-control" name="faskes_district" placeholder="Kecamatan">
                      </div>
                      <div class="col-md-3 mb-3">
                        <input type="text" class="form-control" name="faskes_village" placeholder="Kelurahan">
                      </div>
                    </div>


                    <button class="btn btn-primary w-100 mt-3">💾 Simpan Perubahan</button>

                  </form>
                </div>
              </div>
            </div>

            <!-- 🔹 RIGHT PANEL (LOGO + FARMASI) -->
            <div class="col-lg-4">

              <!-- LOGO PANEL -->
              <div class="card shadow-sm border-0 text-center mb-3">
                <div class="card-body p-4">

                  <h5 class="fw-bold mb-3">Logo Klinik</h5>

                  <div class="logo-wrapper mb-3">
                    <img id="previewLogo" src="<?= $logoPath ?>" class="img-fluid rounded shadow-sm">
                  </div>

                  <form id="uploadForm" enctype="multipart/form-data">
                    <input type="file" name="logo" id="logo" hidden>

                    <button type="button" class="btn btn-outline-primary w-100 mb-2" onclick="$('#logo').click()">
                      📁 Pilih Logo
                    </button>

                    <button class="btn btn-primary w-100">⬆ Upload</button>
                  </form>

                </div>
              </div>

              <!-- LAYANAN BPJS (klinik rekanan BPJS / klinik umum) -->
              <div class="card shadow-sm border-0 mb-3">
                <div class="card-body p-4">
                  <h5 class="fw-bold mb-1 text-center">🏥 Layanan BPJS</h5>
                  <small class="d-block mb-3 text-muted text-center">Jenis klinik: menentukan apakah bridging BPJS dipakai</small>

                  <label class="mc-opsi lb-opsi mb-2" data-lb="1">
                    <input type="radio" name="lb_pilih" value="1">
                    <div class="mc-judul">Klinik rekanan BPJS</div>
                    <div class="mc-ket">Melayani pasien BPJS &amp; umum. PCare, Antrean Online, i-Care &amp; cek peserta aktif.</div>
                  </label>

                  <label class="mc-opsi lb-opsi" data-lb="0">
                    <input type="radio" name="lb_pilih" value="0">
                    <div class="mc-judul">Klinik umum saja</div>
                    <div class="mc-ket">Tanpa koneksi BPJS: semua pasien umum, dokter &amp; diagnosa ICD-10 dari master lokal, menu BPJS disembunyikan.</div>
                  </label>

                  <small class="d-block mt-3 text-muted" id="lbStatus"></small>
                </div>
              </div>

              <!-- MODEL CETAKAN -->
              <div class="card shadow-sm border-0 mb-3">
                <div class="card-body p-4">
                  <h5 class="fw-bold mb-1 text-center">🖨️ Model Cetakan</h5>
                  <small class="text-muted d-block mb-3 text-center">Berlaku untuk cetakan & bundle klaim faskes ini</small>

                  <label class="mc-opsi mb-2" data-model="1">
                    <input type="radio" name="mc_model" value="1">
                    <div class="mc-judul">Model 1 · Standar</div>
                    <div class="mc-ket">Tampilan cetakan yang dipakai saat ini, tanda tangan gambar (scan).</div>
                    <div class="mc-mini"><div class="hal"><i class="kop"></i><i></i><i></i><i style="width:70%"></i><i></i><span class="ttd"></span></div></div>
                  </label>

                  <label class="mc-opsi" data-model="2">
                    <input type="radio" name="mc_model" value="2">
                    <div class="mc-judul">Model 2 · Modern + TTE <span class="badge bg-primary-subtle text-primary ms-1">Baru</span></div>
                    <div class="mc-ket">Tampilan baru dengan tanda tangan elektronik: QR verifikasi + identitas eKYC penanda tangan.</div>
                    <div class="mc-mini v2"><div class="hal"><i class="kop"></i><i></i><i></i><i style="width:70%"></i><i></i><span class="qr"></span></div></div>
                    <div class="mc-ket mt-2" id="mcTersedia">Memuat…</div>
                  </label>

                  <small class="d-block mt-3 text-muted" id="mcStatus"></small>
                </div>
              </div>

              <!-- KERTAS STRUK THERMAL -->
              <div class="card shadow-sm border-0 mb-3">
                <div class="card-body p-4">
                  <h5 class="fw-bold mb-1 text-center">🧾 Kertas Struk Thermal</h5>
                  <small class="text-muted d-block mb-3 text-center">Berlaku untuk struk pembayaran & struk obat</small>

                  <label class="mc-opsi mb-2" data-lebar="75">
                    <input type="radio" name="ct_lebar" value="75" disabled>
                    <div class="mc-judul">75 mm</div>
                    <div class="mc-ket">Untuk printer dengan kertas 75 mm.</div>
                  </label>

                  <label class="mc-opsi" data-lebar="80">
                    <input type="radio" name="ct_lebar" value="80" disabled>
                    <div class="mc-judul">80 mm</div>
                    <div class="mc-ket">Untuk printer dengan kertas 80 mm (bawaan).</div>
                  </label>

                  <small class="d-block mt-3 text-muted" id="ctStatus"></small>
                </div>
              </div>

              <!-- RACIKAN ANAK -->
              <div class="card shadow-sm border-0 mb-3">
                <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-center gap-3">
                    <label class="fw-bold fs-5 mb-0" for="raAktif">Racikan Anak</label>
                    <div class="form-check form-switch mb-0">
                      <input class="form-check-input" type="checkbox" role="switch" id="raAktif" style="width:3em;height:1.5em" aria-describedby="raKet raStatus" disabled>
                    </div>
                  </div>
                  <small class="text-muted d-block mt-2" id="raKet">Tombol Racikan Anak di Permintaan Farmasi untuk pasien di bawah 18 tahun, dengan hitungan dosis dari umur dan berat badan. Bawaan nonaktif: klinik memakai Form Racikan biasa.</small>
                  <small class="d-block mt-2 text-muted" id="raStatus" role="status"></small>
                </div>
              </div>

              <!-- LOGO PEMDA (kop formulir cetak) -->
              <div class="card shadow-sm border-0 text-center mb-3">
                <div class="card-body p-4">

                  <h5 class="fw-bold mb-1">Logo Pemda</h5>
                  <small class="text-muted d-block mb-3">Tampil di kiri kop formulir cetak (resume, lab, EKG, USG, persalinan, KB, dll.)</small>

                  <div class="logo-wrapper mb-3">
                    <img id="previewPemda" src="" class="img-fluid rounded shadow-sm d-none">
                    <div id="kosongPemda" class="text-muted small py-4">Belum ada logo Pemda</div>
                  </div>

                  <div class="d-flex justify-content-between align-items-center border rounded px-3 py-2 mb-3">
                    <div class="text-start">
                      <div class="fw-semibold">Tampilkan di cetakan</div>
                      <small class="text-muted" id="ketPemda">-</small>
                    </div>
                    <div class="form-check form-switch m-0">
                      <input class="form-check-input" type="checkbox" id="tampilPemda" style="width: 50px; height: 25px;" disabled>
                    </div>
                  </div>

                  <form id="uploadPemdaForm" enctype="multipart/form-data">
                    <input type="file" name="logo" id="logoPemda" accept="image/png,image/jpeg,image/webp" hidden>
                    <button type="button" class="btn btn-outline-primary w-100 mb-2" onclick="$('#logoPemda').click()">📁 Pilih Logo Pemda</button>
                    <button class="btn btn-primary w-100 mb-2">⬆ Upload</button>
                    <button type="button" id="hapusPemda" class="btn btn-outline-danger w-100 d-none">🗑 Hapus Logo</button>
                  </form>

                </div>
              </div>
              <div class="card shadow-sm border-0">
                <div class="card-body p-4 text-center">

                  <h5 class="fw-bold mb-2">💊💳 Farmasi + Kasir</h5>
                  <small class="text-muted d-block mb-4">
                    Aktifkan mode gabungan dalam 1 roles login farmasi dan kasir
                  </small>

                  <!-- TOGGLE BOX -->
                  <div class="d-flex justify-content-between align-items-center border rounded px-3 py-3">

                    <!-- KIRI -->
                    <div class="text-start">
                      <div class="fw-semibold">Mode Aktif</div>
                      <small class="text-muted">Menu Farmasi & Kasir digabung</small>
                    </div>

                    <!-- KANAN -->
                    <div class="d-flex align-items-center gap-3">

                      <!-- BADGE -->
                      <span id="statusRole" class="badge bg-secondary px-3 py-2">
                        Nonaktif
                      </span>

                      <!-- SWITCH -->
                      <div class="form-check form-switch m-0">
                        <input
                          class="form-check-input"
                          type="checkbox"
                          id="role_farmasi_kasir"
                          style="width: 50px; height: 25px;">
                      </div>

                    </div>

                  </div>

                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php
  require 'library.php';
  ?>
</body>
<script>
  $('#logo').on('change', function(e) {
    let reader = new FileReader();
    reader.onload = function(e) {
      $('#previewLogo').attr('src', e.target.result);
    }
    reader.readAsDataURL(this.files[0]);
  });
  $(document).ready(function() {
    const apiUrl = 'controller/master/faskesProfileController';

    // Fungsi untuk mengambil data bisnis (tanpa parameter ID)
    function getSurveyData() {
      fetch(apiUrl)
        .then(res => res.json())
        .then(res => {

          if (res.status === 'success' && res.data) {

            let d = res.data;

            // 🔥 AUTO BIND (BEST PRACTICE)
            for (let key in d) {
              $(`[name="${key}"]`).val(d[key]);
            }

          }

        })
        .catch(err => console.error(err));
    }

    // Fungsi untuk memperbarui data bisnis
    $('#updateForm').on('submit', function(e) {
      e.preventDefault(); // Hindari reload halaman

      let formData = new FormData(this);

      fetch(apiUrl, {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.status === 'success') {
            Swal.fire('Berhasil!', 'Data bisnis berhasil diperbarui.', 'success')
              .then(() => location.reload());
          } else {
            Swal.fire('Gagal!', data.message || 'Terjadi kesalahan saat menyimpan data.', 'error');
          }
        })
        .catch(error => {
          console.error('Error:', error);
          Swal.fire('Error', 'Terjadi kesalahan saat menyimpan data.', 'error');
        });
    });

    // Panggil fungsi untuk mengambil data tanpa parameter
    getSurveyData();
  });

  $(document).ready(function() {
    $("#uploadForm").on("submit", function(e) {
      e.preventDefault(); // Mencegah submit normal

      let formData = new FormData(this);

      $.ajax({
        url: "controller/master/uploadLogoController", // Endpoint PHP untuk menangani upload
        type: "POST",
        data: formData,
        contentType: false,
        processData: false,
        dataType: "json",
        success: function(response) {
          if (response.status === "success") {
            $("#previewLogo").attr("src", "uploads/" + response.file); // Update tampilan gambar
            alert("Upload berhasil!");
          } else {
            alert("Error: " + response.message);
          }
        },
        error: function() {
          alert("Terjadi kesalahan saat mengunggah.");
        }
      });
    });
  });
</script>
<script>
  // ================= LOAD AWAL =================
  function loadRole() {
    fetch('controller/master/roleDeviceController.php')
      .then(res => res.json())
      .then(res => {

        if (res.status === 'success') {
          let aktif = res.data.status_farmasi_kasir == 1;

          $('#role_farmasi_kasir').prop('checked', aktif);
          updateStatusUI(aktif);
        }

      });
  }

  // ================= UPDATE UI =================
  function updateStatusUI(isActive) {
    if (isActive) {
      $('#statusRole')
        .removeClass('bg-secondary')
        .addClass('bg-success')
        .text('Aktif');
    } else {
      $('#statusRole')
        .removeClass('bg-success')
        .addClass('bg-secondary')
        .text('Nonaktif');
    }
  }

  // ================= AUTO SAVE =================
  $('#role_farmasi_kasir').on('change', function() {

    let value = $(this).is(':checked') ? 1 : 0;

    updateStatusUI(value);

    fetch('controller/master/roleDeviceController.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          status_farmasi_kasir: value
        })
      })
      .then(res => res.json())
      .then(res => {
        if (res.status !== 'success') {
          Swal.fire('Error', res.message, 'error');
        }
      });

  });

  // ================= INIT =================
  $(document).ready(function() {
    loadRole();
  });
</script>
<script>
  // ================= LAYANAN BPJS =================
  (function() {
    const API = 'controller/master/layananBpjsController';
    const NAMA = { 1: 'Klinik rekanan BPJS', 0: 'Klinik umum saja' };
    let nilai = 1, sibuk = false;
    const esc = t => $('<i>').text(t).html();
    function tandai(v) {
      nilai = v;
      $('input[name="lb_pilih"]').prop('checked', false).filter(`[value="${v}"]`).prop('checked', true);
      $('.lb-opsi').removeClass('aktif').filter(`[data-lb="${v}"]`).addClass('aktif');
    }
    function status(html) { $('#lbStatus').html(html); }
    function minta(opsi) {
      return fetch(API, Object.assign({ cache: 'no-store' }, opsi || {})).then(r => r.text().then(t => {
        let j = null;
        try { j = JSON.parse(t); } catch (e) {}
        if (!j) throw new Error(`Respons server tidak valid (HTTP ${r.status})`);
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal');
        return j;
      }));
    }
    function info(j) {
      let s = `<i class="ti ti-info-circle me-1"></i>Tersimpan otomatis saat dipilih. Aktif sekarang: <b>${NAMA[nilai]}</b>`;
      if (j && nilai === 1 && !j.ada_pcare) s += '<br><span class="text-warning-emphasis"><i class="ti ti-alert-triangle me-1"></i>Kredensial PCare belum diisi — lengkapi di menu Integrasi BPJS.</span>';
      status(s);
    }
    minta().then(j => { tandai(+j.aktif); info(j); }).catch(e => status(`<span class="text-danger">Gagal memuat layanan BPJS: ${esc(e.message)}</span>`));

    $(document).on('change', 'input[name="lb_pilih"]', async function() {
      const baru = +this.value, lama = nilai;
      if (sibuk || baru === lama) return;
      if (baru === 0 && window.Swal) {
        const r = await Swal.fire({ icon: 'warning', title: 'Jadikan klinik umum?', html: 'Semua koneksi BPJS (PCare, Antrean Online, i-Care, cek peserta) dimatikan untuk klinik ini dan pasien baru didaftarkan sebagai pasien umum.<br><small class="text-muted">Data & kredensial BPJS tidak dihapus; bisa diaktifkan lagi kapan saja.</small>', showCancelButton: true, confirmButtonText: 'Ya, klinik umum', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) { tandai(lama); return; }
      }
      sibuk = true;
      tandai(baru);
      $('input[name="lb_pilih"]').prop('disabled', true);
      status('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…');
      const fd = new FormData();
      fd.append('aktif', baru);
      minta({ method: 'POST', body: fd })
        .then(() => minta()).then(j => { tandai(+j.aktif); info(j); if (window.Swal) Swal.fire({ icon: 'success', title: 'Tersimpan', text: NAMA[nilai] + '. Muat ulang halaman untuk memperbarui menu.', timer: 2200, showConfirmButton: false }); })
        .catch(e => { tandai(lama); status(`<span class="text-danger">Gagal menyimpan: ${esc(e.message)}</span>`); })
        .finally(() => { sibuk = false; $('input[name="lb_pilih"]').prop('disabled', false); });
    });
  })();
</script>
<script>
  // ================= MODEL CETAKAN =================
  (function() {
    const API = 'controller/master/modelCetakanController';
    const NAMA = { 1: 'Model 1 (Standar)', 2: 'Model 2 (Modern + TTE)' };
    let model = 1, sibuk = false;

    function tandai(m) {
      model = m;
      $('input[name="mc_model"]').prop('checked', false).filter(`[value="${m}"]`).prop('checked', true);
      $('.mc-opsi[data-model]').removeClass('aktif').filter(`[data-model="${m}"]`).addClass('aktif');
    }
    function status(html) { $('#mcStatus').html(html); }
    function jam() { return new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }); }

    // baca respons sebagai JSON; bila bukan JSON (error PHP / halaman login), tampilkan potongan isinya agar penyebab terlihat
    function minta(opsi) {
      return fetch(API, Object.assign({ cache: 'no-store' }, opsi || {})).then(r => r.text().then(t => {
        let j = null;
        try { j = JSON.parse(t); } catch (e) {}
        if (!j) throw new Error(`Respons server tidak valid (HTTP ${r.status}): ${t.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 200) || '(kosong)'}`);
        if (!r.ok || j.status !== 'success') throw new Error((j.message || 'Gagal') + ` (HTTP ${r.status})`);
        return j;
      }));
    }

    function muat() {
      return minta().then(j => {
        tandai(+j.model);
        status(`<i class="ti ti-info-circle me-1"></i>Tersimpan otomatis saat dipilih (tanpa tombol simpan). Aktif sekarang: <b>${NAMA[+j.model]}</b>`);
        return +j.model;
      });
    }

    muat().catch(e => status(`<span class="text-danger"><i class="ti ti-alert-triangle me-1"></i>Gagal memuat model cetakan: ${$('<i>').text(e.message).html()}</span>`));
    $('#mcTersedia').html('<i class="ti ti-circle-check text-success me-1"></i>Berlaku untuk semua cetakan RME, surat & bundle klaim: kop baru, tanda tangan petugas berupa QR TTE, kode verifikasi. SEP & struk tetap format standar.');

    // catatan: nama radio sengaja bukan "model_cetakan" — auto-bind profil faskes mengisi semua [name=<kolom setting_clinic>]
    $(document).on('change', 'input[name="mc_model"]', function() {
      const baru = +$(this).closest('.mc-opsi').data('model'), lama = model;
      if (sibuk || baru === lama) return;
      sibuk = true;
      tandai(baru);
      $('input[name="mc_model"]').prop('disabled', true);
      status('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan ' + NAMA[baru] + '…');
      const fd = new FormData();
      fd.append('model', baru);
      minta({ method: 'POST', body: fd })
        .then(() => muat()) // baca ulang dari database untuk memastikan benar-benar tersimpan
        .then(m => {
          if (m !== baru) throw new Error(`Server menjawab berhasil, tetapi database masih ${NAMA[m]}.`);
          status(`<span class="text-success"><i class="ti ti-circle-check me-1"></i>Berhasil disimpan pukul ${jam()}. Aktif sekarang: <b>${NAMA[m]}</b></span>`);
          Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: NAMA[m] + ' berhasil disimpan', showConfirmButton: false, timer: 2500 });
        })
        .catch(e => {
          tandai(lama);
          status(`<span class="text-danger"><i class="ti ti-alert-triangle me-1"></i>Gagal menyimpan pukul ${jam()}: ${$('<i>').text(e.message).html()}</span>`);
          Swal.fire('Gagal menyimpan model cetakan', e.message, 'error');
        })
        .finally(() => { sibuk = false; $('input[name="mc_model"]').prop('disabled', false); });
    });
  })();

  // ================= KERTAS STRUK THERMAL =================
  (function() {
    const API = 'controller/master/cetakThermalController';
    const $radio = $('input[name="ct_lebar"]');
    let lebar = null;

    function tandai(mm) {
      lebar = mm;
      $radio.prop('checked', false).filter(`[value="${mm}"]`).prop('checked', true);
      $('.mc-opsi[data-lebar]').removeClass('aktif').filter(`[data-lebar="${mm}"]`).addClass('aktif');
    }
    const status = (teks, kelas) => $('#ctStatus').attr('class', 'd-block mt-3 ' + (kelas || 'text-muted')).text(teks);

    function minta(opsi) {
      return fetch(API, Object.assign({ cache: 'no-store' }, opsi || {})).then(r => r.json().catch(() => null).then(j => {
        if (!r.ok || !j || j.status !== 'success') throw new Error((j && j.message) || `Respons server tidak valid (HTTP ${r.status})`);
        return +j.lebar;
      }));
    }

    minta().then(mm => {
      tandai(mm);
      $radio.prop('disabled', false);
      status(`Tersimpan otomatis saat dipilih. Aktif sekarang: ${mm} mm`);
    }).catch(e => status('Gagal memuat lebar kertas: ' + e.message, 'text-danger'));

    $radio.on('change', function() {
      const baru = +this.value, lama = lebar;
      if (baru === lama) return;
      tandai(baru);
      $radio.prop('disabled', true);
      status('Menyimpan…');
      const fd = new FormData();
      fd.append('lebar', baru);
      minta({ method: 'POST', body: fd }).then(mm => {
        tandai(mm);
        status(`Berhasil disimpan. Aktif sekarang: ${mm} mm`, 'text-success');
      }).catch(e => {
        tandai(lama);
        status('Gagal menyimpan: ' + e.message, 'text-danger');
        Swal.fire('Gagal menyimpan lebar kertas', e.message, 'error');
      }).finally(() => $radio.prop('disabled', false));
    });
  })();

  // ================= RACIKAN ANAK =================
  (function() {
    const API = 'controller/master/racikanAnakController';
    const $aktif = $('#raAktif');
    const status = (teks, kelas) => $('#raStatus').attr('class', 'd-block mt-2 ' + (kelas || 'text-muted')).text(teks);
    const minta = opsi => fetch(API, Object.assign({ cache: 'no-store' }, opsi || {})).then(r => r.json().catch(() => null).then(j => {
      if (!r.ok || !j || j.status !== 'success') throw new Error((j && j.message) || `Respons server tidak valid (HTTP ${r.status})`);
      return j.aktif;
    }));

    minta().then(aktif => {
      $aktif.prop({ checked: aktif, disabled: false });
      status(`Tersimpan otomatis saat diubah. Sekarang: ${aktif ? 'aktif' : 'nonaktif'}`);
    }).catch(e => status('Gagal memuat pengaturan: ' + e.message, 'text-danger'));

    $aktif.on('change', function() {
      const baru = this.checked;
      const fd = new FormData();
      fd.append('aktif', baru ? 1 : 0);
      $aktif.prop('disabled', true);
      status('Menyimpan…');
      minta({ method: 'POST', body: fd }).then(aktif => {
        $aktif.prop('checked', aktif);
        status(`Berhasil disimpan. Sekarang: ${aktif ? 'aktif' : 'nonaktif'}`, 'text-success');
      }).catch(e => {
        $aktif.prop('checked', !baru);
        status('Gagal menyimpan: ' + e.message, 'text-danger');
        Swal.fire('Gagal menyimpan', e.message, 'error');
      }).finally(() => $aktif.prop('disabled', false));
    });
  })();

  // ================= LOGO PEMDA =================
  (function() {
    const API = 'controller/master/logoPemdaController';

    function tampilkan(logo, tampil) {
      $('#previewPemda').toggleClass('d-none', !logo).attr('src', logo || '');
      $('#kosongPemda').toggleClass('d-none', !!logo);
      $('#hapusPemda').toggleClass('d-none', !logo);
      $('#tampilPemda').prop('checked', tampil == 1).prop('disabled', !logo);
      $('#ketPemda').text(!logo ? 'Unggah logo terlebih dahulu' : (tampil == 1 ? 'Logo Pemda tampil di kop' : 'Logo Pemda disembunyikan'));
    }

    function muat() {
      fetch(API).then(r => r.json()).then(j => {
        if (j.status === 'success') tampilkan(j.logo, j.tampil);
        else $('#ketPemda').text(j.message || 'Gagal memuat');
      });
    }

    function kirim(fd) {
      return fetch(API, { method: 'POST', body: fd }).then(r => r.json()).then(j => {
        if (j.status !== 'success') throw new Error(j.message || 'Gagal menyimpan');
        return j;
      });
    }

    $('#logoPemda').on('change', function() {
      if (!this.files[0]) return;
      const rd = new FileReader();
      rd.onload = e => { $('#previewPemda').removeClass('d-none').attr('src', e.target.result); $('#kosongPemda').addClass('d-none'); };
      rd.readAsDataURL(this.files[0]);
    });

    $('#uploadPemdaForm').on('submit', function(e) {
      e.preventDefault();
      if (!$('#logoPemda')[0].files[0]) return Swal.fire('Pilih logo', 'Pilih berkas logo Pemda terlebih dahulu.', 'info');
      const fd = new FormData(this);
      fd.append('aksi', 'upload');
      kirim(fd).then(() => { Swal.fire('Berhasil', 'Logo Pemda diperbarui.', 'success'); $('#logoPemda').val(''); muat(); })
        .catch(err => { Swal.fire('Gagal', err.message, 'error'); muat(); });
    });

    $('#tampilPemda').on('change', function() {
      const fd = new FormData();
      fd.append('aksi', 'tampil');
      fd.append('tampil', this.checked ? '1' : '0');
      kirim(fd).then(muat).catch(err => { Swal.fire('Gagal', err.message, 'error'); muat(); });
    });

    $('#hapusPemda').on('click', function() {
      Swal.fire({ icon: 'warning', title: 'Hapus logo Pemda?', text: 'Kop formulir cetak akan tampil tanpa logo Pemda.', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' })
        .then(r => {
          if (!r.isConfirmed) return;
          const fd = new FormData();
          fd.append('aksi', 'hapus');
          kirim(fd).then(muat).catch(err => Swal.fire('Gagal', err.message, 'error'));
        });
    });

    $(muat);
  })();
</script>

</html>