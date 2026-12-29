<?php
/**
 * RME Hewan — produk Klinik Hewan (setting_clinic.lini_produk = 'hewan'). API: controller/visit/rmeHewanController.php,
 * logika: utility/hewan.php, cetak: print/formulir_rme_hewan.
 * Signalement hewan & pemilik, pemeriksaan per kunjungan, kalkulator dosis per kg, vaksinasi, penitipan / rawat inap, riwayat & tren berat.
 */
$title = 'RME Hewan';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$no = trim((string) ($_GET['no'] ?? ''));
$rme = (string) ($_GET['rme'] ?? 'a');
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$aktif = klinikHewan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .rh .kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px; }
    .rh .kepala .ic { width: 42px; height: 42px; border-radius: 12px; background: #dcfce7; color: #166534; display: inline-flex; align-items: center; justify-content: center; font-size: 1.3rem; }
    .rh .kepala h5 { margin: 0; font-weight: 700; color: #0f172a; }
    .rh .panel { border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; background: #fff; }
    .rh .panel h6 { font-weight: 700; color: #0f172a; }
    .rh .sig { display: flex; flex-wrap: wrap; gap: 14px; align-items: center; border: 1px solid #bbf7d0; background: #f0fdf4; border-radius: 14px; padding: 12px 16px; margin-bottom: 14px; }
    .rh .sig .av { width: 52px; height: 52px; border-radius: 50%; background: #16a34a; color: #fff; display: inline-flex; align-items: center; justify-content: center; font-size: 1.6rem; flex: none; }
    .rh .sig .nm { font-size: 1.15rem; font-weight: 700; color: #0f172a; }
    .rh .sig .it { font-size: .8rem; color: #334155; }
    .rh .sig .it b { color: #0f172a; }
    .rh .sig .sep { width: 1px; align-self: stretch; background: #bbf7d0; }
    .rh .vital label { font-size: .75rem; margin-bottom: 2px; }
    .rh .vital .nrm { font-size: .68rem; color: #64748b; }
    .rh .vital .luar { color: #dc2626; font-weight: 600; }
    .rh .vital input.luar { border-color: #f87171; background: #fef2f2; color: inherit; }
    .rh .vk { display: flex; gap: 8px; align-items: flex-start; border-bottom: 1px dashed #e2e8f0; padding: 6px 0; font-size: .82rem; }
    .rh .vk:last-child { border-bottom: 0; }
    .rh .jt { font-size: .68rem; border-radius: 6px; padding: 1px 6px; font-weight: 700; }
    .rh .jt-lewat { background: #fee2e2; color: #991b1b; } .rh .jt-dekat { background: #fef3c7; color: #92400e; } .rh .jt-nanti { background: #e0f2fe; color: #075985; }
    .rh .inap { border: 1px solid #86efac; background: #f0fdf4; border-radius: 12px; padding: 10px 12px; }
    .rh .rw { border-left: 3px solid #86efac; padding: 4px 10px; margin-bottom: 10px; font-size: .82rem; }
    .rh .kosong { text-align: center; padding: 14px 10px; color: #64748b; font-size: .85rem; }
    .rh .hasil { background: #f8fafc; border-radius: 10px; padding: 8px 10px; font-size: .85rem; }
    .rh .cepat .btn { padding: 1px 7px; font-size: .72rem; }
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
          if ($rme === 'a') include 'menu_rme.php';
          elseif ($rme === 'b') include 'menu_rmeb.php';
          ?>
          <div class="card w-100"><div class="card-body p-4 rh">
          <?php if (!$aktif): ?>
            <div class="alert alert-warning mb-0"><i class="ti ti-lock me-1"></i><?= $h(LP_PESAN_HEWAN) ?></div>
          <?php else: ?>
            <div class="kepala">
              <span class="ic"><i class="ti ti-paw"></i></span>
              <div class="flex-grow-1">
                <h5>RME Hewan</h5>
                <small class="text-muted">Pemeriksaan hewan kunjungan ini, vaksinasi, penitipan / rawat inap, dan riwayat.</small>
              </div>
              <a class="btn btn-outline-dark" target="_blank" rel="noopener" href="module/admin/print/formulir_rme_hewan?<?= $h(http_build_query(['no' => $no])) ?>"><i class="ti ti-printer me-1"></i>Cetak</a>
            </div>
            <div id="sig"><div class="kosong">Memuat…</div></div>
            <div class="alert alert-danger d-none" id="rhBatal">Kunjungan ini dibatalkan; RME Hewan hanya bisa dilihat.</div>
            <div class="row g-3">
              <div class="col-lg-7">
                <div class="panel">
                  <h6 class="mb-2">Pemeriksaan</h6>
                  <form id="fP" class="row g-2" autocomplete="off">
                    <div class="col-12"><div class="row g-2 vital" id="vital"></div></div>
                    <div class="col-md-6"><label class="form-label small mb-1" for="pMk">Mukosa</label><select class="form-select form-select-sm" name="mukosa" id="pMk"></select></div>
                    <div class="col-md-6"><label class="form-label small mb-1" for="pHd">Hidrasi</label><select class="form-select form-select-sm" name="hidrasi" id="pHd"></select></div>
                    <div class="col-12"><label class="form-label small mb-1" for="pAn">Anamnesis (keluhan pemilik)</label><textarea class="form-control form-control-sm" name="anamnesis" id="pAn" rows="2" maxlength="2000" placeholder="mis. Tidak mau makan 2 hari, muntah 3x"></textarea></div>
                    <div class="col-12"><label class="form-label small mb-1" for="pPf">Pemeriksaan fisik</label><textarea class="form-control form-control-sm" name="pemeriksaan" id="pPf" rows="2" maxlength="2000" placeholder="Kulit & bulu, mata, telinga, mulut, limfonodus, abdomen, ..."></textarea></div>
                    <div class="col-md-6"><label class="form-label small mb-1" for="pDx">Diagnosis</label><textarea class="form-control form-control-sm" name="diagnosis" id="pDx" rows="2" maxlength="500"></textarea></div>
                    <div class="col-md-6"><label class="form-label small mb-1" for="pDd">Diagnosis banding</label><textarea class="form-control form-control-sm" name="diagnosis_banding" id="pDd" rows="2" maxlength="500"></textarea></div>
                    <div class="col-12"><label class="form-label small mb-1" for="pTi">Tindakan</label><textarea class="form-control form-control-sm" name="tindakan" id="pTi" rows="2" maxlength="1000" placeholder="mis. Infus SC 100 ml, injeksi antiemetik"></textarea></div>
                    <div class="col-12"><label class="form-label small mb-1" for="pTe">Terapi / resep</label><textarea class="form-control form-control-sm" name="terapi" id="pTe" rows="3" maxlength="1000"></textarea></div>
                    <div class="col-md-4"><label class="form-label small mb-1" for="pPg">Prognosis</label><select class="form-select form-select-sm" name="prognosis" id="pPg"></select></div>
                    <div class="col-md-4"><label class="form-label small mb-1" for="pDr">Dokter hewan</label><input class="form-control form-control-sm" name="dokter" id="pDr" list="dDr" maxlength="100"></div>
                    <div class="col-md-4"><label class="form-label small mb-1" for="pKo">Kontrol berikutnya</label><input type="date" class="form-control form-control-sm" name="kontrol" id="pKo"></div>
                    <div class="col-12"><label class="form-label small mb-1" for="pSa">Saran untuk pemilik</label><textarea class="form-control form-control-sm" name="saran" id="pSa" rows="2" maxlength="1000" placeholder="mis. Pakan basah sedikit tapi sering, batasi aktivitas"></textarea></div>
                    <div class="col-12 text-end"><button class="btn btn-sm btn-primary" id="bSimpan"><i class="ti ti-device-floppy"></i> Simpan pemeriksaan</button></div>
                  </form>
                  <datalist id="dDr"></datalist>
                </div>
              </div>
              <div class="col-lg-5">
                <div class="panel mb-3">
                  <h6 class="mb-2"><i class="ti ti-calculator me-1"></i>Kalkulator dosis</h6>
                  <div class="row g-2" id="kal">
                    <div class="col-12"><input class="form-control form-control-sm" id="kObat" placeholder="Nama obat (mis. Amoxicillin)" maxlength="60" aria-label="Nama obat"></div>
                    <div class="col-4"><label class="form-label small mb-1" for="kBb">Berat (kg)</label><input type="number" class="form-control form-control-sm" id="kBb" min="0" step="0.01"></div>
                    <div class="col-4"><label class="form-label small mb-1" for="kDs">Dosis (mg/kg)</label><input type="number" class="form-control form-control-sm" id="kDs" min="0" step="0.01"></div>
                    <div class="col-4"><label class="form-label small mb-1" for="kKs">Sediaan</label><input type="number" class="form-control form-control-sm" id="kKs" min="0" step="0.01" placeholder="mg"></div>
                    <div class="col-6"><select class="form-select form-select-sm" id="kSt" aria-label="Satuan sediaan"><option value="ml">mg per ml (cair / injeksi)</option><option value="tablet">mg per tablet</option></select></div>
                    <div class="col-6"><input class="form-control form-control-sm" id="kFr" placeholder="Frekuensi (mis. 2x sehari 5 hari)" maxlength="60" aria-label="Frekuensi"></div>
                    <div class="col-12"><div class="hasil" id="kHasil">Isi berat, dosis, dan kekuatan sediaan.</div></div>
                    <div class="col-12 text-end"><button type="button" class="btn btn-sm btn-outline-primary" id="kTambah" disabled><i class="ti ti-arrow-bar-to-left"></i> Tambahkan ke terapi</button></div>
                  </div>
                </div>
                <div class="panel mb-3">
                  <h6 class="mb-2"><i class="ti ti-vaccine me-1"></i>Vaksinasi</h6>
                  <form class="row g-2 mb-2" id="fV" autocomplete="off">
                    <div class="col-7"><input class="form-control form-control-sm" name="vaksin" list="dVk" maxlength="100" placeholder="Nama vaksin" required aria-label="Nama vaksin"></div>
                    <div class="col-5"><input class="form-control form-control-sm" name="batch" maxlength="50" placeholder="No. batch" aria-label="Nomor batch"></div>
                    <div class="col-7"><label class="form-label small mb-1" for="vNext">Jadwal berikutnya</label><input type="date" class="form-control form-control-sm" name="berikutnya" id="vNext">
                      <div class="cepat mt-1"><button type="button" class="btn btn-light" data-tambah="21">+3 mgg</button> <button type="button" class="btn btn-light" data-tambah="28">+4 mgg</button> <button type="button" class="btn btn-light" data-tambah="365">+1 th</button></div></div>
                    <div class="col-5 d-flex align-items-end"><button class="btn btn-sm btn-success w-100" id="bVk"><i class="ti ti-plus"></i> Catat</button></div>
                  </form>
                  <datalist id="dVk"></datalist>
                  <div id="vList"></div>
                </div>
                <div class="panel mb-3">
                  <h6 class="mb-2"><i class="ti ti-home-heart me-1"></i>Penitipan / rawat inap</h6>
                  <div id="iBox"></div>
                </div>
                <div class="panel">
                  <h6 class="mb-2">Riwayat pemeriksaan</h6>
                  <div id="tren"></div>
                  <div id="rList"><div class="kosong">Memuat…</div></div>
                </div>
              </div>
            </div>
          <?php endif; ?>
          </div></div>
        </div>
      </div>
    </div>
  </div>

  <?php require 'library.php'; ?>
  <?php if ($aktif): ?>
  <script>
    (function() {
      'use strict';
      const VISIT = <?= json_encode($no) ?>;
      const API = 'controller/visit/rmeHewanController';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + (+n || 0).toLocaleString('id-ID');
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
      const hariIni = () => new Date(Date.now() - new Date().getTimezoneOffset() * 60000).toISOString().slice(0, 10);
      const tambahHari = (s, n) => { const d = new Date(s + 'T00:00:00'); d.setDate(d.getDate() + n); return new Date(d - d.getTimezoneOffset() * 60000).toISOString().slice(0, 10); };
      const toast = (t, icon = 'success') => Swal.fire({ toast: true, position: 'top-end', icon, title: t, showConfirmButton: false, timer: 2200 });
      const angka = v => v === null || v === undefined || v === '' ? '' : String(v);
      let D = null, sibuk = false;

      async function post(data) {
        const r = await fetch(API, { method: 'POST', body: data instanceof URLSearchParams ? data : new URLSearchParams(Object.assign({ no: VISIT }, data)), credentials: 'same-origin' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Terjadi kesalahan.');
        return j;
      }

      /* ---------- signalement ---------- */
      function renderSig() {
        const h = D.hewan;
        if (!h) {
          $id('sig').innerHTML = `<div class="alert alert-warning">Pasien ini belum punya data hewan (spesies, pemilik). Lengkapi lewat <a href="module/admin/hw_pasien">Klinik Hewan &gt; Pemilik &amp; Hewan</a> agar vaksinasi dan penitipan bisa dicatat.</div>`;
          return;
        }
        const it = (l, v) => v ? `<div class="it">${l} <b>${esc(v)}</b></div>` : '';
        $id('sig').innerHTML = `<div class="sig">
          <span class="av"><i class="ti ti-paw"></i></span>
          <div><div class="nm">${esc(h.nama)} ${h.status === 'meninggal' ? '<span class="badge bg-dark">meninggal</span>' : ''}</div><div class="it">RM <b>${esc(h.nomor_rm)}</b>${h.microchip ? ' · chip ' + esc(h.microchip) : ''}</div></div>
          <span class="sep"></span>
          <div>${it('', [h.spesies, h.ras].filter(Boolean).join(' · '))}${it('', [h.patient_gender === 'Laki-laki' ? 'Jantan' : 'Betina', h.steril === null ? '' : (+h.steril ? 'steril' : 'belum steril')].filter(Boolean).join(', '))}</div>
          <div>${it('Umur', h.umur)}${it('Warna', h.warna)}</div>
          <span class="sep"></span>
          <div>${it('Pemilik', h.pemilik)}${it('Telp', h.pemilik_telepon)}</div>
          ${h.alergi ? `<div class="ms-auto"><span class="badge bg-danger fs-6"><i class="ti ti-alert-triangle"></i> Alergi: ${esc(h.alergi)}</span></div>` : ''}
          ${h.tanda_khusus ? `<div class="w-100 it text-muted">Tanda khusus: ${esc(h.tanda_khusus)}</div>` : ''}</div>`;
      }

      /* ---------- pemeriksaan ---------- */
      function normal() { return D.hewan ? D.opsi.normal[D.hewan.spesies] || null : null; }
      function isiForm() {
        // belum ada pemeriksaan: isi awal dari tanda vital & keluhan pendaftaran
        const o = D.opsi, p = D.periksa || D.awal || {}, n = normal(), f = $id('fP');
        const hint = { suhu: n ? `normal ${n[0]}–${n[1]}` : '', nadi: n ? `normal ${n[2]}–${n[3]}` : '', napas: n ? `normal ${n[4]}–${n[5]}` : '', crt: 'normal < 2', berat: '', bcs: 'ideal 4–5' };
        $id('vital').innerHTML = Object.entries(o.angka).map(([k, [lbl, min, max]]) => `<div class="col-4 col-md-2">
          <label for="v_${k}">${esc(lbl)}</label>${k === 'bcs'
            ? `<select class="form-select form-select-sm" name="bcs" id="v_bcs"><option value="">—</option>${[1, 2, 3, 4, 5, 6, 7, 8, 9].map(i => `<option${+p.bcs === i ? ' selected' : ''}>${i}</option>`).join('')}</select>`
            : `<input type="number" class="form-control form-control-sm" name="${k}" id="v_${k}" min="${min}" max="${max}" step="${k === 'nadi' || k === 'napas' ? 1 : 0.01}" value="${esc(angka(p[k]))}">`}
          <div class="nrm" id="n_${k}">${esc(hint[k])}</div></div>`).join('');
        const sel = (el, opsi, v) => $id(el).innerHTML = '<option value="">—</option>' + opsi.map(x => `<option${x === v ? ' selected' : ''}>${esc(x)}</option>`).join('');
        sel('pMk', o.mukosa, p.mukosa); sel('pHd', o.hidrasi, p.hidrasi); sel('pPg', o.prognosis, p.prognosis);
        ['anamnesis', 'pemeriksaan', 'diagnosis', 'diagnosis_banding', 'tindakan', 'terapi', 'saran', 'kontrol', 'dokter'].forEach(k => { if (f[k]) f[k].value = p[k] ?? ''; });
        $id('dDr').innerHTML = D.dokter.map(n => `<option value="${esc(n)}">`).join('');
        cekNormal();
        $id('kBb').value = angka(p.berat) || (D.riwayat.find(r => r.berat) || {}).berat || '';
        hitung();
      }
      function cekNormal() {
        const n = normal();
        const cek = (k, lo, hi) => {
          const el = $id('v_' + k); if (!el) return;
          const v = parseFloat(el.value), luar = el.value !== '' && lo !== null && (v < lo || v > hi);
          el.classList.toggle('luar', luar); $id('n_' + k).classList.toggle('luar', luar);
        };
        cek('suhu', n ? n[0] : null, n ? n[1] : null); cek('nadi', n ? n[2] : null, n ? n[3] : null); cek('napas', n ? n[4] : null, n ? n[5] : null); cek('crt', 0, 2);
      }
      $id('vital').addEventListener('input', e => { cekNormal(); if (e.target.id === 'v_berat') { $id('kBb').value = e.target.value; hitung(); } });
      $id('fP').addEventListener('submit', async e => {
        e.preventDefault();
        if (sibuk) return; sibuk = true;
        const data = new URLSearchParams({ aksi: 'simpan_periksa', no: VISIT });
        for (const [k, v] of new FormData($id('fP'))) data.append(k, v);
        try { const j = await post(data); D.periksa = j.periksa; toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { sibuk = false; }
      });

      /* ---------- kalkulator dosis ---------- */
      let hasil = null;
      function hitung() {
        const bb = parseFloat($id('kBb').value), ds = parseFloat($id('kDs').value), ks = parseFloat($id('kKs').value), st = $id('kSt').value;
        hasil = null;
        if (bb > 0 && ds > 0) {
          const mg = bb * ds;
          const vol = ks > 0 ? mg / ks : null;
          const fmt = x => (Math.round(x * 100) / 100).toLocaleString('id-ID');
          hasil = { mg, vol, teks: `${fmt(mg)} mg` + (vol !== null ? ` = <b>${fmt(vol)} ${st}</b>` : '') };
          hasil.baris = `${$id('kObat').value.trim() || 'Obat'} ${fmt(ds)} mg/kg × ${fmt(bb)} kg = ${fmt(mg)} mg` + (vol !== null ? ` (${fmt(vol)} ${st})` : '') + ($id('kFr').value.trim() ? ', ' + $id('kFr').value.trim() : '');
        }
        $id('kHasil').innerHTML = hasil ? `Dosis sekali beri: ${hasil.teks}` : 'Isi berat, dosis, dan kekuatan sediaan.';
        $id('kTambah').disabled = !hasil || (D && D.kunjungan.batal);
      }
      $id('kal').addEventListener('input', hitung);
      $id('kTambah').addEventListener('click', () => {
        if (!hasil) return;
        const t = $id('pTe'); t.value = (t.value.trim() ? t.value.trim() + '\n' : '') + hasil.baris;
        toast('Ditambahkan ke terapi (belum disimpan)', 'info');
      });

      /* ---------- vaksin ---------- */
      function renderVaksin() {
        const hari = hariIni();
        $id('dVk').innerHTML = ((D.hewan && D.opsi.vaksin[D.hewan.spesies]) || []).map(v => `<option value="${esc(v)}">`).join('');
        $id('vList').innerHTML = D.vaksin.length ? D.vaksin.map(v => {
          let jt = '';
          if (v.berikutnya) {
            const terbaru = !D.vaksin.some(x => x.vaksin === v.vaksin && (x.tanggal > v.tanggal || (x.tanggal === v.tanggal && +x.id > +v.id)));
            const cls = !terbaru ? '' : v.berikutnya < hari ? 'jt-lewat' : v.berikutnya <= tambahHari(hari, 14) ? 'jt-dekat' : 'jt-nanti';
            jt = `<div class="small">berikutnya ${tgl(v.berikutnya)} ${cls ? `<span class="jt ${cls}">${cls === 'jt-lewat' ? 'terlambat' : cls === 'jt-dekat' ? 'segera' : 'terjadwal'}</span>` : ''}</div>`;
          }
          return `<div class="vk"><div class="flex-grow-1"><b>${esc(v.vaksin)}</b> <span class="text-muted">· ${tgl(v.tanggal)}${v.batch ? ' · batch ' + esc(v.batch) : ''}</span>${jt}</div>
            ${v.visit_ID === VISIT && !D.kunjungan.batal ? `<button class="btn btn-sm btn-link text-danger p-0" data-hapus-vk="${v.id}">hapus</button>` : ''}</div>`;
        }).join('') : '<div class="kosong">Belum ada riwayat vaksin.</div>';
      }
      $id('fV').addEventListener('click', e => { const b = e.target.closest('[data-tambah]'); if (b) $id('vNext').value = tambahHari(D.kunjungan.tanggal || hariIni(), +b.dataset.tambah); });
      $id('fV').addEventListener('submit', async e => {
        e.preventDefault();
        if (sibuk) return; sibuk = true;
        const data = new URLSearchParams({ aksi: 'tambah_vaksin', no: VISIT, dokter: $id('pDr').value });
        for (const [k, v] of new FormData($id('fV'))) data.append(k, v);
        try { const j = await post(data); D.vaksin = j.vaksin; $id('fV').reset(); renderVaksin(); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { sibuk = false; }
      });
      $id('vList').addEventListener('click', async e => {
        const b = e.target.closest('[data-hapus-vk]'); if (!b) return;
        const r = await Swal.fire({ icon: 'warning', title: 'Hapus catatan vaksin?', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
        if (!r.isConfirmed) return;
        try { const j = await post({ aksi: 'hapus_vaksin', id: b.dataset.hapusVk }); D.vaksin = j.vaksin; renderVaksin(); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); }
      });

      /* ---------- penitipan ---------- */
      function malamBerjalan(masuk) { const a = new Date(String(masuk).slice(0, 10) + 'T00:00:00'), b = new Date(hariIni() + 'T00:00:00'); return Math.max(1, Math.round((b - a) / 86400000)); }
      function renderInap() {
        const now = D.inap.find(i => i.status === 'inap');
        const jenis = D.opsi.inap_jenis;
        let html = '';
        if (now) {
          const m = malamBerjalan(now.masuk);
          html = `<div class="inap mb-2"><div class="d-flex gap-2"><div class="flex-grow-1"><b>${esc(jenis[now.jenis])} · ${esc(now.kandang)}</b>
            <div class="small">Masuk ${tgl(now.masuk)} ${String(now.masuk).slice(11, 16)}${now.rencana_keluar ? ' · rencana keluar ' + tgl(now.rencana_keluar) : ''}</div>
            <div class="small">${m} malam × ${rp(now.tarif_malam)} = <b>${rp(m * now.tarif_malam)}</b> (berjalan)</div>
            ${now.catatan ? `<div class="small text-muted">${esc(now.catatan)}</div>` : ''}</div></div>
            ${D.kunjungan.batal ? '' : `<div class="mt-2 d-flex gap-2"><button class="btn btn-sm btn-success" data-out="${now.id}"><i class="ti ti-logout"></i> Check-out</button><button class="btn btn-sm btn-outline-danger" data-batal-inap="${now.id}">Batalkan check-in</button></div>`}</div>`;
        } else if (!D.kunjungan.batal && D.hewan && D.hewan.status === 'hidup') {
          html = D.kandang.length ? `<form class="row g-2 mb-2" id="fI">
            <div class="col-5"><select class="form-select form-select-sm" name="jenis" aria-label="Jenis">${Object.entries(jenis).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('')}</select></div>
            <div class="col-7"><select class="form-select form-select-sm" name="id_kandang" required aria-label="Kandang"><option value="">— kandang kosong —</option>${D.kandang.map(k => `<option value="${k.id}">${esc(k.nama)} · ${esc(k.ukuran)} · ${rp(k.tarif_malam)}/malam</option>`).join('')}</select></div>
            <div class="col-5"><label class="form-label small mb-1">Rencana keluar</label><input type="date" class="form-control form-control-sm" name="rencana_keluar" min="${hariIni()}"></div>
            <div class="col-7"><label class="form-label small mb-1">Catatan (pakan, obat, perilaku)</label><input class="form-control form-control-sm" name="catatan" maxlength="500"></div>
            <div class="col-12 text-end"><button class="btn btn-sm btn-primary"><i class="ti ti-login"></i> Check-in</button></div></form>
            ${D.kunjungan.lunas ? '<div class="small text-danger">Tagihan kunjungan ini sudah lunas; daftarkan kunjungan baru untuk penitipan.</div>' : '<div class="small text-muted">Biaya (tarif × malam) masuk tagihan kunjungan ini saat check-out.</div>'}`
            : '<div class="kosong">Tidak ada kandang kosong. Admin mengatur kandang di Klinik Hewan &gt; Kandang &amp; Penitipan.</div>';
        }
        const lalu = D.inap.filter(i => i.status !== 'inap');
        html += lalu.length ? `<details class="small mt-1"><summary class="text-muted">Riwayat (${lalu.length})</summary>${lalu.map(i => `<div>${tgl(i.masuk)} · ${esc(jenis[i.jenis])} ${esc(i.kandang || '')} · ${i.status === 'batal' ? '<span class="text-danger">batal</span>' : (i.malam + ' malam' + (i.id_billing ? ' · ' + rp(i.malam * i.tarif_malam) : ' · tanpa tagihan'))}</div>`).join('')}</details>` : '';
        $id('iBox').innerHTML = html || '<div class="kosong">-</div>';
      }
      $id('iBox').addEventListener('submit', async e => {
        if (e.target.id !== 'fI') return;
        e.preventDefault();
        if (sibuk) return; sibuk = true;
        const data = new URLSearchParams({ aksi: 'checkin', no: VISIT });
        for (const [k, v] of new FormData(e.target)) data.append(k, v);
        try { const j = await post(data); D.inap = j.inap; await muat(true); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { sibuk = false; }
      });
      $id('iBox').addEventListener('click', async e => {
        const o = e.target.closest('[data-out]'), b = e.target.closest('[data-batal-inap]');
        if (o) {
          const i = D.inap.find(x => String(x.id) === o.dataset.out);
          const r = await Swal.fire({ title: 'Check-out', html: `<div class="text-start small">Masuk ${tgl(i.masuk)} · ${rp(i.tarif_malam)}/malam</div>
            <label class="form-label small mt-2 d-block text-start">Tanggal keluar</label><input type="date" id="swK" class="form-control" value="${hariIni()}" max="${hariIni()}" min="${String(i.masuk).slice(0, 10)}">
            <div class="form-check text-start mt-2"><input class="form-check-input" type="checkbox" id="swT" checked><label class="form-check-label" for="swT">Masukkan biaya ke tagihan kunjungan check-in</label></div>`,
            showCancelButton: true, confirmButtonText: 'Check-out', cancelButtonText: 'Batal', preConfirm: () => ({ k: document.getElementById('swK').value, t: document.getElementById('swT').checked ? '1' : '0' }) });
          if (!r.isConfirmed) return;
          try { const j = await post({ aksi: 'checkout', id: i.id, tanggal_keluar: r.value.k, tagih: r.value.t }); D.inap = j.inap; await muat(true); toast(j.message); }
          catch (err) { Swal.fire('Gagal', err.message, 'error'); }
        }
        if (b) {
          const r = await Swal.fire({ icon: 'warning', title: 'Batalkan check-in?', text: 'Kandang dikosongkan tanpa tagihan.', showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak' });
          if (!r.isConfirmed) return;
          try { const j = await post({ aksi: 'batal_inap', id: b.dataset.batalInap }); D.inap = j.inap; await muat(true); toast(j.message); }
          catch (err) { Swal.fire('Gagal', err.message, 'error'); }
        }
      });

      /* ---------- riwayat & tren berat ---------- */
      function renderRiwayat() {
        const titik = D.riwayat.filter(r => r.berat !== null).map(r => ({ t: r.visit_date, b: +r.berat })).reverse();
        if (D.periksa && D.periksa.berat) titik.push({ t: D.kunjungan.tanggal, b: +D.periksa.berat });
        if (titik.length >= 2) {
          const W = 300, H = 60, min = Math.min(...titik.map(x => x.b)), max = Math.max(...titik.map(x => x.b)), rg = max - min || 1;
          const pts = titik.map((x, i) => [8 + i * (W - 16) / (titik.length - 1), H - 8 - (x.b - min) / rg * (H - 16)]);
          $id('tren').innerHTML = `<div class="small text-muted mb-1">Tren berat: ${titik[0].b} → <b>${titik[titik.length - 1].b} kg</b></div>
            <svg viewBox="0 0 ${W} ${H}" width="100%" height="${H}" role="img" aria-label="Grafik tren berat badan"><polyline fill="none" stroke="#16a34a" stroke-width="2" points="${pts.map(p => p.join(',')).join(' ')}"/>${pts.map((p, i) => `<circle cx="${p[0]}" cy="${p[1]}" r="3" fill="#16a34a"><title>${tgl(titik[i].t)}: ${titik[i].b} kg</title></circle>`).join('')}</svg>`;
        } else $id('tren').innerHTML = '';
        $id('rList').innerHTML = D.riwayat.length ? D.riwayat.map(r => `<div class="rw"><b>${tgl(r.visit_date)}</b>${r.dokter ? ' · ' + esc(r.dokter) : ''}${r.berat !== null ? ' · ' + esc(r.berat) + ' kg' : ''}
          ${r.data.diagnosis ? '<div>' + esc(r.data.diagnosis) + '</div>' : ''}${r.data.terapi ? '<div class="text-muted" style="white-space:pre-line">' + esc(r.data.terapi) + '</div>' : ''}</div>`).join('')
          : '<div class="kosong">Belum ada pemeriksaan sebelumnya.</div>';
      }

      /* ---------- awal ---------- */
      async function muat(sebagian) {
        const r = await fetch(`${API}?${new URLSearchParams({ aksi: 'data', no: VISIT })}`, { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat RME Hewan.');
        if (sebagian) { D.kandang = j.kandang; D.inap = j.inap; renderInap(); return; }
        D = j;
        renderSig(); isiForm(); renderVaksin(); renderInap(); renderRiwayat();
        if (D.kunjungan.batal) {
          $id('rhBatal').classList.remove('d-none');
          document.querySelectorAll('#fP input, #fP select, #fP textarea, #fP button, #fV input, #fV button').forEach(x => x.disabled = true);
        }
        if (!D.hewan) document.querySelectorAll('#fV input, #fV button').forEach(x => x.disabled = true);
      }
      muat(false).catch(e => Swal.fire('Gagal memuat', e.message, 'error'));
    })();
  </script>
  <?php endif; ?>
</body>

</html>
