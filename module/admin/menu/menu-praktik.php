<?php
/**
 * Menu ringkas Medisafe Praktik (praktik mandiri dokter, setting_clinic.lini_produk = 'praktik'), dipakai sidebar.php
 * untuk peran admin. Satu akun = dokternya sendiri: daftar pasien, periksa, resep, kasir, dan pengaturan seperlunya.
 * Halaman menu admin lengkap tetap bisa dibuka lewat URL (tidak dikunci); di sini hanya disederhanakan.
 */
$pmAktif = function (array $judul) use ($title): string {
   return in_array($title ?? '', $judul, true) ? 'active' : '';
};
$pmItem = function (string $href, string $ikon, string $label, array $judul = [], bool $tab = false) use ($pmAktif): void {
   echo '<li class="sidebar-item"><a class="sidebar-link ' . $pmAktif($judul) . '" href="' . $href . '"' . ($tab ? ' target="_blank"' : '')
      . ' aria-expanded="false"><iconify-icon icon="' . $ikon . '"></iconify-icon><span class="hide-menu">' . $label . '</span></a></li>';
};
$pmJudul = function (string $label): void {
   echo '<li class="nav-small-cap"><iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon><span class="hide-menu">' . $label . '</span></li>';
};
$pmPeriksa = ['Pemeriksaan', 'Resep Luar', 'Vaksin', 'Biaya Transaksi', 'Riwayat', 'Penunjang'];
if (($title ?? '') === 'Permintan Farmasi' && ($_GET['rme'] ?? '') === 'a') $pmPeriksa[] = 'Permintan Farmasi';
?>
<nav class="sidebar-nav scroll-sidebar" data-simplebar="">
   <ul id="sidebarnav">
      <li class="px-3 pt-2 pb-1">
         <span class="badge bg-primary-subtle text-primary fw-semibold"><iconify-icon icon="mdi:doctor" class="align-middle"></iconify-icon> Praktik Mandiri Dokter</span>
      </li>
      <?php
      $pmJudul('Home');
      $pmItem('module/admin/', 'solar:widget-add-line-duotone', 'Dashboard');

      $pmJudul('Pelayanan');
      $pmItem('module/admisi/registrasi-new', 'mdi:account-multiple-outline', 'Data Pasien', ['Registrasi Pasien Baru', 'Pasien Details']);
      $pmItem('module/admisi/registrasi-poliklinik', 'mdi:register-outline', 'Pendaftaran', ['Registrasi Polilklinik', 'Pendaftaran Pasien', 'List Pasien']);
      if ($layananBpjs ?? true) $pmItem('module/admin/listpasienadmisi.php', 'mdi:cellphone-check', 'MobileJKN', ['Pasien MobileJKN']);
      $pmItem('module/doctor/pemeriksaan', 'mdi:stethoscope', 'Pemeriksaan', $pmPeriksa);
      $pmItem('module/pharmacy/permintaan-resep', 'mdi:pill', 'Resep & Obat Keluar', ['Farmasi Order']);
      $pmItem('module/admin/kasir', 'mdi:cash-register', 'Kasir', ['Kasir']);
      $pmItem('module/admin/form-letter', 'mdi:email-outline', 'Surat', ['Surat']);
      ?>

      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Data &amp; Laporan</span>
      </li>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:database-bold"></iconify-icon>
            <span class="hide-menu">Master Data</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/pharmacy">Obat &amp; BMHP</a></li>
            <li><a href="module/admin/tarif">Tarif Tindakan</a></li>
            <li><a href="module/admin/provider">Jenis Bayar</a></li>
            <li><a href="module/admin/doctor">Data Dokter</a></li>
            <?php if (!($layananBpjs ?? true)): ?><li><a href="module/admin/jadwal_dokter">Jadwal Praktik</a></li><?php endif; ?>
            <li><a href="module/admin/patient">Pasien</a></li>
            <li><a href="module/admin/user">User (Asisten)</a></li>
         </ul>
      </li>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:chart-2-bold"></iconify-icon>
            <span class="hide-menu">Laporan</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/rpt_kunjungan_detail">Kunjungan</a></li>
            <li><a href="module/admin/rpt_diagnosis">Diagnosis ICD-10</a></li>
            <li><a href="module/admin/rpt_prosedur">Tindakan</a></li>
            <li><a href="module/admin/rpt_resep">Resep</a></li>
            <li><a href="module/admin/rpt_rujukan">Rujukan</a></li>
            <li><a href="module/admin/rpt_kasir">Kasir</a></li>
            <li><a href="module/admin/pharmacy_expired">Obat Kedaluwarsa</a></li>
         </ul>
      </li>
      <li class="sidebar-item has-sub">
         <a href="javascript:void(0)" class="sidebar-link" onclick="toggleSidebarMenu(this)">
            <iconify-icon icon="solar:settings-bold"></iconify-icon>
            <span class="hide-menu">Pengaturan</span>
            <i class="ti ti-chevron-down arrow"></i>
         </a>
         <ul class="collapse-menu">
            <li><a href="module/admin/setting_faskes">Profil Praktik</a></li>
            <?php if ($layananBpjs ?? true): ?><li><a href="module/admin/setting_bpjs">Integrasi BPJS</a></li>
            <li><a href="module/admin/bpjs_status">Status Koneksi BPJS</a></li><?php endif; ?>
            <li><a href="module/admin/setting_satusehat">Integrasi Satu Sehat</a></li>
            <li><a href="module/admin/signature">Tanda Tangan Digital</a></li>
            <li><a href="module/admin/setting_surat">Penomoran Surat</a></li>
            <li><a href="module/admin/setting_margin">Margin Obat</a></li>
            <li><a href="module/admin/tagihan_langganan">Tagihan Langganan</a></li>
            <li><a href="module/admin/log_aktivitas">Log Aktivitas</a></li>
         </ul>
      </li>
   </ul>
</nav>

<script>
   function toggleSidebarMenu(el) {
      const parent = el.parentElement;
      document.querySelectorAll('.sidebar-item.has-sub').forEach(item => {
         if (item !== parent) {
            item.classList.remove('open');
            const m = item.querySelector('.collapse-menu');
            if (m) m.style.maxHeight = null;
         }
      });
      const menu = parent.querySelector('.collapse-menu');
      parent.classList.toggle('open');
      menu.style.maxHeight = menu.style.maxHeight ? null : menu.scrollHeight + 'px';
   }
</script>
