<?php
$current = basename($_SERVER['PHP_SELF']);
?>
<nav>
   <?php require __DIR__ . '/gaya_tab.php'; ?>
   <div class="nav mt-tabs" id="nav-tab" role="tablist">
      <a class="nav-link <?= ($current == 'farmasi_order.php' ? 'active' : '') ?>"
         href="module/admin/farmasi_order"
         role="tab">
         <iconify-icon icon="covid:vaccine-protection-medicine-pill"></iconify-icon> Resep Dokter
      </a>

      <a class="nav-link <?= ($current == 'farmasi_order_luar.php' ? 'active' : '') ?>"
         href="module/admin/farmasi_order_luar"
         role="tab">
         <iconify-icon icon="solar:call-medicine-rounded-broken"></iconify-icon> Resep Luar
      </a>
      <a class="nav-link <?= (
                              $current == 'farmasi_pembelian.php' ||
                              $current == 'farmasi_pembelian_details.php'
                              ? 'active' : ''
                           ) ?>"
         href="module/admin/farmasi_pembelian"
         role="tab">
         <iconify-icon icon="lucide:file-box"></iconify-icon> Pembelian Farmasi
      </a>
      <a class="nav-link <?= ($current == 'farmasi_stock.php' ? 'active' : '') ?>"
         href="module/admin/farmasi_stock"
         role="tab">
         <iconify-icon icon="vaadin:stock"></iconify-icon> Persediaan (Stock)
      </a>
      <a class="nav-link <?= ($current == 'pharmacy_expired.php' || $current == 'expired-obat.php' ? 'active' : '') ?>"
         href="module/admin/pharmacy_expired"
         role="tab">
         <iconify-icon icon="solar:calendar-date-bold-duotone"></iconify-icon> Expired Obat
      </a>
      <a class="nav-link <?= ($current == 'pharmacy_usage.php' || $current == 'pemakaian-obat.php' ? 'active' : '') ?>"
         href="module/admin/pharmacy_usage"
         role="tab">
         <iconify-icon icon="solar:users-group-two-rounded-bold-duotone"></iconify-icon> Pemakaian Pasien
      </a>
   </div>
</nav>