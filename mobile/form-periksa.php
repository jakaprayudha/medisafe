<?php
/**
 * Form pemeriksaan medis versi mobile (RME tipe 1, padanan module/admin/kunjungan).
 * Aturan, validasi, PCare, dan rujukan memakai skrip yang sama dengan web: controller/doctor/kunjunganrj.js.
 * id dan name kolom wajib sama dengan module/admin/kunjungan.php; tampilannya lewat assets/adaptor.js.
 */
$judul = 'Pemeriksaan'; $warnaTema = '#f6f9fb'; $gaya = ['periksa']; require __DIR__ . '/_kepala.php';
$akar = dirname(__DIR__); ?>
<body class="p-beranda p-form">
  <div class="m-app dalam tugas">
    <header class="pt-kepala">
      <a class="pb-tombol" id="mKembali" href="periksa" data-mundur aria-label="Kembali ke rekam medis"></a>
      <div class="pq-judul"><h1>Pemeriksaan medis</h1><small id="mSub">&nbsp;</small></div>
      <span class="pf-mode" id="visitModeBadge">Memuat…</span>
    </header>

    <nav class="pf-langkah" aria-label="Bagian pemeriksaan">
      <button type="button" class="step-btn" data-jump="#secVital" id="stepNavVital"><b>Vital</b><small id="stepMetaVital">0/8 wajib</small></button>
      <button type="button" class="step-btn" data-jump="#secAnamnesis" id="stepNavAnamnesis"><b>Anamnesis</b><small id="stepMetaAnamnesis">Belum diisi</small></button>
      <button type="button" class="step-btn" data-jump="#secDiagnosa" id="stepNavDiagnosa"><b>Diagnosis</b><small id="stepMetaDiagnosa">Belum dipilih</small></button>
      <button type="button" class="step-btn" data-jump="#secPulang" id="stepNavPulang"><b>Pulang</b><small id="stepMetaPulang">Berobat Jalan</small></button>
    </nav>

    <main class="pb-isi pf-isi">
      <div class="pf-info d-none" id="formLoadingState" role="status"><span class="m-spin tampil"></span>Memuat data kunjungan…</div>
      <div class="pf-info galat d-none" id="formErrorState" role="alert"><p><b>Data kunjungan gagal dimuat.</b> <span id="formErrorText"></span></p><button type="button" class="pa-aktifkan" id="btnRetryLoad">Muat ulang</button></div>

      <form id="formPemeriksaan" method="POST" novalidate onsubmit="return false;" autocomplete="off">
        <input type="hidden" name="nomor_rm"><input type="hidden" name="nomor_visit">
        <input type="hidden" name="id_patient" id="id_patient"><input type="hidden" id="terapiObat" name="terapiObat">
        <input type="hidden" id="terapiNonObat" name="terapiNonObat"><input type="hidden" id="bmhp" name="bmhp">
        <input type="hidden" id="tglDaftar" name="tglDaftar"><input type="hidden" name="typeRujukan" id="typeRujukan" value="normal">
        <input type="hidden" name="noKartu" id="noKartu"><input type="hidden" name="kdPoli" id="kode_poli">
        <input type="hidden" name="nmPoli" id="nama_poli"><input type="hidden" name="kdDokter" id="kdDokter">
        <input type="hidden" name="nmDokter" id="nmDokter"><input type="hidden" name="noKunjungan" id="noKunjungan">
        <input type="hidden" name="kdTkp" value="10"><input type="hidden" name="status_pasien" id="status_pasien">
        <input type="hidden" name="catatan" id="catatanRujukan">

        <div class="pf-skrining d-none" id="screeningBox"><label for="visit_notes">Catatan skrining awal</label><input type="text" id="visit_notes" name="visit_notes" readonly></div>

        <section class="ph-panel pf-bagian" id="secVital">
          <div class="pf-judul"><h2>Tanda vital</h2><span class="sec-pill" id="pillVital">Belum lengkap</span></div>
          <div class="pf-dua">
          <div class="pf-kolom field-wrap" data-field="tinggiBadan">
            <label for="tinggiBadan"><span>Tinggi <span class="text-danger">*</span></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="decimal" class="pf-input" name="tinggiBadan" id="tinggiBadan" min="30" max="250" step="0.1" required><span>cm</span></div>
            <div class="field-error" id="err-tinggiBadan">Isi 30 sampai 250 cm.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="beratBadan">
            <label for="beratBadan"><span>Berat <span class="text-danger">*</span></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="decimal" class="pf-input" name="beratBadan" id="beratBadan" min="1" max="300" step="0.1" required><span>kg</span></div>
            <div class="field-error" id="err-beratBadan">Isi 1 sampai 300 kg.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="lingkarPerut">
            <label for="lingkarPerut"><span>Lingkar perut <span class="text-danger">*</span></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="decimal" class="pf-input" name="lingkarPerut" id="lingkarPerut" min="20" max="250" step="0.1" required><span>cm</span></div>
            <div class="field-error" id="err-lingkarPerut">Isi 20 sampai 250 cm.</div>
          </div>
          <div class="pf-kolom">
            <label for="bmi">BMI</label>
            <div class="pf-satuan"><input type="text" id="bmi" name="bmi" readonly tabindex="-1" class="pf-input hitung" placeholder="Otomatis" required></div>
          </div>
          </div>
          <input type="hidden" id="bmiKet" name="bmi_keterangan">
          <p class="pf-hasil"><span id="bmiLiveBadge" class="vital-tag d-none"></span></p>
          <div class="pf-dua pf-pisah">
          <div class="pf-kolom field-wrap" data-field="sistole">
            <label for="sistole"><span>Sistole <span class="text-danger">*</span></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="numeric" class="pf-input" name="sistole" id="sistole" min="50" max="300" step="1" required><span>mmHg</span></div>
            <div class="field-error" id="err-sistole">Isi 50 sampai 300 mmHg.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="diastole">
            <label for="diastole"><span>Diastole <span class="text-danger">*</span></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="numeric" class="pf-input" name="diastole" id="diastole" min="30" max="200" step="1" required><span>mmHg</span></div>
            <div class="field-error" id="err-diastole">Isi 30 sampai 200 mmHg.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="heartRate">
            <label for="heartRate"><span>Nadi <span class="text-danger">*</span></span><span id="hrLiveBadge" class="vital-tag d-none"></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="numeric" class="pf-input" name="heartRate" id="heartRate" min="30" max="220" step="1" required><span>bpm</span></div>
            <div class="field-error" id="err-heartRate">Isi 30 sampai 220 bpm.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="respRate">
            <label for="respRate"><span>Napas <span class="text-danger">*</span></span><span id="rrLiveBadge" class="vital-tag d-none"></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="numeric" class="pf-input" name="respRate" id="respRate" min="5" max="60" step="1" required><span>/mnt</span></div>
            <div class="field-error" id="err-respRate">Isi 5 sampai 60 per menit.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="suhu">
            <label for="suhu"><span>Suhu <span class="text-danger">*</span></span><span id="suhuLiveBadge" class="vital-tag d-none"></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="decimal" class="pf-input" name="suhu" id="suhu" min="25" max="45" step="0.1" required><span>°C</span></div>
            <div class="field-error" id="err-suhu">Isi 25 sampai 45 °C.</div>
          </div>
          <div class="pf-kolom field-wrap" data-field="saturasi">
            <label for="saturasi"><span>SpO₂</span><span id="spo2LiveBadge" class="vital-tag d-none"></span></label>
            <div class="pf-satuan input-group"><input type="number" inputmode="numeric" class="pf-input" name="saturasi" id="saturasi" min="50" max="100" step="1"><span>%</span></div>
            <div class="field-error" id="err-saturasi">Isi 50 sampai 100% atau kosongkan.</div>
          </div>
          </div>
          <p class="pf-hasil"><span id="tdLiveBadge" class="vital-tag d-none"></span></p>
          <div class="statuspasien pf-pisah">
            <div class="pf-label"><span>Kesadaran</span><span id="sadarLiveBadge" class="vital-tag d-none"></span></div>
            <select class="d-none" name="kdSadar" id="kdSadar" data-custom-picker="1" aria-hidden="true" tabindex="-1"></select>
            <div class="pf-opsi" role="radiogroup" aria-label="Pilih tingkat kesadaran" data-picker-for="kdSadar">
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="01"><b>Compos mentis</b><small>Sadar penuh</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="02"><b>Somnolence</b><small>Mengantuk</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="03"><b>Sopor</b><small>Respons rangsang kuat</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="04"><b>Coma</b><small>Tidak ada respons</small></button>
            </div>
            <div class="pf-label"><span>Prognosa</span><span id="prognosaLiveBadge" class="vital-tag d-none"></span></div>
            <select class="d-none" name="kondisi_masuk" id="kondisi_masuk" data-custom-picker="1" aria-hidden="true" tabindex="-1"></select>
            <div class="pf-opsi" role="radiogroup" aria-label="Pilih prognosa pasien" data-picker-for="kondisi_masuk">
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="01"><b>Sanam</b><small>Sembuh</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="02"><b>Bonam</b><small>Baik</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="03"><b>Malam</b><small>Buruk</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="04"><b>Dubia ad sanam</b><small>Cenderung baik</small></button>
              <button type="button" class="choice-card" role="radio" aria-checked="false" data-value="05"><b>Dubia ad malam</b><small>Cenderung buruk</small></button>
            </div>
          </div>
        </section>

        <section class="ph-panel pf-bagian" id="secAnamnesis">
          <div class="pf-judul"><h2>Anamnesis &amp; alergi</h2><span class="sec-pill" id="pillAlergi">Tidak ada alergi</span></div>
          <div class="pf-kolom"><label for="keluhan_penyerta">Keluhan utama</label>
            <textarea id="keluhan_penyerta" name="keluhan_penyerta" rows="3" class="pf-input" placeholder="Contoh: demam sejak 2 hari disertai batuk berdahak"></textarea></div>
          <div class="pf-kolom"><label for="keluhan_utama">Anamnesis &amp; pemeriksaan fisik</label>
            <textarea id="keluhan_utama" name="keluhan_utama" rows="4" class="pf-input" placeholder="Perjalanan penyakit, obat yang sudah diminum, temuan pemeriksaan"></textarea></div>
          <div id="formalergi" class="pf-pisah">
          <div class="pf-kolom" id="boxAlergiMakan">
            <label for="alergiMakan">Alergi makanan</label>
            <select name="alergiMakan" id="alergiMakan"></select>
            <div class="alergi-detail is-collapsed" id="wrapKetAlergiMakan"><label class="pm-sr" for="ketAlergiMakan">Keterangan alergi makanan</label>
              <textarea class="pf-input" name="ketAlergiMakan" id="ketAlergiMakan" rows="2" placeholder="Jenis makanan atau reaksinya" disabled></textarea></div>
          </div>
          <div class="pf-kolom" id="boxAlergiUdara">
            <label for="alergiUdara">Alergi udara</label>
            <select name="alergiUdara" id="alergiUdara"></select>
            <div class="alergi-detail is-collapsed" id="wrapKetAlergiUdara"><label class="pm-sr" for="ketAlergiUdara">Keterangan alergi udara</label>
              <textarea class="pf-input" name="ketAlergiUdara" id="ketAlergiUdara" rows="2" placeholder="Pemicu atau gejalanya" disabled></textarea></div>
          </div>
          <div class="pf-kolom" id="boxAlergiObat">
            <label for="alergiObat">Alergi obat</label>
            <select name="alergiObat" id="alergiObat"></select>
            <div class="alergi-detail is-collapsed" id="wrapKetAlergiObat"><label class="pm-sr" for="ketAlergiObat">Keterangan alergi obat</label>
              <textarea class="pf-input" name="ketAlergiObat" id="ketAlergiObat" rows="2" placeholder="Nama obat dan reaksinya" disabled></textarea></div>
          </div>
          </div>
        </section>

        <section class="ph-panel pf-bagian" id="secDiagnosa">
          <div class="pf-judul"><h2>Diagnosis &amp; tindakan</h2></div>
          <div class="pf-kolom"><label for="diag1">Diagnosis utama (ICD-10)</label><select id="diag1" name="diag1"></select>
            <input type="hidden" id="nmDiag1" name="nmDiag1"><input type="hidden" id="kdnonSpesialis1"><div id="diag1TaccInfo" class="d-none" aria-live="polite"></div></div>
          <button type="button" class="pf-tambah" id="btnToggleDiagSekunder" aria-expanded="false" aria-controls="wrapDiagSekunder"><span>Tambah Diagnosa Sekunder (Opsional)</span></button>
          <div class="d-none" id="wrapDiagSekunder">
            <div class="pf-kolom"><label for="diag2">Diagnosis sekunder 1</label><select id="diag2" name="diag2"></select><input type="hidden" id="nmDiag2" name="nmDiag2"><input type="hidden" id="kdnonSpesialis2"></div>
            <div class="pf-kolom"><label for="diag3">Diagnosis sekunder 2</label><select id="diag3" name="diag3"></select><input type="hidden" id="nmDiag3" name="nmDiag3"><input type="hidden" id="kdnonSpesialis3"></div>
          </div>
          <div class="pf-kolom"><label for="tindakan">Tindakan, terapi, dan rencana rawat</label>
            <textarea id="tindakan" name="tindakan" rows="4" class="pf-input" placeholder="Contoh: istirahat cukup, kontrol ulang bila demam tidak turun dalam 3 hari"></textarea></div>
        </section>

        <section class="ph-panel pf-bagian" id="secPulang">
          <div class="pf-judul"><h2>Status pulang &amp; rujukan</h2><span class="sec-pill" id="pillPulang">Berobat Jalan</span></div>
          <div id="ToogleStPulang" class="pf-kolom"><label for="kdStatusPulang">Status pulang</label><select id="kdStatusPulang" name="kdStatusPulang"></select>
            <p class="pf-bantuan" aria-live="polite"><span id="statusPulangNoteText">Pasien selesai diperiksa dan dapat langsung pulang tanpa rujukan.</span></p></div>

          <div class="pf-pisah d-none" id="rujukhorizontal"><p class="pf-bantuan">Rujuk Horizontal merujuk pasien ke FKTP lain pada tingkat pelayanan yang sama. Catat keterangan tindak lanjut pada kolom Tindakan.</p></div>

          <div class="pf-pisah d-none" id="rujukvertikal" data-rujuk-grid="1">
            <h3>Jenis rujukan</h3>
            <div class="pf-radio" role="radiogroup" aria-label="Pilih jenis rujukan">
              <label><input type="radio" name="kdStatusRujuk" id="rujukSpesialis" value="SP"><span><b>Spesialis</b><small>Poli spesialis atau subspesialis di FKRTL</small></span></label>
              <label><input type="radio" name="kdStatusRujuk" id="rujukKhusus" value="KH"><span><b>Khusus</b><small>Hemodialisa, jiwa, kemoterapi, dan lainnya</small></span></label>
            </div>
            <div id="formrujukanvertikal">
              <h3>Tujuan &amp; tanggal</h3>
              <div class="pf-kolom"><label for="kdKategori"><span id="labelKdKategori">Spesialis</span></label><select id="kdKategori" name="kdKategori"></select><input type="hidden" id="nmKategori" name="nmKategori"><p class="pf-bantuan" id="hintKdKategori"></p></div>
              <div class="pf-kolom d-none" id="subspesialis"><label for="kdsubspesialis">Subspesialis</label><select id="kdsubspesialis" name="kdSubSpesialis1"><option value="">Pilih Spesialis terlebih dahulu</option></select><input type="hidden" id="nmSubSpesialis1" name="nmSubSpesialis1"></div>
              <div class="pf-kolom d-none" id="sarana"><label class="pf-centang" for="useSarana"><input type="checkbox" id="useSarana" value="1"><span>Saring menurut sarana (opsional)</span></label>
                <select id="kdSarana" disabled aria-label="Sarana"><option value="">Centang Filter Sarana jika perlu</option></select><input type="hidden" name="kdSarana" id="kdSaranaHidden" value="0"></div>
              <div class="pf-kolom"><label for="tglRujukan">Rencana tanggal kunjung</label><input type="date" class="pf-input" id="tglRujukan" name="tglRujukan"></div>
              <div class="pf-kolom d-none" id="alasanrujuk"><label for="alasanRujukan">Alasan rujukan khusus</label><textarea class="pf-input" id="alasanRujukan" name="alasanRujukan" rows="3" placeholder="Indikasi medis atau alasan pasien dirujuk"></textarea></div>
            </div>
            <h3>Faskes tujuan</h3>
            <button type="button" id="btnCariFaskes" class="pf-tambah penuh"><span>Cari Faskes Tujuan</span></button>
            <p class="pf-bantuan" id="cariFaskesHint"></p>
            <input type="hidden" id="nmfaskes" name="nmfaskes"><input type="hidden" name="kdppk" id="kdfaskes"><input type="hidden" name="jadwal" id="jadwal">
            <div class="pf-faskes d-none" id="faskesSelectedMeta" aria-live="polite"><div><strong id="faskesMetaNama">-</strong><span id="faskesMetaDetail"></span></div><button type="button" id="btnClearFaskes">Ganti</button></div>
          </div>

          <div class="pf-pisah d-none" id="formTacc">
            <h3>Alasan TACC</h3>
            <p class="pf-bantuan">Diagnosis utama termasuk kasus nonspesialis FKTP. Isi kategori dan alasannya bila diperlukan.</p>
            <div class="pf-kolom"><label for="kdTacc">Kategori TACC</label><select id="kdTacc" name="kdTacc"><option value="-1">Tanpa TACC</option><option value="1">Time (Perjalanan Penyakit)</option><option value="2">Age (Usia Pasien)</option><option value="3">Complication (Komplikasi)</option><option value="4">Comorbidity (Penyakit Penyerta)</option></select></div>
            <div class="pf-kolom"><label for="alasanTacc">Alasan TACC</label><input type="text" class="pf-input" id="alasanTacc" name="alasanTacc" placeholder="Alasan klinis pemilihan TACC"></div>
          </div>

          <div class="pf-pisah d-none" id="noLaporanPolisi"><div class="pf-kolom"><label for="nomorLp">Nomor laporan polisi (LP)</label><input type="text" class="pf-input" id="nomorLp" name="nomorLp" placeholder="Bila kasus kecelakaan atau khusus"></div></div>
        </section>

        <div class="pf-cetak" id="printActions">
          <button type="button" class="btn-printkunjungan d-none" id="btn-printkunjungan">Cetak kunjungan</button>
          <button type="button" class="btn-printspp d-none" id="btn-printspp">Cetak SPP</button>
          <button type="button" class="btn-print d-none" id="btn-print">Cetak rujukan</button>
        </div>

        <div class="pt-bawah">
          <div class="pf-siap" id="barReadiness" aria-live="polite"><span id="barReadinessText">Memeriksa kelengkapan data wajib…</span></div>
          <button type="button" id="simpan_pemeriksaan" class="m-btn pm-btn">Simpan Pemeriksaan</button>
        </div>
      </form>
    </main>
  </div>

  <!-- daftar faskes rujukan; barisnya ditulis oleh kunjunganrj.js -->
  <div class="pf-modal" id="modalFaskes" hidden>
    <div class="pa-lapis" data-tutup-modal></div>
    <div class="pa-lembar tinggi" role="dialog" aria-modal="true" aria-labelledby="modalFaskesTitle">
      <div class="pa-lembar-pegangan"></div>
      <div class="pa-lembar-atas"><h2 id="modalFaskesTitle">Faskes rujukan</h2><button type="button" class="pb-tombol" data-tutup-modal id="mFaskesTutup" aria-label="Tutup"></button></div>
      <label class="pr-cari-kotak"><span id="mIkCari"></span><span class="pm-sr">Cari faskes</span><input type="search" id="searchFaskesInput" placeholder="Cari nama RS, alamat, atau jadwal"></label>
      <p class="pf-bantuan" id="faskesCountInfo"></p>
      <table class="pf-tabel-faskes" id="tableRujukan" data-compact-faskes="1"><tbody></tbody></table>
      <p class="mt-pesan d-none" id="faskesEmptyState" role="status"></p>
    </div>
  </div>
  <div class="m-offline" id="mOffline">Anda sedang offline</div>

  <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha384-1H217gwSVyLSIfaLxHbE7dRb3v4mYCKbpQvzx0cegeju1MVsGrX5xXxAvs/HgeFs" crossorigin="anonymous"></script>
  <script src="assets/adaptor.js?v=<?= $v ?>"></script>
  <script>
    (function () {
      document.getElementById('mFaskesTutup').innerHTML = MS.ikon('tutup');
      document.getElementById('mIkCari').innerHTML = MS.ikon('cari');
      var f = FormPeriksa(); if (!f) return;
      if (!sessionStorage.getItem('ms_pasien') || JSON.parse(sessionStorage.getItem('ms_pasien')).no !== f.no) f.info();
      // simpan berhasil: skrip web memuat ulang halaman, jadi peringatan "belum disimpan" harus dimatikan dulu
      $(document).ajaxSuccess(function (e, x, o) { if (/insertKunjungan/.test(o.url) && x.responseJSON && x.responseJSON.success) f.bersih(); });
    })();
  </script>
  <script src="../assets/js/vitalSign.js?v=1"></script>
  <script src="../controller/admisi/helper.js?v=<?= filemtime($akar . '/controller/admisi/helper.js') ?>"></script>
  <script src="../controller/doctor/kunjunganrj.js?v=<?= filemtime($akar . '/controller/doctor/kunjunganrj.js') ?>"></script>
</body>
</html>
