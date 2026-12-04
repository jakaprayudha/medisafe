<!-- <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script> -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script src="assets/js/sidebarmenu.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/sidebarmenu.js') ?>"></script>
<script src="assets/js/app.min.js"></script>
<script src="assets/libs/apexcharts/dist/apexcharts.min.js"></script>
<script src="assets/libs/simplebar/dist/simplebar.js"></script>
<script src="assets/js/dashboard.js?v=<?= filemtime(__DIR__ . '/../../assets/js/dashboard.js') ?>"></script>
<!-- WAJIB: load face-api dulu -->
<!-- solar icons -->
<script src="https://cdn.jsdelivr.net/npm/iconify-icon@1.0.8/dist/iconify-icon.min.js"></script>
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>

<!-- DataTables JavaScript -->
<script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.1/js/dataTables.bootstrap5.min.js"></script>
<script>$.extend(true, $.fn.dataTable.defaults, { lengthMenu: [5, 10, 25, 50, 100, 250] });</script>
<!-- JS Select2 -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.1.0-beta.1/js/select2.min.js"></script>
<!-- Select2 CSS -->
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<!-- <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js" integrity="sha384-YB/DdIkloKoRpclWB8bNcYXWakt57USgtQPDzvnIDHYU0lasD5eWlXVo1S4ODukY" crossorigin="anonymous"></script> -->
<!-- Socket -->
<script src="controller/socket/socket.js"></script>
<?php require __DIR__ . '/../../assets/template/copyright.php'; ?>
<script>
   // posisi gulir sidebar dipertahankan antar halaman (dulu selalu kembali ke atas lalu meloncat ke menu aktif)
   (function() {
      var el = document.querySelector('.left-sidebar [data-simplebar]');
      if (!el || !window.SimpleBar) return;
      var sb = SimpleBar.instances.get(el) || new SimpleBar(el);
      var gulir = sb.getScrollElement(), kunci = 'ms.sidebarScroll';
      try {
         var v = +sessionStorage.getItem(kunci);
         if (v > 0) gulir.scrollTop = v;
      } catch (e) {}
      addEventListener('pagehide', function() { try { sessionStorage.setItem(kunci, String(gulir.scrollTop)); } catch (e) {} });
   })();
</script>
<script type="speculationrules">
   {"prefetch": [{"where": {"and": [{"selector_matches": "#sidebarnav a[href]"}, {"not": {"href_matches": "*logout*"}}]}, "eagerness": "moderate"}]}
</script>
<div id="ms-akhir" hidden></div>
