// Dijalankan di dalam halaman fitur RME web yang dibuka lewat mobile/rme.php: memberi label kolom pada tabel supaya
// rme-skin.css bisa menampilkannya sebagai kartu. Tidak mengubah isi, id, maupun skrip halaman.
(function () {
  'use strict';
  var AKSI = /^(aksi|actions?|opsi|#)?$/i, UTAMA = /nama|item|obat|pemeriksaan|tindakan|vaksin|keterangan|jenis/i;
  function label(t) {
    if (!t.tHead || !t.tBodies.length || t.closest('.select2-container, .swal2-container, [data-msm-lewati]')) return;
    var baris = t.tHead.rows;
    if (baris.length !== 1) return; // judul bertingkat: biarkan bisa digeser
    var th = [].slice.call(baris[0].cells);
    if (th.some(function (c) { return c.colSpan > 1; }) || th.length < 3) return;
    var judul = th.map(function (c) { return c.textContent.replace(/\s+/g, ' ').trim(); });
    var utama = judul.findIndex(function (j) { return UTAMA.test(j); });
    t.classList.add('msm-tabel');
    [].forEach.call(t.tBodies, function (b) {
      [].forEach.call(b.rows, function (r) {
        if (r.cells.length !== th.length) return;
        [].forEach.call(r.cells, function (c, i) {
          var aksi = AKSI.test(judul[i]) && !!c.querySelector('button, a, input[type=checkbox]');
          if (judul[i] && c.getAttribute('data-l') !== judul[i]) c.setAttribute('data-l', judul[i]);
          c.classList.toggle('msm-utama', i === utama);
          c.classList.toggle('msm-aksi', aksi);
          c.classList.toggle('msm-kosong', !aksi && !c.children.length && !c.textContent.trim());
          // aksi selalu di bawah kartu walau di web kolom pertama
          if (aksi) c.style.order = 9;
        });
      });
    });
  }
  var jadwal = 0;
  function semua() { jadwal = 0; document.querySelectorAll('table').forEach(label); }
  function nanti() { if (!jadwal) jadwal = requestAnimationFrame(semua); }
  semua();
  new MutationObserver(nanti).observe(document.body, { childList: true, subtree: true });
})();
