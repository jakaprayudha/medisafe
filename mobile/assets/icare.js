/*
 * Riwayat iCare BPJS di dalam aplikasi (layar penuh, bukan tab baru).
 * BPJS hanya memberi alamat halaman riwayat bertoken (bukan datanya), jadi halamannya dimuat dalam bingkai.
 * MS.icare({ id: id_visit, sub: 'nama · RM', lanjut: function })  lanjut: tombol "Lanjut ke rekam medis" (dari antrean).
 */
(function () {
  'use strict';
  var esc = MS.esc, terbuka = false;

  MS.icare = function (o) {
    if (terbuka) return;
    terbuka = true;
    var asal = document.activeElement, setelah = null, sudah = false, jam = 0, w = document.createElement('div');
    w.className = 'ic-layar'; w.setAttribute('role', 'dialog'); w.setAttribute('aria-modal', 'true'); w.setAttribute('aria-label', 'Riwayat iCare BPJS');
    w.innerHTML = '<header class="pt-kepala"><button type="button" class="pb-tombol ic-tutup" aria-label="Tutup iCare">' + MS.ikon('kembali') + '</button>'
      + '<div class="pq-judul"><h1>Riwayat iCare BPJS</h1><small>' + esc(o.sub || '') + '</small></div>'
      + '<button type="button" class="pb-tombol ic-ulang" aria-label="Muat ulang">' + MS.ikon('segarkan') + '</button></header>'
      + '<div class="pt-bingkai"><div class="pt-muat" role="status"><div><span class="m-spin"></span><p>Memuat riwayat dari BPJS…</p></div></div></div>'
      + '<footer class="ic-kaki"><p hidden>Riwayat tidak tampil? <a target="_blank" rel="noopener noreferrer">Buka di browser</a></p>'
      + (o.lanjut ? '<button type="button" class="m-btn pm-btn ic-lanjut">Lanjut ke rekam medis</button>' : '') + '</footer>';
    var wadah = w.querySelector('.pt-bingkai'), muat = w.querySelector('.pt-muat'), bantu = w.querySelector('.ic-kaki p'), ulang = w.querySelector('.ic-ulang'), lanjut = w.querySelector('.ic-lanjut');
    var tunggu = muat.innerHTML;
    document.body.appendChild(w);
    document.documentElement.classList.add('ic-buka');
    // tombol kembali HP menutup layar ini, bukan meninggalkan halaman
    history.pushState({ icare: 1 }, '');
    window.addEventListener('popstate', hilang);
    document.addEventListener('keydown', kunci);
    requestAnimationFrame(function () { requestAnimationFrame(function () { w.classList.add('buka'); }); });
    w.querySelector('.ic-tutup').focus({ preventScroll: true });

    function bersih() { clearTimeout(jam); var f = wadah.querySelector('iframe'); if (f) f.remove(); }
    function hilang() {
      if (sudah) return;
      sudah = true; terbuka = false;
      bersih();
      window.removeEventListener('popstate', hilang);
      document.removeEventListener('keydown', kunci);
      document.documentElement.classList.remove('ic-buka');
      if (setelah) return setelah();
      w.classList.remove('buka');
      setTimeout(function () { w.remove(); }, 240);
      if (asal && document.contains(asal)) try { asal.focus({ preventScroll: true }); } catch (e) {}
    }
    // bingkai dilepas dulu supaya riwayat navigasi di dalamnya tidak ikut dihitung oleh history.back()
    function tutup(lalu) { setelah = lalu || null; bersih(); history.back(); }
    function kunci(e) { if (e.key === 'Escape') tutup(); }

    function gagal(pesan) {
      muat.hidden = false;
      muat.innerHTML = '<div class="ic-gagal">' + MS.ikon('awas', 'ik', 'fill') + '<b>iCare tidak dapat diakses</b><p>' + esc(pesan) + '</p><button type="button" class="pa-aktifkan">Coba lagi</button></div>';
      muat.querySelector('button').onclick = ambil;
      if (lanjut) lanjut.textContent = 'Lanjut tanpa iCare';
    }
    function ambil() {
      bersih();
      muat.hidden = false; muat.innerHTML = tunggu; bantu.hidden = true; ulang.disabled = true;
      // alamat bertoken selalu diminta baru, termasuk saat muat ulang
      MS.minta('../controller/admisi/services/validateicare.php', { data: { id: o.id } }).then(function (x) {
        if (sudah) return;
        ulang.disabled = false;
        var url = x.success && x.message && x.message.data ? x.message.data.url : null;
        if (!url || !/^https?:\/\//i.test(url)) return gagal((x.message && x.message.message) || (typeof x.message === 'string' && x.message) || x.pesan || 'Coba beberapa saat lagi.');
        if (lanjut) lanjut.textContent = 'Lanjut ke rekam medis';
        bantu.querySelector('a').href = url;
        var f = document.createElement('iframe');
        f.title = 'Riwayat iCare BPJS';
        // halaman BPJS tetap berfungsi penuh, tetapi tidak boleh memindahkan aplikasi ke halaman lain
        f.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-forms allow-popups allow-popups-to-escape-sandbox allow-modals allow-downloads');
        function tampil() { clearTimeout(jam); f.classList.add('siap'); muat.hidden = true; bantu.hidden = false; }
        f.onload = tampil;
        f.src = url;
        wadah.appendChild(f);
        jam = setTimeout(function () { bantu.hidden = false; }, 8000);
      });
    }
    w.querySelector('.ic-tutup').onclick = function () { tutup(); };
    ulang.onclick = ambil;
    if (lanjut) lanjut.onclick = function () { tutup(o.lanjut); };
    ambil();
  };
})();
