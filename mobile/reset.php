<?php $judul = 'Lupa Password'; require __DIR__ . '/_kepala.php'; ?>
<body>
  <div class="m-app">
    <header class="m-hero">
      <div class="m-brand">
        <img src="icons/icon-192.png" alt="">
        <div><b>Medisafe</b><small>Keamanan Akun</small></div>
      </div>
      <h1>Lupa password?</h1>
      <p>Akses akun Anda kembali dengan aman.</p>
    </header>

    <main class="m-body">
      <div class="m-card">
        <h2>Atur ulang password</h2>
        <p class="m-sub">Masukkan username Anda.</p>

        <div class="m-note">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10" /><path d="M12 16v-4M12 8h.01" /></svg>
          <div>Demi keamanan data pasien, password baru dibuat oleh <b>admin klinik Anda</b> lewat menu User. Permintaan Anda akan dicatat, lalu hubungi admin untuk mendapatkan password baru.</div>
        </div>

        <form id="mForm" novalidate>
          <div class="m-field">
            <label for="username">Username</label>
            <div class="m-input">
              <svg class="lead" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" /></svg>
              <input type="text" id="username" name="username" placeholder="Masukkan username" autocomplete="username" autocapitalize="none" autocorrect="off" spellcheck="false" enterkeyhint="send" required>
            </div>
          </div>

          <div class="m-alert" id="mAlert" role="alert"></div>

          <button type="submit" class="m-btn" id="mBtn"><span class="m-spin"></span><span class="t">Kirim permintaan</span></button>
        </form>

        <p class="m-link-center">Sudah ingat password? <a href="./">Kembali ke Masuk</a></p>
      </div>
    </main>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var f = document.getElementById('mForm'), u = document.getElementById('username');
      var btn = document.getElementById('mBtn'), al = document.getElementById('mAlert');
      try { var s = localStorage.getItem('medisafe_remember_user'); if (s) u.value = s; } catch (e) {}
      u.focus();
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
