// Pendaftaran poliklinik mobile: cari pasien, cek BPJS, pilih poli & dokter, lalu daftarkan. API, isian, dan aturan sama dengan controller/admisi/pendaftaran.js di web.
// Akun console (akses.kios) memakai aturan kiosk: hanya peserta BPJS aktif yang terdaftar di faskes ini.
(function () {
  var $ = MK.$, esc = MS.esc, S = '../controller/admisi/services/', API = S + 'pendaftaranPasien.php', HW = '../controller/master/hwPasienController.php';
  var user, A, R, urut = 0, POLI = null, PROV = {}, cariAkhir = '';
  function ambil(q) { return MK.minta(API + '?' + new URLSearchParams(q)); }

  // ==================== cari pasien ====================
  function cari() {
    MK.kepala(A.kios ? 'Daftar poliklinik' : 'Pendaftaran', user.klinik);
    var L = user.kelola.loket || {};
    var menu = A.kios ? [] : [['kunjungan', 'riwayat', 'Daftar kunjungan', 'Check-in, ganti dokter, batal, dan tiket']].concat(L.panggil ? [['panggil', 'panggil', 'Panggil antrean loket', 'Nomor yang menunggu di pendaftaran']] : [], L.tiket ? [['tiket', 'tiket', 'Ambil nomor antrean', A.bpjs ? 'Loket umum, BPJS, dan check-in Mobile JKN' : 'Nomor untuk loket pendaftaran']] : []);
    $('kIsi').innerHTML = '<label class="pl-cari" style="margin-top:0">' + MS.ikon('cari') + '<span class="pm-sr">Cari pasien</span><input type="search" id="dCari" placeholder="' + (A.hewan ? 'Nama hewan, no. RM, atau pemilik' : 'Nama, no. RM, NIK, atau BPJS') + '" autocomplete="off" enterkeyhint="search" value="' + esc(cariAkhir) + '"></label>'
      + '<div id="dHasil"></div>'
      + (A.kios ? '' : A.hewan ? '<button type="button" class="kl-tambah" id="dBaru">' + MS.ikon('tambah') + 'Hewan baru</button>' : user.kelola.pasien ? '<a class="kl-tambah" href="pasien?f=baru">' + MS.ikon('tambah') + 'Pasien baru</a>' : '')
      + (menu.length ? '<section class="ph-panel">' + menu.map(function (m) { return '<a class="pd-baris" href="' + m[0] + '"><span><b>' + m[2] + '</b><small>' + m[3] + '</small></span>' + MS.ikon('panah') + '</a>'; }).join('') + '</section>' : '');
    var t;
    $('dCari').oninput = function () { cariAkhir = this.value; clearTimeout(t); t = setTimeout(jalankan, 300); };
    if ($('dBaru')) $('dBaru').onclick = function () { R.ke('hewan=1'); };
    if (cariAkhir) jalankan();
  }
  function jalankan() {
    var q = cariAkhir.trim(), el = $('dHasil'), id = ++urut;
    if (!el) return;
    if (q.length < 2) { el.innerHTML = q ? '<p class="pl-jumlah">Ketik minimal 2 huruf atau angka.</p>' : ''; return; }
    if (!el.innerHTML) el.innerHTML = MD.rangka(1); else el.classList.add('memuat');
    ambil({ aksi: 'cari', q: q }).then(function (j) {
      if (id !== urut || !$('dHasil')) return;
      el.classList.remove('memuat');
      if (!j.success) return MK.gagal(j.message, jalankan, el);
      var d = j.data || [];
      if (!d.length) { el.innerHTML = MK.kosong('cari', A.kios ? 'Data tidak ditemukan. Ambil nomor antrean lalu menuju loket pendaftaran.' : (A.hewan ? 'Hewan' : 'Pasien') + ' tidak ditemukan. Periksa kembali, atau daftarkan sebagai ' + (A.hewan ? 'hewan' : 'pasien') + ' baru.', A.kios ? '<a class="pa-aktifkan" href="tiket">Ambil nomor antrean</a>' : ''); return; }
      el.innerHTML = '<p class="pl-jumlah">' + d.length + (d.length >= 15 ? ' teratas, ketik lebih lengkap untuk mempersempit' : ' ditemukan') + '</p><div class="pl-baris">' + d.map(function (r) {
        return '<button type="button" class="kl-minta" data-id="' + r.id + '"><span><b>' + esc(r.nama || 'Tanpa nama') + '</b><em>' + esc(r.hewan ? (r.umur_teks !== '-' ? r.umur_teks : '') : r.umur == null ? '' : r.umur + ' th') + '</em></span><small>'
          + esc(MK.gabung([MS.rm(r.rm), r.hewan ? r.ket : r.jk])) + (r.hewan ? '' : '<br>' + esc(MK.gabung([r.lahir && MK.tgl(r.lahir) ? 'Lahir ' + MK.tgl(r.lahir) : '', MK.isi(r.bpjs) ? 'BPJS ' + r.bpjs : ''])))
          + (r.terakhir ? '<br>Terakhir berkunjung ' + esc(MK.tgl(r.terakhir)) : '') + '</small></button>';
      }).join('') + '</div>';
      el.querySelectorAll('[data-id]').forEach(function (b) { b.onclick = function () { R.ke('pt=' + b.getAttribute('data-id')); }; });
    });
  }

  // ==================== formulir pendaftaran ====================
  var P, B, D, DOKTER, dokter, sakit, provManual, sesi = 0;
  var CEPAT = ['Demam', 'Batuk / Pilek', 'Pusing / Sakit Kepala', 'Kontrol Rutin', 'Minta Rujukan', 'Sakit Perut', 'Sakit Gigi', 'Konsultasi / Cek Kesehatan'];
  function el(n) { return $('kForm').querySelector('[name=' + n + ']'); }
  function buka(id) {
    var ini = ++sesi;
    P = B = null; MK.kepala('Pendaftaran'); $('kIsi').innerHTML = MD.rangka(2);
    ambil({ aksi: 'detail', id: id }).then(function (j) {
      if (ini !== sesi) return;
      if (!j.success) { if (j.kode === 404) $('kIsi').innerHTML = MK.kosong('cari', 'Pasien tidak ditemukan di klinik ini.'); else MK.gagal(j.message, function () { buka(id); }); return; }
      P = j.data; formulir(); cekBpjs();
    });
  }
  function vital() {
    var I = ML.isian, n = function (l, k, s) { return I(l, k, '', { mode: 'decimal', isi: s, maks: 6 }); };
    return '<details class="kl-riwayat" id="fVital"><summary><span><b>Tanda vital</b><small>Boleh dikosongkan, bisa diisi perawat</small></span>' + MS.ikon('bawah') + '</summary><div class="kl-dalam">'
      + ML.dua(n('Sistole', 'sistole', 'mmHg'), n('Diastole', 'diastole', 'mmHg')) + ML.dua(n('Nadi', 'heartRate', 'per menit'), n('Respirasi', 'respRate', 'per menit')) + ML.dua(n('Suhu', 'suhu', '°C'), n('Saturasi', 'saturasiOksigen', '%'))
      + ML.dua(n('Tinggi badan', 'tinggiBadan', 'cm'), n('Berat badan', 'beratBadan', 'kg')) + n('Lingkar perut', 'lingkarPerut', 'cm') + '<p class="pk-ket" id="fBmi"></p></div></details>';
  }
  function formulir() {
    var k = P.kunjungan_hari_ini || [], hariIni = MD.hariIni();
    sakit = true; dokter = null; DOKTER = []; provManual = false;
    MK.kepala('Pendaftaran', MS.rm(P.rm));
    document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>'
      + '<section class="ph-panel" style="margin-top:0">' + MK.kartu(P.nama, P.hewan
        ? [MK.gabung([MS.rm(P.rm), P.umur_teks !== '-' ? P.umur_teks : '', P.jk === 'Perempuan' ? 'Betina' : P.jk ? 'Jantan' : '']), P.ket, P.pemilik ? 'Pemilik ' + MK.gabung([P.pemilik, P.telepon_pemilik]) : '']
        : [MK.gabung([MS.rm(P.rm), P.jk, P.umur == null ? '' : P.umur + ' th']), 'NIK ' + (P.nik || (MK.isi(P.nik_mentah) ? P.nik_mentah + ' (tidak valid)' : 'belum ada')), 'BPJS ' + (P.bpjs || (MK.isi(P.bpjs_mentah) ? P.bpjs_mentah + ' (tidak valid)' : 'belum ada'))])
      + (P.hewan && P.alergi ? '<div class="rs-alergi">' + MS.ikon('awas', 'ik', 'fill') + '<span><b>Alergi</b>' + esc(P.alergi) + '</span></div>' : '')
      + (k.length ? '<p class="pk-awas">Sudah terdaftar hari ini: ' + k.map(function (v) { return esc(MK.gabung([v.id_poli, v.id_doctor, v.visit_antrian ? 'antrean ' + v.visit_antrian : ''])); }).join('; ') + '.</p>' : '')
      + '<div id="fBpjs"></div></section><div id="fIsi">'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Tujuan</h2></div>'
      + (A.bpjs && !A.kios ? '<div class="pk-pil" role="radiogroup" aria-label="Jenis kunjungan"><label><input type="radio" name="_jenis" value="1" checked><span>Kunjungan sakit</span></label><label><input type="radio" name="_jenis" value="0"><span>Kunjungan sehat</span></label></div>' : '')
      + (A.kios ? '' : ML.isian('Tanggal kunjungan', 'tglDaftar', hariIni, { tipe: 'date', wajib: 1, atr: 'max="' + hariIni + '"' }))
      + ML.pilihan('Poli tujuan', 'kdPoli', '', [['', 'Memuat…']], { wajib: 1 }) + '<div id="fSakit"><div class="pd-isian"><span>Dokter <i>wajib</i> <small id="fHari" style="display:inline"></small></span><div id="fDokter" class="pdf-dokter"></div></div>'
      + (A.kios ? '' : ML.pilihan('Penjamin', 'kdProv', '', [['', 'Memuat…']], { wajib: 1, ket: '<b id="fTipe" style="font-weight:400"></b>' }) + (A.bpjs ? ML.pilihan('Perawatan', '_tkp', '10', [['10', 'Rawat jalan'], ['50', 'Promotif preventif']]) : '')) + '</div></section>'
      + '<section class="ph-panel"><div class="ph-judul"><h2>Keluhan</h2></div>' + (A.kios ? '<div class="pk-pil" id="fCepat">' + CEPAT.map(function (x) { return '<label><input type="checkbox" value="' + x + '"><span>' + x + '</span></label>'; }).join('') + '</div>' : '')
      + ML.area('Keluhan utama', 'keluhan', '', { wajib: 1, baris: 3 }) + ML.isian(A.hewan ? 'No. HP pemilik' : 'No. HP', '_hp', P.hp, { tipe: 'tel', maks: 15, isi: '08xxxxxxxxxx', ket: A.bpjs ? 'Wajib untuk antrean BPJS.' : '' }) + '</section>'
      + (A.kios ? '' : vital()) + ML.peringatan() + '</div><div class="pk-kaki">' + ML.tombol('Daftarkan') + '</div></form>';
    var F = $('kForm');
    F.addEventListener('input', function (e) { R.kotor(); if (/^(tinggi|berat)Badan$/.test(e.target.name)) bmi(); });
    F.addEventListener('change', R.kotor);
    F.querySelectorAll('[name=_jenis]').forEach(function (x) { x.onchange = function () { sakit = this.value === '1'; $('fSakit').hidden = !sakit; muatPoli(); penjamin(); }; });
    if (el('tglDaftar')) el('tglDaftar').onchange = function () { if (sakit) muatDokter(); };
    if (el('kdProv')) el('kdProv').onchange = function () { provManual = true; tipeInfo(); };
    if ($('fCepat')) $('fCepat').onchange = function (e) {
      var v = e.target.value, a = el('keluhan').value.split(',').map(function (s) { return s.trim(); }).filter(function (s) { return s && s !== v; });
      if (e.target.checked) a.push(v); el('keluhan').value = a.join(', ');
    };
    el('kdPoli').onchange = gantiPoli;
    F.onsubmit = function (e) { e.preventDefault(); simpan(); };
    muatPoli(); penjamin();
  }
  function bmi() {
    var t = parseFloat(el('tinggiBadan').value.replace(',', '.')), b = parseFloat(el('beratBadan').value.replace(',', '.')), n = t >= 30 && b > 0 ? b / Math.pow(t / 100, 2) : 0;
    var h = n ? [n.toFixed(2), n < 18.5 ? 'Kurus' : n < 25 ? 'Normal' : n < 30 ? 'Gemuk' : 'Obesitas'] : ['', ''];
    $('fBmi').textContent = n && !A.hewan ? 'BMI ' + h[0].replace('.', ',') + ', ' + h[1].toLowerCase() : ''; return h;
  }

  // ---------- kepesertaan BPJS ----------
  function kotakBpjs(kelas, judul, isi, ulang) {
    $('fBpjs').innerHTML = '<div class="pdf-bpjs ' + kelas + '"><b>' + judul + '</b>' + (isi || '') + (ulang ? '<button type="button" class="pk-tombol" id="fUlang">Cek ulang</button>' : '') + '</div>';
    if (ulang) $('fUlang').onclick = cekBpjs;
  }
  function kunciKios(tolak) { if (!A.kios) return; $('fIsi').hidden = !!tolak; document.querySelector('.pk-kaki').hidden = !!tolak; if (tolak) $('fBpjs').firstChild.insertAdjacentHTML('beforeend', '<p>' + tolak + '</p><a class="pk-tombol" style="display:grid;place-items:center" href="tiket">Ambil nomor antrean</a>'); }
  function cekBpjs() {
    if (!A.bpjs) { B = { aktif: false }; penjamin(); return; }
    var loket = 'Silakan menuju loket pendaftaran agar dibantu petugas.';
    if (!P.bpjs && !P.nik) { B = { aktif: false }; kotakBpjs('', 'NIK dan no. BPJS belum ada', A.kios ? '' : '<p>Pasien didaftarkan sebagai pasien umum.</p>'); kunciKios(loket); penjamin(); return; }
    var ini = sesi; B = null; $('fBpjs').innerHTML = '<div class="pdf-bpjs"><p>Mengecek kepesertaan BPJS…</p></div>'; if (A.kios) { $('fIsi').hidden = true; document.querySelector('.pk-kaki').hidden = true; }
    ambil({ aksi: 'bpjs', id: P.id_patient }).then(function (j) {
      if (ini !== sesi || !$('kForm')) return;
      if (!j.success) { B = { aktif: false }; kotakBpjs('gagal', 'BPJS belum bisa dipastikan', '<p>' + esc(j.message || 'Layanan BPJS tidak merespons.') + (A.kios ? '' : ' Pasien bisa didaftarkan sebagai pasien umum.') + '</p>', true); kunciKios(loket); penjamin(); return; }
      B = Object.assign({ aktif: j.aktif, fktpLain: !!j.fktp_lain, faskes: j.faskes_login || {}, fktpOk: false }, j.data);
      if (B.aktif && !el('_hp').value && B.noHP) el('_hp').value = B.noHP;
      kotakBpjs(B.aktif ? 'aktif' : 'gagal', B.aktif ? 'BPJS aktif' : 'BPJS tidak aktif', (B.aktif ? '' : '<p>' + esc(j.message || '') + '</p>')
        + MK.kolom([['No. kartu', B.noKartu || '-'], ['Segmen', B.jnsPeserta || '-'], ['Kelas', B.kelas || '-'], ['FKTP terdaftar', B.nmProvider || '-']].concat(B.prolanis ? [['Prolanis', B.prolanis]] : [], B.prb ? [['PRB', B.prb]] : [], +B.tunggakan > 0 ? [['Tunggakan', 'Ada']] : []))
        + (j.peringatan ? '<p class="pk-awas">' + esc(j.peringatan) + (B.fktpLain && !A.kios ? '. Pendaftaran tetap bisa dilanjutkan; bila PCare menolak, pilih penjamin non-BPJS.' : '') + '</p>' : ''));
      kunciKios(B.aktif && !B.fktpLain ? '' : B.fktpLain ? 'Peserta faskes lain tidak bisa mendaftar mandiri. ' + loket : loket);
      penjamin();
      if (B.aktif && B.fktpLain && !A.kios) tanyaFktp();
    });
  }
  function tanyaFktp() {
    var b = B, f = b.faskes || {};
    return MS.tanya({ judul: 'Pasien terdaftar di FKTP lain', jenis: 'awas', html: '<p>FKTP peserta: <b>' + esc(b.nmProvider || b.kdProvider || '-') + '</b><br>Faskes Anda: <b>' + esc(f.nama || '-') + '</b></p><p>BPJS membatasi pelayanan di FKTP lain, misalnya hanya untuk gawat darurat atau peserta di luar domisili. PCare bisa menolak pendaftaran ini.</p>', ya: 'Lanjutkan pendaftaran', tidak: 'Kembali' }).then(function (ya) { if (ya) b.fktpOk = true; return ya; });
  }

  // ---------- poli, dokter, penjamin ----------
  function muatPoli() {
    var ini = sesi, isi = function () {
      if (ini !== sesi || !$('kForm')) return;
      var s = el('kdPoli'), lama = s.value, a = POLI.filter(function (p) { return p.poliSakit === sakit; });
      s.innerHTML = '<option value="">Pilih poli</option>' + a.map(function (p) { return '<option value="' + esc(p.kdPoli) + '">' + esc(p.nmPoli) + '</option>'; }).join('');
      if (a.some(function (p) { return p.kdPoli === lama; })) s.value = lama; else if (a.length === 1) s.value = a[0].kdPoli;
      gantiPoli();
    };
    if (POLI) return isi();
    MK.minta(S + 'getPoli.php', { data: {} }).then(function (j) {
      if (j.success) { POLI = j.data || []; return isi(); }
      if (ini === sesi && $('kForm')) { el('kdPoli').innerHTML = '<option value="">Poli gagal dimuat</option>'; $('fDokter').innerHTML = '<button type="button" class="pk-tombol" style="margin:0">Muat ulang poli</button>'; $('fDokter').firstChild.onclick = muatPoli; }
    });
  }
  function gantiPoli() { dokter = null; if (sakit) muatDokter(); }
  function muatDokter() {
    var poli = el('kdPoli').value, t = A.kios ? MD.hariIni() : el('tglDaftar').value, id = ++urut, w = $('fDokter');
    dokter = null; DOKTER = []; $('fHari').textContent = '';
    if (!poli) { w.innerHTML = '<p class="pd-kosong">Pilih poli lebih dulu.</p>'; return; }
    w.innerHTML = '<span class="m-skel" style="height:58px;border-radius:14px"></span>';
    (A.lokal ? MK.minta(S + 'getDokterlocal.php?' + new URLSearchParams({ kdpoli: poli, tanggal: t })) : MK.minta(S + 'getApi.php', { data: { url: 'dokter/0/100' } })).then(function (j) {
      if (id !== urut || !$('fDokter')) return;
      var d = A.lokal ? j && j.data : j && j.list;
      if (!d) { w.innerHTML = '<button type="button" class="pk-tombol" style="margin:0">Dokter gagal dimuat, coba lagi</button>'; w.firstChild.onclick = muatDokter; return; }
      DOKTER = d.map(A.lokal ? function (x) { return { kode: String(x.kodedokter), nama: x.namadokter, jam: x.jampraktek, pcare: x.nmDokterBpjs || x.namadokter, tutup: !!x.exp, bpjs: x.bpjs !== false }; }
        : function (x) { return { kode: String(x.kdDokter), nama: x.nmDokter, jam: '', pcare: x.nmDokter, tutup: false, bpjs: true }; });
      if (A.lokal && j.hari) $('fHari').textContent = 'jadwal ' + j.hari;
      if (DOKTER.length === 1) dokter = DOKTER[0];
      gambarDokter();
    });
  }
  // kode dokter di jadwal mengarah ke nama lain di BPJS -> pendaftaran PCare atas nama orang lain
  function namaBeda(d) {
    var n = function (x) { return String(x || '').toLowerCase().replace(/\b(drg?|bd|ns|amd|keb|kep|kes|skeb|skm)\b\.?/g, ' ').replace(/[^a-z]/g, ''); }, a = n(d.nama), b = n(d.pcare);
    return a && b && a.indexOf(b) < 0 && b.indexOf(a) < 0;
  }
  function gambarDokter() {
    var w = $('fDokter');
    if (!DOKTER.length) { w.innerHTML = '<p class="pd-kosong">Tidak ada dokter yang berjadwal di poli ini pada tanggal tersebut.</p>'; return; }
    w.innerHTML = DOKTER.map(function (d, i) {
      return '<button type="button" data-i="' + i + '" class="' + (d === dokter ? 'aktif' : '') + '" aria-pressed="' + (d === dokter) + '"><b>' + esc(d.nama) + '</b><small>' + esc(d.jam || 'Jadwal PCare') + (d.tutup ? ', jam praktik sudah lewat' : '') + '</small>'
        + (!d.bpjs && A.bpjs ? '<small>Belum terhubung BPJS, khusus pasien umum</small>' : d.bpjs && A.bpjs && namaBeda(d) ? '<small>Nama di BPJS: ' + esc(d.pcare) + '</small>' : '') + '</button>';
    }).join('');
    w.querySelectorAll('button').forEach(function (b) { b.onclick = function () { dokter = DOKTER[+b.getAttribute('data-i')]; R.kotor(); gambarDokter(); }; });
  }
  function penjamin() {
    if (A.kios) {   // kiosk: peserta aktif = BPJS, klinik umum = tunai
      var tp = A.bpjs ? 'BPJS' : 'UMUM';
      if (!PROV[tp]) MK.minta(S + 'get_provider.php?type=' + tp).then(function (d) { if (Array.isArray(d)) PROV[tp] = d; });
      return;
    }
    var ok = !!(B && B.aktif), t = ok ? 'BPJS' : 'UMUM', ini = sesi, isi = function () {
      if (ini !== sesi || !$('kForm')) return;
      var s = el('kdProv'), lama = s.value, d = PROV[t], bp = d.filter(function (p) { return /bpjs kesehatan/i.test(p.text); })[0], tn = d.filter(function (p) { return /tunai|umum/i.test(p.text); })[0];
      s.innerHTML = d.map(function (p) { return '<option value="' + esc(p.id) + '">' + esc(p.text) + '</option>'; }).join('');
      if (ok && bp && !provManual) s.value = bp.id; else if (d.some(function (p) { return String(p.id) === lama; })) s.value = lama; else if (tn) s.value = tn.id;
      tipeInfo();
    };
    if (PROV[t]) return isi();
    MK.minta(S + 'get_provider.php?type=' + t).then(function (d) { if (Array.isArray(d)) { PROV[t] = d; isi(); } else if (ini === sesi && $('kForm')) el('kdProv').innerHTML = '<option value="">Penjamin gagal dimuat</option>'; });
  }
  function provider() {
    if (!A.kios) return el('kdProv').value;
    var p = (PROV[A.bpjs ? 'BPJS' : 'UMUM'] || []).filter(function (x) { return (A.bpjs ? /bpjs kesehatan/i : /tunai|umum/i).test(x.text); })[0];
    return p ? String(p.id) : A.bpjs ? '1' : '';
  }
  function tipe() {
    if (!A.bpjs) return 'UMUM';
    if (!sakit || A.kios) return 'BPJS';
    var o = el('kdProv').selectedOptions[0];
    return /bpjs kesehatan/i.test(o ? o.text : '') ? 'BPJS' : 'UMUM';
  }
  function tipeInfo() { $('fTipe').textContent = !A.bpjs ? '' : tipe() === 'BPJS' ? 'Didaftarkan ke PCare dan antrean BPJS.' : 'Pasien umum, tidak dikirim ke BPJS.'; }

  // ---------- simpan ----------
  function periksa() {
    var F = $('kForm'), X = function (n, p) { ML.salah(F, n, p); return false; }, t = tipe();
    if (!sakit && !(B && B.aktif)) return X('', 'Kunjungan sehat hanya untuk peserta BPJS aktif.');
    if (!A.kios) { var d = el('tglDaftar').value; if (!d || d > MD.hariIni()) return X('tglDaftar', 'Tanggal kunjungan paling lambat hari ini.'); }
    if (!el('kdPoli').value) return X('kdPoli', 'Pilih poli tujuan.');
    if (sakit && !dokter) return X('', 'Pilih dokter.');
    if (sakit && t === 'BPJS' && !dokter.bpjs) return X('', 'Dokter ini belum terhubung ke BPJS. Pilih dokter lain atau penjamin non-BPJS.');
    if (sakit && !provider()) return X('kdProv', 'Pilih penjamin.');
    if (t === 'BPJS' && !(B && B.aktif)) return X('kdProv', B ? 'Kepesertaan BPJS tidak aktif atau belum dipastikan. Pilih penjamin non-BPJS.' : 'Tunggu pengecekan BPJS selesai.');
    if (!el('keluhan').value.trim()) return X('keluhan', 'Keluhan wajib diisi.');
    if (t === 'BPJS' && el('_hp').value.replace(/\D/g, '').length < 10) return X('_hp', 'No. HP minimal 10 digit untuk antrean BPJS.');
    if (A.kios) return true;
    var H = A.hewan, V = [['sistole', 'Sistole', 50, 300], ['diastole', 'Diastole', 20, 200], ['heartRate', 'Nadi', 20, H ? 600 : 250], ['respRate', 'Respirasi', 4, H ? 200 : 80], ['suhu', 'Suhu', 30, 45], ['saturasiOksigen', 'Saturasi', 50, 100], ['tinggiBadan', 'Tinggi badan', 30, 250], ['beratBadan', 'Berat badan', H ? .01 : .5, H ? 1500 : 350], ['lingkarPerut', 'Lingkar perut', 20, 250]];
    for (var i = 0; i < V.length; i++) {
      var v = el(V[i][0]).value.trim().replace(',', '.'); el(V[i][0]).value = v;
      if (v !== '' && (isNaN(+v) || +v < V[i][2] || +v > V[i][3])) { $('fVital').open = true; return X(V[i][0], V[i][1] + ' harus antara ' + MD.ang(V[i][2]) + ' dan ' + MD.ang(V[i][3]) + '.'); }
    }
    if (!el('sistole').value !== !el('diastole').value) { $('fVital').open = true; return X(el('sistole').value ? 'diastole' : 'sistole', 'Sistole dan diastole diisi berpasangan.'); }
    return true;
  }
  var kunciSimpan = false;
  function simpan(lebih) {
    if (kunciSimpan || !periksa()) return;
    var t = tipe();
    if (t === 'BPJS' && B.fktpLain && !B.fktpOk) { tanyaFktp().then(function (ya) { if (ya) simpan(lebih); }); return; }
    var F = $('kForm'), v = function (n) { return el(n) ? el(n).value.trim() : ''; }, x = A.kios ? ['', ''] : bmi(), aktif = B && B.aktif, poli = el('kdPoli').selectedOptions[0].text;
    var d = { noNik: P.nik || P.nik_mentah || '', nama: P.nama || '', jnsKlamin: P.jk === 'Perempuan' ? 'Perempuan' : 'Laki - Laki', tglLahir: P.lahir || '', typePatient: t, noHp: v('_hp').replace(/\D/g, ''), norm: P.rm || '',
      SProlanis: (aktif ? B.prolanis : P.prolanis) || '', SPRB: (aktif ? B.prb : P.prb) || '', id_patient: P.id_patient, noKartu: (aktif && B.noKartu) || P.bpjs || '', kdProviderPeserta: (aktif && B.kdProvider) || '',
      kunjSakit: sakit ? 'true' : 'false', kdTkp: sakit && A.bpjs && !A.kios ? v('_tkp') : '10', nmPoli: poli, kdDokter: sakit ? dokter.kode : '', nmDokter: sakit ? dokter.nama : '', nmDokterPcare: sakit ? dokter.pcare : '', jampraktek: sakit ? dokter.jam : '',
      paksa: '0', lewati_antrol: '0', tglDaftar: A.kios ? MD.hariIni() : v('tglDaftar'), kdPoli: v('kdPoli'), kdProv: sakit ? provider() : '1', keluhan: v('keluhan'), bmi: x[0], bmiKet: x[1] };
    ['suhu', 'tinggiBadan', 'beratBadan', 'lingkarPerut', 'sistole', 'diastole', 'respRate', 'heartRate', 'saturasiOksigen'].forEach(function (n) { d[n] = v(n); });
    Object.assign(d, lebih);
    var b = F.querySelector('[type=submit]'); kunciSimpan = true;
    MS.alertHapus(F.querySelector('[data-alert]')); MS.tombolMuat(b, true, 'Mendaftarkan…');
    MK.minta(S + 'prosesPendaftaranTunggal.php', { data: d }).then(function (j) {
      kunciSimpan = false; MS.tombolMuat(b, false, 'Daftarkan');
      if (j.success) return selesai(j, { no: j.antian, nama: P.nama, poli: poli, dokter: sakit ? dokter.nama : '', layanan: A.kios && t === 'BPJS' ? 'Antrean Poliklinik (BPJS)' : 'Pendaftaran Poliklinik' }, t);
      if (j.galat) return ML.salah(F, '', (j.message || 'Server tidak merespon.') + ' Cek daftar kunjungan sebelum mengulang, pendaftaran mungkin sudah tersimpan.');
      if (j.dobel && !A.kios) return MS.tanya({ judul: 'Sudah terdaftar', isi: j.message + ' Tetap daftarkan lagi?', jenis: 'awas', ya: 'Daftarkan lagi', tidak: 'Batal' }).then(function (ya) { if (ya) simpan(Object.assign({}, lebih, { paksa: '1' })); });
      if (d.kdProv === '1' && d.lewati_antrol !== '1' && !j.dobel && (j.batal_antrol || /sudah terdaftar|terdaftar di poli/i.test(j.message || ''))) {
        return MS.tanya({ judul: 'Lanjutkan tanpa antrean BPJS?', isi: 'Pasien pernah didaftarkan lalu dibatalkan. Bila dilanjutkan, statusnya di BPJS menjadi bridging PCare, bukan bridging antrean.', jenis: 'awas', ya: 'Lanjutkan', tidak: 'Batal' }).then(function (ya) { if (ya) simpan(Object.assign({}, lebih, { lewati_antrol: '1' })); });
      }
      ML.salah(F, '', j.message || 'Pendaftaran gagal.');
    });
  }
  function selesai(j, t, jenis) {
    sesi++; cariAkhir = ''; R.bersih(); document.body.classList.remove('isi-form'); MK.kepala('Pasien terdaftar', t.nama);
    $('kIsi').innerHTML = '<section class="ph-panel pdf-tiket" style="margin-top:0">' + MS.ikon('cekbulat', 'ik', 'fill') + '<span>Nomor antrean</span><strong>' + esc(t.no || '–') + '</strong><b>' + esc(t.nama) + '</b><small>' + esc(MK.gabung([t.poli, t.dokter])) + '</small><small>' + (A.bpjs ? jenis === 'BPJS' ? 'Terdaftar di PCare BPJS' : 'Pasien umum' : '') + '</small></section>'
      + '<button type="button" class="m-btn pm-btn" id="sCetak" style="margin-top:14px"' + (t.no ? '' : ' disabled') + '>Cetak tiket</button><button type="button" class="pk-tombol" id="sLagi">Daftarkan pasien lain</button>' + (A.kios || !j.visitID ? '' : '<a class="pk-tombol" style="display:grid;place-items:center" href="kunjungan?no=' + encodeURIComponent(j.visitID) + '">Lihat kunjungan</a>');
    $('sCetak').onclick = function () { MK.tiket(t); };
    $('sLagi').onclick = function () { R.ganti(''); };
    scrollTo(0, 0);
  }

  // ==================== hewan baru (Klinik Hewan) ====================
  var pemilik = null;
  function hewan() {
    var I = ML.isian; pemilik = null;
    MK.kepala('Hewan baru', 'No. RM dibuat otomatis'); document.body.classList.add('isi-form'); $('kIsi').innerHTML = MD.rangka(2);
    MK.minta(HW + '?aksi=daftar&cari=' + encodeURIComponent('\u0001')).then(function (j) {
      if (j.status !== 'success') return MK.gagal(j.message, hewan);
      var sp = (j.opsi && j.opsi.spesies) || [];
      $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + MD.panel('Pemilik', '<div class="pk-pil" role="radiogroup" aria-label="Pemilik"><label><input type="radio" name="_mode" value="lama" checked><span>Sudah terdaftar</span></label><label><input type="radio" name="_mode" value="baru"><span>Pemilik baru</span></label></div>'
        + '<div id="hLama">' + I('Cari pemilik', '_cari', '', { isi: 'Nama atau telepon' }) + '<div id="hHasil"></div></div><div id="hBaru" hidden>' + I('Nama pemilik', 'p_nama', '', { wajib: 1, maks: 100 }) + I('Telepon atau WhatsApp', 'p_telepon', '', { wajib: 1, maks: 20, tipe: 'tel' }) + I('Alamat', 'p_alamat', '', { maks: 255 }) + '</div>')
        + MD.panel('Hewan', I('Nama hewan', 'nama', '', { wajib: 1, maks: 100 }) + ML.pilihan('Spesies', 'spesies', '', [['', 'Pilih spesies']].concat(sp.map(function (x) { return [x, x]; })), { wajib: 1 })
          + '<div class="pk-pil" role="radiogroup" aria-label="Jenis kelamin"><label><input type="radio" name="jk" value="J"><span>Jantan</span></label><label><input type="radio" name="jk" value="B"><span>Betina</span></label></div>'
          + I('Tanggal lahir', 'tgl_lahir', '', { tipe: 'date', atr: 'max="' + MD.hariIni() + '"' }) + ML.dua(I('atau umur, tahun', 'umur_tahun', '', { mode: 'numeric', maks: 2 }), I('Umur, bulan', 'umur_bulan', '', { mode: 'numeric', maks: 2 })) + ML.dua(I('Ras', 'ras', '', { maks: 100 }), I('Warna', 'warna', '', { maks: 50 })) + I('Microchip', 'microchip', '', { maks: 30 }) + I('Alergi', 'alergi', '', { maks: 255 }))
        + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol('Simpan dan daftarkan') + '</div></form>';
      var F = $('kForm'), t;
      F.addEventListener('input', R.kotor);
      F.querySelectorAll('[name=_mode]').forEach(function (x) { x.onchange = mode; });
      function mode() { var b = F.querySelector('[name=_mode]:checked').value === 'baru'; $('hBaru').hidden = !b; $('hLama').hidden = b; }
      function pilih() { $('hHasil').innerHTML = pemilik ? '<div class="pd-baris"><span><b>' + esc(pemilik.nama) + '</b><small>' + esc(pemilik.telepon || 'Tanpa telepon') + '</small></span><em class="hijau">Dipilih</em></div>' : ''; }
      el('_cari').oninput = function () {
        clearTimeout(t); pemilik = null; var q = this.value.trim(), id = ++urut; if (q.length < 2) { $('hHasil').innerHTML = ''; return; }
        t = setTimeout(function () {
          MK.minta(HW + '?aksi=daftar&cari=' + encodeURIComponent(q)).then(function (k) {
            if (id !== urut || !$('hHasil')) return;
            var d = k.data || [];
            $('hHasil').innerHTML = k.status !== 'success' ? '<p class="pd-kosong">' + esc(k.message || 'Gagal mencari.') + '</p>' : d.length ? d.slice(0, 20).map(function (o, i) { return '<button type="button" class="pd-baris" data-i="' + i + '" style="width:100%;border-width:0 0 1px;background:none;text-align:left"><span><b>' + esc(o.nama) + '</b><small>' + esc(MK.gabung([o.telepon, (o.hewan || []).map(function (h) { return h.nama; }).join(', ')])) + '</small></span></button>'; }).join('') : '<p class="pd-kosong">Tidak ditemukan. Pilih Pemilik baru.</p>';
            $('hHasil').querySelectorAll('[data-i]').forEach(function (b) { b.onclick = function () { pemilik = d[+b.getAttribute('data-i')]; pilih(); }; });
          });
        }, 300);
      };
      F.onsubmit = function (e) {
        e.preventDefault(); var v = ML.nilai(F), X = function (n, p) { return ML.salah(F, n, p); };
        if (v._mode === 'baru') { if (!v.p_nama) return X('p_nama', 'Nama pemilik wajib diisi.'); if (!v.p_telepon) return X('p_telepon', 'Telepon pemilik wajib diisi.'); }
        else if (!pemilik) return X('_cari', 'Pilih pemilik dari hasil pencarian.');
        if (!v.nama) return X('nama', 'Nama hewan wajib diisi.'); if (!v.spesies) return X('spesies', 'Pilih spesies.'); if (!v.jk) return X('', 'Pilih jenis kelamin.');
        ML.proses(F, function () {
          return (v._mode === 'baru' ? MK.kirim(HW, { data: { aksi: 'simpan_pemilik', id: 0, nama: v.p_nama, telepon: v.p_telepon, alamat: v.p_alamat } }).then(function (h) {
            // pemilik sudah tersimpan: bila hewan gagal, pengulangan memakai pemilik ini
            if (h.ok) { pemilik = { id: h.data.id, nama: v.p_nama, telepon: v.p_telepon }; F.querySelector('[name=_mode][value=lama]').checked = true; mode(); pilih(); }
            return h;
          }) : Promise.resolve({ ok: true })).then(function (h) {
            if (!h.ok) return h;
            var d = { aksi: 'simpan_hewan', id_patient: '', id_pemilik: pemilik.id };
            ['nama', 'spesies', 'jk', 'tgl_lahir', 'umur_tahun', 'umur_bulan', 'ras', 'warna', 'microchip', 'alergi'].forEach(function (n) { d[n] = v[n]; });
            return MK.kirim(HW, { data: d });
          });
        }, function (h) { MS.toast(h.pesan, 'ok'); R.ganti('pt=' + h.data.id_patient); });
      };
    });
  }

  R = MK.mulai({
    menu: 'pendaftaran', tolak: 'Akun Anda tidak punya akses ke pendaftaran. Hubungi admin klinik.', izin: function (u) { return u.kelola && u.kelola.daftar; },
    gambar: function (q, u, a) { user = u; A = a; sesi++; if (/^\d+$/.test(q.get('pt') || '')) buka(q.get('pt')); else if (q.get('hewan') && a.hewan && !a.kios) hewan(); else cari(); }
  });
})();
