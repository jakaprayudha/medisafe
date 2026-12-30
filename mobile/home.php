<?php $judul = 'Beranda'; $warnaTema = '#f6f9fb'; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda">
  <div class="m-app dalam">
    <header class="pb-kepala">
      <div class="pb-merek"><img src="icons/icon-192.png" alt=""><span>Medisafe</span></div>
      <a class="pb-tombol" id="mWeb" href="../module/admin" aria-label="Buka versi web lengkap"></a>
      <a class="pb-avatar" id="mAvatar" href="akun" aria-label="Akun saya">·</a>
    </header>

    <main class="pb-isi">
      <div class="pb-salam"><small id="mSalam">Selamat datang</small><b id="mNama"><span class="m-skel" style="width:180px"></span></b></div>

      <!-- absensi hari ini -->
      <a class="ph-absen" href="absensi" id="mAbsen">
        <span class="ph-hias"><svg viewBox="60 30 390 450" fill="none" stroke-width="42" aria-hidden="true"><path d="M326 247V124a60 60 0 0 0-120 0v40h-41a60.500 60.500 0 0 0 0 121h219" stroke="#fff"/><circle cx="405" cy="285" r="21" fill="#fff"/><path d="M384 285h21" stroke="#fff"/><path d="M206 323v63a60 60 0 0 0 120 0v-80" stroke="#fff"/></svg></span>
        <span class="ph-atas"><span id="mTanggal"></span><span id="mShift"></span></span>
        <b id="mAbsenJudul">Memuat absensi…</b>
        <span class="ph-bawah"><small id="mAbsenKet">&nbsp;</small><span class="ph-aksi" id="mAbsenAksi">Buka</span></span>
      </a>

      <nav class="ph-pintas" id="mPintas" aria-label="Menu peran"></nav>

      <!-- ringkasan hari ini sesuai peran (mobile/ringkasan.php) -->
      <section class="ph-panel" id="mPeranSeksi" hidden>
        <div class="ph-judul"><h2 id="mPeranJudul">Hari ini</h2><a id="mPeranUrl" href="#">Lihat semua</a></div>
        <div class="ph-angka" id="mPeranKartu"></div>
        <div class="ph-daftar" id="mPeranDaftar" hidden></div>
      </section>

      <!-- grafik interaktif (Chart.js, mobile/assets/chart.umd.min.js) -->
      <section class="ph-panel" id="mGrafikSeksi" hidden>
        <div class="ph-judul"><h2 id="mGrafikJudul">Statistik</h2>
          <div class="pg-mode" role="tablist">
            <button type="button" class="aktif" data-mode="tren" role="tab" aria-selected="true">Tren</button>
            <button type="button" data-mode="komposisi" role="tab" aria-selected="false" id="mModeKomposisi">Hari ini</button>
          </div>
        </div>
        <div class="pg-atas">
          <div class="pg-sorot"><b id="mSorotNilai">–</b><small id="mSorotKet">Ketuk grafik untuk detail</small></div>
          <div class="pg-rentang" id="mRentang">
            <button type="button" class="aktif" data-rentang="7">7H</button>
            <button type="button" data-rentang="30">30H</button>
          </div>
        </div>
        <div class="pg-kanvas"><canvas id="mGrafik" aria-label="Grafik" role="img"></canvas></div>
        <div class="pg-legenda" id="mLegenda"></div>
      </section>

      <section class="ph-panel" id="mRekapSeksi" hidden>
        <div class="ph-judul"><h2>Kehadiran bulan ini</h2><a href="absensi">Riwayat</a></div>
        <div class="ph-rekap">
          <a href="absensi"><span>Hadir</span><b><i id="mHadir">0</i> hari</b><small id="mHadirKet"></small></a>
          <a href="../module/admin/hrd_saya"><span>Sisa cuti</span><b><i id="mCuti">0</i> hari</b><em><u id="mCutiBar"></u></em><small id="mCutiKet"></small></a>
        </div>
      </section>
    </main>
  </div>
  <nav class="m-nav" id="mNav" aria-label="Menu utama"></nav>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); };
      $('mWeb').innerHTML = MS.ikon('web');

      var jamNow = new Date().getHours();
      $('mSalam').textContent = jamNow < 11 ? 'Selamat pagi' : jamNow < 15 ? 'Selamat siang' : jamNow < 19 ? 'Selamat sore' : 'Selamat malam';
      $('mTanggal').innerHTML = MS.esc(new Date().toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'short' }));

      function isiUser(x) {
        if (!x) return;
        // nama depan tanpa gelar (dr., drg., Ns., apt., Bd., …)
        var kata = (x.nama || x.username).split(/[\s,]+/).filter(function (w) { return w && !/\.$/.test(w) && !/^(dr|drg|ns|apt|bd|hj?)$/i.test(w); });
        $('mNama').textContent = x.nama || x.username;
        $('mAvatar').textContent = (kata[0] || x.username || '?').charAt(0).toUpperCase();
        $('mSalam').textContent = $('mSalam').textContent.split(' · ')[0] + (x.klinik ? ' · ' + x.klinik : '');
        $('mWeb').href = x.web || '../module/admin';
        // 4 kotak pintasan sesuai peran (mobile/auth.php mbPintas)
        var pintas = x.pintas && x.pintas.length ? x.pintas : (x.menu || []).map(function (m) { return { label: m.label, ikon: m.ikon, url: m.url, warna: 'biru' }; });
        $('mPintas').innerHTML = pintas.slice(0, 4).map(function (m) {
          return '<a href="' + MS.esc(m.url) + '"><span class="ph-ikon">' + MS.ikon(m.ikon, 'ik', 'duotone') + '</span><span>' + MS.esc(m.label) + '</span></a>';
        }).join('');
      }
      MS.halaman('home').then(isiUser);

      function muatRingkasan() { MS.ringkasan(7).then(function (r) {
        // gagal memuat: beri tahu dan sediakan tombol ulang (dulu panel hilang tanpa keterangan)
        if (r && !r.ok && (r.gagal || !r.pesan)) {
          $('mPeranSeksi').hidden = false;
          $('mPeranUrl').hidden = true;
          $('mPeranKartu').innerHTML = '';
          $('mPeranDaftar').hidden = false;
          $('mPeranDaftar').innerHTML = '<p class="ph-kosong">Ringkasan belum bisa dimuat.</p><button type="button" class="pa-aktifkan" style="margin-top:10px">Coba lagi</button>';
          $('mPeranDaftar').querySelector('button').onclick = muatRingkasan;
          return;
        }
        $('mPeranUrl').hidden = $('mPeranDaftar').hidden = false;
        if (!r || !r.daftar) $('mPeranDaftar').hidden = true;
        if (r && r.ok) siapkanGrafik(r);
        if (!r || !r.ok || !r.kartu || !r.kartu.length) return;
        $('mPeranSeksi').hidden = false;
        $('mPeranJudul').textContent = r.judul || 'Hari ini';
        if (r.url) $('mPeranUrl').href = r.url; else $('mPeranUrl').hidden = true;
        $('mPeranKartu').innerHTML = r.kartu.map(function (k) {
          return '<div><b' + (typeof k.nilai === 'string' ? ' class="uang"' : '') + '>' + MS.esc(k.nilai) + '</b><span>' + MS.esc(k.label) + '</span></div>';
        }).join('');
        var d = r.daftar;
        if (d) {
          var el = $('mPeranDaftar');
          el.hidden = false;
          el.innerHTML = '<div class="ph-sub">' + MS.esc(d.judul) + '</div>' + (d.item && d.item.length ? d.item.map(function (x) {
            return '<a class="ph-baris" href="' + MS.esc(r.url || '#') + '"><span class="ph-no">' + MS.esc(x.a == null || x.a === '' ? '–' : x.a) + '</span>'
              + '<span class="ph-teks"><b>' + MS.esc(x.b || '-') + '</b><small>' + MS.esc(x.c || '') + '</small></span>' + MS.ikon('panah') + '</a>';
          }).join('') : '<p class="ph-kosong">' + MS.esc(d.kosong) + '</p>');
        }
      }); }
      muatRingkasan();

      // ---------- grafik interaktif ----------
      var WARNA = { biru: '#51ade5', hijau: '#356f95', kuning: '#ed127c', ungu: '#f7a8cd', merah: '#d64545' };
      var PALET = ['#51ade5', '#ed127c', '#356f95', '#f7a8cd'];
      // status memakai warna bermakna; pembagian per poli memakai palet logo
      function warnaBagian(x, i) { return /poli/i.test(dataKomp.judul) ? PALET[i % 4] : (WARNA[x.warna] || PALET[i % 4]); }
      var grafik = null, dataTren = null, dataKomp = null, mode = 'tren', rentang = 7, chartSiap = null;
      function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
      function ringkasRp(n) { return n >= 1e6 ? 'Rp ' + (n / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt' : n >= 1e3 ? 'Rp ' + Math.round(n / 1e3) + ' rb' : 'Rp ' + n; }
      function fmt(v, satuan) { return satuan === 'rp' ? rp(v) : (+v).toLocaleString('id-ID'); }
      function muatChart() {
        // Chart.js dimuat hanya saat ada data grafik (±200 KB), sekali saja
        if (chartSiap) return chartSiap;
        chartSiap = new Promise(function (ok, gagal) {
          if (window.Chart) return ok();
          var sc = document.createElement('script');
          sc.src = 'assets/chart.umd.min.js?v=4.4.1';
          sc.onload = ok; sc.onerror = gagal;
          document.head.appendChild(sc);
        });
        return chartSiap;
      }
      function siapkanGrafik(r) {
        dataTren = r.grafik || null;
        dataKomp = r.komposisi && r.komposisi.data && r.komposisi.data.length ? r.komposisi : null;
        if (!dataTren && !dataKomp) return;
        $('mModeKomposisi').hidden = !dataKomp;
        if (!dataTren) mode = 'komposisi';
        muatChart().then(function () { $('mGrafikSeksi').hidden = false; gambar(); }, function () {});
      }
      function sorot(nilai, ket) { $('mSorotNilai').textContent = nilai; $('mSorotKet').textContent = ket; }
      function sorotTotal() {
        if (mode === 'komposisi') {
          var tot = dataKomp.data.reduce(function (a, d) { return a + d.nilai; }, 0);
          sorot(tot.toLocaleString('id-ID'), 'total ' + dataKomp.judul.toLowerCase() + '');
          return;
        }
        var s0 = dataTren.seri[0], tot0 = s0.data.reduce(function (a, b) { return a + b; }, 0);
        sorot(s0.satuan === 'rp' ? ringkasRp(tot0) : tot0.toLocaleString('id-ID'), s0.nama.toLowerCase() + ' ' + rentang + ' hari terakhir');
      }
      function legenda(items) {
        $('mLegenda').innerHTML = items.map(function (it, i) {
          return '<button type="button" data-i="' + i + '" class="' + (it.mati ? 'mati' : '') + '"><i style="background:' + it.warna + '"></i>' + MS.esc(it.nama) + '</button>';
        }).join('');
      }
      function gambar() {
        if (grafik) { grafik.destroy(); grafik = null; }
        document.querySelectorAll('.pg-mode button').forEach(function (b) { var a = b.getAttribute('data-mode') === mode; b.classList.toggle('aktif', a); b.setAttribute('aria-selected', a); });
        $('mRentang').hidden = mode !== 'tren';
        var ctx = $('mGrafik').getContext('2d');
        Chart.defaults.font.family = '"Plus Jakarta Sans", system-ui, sans-serif';
        Chart.defaults.color = '#6b7684';
        if (mode === 'komposisi') {
          $('mGrafikJudul').textContent = dataKomp.judul;
          var d = dataKomp.data;
          grafik = new Chart(ctx, {
            type: 'doughnut',
            data: { labels: d.map(function (x) { return x.label; }), datasets: [{ data: d.map(function (x) { return x.nilai; }), backgroundColor: d.map(function (x, i) { return warnaBagian(x, i); }), borderWidth: 3, borderColor: '#fff', hoverOffset: 10 }] },
            options: {
              cutout: '76%', maintainAspectRatio: false, animation: { animateRotate: true, duration: 600 },
              plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { var t = c.dataset.data.reduce(function (a, b) { return a + b; }, 0); return ' ' + c.label + ': ' + c.parsed + (t ? ' (' + Math.round(c.parsed / t * 100) + '%)' : ''); } } } },
              onClick: function (e, el) { if (!el.length) return sorotTotal(); var i = el[0].index, t = d.reduce(function (a, x) { return a + x.nilai; }, 0); sorot(d[i].nilai.toLocaleString('id-ID'), d[i].label + (t ? ' · ' + Math.round(d[i].nilai / t * 100) + '% dari total' : '')); }
            }
          });
          legenda(d.map(function (x, i) { return { nama: x.label + ' · ' + x.nilai, warna: warnaBagian(x, i) }; }));
          sorotTotal();
          return;
        }
        var g = dataTren;
        $('mGrafikJudul').textContent = g.judul;
        var ada2 = g.seri.some(function (s) { return s.sumbu === 'y2'; });
        var tinggi = Math.max.apply(null, g.seri[0].data.concat([1]));
        grafik = new Chart(ctx, {
          data: {
            labels: g.label,
            datasets: g.seri.map(function (s, i) {
              var w = PALET[i % 4];
              if (s.tipe === 'line') return { type: 'line', label: s.nama, data: s.data, yAxisID: s.sumbu, borderColor: w, backgroundColor: w, borderWidth: 2, cubicInterpolationMode: 'monotone', pointRadius: 0, pointHoverRadius: 6, pointBackgroundColor: '#fff', order: 0 };
              return { type: 'bar', label: s.nama, data: s.data, yAxisID: s.sumbu, backgroundColor: function (c) { return c.dataIndex === g.label.length - 1 ? w : '#d3eaf8'; }, hoverBackgroundColor: w, borderRadius: 6, borderSkipped: 'bottom', maxBarThickness: 20, order: 1 };
            })
          },
          options: {
            maintainAspectRatio: false, interaction: { mode: 'index', intersect: false },
            animation: { duration: 500 },
            scales: {
              x: { grid: { display: false }, border: { display: false }, ticks: { maxRotation: 0, autoSkip: true, maxTicksLimit: g.rentang > 7 ? 6 : 7, font: { size: 11 } } },
              y: { beginAtZero: true, grid: { color: '#eef2f6' }, border: { display: false }, suggestedMax: tinggi < 4 ? 4 : undefined,
                ticks: { precision: 0, maxTicksLimit: 5, font: { size: 11 }, callback: function (v) { return g.seri[0].satuan === 'rp' ? ringkasRp(v) : v; } } },
              y2: { display: ada2, position: 'right', beginAtZero: true, grid: { display: false }, border: { display: false },
                ticks: { precision: 0, maxTicksLimit: 5, font: { size: 11 }, callback: function (v) { var s = g.seri.filter(function (x) { return x.sumbu === 'y2'; })[0]; return s && s.satuan === 'rp' ? ringkasRp(v) : v; } } }
            },
            plugins: {
              legend: { display: false },
              tooltip: { backgroundColor: '#17384d', padding: 10, cornerRadius: 12, titleFont: { weight: '700' }, callbacks: { label: function (c) { return ' ' + c.dataset.label + ': ' + fmt(c.parsed.y, g.seri[c.datasetIndex].satuan); } } }
            },
            onClick: function (e, el) {
              if (!el.length) return sorotTotal();
              var i = el[0].index;
              sorot(fmt(g.seri[0].data[i], g.seri[0].satuan), g.label[i] + ' · ' + g.seri.map(function (s) { return s.nama.toLowerCase() + ' ' + fmt(s.data[i], s.satuan); }).join(' · '));
            }
          }
        });
        legenda(g.seri.map(function (s, i) { return { nama: s.nama, warna: PALET[i % 4] }; }));
        sorotTotal();
      }
      // legenda: ketuk untuk sembunyikan/tampilkan seri (tren) atau bagian (donut)
      $('mLegenda').addEventListener('click', function (e) {
        var b = e.target.closest('[data-i]');
        if (!b || !grafik) return;
        var i = +b.getAttribute('data-i');
        if (mode === 'komposisi') grafik.toggleDataVisibility(i);
        else grafik.setDatasetVisibility(i, !grafik.isDatasetVisible(i));
        b.classList.toggle('mati');
        grafik.update();
      });
      document.querySelector('.pg-mode').addEventListener('click', function (e) {
        var b = e.target.closest('[data-mode]');
        if (!b || b.getAttribute('data-mode') === mode) return;
        mode = b.getAttribute('data-mode');
        gambar();
      });
      $('mRentang').addEventListener('click', function (e) {
        var b = e.target.closest('[data-rentang]');
        if (!b || +b.getAttribute('data-rentang') === rentang) return;
        rentang = +b.getAttribute('data-rentang');
        document.querySelectorAll('#mRentang button').forEach(function (x) { x.classList.toggle('aktif', x === b); });
        sorot('…', 'Memuat ' + rentang + ' hari');
        MS.ringkasan(rentang).then(function (r) { if (r && r.ok && r.grafik) { dataTren = r.grafik; gambar(); } else sorotTotal(); });
      });

      MS.hrd('saya').then(function (r) {
        var judul = $('mAbsenJudul'), ket = $('mAbsenKet'), kartu = $('mAbsen'), aksi = $('mAbsenAksi');
        var jam = function (t) { return t ? String(t).substr(11, 5) : ''; };
        if (!r.success) { judul.textContent = 'Absensi'; ket.textContent = r.message || 'Gagal memuat absensi.'; return; }
        if (!r.terdaftar) { judul.textContent = 'Belum terdaftar'; ket.textContent = 'Akun belum tertaut ke data pegawai'; return; }
        var sh = r.shift_hari_ini, buka = r.absen_terbuka, hi = r.hari_ini;
        if (sh) $('mShift').textContent = String(sh.jam_masuk).substr(0, 5) + ' – ' + String(sh.jam_pulang).substr(0, 5);
        if (buka) { judul.textContent = 'Sedang bertugas'; ket.textContent = 'Masuk pukul ' + jam(buka.jam_masuk); aksi.textContent = 'Absen pulang'; }
        else if (hi && hi.jam_masuk) { judul.textContent = 'Absensi lengkap'; ket.textContent = jam(hi.jam_masuk) + ' – ' + jam(hi.jam_pulang); aksi.textContent = 'Lihat'; kartu.classList.add('tenang'); }
        else if (hi) { judul.textContent = 'Tercatat ' + hi.status; ket.textContent = 'Tidak perlu absen hari ini'; aksi.textContent = 'Lihat'; kartu.classList.add('tenang'); }
        else { judul.textContent = 'Belum absen masuk'; ket.textContent = sh ? 'Shift ' + sh.nama : 'Tidak ada jadwal shift'; aksi.textContent = 'Absen masuk'; }

        var rk = r.rekap, sc = r.saldo_cuti;
        if (rk || sc) {
          $('mRekapSeksi').hidden = false;
          var hadir = rk ? +rk.hadir || 0 : 0, telat = rk ? +rk.telat_kali || 0 : 0;
          $('mHadir').textContent = hadir;
          $('mHadirKet').textContent = !hadir ? 'Belum ada catatan' : telat ? telat + '× terlambat' : 'Selalu tepat waktu';
          if (sc) {
            var sisa = Math.max(0, (+sc.kuota || 0) - (+sc.pakai || 0));
            $('mCuti').textContent = sisa;
            $('mCutiKet').textContent = 'Dari ' + (+sc.kuota || 0) + ' hari setahun';
            $('mCutiBar').style.width = (sc.kuota > 0 ? Math.round(sisa / sc.kuota * 100) : 0) + '%';
          }
        }
      });
    })();
  </script>
</body>
</html>
