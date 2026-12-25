<?php
$title = 'Data Faskes';
require '../../controller/view.php';
?>
<!doctype html>
<html lang="en">

<head>
  <base href="../../">
  <?php
  require '../../assets/template/head.php';
  ?>
</head>

<body>
  <!--  Body Wrapper -->
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <!-- Sidebar Start -->
    <?php
    require '../admin/sidebar.php';
    ?>
    <!--  Sidebar End -->
    <!--  Main wrapper -->
    <div class="body-wrapper">
      <!--  Header Start -->
      <?php
      require '../admin/navbar-master.php';
      ?>
      <!--  Header End -->
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <div class="row">
            <div class="col-lg-12 d-flex align-items-stretch">
              <div class="card w-100">
                <div class="card-body p-4">
                  <div class="d-flex justify-content-between align-items-center mb-4">
                    <h5 class="card-title fw-semibold">Data Master Faskes</h5>
                    <!-- Grup tombol di sisi kanan -->
                    <div class="d-flex ms-auto gap-2">
                      <button class="btn btn-primary" id="btnTambah"><i class="fas fa-plus"></i> Tambah</button>
                    </div>
                  </div>

                  <!-- 🔹 Kartu Statistik Faskes -->
                  <div class="row g-3 mb-4" id="faskesStats">
                    <div class="col-xl-3 col-sm-6">
                      <div class="card border shadow-none h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                          <div>
                            <span class="text-muted text-uppercase fs-2 fw-semibold">Total Faskes</span>
                            <h3 class="fw-bold my-1 text-primary" id="statTotalFaskes">0</h3>
                            <span class="fs-2 text-muted">Faskes terdaftar</span>
                          </div>
                          <iconify-icon icon="solar:hospital-bold-duotone" class="fs-8 text-primary"></iconify-icon>
                        </div>
                      </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                      <div class="card border shadow-none h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                          <div>
                            <span class="text-muted text-uppercase fs-2 fw-semibold">Total Biaya Penerimaan</span>
                            <h4 class="fw-bold my-1 text-success" id="statTotalBiaya">Rp 0</h4>
                            <span class="fs-2 text-muted">Akumulasi nilai kontrak</span>
                          </div>
                          <iconify-icon icon="solar:wallet-money-bold-duotone" class="fs-8 text-success"></iconify-icon>
                        </div>
                      </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                      <div class="card border shadow-none h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                          <div>
                            <span class="text-muted text-uppercase fs-2 fw-semibold">Belum Kontrak</span>
                            <h3 class="fw-bold my-1 text-secondary" id="statBelumKontrak">0</h3>
                            <span class="fs-2 text-muted">Belum memiliki kontrak</span>
                          </div>
                          <iconify-icon icon="solar:document-add-bold-duotone" class="fs-8 text-secondary"></iconify-icon>
                        </div>
                      </div>
                    </div>
                    <div class="col-xl-3 col-sm-6">
                      <div class="card border shadow-none h-100 mb-0">
                        <div class="card-body p-3 d-flex align-items-center justify-content-between">
                          <div>
                            <span class="text-muted text-uppercase fs-2 fw-semibold">Kontrak Akan Habis</span>
                            <h3 class="fw-bold my-1 text-danger" id="statAkanHabis">0</h3>
                            <span class="fs-2 text-muted">Berakhir dalam 30 hari</span>
                          </div>
                          <iconify-icon icon="solar:alarm-bold-duotone" class="fs-8 text-danger"></iconify-icon>
                        </div>
                      </div>
                    </div>
                  </div>

                  <div class="table-responsive" data-simplebar>
                    <table class="table text-nowrap align-middle table-custom mb-0" id="periodeTable">
                      <thead>
                        <tr>
                          <th>ID</th>
                          <th class="text-dark fw-normal col-1">Nomor PKS</th>
                          <th class="text-dark fw-normal col-1">Kode Faskes</th>
                          <th scope="col" class="text-dark fw-normal">Nama Faskes (Klinik)</th>
                          <th class="text-dark fw-normal">Admin</th>
                          <th class="text-dark fw-normal">Mulai</th>
                          <th class="text-dark fw-normal">Berakhir</th>
                          <th class="text-dark fw-normal">Biaya</th>
                          <th scope="col" class="text-dark fw-normal text-center" title="Klinik rekanan BPJS (aktif) atau klinik umum saja (nonaktif)">Layanan BPJS</th>
                          <th scope="col" class="text-dark fw-normal text-center" title="Klinik Pratama (default) atau Klinik Utama — Klinik Utama menampilkan RME Anestesi &amp; Operasi">Jenis Klinik</th>
                          <th scope="col" class="text-dark fw-normal text-center" title="Lini produk: Klinik (menu lengkap) atau Praktik Mandiri Dokter (menu ringkas)">Produk</th>
                          <th scope="col" class="text-dark fw-normal text-center col-1">Status</th>
                          <th scope="col" class="text-dark fw-normal text-center col-1">Actions</th>
                        </tr>
                      </thead>
                      <tbody></tbody>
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



  <?php
  require '../admin/library.php';
  ?>
