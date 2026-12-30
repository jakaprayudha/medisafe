<?php $judul = 'Beranda'; require __DIR__ . '/_kepala.php'; ?>
<body>
  <div class="m-app">
    <header class="m-hero">
      <div class="m-brand">
        <img src="icons/icon-192.png" alt="">
        <div><b>Medisafe</b><small id="mKlinikHero">&nbsp;</small></div>
      </div>
      <h1 id="mSapa">Halo</h1>
      <p>Aplikasi mobile Medisafe</p>
    </header>

    <main class="m-body">
      <div class="m-card">
        <div class="m-user">
          <div class="m-avatar" id="mAvatar">·</div>
          <div style="flex:1;min-width:0">
            <b id="mNama"><span class="m-skel" style="display:block;width:60%"></span></b>
            <span class="m-chip" id="mRole">…</span>
          </div>
        </div>
        <div class="m-meta">
          <div><span>Username</span><b id="mUser">…</b></div>
          <div><span>Faskes</span><b id="mKlinik">…</b></div>
        </div>
      </div>

      <div class="m-card">
        <h2>Menu mobile segera hadir</h2>
        <p class="m-sub">Fitur aplikasi mobile sedang disiapkan. Sementara itu, gunakan versi web lengkap.</p>
        <a class="m-btn" id="mWeb" href="../module/admin">Buka versi web lengkap</a>
        <button type="button" class="m-btn alt m-pasang" id="mPasang">Pasang aplikasi di HP</button>
        <button type="button" class="m-btn bahaya" id="mKeluar"><span class="m-spin" style="border-color:rgba(214,69,69,.3);border-top-color:#d64545"></span><span class="t">Keluar</span></button>
      </div>
    </main>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      MS.api('sesi').then(function (r) {
        if (r.offline) return; // tetap tampilkan kerangka; coba lagi saat online
        if (!r.ok || !r.masuk) { location.replace('./'); return; }
        var x = r.user;
        $('mNama').textContent = x.nama || x.username;
        // sapaan pakai nama depan tanpa gelar (dr., drg., Ns., apt., Bd., …)
        var kata = (x.nama || x.username).split(/[\s,]+/).filter(function (w) { return w && !/\.$/.test(w) && !/^(dr|drg|ns|apt|bd|hj?)$/i.test(w); });
        $('mSapa').textContent = 'Halo, ' + (kata[0] || x.username);
        $('mAvatar').textContent = (x.nama || x.username || '?').trim().charAt(0).toUpperCase();
        $('mRole').textContent = x.role || '-';
        $('mUser').textContent = x.username;
        $('mKlinik').textContent = x.klinik || '-';
        $('mKlinikHero').textContent = x.klinik || 'Sistem Informasi Klinik';
        if (x.web) $('mWeb').href = x.web;
      });
      window.addEventListener('online', function () { location.reload(); });
      $('mKeluar').addEventListener('click', function () {
        var b = this;
        MS.tombolMuat(b, true, 'Keluar…');
        MS.api('keluar', {}).then(function (r) {
          if (r.ok) { location.replace('./'); return; }
          MS.tombolMuat(b, false, 'Keluar');
          alert(r.pesan || 'Gagal keluar.');
        });
      });
    })();
  </script>
</body>
</html>
