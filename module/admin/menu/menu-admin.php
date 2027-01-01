<nav class="sidebar-nav scroll-sidebar" data-simplebar="">
   <ul id="sidebarnav">
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Home</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link" href="module/admin/" aria-expanded="false">
            <iconify-icon icon="solar:widget-add-line-duotone"></iconify-icon>
            <span class="hide-menu">Dashboard</span>
         </a>
      </li>

      <!-- MASTER DATA -->
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:database-bold"></iconify-icon>
            <span class="hide-menu">Master Data</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>

         <ul class="collapse-menu">
            <li><a href="module/admin/poli">Poliklinik</a></li>
            <li><a href="module/admin/display">Display</a></li>
            <li><a href="module/admin/provider">Jenis Bayar</a></li>
            <?php if (lpMenu('ranap')): ?><li><a href="module/admin/room">Kamar Rawat Inap</a></li><?php endif; ?>
            <li><a href="module/admin/doctor">Dokter</a></li>
            <?php if (!($layananBpjs ?? true)): ?><li><a href="module/admin/jadwal_dokter">Jadwal Dokter</a></li><?php endif; ?>
            <li><a href="module/admin/nurse">Tenaga Kesehatan</a></li>
            <?php if (lpMenu('pasien_umum')): ?><li><a href="module/admin/patient">Pasien</a></li><?php endif; ?>
            <li><a href="module/admin/pharmacy">Farmasi</a></li>
            <li><a href="module/admin/tarif">Tarif</a></li>
            <li><a href="module/admin/user">User</a></li>
         </ul>
      </li>

      <!-- HRD -->
      <?php $hrdAktif = str_starts_with(basename($_SERVER['PHP_SELF'] ?? ''), 'hrd_'); ?>
      <li class="sidebar-item has-sub <?= $hrdAktif ? 'open' : '' ?>">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>
            <span class="hide-menu">HRD</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>

         <ul class="collapse-menu">
            <li><a href="module/admin/hrd_dashboard">Dashboard HRD</a></li>
            <li><a href="module/admin/hrd_pegawai">Data Pegawai</a></li>
            <li><a href="module/admin/hrd_jadwal">Jadwal Shift</a></li>
            <li><a href="module/admin/hrd_absensi">Absensi</a></li>
            <li><a href="module/admin/hrd_cuti">Cuti &amp; Izin</a></li>
            <li><a href="module/admin/hrd_pengajuan">Koreksi &amp; Lembur</a></li>
            <li><a href="module/admin/hrd_gaji">Penggajian</a></li>
            <li><a href="module/admin/hrd_laporan">Laporan HRD</a></li>
            <li><a href="module/admin/hrd_saya">Absensi &amp; Cuti Saya</a></li>
         </ul>
      </li>

      <!-- PENGATURAN -->
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:settings-bold"></iconify-icon>
            <span class="hide-menu">Pengaturan</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>

         <ul class="collapse-menu">
            <?php if ($layananBpjs ?? true): ?><li><a href="module/admin/setting_bpjs">Integrasi BPJS</a></li>
            <li><a href="module/admin/bpjs_status">Status Koneksi BPJS</a></li><?php endif; ?>
            <?php if (lpMenu('satusehat')): ?><li><a href="module/admin/setting_satusehat">Integrasi Satu Sehat</a></li><?php endif; ?>
            <li><a href="module/admin/setting_faskes">Faskes</a></li>
            <li><a href="module/admin/setting_margin">Margin Farmasi</a></li>
            <li><a href="module/admin/setting_surat">Penomoran Surat</a></li>
            <li><a href="module/admin/setting_display">Display</a></li>
            <li><a href="module/admin/setting_sidik_jari">Sidik Jari</a></li>
            <li><a href="module/admin/tagihan_langganan">Tagihan Langganan</a></li>
         </ul>
      </li>

      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:folder-bold"></iconify-icon>
            <span class="hide-menu">Laporan</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>

         <ul class="collapse-menu">
            <li><a href="module/admin/rpt_appointment">Appointment</a></li>
            <li><a href="module/admin/rpt_kunjungan_detail">Detail Kunjungan</a></li>
            <?php if (lpMenu('icd')): ?><li><a href="module/admin/rpt_diagnosis">Diagnosis ICD-10</a></li><?php endif; ?>
            <?php if (lpMenu('ranap')): ?><li><a href="module/admin/rpt_ranap">Rawat Inap</a></li><?php endif; ?>
            <?php if (lpMenu('rujukan')): ?><li><a href="module/admin/rpt_rujukan">Rujukan</a></li><?php endif; ?>
            <li><a href="module/admin/rpt_prosedur">Tindakan (Prosedur)</a></li>
            <li><a href="module/admin/rpt_farmasi">Farmasi (Stok)</a></li>
            <li><a href="module/admin/rpt_resep">Pelayanan Resep</a></li>
            <li><a href="module/admin/rpt_kasir">Kasir</a></li>
            <li><a href="module/admin/pharmacy_expired">Expired Obat</a></li>
            <li><a href="module/admin/pharmacy_usage">Pemakaian Obat Pasien</a></li>
         </ul>
      </li>

      <?php if (function_exists('klinikKecantikan') && klinikKecantikan()): // produk Klinik Kecantikan (utility/liniProduk.php) ?>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="mdi:face-woman-shimmer"></iconify-icon>
            <span class="hide-menu">Klinik Kecantikan</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/est_paket">Paket Treatment</a></li>
            <li><a href="module/admin/est_paket_pasien">Paket Pasien &amp; Terapis</a></li>
         </ul>
      </li>
      <?php endif; ?>
      <?php if (function_exists('klinikHewan') && klinikHewan()): // produk Klinik Hewan (utility/liniProduk.php) ?>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="mdi:paw"></iconify-icon>
            <span class="hide-menu">Klinik Hewan</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/hw_pasien">Pemilik &amp; Hewan</a></li>
            <li><a href="module/admin/hw_vaksin">Pengingat Vaksin</a></li>
            <li><a href="module/admin/hw_penitipan">Kandang &amp; Penitipan</a></li>
         </ul>
      </li>
      <?php endif; ?>
      <?php if (function_exists('puskesmas') && puskesmas()): // produk Puskesmas (utility/liniProduk.php) ?>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="mdi:hospital-building"></iconify-icon>
            <span class="hide-menu">Puskesmas</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/rpt_lb1">Laporan LB1</a></li>
            <li><a href="module/admin/pkm_jejaring">Unit Jejaring</a></li>
         </ul>
      </li>
      <?php endif; ?>

      <?php if (lpMenu('satusehat')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Monitoring Satu Sehat') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/monitoring-satusehat"
            aria-expanded="false">
            <iconify-icon icon="mdi:heart-pulse"></iconify-icon>
            <span class="hide-menu">Monitoring Satu Sehat</span>
         </a>
      </li>
      <?php endif; ?>
      <?php if ($layananBpjs ?? true): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Monitoring Antrean Online') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/monitoring-antrean"
            aria-expanded="false">
            <iconify-icon icon="mdi:human-queue"></iconify-icon>
            <span class="hide-menu">Monitoring Antrean Online</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Indikator Mobile JKN') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/kepatuhan_mjkn"
            aria-expanded="false">
            <iconify-icon icon="mdi:cellphone-check"></iconify-icon>
            <span class="hide-menu">Indikator Mobile JKN</span>
         </a>
      </li>
      <?php endif; ?>

      <?php if (lpMenu('dinkes')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Monitoring Dinkes') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/monitoring-dinkes"
            aria-expanded="false">
            <iconify-icon icon="mdi:human-queue"></iconify-icon>
            <span class="hide-menu">Monitoring Dinkes</span>
         </a>
      </li>
      <?php endif; ?>

      <?php if (lpMenu('satusehat')): // IDSH = identitas Satu Sehat ?>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:folder-bold"></iconify-icon>
            <span class="hide-menu">Monitoring RME</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>

         <ul class="collapse-menu">
            <li><a href="module/admin/doctor-idsh">Dokter IDSH</a></li>
            <li><a href="module/admin/patient-idsh">Patient IDSH</a></li>
            <li><a href="module/admin/monitoring-visit">RME Visit Pasien</a></li>
         </ul>
      </li>
      <?php endif; ?>

      <li class="sidebar-item">
         <a class="sidebar-link" href="module/admin/signature" aria-expanded="false">
            <iconify-icon icon="mdi:signature-freehand"></iconify-icon>
            <span class="hide-menu">Tanda Tangan Digital</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link" href="module/admin/kontrak" aria-expanded="false">
            <iconify-icon icon="mdi:file-document-edit-outline"></iconify-icon>
            <span class="hide-menu">Kontrak Kerjasama</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link" href="module/admin/merge_rme" aria-expanded="false">
            <iconify-icon icon="mdi:file-account-outline"></iconify-icon>
            <span class="hide-menu">Gabung RME</span>
         </a>
      </li>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="mdi:clipboard-text-clock-outline"></iconify-icon>
            <span class="hide-menu">Log</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/log_kunjungan">Log Kunjungan</a></li>
            <li><a href="module/admin/log_aktivitas">Log Aktivitas</a></li>
         </ul>
      </li>

      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Admisi</span>
      </li>
      <?php if (lpMenu('pasien_umum')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Registrasi Pasien Baru' or $title == 'Pasien Details') {
                                    echo 'active';
                                 } ?>"
            href="module/admisi/registrasi-new"
            aria-expanded="false">
            <iconify-icon icon="mdi:register-outline"></iconify-icon>
            <span class="hide-menu">Data Pasien</span>
         </a>
      </li>
      <?php endif; ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Registrasi Polilklinik' or $title == 'Pendaftaran Pasien' or $title == 'List Pasien' and $_GET['type'] == 'Poliklinik') {
                                    echo 'active';
                                 } ?>"
            href="module/admisi/registrasi-poliklinik"
            aria-expanded="false">
            <iconify-icon icon="mdi:stethoscope"></iconify-icon>
            <span class="hide-menu">Poliklinik</span>
         </a>
      </li>
      <?php if ($layananBpjs ?? true): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Pasien MobileJKN' or $title == 'Pasien MobileJKN' and $_GET['type'] == 'Poliklinik') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/listpasienadmisi.php"
            aria-expanded="false">
            <iconify-icon icon="material-symbols:mobile"></iconify-icon>
            <span class="hide-menu">MobileJKN</span>
         </a>
      </li>
      <?php endif; ?>
      <?php if (lpMenu('ranap')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Registrasi Rawat Inap' or $title == 'Permintaan Pasien Rawat Inap') {
                                    echo 'active';
                                 } ?>"
            href="module/admisi/registrasi-inap"
            aria-expanded="false">
            <iconify-icon icon="solar:bed-linear"></iconify-icon>
            <span class="hide-menu">Rawat Inap</span>
         </a>
      </li>
      <?php endif; ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Counter Admisi') {
                                    echo 'active';
                                 } ?>"
            href="module/display/display-admisi" target="_blank"
            aria-expanded="false">
            <iconify-icon icon="solar:display-linear"></iconify-icon>
            <span class="hide-menu">Display Antrean</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link" href="module/admisi/counter-ticket" target="_blank"
            aria-expanded="false">
            <iconify-icon icon="solar:printer-linear"></iconify-icon>
            <span class="hide-menu">Ambil Antrean</span>
         </a>
      </li>
      <?php if (lpMenu('ranap')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Status Pulang Ranap') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/status_pulang"
            aria-expanded="false">
            <iconify-icon icon="solar:logout-linear"></iconify-icon>
            <span class="hide-menu">Status Pulang Ranap</span>
         </a>
      </li>
      <?php endif; ?>
      <?php if (lpMenu('surat_medis')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Surat') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/form-letter"
            aria-expanded="false">
            <iconify-icon icon="material-symbols:description-outline"></iconify-icon>
            <span class="hide-menu">Surat</span>
         </a>
      </li>
      <?php endif; ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'eKYC TTE') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/ekyc_tte"
            aria-expanded="false">
            <iconify-icon icon="solar:shield-user-bold-duotone"></iconify-icon>
            <span class="hide-menu">eKYC TTE</span>
         </a>
      </li>
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">RME</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Pemeriksaan' or ($title == 'Permintan Farmasi' and (isset($_GET['rme']) && $_GET['rme'] == 'a')) or $title == 'Resep Luar' or $title == 'Vaksin' or $title == 'Biaya Transaksi' or $title == 'Riwayat'  or $title == 'Permintaan Rawat Inap' or $title == 'Penunjang') {
                                    echo 'active';
                                 } ?>"
            href="module/doctor/pemeriksaan"
            aria-expanded="false">
            <iconify-icon icon="mdi:register-outline"></iconify-icon>
            <span class="hide-menu">Poliklinik</span>
         </a>
      </li>

      <?php if (lpMenu('ranap')): ?>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Pemeriksaan Rawat Inap' or (isset($_GET['rme']) && $_GET['rme'] == 'c')) {
                                    echo 'active';
                                 } ?>"
            href="module/doctor/pemeriksaan-rawat-inap"
            aria-expanded="false">
            <iconify-icon icon="mdi:bed-outline"></iconify-icon>
            <span class="hide-menu">Rawat Inap</span>
         </a>
      </li>
      <?php endif; ?>
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Farmasi</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Farmasi') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/pharmacy"
            aria-expanded="false">
            <iconify-icon icon="mdi:drugs"></iconify-icon>
            <span class="hide-menu">Master Obat & BMHP</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Pemakaian Obat Pasien') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/pharmacy_usage"
            aria-expanded="false">
            <iconify-icon icon="solar:users-group-two-rounded-bold-duotone"></iconify-icon>
            <span class="hide-menu">Pemakaian Obat Pasien</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Farmasi Order') {
                                    echo 'active';
                                 } ?>"
            href="module/pharmacy/permintaan-resep"
            aria-expanded="false">
            <iconify-icon icon="mdi:register-outline"></iconify-icon>
            <span class="hide-menu">Permintaan Resep</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Expired Obat') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/pharmacy_expired"
            aria-expanded="false">
            <iconify-icon icon="solar:calendar-date-bold-duotone"></iconify-icon>
            <span class="hide-menu">Expired Obat</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Persediaan') {
                                    echo 'active';
                                 } ?>"
            href="module/display/display-farmasi" target="_blank"
            aria-expanded="false">
            <iconify-icon icon="mdi:monitor"></iconify-icon>
            <span class="hide-menu">Display Farmasi</span>
         </a>
      </li>
      <?php if (lpMenu('lab')): ?>
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Laboratorium</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Lab Order') {
                                    echo 'active';
                                 } ?>"
            href="module/lab/permintaan-lab"
            aria-expanded="false">
            <iconify-icon icon="mdi:test-tube"></iconify-icon>
            <span class="hide-menu">Permintaan Pemeriksaan</span>
         </a>
      </li>
      <?php endif; ?>
      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Kasir</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Kasir') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/kasir"
            aria-expanded="false">
            <iconify-icon icon="mdi:register-outline"></iconify-icon>
            <span class="hide-menu">Penerimaan</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Laporan Kasir') {
                                     echo 'active';
                                  } ?>"
            href="module/admin/rpt_kasir"
            aria-expanded="false">
            <iconify-icon icon="mdi:chart-box-outline"></iconify-icon>
            <span class="hide-menu">Laporan Kasir</span>
         </a>
      </li>
   </ul>
</nav>

<script>
   function toggleSidebarMenu(el) {
      let parent = el.parentElement;
      let allMenus = document.querySelectorAll(".sidebar-item.has-sub");

      // close semua
      allMenus.forEach(item => {
         if (item !== parent) {
            item.classList.remove("open");
            let m = item.querySelector(".collapse-menu");
            if (m) m.style.maxHeight = null;
         }
      });

      let menu = parent.querySelector(".collapse-menu");

      parent.classList.toggle("open");

      if (menu.style.maxHeight) {
         menu.style.maxHeight = null;
      } else {
         menu.style.maxHeight = menu.scrollHeight + "px";
      }
   }

   /* AUTO OPEN SAAT LOAD */
   document.addEventListener("DOMContentLoaded", function() {
      document.querySelectorAll(".sidebar-item.open").forEach(item => {
         let menu = item.querySelector(".collapse-menu");
         if (menu) {
            menu.style.maxHeight = menu.scrollHeight + "px";
         }
      });
   });
</script>