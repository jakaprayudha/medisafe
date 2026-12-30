<?php $judul = 'Periksa'; $warnaTema = '#f6f9fb'; $gaya = ['periksa']; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-periksa">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <img class="pb-logo" src="icons/icon-192.png" alt="Medisafe">
      <div class="pq-judul">
        <h1>Periksa</h1>
        <small id="mSub">Hari ini</small>
      </div>
      <button type="button" class="pb-tombol" id="mMuat" aria-label="Muat ulang"></button>
    </header>

    <main class="pb-isi pq-isi">
      <div class="pr-cari">
        <label class="pr-cari-kotak"><span id="mIkCari"></span><span class="pm-sr">Cari pasien</span>
          <input type="search" id="mCari" placeholder="Cari nama, no. RM, atau antrean" autocomplete="off" enterkeyhint="search"></label>
        <button type="button" class="pb-tombol pr-saring" id="mSaring" aria-label="Saring tanggal dan jenis bayar"></button>
      </div>
      <div class="pr-angka" id="mAngka" aria-live="polite"></div>
      <div class="pq-tab" id="mTab" role="tablist">
        <button type="button" role="tab" data-tab="belum" class="aktif" aria-selected="true">Antrean<span id="nBelum">0</span></button>
        <button type="button" role="tab" data-tab="sudah" aria-selected="false">Selesai<span id="nSudah">0</span></button>
      </div>
      <div class="pq-daftar" id="mDaftar" aria-live="polite"></div>
      <p class="pq-waktu" id="mWaktu"></p>
    </main>
  </div>

  <!-- lembar saring -->
  <div class="pa-lapis" id="mLapis" hidden></div>
  <form class="pa-lembar" id="mFormSaring" hidden role="dialog" aria-modal="true" aria-labelledby="mSaringJudul">
    <div class="pa-lembar-pegangan"></div>
    <div class="pa-lembar-atas"><h2 id="mSaringJudul">Saring pasien</h2><button type="button" class="pb-tombol" id="mSaringTutup" aria-label="Tutup"></button></div>
    <div class="pr-cepat" id="mCepat">
      <button type="button" data-hari="0">Hari ini</button><button type="button" data-hari="1">Kemarin</button>
      <button type="button" data-hari="7">7 hari</button><button type="button" data-hari="30">30 hari</button>
    </div>
    <div class="pf-dua">
      <div class="pf-kolom"><label for="mDari">Dari tanggal</label><input type="date" id="mDari" class="pf-input"></div>
      <div class="pf-kolom"><label for="mSampai">Sampai tanggal</label><input type="date" id="mSampai" class="pf-input"></div>
    </div>
    <div class="pf-kolom"><label for="mBayar">Jenis bayar</label><select id="mBayar" class="pf-input"><option value="">Semua</option></select></div>
    <div class="m-alert" id="mSaringAlert" role="alert"></div>
    <button type="submit" class="m-btn pm-btn"><span class="t">Terapkan</span></button>
  </form>

  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="assets/icare.js?v=<?= $v ?>"></script>
  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
      $('mMuat').innerHTML = MS.ikon('segarkan');
      $('mSaring').innerHTML = MS.ikon('saring');
      $('mIkCari').innerHTML = MS.ikon('cari');
      $('mSaringTutup').innerHTML = MS.ikon('tutup');

      // tanggal menurut WIB, sama dengan server
      function tgl(mundur) { return new Date(Date.now() - (mundur || 0) * 864e5).toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' }); }
      function tglId(s, opsi) { return new Date(s + 'T00:00:00').toLocaleDateString('id-ID', opsi || { day: 'numeric', month: 'short', year: 'numeric' }); }
      // saringan diingat selama aplikasi terbuka supaya kembali dari rekam medis tetap di daftar yang sama
      var KUNCI = 'ms_periksa', f = { dari: tgl(), sampai: tgl(), bayar: '', namaBayar: '', tab: 'belum' };
      try { var s = JSON.parse(sessionStorage.getItem(KUNCI) || 'null'); if (s && s.hari === tgl()) f = s; } catch (e) {}
      function simpan() { f.hari = tgl(); try { sessionStorage.setItem(KUNCI, JSON.stringify(f)); } catch (e) {} }

      var perawat = false, siap = false, baris = [], semuaPerawat = [], urut = 0, terbuka = false;
      MS.halaman('r1').then(function (u) {
        if (!u) return;
        perawat = u.role === 'perawat' || u.role === 'bidan';
        siap = true;
        muat();
      });

      var STATUS = { 0: ['Menunggu', 'tunggu'], 1: ['Diperiksa', 'periksa'], 4: ['Selesai', 'selesai'] };
      var KERANGKA = new Array(4).join('<div class="pq-item kerangka"><span class="pq-no"></span><span class="pq-teks"><span class="m-skel" style="width:60%"></span><span class="m-skel" style="width:40%;margin-top:8px"></span></span></div>');

      function subJudul() {
        var hariIni = f.dari === tgl() && f.sampai === tgl();
        $('mSub').textContent = (hariIni ? tglId(f.dari, { weekday: 'long', day: 'numeric', month: 'long' }) : f.dari === f.sampai ? tglId(f.dari) : tglId(f.dari, { day: 'numeric', month: 'short' }) + ' – ' + tglId(f.sampai)) + (f.bayar ? ' · ' + f.namaBayar : '');
        $('mSaring').classList.toggle('ada', !hariIni || !!f.bayar);
      }
      function angka(h) {
        var k = [['Menunggu', h.menunggu], ['Diperiksa', h.diperiksa], ['Selesai', h.selesai]];
        if (h.konfirmasi != null) k.push(['Perlu hadir', h.konfirmasi, h.konfirmasi > 0]);
        $('mAngka').innerHTML = k.map(function (x) { return '<div' + (x[2] ? ' class="sorot"' : '') + '><b>' + esc(x[1]) + '</b><span>' + x[0] + '</span></div>'; }).join('');
        $('nBelum').textContent = h.menunggu + h.diperiksa;
        $('nSudah').textContent = h.selesai;
      }

      function urlRekam(r) { return 'rekam-medis?no=' + encodeURIComponent(r.visit_ID) + '&rm=' + encodeURIComponent(r.nomor_rm || ''); }
      function kartu(r) {
        var st = STATUS[r.visit_status] || ['–', ''], jk = String(r.patient_gender || '').charAt(0).toUpperCase();
        var ket = [jk === 'L' || jk === 'P' ? (jk === 'L' ? 'Laki-laki' : 'Perempuan') : '', r.umur != null ? r.umur + ' th' : '', MS.rm(r.nomor_rm)].filter(Boolean).join(' · ');
        var ket2 = [r.id_poli, perawat ? r.id_doctor : '', r.provider_name].filter(Boolean).join(' · ');
        var waktu = (f.dari !== f.sampai ? tglId(String(r.visit_date).slice(0, 10), { day: 'numeric', month: 'short' }) + ' ' : '') + String(r.visit_time || '').slice(0, 5);
        var aksi = '';
        if (r.perlu_hadir && f.tab === 'belum') {
          aksi = '<div class="pr-catatan">' + MS.ikon('awas') + 'Pasien BPJS belum dikonfirmasi hadir</div><div class="pr-aksi dua"><button type="button" class="alt" data-aksi="tidakhadir">Tidak hadir</button><button type="button" class="utama" data-aksi="hadir">Hadir</button></div>';
        } else {
          var panggil = f.tab === 'belum' && r.source_hub === 'Poliklinik';
          aksi = '<div class="pr-aksi' + (panggil ? ' dua' : '') + '">' + (panggil ? '<button type="button" class="alt" data-aksi="panggil">' + MS.ikon('suara') + '<span>Panggil</span></button>' : '')
            + '<button type="button" class="' + (f.tab === 'belum' ? 'utama' : 'alt') + '" data-aksi="buka">' + (f.tab === 'belum' ? MS.ikon('stetoskop') + '<span>Periksa</span>' : '<span>Buka rekam medis</span>') + '</button></div>';
        }
        return '<article class="pr-kartu" data-id="' + esc(r.id_visit) + '"><div class="pr-atas"><span class="pr-no">' + esc(r.visit_antrian || '–') + '</span>'
          + '<div class="pr-teks"><b>' + esc(r.nama || '-') + '</b><small>' + esc(ket) + '</small><small>' + esc(ket2) + '</small></div>'
          + '<div class="pr-kanan"><span class="pr-status ' + st[1] + '">' + st[0] + '</span><small>' + esc(waktu) + '</small></div></div>' + aksi + '</article>';
      }
      function gambar() {
        var q = $('mCari').value.trim().toLowerCase();
        var t = baris.filter(function (r) { return !q || [r.nama, r.nomor_rm, r.visit_antrian, r.noKartu].join(' ').toLowerCase().indexOf(q) !== -1; });
        $('mDaftar').innerHTML = t.length ? t.map(kartu).join('')
          : '<div class="pq-kosong">' + MS.ikon(q ? 'cari' : 'cek') + '<p>' + (q ? 'Tidak ada pasien yang cocok.' : f.tab === 'belum' ? 'Tidak ada pasien dalam antrean.' : 'Belum ada pasien selesai.') + '</p></div>';
      }
      function pakai(r) {
        if (perawat) {
          // endpoint perawat mengirim semua kunjungan: saring status & hitung di sini, sama dengan halaman web perawat
          semuaPerawat = (r.data || []).map(function (x) {
            x.visit_status = +x.visit_status;
            x.nama = String(x.patient_name_pcare || '').trim() || x.patient_name;
            var l = String(x.patient_datebirth || '').slice(0, 10), h = tgl();
            x.umur = /^\d{4}-\d\d-\d\d$/.test(l) && l > '1900' ? +h.slice(0, 4) - +l.slice(0, 4) - (h.slice(5) < l.slice(5) ? 1 : 0) : null;
            return x;
          }).filter(function (x) { return !f.bayar || String(x.id_provider) === f.bayar; });
          var jml = function (s) { return semuaPerawat.filter(function (x) { return x.visit_status === s; }).length; };
          angka({ menunggu: jml(0), diperiksa: jml(1), selesai: jml(4) });
          var kunci = function (x) { var a = String(x.visit_antrian || ''), n = a.match(/\d+$/); return [String(x.visit_date), a.charAt(0), n ? +n[0] : 0, String(x.visit_time)]; };
          baris = semuaPerawat.filter(function (x) { return f.tab === 'belum' ? x.visit_status === 0 || x.visit_status === 1 : x.visit_status === 4; })
            .sort(function (a, b) { a = kunci(a); b = kunci(b); for (var i = 0; i < 4; i++) if (a[i] !== b[i]) return a[i] < b[i] ? -1 : 1; return 0; });
        } else {
          baris = r.data || [];
          angka(r.hitung);
        }
        gambar();
        $('mWaktu').textContent = 'Diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
      }
      function muat(diam) {
        if (!siap) return;
        var ini = ++urut;
        simpan(); subJudul();
        document.querySelectorAll('#mTab button').forEach(function (b) { var a = b.getAttribute('data-tab') === f.tab; b.classList.toggle('aktif', a); b.setAttribute('aria-selected', a); });
        if (!diam) $('mDaftar').innerHTML = KERANGKA;
        $('mMuat').classList.add('putar');
        var q = new URLSearchParams({ fromDate: f.dari, toDate: f.sampai, tab: f.tab, provider: f.bayar });
        MS.minta('../controller/' + (perawat ? 'nurse' : 'doctor') + '/registrasiController.php?' + q).then(function (r) {
          if (ini !== urut) return; // sudah ada permintaan yang lebih baru
          $('mMuat').classList.remove('putar');
          if (r.status !== 'success') {
            if (diam && baris.length) return;
            $('mDaftar').innerHTML = '<div class="pq-kosong galat">' + MS.ikon('web') + '<p>' + esc(r.message || r.pesan || 'Gagal memuat daftar pasien.') + '</p><button type="button" class="pa-aktifkan" data-ulang>Coba lagi</button></div>';
            return;
          }
          pakai(r);
        });
      }

      $('mSub').textContent = 'Memuat…';
      $('mDaftar').innerHTML = KERANGKA;
      angka({ menunggu: 0, diperiksa: 0, selesai: 0 });
      $('mCari').addEventListener('input', gambar);
      $('mMuat').addEventListener('click', function () { muat(true); });
      $('mTab').addEventListener('click', function (e) {
        var b = e.target.closest('[data-tab]');
        if (!b || b.getAttribute('data-tab') === f.tab) return;
        f.tab = b.getAttribute('data-tab');
        muat();
      });
      setInterval(function () { if (!document.hidden && f.tab === 'belum' && !terbuka) muat(true); }, 60000);
      document.addEventListener('visibilitychange', function () { if (!document.hidden && !terbuka) muat(true); });
      window.addEventListener('pageshow', function (e) { if (e.persisted) muat(true); });

      // ---------- saring ----------
      function lembar(buka) {
        var l = $('mLapis'), m = $('mFormSaring');
        terbuka = buka;
        if (buka) {
          $('mDari').value = f.dari; $('mSampai').value = f.sampai; $('mDari').max = $('mSampai').max = tgl(-31); $('mBayar').value = f.bayar;
          MS.alertHapus($('mSaringAlert')); cepat();
          l.hidden = m.hidden = false;
          requestAnimationFrame(function () { l.classList.add('buka'); m.classList.add('buka'); });
        } else {
          l.classList.remove('buka'); m.classList.remove('buka');
          setTimeout(function () { l.hidden = m.hidden = true; }, 220);
        }
      }
      function rentang(hari) { return hari === 1 ? [tgl(1), tgl(1)] : [tgl(hari ? hari - 1 : 0), tgl()]; }
      function cepat() {
        $('mCepat').querySelectorAll('button').forEach(function (b) { var r = rentang(+b.getAttribute('data-hari')); b.classList.toggle('aktif', r[0] === $('mDari').value && r[1] === $('mSampai').value); });
      }
      $('mCepat').addEventListener('click', function (e) {
        var b = e.target.closest('button'); if (!b) return;
        var r = rentang(+b.getAttribute('data-hari')); $('mDari').value = r[0]; $('mSampai').value = r[1]; cepat();
      });
      $('mDari').addEventListener('change', cepat); $('mSampai').addEventListener('change', cepat);
      $('mSaring').addEventListener('click', function () { lembar(true); });
      $('mSaringTutup').addEventListener('click', function () { lembar(false); });
      $('mLapis').addEventListener('click', function () { lembar(false); });
      $('mFormSaring').addEventListener('submit', function (e) {
        e.preventDefault();
        var a = $('mDari').value, b = $('mSampai').value;
        if (!a || !b) return MS.alertSet($('mSaringAlert'), 'err', 'Isi kedua tanggal.');
        if (b < a) { var t = a; a = b; b = t; }
        if ((new Date(b) - new Date(a)) / 864e5 > 31) return MS.alertSet($('mSaringAlert'), 'err', 'Rentang tanggal maksimal 31 hari.');
        f.dari = a; f.sampai = b; f.bayar = $('mBayar').value; f.namaBayar = $('mBayar').selectedOptions[0].textContent;
        lembar(false); muat();
      });
      MS.minta('../controller/admisi/services/get_provider.php?type=BPJS').then(function (l) {
        if (!Array.isArray(l)) return;
        $('mBayar').innerHTML = '<option value="">Semua</option>' + l.map(function (p) { return '<option value="' + esc(p.id) + '">' + esc(p.text) + '</option>'; }).join('');
        $('mBayar').value = f.bayar;
      });

      // ---------- aksi pasien (aturan sama dengan module/doctor|nurse/pemeriksaan) ----------
      $('mDaftar').addEventListener('click', function (e) {
        if (e.target.closest('[data-ulang]')) return muat();
        var k = e.target.closest('.pr-kartu'); if (!k) return;
        var r = baris.filter(function (x) { return String(x.id_visit) === k.getAttribute('data-id'); })[0]; if (!r) return;
        var b = e.target.closest('[data-aksi]'), a = b ? b.getAttribute('data-aksi') : r.perlu_hadir ? '' : 'buka';
        if (a === 'buka') buka(r);
        else if (a === 'panggil') panggil(r, b);
        else if (a === 'hadir' || a === 'tidakhadir') hadir(r, a === 'hadir');
      });
      function pergi(r) { try { sessionStorage.setItem('ms_arah', 'maju'); } catch (e) {} location.href = urlRekam(r); }

      // BPJS (dokter): riwayat iCare tampil dulu di dalam aplikasi, lalu lanjut ke rekam medis
      function buka(r) {
        if (perawat || String(r.id_provider) !== '1' || f.tab !== 'belum') return pergi(r);
        MS.icare({ id: r.id_visit, sub: [r.nama, MS.rm(r.nomor_rm)].filter(Boolean).join(' · '), lanjut: function () { pergi(r); } });
      }

      function hadir(r, ya) {
        MS.tanya({ jenis: ya ? '' : 'awas', judul: ya ? 'Pasien hadir?' : 'Pasien tidak hadir?', ya: ya ? 'Ya, hadir' : 'Ya, tidak hadir', bahaya: !ya,
          html: '<b>' + esc(r.nama) + '</b><br>Antrean ' + esc(r.visit_antrian || '-') + ' · ' + esc(MS.rm(r.nomor_rm) || 'tanpa RM') + (ya ? '' : '<br><span class="merah">Kunjungan akan dibatalkan.</span>') }).then(function (ok) {
          if (!ok) return;
          MS.toast('Sedang diproses…');
          MS.minta('../controller/wsbpjs/setHadir.php', { data: { visit_id: r.visit_ID, type: r.provider_name || '', statushadir: ya ? 1 : 2 } }).then(function (x) {
            if (!x.success) { MS.tanya({ jenis: 'err', judul: 'Gagal', isi: x.message || x.pesan || 'Gagal memproses.', tidak: null }); return muat(true); }
            if (!ya) { MS.toast('Kunjungan pasien dibatalkan.', 'ok'); return muat(true); }
            MS.minta('../controller/admisi/services/chackinv2.php', { data: { visit: r.visit_ID } }).then(function (p) {
              if (p.success) MS.toast(p.message || 'Pasien hadir & terdaftar di PCare.', 'ok');
              else MS.tanya({ jenis: 'awas', judul: 'Hadir tercatat', isi: p.galat ? 'Set hadir berhasil, namun server PCare tidak merespon.' : 'Set hadir berhasil, namun pendaftaran PCare gagal: ' + (p.message || '-'), tidak: null });
              muat(true);
            });
          });
        });
      }

      function panggil(r, b) {
        var dokter = String(r.id_doctor || '').replace(/\s+/g, ' ').trim();
        b.disabled = true; b.classList.add('jalan');
        var pulih = function () { b.disabled = false; b.classList.remove('jalan'); };
        if (perawat) {
          // web perawat: suara dari perangkat ini + layar antrean
          if ('speechSynthesis' in window) {
            speechSynthesis.cancel();
            var u = new SpeechSynthesisUtterance('Nomor antrean ' + r.visit_antrian + ', atas nama ' + r.nama + ', silakan menuju ruangan ' + dokter);
            u.lang = 'id-ID'; u.rate = 0.9;
            var id = speechSynthesis.getVoices().filter(function (v) { return v.lang === 'id-ID'; })[0]; if (id) u.voice = id;
            speechSynthesis.speak(u);
          }
          MS.minta('../controller/queue/poliCall.php', { json: { visit_ID: r.visit_ID } }).then(function (x) {
            if (x.status !== 'success') { pulih(); return MS.toast(x.message || x.pesan || 'Layar antrean gagal diperbarui.', 'err'); }
            MS.toast('Memanggil ' + r.nama, 'ok'); setTimeout(pulih, 5000);
          });
          return;
        }
        var tujuan = /^(drg|dr)\.?\s+/i.test(dokter) ? 'dokter ' + dokter.replace(/^(drg|dr)\.?\s*/i, '').trim() : /^bd\.?\s+/i.test(dokter) ? 'bidan ' + dokter.replace(/^bd\.?\s*/i, '').trim() : dokter;
        MS.minta('../controller/admisi/sound.php', { data: { text: 'Pasien atas nama ' + r.nama + ', dipersilakan masuk ke ruangan ' + tujuan,
          requestId: window.crypto && crypto.randomUUID ? crypto.randomUUID() : String(Date.now()) + Math.random(), nama: r.nama, nomor_visit: r.visit_ID } }).then(function (x) {
          if (!x.success) { pulih(); return MS.toast(x.message || x.pesan || 'Gagal memanggil pasien', 'err'); }
          MS.toast('Memanggil ' + r.nama, 'ok'); setTimeout(pulih, 5000);
        });
      }
    })();
  </script>
</body>
</html>
