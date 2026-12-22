window.APP = window.APP || {};
$(function () {
  let statusEdit = false;
  let StatusPasien = "BPJS";
  let isRestoringEdit = false;

  const escHtml = (v) =>
    String(v ?? "").replace(/[&<>"']/g, (c) => ({
      "&": "&amp;",
      "<": "&lt;",
      ">": "&gt;",
      '"': "&quot;",
      "'": "&#39;",
    })[c]);

  const valOrEmpty = (v) => {
    if (v === null || v === undefined) return "";
    const s = String(v).trim();
    if (s === "") return "";
    const num = Number(s.replace(",", "."));
    if (!Number.isNaN(num) && num === 0) return "";
    return s;
  };

  $("select").not("#diagnosa, [data-custom-picker]").select2({
    width: "100%",
  });

  flatpickr("#tglRujukan", {
    dateFormat: "Y-m-d",
    altFormat: "F j, Y",
    minDate: "today",
    defaultDate: "today",
  });

  $("#kdStatusPulang").select2({
    width: "100%",
    allowClear: false,
    data: [
      { id: "3", text: "Berobat Jalan" },
      { id: "4", text: "Rujuk Vertikal" },
      { id: "6", text: "Rujuk Horizontal" },
      { id: "A", text: "Rujuk Atas Permintaan Sendiri (APS)" },
      { id: "1", text: "Meninggal" },
    ],
  });

  const PROGNOSA_OPTIONS = [
    { id: "", text: "-- Pilih --" },
    { id: "01", text: "Sanam (Sembuh)" },
    { id: "02", text: "Bonam (Baik)" },
    { id: "03", text: "Malam (Buruk Jelek)" },
    { id: "04", text: "Dubia Ad Sanam Bolam (Tidak tentu Ragu-ragu, Cenderung Sembuh Baik)" },
    { id: "05", text: "Dubia Ad Malam (Tidak tentu Ragu-ragu, Cenderung Buruk Jelek)" },
  ];

  if ($("#kondisi_masuk").is("[data-custom-picker]")) {
    PROGNOSA_OPTIONS.forEach((opt) =>
      $("#kondisi_masuk").append(new Option(opt.text, opt.id, false, false))
    );
  } else {
    $("#kondisi_masuk").select2({
      width: "100%",
      allowClear: false,
      data: PROGNOSA_OPTIONS,
    });
  }

  $("#alergiMakan").select2({
    width: "100%",
    allowClear: false,
    data: [
      { id: "00", text: "Tidak Ada" },
      { id: "01", text: "Seafood" },
      { id: "02", text: "Gandum" },
      { id: "03", text: "Susu Sapi" },
      { id: "04", text: "Kacang-Kacangan" },
      { id: "05", text: "Makanan Lain" },
    ],
  });

  $("#alergiUdara").select2({
    width: "100%",
    allowClear: false,
    data: [
      { id: "00", text: "Tidak Ada" },
      { id: "01", text: "Udara Panas" },
      { id: "02", text: "Udara Dingin" },
      { id: "03", text: "Udara Kotor" },
    ],
  });

  $("#alergiObat").select2({
    width: "100%",
    allowClear: false,
    data: [
      { id: "00", text: "Tidak Ada" },
      { id: "01", text: "Antibiotik" },
      { id: "02", text: "Antiinflamasi" },
      { id: "03", text: "Non Steroid" },
      { id: "04", text: "Aspirin" },
      { id: "05", text: "Kortikosteroid" },
      { id: "06", text: "Insulin" },
      { id: "07", text: "Obat-Obatan Lain" },
    ],
  });

  const SADAR_OPTIONS = [
    { id: "", text: "-- Pilih --" },
    { id: "01", text: "Compos mentis" },
    { id: "02", text: "Somnolence" },
    { id: "03", text: "Sopor" },
    { id: "04", text: "Coma" },
  ];

  if ($("#kdSadar").is("[data-custom-picker]")) {
    SADAR_OPTIONS.forEach((opt) =>
      $("#kdSadar").append(new Option(opt.text, opt.id, false, false))
    );
  } else {
    $("#kdSadar").select2({
      width: "100%",
      allowClear: false,
      data: SADAR_OPTIONS,
    });
  }

  function syncChoicePicker(selectId) {
    const $sel = $("#" + selectId);
    const $group = $(`[data-picker-for="${selectId}"]`);
    if (!$sel.length || !$group.length) return;
    const val = String($sel.val() || "");
    $group.find(".choice-card").each(function () {
      const selected = String($(this).data("value")) === val && val !== "";
      $(this)
        .toggleClass("is-selected", selected)
        .attr("aria-checked", selected ? "true" : "false");
    });

    if (selectId === "kdSadar") {
      const labels = { "01": ["Compos mentis", "ok"], "02": ["Somnolence", "warn"], "03": ["Sopor", "warn"], "04": ["Coma", "err"] };
      const item = labels[val];
      setTag($("#sadarLiveBadge"), item ? item[0] : "", item ? item[1] : "ok");
    } else if (selectId === "kondisi_masuk") {
      const labels = {
        "01": ["Sanam (Sembuh)", "ok"],
        "02": ["Bonam (Baik)", "ok"],
        "03": ["Malam (Buruk)", "err"],
        "04": ["Dubia Ad Sanam", "warn"],
        "05": ["Dubia Ad Malam", "err"],
      };
      const item = labels[val];
      setTag($("#prognosaLiveBadge"), item ? item[0] : "", item ? item[1] : "ok");
    }
  }

  $(document).on("click", "[data-picker-for] .choice-card", function () {
    const selectId = $(this).closest("[data-picker-for]").data("picker-for");
    const val = String($(this).data("value") || "");
    $("#" + selectId).val(val).trigger("change");
  });

  $("#kdSadar, #kondisi_masuk").on("change", function () {
    syncChoicePicker(this.id);
  });

  APP.initDiagnosa("#diag1", "#nmDiag1", "#kdnonSpesialis1");
  APP.initDiagnosa("#diag2", "#nmDiag2", "#kdnonSpesialis2");
  APP.initDiagnosa("#diag3", "#nmDiag3", "#kdnonSpesialis3");

  /* ===== Dynamic UI helpers (graceful no-op on rme_new.php) ===== */

  function setTag($el, text, tone) {
    if (!$el.length) return;
    if (!text) {
      $el.addClass("d-none").removeClass("vital-tag--ok vital-tag--warn vital-tag--err").text("");
      return;
    }
    $el
      .removeClass("d-none vital-tag--ok vital-tag--warn vital-tag--err")
      .addClass("vital-tag--" + tone)
      .text(text);
  }

  function updateVitalIndicators() {
    // BMI
    const bmiKet = ($("#bmiKet").val() || "").trim();
    const bmiVal = ($("#bmi").val() || "").trim();
    if (bmiVal && bmiKet) {
      const tone = bmiKet === "Normal" ? "ok" : bmiKet === "Obesitas" ? "err" : "warn";
      setTag($("#bmiLiveBadge"), `BMI ${bmiVal}: ${bmiKet}`, tone);
    } else {
      setTag($("#bmiLiveBadge"), "", "ok");
    }

    // Tekanan darah
    const sis = parseFloat($("#sistole").val());
    const dia = parseFloat($("#diastole").val());
    if (!isNaN(sis) && !isNaN(dia) && sis >= 50 && dia >= 30) {
      if (sis < 90 || dia < 60) {
        setTag($("#tdLiveBadge"), `TD ${sis}/${dia}: Hipotensi`, "warn");
      } else if (sis >= 140 || dia >= 90) {
        setTag($("#tdLiveBadge"), `TD ${sis}/${dia}: Hipertensi`, "err");
      } else if (sis >= 120 || dia >= 80) {
        setTag($("#tdLiveBadge"), `TD ${sis}/${dia}: Meningkat`, "warn");
      } else {
        setTag($("#tdLiveBadge"), `TD ${sis}/${dia}: Normal`, "ok");
      }
    } else {
      setTag($("#tdLiveBadge"), "", "ok");
    }

    // Nadi
    const hr = parseFloat($("#heartRate").val());
    if (!isNaN(hr) && hr >= 30 && hr <= 220) {
      if (hr < 60) setTag($("#hrLiveBadge"), "Bradikardia", "warn");
      else if (hr > 100) setTag($("#hrLiveBadge"), "Takikardia", "warn");
      else setTag($("#hrLiveBadge"), "Normal", "ok");
    } else {
      setTag($("#hrLiveBadge"), "", "ok");
    }

    // Pernapasan
    const rr = parseFloat($("#respRate").val());
    if (!isNaN(rr) && rr >= 5 && rr <= 60) {
      if (rr < 12) setTag($("#rrLiveBadge"), "Lambat", "warn");
      else if (rr > 20) setTag($("#rrLiveBadge"), "Cepat", "warn");
      else setTag($("#rrLiveBadge"), "Normal", "ok");
    } else {
      setTag($("#rrLiveBadge"), "", "ok");
    }

    // Suhu
    const suhu = parseFloat($("#suhu").val());
    if (!isNaN(suhu) && suhu >= 25 && suhu <= 45) {
      if (suhu < 36) setTag($("#suhuLiveBadge"), "Rendah", "warn");
      else if (suhu >= 38) setTag($("#suhuLiveBadge"), "Demam", "err");
      else if (suhu >= 37.5) setTag($("#suhuLiveBadge"), "Subfebris", "warn");
      else setTag($("#suhuLiveBadge"), "Normal", "ok");
    } else {
      setTag($("#suhuLiveBadge"), "", "ok");
    }

    // Saturasi
    const spo2 = parseFloat($("#saturasi").val());
    if (!isNaN(spo2) && spo2 >= 50 && spo2 <= 100) {
      if (spo2 < 95) setTag($("#spo2LiveBadge"), "Rendah", "err");
      else setTag($("#spo2LiveBadge"), "Normal", "ok");
    } else {
      setTag($("#spo2LiveBadge"), "", "ok");
    }
  }

  function updateFieldValidationState(id) {
    const field = $("#" + id);
    if (!field.length) return true;
    const wrap = field.closest(".field-wrap");
    if (!wrap.length) return true;

    const val = String(field.val() ?? "").trim();
    if (id === "saturasi" && val === "") {
      wrap.removeClass("is-invalid-field");
      return true;
    }

    const invalid = val !== "" && !field[0].checkValidity();
    wrap.toggleClass("is-invalid-field", invalid);
    return !invalid;
  }

  function updateAlergiSummary() {
    const $pill = $("#pillAlergi");
    if (!$pill.length) return;
    const active = [];
    if ($("#alergiMakan").val() && $("#alergiMakan").val() !== "00") active.push("Makanan");
    if ($("#alergiUdara").val() && $("#alergiUdara").val() !== "00") active.push("Udara");
    if ($("#alergiObat").val() && $("#alergiObat").val() !== "00") active.push("Obat");

    if (active.length) {
      $pill.removeClass("is-ok").addClass("is-warn").text("Ada alergi: " + active.join(", "));
    } else {
      $pill.removeClass("is-warn").addClass("is-ok").text("Tidak ada alergi");
    }
  }

  function updateDiagTaccInfo() {
    const $box = $("#diag1TaccInfo");
    if (!$box.length) return;
    const diag1Val = $("#diag1").val();
    const diag2Val = $("#diag2").val();
    const diag3Val = $("#diag3").val();
    const nonSp1 = String($("#kdnonSpesialis1").val() || "").toLowerCase() === "true";
    const nonSp2 = Boolean(diag2Val) && String($("#kdnonSpesialis2").val() || "").toLowerCase() === "true";
    const nonSp3 = Boolean(diag3Val) && String($("#kdnonSpesialis3").val() || "").toLowerCase() === "true";

    if (!diag1Val && !diag2Val && !diag3Val) {
      $box.addClass("d-none").empty();
      return;
    }
    if (StatusPasien === "UMUM") {
      $box.addClass("d-none").empty();
      return;
    }

    if (Boolean(diag1Val) && nonSp1) {
      $box
        .removeClass("d-none")
        .html(
          '<span class="diag-tacc-note vital-tag--warn"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Diagnosa Utama termasuk Non-Spesialis (TACC): Rujuk Vertikal/Horizontal dikunci oleh aturan PCare.</span>'
        );
    } else if (nonSp2 || nonSp3) {
      $box
        .removeClass("d-none")
        .html(
          '<span class="diag-tacc-note vital-tag--warn"><i class="bi bi-exclamation-triangle" aria-hidden="true"></i> Diagnosa Sekunder termasuk Non-Spesialis (TACC): Rujuk Vertikal/Horizontal dikunci. Hapus atau sembunyikan Diagnosa Sekunder untuk kembali mengikuti Diagnosa Utama.</span>'
        );
    } else if (diag1Val && String($("#kdnonSpesialis1").val() || "").toLowerCase() === "false") {
      $box
        .removeClass("d-none")
        .html(
          '<span class="diag-tacc-note vital-tag--ok"><i class="bi bi-check-circle" aria-hidden="true"></i> Diagnosa dapat dirujuk ke FKRTL bila diperlukan.</span>'
        );
    } else {
      $box.addClass("d-none").empty();
    }
  }

  function updateStatusPulangNote(idstatus) {
    const $text = $("#statusPulangNoteText");
    if (!$text.length) return;
    const notes = {
      "3": "Pasien selesai diperiksa dan dapat langsung pulang tanpa rujukan.",
      "4": "Lengkapi 3 langkah rujukan di bawah: jenis rujukan, tujuan dan tanggal kunjung, lalu pilih faskes BPJS.",
      "6": "Pasien dirujuk ke sesama FKTP pada tingkat pelayanan yang sama.",
      A: "Pasien meminta rujukan atas permintaan sendiri (APS).",
      "1": "Pasien meninggal dunia. Lengkapi Nomor Laporan Polisi bila kasus kecelakaan atau khusus.",
    };
    $text.text(notes[String(idstatus)] || "Pilih status tindak lanjut pasien.");
  }

  function updateFaskesMeta() {
    const $meta = $("#faskesSelectedMeta");
    if (!$meta.length) return;
    const kode = ($("#kdfaskes").val() || "").trim();
    const nama = ($("#nmfaskes").val() || "").trim();
    const jadwal = ($("#jadwal").val() || "").trim();

    if (kode && nama) {
      $("#faskesMetaNama").text(nama);
      const parts = [];
      if (kode) parts.push("Kode PPK: " + kode);
      if (jadwal) parts.push("Jadwal: " + jadwal);
      $("#faskesMetaDetail").text(parts.length ? " (" + parts.join(" | ") + ")" : "");
      $meta.removeClass("d-none");
    } else {
      $meta.addClass("d-none");
    }
  }

  function clearSelectedFaskes() {
    $("#nmfaskes").val("");
    $("#kdfaskes").val("");
    $("#jadwal").val("");
    updateFaskesMeta();
    updateFormProgress();
  }

  function updateCariFaskesHint() {
    const $hint = $("#cariFaskesHint");
    if (!$hint.length) return;
    const type = $("#typeRujukan").val();
    const kat = $("#kdKategori").val();
    const sub = $("#kdsubspesialis").val();
    const tgl = $("#tglRujukan").val();

    if (type === "spesialis") {
      if (!kat) {
        $hint.text("Langkah berikutnya: pilih Spesialis pada Langkah 2.");
      } else if (!sub) {
        $hint.text("Langkah berikutnya: pilih Sub Spesialis pada Langkah 2.");
      } else if (!tgl) {
        $hint.text("Langkah berikutnya: tentukan Rencana Tanggal Kunjung.");
      } else {
        $hint.text("Siap mencari: klik Cari Faskes Tujuan untuk melihat daftar RS dan kuota BPJS.");
      }
    } else if (type === "khusus") {
      if (!kat) {
        $hint.text("Langkah berikutnya: pilih Kategori Khusus pada Langkah 2.");
      } else if (!tgl) {
        $hint.text("Langkah berikutnya: tentukan Rencana Tanggal Kunjung.");
      } else {
        $hint.text("Siap mencari: klik Cari Faskes Tujuan untuk melihat faskes layanan khusus.");
      }
    }
  }

  function updateFormProgress() {
    if (!$("#barReadiness").length) return;

    const vitalChecks = [
      { id: "tinggiBadan", label: "Tinggi Badan" },
      { id: "beratBadan", label: "Berat Badan" },
      { id: "lingkarPerut", label: "Lingkar Perut" },
      { id: "sistole", label: "Sistole" },
      { id: "diastole", label: "Diastole" },
      { id: "respRate", label: "Pernapasan" },
      { id: "heartRate", label: "Nadi" },
      { id: "suhu", label: "Suhu" },
    ];

    const missing = [];
    let filledVital = 0;

    for (const item of vitalChecks) {
      const el = document.getElementById(item.id);
      if (!el) continue;
      const hasVal = String(el.value || "").trim() !== "";
      const valid = hasVal && el.checkValidity();
      if (valid) {
        filledVital++;
      } else {
        missing.push(item);
      }
    }

    const totalVital = vitalChecks.length;
    const vitalDone = filledVital === totalVital;
    $("#stepMetaVital").text(`${filledVital}/${totalVital} wajib`);
    $("#stepNavVital").toggleClass("is-done", vitalDone);
    $("#pillVital")
      .toggleClass("is-ok", vitalDone)
      .toggleClass("is-warn", !vitalDone)
      .text(vitalDone ? "Lengkap" : `Kurang ${totalVital - filledVital} kolom`);

    // Section 2: Anamnesis
    const hasKeluhan = ($("#keluhan_penyerta").val() || "").trim() !== "";
    const hasAnamnese = ($("#keluhan_utama").val() || "").trim() !== "";
    const anamDone = hasKeluhan || hasAnamnese;
    $("#stepMetaAnamnesis").text(
      hasKeluhan && hasAnamnese ? "Lengkap" : anamDone ? "Sebagian terisi" : "Belum diisi"
    );
    $("#stepNavAnamnesis").toggleClass("is-done", hasKeluhan && hasAnamnese);

    // Section 3: Diagnosis
    const diag1 = $("#diag1").val();
    const diagDone = Boolean(diag1);
    $("#stepMetaDiagnosa").text(diagDone ? diag1 : "Belum dipilih");
    $("#stepNavDiagnosa").toggleClass("is-done", diagDone);
    $("#pillDiagnosa")
      .toggleClass("is-ok", diagDone)
      .text(diagDone ? "Terpilih: " + diag1 : "Belum dipilih");

    // Section 4: Pulang & Rujukan
    if (StatusPasien !== "UMUM") {
      const stVal = $("#kdStatusPulang").val();
      const stText = $("#kdStatusPulang option:selected").text() || "Berobat Jalan";
      const isRujukV = stVal === "4";
      const faskesPicked = Boolean(($("#kdfaskes").val() || "").trim());

      if (isRujukV) {
        $("#stepMetaPulang").text(faskesPicked ? "Rujuk: siap" : "Faskes belum dipilih");
        $("#stepNavPulang").toggleClass("is-done", faskesPicked);
        $("#pillPulang")
          .toggleClass("is-ok", faskesPicked)
          .toggleClass("is-warn", !faskesPicked)
          .text(faskesPicked ? "Rujukan lengkap" : "Faskes belum dipilih");
      } else {
        $("#stepMetaPulang").text(stText);
        $("#stepNavPulang").addClass("is-done");
        $("#pillPulang").removeClass("is-warn").addClass("is-ok").text(stText);
      }
    }

    // Sticky readiness bar
    const $bar = $("#barReadiness");
    const $barText = $("#barReadinessText");
    if (missing.length === 0) {
      $bar.addClass("is-ready");
      $barText.text("Semua data wajib terisi. Siap disimpan.");
    } else {
      $bar.removeClass("is-ready");
      const preview = missing
        .slice(0, 3)
        .map((m) => m.label)
        .join(", ");
      const extra = missing.length > 3 ? ` (+${missing.length - 3} lainnya)` : "";
      const firstId = missing[0].id;
      $barText.html(
        `Belum lengkap: <strong>${escHtml(preview)}${escHtml(extra)}</strong>. ` +
          `<button type="button" class="bar-readiness-jump" data-focus-field="${escHtml(firstId)}">Lompat ke kolom</button>`
      );
    }
  }

  function clearSecondaryDiagnoses() {
    $("#diag2").val(null).trigger("change");
    $("#nmDiag2").val("");
    $("#kdnonSpesialis2").val("");
    $("#diag3").val(null).trigger("change");
    $("#nmDiag3").val("");
    $("#kdnonSpesialis3").val("");
    if (typeof APP.syncDiagnosaRujukStatus === "function") {
      APP.syncDiagnosaRujukStatus();
    }
    updateDiagTaccInfo();
    updateFormProgress();
  }

  function updateSecondaryDiagButtonLabel(isVisible) {
    const $btn = $("#btnToggleDiagSekunder");
    if (!$btn.length) return;
    if (!isVisible) {
      $btn.html(
        '<i class="bi bi-plus-circle" aria-hidden="true"></i> <span>Tambah Diagnosa Sekunder (Opsional)</span>'
      );
      return;
    }
    const hasSecondaryVal = Boolean($("#diag2").val() || $("#diag3").val());
    $btn.html(
      hasSecondaryVal
        ? '<i class="bi bi-dash-circle" aria-hidden="true"></i> <span>Batal &amp; Sembunyikan Diagnosa Sekunder</span>'
        : '<i class="bi bi-dash-circle" aria-hidden="true"></i> <span>Sembunyikan Diagnosa Sekunder</span>'
    );
  }

  function setSecondaryDiagVisible(show, clearWhenHiding = false) {
    const $wrap = $("#wrapDiagSekunder");
    const $btn = $("#btnToggleDiagSekunder");
    if (!$wrap.length || !$btn.length) return;
    $wrap.toggleClass("d-none", !show);
    $btn.attr("aria-expanded", show ? "true" : "false");
    if (!show && clearWhenHiding) {
      clearSecondaryDiagnoses();
    }
    updateSecondaryDiagButtonLabel(show);
  }

  function syncScreeningBox() {
    const $box = $("#screeningBox");
    if (!$box.length) return;
    const val = ($("#visit_notes").val() || "").trim();
    $box.toggleClass("d-none", val === "" || val === "-");
  }

  /* ===== Data Loading ===== */

  APP.getDataKunjungan = function () {
    const urlParams = new URLSearchParams(window.location.search);
    const no = urlParams.get("no");
    $.ajax({
      url: "controller/admisi/services/doctor/getDataKunjungan.php",
      type: "GET",
      data: { nomor_visit: no },
      dataType: "json",
      beforeSend: function () {
        $("#formLoadingState").removeClass("d-none");
        $("#formErrorState").addClass("d-none");
      },
      success: function (res) {
        $("#formLoadingState").addClass("d-none");
        if (res.status === "success" && res.data.length > 0) {
          let d = res.data[0];
          StatusPasien = res.pasienStatus == "UMUM" ? "UMUM" : "BPJS";
          if (res.pasienStatus == "UMUM") {
            $(".statuspasien").addClass("d-none");
            $("#ToogleStPulang").addClass("d-none");
            $("#secPulang, #stepNavPulang").addClass("d-none");
            $("#visitModeBadge").text("Pasien Umum");

            APP.cetak("#nama_poli", d.nmPoli);
            APP.cetak("#id_patient", d.id_patient);
            APP.cetak("#kdDokter", d.kdDokter || d.code_doctor || "");
            APP.cetak("#nmDokter", d.nmDokter || d.id_doctor || "");
            APP.cetak("#visit_notes", d.catatan_screening || d.visit_notes || "");
            APP.cetak("#tinggiBadan", valOrEmpty(d.tinggi_badan));
            APP.cetak("#beratBadan", valOrEmpty(d.berat_badan));
            APP.cetak("#sistole", valOrEmpty(d.sistole));
            APP.cetak("#diastole", valOrEmpty(d.diastole));
            APP.cetak("#respRate", valOrEmpty(d.resp_rate));
            APP.cetak("#heartRate", valOrEmpty(d.heart_rate));
            APP.cetak("#suhu", valOrEmpty(d.suhu));
            APP.cetak("#saturasi", valOrEmpty(d.saturasi));
            APP.cetak("#lingkarPerut", valOrEmpty(d.lingkar_perut));

            if (d.keluhan) {
              APP.cetak("#keluhan_penyerta", d.keluhan);
              APP.cetak("#keluhan_utama", d.anamnesa || "");
            } else {
              APP.cetak("#keluhan_penyerta", d.anamnesa || "");
              APP.cetak("#keluhan_utama", "");
            }
            APP.cetak("#tindakan", d.tindakan || "");
            APP.cetak("#status_pasien", "UMUM");
            if (d.kondisi_masuk) $("#kondisi_masuk").val(d.kondisi_masuk).trigger("change");

            $("#alergiMakan").val(d.alergiMakan || "00").trigger("change");
            $("#alergiUdara").val(d.alergiUdara || "00").trigger("change");
            $("#alergiObat").val(d.alergiObat || "00").trigger("change");
            APP.cetak("#ketAlergiMakan", d.deskripsiAlergiMakan || "");
            APP.cetak("#ketAlergiUdara", d.deskripsiAlergiUdara || "");
            APP.cetak("#ketAlergiObat", d.deskripsiAlergiObat || "");

            APP.hitungBMI();
            if (d.kdDiag1 != null && d.kdDiag1 !== "") {
              APP.addValueSelect("#diag1", d.kdDiag1, d.kdDiag1 + " - " + d.nmDiag1);
              APP.addValueInput("#nmDiag1", d.nmDiag1);
            }
            let hasSecondary = false;
            if (d.kdDiag2 != null && d.kdDiag2 !== "") {
              APP.addValueSelect("#diag2", d.kdDiag2, d.kdDiag2 + " - " + d.nmDiag2);
              APP.addValueInput("#nmDiag2", d.nmDiag2);
              hasSecondary = true;
            }
            if (d.kdDiag3 != null && d.kdDiag3 !== "") {
              APP.addValueSelect("#diag3", d.kdDiag3, d.kdDiag3 + " - " + d.nmDiag3);
              APP.addValueInput("#nmDiag3", d.nmDiag3);
              hasSecondary = true;
            }
            if (hasSecondary) setSecondaryDiagVisible(true);
          } else {
            $("#logobpjs").removeClass("d-none");
            $("#secPulang, #stepNavPulang").removeClass("d-none");
            if (d.noKunjungan == null) {
              $("#visitModeBadge").text("Kunjungan BPJS Baru");
              APP.cetak("#kode_poli", d.kdPoli);
              APP.cetak("#nama_poli", d.nmPoli);
              APP.cetak("#id_patient", d.id_patient);
              APP.cetak("#tglDaftar", d.tanggal_daftar);
              APP.cetak("#noKartu", d.noKartu);
              APP.cetak("#kdDokter", d.code_doctor);
              APP.cetak("#nmDokter", d.id_doctor);
              APP.cetak("#visit_notes", d.catatan_screening || d.visit_notes || "");
              APP.cetak("#tinggiBadan", valOrEmpty(d.tinggiBadan));
              APP.cetak("#beratBadan", valOrEmpty(d.beratBadan));
              APP.cetak("#lingkarPerut", valOrEmpty(d.lingkarPerut));
              APP.cetak("#sistole", valOrEmpty(d.sistole));
              APP.cetak("#diastole", valOrEmpty(d.diastole));
              APP.cetak("#respRate", valOrEmpty(d.respRate));
              APP.cetak("#heartRate", valOrEmpty(d.heartRate));
              APP.cetak("#suhu", valOrEmpty(d.suhu));
              APP.cetak("#saturasi", valOrEmpty(d.saturasi));
              APP.cetak("#keluhan_penyerta", d.keluhan || "");
              APP.hitungBMI();
            } else {
              isRestoringEdit = true;
              statusEdit = true;
              $("#visitModeBadge").text("Edit BPJS: " + d.noKunjungan);
              APP.cetak("#noKunjungan", d.noKunjungan);
              APP.cetak("#kode_poli", d.kdPoli);
              APP.cetak("#nama_poli", d.nmPoli);
              APP.cetak("#id_patient", d.id_patient);
              APP.cetak("#tglDaftar", d.tglDaftar);
              APP.cetak("#noKartu", d.noKartu);
              APP.cetak("#kdDokter", d.kdDokter);
              APP.cetak("#nmDokter", d.nmDokter);
              APP.cetak("#visit_notes", d.catatan_screening || d.visit_notes || "");
              APP.cetak("#tinggiBadan", valOrEmpty(d.tinggiBadan));
              APP.cetak("#beratBadan", valOrEmpty(d.beratBadan));
              APP.cetak("#lingkarPerut", valOrEmpty(d.lingkarPerut));
              APP.cetak("#sistole", valOrEmpty(d.sistole));
              APP.cetak("#diastole", valOrEmpty(d.diastole));
              APP.cetak("#respRate", valOrEmpty(d.respRate));
              APP.cetak("#heartRate", valOrEmpty(d.heartRate));
              APP.cetak("#suhu", valOrEmpty(d.suhu));
              APP.cetak("#saturasi", valOrEmpty(d.saturasi));
              APP.cetak("#keluhan_penyerta", d.keluhan || "");
              APP.cetak("#keluhan_utama", d.anamnesa || "");
              APP.cetak("#tindakan", d.tindakan || "");
              APP.cetak("#terapiObat", d.terapiObat || "");
              APP.cetak("#kdnonSpesialis1", d.kdnonSpesialis1 || "false");
              APP.hitungBMI();

              $("#alergiMakan").val(d.alergiMakan || "00").trigger("change");
              $("#alergiUdara").val(d.alergiUdara || "00").trigger("change");
              $("#alergiObat").val(d.alergiObat || "00").trigger("change");
              APP.cetak("#ketAlergiMakan", d.desAlMakan || "");
              APP.cetak("#ketAlergiUdara", d.desAlUdara || "");
              APP.cetak("#ketAlergiObat", d.desAlObat || "");

              $("#kondisi_masuk").val(d.kdPrognosa).trigger("change");
              $("#kdSadar").val(d.kdSadar).trigger("change");

              if (d.kdDiag1 != null && d.kdDiag1 !== "") {
                APP.addValueSelect("#diag1", d.kdDiag1, d.kdDiag1 + " - " + d.nmDiag1);
                APP.addValueInput("#nmDiag1", d.nmDiag1);
              }
              let hasSecondary = false;
              if (d.kdDiag2 != null && d.kdDiag2 !== "") {
                APP.addValueSelect("#diag2", d.kdDiag2, d.kdDiag2 + " - " + d.nmDiag2);
                APP.addValueInput("#nmDiag2", d.nmDiag2);
                hasSecondary = true;
              }
              if (d.kdDiag3 != null && d.kdDiag3 !== "") {
                APP.addValueSelect("#diag3", d.kdDiag3, d.kdDiag3 + " - " + d.nmDiag3);
                APP.addValueInput("#nmDiag3", d.nmDiag3);
                hasSecondary = true;
              }
              if (hasSecondary) setSecondaryDiagVisible(true);

              window.kdTacc = d.kdTacc;
              window.alasanTacc = d.alasanTacc && d.alasanTacc !== "null" ? d.alasanTacc : "";
              window.kdKhusus = d.kdKhusus;
              window.kdkhSpesialis = d.kdkhSpesialis;
              window.subSpesialis = d.subSpesialis;
              window.kdSarana = d.kdSarana || d.kdsarana || "0";
              window.tglEstRujuk = d.tglEstRujuk;
              window.kdfaskes = d.kdfaskes || d.kdppk || "";
              window.nmfaskes = d.nmfaskes || "";
              window.jadwalRujukan = d.jdwpraktek || d.jadwal || "";
              window.catatanRujukan = d.catatan || "";

              checkRujuk(d.subSpesialis, d.kdkhSpesialis);
              $("#kdStatusPulang").val(d.kdStatusPulang).trigger("change");
              $("#simpan_pemeriksaan")
                .text("Update Pemeriksaan")
                .removeClass("btn-primary")
                .addClass("btn-danger");
              $(".btn-printkunjungan").removeClass("d-none");
              $(".btn-printspp").removeClass("d-none");

              chackTacc();
              if (d.kdppk) {
                $(".btn-print").removeClass("d-none");
              }
              if (d.kdStatusPulang != "4") {
                isRestoringEdit = false;
              }
            }
          }

          syncScreeningBox();
          updateVitalIndicators();
          updateAlergiSummary();
          updateDiagTaccInfo();
          updateFaskesMeta();
          updateCariFaskesHint();
          updateFormProgress();
        } else if (res.status !== "success") {
          const msg = res.message || "Data kunjungan tidak ditemukan.";
          $("#visitModeBadge").text("Gagal memuat");
          $("#formErrorText").text(msg);
          $("#formErrorState").removeClass("d-none");
          Swal.fire({ icon: "error", title: "Gagal memuat data kunjungan", text: msg });
        }
      },
      error: function (xhr) {
        $("#formLoadingState").addClass("d-none");
        const msg =
          (xhr.responseJSON && xhr.responseJSON.message) ||
          "Periksa koneksi lalu muat ulang halaman.";
        $("#visitModeBadge").text("Gagal memuat");
        $("#formErrorText").text(msg);
        $("#formErrorState").removeClass("d-none");
        Swal.fire({
          icon: "error",
          title: "Gagal memuat data kunjungan",
          text: msg,
        });
      },
    });
  };

  APP.getDataKunjungan();

  /* ===== Interactive Listeners ===== */

  $("#btnRetryLoad").on("click", function () {
    APP.getDataKunjungan();
  });

  $(document).on("click", "[data-jump]", function () {
    const target = $(this).data("jump");
    const $el = $(target);
    if ($el.length) {
      $el[0].scrollIntoView({ behavior: "smooth", block: "start" });
    }
  });

  $(document).on("click", "[data-focus-field]", function () {
    const id = $(this).data("focus-field");
    const $field = $("#" + id);
    if ($field.length) {
      $field[0].scrollIntoView({ behavior: "smooth", block: "center" });
      setTimeout(() => $field.trigger("focus"), 250);
    }
  });

  $("#btnToggleDiagSekunder").on("click", function () {
    const isHidden = $("#wrapDiagSekunder").hasClass("d-none");
    setSecondaryDiagVisible(isHidden, true);
  });

  $("#tinggiBadan, #beratBadan").on("input", function () {
    APP.hitungBMI();
    updateVitalIndicators();
    updateFormProgress();
  });

  $("#tinggiBadan, #beratBadan, #lingkarPerut, #sistole, #diastole, #respRate, #heartRate, #suhu, #saturasi").on(
    "input blur",
    function () {
      updateFieldValidationState(this.id);
      updateVitalIndicators();
      updateFormProgress();
    }
  );

  $("#keluhan_penyerta, #keluhan_utama").on("input", function () {
    updateFormProgress();
  });

  $("#diag1, #diag2, #diag3").on("select2:select select2:clear change", function () {
    setTimeout(() => {
      updateSecondaryDiagButtonLabel(!$("#wrapDiagSekunder").hasClass("d-none"));
      updateDiagTaccInfo();
      updateFormProgress();
    }, 0);
  });

  $("#alasanRujukan").on("input change", function () {
    $("#catatanRujukan").val($(this).val());
  });

  $("#btnClearFaskes").on("click", function () {
    clearSelectedFaskes();
  });

  // Live filter faskes di dalam modal (R-26: kontrol benar-benar memfilter baris)
  $("#searchFaskesInput").on("input", function () {
    const q = ($(this).val() || "").trim().toLowerCase();
    const $rows = $("#tableRujukan tbody tr");
    const total = $rows.length;
    let shown = 0;

    $rows.each(function () {
      const text = $(this).text().toLowerCase();
      const match = q === "" || text.indexOf(q) !== -1;
      $(this).toggleClass("d-none", !match);
      if (match) shown++;
    });

    $("#faskesCountInfo").text(`Menampilkan ${shown} dari ${total} faskes`);
    $("#faskesEmptyState").toggleClass("d-none", shown > 0 || total === 0);
  });

  $("#btn-print").on("click", function () {
    const nomor = $("#noKunjungan").val();
    window.open("controller/doctor/cetakan-rujukan.php?id=" + nomor, "_blank");
  });

  $("#btn-printkunjungan").on("click", function () {
    const nomor = $("#noKunjungan").val();
    window.open("controller/doctor/cetakan-kunjungan.php?id=" + nomor, "_blank");
  });

  $("#btn-printspp").on("click", function () {
    const nomor = $("#noKunjungan").val();
    if (!nomor) return;
    window.open("controller/doctor/cetakan-spp.php?id=" + encodeURIComponent(nomor), "_blank");
  });

  /* ===== Simpan Pemeriksaan ===== */

  $("#simpan_pemeriksaan").on("click", function (e) {
    e.preventDefault();
    const btn = $(this);
    if (btn.prop("disabled")) return;

    // Pastikan catatan rujukan khusus tersinkron
    if ($("#alasanRujukan").length && $("#catatanRujukan").length) {
      $("#catatanRujukan").val($("#alasanRujukan").val());
    }

    const requiredFields = [
      "tinggiBadan",
      "beratBadan",
      "lingkarPerut",
      "sistole",
      "diastole",
      "respRate",
      "heartRate",
      "suhu",
      "bmi",
      "bmiKet",
    ];

    let isValid = true;

    $("#formPemeriksaan")
      .find("input, select, textarea")
      .not(requiredFields.map((id) => "#" + id).join(","))
      .prop("required", false);

    for (const id of requiredFields) {
      const field = $("#" + id);

      if (!field.length) {
        Swal.fire({
          icon: "error",
          title: "Kesalahan Form",
          text: `Field ${id} tidak ditemukan!`,
        });
        isValid = false;
        break;
      }

      field.prop("required", true);

      if (!field[0].checkValidity()) {
        field.closest(".field-wrap").addClass("is-invalid-field");
        const label = $(`label[for="${id}"]`)
          .first()
          .text()
          .replace("*", "")
          .trim();

        Swal.fire({
          icon: "warning",
          title: "Data Belum Lengkap",
          text: `${label || id} wajib diisi dengan nilai yang valid.`,
          confirmButtonText: "OK",
        }).then(() => {
          field[0].scrollIntoView({ behavior: "smooth", block: "center" });
          field.trigger("focus");
          field[0].reportValidity();
        });

        isValid = false;
        break;
      }
    }

    if (!isValid) return;

    const sat = $("#saturasi");
    if (sat.length && sat.val() !== "" && !sat[0].checkValidity()) {
      sat.closest(".field-wrap").addClass("is-invalid-field");
      Swal.fire({
        icon: "warning",
        title: "Saturasi tidak valid",
        text: "Saturasi (SpO₂) diisi 50 sampai 100%, atau kosongkan.",
        confirmButtonText: "OK",
      }).then(() => {
        sat.trigger("focus");
        sat[0].reportValidity();
      });
      return;
    }

    const data = $("#formPemeriksaan").serialize();

    $.ajax({
      url:
        APP.pemeriksaanSaveUrl ||
        "controller/admisi/services/doctor/insertKunjungan.php",
      type: "POST",
      data: data,
      dataType: "json",

      beforeSend: function () {
        btn.prop("disabled", true);
        APP.load_btn_aktif(btn);
      },

      success: function (res) {
        if (res.success) {
          Swal.fire({
            title: "Berhasil",
            text: res.message,
            icon: "success",
            confirmButtonText: "Ok",
          }).then((result) => {
            if (result.isConfirmed) {
              location.reload();
            }
          });
        } else {
          const baris = String(res.message || "Gagal menyimpan pemeriksaan.")
            .split("\n")
            .filter(Boolean);
          const kode =
            baris.length > 1 && /^\(Kode BPJS/.test(baris[baris.length - 1])
              ? baris.pop()
              : "";
          Swal.fire({
            icon: "error",
            title: res.result ? "Ditolak BPJS (PCare)" : "Gagal menyimpan",
            html:
              `<div style="text-align:left">${baris.map(escHtml).join("<br>")}</div>` +
              (kode
                ? `<div style="margin-top:10px;font-size:12px;color:#475569">${escHtml(kode)}</div>`
                : ""),
          });
        }
      },

      error: function (xhr) {
        Swal.fire({
          icon: "error",
          title: "Gagal menyimpan",
          text:
            xhr.responseJSON?.message ||
            "Respons simpan tidak dapat dibaca. Periksa status kunjungan sebelum mencoba kembali.",
        });
      },

      complete: function () {
        btn.prop("disabled", false);
        APP.load_btn_non(
          btn,
          statusEdit ? "Update Pemeriksaan" : "Simpan Pemeriksaan"
        );
      },
    });
  });

  /* ===== Status Pulang & Rujukan ===== */

  // Bind Sarana toggle sekali saja (menghindari duplicate listener saat toggle SP <-> KH)
  $("#useSarana")
    .off("change.sarana")
    .on("change.sarana", function () {
      if ($(this).is(":checked")) {
        $("#kdSarana").prop("disabled", false);
        APP.ambil_data("#kdSarana", "/spesialis/sarana", "kdSarana", "nmSarana", true);
      } else {
        $("#kdSarana")
          .html('<option value="">Centang Filter Sarana jika perlu</option>')
          .val("")
          .trigger("change")
          .prop("disabled", true);
        $("#kdSaranaHidden").val("0");
      }
    });

  $("#kdSarana")
    .off("change.sarana")
    .on("change.sarana", function () {
      $("#kdSaranaHidden").val(this.value || "0");
    });

  $("#kdStatusPulang").on("change", function () {
    const idstatus = $(this).val();
    updateStatusPulangNote(idstatus);

    if (idstatus == "4" && StatusPasien == "BPJS") {
      APP.hideSmoot("#rujukhorizontal");
      APP.showSmoot("#rujukvertikal");
      APP.hideSmoot("#noLaporanPolisi");
      if (!isRestoringEdit) {
        $('input[name="kdStatusRujuk"][value="SP"]')
          .prop("checked", true)
          .trigger("change");
      }
      chackTacc();
      if (statusEdit && isRestoringEdit) {
        loadRujukan();
      }
    } else if (idstatus == "6" && StatusPasien == "BPJS") {
      APP.hideSmoot("#rujukvertikal");
      APP.hideSmoot("#formrujukanvertikal");
      APP.showSmoot("#rujukhorizontal");
      APP.hideSmoot("#noLaporanPolisi");
      APP.hideSmoot("#formTacc");
      APP.addValueInput("#typeRujukan", "normal");
    } else if (idstatus == "1" && StatusPasien == "BPJS") {
      APP.hideSmoot("#rujukvertikal");
      APP.hideSmoot("#formTacc");
      APP.hideSmoot("#rujukhorizontal");
      APP.hideSmoot("#formrujukanvertikal");
      APP.addValueInput("#typeRujukan", "normal");
      APP.showSmoot("#noLaporanPolisi");
    } else {
      APP.hideSmoot("#noLaporanPolisi");
      APP.hideSmoot("#formTacc");
      APP.hideSmoot("#rujukvertikal");
      APP.hideSmoot("#rujukhorizontal");
      APP.hideSmoot("#formrujukanvertikal");
      APP.addValueInput("#typeRujukan", "normal");
    }
    updateCariFaskesHint();
    updateFormProgress();
  });

  $('input[name="kdStatusRujuk"]').on("change", function () {
    const status = $(this).val();
    if (!isRestoringEdit) {
      clearSelectedFaskes();
    }
    if (status == "SP") {
      TrigerSP();
    } else {
      triggerKH();
    }
    updateCariFaskesHint();
  });

  $("#kdKategori").on("change", function () {
    const val = $(this).val();
    const type = $("#typeRujukan").val();
    if (!isRestoringEdit) {
      clearSelectedFaskes();
    }
    if (type === "spesialis") {
      if (val) {
        APP.ambil_data_save(
          "#kdsubspesialis",
          "/spesialis/" + val + "/subspesialis",
          "nmSubSpesialis",
          "kdSubSpesialis",
          true,
          "#nmSubSpesialis1"
        ).then(() => {
          // isi otomatis sub spesialis yang sama dengan spesialisnya (mis. ANAK -> ANAK); dokter tetap bisa mengganti
          if (!isRestoringEdit && $("#kdKategori").val() === val) pilihSubSpesialisOtomatis();
          updateCariFaskesHint();
        });
      } else {
        $("#kdsubspesialis")
          .html('<option value="">Pilih Spesialis terlebih dahulu</option>')
          .val("")
          .trigger("change");
        $("#nmSubSpesialis1").val("");
      }
    }
    updateCariFaskesHint();
  });

  /**
   * Sub spesialis default = yang namanya sama dengan spesialis terpilih; bila daftar hanya berisi satu, pilih itu.
   * Tidak menimpa pilihan dokter dan tidak berjalan saat memuat ulang rujukan yang sudah tersimpan.
   */
  function pilihSubSpesialisOtomatis() {
    const $sub = $("#kdsubspesialis");
    if ($sub.val()) return;
    const kunci = (t) => String(t || "").toUpperCase().replace(/[^A-Z0-9]/g, "");
    const sp = kunci($("#kdKategori option:selected").data("nama") || $("#kdKategori option:selected").text());
    const opsi = $sub.find("option").filter(function () { return this.value !== ""; });
    let cocok = opsi.filter(function () { return kunci($(this).data("nama") || $(this).text()) === sp; }).first();
    if (!cocok.length && opsi.length === 1) cocok = opsi.first();
    if (cocok.length) $sub.val(cocok.val()).trigger("change");
    else $("#nmSubSpesialis1").val(""); // daftar baru tanpa pilihan: jangan simpan nama sub spesialis sebelumnya
  }

  $("#kdsubspesialis, #tglRujukan").on("change", function () {
    if (!isRestoringEdit) {
      clearSelectedFaskes();
    }
    updateCariFaskesHint();
  });

  $("#btnCariFaskes").on("click", function () {
    const btn = $(this);
    const type = $("#typeRujukan").val();
    const nokartu = $("#noKartu").val();
    const kdkategori = $("#kdKategori").val();
    const tglrujuk = $("#tglRujukan").val();
    const sarana = $("#kdSarana").val();
    const kdspesialis = $("#kdsubspesialis").val();

    // Validasi ramah sebelum kirim ke API BPJS
    if (!kdkategori) {
      Swal.fire({
        icon: "warning",
        title: type === "khusus" ? "Kategori Khusus Belum Dipilih" : "Spesialis Belum Dipilih",
        text:
          type === "khusus"
            ? "Silakan pilih Kategori Khusus pada Langkah 2 terlebih dahulu."
            : "Silakan pilih Spesialis pada Langkah 2 terlebih dahulu.",
      }).then(() => $("#kdKategori").select2("open"));
      return;
    }

    if (type === "spesialis" && !kdspesialis) {
      Swal.fire({
        icon: "warning",
        title: "Sub Spesialis Belum Dipilih",
        text: "Silakan pilih Sub Spesialis pada Langkah 2 sebelum mencari faskes tujuan.",
      }).then(() => $("#kdsubspesialis").select2("open"));
      return;
    }

    if (!tglrujuk) {
      Swal.fire({
        icon: "warning",
        title: "Tanggal Kunjung Belum Diisi",
        text: "Silakan pilih Rencana Tanggal Kunjung pada Langkah 2.",
      }).then(() => $("#tglRujukan").trigger("focus"));
      return;
    }

    $.ajax({
      url: "controller/admisi/services/getFaskesRujuk.php",
      type: "GET",
      dataType: "json",
      data: {
        noKartu: nokartu,
        Kategori: kdkategori,
        estRujuk: tglrujuk,
        kdsarana: sarana,
        kdsubspesialis: kdspesialis,
      },
      beforeSend: function () {
        APP.load_btn_aktif(btn);
      },
      success: function (res) {
        if (res.success && Array.isArray(res.list)) {
          const data = res.list;
          const tbody = $("#tableRujukan tbody");
          tbody.empty();

          if (data.length === 0) {
            $("#faskesCountInfo").text("Menampilkan 0 faskes");
            $("#faskesEmptyState")
              .text("Tidak ditemukan faskes rujukan BPJS untuk kriteria dan tanggal yang dipilih.")
              .removeClass("d-none");
            $("#modalFaskes").modal("show");
            return;
          }

          const isCompact = $("#tableRujukan").is("[data-compact-faskes]");
          $.each(data, function (index, item) {
            const pct = Number(item.persentase || 0);
            const pctClass =
              pct >= 90 ? "bg-danger text-white" : pct >= 70 ? "bg-warning text-dark" : "bg-success text-white";
            const pctCompactClass =
              pct >= 90 ? "fk-pct--err" : pct >= 70 ? "fk-pct--warn" : "fk-pct--ok";
            const jadwalHtml = escHtml(item.jadwal || "-").replace(/,\s*/g, "<br>");
            const row = isCompact
              ? `
              <tr>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-primary pilihFaskes"
                    data-kode="${escHtml(item.kdppk)}"
                    data-jadwal="${escHtml(item.jadwal)}"
                    data-nama="${escHtml(item.nmppk)}">
                    Pilih
                  </button>
                </td>
                <td class="text-center fw-semibold">${index + 1}</td>
                <td>
                  <div class="fk-name">${escHtml(item.nmppk)}</div>
                  <div class="fk-meta">
                    <span class="fk-kelas">Kelas ${escHtml(item.kelas || "-")}</span>
                    <span>PPK: ${escHtml(item.kdppk)}</span>
                  </div>
                  <div class="fk-meta">Cabang: ${escHtml(item.nmkc || "-")}</div>
                </td>
                <td>
                  <div>${escHtml(item.alamatPpk || "-")}</div>
                  <div class="fk-telp"><i class="bi bi-telephone" aria-hidden="true"></i> ${escHtml(item.telpPpk || "-")}</div>
                </td>
                <td class="text-center text-nowrap fw-semibold">${(Number(item.distance) / 1000).toFixed(2)} km</td>
                <td class="text-center">
                  <div class="fk-kuota">
                    <span class="fk-kuota-num">${escHtml(item.jmlRujuk)} / ${escHtml(item.kapasitas)}</span>
                    <span class="fk-pct ${pctCompactClass}">${escHtml(item.persentase)}%</span>
                  </div>
                </td>
                <td class="fk-jadwal">${jadwalHtml}</td>
              </tr>
            `
              : `
              <tr>
                <td class="text-center">
                  <button type="button" class="btn btn-sm btn-primary pilihFaskes"
                    data-kode="${escHtml(item.kdppk)}"
                    data-jadwal="${escHtml(item.jadwal)}"
                    data-nama="${escHtml(item.nmppk)}">
                    Pilih
                  </button>
                </td>
                <td class="text-center">${index + 1}</td>
                <td><strong>${escHtml(item.nmppk)}</strong><div class="small text-muted">PPK: ${escHtml(item.kdppk)}</div></td>
                <td class="text-center">${escHtml(item.kelas)}</td>
                <td>${escHtml(item.nmkc)}</td>
                <td>${escHtml(item.alamatPpk)}</td>
                <td>${escHtml(item.telpPpk)}</td>
                <td class="text-center text-nowrap">${(Number(item.distance) / 1000).toFixed(2)} km</td>
                <td class="text-center">${escHtml(item.jmlRujuk)}</td>
                <td class="text-center">${escHtml(item.kapasitas)}</td>
                <td class="text-center"><span class="badge ${pctClass}">${escHtml(item.persentase)}%</span></td>
                <td>${escHtml(item.jadwal)}</td>
              </tr>
            `;
            tbody.append(row);
          });

          $("#searchFaskesInput").val("");
          $("#faskesCountInfo").text(`Menampilkan ${data.length} dari ${data.length} faskes`);
          $("#faskesEmptyState")
            .text("Tidak ada fasilitas kesehatan yang cocok dengan kata kunci pencarian.")
            .addClass("d-none");
          $("#modalFaskes").modal("show");
          setTimeout(() => $("#searchFaskesInput").trigger("focus"), 250);
        } else {
          Swal.fire({
            title: "Daftar Faskes Tidak Ditemukan",
            text: res.message || "Gagal mengambil daftar faskes dari BPJS.",
            icon: "error",
          });
        }
      },
      error: function (xhr) {
        Swal.fire({
          title: "Gagal Menghubungi Layanan BPJS",
          text:
            (xhr.responseJSON && xhr.responseJSON.message) ||
            "Periksa koneksi internet lalu coba klik Cari Faskes Tujuan kembali.",
          icon: "error",
        });
      },
      complete: function () {
        APP.load_btn_non(
          btn,
          `<i class="bi bi-search" aria-hidden="true"></i> <span>Cari Faskes Tujuan</span>`
        );
      },
    });
  });

  $(document).on("click", ".pilihFaskes", function () {
    const kode = $(this).data("kode");
    const nama = $(this).data("nama");
    const jadwal = $(this).data("jadwal");
    APP.addValueInput("#nmfaskes", nama);
    APP.addValueInput("#kdfaskes", kode);
    APP.addValueInput("#jadwal", jadwal);
    updateFaskesMeta();
    updateFormProgress();
    $("#modalFaskes").modal("hide");
  });

  $("#kdTacc").on("change", function () {
    $("#alasanTacc").val("");
  });

  function TrigerSP() {
    APP.showSmoot("#formrujukanvertikal");
    APP.addValueInput("#typeRujukan", "spesialis");
    $("#labelKdKategori").html('Spesialis <span class="text-danger">*</span>');
    $("#hintKdKategori").text("Pilih poli spesialis tujuan rujukan.");

    changeCol($("#kdKategori"), "col-2");
    changeCol($("#tglRujukan"), "col-3");
    APP.showSmoot("#subspesialis");
    APP.showSmoot("#sarana");
    APP.hideSmoot("#alasanrujuk");

    $("#useSarana").prop("checked", false);
    $("#kdSarana")
      .html('<option value="">Centang Filter Sarana jika perlu</option>')
      .prop("disabled", true);
    $("#kdSaranaHidden").val("0");

    if (!isRestoringEdit) {
      $("#kdKategori").val("");
      $("#kdsubspesialis")
        .html('<option value="">Pilih Spesialis terlebih dahulu</option>')
        .val("")
        .trigger("change");
      APP.ambil_data_save(
        "#kdKategori",
        "/spesialis",
        "nmSpesialis",
        "kdSpesialis",
        true,
        "#nmKategori"
      );
    }
  }

  function triggerKH() {
    APP.showSmoot("#formrujukanvertikal");
    APP.addValueInput("#typeRujukan", "khusus");
    $("#labelKdKategori").html('Kategori Khusus <span class="text-danger">*</span>');
    $("#hintKdKategori").text(
      "Pilih program atau layanan khusus BPJS (misal: Hemodialisa, Jiwa, Kemoterapi)."
    );

    $("#kdSarana").val(null).trigger("change");
    $("#kdsubspesialis").val(null).trigger("change");
    APP.hideSmoot("#sarana");
    APP.hideSmoot("#subspesialis");
    changeCol($("#kdKategori"), "col-5");
    changeCol($("#tglRujukan"), "col-5");
    APP.showSmoot("#alasanrujuk");

    if (!isRestoringEdit) {
      $("#kdKategori").val("");
      APP.ambil_data("#kdKategori", "/spesialis/khusus", "kdKhusus", "nmKhusus", true);
    }
  }

  function changeCol(el, newCol) {
    // kunjungan.php memakai CSS Grid responsif (data-rujuk-grid); pertahankan changeCol hanya untuk rme_new.php
    if (el.closest("[data-rujuk-grid]").length) return;
    el.closest('[class*="col-"]')
      .removeClass(function (index, className) {
        return (className.match(/(^|\s)col-(md-)?\d+/g) || []).join(" ");
      })
      .addClass(newCol);
  }

  function checkRujuk(subSpesialis, kdkhSpesialis) {
    if (subSpesialis != null && subSpesialis !== "" && statusEdit === true) {
      $('input[name="kdStatusRujuk"][value="SP"]').prop("checked", true);
      TrigerSP();
    } else if (kdkhSpesialis != null && kdkhSpesialis !== "" && statusEdit === true) {
      $('input[name="kdStatusRujuk"][value="KH"]').prop("checked", true);
      triggerKH();
    }
  }

  function chackTacc() {
    const hasTacc =
      typeof APP.isAnyDiagnosaTacc === "function"
        ? APP.isAnyDiagnosaTacc()
        : $("#kdnonSpesialis1").val() == "true";

    const savedKdTacc = String(window.kdTacc ?? "").trim();
    const hasSavedTacc = ["1", "2", "3", "4"].includes(savedKdTacc);

    if (hasTacc) {
      $("#kdStatusPulang option[value='4']").remove();
      $("#kdStatusPulang option[value='6']").remove();
    } else if (typeof APP.syncDiagnosaRujukStatus === "function") {
      APP.syncDiagnosaRujukStatus();
    }

    if (statusEdit) {
      $("#kdTacc").val(hasSavedTacc ? savedKdTacc : "-1").trigger("change.select2");
      $("#alasanTacc").val(hasSavedTacc ? window.alasanTacc || "" : "");
    }

    if (hasTacc || (statusEdit && hasSavedTacc)) {
      $("#formTacc").removeClass("d-none");
    } else {
      $("#formTacc").addClass("d-none");
    }

    updateDiagTaccInfo();
  }

  async function loadRujukan() {
    if (!statusEdit) return;
    isRestoringEdit = true;
    try {
      const isKhusus = Boolean(window.kdkhSpesialis && !window.subSpesialis);

      if (isKhusus) {
        await APP.ambil_data("#kdKategori", "/spesialis/khusus", "kdKhusus", "nmKhusus", true);
        $("#kdKategori").val(window.kdkhSpesialis).trigger("change.select2");
        $("#alasanRujukan").val(window.catatanRujukan || "");
        $("#catatanRujukan").val(window.catatanRujukan || "");
      } else {
        await APP.ambil_data_save(
          "#kdKategori",
          "/spesialis",
          "nmSpesialis",
          "kdSpesialis",
          true,
          "#nmKategori"
        );
        if (window.kdKhusus) {
          $("#kdKategori").val(window.kdKhusus).trigger("change.select2");
          await APP.ambil_data_save(
            "#kdsubspesialis",
            "/spesialis/" + window.kdKhusus + "/subspesialis",
            "nmSubSpesialis",
            "kdSubSpesialis",
            true,
            "#nmSubSpesialis1"
          );
        }
        if (window.subSpesialis) {
          $("#kdsubspesialis").val(window.subSpesialis).trigger("change.select2");
        }
        if (window.kdSarana && window.kdSarana !== "0" && window.kdSarana !== "9") {
          $("#useSarana").prop("checked", true);
          $("#kdSarana").prop("disabled", false);
          await APP.ambil_data("#kdSarana", "/spesialis/sarana", "kdSarana", "nmSarana", true);
          $("#kdSarana").val(window.kdSarana).trigger("change.select2");
        }
        $("#kdSaranaHidden").val(window.kdSarana || "0");
      }

      if (window.tglEstRujuk) $("#tglRujukan").val(window.tglEstRujuk);
      $("#kdfaskes").val(window.kdfaskes || "");
      $("#nmfaskes").val(window.nmfaskes || "");
      $("#jadwal").val(window.jadwalRujukan || "");
      updateFaskesMeta();
      updateCariFaskesHint();
      updateFormProgress();
    } finally {
      isRestoringEdit = false;
    }
  }

  function setupAlergiToogle(id, idtextarea, wrapId, boxId) {
    $("#" + id)
      .on("change", function () {
        const hasVal = $(this).val() && $(this).val() !== "00";
        if (!hasVal) {
          $("#" + idtextarea).prop("disabled", true).val("");
          if (wrapId) $("#" + wrapId).addClass("is-collapsed");
          if (boxId) $("#" + boxId).removeClass("has-alergi");
        } else {
          $("#" + idtextarea).prop("disabled", false);
          if (wrapId) $("#" + wrapId).removeClass("is-collapsed");
          if (boxId) $("#" + boxId).addClass("has-alergi");
        }
        updateAlergiSummary();
      })
      .trigger("change");
  }

  setupAlergiToogle("alergiMakan", "ketAlergiMakan", "wrapKetAlergiMakan", "boxAlergiMakan");
  setupAlergiToogle("alergiUdara", "ketAlergiUdara", "wrapKetAlergiUdara", "boxAlergiUdara");
  setupAlergiToogle("alergiObat", "ketAlergiObat", "wrapKetAlergiObat", "boxAlergiObat");
});
