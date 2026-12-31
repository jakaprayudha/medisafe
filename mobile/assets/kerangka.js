// Potongan bersama halaman mobile satu tampilan (Pendaftaran, Kunjungan, Tiket, Panggil, Faskes, Monitoring): judul, permintaan data, kartu pasien, dan pembuka halaman.
(function () {
  var esc = MS.esc, $ = function (id) { return document.getElementById(id); }, R;

  // sesi habis -> halaman masuk; jaringan / isi bukan JSON -> { status: 'error', galat: true, message }
  function minta(url, o) {
    return MS.minta(url, o).then(function (j) {
      if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); }
      return j && j.galat ? { status: 'error', success: false, galat: true, kode: j.kode, message: j.pesan } : j;
    });
  }
  function kirim(url, o) { return minta(url, o).then(function (j) { return { ok: j.success === true || j.status === 'success' || j.ok === true, pesan: j.message || j.pesan, data: j }; }); }
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || '\u00a0';
    var b = $('kAksi'); b.hidden = !aksi; b.classList.remove('ada');
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang, el) {
    if (!el) document.body.classList.remove('isi-form');
    el = el || $('kIsi'); el.innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); el.querySelector('[data-ulang]').onclick = ulang;
  }
  function kosong(ikon, pesan, tambahan) { return '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(ikon) + '<p>' + pesan + '</p>' + (tambahan || '') + '</div>'; }
  function gabung(a, p) { return a.filter(Boolean).join(p || ', '); }
  function isi(v) { return /[\p{L}\p{N}]/u.test(String(v == null ? '' : v)) ? String(v).trim() : ''; }
  function tgl(t) { t = String(t || '').slice(0, 10); return /^\d{4}-\d\d-\d\d$/.test(t) && t > '1900' && t !== '1970-01-01' ? MD.tgl(t) : ''; }
  function kapan(d, j) { return gabung([String(d).slice(0, 10) === MD.hariIni() ? 'Hari ini' : tgl(d), String(j || '').slice(0, 5)], ' pukul '); }
  function umur(t) {
    var a = String(t || '').slice(0, 10), h = MD.hariIni(); if (!tgl(a) || a > h) return '';
    var b = (h.slice(0, 4) - a.slice(0, 4)) * 12 + (h.slice(5, 7) - a.slice(5, 7)) - (h.slice(8) < a.slice(8) ? 1 : 0);
    return b >= 12 ? Math.floor(b / 12) + ' th' : b + ' bln';
  }
  function kartu(nama, baris) {
    nama = nama || 'Tanpa nama';
    return '<div class="kl-pasien"><span class="pr-foto" aria-hidden="true">' + esc(nama.trim().charAt(0).toUpperCase()) + '</span><div><b>' + esc(nama) + '</b>' + baris.filter(Boolean).map(function (x) { return '<small>' + esc(x) + '</small>'; }).join('') + '</div></div>';
  }
  function kolom(a) { return '<dl class="ks-rinci">' + a.map(function (x) { return '<div><dt>' + x[0] + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl>'; }
  function status(daftar, aktif, atr) {   // [[kunci, label, jumlah, perlu]]
    return daftar.map(function (x) {
      var a = x[0] === aktif;
      return '<button type="button" data-s="' + x[0] + '" aria-pressed="' + a + '" class="' + (a ? 'aktif' : '') + (x[3] && x[2] ? ' perlu' : '') + '"' + (atr || '') + '><b>' + (x[2] == null ? '–' : MD.ang(x[2])) + '</b><span>' + x[1] + '</span></button>';
    }).join('');
  }
  function jam() { return 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }); }
  function tiket(o) {
    var p = new URLSearchParams({ no_antrian: o.no, layanan: o.layanan || 'Pendaftaran Poliklinik', nama: o.nama || '', poli: o.poli || '', dokter: o.dokter || '', embed: '1' });
    ML.cetak('../module/print/e-ticket-admisi.php?' + p, 'Tiket antrean', 260);
  }

  // o: { menu, izin(user) -> nilai akses, tolak, gambar(query, user, akses), induk(query) }
  function mulai(o) {
    var luar = false, user, akses;
    try { luar = document.referrer && new URL(document.referrer).pathname !== location.pathname && /\/mobile\//.test(document.referrer); } catch (e) {}
    R = ML.rute({
      gambar: function (q) {
        var dalam = !!q.toString();
        document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat'); $('kAksi').hidden = true;
        $('kLogo').hidden = dalam; $('kKembali').hidden = !dalam;
        o.gambar(q, user, akses);
      },
      induk: o.induk || function () { return ''; }
    });
    $('kKembali').innerHTML = MS.ikon('kembali');
    // dibuka dari halaman lain di aplikasi: kembali ke halaman itu
    $('kKembali').onclick = function () { if (luar && !(history.state && history.state.dalam) && !document.body.classList.contains('isi-form')) history.back(); else R.kembali(); };
    $('kIsi').innerHTML = MD.rangka(2);
    MS.halaman(o.menu).then(function (u) {
      if (!u) return gagal('Tidak ada koneksi internet.', function () { location.reload(); });
      user = u; akses = o.izin(u);
      if (!akses) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>' + o.tolak + '</p><a href="home">Kembali ke Beranda</a></div>'; return; }
      R.mulai();
    });
    return R;
  }

  window.MK = { $: $, minta: minta, kirim: kirim, kepala: kepala, gagal: gagal, kosong: kosong, gabung: gabung, isi: isi, tgl: tgl, kapan: kapan, umur: umur, kartu: kartu, kolom: kolom, status: status, jam: jam, tiket: tiket, mulai: mulai };
})();
