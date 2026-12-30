<?php $judul = 'Lupa Password'; $warnaTema = '#f3f8fb'; require __DIR__ . '/_kepala.php'; ?>
<body class="p-masuk">
  <div class="m-app">
    <header class="pm-hero kecil">
      <svg class="pm-seni" viewBox="60 30 390 450" fill="none" stroke-width="42" aria-hidden="true"><path d="M326 247V124a60 60 0 0 0-120 0v40h-41a60.500 60.500 0 0 0 0 121h219" stroke="#fff"/><circle cx="405" cy="285" r="21" fill="#fff"/><path d="M384 285h21" stroke="#fff"/><path d="M206 323v63a60 60 0 0 0 120 0v-80" stroke="#fff"/></svg>
      <div class="pm-atas">
        <a class="pm-kembali" href="./" data-mundur aria-label="Kembali ke Masuk"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6" /></svg></a>
        <div class="pm-merek"><img src="icons/icon-192.png" alt=""><span>Medisafe</span></div>
      </div>
      <div class="pm-teks">
        <h1>Lupa password?</h1>
        <p>Password baru dibuat oleh admin klinik Anda.</p>
      </div>
    </header>

    <main class="pm-isi">
      <p class="pm-sapa">Atur ulang akses</p>
      <h2>Kirim permintaan reset</h2>

      <form id="mForm" class="m-form" novalidate>
        <div class="pm-field">
          <label for="username" class="pm-sr">Username</label>
          <div class="pm-input">
            <span class="pm-ikon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" /></svg></span>
            <input type="text" id="username" name="username" placeholder="Username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="send" required>
          </div>
        </div>

        <div class="pm-catatan">
          <span class="pm-ikon kecil"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /></svg></span>
          <div><b>Demi keamanan data pasien</b>, password baru dibuat oleh admin klinik lewat menu User. Permintaan Anda dicatat, lalu hubungi admin untuk mendapatkan password baru.</div>
        </div>

        <div class="m-alert" id="mAlert" role="alert"></div>

        <div class="m-spacer"></div>
        <div class="m-aksi">
          <button type="submit" class="m-btn pm-btn" id="mBtn"><span class="m-spin"></span><span class="t">Kirim permintaan</span></button>
        </div>
        <p class="m-link-center">Sudah ingat password? <a href="./" data-mundur>&nbsp;Masuk</a></p>
      </form>
    </main>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var f = document.getElementById('mForm'), u = document.getElementById('username');
      var btn = document.getElementById('mBtn'), al = document.getElementById('mAlert');
      try { var s = localStorage.getItem('medisafe_remember_user'); if (s) u.value = s; } catch (e) {}
      if (window.matchMedia('(min-width: 600px)').matches) u.focus();
      f.addEventListener('submit', function (e) {
        e.preventDefault();
        MS.alertHapus(al);
        if (MS.tandaiKosong([u]) || btn.disabled) return;
        MS.tombolMuat(btn, true, 'Mengirim…');
        MS.api('reset', { username: u.value.trim() }).then(function (r) {
          MS.tombolMuat(btn, false, 'Kirim permintaan');
          MS.alertSet(al, r.ok ? 'ok' : 'err', r.pesan || 'Gagal mengirim permintaan.');
        });
      });
    })();
  </script>
</body>
</html>
