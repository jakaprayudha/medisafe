<?php $judul = 'Profil'; $warnaTema = '#f6f9fb'; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-akun">
  <div class="m-app dalam">
    <header class="pb-kepala pa-kepala">
      <img class="pb-logo" src="icons/icon-192.png" alt="Medisafe">
      <h1 class="pa-judul">Profil</h1>
    </header>

    <main class="pb-isi">
      <!-- kartu profil -->
      <section class="pa-profil">
        <div class="pa-avatar" id="mAvatar">·</div>
        <b class="pa-nama" id="mNama"><span class="m-skel" style="width:160px"></span></b>
        <span class="pa-peran" id="mRole">…</span>
        <span class="pa-klinik" id="mKlinik">&nbsp;</span>
        <div class="pa-info">
          <div><small>Username</small><b id="mUser">–</b></div>
          <div><small>Jabatan</small><b id="mJabatan">–</b></div>
          <div><small>NIP</small><b id="mNip">–</b></div>
        </div>
      </section>

      <!-- izin aplikasi -->
      <h2 class="pb-seksi">Izin aplikasi</h2>
      <div class="pa-kartu" id="mIzin">
        <div class="pa-baris" data-izin="kamera">
          <span class="pa-ikon biru" data-ik="kamera"></span>
          <span class="pa-teks"><b>Kamera</b><small>Foto absensi &amp; verifikasi wajah</small></span>
          <span class="pa-status"></span>
        </div>
        <div class="pa-baris" data-izin="lokasi">
          <span class="pa-ikon hijau" data-ik="lokasi"></span>
          <span class="pa-teks"><b>Lokasi</b><small>Memastikan absen dari lokasi klinik</small></span>
          <span class="pa-status"></span>
        </div>
        <div class="pa-baris" data-izin="notifikasi">
          <span class="pa-ikon kuning" data-ik="lonceng"></span>
          <span class="pa-teks"><b>Notifikasi</b><small>Pengingat absen &amp; info penting</small></span>
          <span class="pa-status"></span>
        </div>
      </div>
      <p class="pa-catatan" id="mIzinCatatan" hidden></p>

      <!-- akun & keamanan -->
      <h2 class="pb-seksi">Akun &amp; keamanan</h2>
      <div class="pa-kartu">
        <button type="button" class="pa-baris pa-link" id="mGantiPw">
          <span class="pa-ikon ungu" data-ik="kunci"></span>
          <span class="pa-teks"><b>Ganti password</b><small>Wajib memasukkan password lama</small></span>
          <span class="pa-panah" data-ik="panah"></span>
        </button>
        <button type="button" class="pa-baris pa-link" id="mBio" hidden>
          <span class="pa-ikon hijau" data-ik="absen"></span>
          <span class="pa-teks"><b>Masuk dengan biometrik</b><small id="mBioKet">Sidik jari, wajah, atau PIN HP</small></span>
          <span class="pa-status" id="mBioStatus"></span>
        </button>
        <a class="pa-baris pa-link" href="saya">
          <span class="pa-ikon biru" data-ik="cuti"></span>
          <span class="pa-teks"><b>Cuti, jadwal &amp; slip gaji</b><small>Ajukan cuti, lihat jadwal dan slip</small></span>
          <span class="pa-panah" data-ik="panah"></span>
        </a>
      </div>

      <!-- aplikasi -->
      <h2 class="pb-seksi">Aplikasi</h2>
      <div class="pa-kartu">
        <button type="button" class="pa-baris pa-link m-pasang" id="mPasang">
          <span class="pa-ikon hijau" data-ik="unduh"></span>
          <span class="pa-teks"><b>Pasang aplikasi di HP</b><small>Buka langsung dari layar utama</small></span>
          <span class="pa-panah" data-ik="panah"></span>
        </button>
        <button type="button" class="pa-baris pa-link" id="mPerbarui">
          <span class="pa-ikon kuning" data-ik="segarkan"></span>
          <span class="pa-teks"><b>Perbarui aplikasi</b><small>Muat ulang tampilan versi terbaru</small></span>
          <span class="pa-panah" data-ik="panah"></span>
        </button>
      </div>

      <button type="button" class="pa-keluar" id="mKeluar"></button>
      <p class="m-foot">Medisafe Mobile · versi <?= htmlspecialchars($v) ?></p>
    </main>
  </div>

  <!-- lembar ganti password -->
  <div class="pa-lapis" id="mLapis" hidden></div>
  <form class="pa-lembar" id="mFormPw" novalidate hidden aria-labelledby="mPwJudul" role="dialog" aria-modal="true">
    <div class="pa-lembar-pegangan"></div>
    <div class="pa-lembar-atas">
      <h2 id="mPwJudul">Ganti password</h2>
      <button type="button" class="pb-tombol" id="mPwTutup" aria-label="Tutup"></button>
    </div>
    <input type="text" name="username" autocomplete="username" id="mPwUser" hidden>
    <div class="pm-field"><label class="pm-sr" for="pwLama">Password lama</label>
      <div class="pm-input"><span class="pm-ikon" data-ik="kunci"></span><input type="password" id="pwLama" placeholder="Password lama" autocomplete="current-password" required></div></div>
    <div class="pm-field"><label class="pm-sr" for="pwBaru">Password baru</label>
      <div class="pm-input"><span class="pm-ikon" data-ik="kunci"></span><input type="password" id="pwBaru" placeholder="Password baru" autocomplete="new-password" required></div></div>
    <div class="pm-field"><label class="pm-sr" for="pwUlang">Ulangi password baru</label>
      <div class="pm-input"><span class="pm-ikon" data-ik="kunci"></span><input type="password" id="pwUlang" placeholder="Ulangi password baru" autocomplete="new-password" required></div></div>
    <ul class="pa-syarat" id="mSyarat">
      <li data-s="panjang">Minimal 8 karakter</li>
      <li data-s="besar">Huruf besar &amp; kecil</li>
      <li data-s="angka">Angka</li>
      <li data-s="khusus">Karakter khusus (*#$!&amp;)</li>
    </ul>
    <div class="m-alert" id="mPwAlert" role="alert"></div>
    <button type="submit" class="m-btn pm-btn" id="mPwBtn"><span class="m-spin"></span><span class="t">Simpan password</span></button>
  </form>

  <!-- lembar login biometrik -->
  <div class="pa-lapis" id="mBioLapis" hidden></div>
  <form class="pa-lembar" id="mFormBio" novalidate hidden aria-labelledby="mBioJudul" role="dialog" aria-modal="true">
    <div class="pa-lembar-pegangan"></div>
    <div class="pa-lembar-atas">
      <h2 id="mBioJudul">Masuk dengan biometrik</h2>
      <button type="button" class="pb-tombol" id="mBioTutup" aria-label="Tutup"></button>
    </div>
    <div id="mBioAktif">
      <p class="pa-bio-ket">Masuk berikutnya cukup dengan sidik jari, wajah, atau PIN HP ini. Datanya tetap di HP dan tidak dikirim ke Medisafe.</p>
      <p class="pa-catatan pa-bio-awas">Jangan aktifkan di HP yang dipakai bersama. Siapa pun yang sidik jari, wajah, atau PIN-nya terdaftar di HP ini bisa masuk ke akun Anda.</p>
      <input type="text" name="username" autocomplete="username" id="mBioUser" hidden>
      <div class="pm-field"><label class="pm-sr" for="bioPw">Password Anda</label>
        <div class="pm-input"><span class="pm-ikon" data-ik="kunci"></span><input type="password" id="bioPw" placeholder="Password Anda" autocomplete="current-password" enterkeyhint="go" required></div></div>
      <div class="m-alert" id="mBioAlert" role="alert"></div>
      <button type="submit" class="m-btn pm-btn" id="mBioBtn"><span class="m-spin"></span><span class="t">Aktifkan di HP ini</span></button>
    </div>
    <div class="pa-bio-daftar" id="mBioDaftar"></div>
  </form>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="assets/biometrik.js?v=<?= $v ?>"></script>
  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      document.querySelectorAll('[data-ik]').forEach(function (el) { el.innerHTML = MS.ikon(el.getAttribute('data-ik'), 'ik', el.classList.contains('pa-ikon') ? 'duotone' : ''); });
      $('mPwTutup').innerHTML = MS.ikon('tutup');
      $('mKeluar').innerHTML = MS.ikon('keluar') + 'Keluar dari akun';

      MS.halaman('akun').then(function (x) {
        if (!x) return;
        $('mNama').textContent = x.nama || x.username;
        $('mAvatar').textContent = (x.nama || x.username || '?').replace(/^(dr|drg|ns|apt|bd)\.?\s+/i, '').charAt(0).toUpperCase();
        $('mRole').textContent = x.role || '-';
        $('mKlinik').textContent = x.klinik || 'Medisafe';
        $('mUser').textContent = x.username;
        $('mPwUser').value = x.username;
        $('mBioUser').value = x.username;
      });
      MS.hrd('saya').then(function (r) {
        if (!r.success || !r.terdaftar || !r.pegawai) return;
        $('mJabatan').textContent = r.pegawai.jabatan || '–';
        $('mNip').textContent = r.pegawai.nip || '–';
      });

      // ---------- izin kamera, lokasi, notifikasi ----------
      var catatan = $('mIzinCatatan');
      var standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
      var ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
      var CARA_BUKA = 'Izin diblokir. Buka pengaturan situs di browser (ikon gembok di bilah alamat) atau Pengaturan HP → Aplikasi → Medisafe → Izin, lalu izinkan kembali.';

      function status(nama) {
        // hasil: 'granted' | 'denied' | 'prompt' | 'unsupported' | 'install' (iOS: notifikasi hanya untuk aplikasi terpasang)
        if (nama === 'notifikasi') {
          if (!('Notification' in window)) return Promise.resolve(ios && !standalone ? 'install' : 'unsupported');
          return Promise.resolve(Notification.permission === 'default' ? 'prompt' : Notification.permission);
        }
        if (nama === 'kamera' && !(navigator.mediaDevices && navigator.mediaDevices.getUserMedia)) return Promise.resolve('unsupported');
        if (nama === 'lokasi' && !navigator.geolocation) return Promise.resolve('unsupported');
        if (!navigator.permissions || !navigator.permissions.query) return Promise.resolve('prompt');
        return navigator.permissions.query({ name: nama === 'kamera' ? 'camera' : 'geolocation' })
          .then(function (p) { return p.state; }, function () { return 'prompt'; });
      }
      function minta(nama) {
        if (nama === 'kamera') {
          return navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false })
            .then(function (s) { s.getTracks().forEach(function (t) { t.stop(); }); return 'granted'; }, function (e) { return e && e.name === 'NotAllowedError' ? 'denied' : 'error'; });
        }
        if (nama === 'lokasi') {
          return new Promise(function (ok) {
            navigator.geolocation.getCurrentPosition(function () { ok('granted'); }, function (e) { ok(e.code === 1 ? 'denied' : 'error'); }, { timeout: 15000, maximumAge: 60000 });
          });
        }
        return Notification.requestPermission().then(function (h) {
          if (h === 'granted' && navigator.serviceWorker) {
            navigator.serviceWorker.ready.then(function (reg) { reg.showNotification('Medisafe', { body: 'Notifikasi aktif. Anda akan menerima pengingat dari aplikasi.', icon: 'icons/icon-192.png', badge: 'icons/icon-192.png' }); });
          }
          return h === 'default' ? 'prompt' : h;
        });
      }
      function tampil(baris, st) {
        var el = baris.querySelector('.pa-status'), nama = baris.getAttribute('data-izin');
        var peta = {
          granted: '<span class="pa-pil ok">Aktif</span>',
          denied: '<button type="button" class="pa-pil blok">Diblokir</button>',
          unsupported: '<span class="pa-pil abu">Tidak didukung</span>',
          install: '<button type="button" class="pa-pil abu">Pasang dulu</button>',
          error: '<button type="button" class="pa-aktifkan">Coba lagi</button>',
          prompt: '<button type="button" class="pa-aktifkan">Aktifkan</button>'
        };
        el.innerHTML = peta[st] || peta.prompt;
        var b = el.querySelector('button');
        if (!b) return;
        b.onclick = function () {
          if (st === 'denied') { catatan.textContent = CARA_BUKA; catatan.hidden = false; return; }
          if (st === 'install') { catatan.textContent = 'Di iPhone, notifikasi hanya bisa diaktifkan setelah aplikasi dipasang: ketuk Bagikan → Tambahkan ke Layar Utama, lalu buka Medisafe dari layar utama.'; catatan.hidden = false; return; }
          b.disabled = true; b.textContent = 'Meminta…';
          minta(nama).then(function (h) {
            tampil(baris, h);
            if (h === 'granted') MS.toast('Izin ' + baris.querySelector('b').textContent.toLowerCase() + ' aktif.', 'ok');
            else if (h === 'denied') { catatan.textContent = CARA_BUKA; catatan.hidden = false; }
            else if (h === 'error') MS.toast(nama === 'lokasi' ? 'Lokasi belum didapat. Pastikan GPS menyala.' : 'Kamera tidak dapat dibuka.', 'err');
          });
        };
      }
      function muatIzin() {
        document.querySelectorAll('[data-izin]').forEach(function (baris) {
          status(baris.getAttribute('data-izin')).then(function (st) { tampil(baris, st); });
        });
      }
      muatIzin();
      // kembali dari pengaturan HP -> perbarui status
      document.addEventListener('visibilitychange', function () { if (!document.hidden) muatIzin(); });

      // ---------- ganti password ----------
      var lapis = $('mLapis'), lembar = $('mFormPw'), al = $('mPwAlert'), btn = $('mPwBtn');
      var pl = $('pwLama'), pb = $('pwBaru'), pu = $('pwUlang');
      function buka() {
        lapis.hidden = false; lembar.hidden = false;
        requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); });
      }
      function tutup() {
        lapis.classList.remove('buka'); lembar.classList.remove('buka');
        setTimeout(function () { lapis.hidden = true; lembar.hidden = true; lembar.reset(); MS.alertHapus(al); cekSyarat(); }, 220);
      }
      $('mGantiPw').addEventListener('click', buka);
      $('mPwTutup').addEventListener('click', tutup);
      lapis.addEventListener('click', tutup);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !lembar.hidden) tutup(); });
      function cekSyarat() {
        var v = pb.value, s = { panjang: v.length >= 8, besar: /[a-z]/.test(v) && /[A-Z]/.test(v), angka: /\d/.test(v), khusus: /[^A-Za-z0-9]/.test(v) };
        document.querySelectorAll('#mSyarat li').forEach(function (li) { li.classList.toggle('ok', !!s[li.getAttribute('data-s')]); });
      }
      pb.addEventListener('input', cekSyarat);
      lembar.addEventListener('submit', function (e) {
        e.preventDefault();
        MS.alertHapus(al);
        if (MS.tandaiKosong([pl, pb, pu]) || btn.disabled) return;
        if (pb.value !== pu.value) { MS.alertSet(al, 'err', 'Konfirmasi password baru tidak sama.'); return; }
        MS.tombolMuat(btn, true, 'Menyimpan…');
        MS.api('ganti_password', { lama: pl.value, baru: pb.value, ulang: pu.value }).then(function (r) {
          MS.tombolMuat(btn, false, 'Simpan password');
          if (r.ok) {
            var adaBio = !!MS.bio.ingatan() || BIO.length;
            MS.bio.lupakan(); // server mencabut semua perangkat saat password diganti
            tutup(); muatBio();
            MS.toast((r.pesan || 'Password berhasil diganti.') + (adaBio ? ' Aktifkan lagi login biometrik.' : ''), 'ok');
            return;
          }
          MS.alertSet(al, 'err', r.pesan || 'Gagal mengganti password.');
        });
      });

      // ---------- login biometrik ----------
      var BIO = [], bl = $('mBioLapis'), bf = $('mFormBio'), bp = $('bioPw'), ba = $('mBioAlert'), bb = $('mBioBtn');
      function tglBio(t) { var d = new Date(String(t || '').replace(' ', 'T')); return isNaN(d) ? '' : d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }); }
      function muatBio() {
        return Promise.all([MS.bio.siap(), MS.api('bio_perangkat', {}), MS.bio.sidik()]).then(function (h) {
          var bisa = h[0], r = h[1], ini = h[2];
          if (!r.ok || (!r.boleh && !r.perangkat.length)) { $('mBio').hidden = true; return; }
          BIO = r.perangkat;
          var aktif = BIO.some(function (x) { return x.sidik === ini; });
          if (ini && !aktif && MS.bio.ingatan().nama === $('mNama').textContent) MS.bio.lupakan(); // sudah dicabut dari tempat lain
          $('mBio').hidden = !bisa && !BIO.length;
          $('mBioStatus').innerHTML = aktif ? '<span class="pa-pil ok">Aktif</span>' : '<span class="pa-pil' + (bisa ? ' biru' : ' abu') + '">' + (bisa ? 'Aktifkan' : BIO.length + ' HP') + '</span>';
          $('mBioAktif').hidden = aktif || !bisa || !r.boleh;
          $('mBioDaftar').innerHTML = !BIO.length ? '' : '<h3>Aktif di</h3>' + BIO.map(function (x) {
            return '<div class="pa-baris"><span class="pa-teks"><b>' + MS.esc(x.nama) + (x.sidik === ini ? ' (HP ini)' : '') + '</b><small>' + (x.dipakai ? 'Terakhir masuk ' + tglBio(x.dipakai) : 'Diaktifkan ' + tglBio(x.dibuat)) + '</small></span>'
              + '<button type="button" class="pa-pil blok" data-cabut="' + x.id + '" aria-label="Matikan login biometrik di ' + MS.esc(x.nama) + '">Matikan</button></div>';
          }).join('');
          $('mBioDaftar').querySelectorAll('[data-cabut]').forEach(function (b) {
            b.onclick = function () {
              var x = BIO.filter(function (y) { return String(y.id) === b.getAttribute('data-cabut'); })[0];
              b.disabled = true;
              MS.api('bio_hapus', { id: x.id }).then(function (r) {
                MS.toast(r.pesan, r.ok ? 'ok' : 'err');
                if (r.ok && x.sidik === ini) MS.bio.lupakan();
                if (r.ok && BIO.length === 1) tutupBio();
                muatBio();
              });
            };
          });
        });
      }
      muatBio();
      function tutupBio() {
        if (bb.disabled) return;
        bl.classList.remove('buka'); bf.classList.remove('buka');
        setTimeout(function () { bl.hidden = true; bf.hidden = true; bp.value = ''; MS.alertHapus(ba); }, 220);
      }
      $('mBioTutup').innerHTML = MS.ikon('tutup');
      $('mBio').addEventListener('click', function () {
        bl.hidden = false; bf.hidden = false;
        requestAnimationFrame(function () { bl.classList.add('buka'); bf.classList.add('buka'); });
      });
      $('mBioTutup').addEventListener('click', tutupBio);
      bl.addEventListener('click', tutupBio);
      document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !bf.hidden) tutupBio(); });
      bf.addEventListener('submit', function (e) {
        e.preventDefault();
        MS.alertHapus(ba);
        if ($('mBioAktif').hidden || bb.disabled || MS.tandaiKosong([bp])) return;
        MS.tombolMuat(bb, true, 'Menunggu verifikasi…');
        MS.bio.aktifkan(bp.value).then(function (r) {
          MS.tombolMuat(bb, false, 'Aktifkan di HP ini');
          if (!r.ok) { MS.alertSet(ba, 'err', r.pesan || 'Login biometrik gagal diaktifkan.'); return; }
          tutupBio(); muatBio();
          MS.toast(r.pesan, 'ok');
        });
      });

      // ---------- perbarui aplikasi: hapus cache tampilan lalu muat ulang ----------
      $('mPerbarui').addEventListener('click', function () {
        var tugas = [];
        if (window.caches) tugas.push(caches.keys().then(function (ks) { return Promise.all(ks.filter(function (k) { return k.indexOf('ms-mobile-') === 0; }).map(function (k) { return caches.delete(k); })); }));
        if (navigator.serviceWorker) tugas.push(navigator.serviceWorker.getRegistration().then(function (r) { return r && r.update(); }));
        MS.toast('Memperbarui aplikasi…');
        Promise.all(tugas).catch(function () {}).then(function () { location.reload(); });
      });

      $('mKeluar').addEventListener('click', function () {
        if (!confirm('Keluar dari akun?')) return;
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
