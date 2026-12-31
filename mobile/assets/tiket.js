// Ambil antrean mobile: daftar poliklinik, check-in Mobile JKN, dan nomor loket pendaftaran. API sama dengan module/admisi/counter-ticket di web.
(function () {
  var $ = MK.$, esc = MS.esc, S = '../controller/admisi/services/', user, R, urut = 0, LIST = [], sibuk = false;
  function utama() {
    var D = user.kelola.daftar || {}, bpjs = !!(user.kelola.daftar && D.bpjs);
    var b = function (id, ikon, judul, ket) { return '<button type="button" class="tk-pilih" id="' + id + '">' + MS.ikon(ikon) + '<span><b>' + judul + '</b><small>' + ket + '</small></span></button>'; };
    MK.kepala('Ambil antrean', user.klinik);
    $('kIsi').innerHTML = (user.kelola.daftar ? '<a class="tk-pilih" href="pendaftaran">' + MS.ikon('stetoskop') + '<span><b>Daftar poliklinik</b><small>Pilih poli dan dokter, langsung dapat nomor antrean</small></span></a>' : '')
      + (bpjs ? b('tJkn', 'hp', 'Check-in Mobile JKN', 'Untuk pasien yang sudah mengambil antrean di Mobile JKN') : '') + b('tUmum', 'tiket', 'Loket pendaftaran umum', 'Nomor antrean untuk pasien umum') + (bpjs ? b('tBpjs', 'tiket', 'Loket pendaftaran BPJS', 'Nomor antrean untuk peserta BPJS') : '');
    if ($('tJkn')) $('tJkn').onclick = function () { R.ke('m=jkn'); };
    $('tUmum').onclick = function () { nomor('UMUM', this); }; if ($('tBpjs')) $('tBpjs').onclick = function () { nomor('BPJS', this); };
  }
  function hasil(judul, t, teks) {
    MK.kepala(judul, user.klinik);
    $('kIsi').innerHTML = '<section class="ph-panel pdf-tiket" style="margin-top:0">' + MS.ikon('cekbulat', 'ik', 'fill') + '<span>Nomor antrean</span><strong>' + esc(t.no || '–') + '</strong>' + (t.nama ? '<b>' + esc(t.nama) + '</b>' : '') + '<small>' + esc(teks) + '</small></section><button type="button" class="m-btn pm-btn" id="tCetak" style="margin-top:14px"' + (t.no ? '' : ' disabled') + '>Cetak tiket</button><button type="button" class="pk-tombol" id="tLagi">Selesai</button>';
    $('tCetak').onclick = function () { MK.tiket(t); }; $('tLagi').onclick = function () { R.ganti(''); }; scrollTo(0, 0);
  }
  function nomor(jenis, b) {
    if (sibuk) return; sibuk = true; b.classList.add('memuat');
    MK.kirim('../controller/queue/admisiTicket.php', { json: { jenis_layanan: jenis } }).then(function (h) {
      sibuk = false; b.classList.remove('memuat');
      if (!h.ok) return MS.toast(h.pesan || 'Nomor antrean gagal dibuat.', 'err');
      hasil('Nomor antrean', { no: h.data.no_antrian, layanan: jenis === 'BPJS' ? 'Loket Pendaftaran BPJS' : 'Loket Pendaftaran Umum' }, 'Loket pendaftaran ' + (jenis === 'BPJS' ? 'BPJS' : 'umum') + '. Tunggu nomor dipanggil.');
    });
  }
  // ---------- check-in Mobile JKN ----------
  function jkn() {
    MK.kepala('Check-in Mobile JKN', 'Antrean hari ini', ['segarkan', 'Muat ulang', muat]);
    $('kIsi').innerHTML = '<label class="pl-cari" style="margin-top:0">' + MS.ikon('cari') + '<span class="pm-sr">Cari pasien</span><input type="search" id="jCari" placeholder="Nama, no. BPJS, NIK, atau no. RM" autocomplete="off" enterkeyhint="search"></label><div id="jIsi">' + MD.rangka(1) + '</div>';
    $('jCari').oninput = gambar; muat();
  }
  function muat() {
    var id = ++urut, h = MD.hariIni();
    return MK.minta(S + 'listpatientjkn.php?fromDate=' + h + '&toDate=' + h).then(function (j) {
      if (id !== urut || !$('jIsi')) return;
      if (!Array.isArray(j.data)) return MK.gagal(j.message, muat, $('jIsi'));
      LIST = j.data; gambar();
    });
  }
  function gambar() {
    var q = $('jCari').value.trim().toLowerCase(), el = $('jIsi');
    if (q.length < 3) { el.innerHTML = MK.kosong('hp', LIST.length ? 'Ketik minimal 3 huruf nama atau angka kartu untuk mencari antrean.' : 'Belum ada antrean Mobile JKN untuk hari ini.'); return; }
    var a = LIST.filter(function (r) { return [r.patient_name, r.no_bpjs, r.nik, r.nomor_rm].join(' ').toLowerCase().indexOf(q) >= 0; }).slice(0, 20);
    if (!a.length) { el.innerHTML = MK.kosong('cari', 'Antrean Mobile JKN hari ini tidak ditemukan. Ambil nomor antrean lalu menuju loket pendaftaran.'); return; }
    el.innerHTML = '<div class="pl-baris" style="margin-top:14px">' + a.map(function (r, i) {
      var s = +r.visit_status, no = String(r.no_bpjs || '');
      return '<div class="kl-minta"><span><b>' + esc(r.patient_name || 'Tanpa nama') + '</b><em>' + esc(r.visit_antrian || '-') + '</em></span><small>' + (no ? 'BPJS ' + esc(no.length > 6 ? no.slice(0, 4) + '•••••' + no.slice(-3) : no) + '<br>' : '') + esc(MK.gabung([r.poli_name, r.doctor_name])) + '<br>Pukul ' + esc(String(r.visit_time || '-').slice(0, 5)) + '</small>'
        + (s === 99 ? '<small class="rs-status merah">Antrean dibatalkan</small>' : '<button type="button" class="' + (s === 10 ? 'm-btn pm-btn' : 'pk-tombol') + '" data-i="' + i + '" style="margin-top:12px">' + (s === 10 ? 'Check-in' : 'Cetak ulang tiket') + '</button>') + '</div>';
    }).join('') + '</div>';
    el.querySelectorAll('[data-i]').forEach(function (b) {
      var r = a[+b.getAttribute('data-i')], t = { no: r.visit_antrian, nama: r.patient_name, poli: r.poli_name, dokter: r.doctor_name, layanan: 'Antrean Mobile JKN' };
      b.onclick = function () {
        if (+r.visit_status !== 10) return MK.tiket(t);
        MS.tanya({ judul: 'Check-in sekarang?', isi: MK.gabung([r.patient_name, r.poli_name, r.doctor_name]), ya: 'Check-in' }).then(function (ya) {
          if (!ya || b.disabled) return; b.disabled = true;
          MK.kirim(S + 'chackin.php', { data: { visit: r.visit_ID } }).then(function (h) {
            b.disabled = false; if (!h.ok) { MS.toast(h.pesan || 'Gagal check-in.', 'err'); return muat(); }
            hasil('Check-in berhasil', t, MK.gabung([r.poli_name, r.doctor_name]) + '. Tunggu nomor dipanggil.');
          });
        });
      };
    });
  }
  R = MK.mulai({
    menu: 'tiket', tolak: 'Akun Anda tidak punya akses untuk mengambil nomor antrean.', izin: function (u) { return u.kelola && u.kelola.loket && u.kelola.loket.tiket; },
    gambar: function (q, u) { user = u; urut++; if (q.get('m') === 'jkn' && u.kelola.daftar && u.kelola.daftar.bpjs) jkn(); else utama(); }
  });
})();
