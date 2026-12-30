<?php $judul = 'Beranda'; require __DIR__ . '/_kepala.php'; ?>
<body>
  <div class="m-app dalam">
    <header class="m-hero">
      <div class="m-tag" id="mKlinikHero">&nbsp;</div>
      <h1 id="mSapa" style="margin-top:6px">Halo</h1>
      <div class="m-profil">
        <div class="m-avatar" id="mAvatar">·</div>
        <div style="flex:1;min-width:0">
          <b id="mNama"><span class="m-skel" style="width:60%"></span></b>
          <span class="m-chip" id="mRole">…</span>
        </div>
      </div>
    </header>

    <main class="m-sheet">
      <div class="m-kartu">
        <div class="m-absen-ringkas">
          <div class="m-ikon-bulat" id="mAbsenIkon"></div>
          <div style="min-width:0">
            <b id="mAbsenJudul">Absensi hari ini</b>
            <small id="mAbsenKet"><span class="m-skel" style="width:120px"></span></small>
          </div>
          <a class="m-btn" href="absensi" id="mAbsenBtn">Absen</a>
        </div>
      </div>

      <div class="m-judul-seksi">Menu utama <small>sesuai peran Anda</small></div>
      <div class="m-pintas" id="mPintas"></div>

      <div class="m-info">
        <h3>Fitur mobile bertahap</h3>
        <p>Menu bertanda titik abu-abu dibuka di versi web. Fitur aplikasi mobile lainnya sedang disiapkan.</p>
      </div>
    </main>
  </div>
  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      $('mAbsenIkon').innerHTML = MS.ikon('absen');

      function isiUser(x) {
        if (!x) return;
        // sapaan pakai nama depan tanpa gelar (dr., drg., Ns., apt., Bd., …)
        var kata = (x.nama || x.username).split(/[\s,]+/).filter(function (w) { return w && !/\.$/.test(w) && !/^(dr|drg|ns|apt|bd|hj?)$/i.test(w); });
        $('mSapa').textContent = 'Halo, ' + (kata[0] || x.username);
        $('mNama').textContent = x.nama || x.username;
        $('mAvatar').textContent = (kata[0] || x.username || '?').charAt(0).toUpperCase();
        $('mRole').textContent = x.role || '-';
        $('mKlinikHero').textContent = x.klinik || 'Sistem Informasi Klinik';
        $('mPintas').innerHTML = (x.menu || []).map(function (m) {
          return '<a href="' + MS.esc(m.url) + '"><span class="m-ikon-bulat">' + MS.ikon(m.ikon) + '</span>' + MS.esc(m.label) + '<small>Versi web</small></a>';
        }).join('') + '<a href="' + MS.esc(x.web || '../module/admin') + '"><span class="m-ikon-bulat">' + MS.ikon('web') + '</span>Versi lengkap<small>Semua menu web</small></a>'
          + '<a href="absensi"><span class="m-ikon-bulat" style="background:rgba(15,155,142,.1);color:#0b7d73">' + MS.ikon('absen') + '</span>Absensi<small>Masuk &amp; pulang</small></a>';
      }

      MS.halaman('home').then(isiUser);

      MS.hrd('saya').then(function (r) {
        var ket = $('mAbsenKet'), btn = $('mAbsenBtn');
        if (!r.success) { ket.textContent = r.message || 'Gagal memuat absensi.'; return; }
        if (!r.terdaftar) { ket.textContent = 'Belum terdaftar sebagai pegawai aktif.'; btn.textContent = 'Lihat'; return; }
        var jam = function (t) { return t ? String(t).substr(11, 5) : ''; };
        var buka = r.absen_terbuka, hi = r.hari_ini;
        if (buka) { ket.textContent = 'Masuk ' + jam(buka.jam_masuk) + ' · belum absen pulang'; btn.textContent = 'Pulang'; }
        else if (hi && hi.jam_masuk) { ket.textContent = 'Selesai ' + jam(hi.jam_masuk) + '–' + jam(hi.jam_pulang); btn.textContent = 'Lihat'; btn.classList.add('alt'); }
        else if (hi) { ket.textContent = 'Tercatat: ' + hi.status; btn.textContent = 'Lihat'; btn.classList.add('alt'); }
        else { ket.textContent = r.shift_hari_ini ? 'Belum absen · shift ' + r.shift_hari_ini.nama + ' ' + String(r.shift_hari_ini.jam_masuk).substr(0, 5) : 'Belum absen masuk'; btn.textContent = 'Masuk'; }
      });
    })();
  </script>
</body>
</html>
