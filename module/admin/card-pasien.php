<?php
// Klinik Hewan: isi kartu diganti identitas hewan & pemilik (data dari getPatientCard.php -> hewan)
if (!function_exists('klinikHewan')) require_once __DIR__ . '/../../utility/liniProduk.php';
$pcHewan = isset($koneksi) && $koneksi instanceof mysqli && klinikHewan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<div class="card shadow-sm border-0 mb-3" id="patientCard">
   <div class="card-body">
      <div class="d-flex align-items-center justify-content-between">
         <div class="d-flex align-items-center gap-3">
            <button type="button" id="pc_photo_button" class="avatar-circle bg-primary text-white border-0 p-0" aria-label="Perbesar foto pasien" disabled>
               <span id="pc_initial">-</span>
               <img id="pc_photo" alt="Foto pasien" style="display: none;">
            </button>
            <div>
               <h5 class="mb-0 fw-semibold" id="pc_name">-</h5>
               <small class="text-muted" id="pc_rm">No RM: -</small>
            </div>
         </div>
         <div>
            <span id="logosatusehat" class="d-none"><img src="assets/icon/icon-satusehat.png" width="40" height="40"></span>
            <span id="logobpjs" class="d-none"><img src="assets/icon/bpjs.png" width="30" height="30"></span>
            <span id="pc_status" class="badge bg-secondary">-</span>
         </div>
      </div>
      <?php
      // peringatan dari asesmen keperawatan terakhir kunjungan (module/admin/asesmen_keperawatan): risiko jatuh / dekubitus tinggi, nyeri berat, risiko malnutrisi
      $pcRisiko = [];
      if (isset($koneksi) && $koneksi instanceof mysqli && ($_GET['no'] ?? '') !== '') {
         try {
            if ($koneksi->query("SHOW TABLES LIKE 'rme_catatan'")->fetch_row()) {
               $pcNo = (string) $_GET['no'];
               $pcIdc = (int) ($_SESSION['id_customer'] ?? 0);
               $pcSt = $koneksi->prepare("SELECT data FROM rme_catatan WHERE visit_ID = ? AND id_customer = ? AND jenis = 'asesmen_kep' ORDER BY waktu DESC, id_catatan DESC LIMIT 1");
               $pcSt->bind_param('si', $pcNo, $pcIdc);
               $pcSt->execute();
               $pcD = json_decode((string) ($pcSt->get_result()->fetch_row()[0] ?? ''), true) ?: [];
               $pcSt->close();
               $pcKat = (string) (($pcD['mf_kategori'] ?? '') !== '' ? $pcD['mf_kategori'] : ($pcD['hd_kategori'] ?? ''));
               if (str_starts_with($pcKat, 'Risiko tinggi')) $pcRisiko[] = ['ti-alert-triangle', 'Risiko jatuh tinggi', 'bg-warning text-dark'];
               if (str_starts_with((string) ($pcD['br_kategori'] ?? ''), 'Risiko sangat tinggi') || str_starts_with((string) ($pcD['br_kategori'] ?? ''), 'Risiko tinggi')) $pcRisiko[] = ['ti-bed', 'Risiko dekubitus tinggi', 'bg-danger'];
               if (($pcD['nyeri_kategori'] ?? '') === 'Nyeri berat') $pcRisiko[] = ['ti-mood-sad', 'Nyeri berat (' . ($pcD['skor_nyeri'] ?? '') . '/10)', 'bg-danger'];
               if (($pcD['mst_kategori'] ?? '') === 'Berisiko malnutrisi') $pcRisiko[] = ['ti-salad', 'Risiko malnutrisi', 'bg-info text-dark'];
            }
         } catch (Throwable $e) { /* peringatan opsional */ }
      }
      if ($pcRisiko): ?>
         <div class="d-flex flex-wrap gap-1 mt-2" id="pc_risiko" title="Dari asesmen keperawatan terakhir">
            <?php foreach ($pcRisiko as [$pcIk, $pcTeks, $pcKls]): ?>
               <span class="badge <?= $pcKls ?>"><i class="ti <?= $pcIk ?> me-1"></i><?= htmlspecialchars($pcTeks, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endforeach; ?>
         </div>
      <?php endif; ?>
      <?php if ($pcHewan): ?>
         <div class="d-flex flex-wrap gap-1 mt-2 d-none" id="pc_hw_tanda"></div>
      <?php endif; ?>
      <div id="pc_error" class="alert alert-danger mt-3 mb-0 d-none" role="alert"></div>
      <hr class="my-3">
      <div class="patient-info-grid mt-3">

         <div class="patient-info-item">
            <div class="info-icon bg-primary-subtle text-primary">
               <i class="fas fa-venus-mars"></i>
            </div>

            <div class="info-content">
               <div class="info-label"><?= $pcHewan ? 'Jenis kelamin' : 'Gender' ?></div>
               <div class="info-value" id="pc_gender">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-danger-subtle text-danger">
               <i class="fas fa-cake-candles"></i>
            </div>

            <div class="info-content">
               <div class="info-label">Tanggal Lahir</div>
               <div class="info-value" id="pc_birth_date">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-warning-subtle text-warning">
               <i class="fas fa-hourglass-half"></i>
            </div>

            <div class="info-content">
               <div class="info-label">Umur</div>
               <div class="info-value" id="idUmur">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-success-subtle text-success">
               <i class="fas fa-user-doctor"></i>
            </div>

            <div class="info-content">
               <div class="info-label"><?= $pcHewan ? 'Dokter hewan' : 'Dokter' ?></div>
               <div class="info-value" id="pc_dokter">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-info-subtle text-info">
               <i class="fas fa-wallet"></i>
            </div>

            <div class="info-content">
               <div class="info-label">Pembayaran</div>
               <div class="info-value" id="pc_provider">-</div>
            </div>
         </div>

<?php if ($pcHewan): ?>
         <div class="patient-info-item">
            <div class="info-icon bg-secondary-subtle text-secondary"><i class="fas fa-user"></i></div>
            <div class="info-content">
               <div class="info-label">Pemilik</div>
               <div class="info-value" id="pc_hw_pemilik">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-dark-subtle text-dark"><i class="fas fa-paw"></i></div>
            <div class="info-content">
               <div class="info-label">Spesies</div>
               <div class="info-value" id="pc_hw_spesies">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-danger-subtle text-danger"><i class="fas fa-triangle-exclamation"></i></div>
            <div class="info-content">
               <div class="info-label">Alergi</div>
               <div class="info-value" id="pc_hw_alergi">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-info-subtle text-info"><i class="fas fa-microchip"></i></div>
            <div class="info-content">
               <div class="info-label">Microchip · Steril</div>
               <div class="info-value" id="pc_hw_chip">-</div>
            </div>
         </div>
<?php else: ?>
         <div class="patient-info-item">
            <div class="info-icon bg-secondary-subtle text-secondary">
               <i class="fas fa-id-card"></i>
            </div>

            <div class="info-content">
               <div class="info-label">No BPJS</div>
               <div class="info-value" id="patient_bpjs">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-dark-subtle text-dark">
               <i class="fas fa-address-card"></i>
            </div>

            <div class="info-content">
               <div class="info-label">NIK</div>
               <div class="info-value" id="patient_nik">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-info-subtle text-info">
               <i class="fas fa-file-medical"></i>
            </div>

            <div class="info-content">
               <div class="info-label">PRB</div>
               <div class="info-value" id="patient_prb">-</div>
            </div>
         </div>

         <div class="patient-info-item">
            <div class="info-icon bg-danger-subtle text-danger">
               <i class="fas fa-notes-medical"></i>
            </div>

            <div class="info-content">
               <div class="info-label">Prolanis</div>
               <div class="info-value" id="patient_prolanis">-</div>
            </div>
         </div>
<?php endif; ?>
      </div>
   </div>
</div>
<div class="modal fade" id="patientPhotoModal" tabindex="-1" aria-labelledby="patientPhotoTitle" aria-hidden="true">
   <div class="modal-dialog modal-lg modal-dialog-centered">
      <div class="modal-content">
         <div class="modal-header">
            <h5 class="modal-title" id="patientPhotoTitle">Foto pasien</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
         </div>
         <div class="modal-body text-center">
            <img id="patientPhotoPreview" class="img-fluid" alt="Foto pasien">
         </div>
      </div>
   </div>
</div>
<style>
      #pc_photo_button:enabled {
         cursor: zoom-in;
      }

      #patientPhotoPreview {
         max-height: 75vh;
         object-fit: contain;
      }

      #patientCard {
         border-radius: 18px;
         overflow: hidden;
         border: none;
         background: linear-gradient(to bottom, #ffffff, #f8fafc);
      }

      #patientCard .card-body {
         padding: 16px 18px;
      }

      /* =========================
      AVATAR
   ========================= */
      .avatar-circle {
         width: 46px;
         height: 46px;
         border-radius: 14px;
         display: flex;
         align-items: center;
         justify-content: center;
         font-weight: 700;
         font-size: 18px;
         background: linear-gradient(135deg, #4f46e5, #6366f1);
         box-shadow: 0 6px 18px rgba(99, 102, 241, .18);
         flex-shrink: 0;
         overflow: hidden;
      }

      .avatar-circle img {
         width: 100%;
         height: 100%;
         object-fit: cover;
      }

      /* =========================
      TITLE
   ========================= */
      #pc_name {
         font-size: 22px;
         font-weight: 700;
         color: #0f172a;
         line-height: 1.1;
         margin-bottom: 2px;
      }

      #pc_rm {
         font-size: 12px;
         color: #64748b !important;
      }

      /* =========================
      GRID
   ========================= */
      .patient-info-grid {
         display: grid;
         grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
         gap: 10px;
      }

      /* =========================
      ITEM
   ========================= */
      .patient-info-item {
         display: flex;
         align-items: center;
         gap: 10px;
         background: #fff;
         border: 1px solid #eef2f7;
         border-radius: 14px;
         padding: 10px 12px;
         transition: all .2s ease;
         min-height: 62px;
      }

      .patient-info-item:hover {
         transform: translateY(-1px);
         border-color: #dbeafe;
         box-shadow: 0 6px 16px rgba(15, 23, 42, .05);
      }

      /* =========================
      ICON
   ========================= */
      .info-icon {
         width: 38px;
         height: 38px;
         border-radius: 12px;
         display: flex;
         align-items: center;
         justify-content: center;
         font-size: 14px;
         flex-shrink: 0;
      }

      /* =========================
      TEXT
   ========================= */
      .info-content {
         flex: 1;
         min-width: 0;
      }

      .info-label {
         font-size: 10px;
         color: #64748b;
         margin-bottom: 1px;
         text-transform: uppercase;
         letter-spacing: .3px;
      }

      .info-value {
         font-size: 13px;
         font-weight: 700;
         color: #0f172a;
         line-height: 1.25;
         word-break: break-word;
      }

      /* =========================
      STATUS BADGE
   ========================= */
      #pc_status {
         font-size: 11px;
         padding: 6px 10px;
         border-radius: 10px;
         font-weight: 600;
      }

      /* =========================
      MOBILE
   ========================= */
      @media (max-width: 768px) {

         #pc_name {
            font-size: 18px;
         }

         .patient-info-grid {
            grid-template-columns: 1fr 1fr;
         }

      }
