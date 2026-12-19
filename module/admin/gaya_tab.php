<?php // Gaya tab satu baris, senada dengan menu RME (menu_rme_tab.php). Pakai: <div class="nav mt-tabs" role="tablist"> berisi .nav-link ?>
<style>
   .mt-tabs { gap: 6px; padding: 8px 10px; margin-bottom: 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 14px; }
   .mt-tabs .nav-link { display: inline-flex; align-items: center; gap: 6px; color: #334155; font-size: .85rem; font-weight: 500; border: 1px solid #e2e8f0; background: #fff; border-radius: 999px; padding: 6px 14px; white-space: nowrap; }
   .mt-tabs .nav-link:hover { border-color: #6366f1; color: #3730a3; }
   .mt-tabs .nav-link.active { background: #4338ca; border-color: #4338ca; color: #fff; font-weight: 600; }
   .mt-tabs .nav-link:focus-visible { outline: 2px solid #4338ca; outline-offset: 2px; }
   @media (max-width: 767.98px) {
      .mt-tabs { flex-wrap: nowrap; overflow-x: auto; }
   }
</style>
