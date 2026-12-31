// Pasien mobile: daftar, rincian (riwayat, data, dokumen, rujukan), tambah/ubah, hapus, dan rekam wajah. API & aturan sama dengan module/admin/patient di web.
(function () {
  var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
  var API = '../controller/master/patientContrroller', RINCI = '../controller/master/patientDetailsController.php', M = '../controller/master/';
  var user = null, izin = null, R, urut = 0, UKURAN = 20;

  function balik(j) { if (j && j.kode === 401) { MS.sesiHapus(); location.replace('./'); return new Promise(function () {}); } return j.galat ? { status: 'error', success: false, message: j.pesan } : j; }
  function minta(url, o) { return MS.minta(url, o).then(balik); }
  function kirim(url, o) { return minta(url, o).then(function (j) { return { ok: j.success === true || j.status === 'success', pesan: j.message, data: j }; }); }
  function kosongkah(v) { v = String(v == null ? '' : v).trim(); return v === '' || v === '-' || v === '0000-00-00'; }
  function gabung(a, p) { return a.filter(function (x) { return !kosongkah(x); }).join(p || ', '); }
  function tgl(t) { t = String(t || '').slice(0, 10); return /^\d{4}-\d\d-\d\d$/.test(t) && t > '1800' ? MD.tgl(t) : ''; }
  function umur(t) {
    var a = String(t || '').slice(0, 10), h = MD.hariIni(); if (!tgl(a) || a > h) return '';
    var b = (h.slice(0, 4) - a.slice(0, 4)) * 12 + (h.slice(5, 7) - a.slice(5, 7)) - (h.slice(8) < a.slice(8) ? 1 : 0);
    return b >= 12 ? Math.floor(b / 12) + ' th' : b + ' bln';
  }
  function wajah(f) { return f ? '../uploads/faces/' + encodeURIComponent(String(f).split('/').pop()) : ''; }
  function kepala(judul, sub, aksi) {
    document.title = 'Medisafe | ' + judul; $('kJudul').textContent = judul; $('kSub').textContent = sub || ' ';
    var b = $('kAksi'); b.hidden = !aksi;
    if (aksi) { b.innerHTML = MS.ikon(aksi[0]); b.setAttribute('aria-label', aksi[1]); b.onclick = aksi[2]; }
  }
  function gagal(pesan, ulang, el) { el = el || $('kIsi'); el.innerHTML = MD.galat(pesan || 'Data gagal dimuat.', 'x'); el.querySelector('[data-ulang]').onclick = ulang; }
  function lihatGambar(judul, url) {
    var isi = ML.buka(judul, '<img class="pr-foto-besar" style="margin-top:12px" alt="' + esc(judul) + '" src="' + esc(url) + '">');
    isi.querySelector('img').onerror = function () { this.outerHTML = MD.kosong('Gambar tidak bisa dimuat.'); };
  }

  // ==================== daftar ====================
  var f = { q: '', s: '', u: 'baru' }, L = { data: [], total: 0, dari: 0 }, STAT = null, posisi = 0;
  function daftar() {
    kepala('Pasien', user.klinik, izin.ubah ? ['tambah', 'Pasien baru', function () { R.ke('f=baru'); }] : null);
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="ph-angka" style="margin-top:0" id="pStat"></div></section>'
      + '<label class="pl-cari">' + MS.ikon('cari') + '<span class="pm-sr">Cari pasien</span><input type="search" id="pCari" placeholder="Nama, no. RM, NIK, BPJS, atau HP" autocomplete="off" enterkeyhint="search" value="' + esc(f.q) + '"></label>'
      + '<div class="pd-periode" id="pSaring" role="group" aria-label="Saring pasien" style="margin-top:14px">' + [['', 'Semua'], ['bpjs', 'BPJS'], ['umum', 'Bukan BPJS'], ['wajah', 'Wajah terekam'], ['tanpa_wajah', 'Belum rekam wajah']].map(function (x) { return '<button type="button" data-s="' + x[0] + '">' + x[1] + '</button>'; }).join('') + '</div>'
      + ML.pilihan('Urutkan', 'urut', f.u, [['baru', 'Terbaru didaftarkan'], ['lama', 'Terlama didaftarkan'], ['nama', 'Nama A sampai Z'], ['rm', 'No. RM']]) + '<div id="pDaftar"></div>';
    var jeda;
    $('pCari').oninput = function () { var v = this.value; clearTimeout(jeda); jeda = setTimeout(function () { if (f.q !== v.trim()) { f.q = v.trim(); muat(true); } }, 350); };
    $('pCari').onkeydown = function (e) { if (e.key === 'Enter') { clearTimeout(jeda); f.q = this.value.trim(); this.blur(); muat(true); } };
    $('pSaring').onclick = function (e) { var b = e.target.closest('[data-s]'); if (b) { f.s = b.getAttribute('data-s'); chip(); muat(true); } };
    $('kIsi').querySelector('[name=urut]').onchange = function () { f.u = this.value; muat(true); };
    chip(); stat();
    minta(API + '?stats=1').then(function (j) { if (j.status === 'success' && $('pStat')) { STAT = j.data; stat(); } });
    if (L.data.length) { gambar(); var y = posisi; requestAnimationFrame(function () { scrollTo(0, y); }); muat(true, Math.max(UKURAN, L.data.length)); }
    else muat(true);
  }
  function chip() { $('pSaring').querySelectorAll('button').forEach(function (b) { var a = b.getAttribute('data-s') === f.s; b.classList.toggle('aktif', a); b.setAttribute('aria-pressed', a); }); }
  function stat() {
    var s = STAT, p = function (n) { return s && s.total ? ' ' + Math.round(n / s.total * 100) + '%' : ''; };
    $('pStat').innerHTML = [['total', 'Pasien', ''], izin.bpjs || !izin.ubah ? ['bpjs', 'BPJS'] : ['nik', 'NIK terisi'], ['wajah', 'Wajah']].map(function (x) { return '<div><b>' + (s ? MD.ang(s[x[0]]) : '–') + '</b><span>' + x[1] + (x[0] === 'total' || !s ? '' : p(s[x[0]])) + '</span></div>'; }).join('');
    var ket = $('pStat').parentNode.querySelector('.pk-ket'); if (ket) ket.remove();
    if (s && s.ihs) $('pStat').insertAdjacentHTML('afterend', '<p class="pk-ket">' + MD.ang(s.ihs) + ' pasien terhubung Satu Sehat.</p>');
  }
  function muat(awal, n) {
    var id = ++urut, el = $('pDaftar'), dari = awal ? 0 : L.data.length;
    if (awal && L.data.length) el.classList.add('memuat'); else if (awal) el.innerHTML = MD.rangka(2);
    minta(API + '?' + new URLSearchParams({ draw: id, start: dari, length: Math.min(n || UKURAN, 100), q: f.q, filter: f.s, sort: f.u })).then(function (j) {
      if (id !== urut || !$('pDaftar')) return;
      el.classList.remove('memuat');
      if (!Array.isArray(j.data)) { if (!awal) { gambar(); return MS.toast(j.message || 'Gagal memuat pasien.', 'err'); } L.data = []; return gagal(j.message || 'Data pasien gagal dimuat.', function () { muat(true); }, el); }
      L.data = awal ? j.data : L.data.concat(j.data); L.total = j.recordsFiltered; gambar();
    });
  }
  function gambar() {
    var el = $('pDaftar');
    if (!L.data.length) {
      el.innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon(f.q || f.s ? 'cari' : 'pasien') + '<p>' + (f.q || f.s ? 'Tidak ada pasien yang cocok.' : 'Belum ada pasien terdaftar.') + '</p></div>'; return;
    }
    el.innerHTML = '<p class="pl-jumlah">' + MD.ang(L.total) + ' pasien</p><div class="pl-baris">' + L.data.map(function (r) {
      var nama = String(r.patient_name || '').trim() || 'Tanpa nama', w = wajah(r.face_image);
      return '<button type="button" class="pd-baris" data-id="' + esc(r.id_patient) + '"><span class="pr-foto" style="width:44px;height:44px;flex:none;font-size:17px" aria-hidden="true">' + (w ? '<img loading="lazy" alt="" src="' + esc(w) + '" data-h="' + esc(nama.charAt(0).toUpperCase()) + '">' : esc(nama.charAt(0).toUpperCase())) + '</span>'
        + '<span><b>' + esc(nama) + '</b><small>' + esc(gabung([MS.rm(r.nomor_rm), r.patient_gender, umur(r.patient_datebirth)])) + '<br>' + (+r.jml_kunjungan ? MD.ang(r.jml_kunjungan) + ' kunjungan, terakhir ' + tgl(r.kunjungan_terakhir) : 'Belum pernah berkunjung') + '</small></span><em style="font-weight:600;color:#4a5a6b">' + (kosongkah(r.patient_bpjs) ? '' : 'BPJS') + '</em></button>';
    }).join('') + '</div>' + (L.data.length < L.total ? '<button type="button" class="pl-lagi" id="pLagi">Tampilkan lebih banyak</button>' : '');
    el.querySelectorAll('img').forEach(function (i) { i.onerror = function () { i.parentNode.textContent = i.getAttribute('data-h'); }; });
    el.querySelectorAll('[data-id]').forEach(function (b) { b.onclick = function () { posisi = scrollY; tab = 'riwayat'; R.ke('pt=' + b.getAttribute('data-id')); }; });
    if ($('pLagi')) $('pLagi').onclick = function () { this.disabled = true; this.textContent = 'Memuat…'; muat(false); };
  }

  // ==================== rincian ====================
  var P = null, tab = 'riwayat', TAB = [['riwayat', 'Riwayat'], ['data', 'Data'], ['dokumen', 'Dokumen'], ['rujukan', 'Rujukan']];
  function ambil(id, lanjut) {
    var no = ++urut;
    if (P && P.id === id) return lanjut();
    P = null; $('kIsi').innerHTML = MD.rangka(2);
    minta(RINCI + '?pt=' + id).then(function (j) {
      if (no !== urut) return;
      if (!j.success) return gagal(j.message, function () { ambil(id, lanjut); });
      P = { id: id, d: j.data, rw: null, dok: null, rj: null }; lanjut();
    });
  }
  function rinci() {
    var d = P.d, nama = String(d.patient_name || '').trim() || 'Tanpa nama', hp = String(d.patient_phone || '').trim(), wa = hp.replace(/\D/g, '').replace(/^0/, '62');
    kepala('Rincian pasien', MS.rm(d.nomor_rm));
    $('kIsi').innerHTML = '<section class="ph-panel" style="margin-top:0"><div class="kl-pasien"><button type="button" class="pr-foto" id="pFoto" aria-label="Foto pasien">' + esc(nama.charAt(0).toUpperCase()) + '</button><div><b>' + esc(nama) + '</b><small>' + esc(gabung([MS.rm(d.nomor_rm), d.patient_gender, umur(d.patient_datebirth)])) + '</small><small>' + (kosongkah(d.patient_bpjs) ? 'Bukan peserta BPJS' : 'BPJS ' + esc(d.patient_bpjs)) + '</small></div></div>'
      + (kosongkah(d.patient_allergy) ? '' : '<p class="pr-alergi">' + MS.ikon('awas', 'ik', 'fill') + '<span><b>Alergi</b> ' + esc(d.patient_allergy) + '</span></p>')
      + '<div class="pk-dua">' + (wa.length >= 9 ? '<a class="pk-tombol" style="display:grid;place-items:center;margin:0" href="https://wa.me/' + esc(wa) + '" target="_blank" rel="noopener">WhatsApp</a>' : '<button type="button" disabled>Tanpa no. HP</button>')
      + (izin.ubah ? '<button type="button" id="pWajah">' + (d.face_image ? 'Rekam ulang wajah' : 'Rekam wajah') + '</button>' : '') + '</div>' + (user.kelola.daftar && !user.kelola.daftar.kios ? '<a class="pk-tombol" style="display:grid;place-items:center" href="pendaftaran?pt=' + esc(P.id) + '">Daftarkan ke poli</a>' : '') + '</section>'
      + '<div class="pl-tab kl-tab" id="pTab" role="tablist">' + TAB.map(function (t) { return '<button type="button" role="tab" data-t="' + t[0] + '">' + t[1] + '</button>'; }).join('') + '</div><div id="pBadan" role="tabpanel"></div>';
    var foto = []; if (d.patient_foto) foto.push('../uploads/patient/' + encodeURIComponent(d.patient_foto)); if (d.face_image) foto.push(wajah(d.face_image));
    (function coba(i) {
      if (!foto[i]) return;
      var im = new Image(); im.alt = 'Foto ' + nama;
      im.onload = function () { var e = $('pFoto'); if (!e) return; e.textContent = ''; e.appendChild(im); e.onclick = function () { lihatGambar(nama, foto[i]); }; };
      im.onerror = function () { coba(i + 1); }; im.src = foto[i];
    })(0);
    if ($('pWajah')) $('pWajah').onclick = rekam;
    $('pTab').onclick = function (e) { var b = e.target.closest('[data-t]'); if (b && b.getAttribute('data-t') !== tab) { tab = b.getAttribute('data-t'); isiTab(); } };
    isiTab();
  }
  function isiTab() {
    $('pTab').querySelectorAll('button').forEach(function (b) { var a = b.getAttribute('data-t') === tab; b.classList.toggle('aktif', a); b.setAttribute('aria-selected', a); });
    ({ riwayat: riwayat, data: data, dokumen: dokumen, rujukan: rujukan })[tab]();
  }
  // isi tab dimuat sekali per pasien; jawaban yang datang setelah pindah tab / pasien tidak digambar
  function muatTab(kunci, url, simpan, tampil) {
    var ini = P;
    if (ini[kunci]) return tampil();
    $('pBadan').innerHTML = MD.rangka(1);
    minta(url).then(function (j) {
      var ada = P === ini && $('pBadan');
      if (!(j.success || j.status === 'success')) { if (ada && tab === nm) gagal(j.message, function () { muatTab(kunci, url, simpan, tampil); }, $('pBadan')); return; }
      ini[kunci] = simpan(j); if (ada && tab === nm) tampil();
    });
    var nm = tab;
  }
  function rekam() {
    var d = P.d, id = P.id;
    MS.absen.buka({
      judul: 'Rekam wajah', nama: d.patient_name, ket: MS.rm(d.nomor_rm) || 'Pasien', simpan: function (blob) {
        return new Promise(function (ok, no) { var r = new FileReader(); r.onload = function () { ok(r.result); }; r.onerror = no; r.readAsDataURL(blob); }).then(function (u) {
          return kirim('../controller/admisi/recordFace.php', { json: { id: +id, image: u } });
        }).then(function (h) { if (h.ok) d.face_image = h.data.path; return { ok: h.ok, pesan: h.ok ? 'Foto wajah tersimpan.' : h.pesan }; });
      }
    }).then(function (h) { if (h) { MS.toast(h, 'ok'); if (P && P.id === id && $('pFoto')) rinci(); } });
  }

  // ---------- riwayat ----------
  function riwayat() { muatTab('rw', M + 'patientHistory.php?format=json&limit=10&offset=0&pt=' + P.id, function (j) { return { data: j.data, total: j.total, next: j.next }; }, gambarRiwayat); }
  function kolom(l, v) { return v ? '<div><dt>' + l + '</dt><dd>' + esc(v) + '</dd></div>' : ''; }
  function labHtml(v) {
    return '<h3>Laboratorium</h3>' + v.lab.map(function (l) {
      return '<p class="kl-ket" style="margin-top:8px">' + esc(l.nama) + (tgl(l.tanggal) ? ', ' + tgl(l.tanggal) : '') + '</p>' + (l.hasil.length ? '<table class="kl-hasil">' + l.hasil.filter(function (h) { return h.hasil !== ''; }).map(function (h) {
        var n = function (s) { return /^-?\d+([.,]\d+)?$/.test(s) ? parseFloat(s.replace(',', '.')) : null; }, x = n(h.hasil), a = n(h.minimum), b = n(h.maksimum), luar = x !== null && ((a !== null && x < a) || (b !== null && b !== 0 && x > b));
        var normal = [h.minimum, h.maksimum === '0' ? '' : h.maksimum].filter(function (s) { return !kosongkah(s); }).join(' sampai ');
        return '<tr><td>' + esc(h.nama || '-') + (normal ? '<small>Normal ' + esc(normal) + '</small>' : '') + '</td><td class="' + (luar ? 'luar' : '') + '">' + esc(h.hasil + (kosongkah(h.satuan) ? '' : ' ' + h.satuan)) + (luar ? '<small>Di luar normal</small>' : '') + '</td></tr>';
      }).join('') + '</table>' : kosongkah(l.catatan) ? '<p class="kl-ket">Belum ada hasil.</p>' : '') + (kosongkah(l.catatan) || (l.hasil.length === 1 && l.hasil[0].hasil === l.catatan) ? '' : '<p class="kl-catatan">' + esc(l.catatan) + '</p>');
    }).join('');
  }
  function kunjunganHtml(v) {
    var obat = v.resep.length ? '<h3>Obat</h3>' + v.resep.map(function (r) {
      return '<p class="kl-ket" style="margin-top:8px">' + esc(gabung(['Resep ' + r.id, r.tipe, r.status])) + (r.racikan ? '<br>' + esc(r.racikan) : '') + '</p><table class="kl-hasil">' + r.obat.map(function (o) { return '<tr><td>' + esc(o.nama) + '<small>' + esc(o.signa || '-') + '</small></td><td>' + MD.ang(o.qty) + (o.subtotal ? '<small>' + MD.rp(o.subtotal) + '</small>' : '') + '</td></tr>'; }).join('') + '</table>';
    }).join('') : '';
    var periksa = '<h3>Pemeriksaan</h3>' + (v.vital.length ? '<div class="pr-vital">' + v.vital.map(function (x) { return '<div><small>' + esc(x.label) + '</small><b>' + esc(x.nilai) + '</b><i>' + esc(x.satuan) + '</i></div>'; }).join('') + '</div>' : '')
      + '<dl class="pl-rinci">' + (kolom('Keluhan', v.keluhan) + kolom('Anamnesa', v.anamnesa) + kolom('Diagnosa', v.diagnosa) + kolom('Diagnosa lain', v.sekunder.join('\n')) + kolom('Tindakan', v.tindakan) + kolom('Status pulang', v.pulang) + kolom('No. kunjungan', v.no)) + '</dl>';
    var lab = v.lab.length ? labHtml(v) : '';
    return (user.role === 'analislab' ? lab + periksa + obat : periksa + obat + lab)
      + '<div class="pk-dua"><button type="button" data-resume="' + esc(v.resume) + '">Lihat resume</button>' + (v.lab.length && user.kelola.lab ? '<a class="pk-tombol" style="display:grid;place-items:center;margin:0" href="lab?no=' + encodeURIComponent(v.no) + '">Buka lab</a>' : '') + '</div>';
  }
  function nObat(v) { return v.resep.reduce(function (n, x) { return n + x.obat.length; }, 0); }
  function gambarRiwayat() {
    var r = P.rw, ini = P;
    if (!r.data.length) { $('pBadan').innerHTML = '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon('riwayat') + '<p>Pasien ini belum pernah berkunjung.</p></div>'; return; }
    $('pBadan').innerHTML = '<p class="pl-jumlah">' + (r.next ? r.data.length + ' dari ' : '') + MD.ang(r.total) + ' kunjungan</p>' + r.data.map(function (v, i) {
      var isi = gabung([v.lab.length ? v.lab.length + ' lab' : '', nObat(v) ? nObat(v) + ' obat' : '']);
      return '<details class="kl-riwayat" data-i="' + i + '"><summary><span><b>' + tgl(v.tanggal) + (v.jam ? ' pukul ' + esc(v.jam) : '') + '</b><small>' + esc(gabung([v.jenis !== 'Poliklinik' ? v.jenis : '', v.poli, v.dokter])) + '<br>' + esc(v.diagnosa || 'Diagnosa belum diisi') + (isi ? '<br>' + isi : '') + '</small></span>' + MS.ikon('bawah') + '</summary><div class="kl-dalam"></div></details>';
    }).join('') + (r.next ? '<button type="button" class="pl-lagi" id="pLagi">Muat kunjungan sebelumnya</button>' : '');
    $('pBadan').querySelectorAll('details').forEach(function (e) {
      e.ontoggle = function () {
        var x = e.querySelector('.kl-dalam'); if (!e.open || x.innerHTML) return;
        x.innerHTML = kunjunganHtml(r.data[+e.getAttribute('data-i')]);
        x.querySelector('[data-resume]').onclick = function () { ML.cetak('../' + this.getAttribute('data-resume'), 'Resume medis'); };
      };
    });
    $('pBadan').querySelector('details').open = true;
    if (r.next) $('pLagi').onclick = function () {
      var b = this; b.disabled = true; b.textContent = 'Memuat…';
      minta(M + 'patientHistory.php?format=json&limit=10&offset=' + r.next + '&pt=' + ini.id).then(function (j) {
        if (j.status !== 'success') { b.disabled = false; b.textContent = 'Coba lagi'; return MS.toast(j.message || 'Gagal memuat riwayat.', 'err'); }
        r.data = r.data.concat(j.data); r.next = j.next; if (P === ini && tab === 'riwayat' && $('pBadan')) { var y = scrollY; gambarRiwayat(); scrollTo(0, y); }
      });
    };
  }

  // ---------- data ----------
  function data() {
    var d = P.d, blok = function (judul, form, baris) {
      return MD.panel(judul, '<dl class="pl-rinci">' + baris.map(function (x) { return '<div><dt>' + x[0] + '</dt><dd' + (kosongkah(x[1]) ? ' style="color:var(--m-muted);font-weight:400">Belum diisi' : '>' + esc(x[1])) + '</dd></div>'; }).join('') + '</dl>', izin.ubah ? '<button type="button" class="pk-teks" data-f="' + form + '">Ubah</button>' : '');
    };
    $('pBadan').innerHTML = blok('Data umum', 'umum', [['No. RM', d.nomor_rm], ['NIK', d.patient_nik], ['No. KK', d.patient_kk], ['No. BPJS', d.patient_bpjs], ['Tempat lahir', d.patient_place], ['Tanggal lahir', tgl(d.patient_datebirth)], ['Agama', d.patient_religion], ['Perkawinan', d.patient_marital_status], ['Warga negara', d.patient_nationality], ['Pendidikan', d.patient_education], ['Pekerjaan', d.patient_occupation], ['Gol. darah', d.patient_blood], ['Alergi', d.patient_allergy], ['Disabilitas', d.patient_disability], ['Catatan', d.patient_notes]])
      + blok('Kontak dan alamat', 'kontak', [['No. HP', d.patient_phone], ['Email', d.patient_mail], ['Alamat', d.patient_address], ['Kelurahan', d.patient_kelurahan], ['Kecamatan', d.patient_kecamatan], ['Kabupaten', d.patient_kabupaten], ['Provinsi', d.patient_provinsi]])
      + blok('Kontak darurat', 'darurat', [['Nama', d.patient_emergency_contact_name], ['Hubungan', d.patient_emergency_contact_relation], ['No. HP', d.patient_emergency_contact_phone]])
      + (izin.ubah ? '<button type="button" class="pk-hapus" id="pHapus">Hapus pasien</button>' : '');
    $('pBadan').querySelectorAll('[data-f]').forEach(function (b) { b.onclick = function () { R.ke('pt=' + P.id + '&f=' + b.getAttribute('data-f')); }; });
    if ($('pHapus')) $('pHapus').onclick = function () {
      MS.tanya({ judul: 'Hapus ' + d.patient_name + '?', isi: 'Data pasien dihapus permanen. Pasien yang sudah punya kunjungan tidak bisa dihapus karena rekam medisnya wajib disimpan.', jenis: 'awas', ya: 'Hapus permanen', bahaya: true }).then(function (ya) {
        if (ya) kirim(API + '?id=' + P.id, { cara: 'DELETE' }).then(function (h) {
          if (!h.ok) return MS.tanya({ judul: 'Tidak bisa dihapus', isi: h.pesan || 'Gagal menghapus data.', jenis: 'err', ya: 'Mengerti', tidak: null });
          MS.toast(h.pesan, 'ok'); P = null; L.data = []; R.selesai();
        });
      });
    };
  }

  // ---------- dokumen ----------
  var BERKAS = [['ktp', 'patient_ktp_file', 'KTP'], ['kk', 'patient_kk_file', 'Kartu Keluarga'], ['bpjs', 'patient_bpjs_file', 'Kartu BPJS']];
  var KAT = ['ktp', 'kk', 'bpjs', 'sep', 'fkpp', 'informed', 'kia', 'perawatan', 'lain'], NKAT = { ktp: 'KTP', kk: 'KK', bpjs: 'Kartu BPJS', sep: 'SEP', fkpp: 'FKPP', informed: 'Informed consent', kia: 'Buku KIA', perawatan: 'Foto perawatan', lain: 'Lainnya' };
  var NSURAT = { pernyataan: 'Pernyataan', opname: 'Persetujuan opname', sakit: 'Surat sakit', lain: 'Lainnya' };
  function jenisSurat(j) { return j === 'spp' || j === 'pernyataan' ? 'pernyataan' : j === 'opname' || j === 'sakit' ? j : 'lain'; }
  function dokumen() { muatTab('dok', M + 'dokumenTerbitPasien.php?pt=' + P.id, function (j) { return j; }, gambarDokumen); }
  function gambarDokumen() {
    var d = P.d, D = P.dok;
    $('pBadan').innerHTML = MD.panel('Kartu identitas', BERKAS.map(function (b) {
      var ada = d[b[1]], lain = D.unggah.filter(function (u) { return u.kategori === b[0] && u.ada; }).length;
      return '<div class="kl-berkas"><button type="button" data-lihat="' + b[0] + '" aria-label="Lihat ' + b[2] + '"' + (ada ? '' : ' disabled') + '>' + (ada ? '<img loading="lazy" alt="" src="../uploads/patient/' + encodeURIComponent(ada) + '">' : MS.ikon('dokumen')) + '</button><div><b>' + b[2] + '</b><small>' + (ada ? 'Sudah diunggah' : 'Belum ada') + (lain ? ', ' + lain + ' file di kunjungan' : '') + '</small></div>'
        + (izin.ubah ? (ada ? '<button type="button" class="hapus" data-buang="' + b[0] + '">Hapus</button>' : '') + '<label>' + (ada ? 'Ganti' : 'Unggah') + '<input type="file" accept="image/*" data-unggah="' + b[0] + '" aria-label="Unggah ' + b[2] + '"></label>' : '') + '</div>';
    }).join('') + (izin.ubah ? '<p class="pk-ket">Foto kartu dengan posisi mendatar dan pastikan tulisannya terbaca. <button type="button" class="pk-teks" id="pContoh">Lihat contoh</button></p>' : ''))
      + daftarSaring('Berkas kunjungan', 'u', D.unggah, function (u) { return u.kategori; }, KAT, NKAT, 'Belum ada berkas yang diunggah di kunjungan pasien ini.')
      + daftarSaring('Surat', 's', D.surat, function (s) { return jenisSurat(s.jenis); }, Object.keys(NSURAT), NSURAT, 'Belum ada surat untuk pasien ini.')
      + MD.panel('Dokumen bertanda tangan elektronik', D.tte.length ? D.tte.map(function (t, i) { return baris('data-tte="' + i + '"', t.judul, gabung([tgl(t.terbit), t.oleh]) + (t.penanda.length ? '\nDitandatangani ' + gabung(t.penanda.map(function (x) { return x.nama; })) : ''), true); }).join('') : MD.kosong('Belum ada dokumen bertanda tangan elektronik.'));
    var B = $('pBadan'), tiap = function (s, fn) { B.querySelectorAll('[' + s + ']').forEach(function (e) { e.onclick = function () { fn(e.getAttribute(s), e); }; }); }, berkas = function (k) { return BERKAS.filter(function (b) { return b[0] === k; })[0]; };
    B.querySelectorAll('.kl-berkas img').forEach(function (i) { i.onerror = function () { i.outerHTML = MS.ikon('dokumen'); }; });
    tiap('data-lihat', function (k) { lihatGambar(berkas(k)[2], '../uploads/patient/' + encodeURIComponent(d[berkas(k)[1]])); });
    tiap('data-buang', function (k) {
      MS.tanya({ judul: 'Hapus ' + berkas(k)[2] + '?', isi: 'File dihapus permanen.', jenis: 'awas', ya: 'Hapus', bahaya: true }).then(function (ya) {
        if (ya) kirim(M + 'deletePatientFile.php', { data: { id_patient: P.id, field: k } }).then(function (h) { if (!h.ok) return MS.toast(h.pesan || 'Gagal menghapus.', 'err'); d[berkas(k)[1]] = null; MS.toast(berkas(k)[2] + ' dihapus.', 'ok'); if (tab === 'dokumen' && $('pBadan')) gambarDokumen(); });
      });
    });
    B.querySelectorAll('[data-unggah]').forEach(function (e) { e.onchange = function () { if (e.files[0]) unggah(berkas(e.getAttribute('data-unggah')), e.files[0], e); }; });
    if ($('pContoh')) $('pContoh').onclick = function () { lihatGambar('Contoh foto kartu', '../assets/images/sample-landscape.jpg'); };
    tiap('data-saring', function (k, e) {
      var s = e.closest('section'); s.querySelectorAll('[data-saring]').forEach(function (x) { x.classList.toggle('aktif', x === e); x.setAttribute('aria-pressed', x === e); });
      s.querySelectorAll('[data-kat]').forEach(function (x) { x.hidden = !!k && x.getAttribute('data-kat') !== k; });
    });
    tiap('data-u', function (i) { bukaFile(D.unggah[i]); });
    tiap('data-s', function (i) { ML.cetak('../' + D.surat[i].cetak, D.surat[i].judul); });
    tiap('data-tte', function (i) {
      var t = D.tte[i], isi = ML.buka(t.judul, '<dl class="pl-rinci">' + kolom('Terbit terakhir', gabung([tgl(t.terbit), String(t.terbit || '').slice(11, 16)])) + kolom('Kunjungan', tgl(t.tgl_kunjungan)) + kolom('Diterbitkan oleh', t.oleh) + kolom('Jumlah terbit', t.jumlah + ' kali') + kolom('Halaman', t.halaman) + '</dl>' + (t.penanda.length ? '<div class="pl-aksi">' + t.penanda.map(function (x, n) { return '<button type="button" data-v="' + n + '">' + MS.ikon('tandai', 'ik', 'duotone') + '<span>' + esc(x.nama) + '<small>' + esc(gabung([x.peran, x.ekyc])) + '</small></span></button>'; }).join('') + '</div>' : ''));
      isi.querySelectorAll('[data-v]').forEach(function (b) { b.onclick = function () { ML.cetak('../' + t.penanda[+b.getAttribute('data-v')].url, 'Verifikasi tanda tangan'); }; });
    });
  }
  function baris(atr, judul, ket, bisa) {
    return '<button type="button" class="pd-baris" ' + atr + (bisa ? '' : ' disabled') + '><span><b>' + esc(judul) + '</b><small style="white-space:pre-line">' + esc(ket) + '</small></span>' + (bisa ? MS.ikon('panah') : '') + '</button>';
  }
  function daftarSaring(judul, k, A, kat, urutan, nama, kosong) {
    var n = {}; A.forEach(function (x) { n[kat(x)] = (n[kat(x)] || 0) + 1; });
    var ada = urutan.filter(function (x) { return n[x]; });
    return MD.panel(judul, !A.length ? MD.kosong(kosong) : (ada.length > 1 ? '<div class="pd-periode" style="margin-top:12px">' + [['', 'Semua ' + A.length]].concat(ada.map(function (x) { return [x, nama[x] + ' ' + n[x]]; })).map(function (x, i) { return '<button type="button" data-saring="' + x[0] + '" class="' + (i ? '' : 'aktif') + '" aria-pressed="' + !i + '">' + esc(x[1]) + '</button>'; }).join('') + '</div>' : '')
      + A.map(function (x, i) {
        var bisa = k === 'u' ? x.ada : !!x.cetak, ket = k === 'u' ? gabung([tgl(x.tgl_kunjungan), x.poli, x.sumber]) + (x.ada ? '' : '\nFile tidak ada di server') : gabung([tgl(x.tanggal), x.nomor, x.oleh]) + (x.ket ? '\n' + x.ket : '') + (bisa ? '' : '\nDicetak oleh admin');
        return '<div data-kat="' + esc(kat(x)) + '">' + baris('data-' + k + '="' + i + '" style="width:100%;border:0;background:none;text-align:left"', x.judul, ket, bisa) + '</div>';
      }).join(''));
  }
  function bukaFile(u) {
    if (/^(jpe?g|png|gif|webp)$/.test(u.ext)) return lihatGambar(u.judul, '../' + u.url);
    MS.toast('Menyiapkan file…');
    fetch('../' + u.url, { credentials: 'same-origin' }).then(function (r) { if (!r.ok) throw 0; return r.blob(); }).then(function (b) {
      ML.simpan(new File([b], u.judul.replace(/[^\w .-]+/g, '') + '.' + u.ext, { type: b.type }), u.judul);
    }).catch(function () { MS.toast('File gagal dibuka.', 'err'); });
  }
  // foto HP biasanya di atas batas 2 MB: dikecilkan dulu di HP
  function kecilkan(file) {
    return new Promise(function (ok, no) {
      var u = URL.createObjectURL(file), im = new Image();
      im.onerror = function () { URL.revokeObjectURL(u); no(); };
      im.onload = function () {
        URL.revokeObjectURL(u);
        if (file.size <= 1.8e6 && /^image\/(jpeg|png)$/.test(file.type)) return ok(file);
        var s = Math.min(1, 1800 / Math.max(im.naturalWidth, im.naturalHeight)), c = document.createElement('canvas');
        c.width = Math.round(im.naturalWidth * s); c.height = Math.round(im.naturalHeight * s);
        var x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(im, 0, 0, c.width, c.height);
        c.toBlob(function (b) { if (b) ok(new File([b], 'foto.jpg', { type: 'image/jpeg' })); else no(); }, 'image/jpeg', .85);
      };
      im.src = u;
    });
  }
  function unggah(b, file, el) {
    var ini = P, l = el.closest('label'); l.style.pointerEvents = 'none'; l.firstChild.textContent = 'Mengunggah…';
    kecilkan(file).then(function (k) {
      var d = new FormData(); d.append('id_patient', ini.id); d.append(b[0], k, k.type === 'image/png' ? 'foto.png' : 'foto.jpg');
      return kirim(M + 'uploadPatient.php', { data: d });
    }, function () { return { ok: false, pesan: 'Gambar tidak bisa dibaca. Gunakan foto JPG atau PNG.' }; }).then(function (h) {
      if (h.ok) ini.d[b[1]] = h.data.files[b[0]];
      MS.toast(h.ok ? b[2] + ' tersimpan.' : h.pesan || 'Gagal mengunggah.', h.ok ? 'ok' : 'err');
      if (P === ini && tab === 'dokumen' && $('pBadan')) gambarDokumen();
    });
  }

  // ---------- rujukan ----------
  function rujukan() {
    muatTab('rj', M + 'rujukanPasien.php?pt=' + P.id, function (j) { return j.data; }, function () {
      var A = P.rj;
      $('pBadan').innerHTML = !A.length ? '<div class="pq-kosong" style="margin-top:14px">' + MS.ikon('rs') + '<p>Pasien ini belum pernah dirujuk keluar.</p></div>' : A.map(function (r, i) {
        return '<section class="ph-panel"><div class="kl-atas"><h2>' + esc(r.jenis) + '</h2><em style="color:var(--m-muted)">' + tgl(r.tanggal) + '</em></div><dl class="pl-rinci">' + kolom('Tujuan', r.tujuan) + kolom('Spesialis', r.spesialis) + kolom('Rencana', tgl(r.rencana)) + kolom('Diagnosa', r.diagnosa) + kolom('Dari', gabung([r.poli, r.dokter])) + kolom('Catatan', r.catatan) + kolom('No. kunjungan', r.no_kunjungan) + '</dl>' + (r.cetak ? '<button type="button" class="pk-tombol" data-c="' + i + '">Lihat surat rujukan</button>' : '') + '</section>';
      }).join('');
      $('pBadan').querySelectorAll('[data-c]').forEach(function (b) { b.onclick = function () { ML.cetak('../' + A[+b.getAttribute('data-c')].cetak, 'Surat rujukan'); }; });
    });
  }

  // ==================== formulir ====================
  var AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Budha'];
  // nilai lama di luar pilihan tetap ditampilkan supaya tidak hilang saat disimpan
  function pilih(label, nama, nilai, isi, o) { nilai = nilai || ''; return ML.pilihan(label, nama, nilai, [['', 'Pilih']].concat(isi.map(function (x) { return [x, x]; }), nilai && isi.indexOf(nilai) < 0 ? [[nilai, nilai]] : []), o); }
  function wilayah(d) {
    var ada = gabung([d.patient_kelurahan, d.patient_kecamatan, d.patient_kabupaten, d.patient_provinsi]);
    return (ada ? '<p class="pk-ket">Tersimpan: ' + esc(ada) + '</p>' : '') + [['provinsi', 'Provinsi'], ['kabupaten', 'Kabupaten atau kota'], ['kecamatan', 'Kecamatan'], ['kelurahan', 'Kelurahan']].map(function (w) {
      return '<label class="pd-isian"><span>' + w[1] + '</span><select data-w="' + w[0] + '"><option value="">Pilih</option></select></label><input type="hidden" name="patient_' + w[0] + '" value="' + esc(d['patient_' + w[0]]) + '">';
    }).join('');
  }
  function pasangWilayah(F, d) {
    var W = ['provinsi', 'kabupaten', 'kecamatan', 'kelurahan'], sel = function (i) { return F.querySelector('[data-w=' + W[i] + ']'); }, sama = function (a, b) { return String(a || '').trim().toUpperCase() === String(b || '').trim().toUpperCase(); };
    function isi(i, induk, nama) {
      var s = sel(i), no = s._no = (s._no || 0) + 1; s.innerHTML = '<option value="">Memuat…</option>'; s.disabled = true;
      return minta(M + 'wilayah.php?type=' + W[i] + (induk ? '&id=' + encodeURIComponent(induk) : '')).then(function (a) {
        if (s._no !== no) return;
        s.disabled = false;
        if (!Array.isArray(a)) { s.innerHTML = '<option value="">Gagal dimuat</option>'; return; }
        s.innerHTML = '<option value="">Pilih</option>' + a.map(function (x) { return '<option value="' + esc(x.id) + '"' + (nama && sama(x.nama, nama) ? ' selected' : '') + '>' + esc(x.nama) + '</option>'; }).join('');
        if (s.value && i < 3) return isi(i + 1, s.value, d['patient_' + W[i + 1]]);
      });
    }
    W.forEach(function (w, i) {
      sel(i).onchange = function () {
        F.querySelector('[name=patient_' + w + ']').value = this.value ? this.options[this.selectedIndex].text : '';
        for (var k = i + 1; k < 4; k++) { F.querySelector('[name=patient_' + W[k] + ']').value = ''; sel(k)._no = (sel(k)._no || 0) + 1; sel(k).disabled = false; sel(k).innerHTML = '<option value="">Pilih</option>'; }
        if (this.value && i < 3) isi(i + 1, this.value);
      };
    });
    isi(0, '', d.patient_provinsi);
  }
  function nomor(label, nama, nilai, digit, jenis) {
    var x = ML.isian(label, nama, nilai, { maks: digit, mode: 'numeric', isi: digit + ' digit' });
    return izin.bpjs ? '<div class="kl-cari-no">' + x + '<button type="button" data-bpjs="' + jenis + '" aria-label="Cari peserta BPJS dengan ' + label + '">Cari</button></div>' : x;
  }
  function identitas(d, wajibRm) {
    var I = ML.isian, jk = d.patient_gender || '';
    return MD.panel('Identitas', (izin.bpjs ? '<p class="pk-ket" style="margin-top:4px">Isi NIK atau no. BPJS lalu ketuk Cari untuk mengambil data peserta dari BPJS.</p>' : '') + (wajibRm ? I('No. rekam medis', 'nomor_rm', String(d.nomor_rm || '').trim(), { wajib: 1 }) : '') + nomor('NIK', 'patient_nik', d.patient_nik, 16, 'nik') + nomor('No. BPJS', 'patient_bpjs', d.patient_bpjs, 13, 'noka') + (wajibRm ? I('No. Kartu Keluarga', 'patient_kk', d.patient_kk, { maks: 16, mode: 'numeric' }) : ''))
      + MD.panel('Data diri', I('Nama pasien', 'patient_name', d.patient_name, { wajib: 1, atr: 'autocapitalize="words"' })
        + '<div class="pk-pil" role="radiogroup" aria-label="Jenis kelamin">' + ['Laki-laki', 'Perempuan'].map(function (x) { return '<label><input type="radio" name="patient_gender" value="' + x + '"' + (jk.charAt(0).toUpperCase() === x.charAt(0) ? ' checked' : '') + '><span>' + x + '</span></label>'; }).join('') + '</div>'
        + ML.dua(I('Tempat lahir', 'patient_place', d.patient_place, { wajib: 1 }), I('Tanggal lahir', 'patient_datebirth', String(d.patient_datebirth || '').slice(0, 10), { tipe: 'date', wajib: 1, atr: 'max="' + MD.hariIni() + '"', ket: '<span id="pUmur"></span>' }))
        + pilih('Agama', 'patient_religion', d.patient_religion, AGAMA, { wajib: 1 })
        + (wajibRm ? ML.dua(pilih('Perkawinan', 'patient_marital_status', d.patient_marital_status, ['Kawin', 'Belum Kawin', 'Janda/Duda']), pilih('Pendidikan', 'patient_education', d.patient_education, ['SD', 'SMP', 'SMA', 'D3', 'S1', 'S2', 'S3'])) + ML.dua(I('Pekerjaan', 'patient_occupation', d.patient_occupation), I('Kewarganegaraan', 'patient_nationality', d.patient_nationality || 'Indonesia')) : I('No. HP', 'patient_phone', d.patient_phone, { tipe: 'tel', isi: '08xxxxxxxxxx' })));
  }
  function formulir(jenis) {
    var baru = jenis === 'baru', d = baru ? {} : P.d, I = ML.isian;
    kepala({ baru: 'Pasien baru', umum: 'Ubah data umum', kontak: 'Ubah kontak dan alamat', darurat: 'Ubah kontak darurat' }[jenis], baru ? 'No. RM dibuat otomatis' : d.patient_name);
    document.body.classList.add('isi-form');
    $('kIsi').innerHTML = '<form class="pk-form" id="kForm" novalidate>' + (baru ? identitas(d) + MD.panel('Alamat', wilayah(d) + ML.area('Alamat lengkap', 'patient_address', '', { isi: 'Jalan, nomor rumah, RT/RW' }))
      : jenis === 'umum' ? identitas(d, true) + MD.panel('Informasi medis', pilih('Golongan darah', 'patient_blood', d.patient_blood, ['A', 'B', 'O', 'AB']) + I('Alergi', 'patient_allergy', d.patient_allergy, { isi: 'Contoh: Amoxicillin, seafood' }) + I('Disabilitas', 'patient_disability', d.patient_disability) + ML.area('Catatan pasien', 'patient_notes', d.patient_notes, { baris: 3 }))
        : jenis === 'kontak' ? MD.panel('Kontak', I('No. HP', 'patient_phone', d.patient_phone, { tipe: 'tel', isi: '08xxxxxxxxxx' }) + I('Email', 'patient_mail', d.patient_mail, { tipe: 'email' })) + MD.panel('Alamat', wilayah(d) + ML.area('Alamat lengkap', 'patient_address', d.patient_address, { isi: 'Jalan, nomor rumah, RT/RW' }))
          : MD.panel('Orang yang dihubungi saat darurat', I('Nama', 'patient_emergency_contact_name', d.patient_emergency_contact_name, { wajib: 1 }) + I('Hubungan', 'patient_emergency_contact_relation', d.patient_emergency_contact_relation, { wajib: 1, daftar: 'pHub', isi: 'Contoh: Suami, Istri, Anak' }) + '<datalist id="pHub">' + ['Suami', 'Istri', 'Ayah', 'Ibu', 'Anak', 'Saudara'].map(function (x) { return '<option value="' + x + '">'; }).join('') + '</datalist>' + I('No. HP', 'patient_emergency_contact_phone', d.patient_emergency_contact_phone, { wajib: 1, tipe: 'tel' })))
      + ML.peringatan() + '<div class="pk-kaki">' + ML.tombol(baru ? 'Daftarkan pasien' : 'Simpan') + '</div></form>';
    var F = $('kForm'), el = function (n) { return F.querySelector('[name=' + n + ']'); };
    F.addEventListener('input', R.kotor); F.addEventListener('change', R.kotor);
    if (F.querySelector('[data-w]')) pasangWilayah(F, d);
    var lahir = el('patient_datebirth'), hitung = function () { $('pUmur').textContent = umur(lahir.value) ? 'Umur ' + umur(lahir.value) : ''; };
    if (lahir) { lahir.addEventListener('input', hitung); hitung(); }
    F.querySelectorAll('[data-bpjs]').forEach(function (b) { b.onclick = function () { cariBpjs(F, el, b, hitung); }; });

    F.addEventListener('submit', function (e) {
      e.preventDefault();
      var v = ML.nilai(F), S = function (n, p) { return ML.salah(F, n, p); };
      if (baru || jenis === 'umum') {
        if (!baru && !v.nomor_rm) return S('nomor_rm', 'No. rekam medis wajib diisi.');
        if (v.patient_nik && v.patient_nik !== String(d.patient_nik || '').trim() && !/^\d{16}$/.test(v.patient_nik)) return S('patient_nik', 'NIK harus 16 digit angka.');
        if (v.patient_bpjs && v.patient_bpjs !== String(d.patient_bpjs || '').trim() && !/^\d{13}$/.test(v.patient_bpjs)) return S('patient_bpjs', 'No. BPJS harus 13 digit angka.');
        if (!v.patient_name) return S('patient_name', 'Nama pasien wajib diisi.');
        if (!v.patient_gender) return S('', 'Pilih jenis kelamin.');
        if (!v.patient_place) return S('patient_place', 'Tempat lahir wajib diisi.');
        if (!v.patient_datebirth || v.patient_datebirth > MD.hariIni()) return S('patient_datebirth', 'Tanggal lahir belum benar.');
        if (!v.patient_religion) return S('patient_religion', 'Pilih agama.');
      }
      if (v.patient_mail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.patient_mail)) return S('patient_mail', 'Format email tidak valid.');
      if (jenis === 'darurat') { var k = [['name', 'Nama'], ['relation', 'Hubungan'], ['phone', 'No. HP']].filter(function (x) { return !v['patient_emergency_contact_' + x[0]]; })[0]; if (k) return S('patient_emergency_contact_' + k[0], k[1] + ' kontak darurat wajib diisi.'); }
      if (baru) return ML.proses(F, function () { return kirim(API, { data: v }); }, function (h) {
        var daftar = h.data.id_patient && user.kelola.daftar && !user.kelola.daftar.kios;
        L.data = []; f.q = ''; f.s = ''; f.u = 'baru'; posisi = 0;
        MS.tanya({ judul: 'Pasien terdaftar', isi: v.patient_name + ' mendapat no. rekam medis ' + h.data.nomor_rm + '.', jenis: 'ok', ya: daftar ? 'Daftarkan ke poli' : 'Selesai', tidak: daftar ? 'Nanti saja' : null }).then(function (ya) { if (daftar && ya) { R.bersih(); location.replace('pendaftaran?pt=' + h.data.id_patient); } else R.selesai(); });
      });
      v.id_patient = P.id; v._method = 'PUT';
      ML.proses(F, function () { return kirim(RINCI, { data: v }); }, function (h) { Object.keys(v).forEach(function (n) { if (/^(patient_|nomor_rm)/.test(n)) P.d[n] = v[n]; }); MS.toast(h.pesan || 'Tersimpan.', 'ok'); tab = 'data'; R.selesai(); });
    });
  }
  function cariBpjs(F, el, b, hitung) {
    var jenis = b.getAttribute('data-bpjs'), i = el(jenis === 'nik' ? 'patient_nik' : 'patient_bpjs'), n = i.value.trim(), digit = jenis === 'nik' ? 16 : 13;
    if (!new RegExp('^\\d{' + digit + '}$').test(n)) return ML.salah(F, i.name, (jenis === 'nik' ? 'NIK' : 'No. BPJS') + ' harus ' + digit + ' digit angka.');
    MS.alertHapus(F.querySelector('[data-alert]')); b.disabled = true; b.textContent = 'Mencari…';
    minta('../controller/admisi/services/getInfoPatient.php?type=' + jenis + '&nomor=' + n).then(function (r) {
      b.disabled = false; b.textContent = 'Cari';
      if (!F.isConnected) return;
      if (!r.nama) return MS.tanya({ judul: 'Peserta tidak ditemukan', isi: r.message || 'Data peserta tidak ada di BPJS.', jenis: 'awas', ya: 'Mengerti', tidak: null });
      var isi = function (nm, v) { if (v && el(nm)) el(nm).value = v; };
      isi('patient_bpjs', r.noKartu); isi('patient_nik', r.nik); isi('patient_name', r.nama); isi('patient_datebirth', r.tglLahir); isi('patient_phone', r.noHP);
      F.querySelectorAll('[name=patient_gender]').forEach(function (x) { x.checked = x.value.charAt(0) === r.sex; });
      hitung(); R.kotor(); MS.toast('Data peserta BPJS ditemukan.', 'ok');
    });
  }

  // ==================== mulai ====================
  var luarHalaman = false; try { luarHalaman = document.referrer && new URL(document.referrer).pathname !== location.pathname && /\/mobile\/lab/.test(document.referrer); } catch (e) {}
  R = ML.rute({
    gambar: function (q) {
      var id = q.get('pt') || '', form = q.get('f') || '';
      document.body.classList.remove('isi-form'); $('kIsi').innerHTML = ''; $('kIsi').classList.remove('memuat'); $('kAksi').hidden = true;
      $('kLogo').hidden = !!(id || form); $('kKembali').hidden = !(id || form);
      if (!/^\d+$/.test(id)) { P = null; if (form === 'baru' && izin.ubah) formulir('baru'); else daftar(); return; }
      ambil(id, function () { if (/^(umum|kontak|darurat)$/.test(form) && izin.ubah) formulir(form); else rinci(); });
    },
    induk: function (q) { return q.get('pt') && q.get('f') ? 'pt=' + q.get('pt') : ''; }
  });
  $('kKembali').innerHTML = MS.ikon('kembali');
  $('kKembali').onclick = function () { if (luarHalaman && !(history.state && history.state.dalam) && !/f=/.test(location.search)) history.back(); else R.kembali(); };
  $('kIsi').innerHTML = MD.rangka(2);
  MS.halaman('pasien').then(function (u) {
    if (!u) { gagal('Tidak ada koneksi internet.', function () { location.reload(); }); return; }
    user = u; izin = u.kelola && u.kelola.pasien;
    if (!izin) { $('kIsi').innerHTML = '<div class="pq-kosong">' + MS.ikon('kunci') + '<p>Akun Anda tidak punya akses ke data pasien. Hubungi admin klinik.</p><a href="home">Kembali ke Beranda</a></div>'; return; }
    R.mulai();
  });
})();