</style>

<script>
   window._patientRendered = false;
   window.PC_HEWAN = <?= $pcHewan ? 'true' : 'false' ?>;

   // Klinik Hewan: isi kartu dari data.hewan (pemilik, spesies, alergi, microchip, status)
   function renderKartuHewan(data) {
      const h = data.hewan || {};
      const isi = v => (v === null || v === undefined || String(v).trim() === '' || v === 'null') ? '' : String(v).trim();
      const jk = isi(data.patient_gender);
      setText("pc_gender", /^(L|Laki|J)/i.test(jk) ? "Jantan" : (/^(P|Perempuan|B)/i.test(jk) ? "Betina" : "-"));
      setText("pc_hw_pemilik", [isi(h.pemilik), isi(h.telepon_pemilik)].filter(Boolean).join(" · ") || "-");
      setText("pc_hw_spesies", [isi(h.spesies), isi(h.ras), isi(h.warna)].filter(Boolean).join(" · ") || "-");
      const elAl = document.getElementById("pc_hw_alergi");
      if (elAl) {
         elAl.textContent = isi(h.alergi) || "Tidak ada";
         elAl.classList.toggle("text-danger", !!isi(h.alergi));
      }
      const steril = h.steril === 1 ? "Steril" : (h.steril === 0 ? "Belum steril" : "");
      setText("pc_hw_chip", [isi(h.microchip), steril].filter(Boolean).join(" · ") || "-");
      const tanda = document.getElementById("pc_hw_tanda");
      if (tanda) {
         const b = [];
         const esc = v => v.replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
         if (isi(h.alergi)) b.push(`<span class="badge bg-danger"><i class="fas fa-triangle-exclamation me-1"></i>Alergi: ${esc(isi(h.alergi))}</span>`);
         if (h.status === 'meninggal') b.push(`<span class="badge bg-dark"><i class="fas fa-cross me-1"></i>Meninggal${isi(h.tgl_meninggal) ? ' ' + esc(isi(h.tgl_meninggal)) : ''}</span>`);
         if (isi(h.tanda_khusus)) b.push(`<span class="badge bg-light text-dark border"><i class="fas fa-tag me-1"></i>${esc(isi(h.tanda_khusus))}</span>`);
         tanda.innerHTML = b.join('');
         tanda.classList.toggle("d-none", !b.length);
      }
      ["logobpjs", "logosatusehat"].forEach(id => { const el = document.getElementById(id); if (el) el.classList.add("d-none"); });
   }

   function safeVal(val) {
      return val && val !== "null" ? val : "-";
   }

   function setIfNotNull(id, val) {
      if (val && val !== "null") {
         document.getElementById(id).innerText = val;
      }
   }

   // ===============================
   // HELPER SAFE SET
   // ===============================
   function setText(id, value) {
      const el = document.getElementById(id);
      if (!el) return;
      if (el) {
         el.innerText = value || "-";
      }
   }

   function hitungUmur(tglLahir) {

      if (!tglLahir) return null;

      // 🔥 convert DD-MM-YYYY → YYYY-MM-DD
      if (tglLahir.includes("-")) {
         let parts = tglLahir.split("-");
         if (parts[0].length === 2) {
            tglLahir = `${parts[2]}-${parts[1]}-${parts[0]}`;
         }
      }

      const birth = new Date(tglLahir);

      if (isNaN(birth.getTime())) return null;

      const today = new Date();

      let tahun = today.getFullYear() - birth.getFullYear();
      let bulan = today.getMonth() - birth.getMonth();

      if (bulan < 0 || (bulan === 0 && today.getDate() < birth.getDate())) {
         tahun--;
         bulan += 12;
      }

      return `${tahun} th ${bulan} bln`;
   }
   // ===============================
   // RENDER FUNCTION (ANTI ERROR)
   // ===============================
   function renderPatientCard(data) {

      if (!data) return;

      // 🔥 JANGAN overwrite kalau sudah pernah render dan data kosong
      if (window._patientRendered) {

         if (!data.patient_bpjs && !data.patient_nik && !data.patient_birth_date) {
            console.log("⛔ Skip overwrite (data kosong)");
            return;
         }
      }

      console.log("✅ RENDER EXECUTE:", data);

      window._patientRendered = true;

      const name = safeVal(data.patient_name_pcare) !== "-"
         ? data.patient_name_pcare
         : safeVal(data.patient_name);

      setText("pc_name", name);
      setText("pc_initial", name !== "-" ? name.charAt(0).toUpperCase() : "-");
      const photo = document.getElementById("pc_photo");
      const initial = document.getElementById("pc_initial");
      const photoButton = document.getElementById("pc_photo_button");
      photoButton.disabled = true;
      const photoFile = typeof data.patient_foto === "string" ? data.patient_foto.trim() : "";
      const faceFile = typeof data.face_image === "string" ? data.face_image.trim() : "";
      const photoSources = [];
      if (photoFile && photoFile !== "null") {
         photoSources.push(new URL(`uploads/patient/${encodeURIComponent(photoFile)}`, document.baseURI).href);
      }
      if (faceFile && faceFile !== "null") {
         const filename = faceFile.replace(/\\/g, "/").split("/").pop();
         if (filename) {
            photoSources.push(new URL(`uploads/faces/${encodeURIComponent(filename)}`, document.baseURI).href);
         }
      }

      photo.onload = null;
      photo.onerror = null;
      photo.removeAttribute("src");
      photo.style.display = "none";
      initial.style.display = "";
      photo.alt = name !== "-" ? "Foto pasien " + name : "Foto pasien";

      if (photoSources.length > 0) {
         let sourceIndex = 0;
         photo.onload = () => {
            photo.style.display = "block";
            initial.style.display = "none";
            photoButton.disabled = false;
         };
         photo.onerror = () => {
            console.error("Foto pasien gagal dimuat:", photo.src);
            photo.style.display = "none";
            initial.style.display = "";
            photoButton.disabled = true;
            sourceIndex++;
            if (sourceIndex < photoSources.length) {
               photo.src = photoSources[sourceIndex];
            }
         };
         photo.src = photoSources[sourceIndex];
      }

      setText("pc_rm", "No RM: " + safeVal(data.nomor_rm));
      setText("pc_gender", safeVal(data.patient_gender));
      setText("pc_dokter", safeVal(data.id_doctor));
      setText("pc_provider", safeVal(data.provider_name));
      setText("patient_prb", safeVal(data.SPRB));
      setText("patient_prolanis", safeVal(data.Sprolanis));
      setText("tinggi_badanFarmasi", safeVal(data.tinggi_badan) ?? '');
      setText("berat_badanFarmasi", safeVal(data.berat_badan) ?? '');
      setText("suhuFarmasi", safeVal(data.suhu) ?? '');
      // BPJS
      if (data.patient_bpjs && data.patient_bpjs !== "null") {
         setText("patient_bpjs", data.patient_bpjs);
      }

      // NIK
      if (data.patient_nik && data.patient_nik !== "null") {
         setText("patient_nik", data.patient_nik);
      }


      let birthDate = safeVal(data.patient_datebirth);

      if (birthDate !== '-') {

         const d = new Date(birthDate);

         birthDate = d.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
         });
      }

      setText("pc_birth_date", birthDate);
      if (window.PC_HEWAN) renderKartuHewan(data);

      // ===============================
      // 🔥 STATUS
      // ===============================
      let statusText = "Unknown";
      let statusClass = "bg-light";

      switch (parseInt(data.visit_status)) {
         case 0:
            statusText = "Perawatan";
            statusClass = "bg-primary";
            break;
         case 1:
            statusText = "Pemeriksan";
            statusClass = "bg-warning";
            break;
         case 4:
            statusText = "Pulang";
            statusClass = "bg-success";
            break;
      }

      const statusEl = document.getElementById("pc_status");
      if (statusEl) {
         statusEl.className = "badge " + statusClass;
         statusEl.innerText = statusText;
      }
      const umurEl = document.getElementById("idUmur");

      // reset dulu
      umurEl.innerHTML = "";

      // ambil data lama kalau ada
      let currentDob = data.patient_datebirth;

      // kalau null → jangan overwrite
      if (!currentDob || currentDob === "null") {
         currentDob = window._lastDob || null;
      } else {
         window._lastDob = currentDob; // simpan
      }

      const umur = hitungUmur(currentDob);

      if (!umur || umur === "null") {
         umurEl.innerHTML = `
      <span class="badge border border-danger text-danger">
         Tgl lahir belum diisi
      </span>
   `;
      } else {
         umurEl.innerText = umur;
      }

      // ===============================
      // 🔥 LOGO BPJS (optional)
      // ===============================
      const logo = document.getElementById("logobpjs");
      if (logo) {
         if (data.provider_name && data.provider_name.toLowerCase().includes("bpjs")) {
            logo.classList.remove("d-none");
         } else {
            logo.classList.add("d-none");
         }
      }

      const logosatusehat = document.getElementById("logosatusehat");

      if (logosatusehat) {

         if (data.idsh && data.idsh !== "null") {

            logosatusehat.classList.remove("d-none");

         } else {

            logosatusehat.classList.add("d-none");

         }

      }

   }

   // ===============================
   // AUTO LOAD (ANTI DOM ISSUE)
   // ===============================
   document.addEventListener("DOMContentLoaded", () => {
      const photoModal = document.getElementById("patientPhotoModal");
      document.body.appendChild(photoModal);
      document.getElementById("pc_photo_button").addEventListener("click", () => {
         const photo = document.getElementById("pc_photo");
         if (!photo.naturalWidth || photo.style.display === "none") return;
         const preview = document.getElementById("patientPhotoPreview");
         preview.src = photo.currentSrc || photo.src;
         preview.alt = photo.alt;
         document.getElementById("patientPhotoTitle").textContent = photo.alt;
         bootstrap.Modal.getOrCreateInstance(photoModal).show();
      });
      photoModal.addEventListener("hidden.bs.modal", () => {
         document.getElementById("patientPhotoPreview").removeAttribute("src");
      });

      const url = new URLSearchParams(window.location.search);
      const no = url.get("no");

      if (!no) return;

      fetch(`controller/master/getPatientCard.php?no=${encodeURIComponent(no)}`)
         .then(async res => {
            const result = await res.json();
            if (!res.ok || result.status !== "success" || !result.data) {
               throw new Error(result.message || "Data pasien tidak ditemukan");
            }
            return result;
         })
         .then(res => {

            console.log("PATIENT DATA:", res); // 🔥 debug

            if (res.status === "success") {

               renderPatientCard(res.data);

            }
         })
         .catch(err => {
            console.error("PatientCard Error:", err);
            const error = document.getElementById("pc_error");
            error.textContent = "Gagal mengambil data kartu pasien. Silakan muat ulang halaman.";
            error.classList.remove("d-none");
         });

   });
</script>