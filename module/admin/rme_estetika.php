<?php
/**
 * RME Estetika — produk Klinik Kecantikan (setting_clinic.lini_produk = 'kecantikan'). API: controller/visit/rmeEstetikaController.php,
 * logika: utility/kecantikan.php, cetak: print/formulir_rme_estetika.
 * Catatan treatment per kunjungan, paket treatment pasien (jual, pakai sesi), dan foto before–after.
 */
$title = 'RME Estetika';
require '../../controller/view.php';
require_once __DIR__ . '/../../utility/liniProduk.php';
$no = trim((string) ($_GET['no'] ?? ''));
$rme = (string) ($_GET['rme'] ?? 'a');
$h = fn($v) => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$aktif = klinikKecantikan($koneksi, (int) ($_SESSION['id_customer'] ?? 0));
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .re .kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 14px; }
    .re .kepala .ic { width: 42px; height: 42px; border-radius: 12px; background: #fce7f3; color: #9d174d; display: inline-flex; align-items: center; justify-content: center; font-size: 1.3rem; }
    .re .kepala h5 { margin: 0; font-weight: 700; color: #0f172a; }
    .re .panel { border: 1px solid #e2e8f0; border-radius: 14px; padding: 14px; background: #fff; }
    .re .panel h6 { font-weight: 700; color: #0f172a; }
    .re .pil { display: flex; flex-wrap: wrap; gap: 5px; }
    .re .pil input { position: absolute; opacity: 0; pointer-events: none; }
    .re .pil label { border: 1px solid #cbd5e1; border-radius: 999px; padding: 3px 11px; cursor: pointer; font-size: .8rem; background: #fff; user-select: none; }
    .re .pil input:checked + label { background: #9d174d; border-color: #9d174d; color: #fff; }
    .re .pil input:focus-visible + label { outline: 2px solid #f472b6; }
    .re .pk { border: 1px solid #e2e8f0; border-radius: 12px; padding: 10px 12px; margin-bottom: 8px; }
    .re .pk.aktif { border-color: #f9a8d4; background: #fff7fb; }
    .re .pk .bar { height: 7px; background: #f1f5f9; border-radius: 9px; overflow: hidden; margin: 6px 0; }
    .re .pk .bar i { display: block; height: 100%; background: #db2777; }
    .re .st { font-size: .7rem; font-weight: 700; border-radius: 6px; padding: 2px 8px; }
    .re .st-aktif { background: #dcfce7; color: #166534; } .re .st-habis { background: #e2e8f0; color: #475569; } .re .st-kadaluarsa { background: #fef3c7; color: #92400e; } .re .st-batal { background: #fee2e2; color: #991b1b; text-decoration: line-through; }
    .re .galeri { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .re .ft { border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden; background: #fff; position: relative; }
    .re .ft img { width: 100%; height: 150px; object-fit: cover; display: block; cursor: zoom-in; background: #f8fafc; }
    .re .ft .info { padding: 6px 8px; font-size: .75rem; }
    .re .ft .cek { position: absolute; top: 6px; left: 6px; width: 20px; height: 20px; }
    .re .ft .jn { position: absolute; top: 6px; right: 6px; font-size: .68rem; font-weight: 700; border-radius: 6px; padding: 2px 7px; color: #fff; }
    .re .jn-before { background: #64748b; } .re .jn-after { background: #db2777; } .re .jn-progres { background: #0ea5e9; }
    .re .banding { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .re .banding img { width: 100%; max-height: 60vh; object-fit: contain; background: #0f172a; border-radius: 10px; }
    .re .rw { border-left: 3px solid #f9a8d4; padding: 4px 10px; margin-bottom: 10px; font-size: .82rem; }
    .re .kosong { text-align: center; padding: 18px 10px; color: #64748b; font-size: .85rem; }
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
          <div class="row">
            <div class="col-12"><?php require 'card-pasien.php'; ?></div>
            <div class="col-12">
              <div class="card w-100"><div class="card-body p-4 re">
              <?php if (!$aktif): ?>
                <div class="alert alert-warning mb-0"><i class="ti ti-lock me-1"></i><?= $h(LP_PESAN_KECANTIKAN) ?></div>
              <?php else: ?>
                <div class="kepala">
                  <span class="ic"><i class="ti ti-sparkles"></i></span>
                  <div class="flex-grow-1">
                    <h5>RME Estetika</h5>
                    <small class="text-muted">Catatan treatment kunjungan ini, paket treatment pasien, dan foto before–after.</small>
                  </div>
                  <a class="btn btn-outline-dark" target="_blank" rel="noopener" href="module/admin/print/formulir_rme_estetika?<?= $h(http_build_query(['no' => $no])) ?>"><i class="ti ti-printer me-1"></i>Cetak</a>
                </div>
                <div class="alert alert-danger d-none" id="reBatal">Kunjungan ini dibatalkan; RME Estetika hanya bisa dilihat.</div>
                <div class="row g-3">
                  <div class="col-lg-7">
                    <div class="panel">
                      <h6 class="mb-2">Catatan treatment</h6>
                      <form id="fT" class="row g-2" autocomplete="off">
                        <div class="col-md-6"><label class="form-label small mb-1" for="tFz">Fitzpatrick</label><select class="form-select form-select-sm" name="fitzpatrick" id="tFz"></select></div>
                        <div class="col-md-6"><label class="form-label small mb-1" for="tTk">Tipe kulit</label><select class="form-select form-select-sm" name="tipe_kulit" id="tTk"></select></div>
                        <div class="col-12"><div class="form-label small mb-1">Keluhan</div><div class="pil" id="tKel"></div></div>
                        <div class="col-12"><div class="form-label small mb-1">Area</div><div class="pil" id="tArea"></div></div>
                        <div class="col-12"><label class="form-label small mb-1" for="tTin">Tindakan / treatment</label><textarea class="form-control form-control-sm" name="tindakan" id="tTin" rows="2" maxlength="500" placeholder="mis. Facial acne + chemical peeling 30%"></textarea></div>
                        <div class="col-md-6"><label class="form-label small mb-1" for="tPr">Produk, dosis &amp; nomor batch</label><textarea class="form-control form-control-sm" name="produk_dosis" id="tPr" rows="2" maxlength="500" placeholder="mis. Botulinum 20 U, batch A123"></textarea></div>
                        <div class="col-md-6"><label class="form-label small mb-1" for="tRe">Reaksi / efek samping</label><textarea class="form-control form-control-sm" name="reaksi" id="tRe" rows="2" maxlength="500" placeholder="mis. Eritema ringan, hilang &lt; 1 jam"></textarea></div>
                        <div class="col-12"><label class="form-label small mb-1" for="tSa">Saran perawatan di rumah</label><textarea class="form-control form-control-sm" name="saran" id="tSa" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-md-6"><label class="form-label small mb-1" for="tTer">Terapis / dokter</label><input class="form-control form-control-sm" name="terapis" id="tTer" list="dTer" maxlength="100"></div>
                        <div class="col-md-6"><label class="form-label small mb-1" for="tKo">Kontrol berikutnya</label><input type="date" class="form-control form-control-sm" name="kontrol" id="tKo"></div>
                        <div class="col-12"><label class="form-label small mb-1" for="tCa">Catatan</label><textarea class="form-control form-control-sm" name="catatan" id="tCa" rows="2" maxlength="1000"></textarea></div>
                        <div class="col-12 text-end"><button class="btn btn-sm btn-primary" id="bSimpanT"><i class="ti ti-device-floppy"></i> Simpan catatan</button></div>
                      </form>
                      <datalist id="dTer"></datalist>
                    </div>
                  </div>
                  <div class="col-lg-5">
                    <div class="panel mb-3">
                      <div class="d-flex align-items-center gap-2 mb-2"><h6 class="mb-0 flex-grow-1">Paket treatment pasien</h6></div>
                      <div class="input-group input-group-sm mb-2" id="jualBox">
                        <select class="form-select" id="pJual" aria-label="Paket yang dijual"></select>
                        <button class="btn btn-outline-primary" id="bJual"><i class="ti ti-shopping-cart-plus"></i> Jual</button>
                      </div>
                      <div id="pList"><div class="kosong">Memuat…</div></div>
                    </div>
                    <div class="panel">
                      <h6 class="mb-2">Riwayat treatment</h6>
                      <div id="rList"><div class="kosong">Memuat…</div></div>
                    </div>
                  </div>
                  <div class="col-12">
                    <div class="panel">
                      <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                        <h6 class="mb-0 flex-grow-1">Foto before–after</h6>
                        <select class="form-select form-select-sm w-auto" id="fFilter" aria-label="Filter area"><option value="">Semua area</option></select>
                        <button class="btn btn-sm btn-outline-dark" id="bBanding" disabled><i class="ti ti-columns"></i> Bandingkan (<span id="nPilih">0</span>/2)</button>
                      </div>
                      <form class="row g-2 align-items-end mb-3" id="fFoto">
                        <div class="col-md-2 col-6"><label class="form-label small mb-1">Jenis</label><select class="form-select form-select-sm" name="jenis" id="uJenis"></select></div>
                        <div class="col-md-2 col-6"><label class="form-label small mb-1">Area</label><select class="form-select form-select-sm" name="area" id="uArea"></select></div>
                        <div class="col-md-3 col-12"><label class="form-label small mb-1">Keterangan</label><input class="form-control form-control-sm" name="keterangan" maxlength="255"></div>
                        <div class="col-md-3 col-12"><label class="form-label small mb-1">Foto (JPG/PNG/WEBP, maks 10 MB)</label><input type="file" class="form-control form-control-sm" name="foto" accept="image/jpeg,image/png,image/webp" required></div>
                        <div class="col-md-2 col-12"><button class="btn btn-sm btn-success w-100" id="bUnggah"><i class="ti ti-upload"></i> Unggah</button></div>
                      </form>
                      <div class="galeri" id="gal"></div>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
              </div></div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <?php if ($aktif): ?>
  <div class="modal fade" id="mBanding" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content re">
    <div class="modal-header"><h5 class="modal-title">Perbandingan foto</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
    <div class="modal-body"><div class="banding" id="bandingIsi"></div></div>
  </div></div></div>
  <?php endif; ?>

  <?php require 'library.php'; ?>
  <?php if ($aktif): ?>
  <script>
    (function() {
      'use strict';
      const VISIT = <?= json_encode($no) ?>;
      const API = 'controller/visit/rmeEstetikaController';
      const $id = i => document.getElementById(i);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const rp = n => 'Rp' + (+n || 0).toLocaleString('id-ID');
      const tgl = s => s ? new Date(String(s).slice(0, 10) + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
      const toast = (t, icon = 'success') => Swal.fire({ toast: true, position: 'top-end', icon, title: t, showConfirmButton: false, timer: 2000 });
      const fotoUrl = id => `${API}?${new URLSearchParams({ aksi: 'foto', no: VISIT, id })}`;
      let D = null, pilih = [], sibuk = false;

      async function post(data, body) {
        const r = await fetch(API, { method: 'POST', body: body || new URLSearchParams(Object.assign({ no: VISIT }, data)), credentials: 'same-origin' });
        const j = await r.json().catch(() => ({ message: 'Respon server tidak valid.' }));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Terjadi kesalahan.');
        return j;
      }

      /* ---------- catatan treatment ---------- */
      function isiForm() {
        const o = D.opsi, t = D.treatment || {}, f = $id('fT');
        $id('tFz').innerHTML = '<option value="">—</option>' + Object.entries(o.fitzpatrick).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('');
        $id('tTk').innerHTML = '<option value="">—</option>' + o.tipe_kulit.map(v => `<option>${esc(v)}</option>`).join('');
        const pil = (el, nama, opsi, dipilih) => $id(el).innerHTML = opsi.map((v, i) => `<input type="checkbox" id="${nama}${i}" name="${nama}[]" value="${esc(v)}"${(dipilih || []).includes(v) ? ' checked' : ''}><label for="${nama}${i}">${esc(v)}</label>`).join('');
        pil('tKel', 'keluhan', o.keluhan, t.keluhan);
        pil('tArea', 'area', o.area, t.area);
        ['fitzpatrick', 'tipe_kulit', 'tindakan', 'produk_dosis', 'reaksi', 'saran', 'catatan', 'kontrol', 'terapis'].forEach(k => { if (f[k]) f[k].value = t[k] ?? ''; });
        $id('dTer').innerHTML = D.terapis.map(n => `<option value="${esc(n)}">`).join('');
      }
      $id('fT').addEventListener('submit', async e => {
        e.preventDefault();
        if (sibuk) return; sibuk = true;
        const fd = new FormData($id('fT')), data = new URLSearchParams({ aksi: 'simpan_treatment', no: VISIT });
        for (const [k, v] of fd) data.append(k, v);
        if (!fd.has('keluhan[]')) data.append('keluhan', '');
        if (!fd.has('area[]')) data.append('area', '');
        try { const j = await post(null, data); D.treatment = j.treatment; toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { sibuk = false; }
      });

      /* ---------- paket ---------- */
      function renderPaket() {
        $id('pJual').innerHTML = D.paket_dijual.length ? '<option value="">— pilih paket untuk dijual —</option>' + D.paket_dijual.map(p => `<option value="${p.id}">${esc(p.nama)} · ${p.jumlah_sesi} sesi · ${rp(p.harga)}${p.masa_hari ? ' · ' + p.masa_hari + ' hari' : ''}</option>`).join('')
          : '<option value="">Belum ada paket aktif (atur di menu Paket Treatment)</option>';
        const L = D.paket_pasien;
        $id('pList').innerHTML = L.length ? L.map(p => {
          const ini = p.sesi.find(s => s.visit_ID === VISIT);
          const pakai = p.jumlah_sesi - p.sisa_sesi;
          return `<div class="pk ${p.tampil === 'aktif' ? 'aktif' : ''}">
            <div class="d-flex align-items-start gap-2"><div class="flex-grow-1"><b>${esc(p.nama)}</b><div class="small text-muted">Dibeli ${tgl(p.tanggal_beli)} · ${rp(p.harga)}${p.kadaluarsa ? ' · berlaku s/d ' + tgl(p.kadaluarsa) : ''}</div></div>
              <span class="st st-${p.tampil}">${p.tampil}</span></div>
            <div class="bar"><i style="width:${p.jumlah_sesi ? pakai / p.jumlah_sesi * 100 : 0}%"></i></div>
            <div class="d-flex align-items-center gap-2 small"><span class="flex-grow-1">Terpakai <b>${pakai}</b> dari ${p.jumlah_sesi} · sisa <b>${p.sisa_sesi}</b></span>
              ${D.kunjungan.batal ? '' : ini ? `<span class="text-success"><i class="ti ti-check"></i> dipakai kunjungan ini</span><button class="btn btn-sm btn-link text-danger p-0" data-batal-sesi="${ini.id}">batalkan</button>`
                : p.tampil === 'aktif' ? `<button class="btn btn-sm btn-primary" data-pakai="${p.id}">Pakai 1 sesi</button>` : ''}
              ${!D.kunjungan.batal && p.status === 'aktif' && pakai === 0 ? `<button class="btn btn-sm btn-outline-danger" data-batal-paket="${p.id}" title="Batalkan penjualan"><i class="ti ti-x"></i></button>` : ''}</div>
            ${p.sesi.length ? `<details class="small mt-1"><summary class="text-muted">Riwayat sesi (${p.sesi.length})</summary>${p.sesi.map((s, i) => `<div>${i + 1}. ${tgl(s.visit_date)} · ${esc(s.terapis || '-')}${s.catatan ? ' · ' + esc(s.catatan) : ''}</div>`).join('')}</details>` : ''}
          </div>`;
        }).join('') : '<div class="kosong">Pasien belum punya paket.</div>';
      }
      $id('bJual').addEventListener('click', async () => {
        const id = $id('pJual').value, p = D.paket_dijual.find(x => String(x.id) === id);
        if (!p) return toast('Pilih paket dulu.', 'warning');
        const r = await Swal.fire({ icon: 'question', title: 'Jual paket?', html: `<b>${esc(p.nama)}</b> — ${p.jumlah_sesi} sesi<br>${rp(p.harga)} masuk tagihan kunjungan ini${p.masa_hari ? `<br><small>Berlaku ${p.masa_hari} hari sejak hari kunjungan</small>` : ''}`, showCancelButton: true, confirmButtonText: 'Jual', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        try { const j = await post({ aksi: 'jual_paket', id_paket: id }); D.paket_pasien = j.paket_pasien; renderPaket(); toast(j.message); }
        catch (e) { Swal.fire('Gagal', e.message, 'error'); }
      });
      $id('pList').addEventListener('click', async e => {
        const b = e.target.closest('[data-pakai],[data-batal-sesi],[data-batal-paket]'); if (!b || sibuk) return;
        let data;
        if (b.dataset.pakai) {
          const p = D.paket_pasien.find(x => String(x.id) === b.dataset.pakai);
          const r = await Swal.fire({ title: 'Pakai 1 sesi', html: `<b>${esc(p.nama)}</b> (sisa ${p.sisa_sesi})<input id="swTer" class="swal2-input" list="dTer" placeholder="Terapis" value="${esc($id('tTer').value)}"><input id="swCat" class="swal2-input" placeholder="Catatan (opsional)" maxlength="255">`,
            showCancelButton: true, confirmButtonText: 'Pakai sesi', cancelButtonText: 'Batal', preConfirm: () => ({ terapis: document.getElementById('swTer').value, catatan: document.getElementById('swCat').value }) });
          if (!r.isConfirmed) return;
          data = { aksi: 'pakai_sesi', id: p.id, terapis: r.value.terapis, catatan: r.value.catatan };
        } else {
          const paket = !!b.dataset.batalPaket;
          const r = await Swal.fire({ icon: 'warning', title: paket ? 'Batalkan penjualan paket?' : 'Batalkan pemakaian sesi?', text: paket ? 'Baris tagihan paket di kunjungan pembelian ikut dihapus.' : 'Sisa sesi dikembalikan.', showCancelButton: true, confirmButtonText: 'Ya, batalkan', cancelButtonText: 'Tidak' });
          if (!r.isConfirmed) return;
          data = paket ? { aksi: 'batal_paket', id: b.dataset.batalPaket } : { aksi: 'batal_sesi', id: b.dataset.batalSesi };
        }
        sibuk = true;
        try { const j = await post(data); D.paket_pasien = j.paket_pasien; renderPaket(); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { sibuk = false; }
      });

      /* ---------- riwayat ---------- */
      function renderRiwayat() {
        $id('rList').innerHTML = D.riwayat.length ? D.riwayat.map(r => `<div class="rw"><b>${tgl(r.visit_date)}</b>${r.terapis ? ' · ' + esc(r.terapis) : ''}
          ${r.data.tindakan ? '<div>' + esc(r.data.tindakan) + '</div>' : ''}${r.data.produk_dosis ? '<div class="text-muted">' + esc(r.data.produk_dosis) + '</div>' : ''}
          ${(r.data.keluhan || []).length ? '<div class="text-muted small">Keluhan: ' + r.data.keluhan.map(esc).join(', ') + '</div>' : ''}</div>`).join('')
          : '<div class="kosong">Belum ada treatment sebelumnya.</div>';
      }

      /* ---------- foto ---------- */
      function renderFoto() {
        const fl = $id('fFilter').value;
        const L = D.foto.filter(f => !fl || f.area === fl);
        pilih = pilih.filter(id => D.foto.some(f => String(f.id) === id));
        $id('gal').innerHTML = L.length ? L.map(f => `<div class="ft">
          <input type="checkbox" class="cek form-check-input" data-pilih="${f.id}"${pilih.includes(String(f.id)) ? ' checked' : ''} aria-label="Pilih untuk dibandingkan">
          <span class="jn jn-${esc(f.jenis)}">${esc(D.opsi.foto_jenis[f.jenis] || f.jenis)}</span>
          <img src="${fotoUrl(f.id)}" alt="Foto ${esc(f.jenis)} ${esc(f.area || '')}" loading="lazy" data-lihat="${f.id}">
          <div class="info"><b>${tgl(f.visit_date)}</b>${f.area ? ' · ' + esc(f.area) : ''}${f.visit_ID === VISIT ? ' <span class="badge bg-primary-subtle text-primary">ini</span>' : ''}
            ${f.keterangan ? '<div class="text-muted">' + esc(f.keterangan) + '</div>' : ''}
            ${f.visit_ID === VISIT && !D.kunjungan.batal ? `<a href="javascript:;" class="text-danger" data-hapus="${f.id}">hapus</a>` : ''}</div></div>`).join('')
          : '<div class="kosong" style="grid-column:1/-1">Belum ada foto.</div>';
        $id('nPilih').textContent = pilih.length;
        $id('bBanding').disabled = pilih.length !== 2;
      }
      $id('fFilter').addEventListener('change', renderFoto);
      $id('gal').addEventListener('change', e => {
        const c = e.target.closest('[data-pilih]'); if (!c) return;
        const id = c.dataset.pilih;
        if (c.checked) { pilih.push(id); if (pilih.length > 2) pilih.shift(); } else pilih = pilih.filter(x => x !== id);
        renderFoto();
      });
      $id('gal').addEventListener('click', async e => {
        const v = e.target.closest('[data-lihat]'), h = e.target.closest('[data-hapus]');
        if (v) window.open(fotoUrl(v.dataset.lihat), '_blank', 'noopener');
        if (h) {
          const r = await Swal.fire({ icon: 'warning', title: 'Hapus foto?', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626' });
          if (!r.isConfirmed) return;
          try { const j = await post({ aksi: 'hapus_foto', id: h.dataset.hapus }); D.foto = j.foto; renderFoto(); toast(j.message); }
          catch (err) { Swal.fire('Gagal', err.message, 'error'); }
        }
      });
      $id('bBanding').addEventListener('click', () => {
        const F = pilih.map(id => D.foto.find(f => String(f.id) === id)).sort((a, b) => String(a.visit_date).localeCompare(String(b.visit_date)) || a.id - b.id);
        $id('bandingIsi').innerHTML = F.map(f => `<figure class="m-0"><img src="${fotoUrl(f.id)}" alt=""><figcaption class="small mt-1"><span class="jn-${esc(f.jenis)} text-white rounded px-2">${esc(D.opsi.foto_jenis[f.jenis])}</span> ${tgl(f.visit_date)}${f.area ? ' · ' + esc(f.area) : ''}${f.keterangan ? ' · ' + esc(f.keterangan) : ''}</figcaption></figure>`).join('');
        bootstrap.Modal.getOrCreateInstance($id('mBanding')).show();
      });
      $id('fFoto').addEventListener('submit', async e => {
        e.preventDefault();
        const fd = new FormData($id('fFoto'));
        fd.append('aksi', 'unggah_foto'); fd.append('no', VISIT);
        const b = $id('bUnggah'); b.disabled = true;
        try { const j = await post(null, fd); D.foto = j.foto; $id('fFoto').reset(); renderFoto(); toast(j.message); }
        catch (err) { Swal.fire('Gagal', err.message, 'error'); } finally { b.disabled = false; }
      });

      /* ---------- awal ---------- */
      (async () => {
        const r = await fetch(`${API}?${new URLSearchParams({ aksi: 'data', no: VISIT })}`, { credentials: 'same-origin', cache: 'no-store' });
        const j = await r.json().catch(() => ({}));
        if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Gagal memuat RME Estetika.');
        D = j;
        $id('uJenis').innerHTML = Object.entries(D.opsi.foto_jenis).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('');
        $id('uArea').innerHTML = '<option value="">—</option>' + D.opsi.area.map(a => `<option>${esc(a)}</option>`).join('');
        $id('fFilter').innerHTML += D.opsi.area.map(a => `<option>${esc(a)}</option>`).join('');
        isiForm(); renderPaket(); renderRiwayat(); renderFoto();
        if (D.kunjungan.batal) {
          $id('reBatal').classList.remove('d-none');
          document.querySelectorAll('#fT input, #fT select, #fT textarea, #fT button, #fFoto input, #fFoto select, #fFoto button, #jualBox select, #jualBox button').forEach(x => x.disabled = true);
        }
      })().catch(e => Swal.fire('Gagal memuat', e.message, 'error'));
    })();
  </script>
  <?php endif; ?>
</body>

</html>
