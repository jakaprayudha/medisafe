<?php $judul = 'Akun'; require __DIR__ . '/_kepala.php'; ?>
<body>
  <div class="m-app dalam">
    <header class="m-hero">
      <div class="m-tag">Akun</div>
      <div class="m-profil">
        <div class="m-avatar" id="mAvatar">·</div>
        <div style="flex:1;min-width:0">
          <b id="mNama"><span class="m-skel" style="width:60%"></span></b>
          <span class="m-chip" id="mRole">…</span>
        </div>
      </div>
    </header>

    <main class="m-sheet">
      <ul class="m-menu-list">
        <li><a href="javascript:void(0)" tabindex="-1"><span>Username</span><span class="kanan" id="mUser">…</span></a></li>
        <li><a href="javascript:void(0)" tabindex="-1"><span>Faskes</span><span class="kanan" id="mKlinik">…</span></a></li>
      </ul>

      <div class="m-judul-seksi">Lainnya</div>
      <ul class="m-menu-list" style="margin-top:12px">
        <li><a href="../module/admin/hrd_saya" id="mCuti"></a></li>
        <li><a href="../module/admin" id="mWeb"></a></li>
        <li class="m-pasang" id="mPasang"><button type="button" id="mPasangBtn"></button></li>
        <li><button type="button" class="merah" id="mKeluar"></button></li>
      </ul>
      <p class="m-foot">Medisafe Mobile · versi <?= htmlspecialchars($v) ?></p>
    </main>
  </div>
  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      $('mCuti').innerHTML = MS.ikon('cuti') + 'Cuti, jadwal &amp; slip gaji<span class="kanan">Web</span>';
      $('mWeb').innerHTML = MS.ikon('web') + 'Buka versi web lengkap';
      $('mPasangBtn').innerHTML = MS.ikon('unduh') + 'Pasang aplikasi di HP';
      $('mKeluar').innerHTML = MS.ikon('keluar') + 'Keluar';

      MS.halaman('akun').then(function (x) {
        if (!x) return;
        $('mNama').textContent = x.nama || x.username;
        $('mAvatar').textContent = (x.nama || x.username || '?').replace(/^(dr|drg|ns|apt|bd)\.?\s+/i, '').charAt(0).toUpperCase();
        $('mRole').textContent = x.role || '-';
        $('mUser').textContent = x.username;
        $('mKlinik').textContent = x.klinik || '-';
        if (x.web) $('mWeb').href = x.web;
      });

      $('mKeluar').addEventListener('click', function () {
        if (!confirm('Keluar dari aplikasi?')) return;
        var b = this;
        b.disabled = true;
        MS.api('keluar', {}).then(function (r) {
          if (r.ok) { MS.sesiHapus(); location.replace('./'); return; }
          b.disabled = false;
          MS.toast(r.pesan || 'Gagal keluar.', 'err');
        });
      });
    })();
  </script>
</body>
</html>
