<?php
/**
 * RME Operasi per kunjungan: asesmen pra-bedah, persetujuan tindakan, persiapan & serah terima, Time Out,
 * laporan operasi, Sign Out & instruksi pasca bedah. Dapat dihubungkan ke rekam anestesi (module/admin/anestesi).
 * Formulir dari controller/visit/operasiSchema.php (tampilan bersama controller/visit/rmeTahapView.php + assets/js/rmeTahap.js);
 * disimpan per tahap lewat controller/visit/operasiController.php; cetak module/admin/print/formulir_operasi.php.
 */
$title = 'Rekam Operasi';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/rmeTahap.php';
require_once __DIR__ . '/../../controller/visit/operasiSchema.php';
require_once __DIR__ . '/../../controller/visit/rmeTahapView.php';
require_once __DIR__ . '/../../utility/jenisKlinik.php';
$jkUtama = klinikUtama($koneksi);
$no = trim((string) ($_GET['no'] ?? ''));
$rm = trim((string) ($_GET['rm'] ?? ''));
$rme = (string) ($_GET['rme'] ?? '');
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$skema = opSkema();
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <?= rtGaya('#dcfce7', '#166534') ?>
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
                    <span class="ic"><i class="ti ti-scissors"></i></span>
                    <div class="flex-grow-1">
                      <h5>Rekam Operasi</h5>
                      <small>Asesmen pra-bedah → persetujuan → persiapan &amp; serah terima → Time Out → laporan operasi → Sign Out &amp; instruksi. Satu rekam untuk setiap tindakan operasi (mis. SC, appendektomi).</small>
                    </div>
                    <a class="btn btn-outline-dark" target="_blank" rel="noopener" title="Formulir kosong (identitas pasien terisi) untuk diisi manual"
                      href="module/admin/print/formulir_operasi?<?= $h(http_build_query(['no' => $no, 'rm' => $rm, 'kosong' => 1])) ?>"><i class="ti ti-file me-1"></i>Formulir kosong</a>
                    <button type="button" class="btn btn-primary" id="rtBtnBaru" disabled><i class="ti ti-plus me-1"></i>Rekam baru</button>
                  </div>
                  <?= rtHalaman([
                     'skema' => $skema,
                     'urut' => OP_TAHAP_URUT,
                     'syarat' => ['O' => 'hamil', 'L' => 'sc', 'N' => 'lokal'],
                     'kolom' => ['Tanggal', 'Tindakan', 'Operator', 'Luka / Anestesi'],
                     'ekstra' => [
                        'pra' => '<div class="catatan-info mb-3" data-penanda></div>',
                        'persiapan' => '<div class="catatan-info mb-3" data-penanda></div>',
                        'timeout' => '<div class="catatan-info mb-3" id="opSignIn"></div>',
                     ],
                     'datalist' => ['dokter', 'tindakan'],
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
      const TEMPLAT = <?= json_encode(opTemplatUraian(), JSON_UNESCAPED_UNICODE) ?>;
      const ANESTESI_URL = 'module/admin/anestesi?' + new URLSearchParams({ no: NO, rm: RM, rme: RME });
      let ANESTESI = [];
      const anTerkait = u => ANESTESI.find(a => String(a.id) === u.val('id_anestesi')) || null;
      const tahapField = (u, k) => Object.keys(u.FIELDS).find(t => u.FIELDS[t][k]);

      /** Pilihan rekam anestesi; yang sudah dipakai rekam operasi lain dinonaktifkan. */
      function isiPilihanAnestesi(u) {
        const sel = u.form.querySelector('[data-pilih="id_anestesi"]'), kini = sel.value, idOp = u.REKAM ? +u.REKAM.id_operasi : 0;
        sel.length = 1;
        ANESTESI.forEach(a => {
          const o = new Option(a.label + (a.id_operasi && a.id_operasi !== idOp ? ' — sudah dipakai OP-' + a.id_operasi : ''), String(a.id));
          o.disabled = !!(a.id_operasi && a.id_operasi !== idOp);
          sel.add(o);
        });
        sel.value = kini;
      }
      /** Salin data rekam anestesi ke field yang masih kosong (hanya tahap yang belum terkunci). */
      function salinAnestesi(u, hanyaTahap) {
        const a = anTerkait(u);
        if (!a) return;
        const isi = Object.assign({}, a.salin, a.umum);
        Object.entries(isi).forEach(([k, v]) => {
          const t = tahapField(u, k);
          if (!t || (hanyaTahap && t !== hanyaTahap) || (t !== 'umum' && u.selesai(t))) return;
          const el = u.form.querySelector(`[data-f="${k}"]`);
          if (!el || el.value || v === '' || v === null) return;
          el.value = v;
          // tahap lain tidak ditandai berubah: isian awalnya tetap dijalankan saat tahap itu dibuka
          if (t === 'umum' || t === u.aktif) u.tandaiKotor(t);
        });
      }
      function renderSignIn(u) {
        const el = document.getElementById('opSignIn'), a = anTerkait(u);
        if (!u.val('id_anestesi')) {
          el.innerHTML = '<i class="ti ti-info-circle me-1"></i>Tidak ada rekam anestesi terhubung — isi <b>Sign In</b> di bagian N (anestesi lokal oleh operator). Bila memakai anestesi spinal / umum, hubungkan rekam anestesi di identitas tindakan.';
          return;
        }
        if (!a) { el.innerHTML = '<i class="ti ti-alert-triangle me-1 text-warning"></i>Rekam anestesi terkait tidak ditemukan.'; return; }
        const s = a.sign_in.selesai;
        el.innerHTML = s
          ? `<i class="ti ti-circle-check me-1 text-success"></i>Sign In selesai di rekam anestesi AN-${a.id}${a.sign_in.jam ? ' (jam ' + u.esc(a.sign_in.jam) + ')' : ''} — ${u.esc(s.oleh || '')}, ${u.esc(u.wkt(s.waktu))}. <a href="${u.esc(ANESTESI_URL)}" target="_blank" rel="noopener">lihat</a>`
          : `<i class="ti ti-alert-triangle me-1 text-warning"></i>Sign In di rekam anestesi AN-${a.id} <b>belum selesai</b> — Time Out tidak dapat ditandai selesai sebelum tahap Pra-Induksi &amp; Sign In selesai. <a href="${u.esc(ANESTESI_URL)}" target="_blank" rel="noopener">buka rekam anestesi</a>`;
      }
      function renderPenanda(u) {
        const url = 'module/admin/penanda_operasi?' + new URLSearchParams({ no: NO, rm: RM, rme: RME });
        const html = u.K.penanda_operasi > 0
          ? `<i class="ti ti-scissors me-1"></i>Penanda lokasi operasi: <b>${u.K.penanda_operasi} versi</b> tersimpan · <a href="${u.esc(url)}" target="_blank" rel="noopener">lihat</a>`
          : `<i class="ti ti-alert-triangle me-1 text-warning"></i>Belum ada penanda lokasi operasi untuk kunjungan ini · <a href="${u.esc(url)}" target="_blank" rel="noopener">buat penanda</a> (bila operasi memiliki sisi / lokasi)`;
        u.form.querySelectorAll('[data-penanda]').forEach(el => el.innerHTML = html);
      }

      RmeTahap({
        api: 'controller/visit/operasiController',
        cetak: 'module/admin/print/formulir_operasi',
        no: NO, rm: RM, pk: 'id_operasi', nama: 'Rekam operasi',
        tahap: <?= json_encode(OP_TAHAP_URUT) ?>,
        judulTahap: <?= json_encode(array_map(fn($t) => $skema[$t][0], array_combine(OP_TAHAP_URUT, OP_TAHAP_URUT)), JSON_UNESCAPED_UNICODE) ?>,
        fields: <?= json_encode(rtFieldJs(opFieldTahap()), JSON_UNESCAPED_UNICODE) ?>,
        wajibUmum: [['tanggal_tindakan', 'Tanggal tindakan'], ['kategori', 'Kategori operasi'], ['tindakan', 'Rencana tindakan'], ['diagnosis_pra', 'Diagnosis pra-bedah'], ['dokter_operator', 'Dokter operator']],
        datalist: { dokter: 'dl_dokter', tindakan: 'dl_tindakan' },
        ikonKosong: 'ti-scissors',
        ajakan: 'Klik <b>Rekam baru</b> untuk memulai asesmen pra-bedah.',
        kolom: (r, u) => {
          const an = r.id_anestesi ? `<a href="${u.esc(ANESTESI_URL)}" target="_blank" rel="noopener">AN-${+r.id_anestesi}</a>` : '<span class="text-muted">tanpa rekam anestesi</span>';
          return `<td class="text-nowrap fw-semibold">${u.esc(u.tglId(r.tanggal_tindakan))}</td>
            <td style="max-width:300px"><b>${u.esc(r.tindakan || '-')}</b><div class="small text-muted">${u.esc(r.kategori || '')}</div></td>
            <td>${u.esc(r.dokter_operator || '-')}</td>
            <td>${u.esc(r.klasifikasi_luka || '-')}<div class="small">${an}</div></td>`;
        },
        setelahMuat(res, u) {
          ANESTESI = res.anestesi || [];
          isiPilihanAnestesi(u);
          renderPenanda(u);
          renderSignIn(u);
        },
        setelahPilih(t, u) {
          isiPilihanAnestesi(u);
          renderSignIn(u);
        },
        hitung(u) {
          u.setCalc('lama_operasi', u.durasi(u.menit(u.val('jam_mulai_operasi'), u.val('jam_selesai_operasi'))));
          // sama dengan opHasilHitung() di server
          let ada = false;
          const beda = [];
          u.bacaField('hitung_alat').forEach(r => {
            if (r.awal === '' && r.akhir === '') return;
            ada = true;
            const harus = (parseInt(r.awal, 10) || 0) + (parseInt(r.tambahan, 10) || 0), akhir = r.akhir === '' ? null : parseInt(r.akhir, 10);
            if (akhir !== harus) beda.push((r.item || 'Item') + ' (' + harus + ' → ' + (akhir === null ? '?' : akhir) + ')');
          });
          const hasil = !ada ? '' : (beda.length ? 'Tidak sesuai: ' + beda.join(', ') : 'Sesuai');
          const el = u.setCalc('hasil_hitung', hasil);
          el.classList.toggle('nilai-ok', hasil === 'Sesuai');
          el.classList.toggle('nilai-buruk', hasil.startsWith('Tidak'));
        },
        syarat(u) {
          const kat = u.val('kategori');
          return {
            hamil: kat === 'Sectio caesarea (SC)' || (/^p/i.test(u.K.jk || '') && kat === 'Obstetri & ginekologi (non-SC)') || !!u.val('gpa'),
            sc: kat === 'Sectio caesarea (SC)' || !!u.val('jam_lahir'),
            lokal: !u.val('id_anestesi') || u.bacaField('sign_in_manual').length > 0,
          };
        },
        berubah(e, u) {
          if (e.target.matches('[data-f="id_anestesi"]')) { salinAnestesi(u); renderSignIn(u); }
        },
        isianAwal(t, u) {
          const { set, val, jamKini, K } = u;
          salinAnestesi(u, t);
          if (t === 'pra') { set('tanggal_pra', K.hari_ini); set('jam_pra', jamKini()); set('indikasi_operasi', val('diagnosis_pra')); }
          if (t === 'izin') { set('tanggal_izin', K.hari_ini); set('jam_izin', jamKini()); set('pemberi_info', val('dokter_operator')); }
          if (t === 'persiapan') { set('tanggal_serah', K.hari_ini); set('jam_serah', jamKini()); }
          if (t === 'timeout') set('jam_time_out', jamKini());
          if (t === 'laporan') { set('tindakan_dilakukan', val('tindakan')); set('diagnosis_pasca', val('diagnosis_pra')); }
          if (t === 'signout') {
            if (!u.bacaField('hitung_alat').some(r => Object.values(r).some(v => v !== ''))) u.isiField('hitung_alat', u.SEMUA.hitung_alat, [{ item: 'Kasa' }, { item: 'Jarum' }, { item: 'Instrumen' }]);
            set('jam_sign_out', jamKini());
          }
        },
        templat: {
          uraian: u => TEMPLAT[u.val('kategori') === 'Sectio caesarea (SC)' ? 'sc' : 'umum'],
        },
        lanjut: (t, rekam) => !(t === 'izin' && rekam.status === 'Batal'),
      });
    })();
  </script>
  <?php endif; ?>
</body>

</html>
