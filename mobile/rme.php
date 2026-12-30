<?php
/**
 * Fitur RME (resep, lab, tindakan, vaksin, dst.) di dalam aplikasi mobile.
 * Halaman fiturnya sama dengan versi web (satu sumber logika), dimuat di dalam aplikasi tanpa sidebar/menu web dan
 * diberi tampilan mobile oleh assets/rme-skin.js + rme-skin.css: tabel menjadi kartu, modal menjadi lembar bawah.
 * GET ?hal=<halaman di module/admin>&no=<visit_ID>&rm=<nomor RM>
 */
$judul = 'Rekam medis'; $warnaTema = '#f6f9fb'; $gaya = ['periksa']; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-rme">
  <div class="m-app dalam tugas bingkai">
    <header class="pt-kepala">
      <a class="pb-tombol" id="mKembali" href="periksa" data-mundur aria-label="Kembali"></a>
      <div class="pq-judul"><h1 id="mJudul">Rekam medis</h1><small id="mSub">&nbsp;</small></div>
      <button type="button" class="pb-tombol" id="mMuat" aria-label="Muat ulang"></button>
    </header>
    <div class="pt-bingkai"><div class="pt-muat" id="mTunggu"><span class="m-spin"></span></div><iframe id="mBingkai" title="Rekam medis"></iframe></div>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>
  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); }, q = new URLSearchParams(location.search);
      var hal = (q.get('hal') || '').replace(/[^a-z0-9_]/g, ''), no = q.get('no') || '', rm = q.get('rm') || '';
      var pasien = 'no=' + encodeURIComponent(no) + '&rm=' + encodeURIComponent(rm), rekam = 'rekam-medis?' + pasien;
      if (!hal || !no) return location.replace('periksa');
      $('mKembali').innerHTML = MS.ikon('kembali');
      $('mMuat').innerHTML = MS.ikon('segarkan');
      $('mKembali').href = rekam;
      MS.sesi();
      var p = null, fitur = '';
      try { p = JSON.parse(sessionStorage.getItem('ms_pasien') || 'null'); fitur = sessionStorage.getItem('ms_fitur') || ''; } catch (e) {}
      if (fitur) $('mJudul').textContent = fitur;
      if (p && p.no === no) $('mSub').textContent = p.nama + ' · ' + p.ket;
      else fetch('rekam.php?no=' + encodeURIComponent(no), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } }).then(function (r) { return r.json(); }).then(function (d) {
        if (d.ok) $('mSub').textContent = [d.pasien.nama, d.pasien.gender, d.pasien.umur, MS.rm(d.pasien.rm)].filter(Boolean).join(' · ');
      }).catch(function () {});

      var f = $('mBingkai'), tunggu = $('mTunggu'), awal = null, jam = 0, V = '<?= $v ?>';
      function pindah(url) { try { sessionStorage.setItem('ms_arah', 'mundur'); } catch (e) {} location.replace(url); }
      function nama(l) { return l.pathname.replace(/\.php$/, '').split('/').pop(); }
      // halaman web yang punya padanan di aplikasi diarahkan ke halaman aplikasi
      function alihkan(l) {
        if (/\/module\/(doctor|nurse)\/pemeriksaan(\.php)?$/.test(l.pathname)) { pindah('periksa'); return true; }
        if (/\/module\/admin\/kunjungan(\.php)?$/.test(l.pathname)) { pindah('form-periksa?' + pasien); return true; }
        if (/\/module\/admin\/pemeriksaan_b(\.php)?$/.test(l.pathname)) { pindah('form-periksa-b?' + pasien); return true; }
        if (!/\/module\//.test(l.pathname)) { pindah('./'); return true; } // sesi berakhir -> halaman login
        return false;
      }
      // tampilan mobile dipasang sedini mungkin; bingkai baru terlihat setelah gaya siap supaya tampilan web tidak berkedip
      function pasang() {
        var w, d;
        try { w = f.contentWindow; d = w.document; } catch (e) { return; }
        if (!d || w.location.href === 'about:blank' || d.__msm || !d.head || !d.body) return;
        if (alihkan(w.location)) return clearInterval(jam);
        d.__msm = 1;
        d.documentElement.classList.add('msm');
        if (!fitur) $('mJudul').textContent = d.title.split('|').pop().trim() || 'Rekam medis';
        var dasar = new URL('assets/', document.baseURI).href;
        var c = d.createElement('link'); c.rel = 'stylesheet'; c.href = dasar + 'rme-skin.css?v=' + V;
        c.onload = c.onerror = function () { w.requestAnimationFrame(function () { f.classList.add('siap'); tunggu.hidden = true; }); };
        d.body.appendChild(c); // paling akhir supaya menang atas gaya halaman
        var s = d.createElement('script'); s.src = dasar + 'rme-skin.js?v=' + V; d.body.appendChild(s);
        w.addEventListener('pagehide', function () { f.classList.remove('siap'); tunggu.hidden = false; mulai(); });
      }
      function mulai() { clearInterval(jam); jam = setInterval(pasang, 40); }
      f.addEventListener('load', function () {
        clearInterval(jam);
        pasang();
        try { if (awal === null && f.contentWindow.location.href !== 'about:blank') awal = nama(f.contentWindow.location); } catch (e) {}
      });
      f.src = '../module/admin/' + hal + '?' + pasien + '&rme=' + (q.get('rme') === 'b' ? 'b' : 'a') + '&embed=1';
      mulai();

      $('mMuat').addEventListener('click', function () { try { f.contentWindow.location.reload(); } catch (e) { location.reload(); } });
      // dari halaman rincian (mis. isi tiket farmasi): kembali ke halaman fitur dulu, baru ke rekam medis
      $('mKembali').addEventListener('click', function (e) {
        var kini = null;
        try { kini = nama(f.contentWindow.location); } catch (x) {}
        if (awal && kini && kini !== awal) { e.preventDefault(); e.stopImmediatePropagation(); f.contentWindow.location.replace(f.src); }
      });
    })();
  </script>
</body>
</html>
