<?php $judul = 'Rekam medis'; $warnaTema = '#f6f9fb'; $gaya = ['periksa']; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-rekam">
  <div class="m-app dalam tugas">
    <header class="pt-kepala">
      <a class="pb-tombol" id="mKembali" href="periksa" data-mundur aria-label="Kembali ke daftar pasien"></a>
      <h1>Rekam medis</h1>
      <img class="pb-logo" src="icons/icon-192.png" alt="Medisafe">
    </header>
    <main class="pb-isi pr-isi" id="mIsi">
      <div class="ph-panel"><span class="m-skel" style="width:55%;height:20px"></span><span class="m-skel" style="width:75%;margin-top:12px"></span><span class="m-skel" style="width:40%;margin-top:12px"></span></div>
      <div class="ph-panel"><span class="m-skel" style="width:70%"></span><span class="m-skel" style="width:60%;margin-top:16px"></span><span class="m-skel" style="width:65%;margin-top:16px"></span></div>
    </main>
  </div>
  <div class="pt-bawah" id="mBawah" hidden><button type="button" class="m-btn pm-btn" id="mSelesai"><span class="m-spin"></span><span class="t">Selesaikan pemeriksaan</span></button></div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="assets/icare.js?v=<?= $v ?>"></script>
  <script>
    (function () {
      var $ = function (id) { return document.getElementById(id); }, esc = MS.esc;
      var no = new URLSearchParams(location.search).get('no') || '', data = null;
      $('mKembali').innerHTML = MS.ikon('kembali');
      MS.sesi();

      function tgl(s) { return s ? new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : ''; }
      var STATUS = { 0: ['Menunggu', 'tunggu'], 1: ['Diperiksa', 'periksa'], 3: ['Selesai', 'selesai'], 4: ['Selesai', 'selesai'], 99: ['Batal', 'batal'], 10: ['Belum check-in', 'tunggu'] };

      function gambar(d) {
        var p = d.pasien, k = d.kunjungan, st = STATUS[k.status] || ['–', ''], hw = d.hewan || null;
        var ket = [p.gender, p.umur, MS.rm(p.rm)].filter(Boolean).join(' · ');
        var rinci = [['Tanggal lahir', tgl(p.lahir)], ['Dokter', k.dokter], ['Kunjungan', [tgl(k.tanggal), k.jam].filter(Boolean).join(' · ')], ['No. kunjungan', k.no], ['No. BPJS', p.bpjs], ['NIK', p.nik], ['Prolanis', p.prolanis], ['PRB', p.prb]];
        if (hw) rinci = rinci.concat([['Pemilik', [hw.pemilik, hw.telepon_pemilik].filter(Boolean).join(' · ')], ['Spesies', [hw.spesies, hw.ras, hw.warna].filter(Boolean).join(' · ')], ['Microchip', hw.microchip], ['Steril', hw.steril === 1 ? 'Sudah' : hw.steril === 0 ? 'Belum' : ''], ['Tanda khusus', hw.tanda_khusus], ['Status', hw.status === 'meninggal' ? 'Meninggal ' + (hw.tgl_meninggal || '') : '']]);
        rinci = rinci.filter(function (x) { return x[1]; });
        var h = '<section class="ph-panel pr-pasien">'
          + '<div class="pr-atas"><span class="pr-foto" id="mFoto">' + esc((p.nama || '?').charAt(0).toUpperCase()) + '</span>'
          + '<div class="pr-teks"><b>' + esc(p.nama || '-') + '</b><small>' + esc(ket) + '</small><small>' + esc([k.poli, k.bayar].filter(Boolean).join(' · ')) + '</small></div>'
          + '<div class="pr-kanan"><span class="pr-status ' + st[1] + '">' + st[0] + '</span><small>' + (k.antrean ? 'No. ' + esc(k.antrean) : '') + '</small></div></div>'
          + (d.alergi.length ? '<p class="pr-alergi">' + MS.ikon('awas', 'ik', 'fill') + '<span><b>Alergi</b> ' + esc(d.alergi.join(' · ')) + '</span></p>' : '')
          + (k.catatan && k.catatan !== '-' ? '<p class="pr-skrining"><b>Catatan awal</b> ' + esc(k.catatan) + '</p>' : '')
          + (d.vital.length ? '<div class="pr-vital">' + d.vital.map(function (v) { return '<div><small>' + esc(v.label) + '</small><b>' + esc(v.nilai) + '</b><i>' + esc(v.satuan) + '</i></div>'; }).join('') + '</div>' : '')
          + '<details class="pr-rinci"><summary>Data lengkap pasien' + MS.ikon('bawah') + '</summary><dl>' + rinci.map(function (x) { return '<div><dt>' + esc(x[0]) + '</dt><dd>' + esc(x[1]) + '</dd></div>'; }).join('') + '</dl></details></section>';

        h += '<a class="pr-utama" href="' + esc(d.form) + '">' + MS.ikon('stetoskop', 'ik', 'duotone') + '<span class="pr-teks"><b>' + (d.hewan || /rme_hewan/.test(d.form) ? 'Pemeriksaan hewan' : 'Pemeriksaan medis') + '</b><small>' + esc(k.diagnosa || (d.vital.length ? 'Tanda vital sudah diisi, diagnosis belum' : 'Tanda vital, anamnesis, dan diagnosis')) + '</small></span>' + MS.ikon('panah') + '</a>';
        if (d.icare) h += '<button type="button" class="pr-icare" id="mIcare">' + MS.ikon('riwayat') + 'Lihat riwayat iCare BPJS</button>';
        h += d.menu.map(function (g) {
          return '<h2 class="pb-seksi">' + esc(g.nama) + '</h2><div class="pa-kartu">' + g.isi.map(function (m) {
            return '<a class="pa-baris pa-link pr-menu" href="' + esc(m.url) + '" data-label="' + esc(m.label) + '"><span class="pa-ikon">' + MS.ikon(m.ikon, 'ik', 'duotone') + '</span><span class="pa-teks"><b>' + esc(m.label) + '</b></span><span class="pa-panah">' + MS.ikon('panah') + '</span></a>';
          }).join('') + '</div>';
        }).join('');
        if (d.selesai.teks) h += '<p class="pr-tutup ' + (k.status === 99 ? 'batal' : '') + '">' + MS.ikon(k.status === 99 ? 'silang' : 'cekbulat', 'ik', 'fill') + esc(d.selesai.teks) + '</p>';
        $('mIsi').innerHTML = h;
        $('mBawah').hidden = !d.selesai.tombol;
        $('mSelesai').querySelector('.t').textContent = d.selesai.label;

        // foto pasien; bila gagal pakai foto wajah, selain itu huruf awal nama
        (function coba(i) {
          if (!p.foto[i]) return;
          var im = new Image();
          im.alt = 'Foto ' + p.nama;
          im.onload = function () { var f = $('mFoto'); f.textContent = ''; f.appendChild(im); f.onclick = function () { MS.tanya({ judul: p.nama, html: '<img class="pr-foto-besar" alt="" src="' + esc(im.src) + '">', ya: 'Tutup', tidak: null }); }; };
          im.onerror = function () { coba(i + 1); };
          im.src = p.foto[i];
        })(0);
        // nama pasien untuk kepala halaman berikutnya (hanya selama aplikasi terbuka)
        try { sessionStorage.setItem('ms_pasien', JSON.stringify({ no: no, nama: p.nama, ket: ket })); } catch (e) {}
        var ic = $('mIcare'); if (ic) ic.onclick = icare;
      }
      function muat() {
        fetch('rekam.php?no=' + encodeURIComponent(no), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } })
          .then(function (r) { return r.json(); }).catch(function () { return { ok: false, pesan: navigator.onLine ? 'Gagal memuat rekam medis.' : 'Tidak ada koneksi internet.' }; })
          .then(function (d) {
            if (d.ok) { data = d; return gambar(d); }
            if (data) return;
            $('mIsi').innerHTML = '<div class="pq-kosong galat">' + MS.ikon('web') + '<p>' + esc(d.pesan) + '</p><button type="button" class="pa-aktifkan" id="mUlang">Coba lagi</button></div>';
            $('mUlang').onclick = muat;
          });
      }
      // judul halaman fitur diingat supaya langsung tampil saat dibuka
      $('mIsi').addEventListener('click', function (e) {
        var a = e.target.closest('.pr-menu');
        if (a) try { sessionStorage.setItem('ms_fitur', a.getAttribute('data-label')); } catch (x) {}
      });
      function icare() { MS.icare({ id: data.kunjungan.id, sub: [data.pasien.nama, MS.rm(data.pasien.rm)].filter(Boolean).join(' · ') }); }
      $('mSelesai').addEventListener('click', function () {
        var b = this, label = data.selesai.label;
        MS.tanya({ jenis: 'awas', judul: 'Selesaikan pemeriksaan?', isi: data.pasien.nama + ' akan dianggap selesai diperiksa.', ya: 'Ya, selesaikan' }).then(function (ya) {
          if (!ya) return;
          MS.tombolMuat(b, true, 'Menyimpan…');
          MS.minta('../controller/visit/selesaikanPemeriksaan.php', { json: { visit_ID: no } }).then(function (r) {
            MS.tombolMuat(b, false, label);
            if (r.status !== 'success') return MS.tanya({ jenis: 'err', judul: 'Gagal', isi: r.message || r.pesan || 'Gagal menyimpan.', tidak: null });
            MS.toast('Pemeriksaan selesai.', 'ok');
            setTimeout(function () { try { sessionStorage.setItem('ms_arah', 'mundur'); } catch (e) {} location.href = 'periksa'; }, 900);
          });
        });
      });
      window.addEventListener('pageshow', function (e) { if (e.persisted) muat(); });
      muat();
    })();
  </script>
</body>
</html>
