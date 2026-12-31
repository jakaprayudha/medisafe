// Panggil antrean loket pendaftaran di mobile. Suara keluar di layar antrean klinik. API sama dengan module/admisi/counter-call di web; daftar: antrean_data.php.
(function () {
  var $ = MK.$, esc = MS.esc, user, R, urut = 0, jam, D, loket = '1', sibuk = false, jeda = 0, KUNCI = 'ms_loket';
  try { loket = (localStorage.getItem(KUNCI) || '1').replace(/\D/g, '') || '1'; } catch (e) {}
  function api(u, d) { return MK.kirim('../controller/queue/' + u, { data: d }); }
  function muat(diam) {
    var id = ++urut; clearTimeout(jam);
    return MK.minta('antrean_data.php').then(function (j) {
      if (id !== urut) return;
      jam = setTimeout(function () { if (!document.hidden && !sibuk) muat(true); else jam = setTimeout(function () { muat(true); }, 5000); }, 15000);
      if (!j.ok) { if (!diam || !D) MK.gagal(j.pesan || j.message, muat); return; }
      D = j; $('kSub').textContent = MK.jam(); gambar();
    });
  }
  function kini() { return D.dipanggil.filter(function (x) { return String(x.loket) === loket; }).pop(); }
  function gambar() {
    var k = kini(), lain = D.dipanggil.filter(function (x) { return x !== k; }), berikut = D.menunggu[0], tunggu = Date.now() < jeda;
    $('kIsi').innerHTML = '<button type="button" class="pd-baris gj-loket" id="nLoket"><span><b>Loket ' + esc(loket) + '</b><small>Nomor loket yang disebut di panggilan</small></span><em>Ubah</em></button>'
      + '<section class="ph-panel pdf-tiket">' + (k ? '<span>Sedang dilayani</span><strong>' + esc(k.no) + '</strong>' + (k.nama ? '<small>' + esc(k.nama) + '</small>' : '') + '<div class="pk-dua"><button type="button" id="nUlang"' + (tunggu ? ' disabled' : '') + '>' + (tunggu ? 'Menunggu suara…' : 'Panggil ulang') + '</button><button type="button" id="nSelesai">Selesai</button></div>' : '<span>Belum ada nomor yang dilayani di loket ini</span>')
      + (berikut ? '<button type="button" class="m-btn pm-btn" id="nBerikut">' + (k ? 'Selesai, panggil ' : 'Panggil ') + esc(berikut.no) + '</button>' : '') + '</section>'
      + '<p class="pl-jumlah">' + MD.ang(D.menunggu.length) + ' menunggu, ' + MD.ang(D.selesai) + ' selesai hari ini</p>'
      + (D.menunggu.length ? '<div class="pl-baris">' + D.menunggu.map(function (x) { return '<button type="button" class="kl-minta" data-id="' + x.id + '"><span><b>' + esc(x.no) + '</b><em>Panggil</em></span>' + (x.nama ? '<small>' + esc(x.nama) + '</small>' : '') + '</button>'; }).join('') + '</div>' : MK.kosong('antrean', 'Tidak ada nomor yang menunggu.'))
      + (lain.length ? MD.panel('Dilayani loket lain', lain.map(function (x) { return '<div class="pd-baris"><span><b>' + esc(x.no) + '</b><small>' + esc(x.nama || '') + '</small></span><em>Loket ' + esc(x.loket || '-') + '</em></div>'; }).join('')) : '');
    var on = function (id, f) { if ($(id)) $(id).onclick = f; };
    on('nLoket', aturLoket); on('nUlang', function () { panggil(k); });
    on('nSelesai', function () { kerja(function () { return api('finishCall', { idAntri: k.id }); }, k.no + ' selesai.'); });
    on('nBerikut', function () { lanjut(k, berikut); });
    $('kIsi').querySelectorAll('[data-id]').forEach(function (b) { b.onclick = function () { lanjut(kini(), D.menunggu.filter(function (x) { return String(x.id) === b.getAttribute('data-id'); })[0]); }; });
  }
  function kerja(buat, pesan) {
    if (sibuk) return; sibuk = true; $('kIsi').classList.add('memuat');
    return buat().then(function (h) { sibuk = false; $('kIsi').classList.remove('memuat'); MS.toast(h.ok ? pesan : h.pesan || 'Gagal memproses antrean.', h.ok ? 'ok' : 'err'); return muat(true); });
  }
  function suara(x) { return api('admisiCall', { type: 'call', nomor: x.no, loket: 'pendaftaran', name: x.nama, id: loket, idAntri: x.id }).then(function (h) { if (h.ok) { jeda = Date.now() + 8000; setTimeout(function () { if (D && !sibuk && $('nUlang')) gambar(); }, 8100); } return h; }); }
  function panggil(x) { kerja(function () { return suara(x); }, 'Memanggil ' + x.no + '.'); }
  // satu loket melayani satu nomor: nomor yang sedang dilayani diselesaikan lebih dulu
  function lanjut(k, x) {
    if (!x) return;
    kerja(function () { return (k ? api('finishCall', { idAntri: k.id }) : Promise.resolve({ ok: true })).then(function (h) { return h.ok ? suara(x) : h; }); }, 'Memanggil ' + x.no + ' ke loket ' + loket + '.');
  }
  function aturLoket() {
    ML.buka('Nomor loket', ML.isian('Loket', 'loket', loket, { mode: 'numeric', maks: 2, wajib: 1, ket: 'Tersimpan di perangkat ini.' }) + ML.peringatan() + ML.tombol('Simpan'), function (F) {
      var v = ML.nilai(F).loket; if (!/^[1-9]\d?$/.test(v)) return ML.salah(F, 'loket', 'Isi angka 1 sampai 99.');
      loket = v; try { localStorage.setItem(KUNCI, v); } catch (e) {} ML.tutup(); gambar();
    });
  }
  document.addEventListener('visibilitychange', function () { if (!document.hidden && D && !sibuk) muat(true); });
  R = MK.mulai({
    menu: 'panggil', tolak: 'Akun Anda tidak punya akses untuk memanggil antrean loket.', izin: function (u) { return u.kelola && u.kelola.loket && u.kelola.loket.panggil; },
    gambar: function (q, u) { user = u; MK.kepala('Panggil antrean', user.klinik, ['segarkan', 'Muat ulang', function () { muat(); }]); $('kIsi').innerHTML = MD.rangka(2); muat(); }
  });
})();
