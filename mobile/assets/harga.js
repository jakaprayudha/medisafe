// Cek harga (kasir): cari tarif tindakan dan harga jual obat. Hanya lihat. Data: harga_data.php.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc, D = null, jenis = 'tindakan', q = '', batas = 60;
  function galat(pesan, ulang) { $('kIsi').innerHTML = MD.galat(pesan, 'x'); $('kIsi').querySelector('[data-ulang]').onclick = ulang; }
  function muat() {
    $('kIsi').innerHTML = MD.rangka(2);
    MS.minta('harga_data.php').then(function (j) {
      if (j.kode === 401) { MS.sesiHapus(); location.replace('./'); return; }
      if (!j.ok) return galat(j.pesan || 'Daftar harga gagal dimuat.', muat);
      D = j;
      $('kIsi').innerHTML = '<div class="pl-tab" id="hTab" role="tablist" style="margin-top:0"><button type="button" role="tab" data-j="tindakan">Tindakan</button><button type="button" role="tab" data-j="obat">Obat</button></div>'
        + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari</span><input type="search" id="hCari" autocomplete="off" enterkeyhint="search"></label><div id="hDaftar"></div>';
      $('hTab').onclick = function (e) { var b = e.target.closest('[data-j]'); if (b) { jenis = b.getAttribute('data-j'); batas = 60; tampil(); } };
      $('hCari').oninput = function () { q = this.value.trim().toLowerCase(); batas = 60; tampil(); };
      tampil();
    });
  }
  function tampil() {
    var kata = q.split(/\s+/), cocok = function (x) { var t = (x.nama + ' ' + (x.ket || '')).toLowerCase(); return kata.every(function (w) { return t.indexOf(w) >= 0; }); };
    var a = D[jenis].filter(cocok), lain = jenis === 'obat' ? 'tindakan' : 'obat', n = q && !a.length ? D[lain].filter(cocok).length : 0;
    $('hTab').querySelectorAll('button').forEach(function (b) { var s = b.getAttribute('data-j') === jenis; b.classList.toggle('aktif', s); b.setAttribute('aria-selected', s); });
    $('hCari').placeholder = jenis === 'obat' ? 'Cari nama obat' : 'Cari nama tindakan';
    if (!a.length) {
      $('hDaftar').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(q ? 'cari' : 'tagihan') + '<p>' + (q ? 'Tidak ada ' + jenis + ' yang cocok.' : jenis === 'obat' ? 'Belum ada obat aktif di klinik ini.' : 'Belum ada tarif aktif. Tarif diatur admin klinik.') + '</p>' + (n ? '<button type="button" class="pa-aktifkan" id="hLain">Lihat ' + n + ' di ' + (lain === 'obat' ? 'Obat' : 'Tindakan') + '</button>' : '') + '</div>';
      if (n) $('hLain').onclick = function () { jenis = lain; batas = 60; tampil(); };
      return;
    }
    $('hDaftar').innerHTML = '<p class="pl-jumlah">' + MD.ang(a.length) + ' ' + jenis + '</p><div class="pl-baris">' + a.slice(0, batas).map(function (x) {
      return '<div class="pd-baris"><span><b>' + esc(x.nama) + '</b>' + (x.ket ? '<small>' + esc(x.ket) + '</small>' : '') + '</span><em>' + (x.harga > 0 ? MD.rp(x.harga) : 'Belum diisi') + '</em></div>';
    }).join('') + '</div>' + (a.length > batas ? '<button type="button" class="pl-lagi" id="hLagi">Tampilkan lebih banyak</button>' : '')
      + (jenis === 'obat' ? '<p class="pk-ket">Harga jual saat ini. Tagihan mengikuti harga saat resep dibuat farmasi.</p>' : '');
    if ($('hLagi')) $('hLagi').onclick = function () { batas += 60; tampil(); };
  }
  $('kKembali').innerHTML = MS.ikon('kembali');
  $('kKembali').onclick = function () { if (history.length > 1 && document.referrer.indexOf(location.origin) === 0) history.back(); else location.href = 'home'; };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('harga').then(function (u) {
    if (!u) return galat('Tidak ada koneksi internet.', function () { location.reload(); });
    $('kSub').textContent = u.klinik || ' ';
    if (!u.kelola || !u.kelola.kasir) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke daftar harga. Hubungi admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    muat();
  });
})();
