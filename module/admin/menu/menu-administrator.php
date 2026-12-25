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


      <li class="nav-small-cap">
         <iconify-icon icon="solar:menu-dots-linear" class="nav-small-cap-icon fs-4"></iconify-icon>
         <span class="hide-menu">Aktivitas</span>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Data Faskes' or $title == 'Master Faskes Details') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/master-faskes"
            aria-expanded="false">
            <iconify-icon icon="mdi:folder-outline"></iconify-icon>
            <span class="hide-menu">Data Faskes</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Peta Klien') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/peta-klien"
            aria-expanded="false">
            <iconify-icon icon="mdi:map-marker-radius-outline"></iconify-icon>
            <span class="hide-menu">Peta Klien</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Kesehatan Klien') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/kesehatan-klien"
            aria-expanded="false">
            <iconify-icon icon="mdi:heart-pulse"></iconify-icon>
            <span class="hide-menu">Kesehatan Klien</span>
            <span class="badge rounded-pill bg-danger ms-auto d-none" id="kkLencana" title="Klinik dengan masalah kritis"></span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Produk & Harga') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/produk"
            aria-expanded="false">
            <iconify-icon icon="mdi:package-variant-closed"></iconify-icon>
            <span class="hide-menu">Produk &amp; Harga</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Tagihan Langganan') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/tagihan"
            aria-expanded="false">
            <iconify-icon icon="mdi:file-document-multiple-outline"></iconify-icon>
            <span class="hide-menu">Tagihan Langganan</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Payment Gateway') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/payment-gateway"
            aria-expanded="false">
            <iconify-icon icon="mdi:credit-card-settings-outline"></iconify-icon>
            <span class="hide-menu">Payment Gateway</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'WA Blast') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/wa-blast"
            aria-expanded="false">
            <iconify-icon icon="mdi:whatsapp"></iconify-icon>
            <span class="hide-menu">WA Blast</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Verifikasi eKYC') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/ekyc_verify"
            aria-expanded="false">
            <iconify-icon icon="solar:shield-user-bold-duotone"></iconify-icon>
            <span class="hide-menu">Verifikasi eKYC</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Data Import') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/data-import"
            aria-expanded="false">
            <iconify-icon icon="mdi:download-outline"></iconify-icon>
            <span class="hide-menu">Data Import</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Master Data') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/master-data"
            aria-expanded="false">
            <iconify-icon icon="mdi:folder-outline"></iconify-icon>
            <span class="hide-menu">Master Data</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Master Satu Sehat') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/master-satu-sehat"
            aria-expanded="false">
            <iconify-icon icon="mdi:link"></iconify-icon>
            <span class="hide-menu">Satu Sehat </span>
         </a>
      </li>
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
         <a class="sidebar-link <?php if ($title == 'Monitoring Dinkes') {
                                    echo 'active';
                                 } ?>"
            href="module/admin/monitoring-dinkes"
            aria-expanded="false">
            <iconify-icon icon="mdi:human-queue"></iconify-icon>
            <span class="hide-menu">Monitoring Dinkes</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Master Laboratorium') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/master-lab"
            aria-expanded="false">
            <iconify-icon icon="mdi:test-tube"></iconify-icon>
            <span class="hide-menu">Laboratorium </span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'IDSH Satu Sehat') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/doctor-idsh"
            aria-expanded="false">
            <iconify-icon icon="mdi:file-outline"></iconify-icon>
            <span class="hide-menu">IDSH Dokter </span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'IDSH Satu Sehat') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/patient-idsh"
            aria-expanded="false">
            <iconify-icon icon="mdi:file-outline"></iconify-icon>
            <span class="hide-menu">IDSH Pasien </span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Monitoring RME') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/monitoring-visit"
            aria-expanded="false">
            <iconify-icon icon="mdi:monitor-dashboard"></iconify-icon>
            <span class="hide-menu">Monitoring RME</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Data Log' or $title == 'Master Log') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/master-log"
            aria-expanded="false">
            <iconify-icon icon="mdi:folder-outline"></iconify-icon>
            <span class="hide-menu">Data Log System</span>
         </a>
      </li>
      <li class="sidebar-item">
         <a class="sidebar-link <?php if ($title == 'Audit Akses') {
                                    echo 'active';
                                 } ?>"
            href="module/administrator/audit-akses"
            aria-expanded="false">
            <iconify-icon icon="mdi:shield-account-outline"></iconify-icon>
            <span class="hide-menu">Audit Akses</span>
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

   /* lencana Kesehatan Klien: jumlah klinik kritis (cache 5 menit di sessionStorage) */
   (function() {
      const el = document.getElementById('kkLencana');
      if (!el) return;
      const tampil = n => { el.textContent = n; el.classList.toggle('d-none', !n); };
      try {
         const c = JSON.parse(sessionStorage.getItem('kk_lencana') || 'null');
         if (c && Date.now() - c.t < 300000) return tampil(c.n);
      } catch (e) {}
      fetch('controller/master/kesehatanKlienController.php?aksi=ringkas', { cache: 'no-store', credentials: 'same-origin' })
         .then(r => r.json()).then(j => {
            if (!j.success) return;
            sessionStorage.setItem('kk_lencana', JSON.stringify({ t: Date.now(), n: j.ringkas.kritis || 0 }));
            tampil(j.ringkas.kritis || 0);
         }).catch(() => {});
   })();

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