</body>
<div class="modal fade" id="programModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="programForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" id="id">
        <div class="row">
          <div class="col-12">
            <div class="mb-3">
              <label class="form-label required d-block">Produk</label>
              <div class="btn-group w-100" role="group">
                <input type="radio" class="btn-check" name="lini_produk" id="lpKlinik" value="klinik" checked>
                <label class="btn btn-outline-primary" for="lpKlinik"><i class="fas fa-clinic-medical"></i> Klinik</label>
                <input type="radio" class="btn-check" name="lini_produk" id="lpPraktik" value="praktik">
                <label class="btn btn-outline-primary" for="lpPraktik"><i class="fas fa-user-md"></i> Praktik Mandiri</label>
                <input type="radio" class="btn-check" name="lini_produk" id="lpGigi" value="gigi">
                <label class="btn btn-outline-primary" for="lpGigi"><i class="fas fa-tooth"></i> Klinik Gigi</label>
                <input type="radio" class="btn-check" name="lini_produk" id="lpPkm" value="puskesmas">
                <label class="btn btn-outline-primary" for="lpPkm"><i class="fas fa-hospital"></i> Puskesmas</label>
                <input type="radio" class="btn-check" name="lini_produk" id="lpEst" value="kecantikan">
                <label class="btn btn-outline-primary" for="lpEst"><i class="fas fa-spa"></i> Kecantikan</label>
                <input type="radio" class="btn-check" name="lini_produk" id="lpVet" value="hewan">
                <label class="btn btn-outline-primary" for="lpVet"><i class="fas fa-paw"></i> Klinik Hewan</label>
              </div>
              <small class="text-muted d-block mt-1" id="lpKet">Menu admin lengkap. Poli, dokter &amp; user diatur sendiri oleh admin klinik.</small>
            </div>
            <div class="mb-3">
              <label class="form-label required" id="lblNamaFaskes">Nama Klinik (Faskes)</label>
              <input type="text" id="clinic_name" name="clinic_name" class="form-control" required>
            </div>
            <div id="praktikFields" class="border rounded p-3 mb-3 bg-light d-none">
              <div class="fw-semibold mb-2"><i class="fas fa-user-md text-primary"></i> Dokter &amp; akun login</div>
              <div class="mb-2">
                <label class="form-label required">Nama Dokter</label>
                <input type="text" name="nama_dokter" class="form-control pk-wajib" maxlength="100" placeholder="dr. Nama Dokter">
              </div>
              <div class="mb-2">
                <label class="form-label">No. HP Dokter</label>
                <input type="text" name="hp_dokter" class="form-control" maxlength="20">
              </div>
              <div class="row g-2 mb-2">
                <div class="col-6">
                  <label class="form-label">Jam Praktik Mulai</label>
                  <input type="time" name="jam_mulai" class="form-control" value="08:00">
                </div>
                <div class="col-6">
                  <label class="form-label">Jam Praktik Selesai</label>
                  <input type="time" name="jam_selesai" class="form-control" value="21:00">
                </div>
              </div>
              <div class="mb-2">
                <label class="form-label required">Username Login</label>
                <input type="text" name="username" class="form-control pk-wajib" maxlength="50" autocomplete="off">
              </div>
              <div class="mb-1">
                <label class="form-label required">Password</label>
                <input type="password" name="password" class="form-control pk-wajib" autocomplete="new-password">
              </div>
              <small class="text-muted">Otomatis dibuat: Poli Umum, data dokter, jadwal praktik setiap hari, dan akun login dokter (menu ringkas).</small>
            </div>
            <div class="mb-1">
              <label class="form-label required d-block">Jenis Klinik</label>
              <div class="form-check">
                <input class="form-check-input" type="radio" name="layanan_bpjs" id="lbBaru1" value="1" required>
                <label class="form-check-label" for="lbBaru1"><b>Klinik rekanan BPJS</b> <small class="text-muted d-block">Melayani pasien BPJS &amp; umum (PCare, Antrean Online, i-Care).</small></label>
              </div>
              <div class="form-check mt-1">
                <input class="form-check-input" type="radio" name="layanan_bpjs" id="lbBaru0" value="0" required>
                <label class="form-check-label" for="lbBaru0"><b>Klinik umum saja</b> <small class="text-muted d-block">Tanpa koneksi BPJS. Bisa diubah nanti lewat kolom Layanan BPJS.</small></label>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1">
  <div class="modal-dialog">
    <form id="userForm" class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">Tambah Admin Klinik</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body">
        <input type="hidden" id="id_customer_user" name="id_customer">

        <div class="mb-3">
          <label>Nama</label>
          <input type="text" name="nama" class="form-control" required>
        </div>

        <div class="mb-3">
          <label>Username</label>
          <input type="text" name="username" class="form-control" required>
        </div>

        <div class="mb-3">
          <label>Password</label>
          <input type="password" name="password" class="form-control" required>
        </div>
      </div>

      <div class="modal-footer">
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>

