<?php $judul = 'Masuk'; $warnaTema = '#f3f8fb'; require __DIR__ . '/_kepala.php'; ?>
<body class="p-masuk">
  <div class="m-app">
    <header class="pm-hero">
      <svg class="pm-seni" viewBox="60 30 390 450" fill="none" stroke-width="42" aria-hidden="true"><path d="M326 247V124a60 60 0 0 0-120 0v40h-41a60.500 60.500 0 0 0 0 121h219" stroke="#fff"/><circle cx="405" cy="285" r="21" fill="#fff"/><path d="M384 285h21" stroke="#fff"/><path d="M206 323v63a60 60 0 0 0 120 0v-80" stroke="#fff"/></svg>
      <div class="pm-merek"><img src="icons/icon-192.png" alt=""><span>Medisafe</span></div>
      <div class="pm-teks">
        <h1>Kelola Klinik<br>dari Genggaman</h1>
        <p>Absensi, jadwal, dan data pasien dalam satu aplikasi.</p>
      </div>
    </header>

    <main class="pm-isi">
      <p class="pm-sapa">Selamat datang kembali</p>
      <h2>Masuk ke akun Anda</h2>

      <form id="mForm" class="m-form" novalidate autocomplete="on">
        <div class="pm-field">
          <label for="username" class="pm-sr">Username</label>
          <div class="pm-input">
            <span class="pm-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" /></svg></span>
            <input type="text" id="username" name="username" placeholder="Username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="next" required>
          </div>
        </div>

        <div class="pm-field">
          <label for="password" class="pm-sr">Password</label>
          <div class="pm-input">
            <span class="pm-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" /></svg></span>
            <input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" enterkeyhint="go" required>
            <button type="button" class="m-eye" id="mEye" aria-label="Tampilkan password" aria-pressed="false">
              <svg class="on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z" /><circle cx="12" cy="12" r="3" /></svg>
              <svg class="off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24" /><path d="m1 1 22 22" /></svg>
            </button>
          </div>
          <div class="m-caps" id="mCaps">Caps Lock aktif</div>
        </div>

        <div class="m-row">
          <label class="m-check"><input type="checkbox" id="mIngat"> Ingat saya</label>
          <a href="reset">Lupa password?</a>
        </div>

        <div class="m-alert" id="mAlert" role="alert"></div>

        <div class="m-spacer"></div>
        <div class="m-aksi">
          <button type="submit" class="m-btn pm-btn" id="mBtn"><span class="m-spin"></span><span class="t">Masuk</span></button>
          <button type="button" class="m-btn alt pm-btn-alt pm-bio" id="mBio" hidden><span class="m-spin"></span><span class="ikb"></span><span class="t">Masuk dengan biometrik</span></button>
          <button type="button" class="m-btn alt pm-btn-alt m-pasang" id="mPasang">Pasang aplikasi di HP</button>
        </div>
        <p class="m-foot"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg>Khusus tenaga kesehatan &amp; staf klinik terdaftar</p>
      </form>
    </main>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="assets/biometrik.js?v=<?= $v ?>"></script>
  <script>
    (function () {
      var KEY = 'medisafe_remember_user';
      var f = document.getElementById('mForm'), u = document.getElementById('username'), p = document.getElementById('password');
      var ingat = document.getElementById('mIngat'), btn = document.getElementById('mBtn'), al = document.getElementById('mAlert');

      // sudah login -> langsung ke beranda
      MS.api('sesi').then(function (r) { if (r.ok && r.masuk) location.replace('home'); });

      try { var s = localStorage.getItem(KEY); if (s) { u.value = s; ingat.checked = true; } } catch (e) {}
      // fokus otomatis hanya di layar lebar: di HP keyboard langsung menutupi layar
      if (window.matchMedia('(min-width: 600px)').matches) (u.value ? p : u).focus();

      var eye = document.getElementById('mEye');
      eye.addEventListener('click', function () {
        var tampil = p.type === 'password';
        p.type = tampil ? 'text' : 'password';
        eye.classList.toggle('on', tampil);
        eye.setAttribute('aria-pressed', tampil ? 'true' : 'false');
        eye.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
      });
      var caps = document.getElementById('mCaps');
      ['keyup', 'keydown'].forEach(function (ev) { p.addEventListener(ev, function (e) { if (e.getModifierState) caps.classList.toggle('show', e.getModifierState('CapsLock')); }); });

      // login biometrik: tombol hanya tampil di HP yang sudah diaktifkan lewat menu Akun
      var bio = document.getElementById('mBio');
      MS.bio.siap().then(function (bisa) {
        var d = MS.bio.ingatan();
        if (!bisa || !d) return;
        bio.querySelector('.ikb').innerHTML = MS.ikon('absen');
        bio.title = 'Masuk sebagai ' + d.nama;
        bio.setAttribute('aria-label', 'Masuk dengan biometrik sebagai ' + d.nama);
        bio.hidden = false;
      });
      bio.addEventListener('click', function () {
        if (bio.disabled || btn.disabled) return;
        MS.alertHapus(al);
        MS.tombolMuat(bio, true, 'Menunggu verifikasi…');
        MS.bio.masuk().then(function (r) {
          if (r.ok) { MS.sesiHapus(); MS.tombolMuat(bio, true, 'Berhasil'); location.replace('home'); return; }
          MS.tombolMuat(bio, false, 'Masuk dengan biometrik');
          MS.alertSet(al, 'err', r.pesan || 'Login biometrik gagal. Gunakan password.');
          if (!MS.bio.ingatan()) { bio.hidden = true; (u.value ? p : u).focus(); }
        });
      });

      f.addEventListener('submit', function (e) {
        e.preventDefault();
        MS.alertHapus(al);
        if (MS.tandaiKosong([u, p]) || btn.disabled) return;
        try { if (ingat.checked) localStorage.setItem(KEY, u.value.trim()); else localStorage.removeItem(KEY); } catch (err) {}
        MS.tombolMuat(btn, true, 'Memproses…');
        MS.api('masuk', { username: u.value.trim(), password: p.value }).then(function (r) {
          if (r.ok) { MS.tombolMuat(btn, true, 'Berhasil'); location.replace('home'); return; }
          MS.tombolMuat(btn, false, 'Masuk');
          MS.alertSet(al, 'err', r.pesan || 'Gagal masuk.');
          p.value = ''; p.focus();
        });
      });
    })();
  </script>
</body>
</html>
