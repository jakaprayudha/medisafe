<?php
/**
 * Form pemeriksaan medis versi mobile (RME tipe 2, padanan module/admin/pemeriksaan_b). Endpoint sama dengan web:
 * controller/visit/getasesment.php (baca), getDetails.php / getTherapi.php (kerangka), savePemeriksaan.php (simpan).
 * Kolom "Analyst" dan "Riwayat konsumsi obat" di form web tidak punya kolom di database (tidak pernah tersimpan),
 * jadi tidak ditampilkan di sini; keduanya tetap dikirim kosong karena endpoint membacanya.
 */
$judul = 'Pemeriksaan'; $warnaTema = '#f6f9fb'; $gaya = ['periksa']; require __DIR__ . '/_kepala.php'; ?>
<body class="p-beranda p-form">
  <div class="m-app dalam tugas">
    <header class="pt-kepala">
      <a class="pb-tombol" id="mKembali" href="periksa" data-mundur aria-label="Kembali ke rekam medis"></a>
      <div class="pq-judul"><h1>Pemeriksaan medis</h1><small id="mSub">&nbsp;</small></div>
    </header>
    <main class="pb-isi pf-isi">
      <div class="pf-info" id="mMuat" role="status"><span class="m-spin tampil"></span>Memuat data kunjungan…</div>
      <form id="formPemeriksaan" novalidate autocomplete="off" hidden>
        <input type="hidden" name="nomor_rm"><input type="hidden" name="nomor_visit"><input type="hidden" name="analyst"><input type="hidden" name="riwayat_konsumsi">
        <div class="pf-skrining" id="mCatatan" hidden><label>Catatan khusus</label><p></p></div>

        <section class="ph-panel pf-bagian" id="secVital">
          <div class="pf-judul"><h2>Tanda vital</h2></div>
          <div class="pf-kolom"><label for="kondisi_masuk">Kondisi masuk <span class="text-danger">*</span></label>
            <select name="kondisi_masuk" id="kondisi_masuk"><option>Baik</option><option>Lemah</option><option>Sedang</option><option>Buruk</option><option>Gawat Darurat</option><option>Tidak Sadar</option></select></div>
          <div class="pf-dua">
            <div class="pf-kolom"><label for="tekanan_darah">Tekanan darah <span class="text-danger">*</span></label><div class="pf-satuan"><input type="text" inputmode="numeric" maxlength="7" class="pf-input" id="tekanan_darah" name="tekanan_darah" placeholder="120/80" required><span>mmHg</span></div></div>
            <div class="pf-kolom"><label for="suhu">Suhu <span class="text-danger">*</span></label><div class="pf-satuan"><input type="number" inputmode="decimal" step="0.1" class="pf-input" id="suhu" name="suhu" required><span>°C</span></div></div>
            <div class="pf-kolom"><label for="nadi">Nadi <span class="text-danger">*</span></label><div class="pf-satuan"><input type="number" inputmode="decimal" step="any" class="pf-input" id="nadi" name="nadi" required><span>x/mnt</span></div></div>
            <div class="pf-kolom"><label for="respirasi">Napas <span class="text-danger">*</span></label><div class="pf-satuan"><input type="number" inputmode="decimal" step="any" class="pf-input" id="respirasi" name="respirasi" required><span>x/mnt</span></div></div>
            <div class="pf-kolom"><label for="tinggi">Tinggi <span class="text-danger">*</span></label><div class="pf-satuan"><input type="number" inputmode="decimal" step="any" class="pf-input" id="tinggi" name="tinggi" required><span>cm</span></div></div>
            <div class="pf-kolom"><label for="berat">Berat <span class="text-danger">*</span></label><div class="pf-satuan"><input type="number" inputmode="decimal" step="any" class="pf-input" id="berat" name="berat" required><span>kg</span></div></div>
            <div class="pf-kolom"><label for="bmi">BMI</label><div class="pf-satuan"><input type="text" class="pf-input hitung" id="bmi" name="bmi" readonly tabindex="-1" placeholder="Otomatis"></div></div>
          </div>
          <input type="hidden" id="bmi_ket" name="bmi_ket"><p class="pf-hasil"><span id="mBmi" class="vital-tag vital-tag--ok" hidden></span></p>
        </section>

        <section class="ph-panel pf-bagian">
          <div class="pf-judul"><h2>Pemeriksaan dokter</h2></div>
          <div class="pf-kolom"><label for="kerangka">Kerangka anamnesis</label><select name="kerangka" id="kerangka"><option value="">Tanpa kerangka</option></select></div>
          <div id="mAnamnesa" hidden><h3>Pilih anamnesis</h3><div class="pf-ceklis"></div></div>
          <div class="pf-kolom"><label for="anamnesa_text">Anamnesis</label><textarea id="anamnesa_text" name="anamnesa_text" rows="4" class="pf-input"></textarea></div>
          <div class="pf-kolom"><label for="pemeriksaan_fisik">Pemeriksaan fisik</label><textarea id="pemeriksaan_fisik" name="pemeriksaan_fisik" rows="3" class="pf-input"></textarea></div>
          <div class="pf-kolom"><label for="diagnosa">Diagnosis</label><textarea id="diagnosa" name="diagnosa" rows="3" class="pf-input"></textarea></div>
          <div id="mTerapi" hidden><h3>Pilih terapi</h3><div class="pf-ceklis"></div></div>
        </section>
        <a class="pf-tambah penuh" id="mObat"><span>Permintaan obat ke farmasi</span></a>

        <div class="pt-bawah"><button type="submit" name="simpan_pemeriksaan" class="m-btn pm-btn" id="mSimpan"><span class="m-spin"></span><span class="t">Simpan pemeriksaan</span></button></div>
      </form>
    </main>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
  <script src="assets/adaptor.js?v=<?= $v ?>"></script>
  <script src="../assets/js/vitalSign.js?v=1"></script>
  <script>
    (function () {
      var f = FormPeriksa(); if (!f) return;
      var $id = function (x) { return document.getElementById(x); }, esc = MS.esc, form = $id('formPemeriksaan');
      $('#kondisi_masuk, #kerangka').select2();
      $id('mObat').href = 'rme?hal=permintaan_farmasi&no=' + encodeURIComponent(f.no) + '&rm=' + encodeURIComponent(f.rm) + '&rme=b';
      $id('mObat').addEventListener('click', function () { try { sessionStorage.setItem('ms_fitur', 'Permintaan Farmasi'); } catch (e) {} });

      $id('tekanan_darah').addEventListener('input', function () {
        var v = this.value.replace(/[^\d/]/g, ''), a = v.split('/');
        // dua digit sistole (mis. 90/60) bisa diketik dengan garis miring sendiri; tiga digit disisipi otomatis
        this.value = a.length > 1 ? a[0].slice(0, 3) + '/' + a[1].slice(0, 3) : v.length > 3 ? v.slice(0, 3) + '/' + v.slice(3, 6) : v;
      });
      function bmi() {
        var t = parseFloat($id('tinggi').value), b = parseFloat($id('berat').value), k = '', n = '';
        if (t > 0 && b > 0) { n = (b / Math.pow(t / 100, 2)).toFixed(1); k = n < 18.5 ? 'Kurus (Underweight)' : n < 25 ? 'Normal' : n < 30 ? 'Berat Badan Lebih (Overweight)' : 'Obesitas'; }
        $id('bmi').value = n; $id('bmi_ket').value = k; label(k);
      }
      function label(k) { var e = $id('mBmi'); e.hidden = !k; e.textContent = k ? 'BMI: ' + k : ''; e.className = 'vital-tag vital-tag--' + (k === 'Normal' ? 'ok' : k === 'Obesitas' ? 'err' : 'warn'); }
      $id('tinggi').addEventListener('input', bmi); $id('berat').addEventListener('input', bmi);

      // daftar centang anamnesis / terapi: mencentang membuka kolom rinciannya
      function ceklis(wadah, jenis, data) {
        wadah.hidden = !data.length;
        wadah.querySelector('.pf-ceklis').innerHTML = data.map(function (x) {
          var id = jenis + '_' + x.id;
          return '<div class="pf-cek"><label class="pf-centang" for="' + id + '"><input type="checkbox" id="' + id + '"' + (x.pilih ? ' checked' : '') + '><span>' + esc(x.nama) + '</span></label>'
            + '<input type="text" class="pf-input" name="' + jenis + '[' + esc(x.id) + ']" value="' + esc(x.detail || '') + '" placeholder="Rincian" aria-label="Rincian ' + esc(x.nama) + '"' + (x.pilih ? '' : ' disabled hidden') + '></div>';
        }).join('');
      }
      form.addEventListener('change', function (e) {
        var c = e.target.closest('.pf-cek input[type=checkbox]'); if (!c) return;
        var i = c.closest('.pf-cek').querySelector('input[type=text]');
        i.disabled = i.hidden = !c.checked;
        if (c.checked) i.focus(); else i.value = '';
      });
      var A = $id('mAnamnesa'), T = $id('mTerapi');
      function ambil(u) { return MS.minta('../controller/visit/' + u).then(function (r) { if (r.status !== 'success') MS.toast(r.message || r.pesan || 'Gagal memuat daftar.', 'err'); return r.status === 'success' ? r.data : []; }); }
      $('#kerangka').on('change', function () {
        var v = this.value;
        ceklis(A, 'anamnesa', []); ceklis(T, 'terapi', []);
        if (!v) return;
        ambil('getDetails.php?id_anamnesa=' + encodeURIComponent(v)).then(function (d) { ceklis(A, 'anamnesa', d.map(function (x) { return { id: x.id_ass, nama: x.ass_name }; })); });
        ambil('getTherapi.php?id_anamnesa=' + encodeURIComponent(v)).then(function (d) { ceklis(T, 'terapi', d.map(function (x) { return { id: x.id_terapi, nama: x.terapi_name }; })); });
      });

      function isi() {
        return MS.minta('../controller/visit/getasesment.php?nomor_visit=' + encodeURIComponent(f.no)).then(function (r) {
          if (r.status !== 'success' || !r.pemeriksaan) throw new Error(r.message || r.pesan || 'Data kunjungan tidak ditemukan.');
          var p = r.pemeriksaan, angka = /^(suhu|nadi|respirasi|tinggi|berat|bmi)$/;
          ['tekanan_darah', 'suhu', 'nadi', 'respirasi', 'tinggi', 'berat', 'bmi', 'bmi_ket', 'pemeriksaan_fisik', 'diagnosa'].forEach(function (k) { var v = p[k]; $id(k).value = v == null || (angka.test(k) && +v === 0) ? '' : v; });
          $id('anamnesa_text').value = p.anamnesa || '';
          if (p.kondisi_masuk && [].some.call($id('kondisi_masuk').options, function (o) { return o.value === p.kondisi_masuk; })) $('#kondisi_masuk').val(p.kondisi_masuk).trigger('change');
          label(p.bmi_ket || '');
          ceklis(A, 'anamnesa', (r.anamnesa || []).map(function (x) { return { id: x.id_anamnesa_detail, nama: x.ass_name, detail: x.detail, pilih: 1 }; }));
          ceklis(T, 'terapi', (r.terapi || []).map(function (x) { return { id: x.id_terapi, nama: x.terapi_name, detail: x.detail, pilih: 1 }; }));
        });
      }
      function mulai() {
        // rekam.php memastikan kunjungan milik faskes ini; getasesment.php tidak memeriksanya
        f.info().then(function (d) {
          if (!d) throw new Error('Kunjungan tidak ditemukan atau koneksi terputus.');
          if (d.rme !== 'b') { location.replace(d.form); return; }
          var c = $id('mCatatan'); if (d.kunjungan.catatan && d.kunjungan.catatan !== '-') { c.hidden = false; c.querySelector('p').textContent = d.kunjungan.catatan; }
          $id('kerangka').insertAdjacentHTML('beforeend', (d.kerangka || []).map(function (k) { return '<option value="' + esc(k.id) + '">' + esc(k.nama) + '</option>'; }).join(''));
          return isi().then(function () { $id('mMuat').hidden = true; form.hidden = false; });
        }).catch(function (e) {
          var m = $id('mMuat'); m.className = 'pf-info galat';
          m.innerHTML = '<p>' + esc(e.message) + '</p><button type="button" class="pa-aktifkan">Muat ulang</button>';
          m.querySelector('button').onclick = function () { location.reload(); };
        });
      }
      form.addEventListener('submit', function (e) {
        e.preventDefault();
        var b = $id('mSimpan'); if (b.disabled) return;
        var wajib = ['tekanan_darah', 'suhu', 'nadi', 'respirasi', 'tinggi', 'berat'].map($id);
        if (MS.tandaiKosong(wajib)) return MS.toast('Lengkapi tanda vital yang wajib diisi.', 'err');
        MS.tombolMuat(b, true, 'Menyimpan…');
        MS.minta('../controller/visit/savePemeriksaan.php', { data: new URLSearchParams(new FormData(form)) }).then(function (r) {
          MS.tombolMuat(b, false, 'Simpan pemeriksaan');
          if (r.status !== 'success') return MS.tanya({ jenis: 'err', judul: 'Gagal menyimpan', isi: r.message || r.pesan || 'Coba beberapa saat lagi.', tidak: null });
          f.bersih();
          MS.toast(r.message || 'Pemeriksaan tersimpan.', 'ok');
          isi().catch(function () {});
        });
      });
      mulai();
    })();
  </script>
</body>
</html>
