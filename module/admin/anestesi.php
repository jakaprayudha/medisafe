<?php
/**
 * RME Anestesi & Sedasi per kunjungan: pra-anestesi, persetujuan, pra-induksi (+ Sign In), durante operasi, pasca anestesi.
 * Formulir dari controller/visit/anestesiSchema.php (tampilan bersama controller/visit/rmeTahapView.php + assets/js/rmeTahap.js);
 * disimpan per tahap lewat controller/visit/anestesiController.php; cetak module/admin/print/formulir_anestesi.php.
 */
$title = 'Rekam Anestesi';
require '../../controller/view.php';
require_once __DIR__ . '/../../controller/visit/anestesiSchema.php';
require_once __DIR__ . '/../../controller/visit/rmeTahapView.php';
require_once __DIR__ . '/../../utility/jenisKlinik.php';
$jkUtama = klinikUtama($koneksi);
$no = trim((string) ($_GET['no'] ?? ''));
$rm = trim((string) ($_GET['rm'] ?? ''));
$rme = (string) ($_GET['rme'] ?? '');
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$skema = anSkema();
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <?= rtGaya('#e0f2fe', '#075985') ?>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">
          <?php
          if ($rme === 'a') include 'menu_rme.php';
          elseif ($rme === 'b') include 'menu_rmeb.php';
          elseif ($rme === 'c') include 'menu_rme_inap.php';
          ?>
          <div class="row">
            <div class="col-12"><?php require 'card-pasien.php'; ?></div>
            <div class="col-12">
              <div class="card w-100">
                <div class="card-body p-4 rt">
                  <?php if (!$jkUtama): ?>
                    <div class="alert alert-info mb-0"><i class="ti ti-info-circle me-1"></i><?= $h(JK_PESAN_PRATAMA) ?></div>
                  <?php else: ?>
                  <div class="kepala">
                    <span class="ic"><i class="ti ti-mask"></i></span>
                    <div class="flex-grow-1">
                      <h5>Rekam Anestesi &amp; Sedasi</h5>
                      <small>Pra-anestesi → persetujuan → pra-induksi &amp; Sign In → durante operasi → pasca anestesi. Satu rekam untuk setiap tindakan operasi (mis. SC, laparotomi).</small>
                    </div>
                    <a class="btn btn-outline-dark" target="_blank" rel="noopener" title="Formulir kosong (identitas pasien terisi) untuk diisi manual"
                      href="module/admin/print/formulir_anestesi?<?= $h(http_build_query(['no' => $no, 'rm' => $rm, 'kosong' => 1])) ?>"><i class="ti ti-file me-1"></i>Formulir kosong</a>
                    <button type="button" class="btn btn-primary" id="rtBtnBaru" disabled><i class="ti ti-plus me-1"></i>Rekam baru</button>
                  </div>
                  <?= rtHalaman([
                     'skema' => $skema,
                     'urut' => AN_TAHAP_URUT,
                     'syarat' => ['O' => 'hamil', 'K' => 'sc', 'G' => 'umum', 'L' => 'regional'],
                     'kolom' => ['Tanggal', 'Tindakan', 'Dokter anestesi', 'Teknik / ASA'],
                     'ekstra' => ['induksi' => '<div class="catatan-info mb-3" id="anPenanda"></div>'],
                     'datalist' => ['dokter', 'obat', 'cairan'],
                  ], $h) ?>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php require 'library.php'; ?>
  <?php if ($jkUtama): ?>
  <script src="assets/js/rmeTahap.js?v=<?= @filemtime(__DIR__ . '/../../assets/js/rmeTahap.js') ?>"></script>
  <script>
    (function() {
      'use strict';
      const NO = <?= json_encode($no) ?>, RM = <?= json_encode($rm) ?>, RME = <?= json_encode($rme ?: 'c') ?>;
      const REGIONAL = /^(Spinal|Epidural|Kombinasi|Blok)/;

      function sarankanSkor(u) {
        if (u.val('skor_dipakai') || u.selesai('pasca')) return;
        const teknik = u.val('teknik_final') || u.val('rencana_teknik');
        const el = u.form.querySelector('[data-f="skor_dipakai"]');
        if (u.K.umur !== null && u.K.umur !== undefined && u.K.umur < 12) el.value = 'Steward (anak)';
        else if (REGIONAL.test(teknik)) el.value = 'Bromage (anestesi regional)';
        else if (teknik) el.value = 'Aldrete (anestesi umum / sedasi)';
      }

      RmeTahap({
        api: 'controller/visit/anestesiController',
        cetak: 'module/admin/print/formulir_anestesi',
        no: NO, rm: RM, pk: 'id_anestesi', nama: 'Rekam anestesi',
        tahap: <?= json_encode(AN_TAHAP_URUT) ?>,
        judulTahap: <?= json_encode(array_map(fn($t) => $skema[$t][0], array_combine(AN_TAHAP_URUT, AN_TAHAP_URUT)), JSON_UNESCAPED_UNICODE) ?>,
        fields: <?= json_encode(rtFieldJs(anFieldTahap()), JSON_UNESCAPED_UNICODE) ?>,
        wajibUmum: [['tanggal_tindakan', 'Tanggal tindakan'], ['kategori', 'Kategori operasi'], ['tindakan', 'Rencana tindakan'], ['dokter_anestesi', 'Dokter anestesi']],
        datalist: { dokter: 'dl_dokter', obat: 'dl_obat', cairan: 'dl_cairan' },
        ikonKosong: 'ti-mask',
        ajakan: 'Klik <b>Rekam baru</b> untuk memulai asesmen pra-anestesi.',
        kolom: (r, u) => `<td class="text-nowrap fw-semibold">${u.esc(u.tglId(r.tanggal_tindakan))}</td>
          <td style="max-width:300px"><b>${u.esc(r.tindakan || '-')}</b><div class="small text-muted">${u.esc(r.kategori || '')}</div></td>
          <td>${u.esc(r.dokter_anestesi || '-')}</td>
          <td>${u.esc(r.teknik || '-')}<div class="small text-muted">${u.esc(r.asa || '')}</div></td>`,
        setelahMuat(res, u) {
          const el = document.getElementById('anPenanda');
          const url = 'module/admin/penanda_operasi?' + new URLSearchParams({ no: NO, rm: RM, rme: RME });
          el.innerHTML = u.K.penanda_operasi > 0
            ? `<i class="ti ti-scissors me-1"></i>Penanda lokasi operasi: <b>${u.K.penanda_operasi} versi</b> tersimpan · <a href="${u.esc(url)}" target="_blank" rel="noopener">lihat</a>`
            : `<i class="ti ti-alert-triangle me-1 text-warning"></i>Belum ada penanda lokasi operasi untuk kunjungan ini · <a href="${u.esc(url)}" target="_blank" rel="noopener">buat penanda</a> (bila operasi memiliki sisi / lokasi)`;
        },
        /* sama dengan anHitung() di server */
        hitung(u) {
          const { val, num, setCalc, skor, menit, durasi } = u;
          const bb = num('bb'), tb = num('tb');
          setCalc('imt', bb > 0 && tb > 0 ? Math.round(bb / Math.pow(tb / 100, 2) * 10) / 10 : '');
          setCalc('lama_anestesi', durasi(menit(val('jam_mulai_anestesi'), val('jam_selesai_anestesi'))));
          setCalc('lama_operasi', durasi(menit(val('jam_mulai_operasi'), val('jam_selesai_operasi'))));
          setCalc('lama_rr', durasi(menit(val('jam_masuk_rr'), val('jam_keluar_rr'))));
          let masuk = 0, adaMasuk = false;
          u.bacaField('cairan').forEach(r => { const v = parseFloat(r.volume); if (isFinite(v)) { masuk += v; adaMasuk = true; } });
          const kel = ['perdarahan', 'urin', 'cairan_lain_keluar'].map(num), adaKeluar = kel.some(x => x !== null), keluar = kel.reduce((a, x) => a + (x || 0), 0);
          setCalc('total_masuk', adaMasuk ? Math.round(masuk) : '');
          setCalc('total_keluar', adaKeluar ? Math.round(keluar) : '');
          const bal = Math.round(masuk - keluar);
          setCalc('balans', adaMasuk || adaKeluar ? (bal > 0 ? '+' : '') + bal : '');
          let ebv = null;
          if (bb > 0) {
            const umur = u.K.umur, adaUmur = umur !== null && umur !== undefined;
            ebv = bb * (adaUmur && umur < 1 ? 85 : (adaUmur && umur < 12 ? 80 : (/^p/i.test(u.K.jk || '') ? 65 : 75)));
          }
          setCalc('ebv', ebv ? Math.round(ebv) : '');
          const ht = num('lab_ht'), target = num('ht_target'), perd = num('perdarahan');
          setCalc('abl', ebv && ht && target && ht > target ? Math.round(ebv * (ht - target) / ht) : '');
          setCalc('persen_perdarahan', ebv && perd !== null ? Math.round(perd / ebv * 1000) / 10 : '');
          const jumlah = ks => { let t = 0; for (const k of ks) { const s = skor(val(k)); if (s === null) return null; t += s; } return t; };
          const ald = jumlah(['ald_aktivitas', 'ald_napas', 'ald_sirkulasi', 'ald_kesadaran', 'ald_spo2']);
          const stw = jumlah(['stw_kesadaran', 'stw_napas', 'stw_motorik']);
          const brm = skor(val('bromage'));
          setCalc('aldrete_total', ald === null ? '' : ald);
          setCalc('steward_total', stw === null ? '' : stw);
          const s = val('skor_dipakai');
          let kr = '';
          if (s.startsWith('Aldrete') && ald !== null) kr = ald >= 9 ? `Memenuhi kriteria pindah (Aldrete ${ald} ≥ 9)` : `Belum memenuhi kriteria pindah (Aldrete ${ald} < 9)`;
          else if (s.startsWith('Bromage') && brm !== null) kr = brm <= 2 ? `Memenuhi kriteria pindah (Bromage ${brm} ≤ 2)` : `Belum memenuhi kriteria pindah (Bromage ${brm} = 3)`;
          else if (s.startsWith('Steward') && stw !== null) kr = stw >= 5 ? `Memenuhi kriteria pindah (Steward ${stw} ≥ 5)` : `Belum memenuhi kriteria pindah (Steward ${stw} < 5)`;
          const elK = setCalc('kriteria_pindah', kr);
          elK.classList.toggle('nilai-ok', kr.startsWith('Memenuhi'));
          elK.classList.toggle('nilai-buruk', kr.startsWith('Belum'));
        },
        syarat(u) {
          const kat = u.val('kategori'), teknik = u.val('teknik_final') || u.val('rencana_teknik');
          return {
            hamil: kat === 'Sectio caesarea (SC)' || (/^p/i.test(u.K.jk || '') && kat === 'Obstetri & ginekologi (non-SC)') || !!u.val('usia_kehamilan'),
            sc: kat === 'Sectio caesarea (SC)' || !!u.val('jam_lahir'),
            umum: !teknik || /^(Anestesi umum|Sedasi)/.test(teknik) || !!u.val('jalan_napas'),
            regional: !teknik || REGIONAL.test(teknik) || !!u.val('regional_obat'),
          };
        },
        /* skor pemulihan: tampilkan komponen skor yang dipilih */
        grup(u) {
          const sk = u.val('skor_dipakai');
          return sk.startsWith('Aldrete') ? 'aldrete' : sk.startsWith('Bromage') ? 'bromage' : sk.startsWith('Steward') ? 'steward' : '';
        },
        berubah(e, u) { if (e.target.matches('[data-f="teknik_final"],[data-f="rencana_teknik"]')) sarankanSkor(u); },
        isianAwal(t, u) {
          const { set, val, jamKini, K } = u;
          if (t === 'pra') { set('tanggal_pra', K.hari_ini); set('jam_pra', jamKini()); set('ht_target', '30'); }
          if (t === 'izin') { set('tanggal_izin', K.hari_ini); set('jam_izin', jamKini()); set('pemberi_info', val('dokter_anestesi')); set('teknik_disetujui', val('rencana_teknik')); }
          if (t === 'induksi') { set('jam_pra_induksi', jamKini()); set('teknik_final', val('teknik_disetujui') || val('rencana_teknik')); }
          if (t === 'intra') set('ht_target', '30');
          if (t === 'pasca') sarankanSkor(u);
        },
        lanjut: (t, rekam) => !(t === 'pra' && rekam.status === 'Ditunda'),
      });
    })();
  </script>
  <?php endif; ?>
</body>

</html>