<script>
  const apiUrl = 'controller/master/faskesController';
  let LB = {}, LB_SIAP = false; // id_customer -> layanan_bpjs (1 rekanan BPJS, 0 klinik umum)
  let JK = {}, JK_SIAP = false; // id_customer -> jenis_klinik ('pratama' | 'utama')
  let LP = {}, LP_SIAP = false; // id_customer -> lini_produk ('klinik' | 'praktik')

  // 🔹 Tanggal kontrak kosong tersimpan sebagai 1970-01-01/0000-00-00 oleh proses lama → tampilkan '-'
  function cleanContractDate(value) {
    if (!value) return '-';
    const v = String(value).trim();
    if (v === '0000-00-00' || v === '1970-01-01' || v === '' || v.toLowerCase() === 'null') return '-';
    return v;
  }

  // 🔹 Hitung statistik faskes dari data tabel
  function updateFaskesStats(data) {
    if (!Array.isArray(data)) return;

    const today = new Date();
    today.setHours(0, 0, 0, 0);
    const batasHabis = new Date(today);
    batasHabis.setDate(batasHabis.getDate() + 30);

    let totalBiaya = 0;
    let belumKontrak = 0;
    let akanHabis = 0;

    data.forEach(function(row) {
      totalBiaya += parseFloat(row.contract_amount) || 0;

      const punyaKontrak = (row.contract_number && String(row.contract_number).trim() !== '') ||
        (row.contract_start && String(row.contract_start).trim() !== '') ||
        (row.contract_end && String(row.contract_end).trim() !== '');

      if (!punyaKontrak) {
        belumKontrak++;
        return;
      }

      if (row.contract_end) {
        const end = new Date(row.contract_end + 'T00:00:00');
        if (!isNaN(end.getTime()) && end >= today && end <= batasHabis) {
          akanHabis++;
        }
      }
    });

    $('#statTotalFaskes').text(data.length.toLocaleString('id-ID'));
    $('#statTotalBiaya').text('Rp ' + totalBiaya.toLocaleString('id-ID'));
    $('#statBelumKontrak').text(belumKontrak.toLocaleString('id-ID'));
    $('#statAkanHabis').text(akanHabis.toLocaleString('id-ID'));
  }

  $(document).ready(function() {
    var table = $('#periodeTable').DataTable({
      processing: true,
      serverSide: false, // 🔹 ubah jadi false
      scrollX: true,
      ajax: {
        url: apiUrl,
        type: "GET",
        dataSrc: function(json) {
          updateFaskesStats(json.data || []);
          return json.data.map(function(row) {
            return {
              "actions": `
                      <div class="text-end">
								<div class="btn-group btn-group-sm" role="group">
                	<a class="btn btn-info" href="module/administrator/master-faskes-detail?no=${encodeURIComponent(row.id)}">
											<i class="fas fa-info-circle"></i>
									</a>
									<a class="btn btn-primary user-btn" href="javascript:;" data-id="${row.id_customer}">
											<i class="fas fa-user"></i>
									</a>
									<a class="btn btn-danger delete-btn" href="javascript:;" data-id="${row.id}">
											<i class="fas fa-trash"></i>
									</a>
								</div>
							</div>
                    `,
              "id": row.id_customer,
              "pks": row.contract_number,
              "code": row.kode_ppk || row.faskes_code || '-',
              "name": row.clinic_name,
              "pic": row.fullname ? `${row.fullname}` : '-',
              "start": cleanContractDate(row.contract_start),
              "end": cleanContractDate(row.contract_end),
              "amount": row.contract_amount,
              "bpjs": row.id_customer,
              "jenis": row.id_customer,
              "produk": row.id_customer,
              "status": `
                <label class="switch">
                  <input type="checkbox" class="toggle-status" 
                    data-id="${row.id}" 
                    ${row.status == '1' ? 'checked' : ''}>
                  <span class="slider round"></span>
                </label>
                `
            };
          });
        }
      },
      columns: [{
          data: "id"
        },
        {
          data: "pks"
        },
        {
          data: "code"
        },
        {
          data: "name"
        },
        {
          data: "pic"
        },
        {
          data: "start"
        },
        {
          data: "end"
        },
        {
          data: "amount",
          render: $.fn.dataTable.render.number('.', ',', 0, 'Rp ')
        }, {
          data: "bpjs",
          className: "text-center",
          orderable: false,
          render: function(idc) {
            if (!LB_SIAP) return '<span class="spinner-border spinner-border-sm text-muted"></span>';
            if (!(String(idc) in LB)) return '<span class="text-muted small" title="Profil faskes (setting klinik) belum dibuat">-</span>';
            const on = LB[String(idc)] === 1;
            return `<label class="switch" title="${on ? 'Klinik rekanan BPJS' : 'Klinik umum saja'}">
                  <input type="checkbox" class="toggle-bpjs" data-idc="${idc}" ${on ? 'checked' : ''}>
                  <span class="slider round"></span>
                </label><div class="small ${on ? 'text-success' : 'text-muted'}">${on ? 'BPJS' : 'Umum'}</div>`;
          }
        }, {
          data: "jenis",
          className: "text-center",
          orderable: false,
          render: function(idc) {
            if (!JK_SIAP) return '<span class="spinner-border spinner-border-sm text-muted"></span>';
            if (!(String(idc) in JK)) return '<span class="text-muted small" title="Profil faskes (setting klinik) belum dibuat">-</span>';
            const utama = JK[String(idc)] === 'utama';
            return `<select class="form-select form-select-sm pilih-jenis-klinik" data-idc="${idc}" style="min-width:112px" title="${utama ? 'RME Anestesi & Operasi aktif' : 'RME Anestesi & Operasi disembunyikan'}">
                  <option value="pratama"${utama ? '' : ' selected'}>Pratama</option>
                  <option value="utama"${utama ? ' selected' : ''}>Utama</option>
                </select><div class="small ${utama ? 'text-primary' : 'text-muted'}">${utama ? '+ Anestesi & Operasi' : 'Pelayanan dasar'}</div>`;
          }
        }, {
          data: "produk",
          className: "text-center",
          orderable: false,
          render: function(idc) {
            if (!LP_SIAP) return '<span class="spinner-border spinner-border-sm text-muted"></span>';
            if (!(String(idc) in LP)) return '<span class="text-muted small">-</span>';
            const lini = LP[String(idc)] || 'klinik';
            const ket = { klinik: ['text-muted', 'Menu lengkap'], praktik: ['text-primary', 'Menu ringkas'], gigi: ['text-info', 'RME Gigi'], puskesmas: ['text-warning', 'LB1 & jejaring'], kecantikan: ['text-danger', 'RME Estetika & paket'], hewan: ['text-success', 'RME Hewan & penitipan'] }[lini] || ['text-muted', ''];
            return `<select class="form-select form-select-sm pilih-lini" data-idc="${idc}" style="min-width:150px">
                  <option value="klinik"${lini === 'klinik' ? ' selected' : ''}>Klinik</option>
                  <option value="praktik"${lini === 'praktik' ? ' selected' : ''}>Praktik Mandiri</option>
                  <option value="gigi"${lini === 'gigi' ? ' selected' : ''}>Klinik Gigi</option>
                  <option value="puskesmas"${lini === 'puskesmas' ? ' selected' : ''}>Puskesmas</option>
                  <option value="kecantikan"${lini === 'kecantikan' ? ' selected' : ''}>Klinik Kecantikan</option>
                  <option value="hewan"${lini === 'hewan' ? ' selected' : ''}>Klinik Hewan</option>
                </select><div class="small ${ket[0]}">${ket[1]}</div>`;
          }
        }, {
          data: "status"
        },
        {
          data: "actions",
          orderable: false,
          searchable: false
        },
      ],
      footerCallback: function(row, data, start, end, display) {
        var api = this.api();

        // Hitung total bobot
        let total = api
          .column(3, {
            page: 'current'
          })
          .data()
          .reduce((a, b) => {
            return (parseFloat(a) || 0) + (parseFloat(b) || 0);
          }, 0);

        // Tampilkan di footer
        $(api.column(3).footer()).html(total.toFixed(2) + " %");
      }
    });

    $('#customSearch').on('keyup', function() {
      table.search(this.value).draw();
    });

    // 🔹 Tambah
    $('#btnTambah').on('click', function() {
      $('#programForm')[0].reset(); // ✅ pakai programForm, bukan addForm
      $('#id').val('');
      aturLini();
      $('#programModal .modal-title').text('Tambah Data');
      $('#programModal').modal('show');
    });

    // 🔹 Submit (Tambah / Update)
    $('#programForm').on('submit', function(e) {
      e.preventDefault();
      let formData = new URLSearchParams(new FormData(this));
      let id = $('#id').val();

      fetch(apiUrl + (id ? `?id=${id}` : ''), {
          method: id ? 'PUT' : 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: formData
        })
        .then(res => {
          if (!res.ok) {
            throw new Error('HTTP ' + res.status);
          }
          return res.json();
        })
        .then(data => {
          if (data.status === 'success') {
            if (data.praktik) {
              Swal.fire({ icon: 'success', title: 'Praktik siap dipakai', html: `Login dengan username <b>${$('<i>').text(data.praktik.username).html()}</b>.<br><small class="text-muted">Jadwal praktik: ${$('<i>').text(data.praktik.jadwal).html()}</small>` });
            } else {
              Swal.fire('Berhasil!', data.message, 'success');
            }
            $('#programModal').modal('hide');
            table.ajax.reload(null, false);
            muatLB(); // perbarui kolom Layanan BPJS untuk faskes baru
            muatJK();
            muatLP();
          } else {
            Swal.fire('Gagal!', data.message || 'Data gagal disimpan.', 'error');
          }
        })
        .catch(err => {
          console.error('Simpan faskes gagal:', err);
          Swal.fire('Gagal!', 'Tidak dapat terhubung ke server atau respons tidak valid. Silakan coba lagi.', 'error');
        });
    });
    // 🔹 Edit
    $(document).on('click', '.edit-btn', function() {
      let id = $(this).data('id');
      fetch(apiUrl + `?id=${id}`)
        .then(res => res.json())
        .then(resp => {
          if (resp.status === 'success') {
            let d = resp.data;

            // isi otomatis berdasarkan name field
            for (let key in d) {
              $(`[name="${key}"]`).val(d[key]);
            }

            $('#programModal .modal-title').text('Edit Data');
            $('#programModal').modal('show');
          }
        });
    });

    // 🔹 Delete
    $(document).on('click', '.delete-btn', function() {
      let id = $(this).data('id');
      Swal.fire({
        title: 'Hapus Data?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Hapus',
        cancelButtonText: 'Batal'
      }).then((result) => {
        if (result.isConfirmed) {
          fetch(apiUrl + `?id=${id}`, {
              method: 'DELETE'
            })
            .then(res => res.json())
            .then(data => {
              if (data.status === 'success') {
                Swal.fire('Berhasil!', 'Data dihapus.', 'success');
                table.ajax.reload(null, false);
              }
            });
        }
      });
    });

    // ===== Saklar layanan BPJS per faskes (controller/master/layananBpjsController) =====
    const LB_API = 'controller/master/layananBpjsController';
    function muatLB() {
      return $.getJSON(LB_API, { semua: 1 }).done(j => { LB = (j && j.data) || {}; LB_SIAP = true; table.rows().invalidate().draw(false); });
    }
    muatLB();
    $(document).on('change', '.toggle-bpjs', async function() {
      const el = this, idc = $(el).data('idc'), aktif = el.checked ? 1 : 0;
      if (!aktif) {
        const r = await Swal.fire({ icon: 'warning', title: 'Jadikan klinik umum?', html: 'Semua koneksi BPJS (PCare, Antrean Online, i-Care, cek peserta) dimatikan untuk faskes ini.<br><small class="text-muted">Data & kredensial BPJS tidak dihapus.</small>', showCancelButton: true, confirmButtonText: 'Ya, klinik umum', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) { el.checked = true; return; }
      }
      el.disabled = true;
      $.post(LB_API, { id_customer: idc, aktif: aktif }, null, 'json')
        .done(j => { LB[String(idc)] = +j.aktif; Swal.fire({ icon: 'success', title: 'Tersimpan', text: j.aktif ? 'Klinik rekanan BPJS' : 'Klinik umum saja', timer: 1500, showConfirmButton: false }); })
        .fail(x => { el.checked = !el.checked; Swal.fire('Gagal', (x.responseJSON && x.responseJSON.message) || 'Gagal menyimpan layanan BPJS', 'error'); })
        .always(() => { el.disabled = false; table.rows().invalidate().draw(false); });
    });

    // Jenis klinik: Pratama (default) / Utama (RME Anestesi & Operasi tampil) — utility/jenisKlinik.php
    const JK_API = 'controller/master/jenisKlinikController';
    function muatJK() {
      return $.getJSON(JK_API, { semua: 1 }).done(j => { JK = (j && j.data) || {}; JK_SIAP = true; table.rows().invalidate().draw(false); });
    }
    muatJK();
    $(document).on('change', '.pilih-jenis-klinik', async function() {
      const el = this, idc = $(el).data('idc'), jenis = el.value, lama = JK[String(idc)] || 'pratama';
      const r = await Swal.fire({
        icon: 'question',
        title: jenis === 'utama' ? 'Jadikan Klinik Utama?' : 'Jadikan Klinik Pratama?',
        html: jenis === 'utama'
          ? 'Menu <b>RME Anestesi</b> dan <b>RME Operasi</b> akan tampil di klinik ini.'
          : 'Menu <b>RME Anestesi</b> dan <b>RME Operasi</b> akan disembunyikan.<br><small class="text-muted">Rekam yang sudah ada tidak dihapus dan tetap ikut cetak / Bundle Klaim.</small>',
        showCancelButton: true, confirmButtonText: 'Ya, ubah', cancelButtonText: 'Batal'
      });
      if (!r.isConfirmed) { el.value = lama; return; }
      el.disabled = true;
      $.post(JK_API, { id_customer: idc, jenis: jenis }, null, 'json')
        .done(j => { JK[String(idc)] = j.jenis; Swal.fire({ icon: 'success', title: 'Tersimpan', text: j.jenis === 'utama' ? 'Klinik Utama' : 'Klinik Pratama', timer: 1500, showConfirmButton: false }); })
        .fail(x => { el.value = lama; Swal.fire('Gagal', (x.responseJSON && x.responseJSON.message) || 'Gagal menyimpan jenis klinik', 'error'); })
        .always(() => { el.disabled = false; table.rows().invalidate().draw(false); });
    });

    // Lini produk: Klinik (menu lengkap) / Praktik Mandiri Dokter (menu ringkas) — utility/liniProduk.php
    const LP_API = 'controller/master/liniProdukController';
    function muatLP() {
      return $.getJSON(LP_API).done(j => { LP = (j && j.data) || {}; LP_SIAP = true; table.rows().invalidate().draw(false); });
    }
    muatLP();
    function aturLini() {
      const pr = $('#lpPraktik').is(':checked'), gg = $('#lpGigi').is(':checked'), pk = $('#lpPkm').is(':checked'), es = $('#lpEst').is(':checked'), vt = $('#lpVet').is(':checked');
      $('#praktikFields').toggleClass('d-none', !pr);
      $('#praktikFields .pk-wajib').prop('required', pr);
      $('#lblNamaFaskes').text(pr ? 'Nama Praktik' : gg ? 'Nama Klinik Gigi' : pk ? 'Nama Puskesmas' : es ? 'Nama Klinik Kecantikan' : vt ? 'Nama Klinik Hewan' : 'Nama Klinik (Faskes)');
      $('#clinic_name').attr('placeholder', pr ? 'mis. Praktik dr. Nama Dokter' : gg ? 'mis. Klinik Gigi Senyum' : pk ? 'mis. UPT Puskesmas Sukamaju' : es ? 'mis. Klinik Kecantikan Ayu' : vt ? 'mis. Klinik Hewan Sahabat Satwa' : '');
      $('#lpKet').html(pr ? 'Satu akun untuk dokter, menu ringkas. Poli, dokter, jadwal &amp; akun login langsung dibuat.'
        : gg ? 'Menu admin lengkap dengan <b>RME Gigi</b> (odontogram kumulatif, DMF-T, rencana perawatan). Poli Gigi langsung dibuat.'
        : pk ? 'Menu admin lengkap + <b>Laporan LB1</b> &amp; <b>Unit Jejaring</b> (Pustu, Posyandu), RME Gigi untuk poli gigi. Poli Umum, Gigi &amp; KIA langsung dibuat.'
        : es ? 'Menu admin lengkap + <b>RME Estetika</b> (foto before–after), <b>paket treatment per sesi</b> &amp; rekap terapis. Poli Estetika langsung dibuat.'
        : vt ? 'Menu admin lengkap + <b>RME Hewan</b>, data <b>pemilik &amp; hewan</b>, pengingat vaksin, kandang &amp; penitipan. Poli Hewan langsung dibuat.'
        : 'Menu admin lengkap. Poli, dokter &amp; user diatur sendiri oleh admin klinik.');
    }
    $(document).on('change', 'input[name="lini_produk"]', aturLini);
    $(document).on('change', '.pilih-lini', async function() {
      const el = this, idc = $(el).data('idc'), lini = el.value, lama = LP[String(idc)] || 'klinik';
      const r = await Swal.fire({
        icon: 'question',
        title: { praktik: 'Jadikan Praktik Mandiri?', gigi: 'Jadikan Klinik Gigi?', puskesmas: 'Jadikan Puskesmas?', kecantikan: 'Jadikan Klinik Kecantikan?', hewan: 'Jadikan Klinik Hewan?' }[lini] || 'Jadikan Klinik?',
        html: ({ praktik: 'Admin faskes ini akan memakai <b>menu ringkas praktik mandiri</b>.',
          gigi: 'Menu RME poliklinik faskes ini memakai <b>RME Gigi</b> (odontogram, DMF-T, rencana perawatan); menu USG, persalinan, imunisasi &amp; Dinkes balita disembunyikan.',
          puskesmas: 'Admin faskes ini mendapat menu <b>Puskesmas</b> (Laporan LB1, Unit Jejaring); odontogram lama diganti <b>RME Gigi</b>.',
          kecantikan: 'Admin faskes ini mendapat menu <b>Klinik Kecantikan</b> (paket treatment, rekap terapis); RME poliklinik memakai <b>RME Estetika</b>, menu kebidanan/anak/gigi disembunyikan.',
          hewan: 'Admin faskes ini mendapat menu <b>Klinik Hewan</b> (pemilik &amp; hewan, pengingat vaksin, kandang &amp; penitipan); RME poliklinik memakai <b>RME Hewan</b>. Pasien lama tetap tercatat sebagai pasien manusia.' }[lini]
          || 'Admin faskes ini akan memakai <b>menu klinik lengkap</b>.') + (['gigi', 'puskesmas'].includes(lama) && !['gigi', 'puskesmas'].includes(lini) ? '<br><small class="text-warning">RME Gigi disembunyikan; datanya tidak dihapus.</small>' : '')
          + '<br><small class="text-muted">Tidak ada data yang dibuat atau dihapus.</small>',
        showCancelButton: true, confirmButtonText: 'Ya, ubah', cancelButtonText: 'Batal'
      });
      if (!r.isConfirmed) { el.value = lama; return; }
      el.disabled = true;
      $.post(LP_API, { id_customer: idc, lini: lini }, null, 'json')
        .done(j => { LP[String(idc)] = j.lini; Swal.fire({ icon: 'success', title: 'Tersimpan', text: { praktik: 'Praktik Mandiri Dokter', gigi: 'Klinik Gigi', puskesmas: 'Puskesmas', kecantikan: 'Klinik Kecantikan', hewan: 'Klinik Hewan' }[j.lini] || 'Klinik', timer: 1500, showConfirmButton: false }); })
        .fail(x => { el.value = lama; Swal.fire('Gagal', (x.responseJSON && x.responseJSON.message) || 'Gagal menyimpan lini produk', 'error'); })
        .always(() => { el.disabled = false; table.rows().invalidate().draw(false); });
    });

    $(document).on('change', '.toggle-status', function() {
      let id = $(this).data('id');
      let status = $(this).is(':checked') ? 1 : 0;

      fetch(apiUrl + '?toggle_status=1', {
          method: 'PUT',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: `id=${id}&faskes_status=${status}`
        })
        .then(res => res.json())
        .then(res => {
          if (res.status !== 'success') {
            Swal.fire('Gagal!', res.message, 'error');
          }
        });
    });

    $(document).on('click', '.user-btn', function() {

      let id = $(this).data('id');

      $('#id_customer_user').val(id);
      $('#userForm')[0].reset();

      // 🔥 ambil user existing
      fetch(`controller/master/getUserByCustomer.php?id_customer=${id}`)
        .then(res => res.json())
        .then(res => {

          if (res.status === 'success') {

            let u = res.data;

            // isi form
            $('[name="nama"]').val(u.fullname);
            $('[name="username"]').val(u.username);

            // password kosongkan (security)
            $('[name="password"]').val('');

            $('#userModal .modal-title').text('Edit Admin Klinik');

          } else {
            $('#userModal .modal-title').text('Tambah Admin Klinik');
          }

          $('#userModal').modal('show');
        });

    });

    $('#userForm').on('submit', function(e) {
      e.preventDefault();

      let formData = new URLSearchParams(new FormData(this));

      fetch('controller/master/userAdminController.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
          },
          body: formData
        })
        .then(res => res.json())
        .then(res => {
          if (res.status === 'success') {
            Swal.fire('Berhasil!', res.message, 'success');
            $('#userModal').modal('hide');
          } else {
            Swal.fire('Gagal!', res.message, 'error');
          }
        });
    });
  });
</script>

</html>