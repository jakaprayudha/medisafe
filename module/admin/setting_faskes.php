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