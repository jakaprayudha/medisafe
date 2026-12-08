<?php
/**
 * RME USG kunjungan (poli & rawat inap): obstetri (HPHT, CRL, biometri Hadlock -> usia kehamilan, TBJ, HPL, AFI),
 * ginekologi, abdomen, dan regio lain, dengan kesimpulan, saran dan maksimal 6 foto (opsional).
 * Field dari controller/visit/usgSchema.php (dirender dengan rtField controller/visit/rmeTahapView.php);
 * API controller/ranap/usgController.php; cetak module/admin/print/formulir_usg.php.
 */
$title = 'RME USG';
require '../../controller/view.php';
require_once __DIR__ . '/../../controller/visit/usgSchema.php';
require_once __DIR__ . '/../../controller/visit/rmeTahapView.php';
$no = trim((string) ($_GET['no'] ?? ''));
$rm = trim((string) ($_GET['rm'] ?? ''));
$rme = (string) ($_GET['rme'] ?? '');
$idc = (int) ($_SESSION['id_customer'] ?? 0);
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');

$st = $koneksi->prepare("SELECT 1 FROM pasien_visit WHERE visit_ID = ? AND id_customer = ? LIMIT 1");
$st->bind_param('si', $no, $idc);
$st->execute();
$ada = (bool) $st->get_result()->fetch_row();
$st->close();
$skema = usgSkema();
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <?= rtGaya('#e0f2fe', '#075985') ?>
  <style>
    .rt .periksa { border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 14px; overflow: hidden; }
    .rt .periksa.aktif { border-color: #0284c7; box-shadow: 0 0 0 1px #0284c7; }
    .rt .periksa-h { display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px; padding: 10px 14px; background: #f8fafc; border-bottom: 1px solid #eef2f6; color: #0f172a; }
    .rt .periksa-h .lbl { font-size: .7rem; text-transform: uppercase; letter-spacing: .03em; color: #475569; display: block; line-height: 1.1; }
    .rt .periksa-b { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1.2fr); gap: 16px; padding: 14px; }
    @media (max-width: 991.98px) { .rt .periksa-b { grid-template-columns: 1fr; } }
    .rt .foto6 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 6px; }
    .rt .foto6 .sl { aspect-ratio: 4 / 3; border-radius: 8px; background: #0f172a; overflow: hidden; position: relative; }
    .rt .foto6 .sl img { width: 100%; height: 100%; object-fit: contain; cursor: zoom-in; }
    .rt .foto6 .sl .no, .rt .slot .no { position: absolute; left: 6px; top: 6px; background: rgba(15, 23, 42, .75); color: #fff; font-size: .68rem; font-weight: 700; border-radius: 5px; padding: 1px 6px; }
    .rt .tanpa-foto { border: 1px dashed #cbd5e1; border-radius: 8px; padding: 18px; text-align: center; color: #64748b; font-size: .82rem; }
    .rt .ringkas .lbl { font-size: .72rem; font-weight: 700; text-transform: uppercase; color: #1e40af; letter-spacing: .03em; }
    .rt .ringkas .isi { color: #0f172a; white-space: pre-line; margin: 2px 0 8px; }
    .rt .ringkas .ukur { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 8px; }
    .rt .ringkas .ukur span { background: #f1f5f9; border-radius: 6px; padding: 2px 8px; font-size: .8rem; color: #0f172a; }
    .rt .kosong-semua { border: 1px dashed #cbd5e1; border-radius: 12px; padding: 28px; text-align: center; color: #334155; }
    .rt .kosong-semua i { font-size: 2.4rem; color: #64748b; display: block; margin-bottom: 6px; }
    .rt .tg-jenis { background: #e0f2fe; color: #075985; }
    .rt .slot { border: 2px dashed #cbd5e1; border-radius: 12px; aspect-ratio: 4 / 3; position: relative; display: flex; align-items: center; justify-content: center; text-align: center; color: #334155; cursor: pointer; overflow: hidden; background: #f8fafc; font-size: .82rem; }
    .rt .slot.over { border-color: #2563eb; background: #eff6ff; }
    .rt .slot.isi { border-style: solid; background: #0f172a; }
    .rt .slot img { width: 100%; height: 100%; object-fit: contain; }
    .rt .slot .x { position: absolute; top: 6px; right: 6px; }
    .rt .slot i { font-size: 1.6rem; color: #64748b; display: block; }
    .rt .slot.is-invalid { border-color: #dc2626; }
    #lihatModal .modal-content { background: #0f172a; }
    #lihatModal img { max-width: 100%; max-height: 80vh; object-fit: contain; display: block; margin: 0 auto; }
  </style>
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
          if (($_GET['menu'] ?? '') === 'persalinan') include 'menu_persalinan.php';
          elseif ($rme === 'a') include 'menu_rme.php';
          elseif ($rme === 'b') include 'menu_rmeb.php';
          elseif ($rme === 'c') include 'menu_rme_inap.php';
          ?>
          <div class="row">
            <div class="col-12"><?php require 'card-pasien.php'; ?></div>
            <div class="col-12">
              <div class="card w-100">
                <div class="card-body p-4 rt">
                  <div class="kepala">
                    <span class="ic"><i class="ti ti-heart-rate-monitor"></i></span>
                    <div class="flex-grow-1">
                      <h5>Ultrasonografi (USG) <span class="small text-muted fw-normal" id="usJumlah"></span></h5>
                      <small>Obstetri (usia kehamilan, TBJ & HPL otomatis), ginekologi, abdomen, dan regio lain — dengan kesimpulan, saran & hingga 6 foto.</small>
                    </div>
                    <?php if ($ada): ?>
                      <a class="btn btn-outline-dark" target="_blank" rel="noopener" href="module/admin/print/formulir_usg?<?= $h(http_build_query(['no' => $no, 'rm' => $rm])) ?>"><i class="ti ti-printer me-1"></i>Cetak semua</a>
                      <button type="button" class="btn btn-primary d-none" id="btnTambah"><i class="ti ti-plus me-1"></i>Pemeriksaan baru</button>
                    <?php endif; ?>
                  </div>
                  <?php if (!$ada): ?>
                    <div class="alert alert-danger mb-0"><i class="ti ti-alert-triangle me-1"></i>Kunjungan tidak ditemukan untuk faskes ini.</div>
                  <?php else: ?>
                    <div id="usBatal" class="alert alert-warning d-none"><i class="ti ti-ban me-1"></i>Kunjungan sudah dibatalkan — data hanya dapat dilihat.</div>

                    <!-- FORMULIR -->
                    <form id="usForm" class="d-none mb-4" novalidate>
                      <div class="d-flex align-items-center gap-2 mb-2">
                        <h6 class="fw-bold mb-0" id="usJudul">Pemeriksaan USG baru</h6>
                      </div>
                      <input type="hidden" id="id_usg">
                      <?php foreach ($skema as $kode => $bg): [$bJudul, $jenis, $fields] = $bg; $bKet = $bg[3] ?? ''; ?>
                        <section class="sec" data-bagian="<?= $kode ?>"<?= $jenis ? ' data-jenis="' . $jenis . '"' : '' ?>>
                          <div class="sec-h"><span class="huruf"><?= $kode ?></span><b><?= $h($bJudul) ?></b><?= $bKet ? '<small>' . $h($bKet) . '</small>' : '' ?>
                            <?php if ($kode === 'A'): ?><button type="button" class="btn btn-sm btn-outline-dark ms-auto" id="usNormal"><i class="ti ti-wand me-1"></i>Isi organ normal</button><?php endif; ?>
                          </div>
                          <div class="sec-b"><div class="row g-3">
                            <?php foreach ($fields as $key => $def) echo rtField($key, $def, $h); ?>
                          </div></div>
                        </section>
                      <?php endforeach; ?>

                      <section class="sec">
                        <div class="sec-h"><span class="huruf"><i class="ti ti-photo"></i></span><b>Foto USG</b><small>Opsional, maksimal 6 (JPG / PNG / WEBP, ≤ 5 MB). Klik kotak atau seret foto ke kotak.</small></div>
                        <div class="sec-b">
                          <div class="row g-2" id="usSlot">
                            <?php foreach (USG_SLOT as $i => $s): ?>
                              <div class="col-6 col-md-4 col-xl-2"><div class="slot" data-slot="<?= $s ?>" tabindex="0" role="button"></div></div>
                            <?php endforeach; ?>
                          </div>
                          <div class="text-danger small mt-1 d-none" id="usSlotErr"></div>
                          <input type="file" id="foto_path" class="d-none" accept="image/jpeg,image/png,image/webp">
                        </div>
                      </section>

                      <div class="bar-simpan">
                        <span class="info"><span class="text-danger">*</span> = wajib · ukuran biometri dalam milimeter</span>
                        <button type="button" class="btn btn-outline-dark" id="usTutup">Tutup</button>
                        <button type="submit" class="btn btn-primary" id="usSimpan"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
                      </div>
                    </form>

                    <div id="usDaftar"><div class="kosong-semua"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</div></div>
                    <datalist id="dl_dokter"></datalist>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <?php if ($ada): ?>
  <!-- MODAL LIHAT FOTO -->
  <div class="modal fade" id="lihatModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header border-0 pb-0">
          <span class="text-white fw-semibold" id="lihatJudul"></span>
          <a class="btn btn-sm btn-light ms-auto me-2" id="lihatAsli" target="_blank" rel="noopener"><i class="ti ti-external-link me-1"></i>Buka asli</a>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body"><img id="lihatImg" alt="Foto USG"></div>
      </div>
    </div>
  </div>
  <?php endif; ?>
  <?php require 'library.php'; ?>
  <?php if ($ada): ?>
  <script>
    (function() {
      'use strict';
      const NO = <?= json_encode($no) ?>, RM = <?= json_encode($rm) ?>;
      const API = 'controller/ranap/usgController.php?no=' + encodeURIComponent(NO);
      const SLOT = <?= json_encode(USG_SLOT) ?>;
      const JENIS = <?= json_encode(USG_JENIS, JSON_UNESCAPED_UNICODE) ?>;
      const FIELD = <?= json_encode(array_map(fn($d) => ['tipe' => $d['tipe']], usgField()), JSON_UNESCAPED_UNICODE) ?>;
      const LABEL = <?= json_encode(array_map(fn($d) => $d['label'], usgField()), JSON_UNESCAPED_UNICODE) ?>;
      const NORMAL = <?= json_encode(usgNormalAbdomen(), JSON_UNESCAPED_UNICODE) ?>;
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const toast = (title, icon = 'success') => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 2200 });
      const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'], BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      const tgl = s => { const m = /^(\d{4})-(\d{2})-(\d{2})/.exec(s || ''); if (!m) return '-'; const d = new Date(+m[1], m[2] - 1, +m[3]); return `${HARI[d.getDay()]}, ${+m[3]} ${BLN[m[2] - 1]} ${m[1]}`; };
      const urlFoto = p => /^uploads\/usg\/[^/]+$/.test(p || '') ? 'uploads/usg/' + encodeURIComponent(p.split('/').pop()) : '';
      const form = $id('usForm');
      let DATA = [], K = {}, AKTIF = null, kotor = false, menyimpan = false;

      /* ================= DAFTAR ================= */
      function muat() {
        return fetch(API, { cache: 'no-store' }).then(r => r.json()).then(res => {
          if (res.status !== 'success') throw new Error(res.message || 'Gagal memuat data USG.');
          DATA = res.data || [];
          K = res.kunjungan || {};
          $id('dl_dokter').innerHTML = ((res.saran || {}).dokter || []).map(v => `<option value="${esc(v)}">`).join('');
          render();
        }).catch(e => { $id('usDaftar').innerHTML = `<div class="kosong-semua text-danger"><i class="ti ti-alert-triangle"></i>${esc(e.message)}</div>`; });
      }
      // ringkasan ukuran penting per jenis untuk kartu daftar
      const UKUR = {
        obstetri: [['usia_kandungan', 'UK'], ['efw', 'TBJ', ' g'], ['djj', 'DJJ', ' x/mnt'], ['presentasi', ''], ['plasenta', 'Plasenta'], ['ketuban', '']],
        ginekologi: [['uterus_vol', 'Vol. uterus', ' mL'], ['endometrium', 'Endometrium', ' mm'], ['cairan_bebas', 'Cairan bebas']],
        abdomen: [['prostat_vol', 'Vol. prostat', ' mL'], ['asites', 'Asites']],
        lainnya: [['regio', 'Regio']],
      };
      function render() {
        $id('usBatal').classList.toggle('d-none', !K.batal);
        $id('btnTambah').classList.toggle('d-none', !!K.batal);
        $id('usJumlah').textContent = DATA.length ? `· ${DATA.length} pemeriksaan` : '';
        if (!DATA.length) {
          $id('usDaftar').innerHTML = `<div class="kosong-semua"><i class="ti ti-heart-rate-monitor"></i><b>Belum ada pemeriksaan USG</b>${K.batal ? '' : '<div class="small mt-1">Klik "Pemeriksaan baru" untuk mencatat hasil USG.</div>'}</div>`;
          return;
        }
        $id('usDaftar').innerHTML = DATA.map((r, i) => {
          const d = Object.assign({}, r.data, { usia_kandungan: r.usia_kandungan });
          const ukur = (UKUR[r.jenis] || []).filter(([k]) => d[k]).map(([k, l, u]) => `<span>${l ? esc(l) + ': ' : ''}<b>${esc(d[k])}${u || ''}</b></span>`).join('');
          const foto = SLOT.map((s, j) => [urlFoto(r[s]), j]).filter(x => x[0]);
          const cetak = 'module/admin/print/formulir_usg?' + new URLSearchParams({ no: NO, rm: RM, id: r.id_usg });
          return `<div class="periksa${AKTIF && +AKTIF.id_usg === +r.id_usg ? ' aktif' : ''}">
            <div class="periksa-h">
              <div class="btn-group btn-group-sm">
                ${K.batal ? '' : `<button type="button" class="btn btn-warning" data-ubah="${i}" title="Ubah"><i class="ti ti-pencil"></i></button>`}
                <a class="btn btn-outline-dark" href="${esc(cetak)}" target="_blank" rel="noopener" title="Cetak"><i class="ti ti-printer"></i></a>
                ${K.batal ? '' : `<button type="button" class="btn btn-danger" data-hapus="${i}" title="Hapus"><i class="ti ti-trash"></i></button>`}
              </div>
              <div><span class="lbl">Tanggal</span><b>${esc(tgl(r.tanggal_pemeriksaan))}</b></div>
              <div><span class="lbl">Jenis</span><span class="tag tg-jenis">${esc(JENIS[r.jenis] || r.jenis)}</span>${r.data.cara ? ' <small class="text-muted">' + esc(r.data.cara) + '</small>' : ''}</div>
              <div><span class="lbl">Dokter</span><b>${esc(r.dokter || '-')}</b></div>
            </div>
            <div class="periksa-b">
              ${foto.length ? `<div class="foto6">${foto.map(([u, j]) => `<div class="sl"><span class="no">${j + 1}</span><img src="${esc(u)}" alt="USG ${j + 1}" loading="lazy" data-lihat="${i}" data-slot="${SLOT[j]}"></div>`).join('')}</div>` : '<div class="tanpa-foto"><i class="ti ti-photo-off me-1"></i>Tanpa foto</div>'}
              <div class="ringkas">
                ${ukur ? `<div class="ukur">${ukur}</div>` : ''}
                <span class="lbl">Kesimpulan</span><div class="isi">${esc(r.interpretasi || '-')}</div>
                ${r.saran ? `<span class="lbl">Saran</span><div class="isi">${esc(r.saran)}</div>` : ''}
              </div>
            </div>
          </div>`;
        }).join('');
      }
      $id('usDaftar').addEventListener('click', async e => {
        const l = e.target.closest('[data-lihat]'), u = e.target.closest('[data-ubah]'), d = e.target.closest('[data-hapus]');
        if (l) {
          const r = DATA[l.dataset.lihat], url = urlFoto(r[l.dataset.slot]);
          $id('lihatImg').src = url;
          $id('lihatAsli').href = url;
          $id('lihatJudul').textContent = `${l.alt} · ${tgl(r.tanggal_pemeriksaan)}`;
          bootstrap.Modal.getOrCreateInstance($id('lihatModal')).show();
        }
        if (u && await konfirmasiBuang()) buka(DATA[u.dataset.ubah]);
        if (d) hapus(DATA[d.dataset.hapus]);
      });
      $id('usDaftar').addEventListener('error', e => { if (e.target.tagName === 'IMG') e.target.parentElement.outerHTML = '<div class="sl d-flex align-items-center justify-content-center text-white small"><i class="ti ti-photo-off me-1"></i>File hilang</div>'; }, true);

      /* ================= ISI / BACA FORM ================= */
      const el = k => form.querySelector(`[data-f="${k}"]`);
      function isiField(k, v) {
        const t = FIELD[k].tipe;
        if (t === 'radio') form.querySelectorAll(`[name="r_${k}"]`).forEach(r => r.checked = r.value === v);
        else if (t === 'calc') { const c = form.querySelector(`[data-calc="${k}"]`); if (c) c.value = v ?? ''; }
        else el(k).value = v ?? '';
      }
      function bacaField(k) {
        const t = FIELD[k].tipe;
        if (t === 'radio') return (form.querySelector(`[name="r_${k}"]:checked`) || {}).value || '';
        return el(k).value.trim();
      }
      const bacaSemua = () => Object.fromEntries(Object.keys(FIELD).filter(k => FIELD[k].tipe !== 'calc').map(k => [k, bacaField(k)]));
      const val = k => (FIELD[k] && FIELD[k].tipe !== 'calc') ? bacaField(k) : '';
      const num = k => { const v = parseFloat(String(val(k)).replace(',', '.')); return isFinite(v) && v > 0 ? v : null; };
      const kodeJenis = () => Object.keys(JENIS).find(k => JENIS[k] === val('jenis')) || '';

      /* ================= HITUNG (sama dengan usgHitung() di server) ================= */
      const hariKe = s => { const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s || ''); return m ? Date.UTC(+m[1], m[2] - 1, +m[3]) / 864e5 : null; };
      const dariHari = h => { const d = new Date(h * 864e5); return String(d.getUTCDate()).padStart(2, '0') + '-' + String(d.getUTCMonth() + 1).padStart(2, '0') + '-' + d.getUTCFullYear(); };
      const mgHari = h => Math.floor(h / 7) + ' minggu ' + (h % 7) + ' hari';
      function ukBiometri() {
        const crl = num('crl');
        if (crl !== null && crl >= 2 && crl <= 85) return [Math.round(8.052 * Math.sqrt(crl) + 23.73), 'CRL'];
        const [bpd, hc, ac, fl] = ['bpd', 'hc', 'ac', 'fl'].map(k => { const v = num(k); return v === null ? null : v / 10; });
        if (bpd && hc && ac && fl) return [Math.round((10.85 + 0.06 * hc * fl + 0.67 * bpd + 0.168 * ac) * 7), 'Hadlock BPD-HC-AC-FL'];
        const est = {};
        if (bpd) est.BPD = 9.54 + 1.482 * bpd + 0.1676 * bpd ** 2;
        if (hc) est.HC = 8.96 + 0.540 * hc + 0.0003 * hc ** 3;
        if (ac) est.AC = 8.14 + 0.753 * ac + 0.0036 * ac ** 2;
        if (fl) est.FL = 10.35 + 2.460 * fl + 0.170 * fl ** 2;
        const v = Object.values(est);
        return v.length ? [Math.round(v.reduce((a, b) => a + b, 0) / v.length * 7), 'Hadlock ' + Object.keys(est).join('-')] : null;
      }
      function efw() {
        const [bpd, hc, ac, fl] = ['bpd', 'hc', 'ac', 'fl'].map(k => { const v = num(k); return v === null ? null : v / 10; });
        if (!ac || !fl) return '';
        let lg;
        if (bpd && hc) lg = 1.3596 - 0.00386 * ac * fl + 0.0064 * hc + 0.00061 * bpd * ac + 0.0424 * ac + 0.174 * fl;
        else if (hc) lg = 1.326 - 0.00326 * ac * fl + 0.0107 * hc + 0.0438 * ac + 0.158 * fl;
        else lg = 1.304 + 0.05281 * ac + 0.1938 * fl - 0.004 * ac * fl;
        return String(Math.round(10 ** lg));
      }
      function hitung() {
        const t = hariKe(val('tanggal_pemeriksaan')), hp = hariKe(val('hpht'));
        let ukH = '', hplH = '', ukU = '', hplU = '';
        if (t !== null && hp !== null) { const h = t - hp; if (h >= 0 && h <= 310) ukH = mgHari(h); hplH = dariHari(hp + 280); }
        const uk = ukBiometri();
        if (uk) { ukU = mgHari(uk[0]) + ' (' + uk[1] + ')'; if (t !== null) hplU = dariHari(t + 280 - uk[0]); }
        isiField('uk_hpht', ukH); isiField('hpl_hpht', hplH); isiField('uk_usg', ukU); isiField('hpl_usg', hplU); isiField('efw', efw());
        const afi = ['afi_1', 'afi_2', 'afi_3', 'afi_4'].map(k => { const v = parseFloat(val(k)); return isFinite(v) ? v : null; });
        const total = afi.includes(null) ? null : Math.round(afi.reduce((a, b) => a + b, 0) * 10) / 10;
        isiField('afi', total === null ? '' : total);
        const sdp = parseFloat(val('sdp'));
        let kt = '';
        if (total !== null) kt = total < 5 ? 'Oligohidramnion (AFI < 5 cm)' : total >= 25 ? 'Polihidramnion (AFI ≥ 25 cm)' : 'Cukup (AFI normal)';
        else if (isFinite(sdp)) kt = sdp < 2 ? 'Oligohidramnion (SDP < 2 cm)' : sdp > 8 ? 'Polihidramnion (SDP > 8 cm)' : 'Cukup (SDP normal)';
        isiField('ketuban', kt);
        const kEl = form.querySelector('[data-calc="ketuban"]');
        kEl.classList.toggle('nilai-ok', kt.startsWith('Cukup'));
        kEl.classList.toggle('nilai-buruk', /^(Oligo|Poli)/.test(kt));
        const vol = p => { const x = ['_p', '_l', '_t'].map(s => num(p + s)); return x.includes(null) ? '' : String(Math.round(0.523 * x[0] * x[1] * x[2] / 100) / 10); };
        isiField('uterus_vol', vol('uterus'));
        isiField('prostat_vol', vol('prostat'));
      }
      function aturJenis() {
        const j = kodeJenis();
        form.querySelectorAll('[data-jenis]').forEach(s => s.classList.toggle('d-none', s.dataset.jenis !== j));
      }
      // jenis obstetri / ginekologi tidak ditawarkan untuk pasien laki-laki
      function aturOpsiJenis() {
        const lk = /^l/i.test(K.jk || '');
        [...el('jenis').options].forEach(o => { if (o.value === JENIS.obstetri || o.value === JENIS.ginekologi) o.disabled = lk; });
      }
      form.addEventListener('input', e => { kotor = true; if (e.target.classList.contains('is-invalid')) e.target.classList.remove('is-invalid'); hitung(); });
      form.addEventListener('change', e => { kotor = true; if (e.target === el('jenis')) aturJenis(); hitung(); });
      $id('usNormal').addEventListener('click', () => {
        let n = 0;
        Object.entries(NORMAL).forEach(([k, v]) => { if (!bacaField(k)) { isiField(k, v); n++; } });
        kotor = true;
        toast(n ? `${n} organ diisi deskripsi normal — sesuaikan bila ada kelainan.` : 'Semua organ sudah terisi.', n ? 'success' : 'info');
      });

      /* ================= FOTO ================= */
      let FOTO = {}, target = null;   // FOTO[slot] = {url (lama)} | {file, url (blob)} | null
      function renderSlot() {
        SLOT.forEach((s, j) => {
          const box = document.querySelector(`#usSlot [data-slot="${s}"]`), f = FOTO[s];
          box.classList.toggle('isi', !!f);
          box.innerHTML = f
            ? `<span class="no">${j + 1}${f.file ? ' · baru' : ''}</span><img src="${esc(f.url)}" alt="USG ${j + 1}"><button type="button" class="btn btn-sm btn-danger x" data-buang="${s}" title="Buang foto"><i class="ti ti-x"></i></button>`
            : `<div><i class="ti ti-photo-plus"></i>Foto ${j + 1}<div class="small">Klik / seret</div></div>`;
        });
      }
      const lepasBlob = () => Object.values(FOTO).forEach(f => f && f.file && URL.revokeObjectURL(f.url));
      // foto besar (> 2 MB) diperkecil ke sisi 2000 px JPEG agar di bawah batas 5 MB server
      function siapkan(file) {
        return new Promise(resolve => {
          if (file.size <= 2 * 1024 * 1024) return resolve(file);
          const img = new Image(), url = URL.createObjectURL(file);
          img.onload = () => {
            URL.revokeObjectURL(url);
            const s = Math.min(1, 2000 / Math.max(img.naturalWidth, img.naturalHeight)), c = document.createElement('canvas');
            c.width = Math.round(img.naturalWidth * s);
            c.height = Math.round(img.naturalHeight * s);
            const k = c.getContext('2d');
            k.fillStyle = '#000';
            k.fillRect(0, 0, c.width, c.height);
            k.drawImage(img, 0, 0, c.width, c.height);
            c.toBlob(b => resolve(b && b.size < file.size ? new File([b], 'usg.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', 0.9);
          };
          img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
          img.src = url;
        });
      }
      async function pasang(slot, file) {
        if (!file) return;
        if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return Swal.fire('Format tidak didukung', 'Gunakan foto JPG, PNG, atau WEBP.', 'warning');
        const f = await siapkan(file);
        if (f.size > 5 * 1024 * 1024) return Swal.fire('File terlalu besar', 'Ukuran foto maksimal 5 MB.', 'warning');
        // slot terisi -> pakai slot kosong pertama
        if (FOTO[slot]) slot = SLOT.find(s => !FOTO[s]) || slot;
        if (FOTO[slot] && FOTO[slot].file) URL.revokeObjectURL(FOTO[slot].url);
        FOTO[slot] = { file: f, url: URL.createObjectURL(f) };
        kotor = true;
        $id('usSlotErr').classList.add('d-none');
        renderSlot();
      }
      const slotBox = $id('usSlot');
      slotBox.addEventListener('click', e => {
        const b = e.target.closest('[data-buang]');
        if (b) { e.stopPropagation(); const s = b.dataset.buang; if (FOTO[s] && FOTO[s].file) URL.revokeObjectURL(FOTO[s].url); FOTO[s] = null; kotor = true; renderSlot(); return; }
        const sl = e.target.closest('[data-slot]');
        if (sl) { target = sl.dataset.slot; $id('foto_path').click(); }
      });
      slotBox.addEventListener('keydown', e => { const sl = e.target.closest('.slot'); if (sl && (e.key === 'Enter' || e.key === ' ')) { e.preventDefault(); target = sl.dataset.slot; $id('foto_path').click(); } });
      $id('foto_path').addEventListener('change', function() { const f = this.files[0]; this.value = ''; if (target) pasang(target, f); });
      ['dragenter', 'dragover'].forEach(ev => slotBox.addEventListener(ev, e => { const z = e.target.closest('.slot'); if (z) { e.preventDefault(); z.classList.add('over'); } }));
      ['dragleave', 'drop'].forEach(ev => slotBox.addEventListener(ev, e => { const z = e.target.closest('.slot'); if (z) { e.preventDefault(); z.classList.remove('over'); } }));
      slotBox.addEventListener('drop', e => { const z = e.target.closest('.slot'); if (z && e.dataTransfer.files[0]) pasang(z.dataset.slot, e.dataTransfer.files[0]); });

      /* ================= BUKA / SIMPAN ================= */
      function bersih() {
        form.querySelectorAll('.is-invalid').forEach(i => i.classList.remove('is-invalid'));
        form.querySelectorAll('.invalid-feedback').forEach(i => i.textContent = '');
        $id('usSlotErr').classList.add('d-none');
      }
      async function konfirmasiBuang() {
        if (!kotor || form.classList.contains('d-none')) return true;
        const r = await Swal.fire({ icon: 'question', title: 'Buang perubahan yang belum disimpan?', showCancelButton: true, confirmButtonText: 'Buang', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', cancelButtonColor: '#475569', reverseButtons: true });
        return r.isConfirmed;
      }
      function buka(r) {
        bersih();
        lepasBlob();
        FOTO = {};
        AKTIF = r;
        $id('id_usg').value = r ? r.id_usg : '';
        const d = r ? Object.assign({}, r.data, {
          tanggal_pemeriksaan: r.tanggal_pemeriksaan, dokter: r.dokter, kesimpulan: r.interpretasi, saran: r.saran || '',
          jenis: JENIS[r.jenis] || JENIS.obstetri,
        }) : { tanggal_pemeriksaan: K.hari_ini, dokter: K.dokter, jenis: /^l/i.test(K.jk || '') ? JENIS.abdomen : JENIS.obstetri };
        // rekam lama: usia kandungan teks bebas -> isian manual
        if (r && !Object.keys(r.data).length && r.usia_kandungan) d.uk_manual = r.usia_kandungan;
        Object.keys(FIELD).forEach(k => { if (FIELD[k].tipe !== 'calc') isiField(k, d[k]); });
        el('tanggal_pemeriksaan').max = K.hari_ini || '';
        if (r) SLOT.forEach(s => { const u = urlFoto(r[s]); FOTO[s] = u ? { url: u } : null; });
        renderSlot();
        aturOpsiJenis();
        aturJenis();
        hitung();
        $id('usJudul').textContent = r ? 'Ubah pemeriksaan USG · ' + tgl(r.tanggal_pemeriksaan) : 'Pemeriksaan USG baru';
        form.classList.remove('d-none');
        kotor = false;
        render();
        form.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
      function tutup() { form.classList.add('d-none'); lepasBlob(); FOTO = {}; AKTIF = null; kotor = false; render(); }
      $id('btnTambah').addEventListener('click', async () => { if (await konfirmasiBuang()) buka(null); });
      $id('usTutup').addEventListener('click', async () => { if (await konfirmasiBuang()) tutup(); });

      function tandai(field, pesan) {
        if (SLOT.includes(field)) {
          document.querySelector(`#usSlot [data-slot="${field}"]`).classList.add('is-invalid');
          $id('usSlotErr').textContent = pesan;
          $id('usSlotErr').classList.remove('d-none');
          return true;
        }
        const i = $id('f_' + field) || el(field);
        if (!i) return false;
        const sec = i.closest('[data-jenis]');
        if (sec && sec.classList.contains('d-none')) sec.classList.remove('d-none');
        i.classList.add('is-invalid');
        const fb = (i.closest('[class*="col-"]') || i.parentElement).querySelector('.invalid-feedback');
        if (fb) fb.textContent = pesan;
        i.scrollIntoView({ behavior: 'smooth', block: 'center' });
        if (i.focus) i.focus({ preventScroll: true });
        return true;
      }
      form.addEventListener('submit', async e => {
        e.preventDefault();
        if (menyimpan) return;
        bersih();
        const isian = bacaSemua();
        if (!isian.tanggal_pemeriksaan) return tandai('tanggal_pemeriksaan', 'Tanggal wajib diisi.');
        if (K.hari_ini && isian.tanggal_pemeriksaan > K.hari_ini) return tandai('tanggal_pemeriksaan', 'Tanggal tidak boleh di masa depan.');
        if (!isian.jenis) return tandai('jenis', 'Pilih jenis USG.');
        if (!isian.dokter) return tandai('dokter', 'Dokter pemeriksa wajib diisi.');
        if (!isian.kesimpulan) return tandai('kesimpulan', 'Kesimpulan wajib diisi.');
        const fd = new FormData();
        const id = $id('id_usg').value;
        if (id) fd.append('id_usg', id);
        fd.append('isian', JSON.stringify(isian));
        SLOT.forEach(s => {
          if (FOTO[s] && FOTO[s].file) fd.append(s, FOTO[s].file, FOTO[s].file.name || s + '.jpg');
          else if (!FOTO[s] && id) fd.append('hapus_' + s, '1');
        });
        menyimpan = true;
        const btn = $id('usSimpan');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…';
        try {
          const r = await fetch(API, { method: 'POST', body: fd });
          const res = await r.json().catch(() => ({ status: 'error', message: 'Respon server tidak valid.' }));
          if (res.status !== 'success') {
            if (!(res.field && tandai(res.field, res.message))) Swal.fire('Gagal', res.message || 'Gagal menyimpan.', 'error');
            return;
          }
          toast(res.message || 'Tersimpan.');
          kotor = false;
          await muat();
          const baru = DATA.find(x => +x.id_usg === +res.id);
          if (baru) buka(baru);
        } catch (err) {
          Swal.fire('Gagal', 'Tidak dapat terhubung ke server.', 'error');
        } finally {
          menyimpan = false;
          btn.disabled = false;
          btn.innerHTML = '<i class="ti ti-device-floppy me-1"></i>Simpan';
        }
      });

      function hapus(r) {
        Swal.fire({
          icon: 'warning', title: 'Hapus pemeriksaan USG?', html: `${esc(tgl(r.tanggal_pemeriksaan))} · ${esc(JENIS[r.jenis] || '')}<br>Semua foto pemeriksaan ini ikut dihapus.`,
          showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', cancelButtonColor: '#475569', reverseButtons: true
        }).then(x => {
          if (!x.isConfirmed) return;
          fetch(API + '&id=' + encodeURIComponent(r.id_usg), { method: 'DELETE' }).then(q => q.json()).then(res => {
            if (res.status !== 'success') throw new Error(res.message || 'Gagal menghapus.');
            toast(res.message || 'Dihapus.');
            if (AKTIF && +AKTIF.id_usg === +r.id_usg) tutup();
          }).catch(err => Swal.fire('Gagal', err.message, 'error')).finally(muat);
        });
      }
      window.addEventListener('beforeunload', e => { if (kotor && !form.classList.contains('d-none')) { e.preventDefault(); e.returnValue = ''; } });

      muat();
    })();
  </script>
  <?php endif; ?>
</body>

</html>
