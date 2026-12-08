/**
 * Mesin halaman "rekam bertahap" (RME Anestesi, RME Operasi). Markup dari controller/visit/rmeTahapView.php,
 * API dari utility/rmeTahap.php. Bagian khusus tiap rekam lewat cfg:
 *   api, cetak (URL formulir_*), no, rm, pk, nama ('Rekam operasi'), tahap[], judulTahap{}, fields{tahap:{key:def}},
 *   wajibUmum [[key,label]], datalist{saranKey:dlId}, ikonKosong, ajakan (teks saat daftar kosong),
 *   kolom(r, u) -> '<td>…' (kolom daftar setelah Aksi), judul(rekam) -> teks judul,
 *   hitung(u), syarat(u) -> {kunci:bool}, grup(u) -> nama grup tampil, berubah(e, u), isianAwal(t, u),
 *   setelahMuat(res, u), setelahPilih(tahap, u), barisBaru(key, tr, u), lanjut(t, rekam) -> false untuk tidak pindah tahap, templat{key:fn(u)}.
 */
window.RmeTahap = function (cfg) {
  'use strict';
  const $id = i => document.getElementById(i);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const tglId = s => { const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2})/); return m ? (+m[3]) + ' ' + BLN[m[2] - 1] + ' ' + m[1] : '-'; };
  const wkt = s => { const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2})/); return m ? (+m[3]) + ' ' + BLN[m[2] - 1] + ' ' + m[4] : ''; };
  const toast = (title, icon = 'success') => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 2600 });
  const jamKini = () => { const d = new Date(); return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0'); };
  const form = $id('rtForm'), riwayat = $id('rtRiwayat'), stepper = $id('rtStepper'), semuaBagian = $id('rtSemuaBagian');
  const KOLOM = +riwayat.dataset.kolom || 7;
  const TAHAP = cfg.tahap, FIELDS = cfg.fields, JUDUL_TAHAP = cfg.judulTahap, PK = cfg.pk;
  const SEMUA = Object.assign({}, ...Object.values(FIELDS));
  const API = cfg.api + '?no=' + encodeURIComponent(cfg.no);
  let K = {}, DATA = [], REKAM = null, AKTIF_TAHAP = TAHAP[0], kotor = {}, menyimpan = false;

  async function api(url, opt) {
    const r = await fetch(url, opt);
    const j = await r.json().catch(() => ({ status: 'error', message: 'Respon server tidak valid.' }));
    if (!r.ok || j.status !== 'success') { const e = new Error(j.message || 'Terjadi kesalahan.'); e.field = j.field; e.konflik = j.konflik; throw e; }
    return j;
  }
  const infoTahap = t => (REKAM && REKAM.tahap && REKAM.tahap[t]) || {};
  const selesai = t => !!infoTahap(t).selesai;
  const terisi = t => !!infoTahap(t).rev;

  /* ---------- baca / isi ---------- */
  const val = k => { const el = form.querySelector(`[data-f="${k}"]`); return el ? el.value.trim() : ''; };
  const num = k => { const v = parseFloat(String(val(k)).replace(',', '.')); return isFinite(v) ? v : null; };
  const setCalc = (k, v) => { const el = form.querySelector(`[data-calc="${k}"]`); if (el) el.value = v; return el; };
  const set = (k, v) => { const el = form.querySelector(`[data-f="${k}"]`); if (el && !el.value && v !== undefined && v !== null && v !== '') el.value = v; };
  const skor = v => { const m = String(v || '').match(/^(\d+)\s*–/); return m ? +m[1] : null; };
  function menit(a, b) {
    if (!/^\d{2}:\d{2}$/.test(a) || !/^\d{2}:\d{2}$/.test(b)) return null;
    const [h1, m1] = a.split(':').map(Number), [h2, m2] = b.split(':').map(Number);
    const d = (h2 * 60 + m2) - (h1 * 60 + m1);
    return d < 0 ? d + 1440 : d;
  }
  const durasi = m => m === null ? '' : (m >= 60 ? Math.floor(m / 60) + ' jam ' + (m % 60) + ' menit' : m + ' menit');

  function barisTabel(key, r = {}) {
    const kol = SEMUA[key].kolom;
    const tr = document.createElement('tr');
    tr.innerHTML = `<td><button type="button" class="btn btn-sm btn-outline-danger" data-hapus-baris title="Hapus baris"><i class="ti ti-x"></i></button></td>` +
      Object.entries(kol).map(([ck, c]) => {
        const v = esc(r[ck] ?? '');
        if (c[1] === 'select') return `<td><select class="form-select form-select-sm" data-col="${ck}"><option value="">—</option>${c[2].map(o => `<option${o === r[ck] ? ' selected' : ''}>${esc(o)}</option>`).join('')}</select></td>`;
        if (c[1] === 'number') return `<td><input type="number" inputmode="decimal" step="any" min="${c[2][0]}" max="${c[2][1]}" class="form-control form-control-sm" data-col="${ck}" value="${v}" style="width:84px"></td>`;
        return `<td><input type="${c[1]}" class="form-control form-control-sm" data-col="${ck}" value="${v}" placeholder="${esc(typeof c[2] === 'string' ? c[2] : '')}" maxlength="255"${c[3] ? ` list="dl_${c[3]}"` : ''}></td>`;
      }).join('');
    form.querySelector(`[data-tabel="${key}"]`).appendChild(tr);
    return tr;
  }
  function isiField(key, def, v) {
    if (['date', 'time', 'text', 'textarea', 'number', 'select', 'pilih'].includes(def.tipe)) form.querySelector(`[data-f="${key}"]`).value = v ?? '';
    else if (def.tipe === 'radio') form.querySelectorAll(`[name="r_${key}"]`).forEach(r => r.checked = r.value === v);
    else if (def.tipe === 'checks') form.querySelectorAll(`[data-checks="${key}"] input`).forEach(c => c.checked = Array.isArray(v) && v.includes(c.value));
    else if (def.tipe === 'tabel') {
      form.querySelector(`[data-tabel="${key}"]`).innerHTML = '';
      (Array.isArray(v) && v.length ? v : [{}]).forEach(r => barisTabel(key, r));
    }
  }
  function bacaField(key, def = SEMUA[key]) {
    if (['date', 'time', 'text', 'textarea', 'number', 'select', 'pilih'].includes(def.tipe)) return form.querySelector(`[data-f="${key}"]`).value.trim();
    if (def.tipe === 'radio') return (form.querySelector(`[name="r_${key}"]:checked`) || {}).value || '';
    if (def.tipe === 'checks') return [...form.querySelectorAll(`[data-checks="${key}"] input:checked`)].map(c => c.value);
    if (def.tipe === 'tabel') return [...form.querySelectorAll(`[data-tabel="${key}"] tr`)].map(tr => Object.fromEntries([...tr.querySelectorAll('[data-col]')].map(el => [el.dataset.col, el.value.trim()])));
    return '';
  }
  const bacaTahap = t => Object.fromEntries(Object.entries(FIELDS[t]).filter(([, d]) => d.tipe !== 'calc').map(([k, d]) => [k, bacaField(k, d)]));
  const bacaSemuaForm = () => Object.fromEntries(Object.entries(SEMUA).filter(([, d]) => d.tipe !== 'calc').map(([k, d]) => [k, bacaField(k, d)]));
  function isiSemua(d) {
    Object.entries(SEMUA).forEach(([k, def]) => { if (def.tipe !== 'calc') isiField(k, def, d[k]); });
    hitung();
  }

  /** Objek bantu untuk kait (hook) khusus rekam. */
  const u = {
    form, val, num, set, setCalc, skor, menit, durasi, esc, tglId, wkt, jamKini, bacaField, isiField, barisTabel, selesai, terisi, SEMUA, FIELDS,
    get K() { return K; }, get REKAM() { return REKAM; }, get aktif() { return AKTIF_TAHAP; },
    tandaiKotor: t => tandaiKotor(t || AKTIF_TAHAP), hitung: () => hitung(),
  };

  function hitung() {
    if (cfg.hitung) cfg.hitung(u);
    aturTampilan();
  }
  function aturTampilan() {
    const semua = !!(semuaBagian && semuaBagian.checked);
    const syarat = cfg.syarat ? cfg.syarat(u) : {};
    form.querySelectorAll('[data-syarat]').forEach(s => s.classList.toggle('d-none', !semua && !syarat[s.dataset.syarat]));
    const grup = cfg.grup ? cfg.grup(u) : null;
    form.querySelectorAll('[data-grup]').forEach(el => el.classList.toggle('d-none', !semua && grup !== null && el.dataset.grup !== grup));
  }
  if (semuaBagian) semuaBagian.addEventListener('change', aturTampilan);

  /* ---------- grafik tanda vital ---------- */
  const GRAFIK = {};
  function gambarGrafik(key) {
    const box = form.querySelector(`[data-grafik="${key}"]`);
    if (!box || typeof ApexCharts === 'undefined') return;
    const rows = bacaField(key).filter(r => /^\d{2}:\d{2}$/.test(r.jam));
    const seri = [['sistol', 'Sistol', '#dc2626'], ['diastol', 'Diastol', '#f97316'], ['nadi', 'Nadi', '#2563eb'], ['spo2', 'SpO₂', '#16a34a']]
      .map(([k, n, c]) => ({ name: n, color: c, data: rows.filter(r => r[k] !== '' && r[k] !== undefined && isFinite(+r[k])).map(r => ({ x: r.jam, y: +r[k] })) }))
      .filter(s => s.data.length);
    if (!seri.length) {
      if (GRAFIK[key]) { GRAFIK[key].destroy(); delete GRAFIK[key]; }
      box.innerHTML = '<div class="grafik-kosong">Grafik tampil setelah baris berjam & bertanda vital diisi.</div>';
      return;
    }
    if (GRAFIK[key]) { GRAFIK[key].updateSeries(seri); return; }
    box.innerHTML = '';
    GRAFIK[key] = new ApexCharts(box, {
      chart: { type: 'line', height: 230, toolbar: { show: false }, animations: { enabled: false }, zoom: { enabled: false } },
      series: seri, stroke: { width: 2, curve: 'straight' }, markers: { size: 4 },
      xaxis: { type: 'category', labels: { style: { fontSize: '11px' } } },
      yaxis: { min: 0, max: v => Math.max(200, Math.ceil(v / 20) * 20), tickAmount: 5, labels: { formatter: v => Math.round(v) } },
      legend: { position: 'top', fontSize: '12px' }, grid: { borderColor: '#eef2f6' },
      tooltip: { shared: true, intersect: false },
    });
    GRAFIK[key].render();
  }
  const gambarSemuaGrafik = () => Object.entries(SEMUA).forEach(([k, d]) => { if (d.grafik) gambarGrafik(k); });

  /* ---------- daftar ---------- */
  function muat() {
    return api(API).then(res => {
      DATA = res.data || [];
      K = res.kunjungan || {};
      Object.entries(cfg.datalist || {}).forEach(([s, id]) => { const el = $id(id); if (el) el.innerHTML = ((res.saran || {})[s] || []).map(v => `<option value="${esc(v)}">`).join(''); });
      $id('rtBatal').classList.toggle('d-none', !K.batal);
      $id('rtBtnBaru').disabled = !!K.batal;
      renderRiwayat();
      if (cfg.setelahMuat) cfg.setelahMuat(res, u);
    }).catch(e => { riwayat.innerHTML = `<tr><td colspan="${KOLOM}" class="kosong text-danger">${esc(e.message)}</td></tr>`; });
  }
  function progres(r) {
    return '<div class="progres">' + TAHAP.map((t, i) => {
      const x = (r.tahap || {})[t] || {};
      return `<span class="${x.selesai ? 'ok' : (x.rev ? 'isi' : '')}" title="${esc(JUDUL_TAHAP[t])}: ${x.selesai ? 'selesai' : (x.rev ? 'terisi' : 'belum diisi')}">${i + 1}</span>`;
    }).join('') + '</div>';
  }
  const kelasStatus = st => st === 'Selesai' ? 'tg-selesai' : (st === 'Ditunda' || st === 'Batal') ? 'tg-ditunda' : 'tg-draft';
  const urlCetak = (id, t) => cfg.cetak + '?' + new URLSearchParams(Object.assign({ no: cfg.no, rm: cfg.rm, id }, t ? { tahap: t } : {}));
  function renderRiwayat() {
    if (!DATA.length) {
      riwayat.innerHTML = `<tr><td colspan="${KOLOM}" class="kosong"><i class="ti ${cfg.ikonKosong || 'ti-file'} me-1"></i>Belum ada ${esc(cfg.nama.toLowerCase())} untuk kunjungan ini.${!K.batal ? ' ' + (cfg.ajakan || 'Klik <b>Rekam baru</b> untuk memulai.') : ''}</td></tr>`;
      return;
    }
    riwayat.innerHTML = DATA.map(r => {
      const bisaHapus = !TAHAP.some(t => r.tahap && r.tahap[t] && r.tahap[t].selesai);
      return `<tr class="${REKAM && +REKAM[PK] === +r[PK] ? 'aktif' : ''}">
        <td><div class="aksi d-flex gap-1">
          <button type="button" class="btn btn-sm btn-primary" data-buka="${r[PK]}" title="Buka / isi"><i class="ti ti-pencil"></i></button>
          <a class="btn btn-sm btn-outline-dark" href="${esc(urlCetak(r[PK]))}" target="_blank" rel="noopener" title="Cetak semua tahap"><i class="ti ti-printer"></i></a>
          ${bisaHapus ? `<button type="button" class="btn btn-sm btn-danger" data-hapus="${r[PK]}" title="Hapus draft"><i class="ti ti-trash"></i></button>` : ''}
        </div></td>
        ${cfg.kolom(r, u)}
        <td>${progres(r)}</td>
        <td><span class="tag ${kelasStatus(r.status)}">${esc(r.status)}</span></td>
      </tr>`;
    }).join('');
  }

  /* ---------- tahap ---------- */
  function tandaiKotor(t, v = true) {
    kotor[t] = v;
    const b = stepper.querySelector(`[data-tahap="${t}"]`);
    if (b) b.classList.toggle('kotor', !!v);
  }
  form.addEventListener('input', e => {
    const pane = e.target.closest('[data-pane]');
    if (pane) tandaiKotor(pane.dataset.pane);
    if (e.target.classList.contains('is-invalid')) e.target.classList.remove('is-invalid');
    hitung();
    const tb = e.target.closest('[data-tabel]');
    if (tb && SEMUA[tb.dataset.tabel].grafik) gambarGrafik(tb.dataset.tabel);
  });
  form.addEventListener('change', e => {
    const pane = e.target.closest('[data-pane]');
    if (pane) tandaiKotor(pane.dataset.pane);
    if (cfg.berubah) cfg.berubah(e, u);
    hitung();
  });
  form.addEventListener('click', e => {
    const t = e.target.closest('[data-tambah-baris]'), h = e.target.closest('[data-hapus-baris]'), tp = e.target.closest('[data-templat]');
    if (t) {
      const key = t.dataset.tambahBaris, tr = barisTabel(key);
      const jam = tr.querySelector('[data-col="jam"]');
      if (jam && SEMUA[key].grafik) jam.value = jamKini();
      if (cfg.barisBaru) cfg.barisBaru(key, tr, u);
      tandaiKotor(t.closest('[data-pane]').dataset.pane);
    }
    if (h) {
      const tb = h.closest('tbody');
      if (tb.children.length <= 1) h.closest('tr').querySelectorAll('[data-col]').forEach(el => el.value = '');
      else h.closest('tr').remove();
      tandaiKotor(tb.closest('[data-pane]').dataset.pane);
      hitung();
      if (SEMUA[tb.dataset.tabel].grafik) gambarGrafik(tb.dataset.tabel);
    }
    if (tp && cfg.templat && cfg.templat[tp.dataset.templat]) {
      const key = tp.dataset.templat, el = form.querySelector(`[data-f="${key}"]`);
      const isi = cfg.templat[key](u);
      const pasang = () => { el.value = isi; tandaiKotor(tp.closest('[data-pane]').dataset.pane); el.focus(); };
      if (!el.value.trim()) pasang();
      else Swal.fire({ icon: 'question', title: 'Ganti isian dengan templat?', text: 'Isian yang sudah ditulis akan diganti.', showCancelButton: true, confirmButtonText: 'Ganti', cancelButtonText: 'Batal', reverseButtons: true }).then(r => { if (r.isConfirmed) pasang(); });
    }
  });

  function aturStepper() {
    TAHAP.forEach(t => {
      const b = stepper.querySelector(`[data-tahap="${t}"]`), x = infoTahap(t);
      b.classList.toggle('on', t === AKTIF_TAHAP);
      b.classList.toggle('ok', !!x.selesai);
      b.classList.toggle('isi', !x.selesai && !!x.rev);
      form.querySelector(`[data-ket-tahap="${t}"]`).textContent = x.selesai ? '✓ ' + (x.selesai.oleh || '') + ' · ' + wkt(x.selesai.waktu) : (x.rev ? 'Terisi, belum selesai' : 'Belum diisi');
    });
  }
  function aturKunci() {
    TAHAP.forEach(t => {
      const pane = form.querySelector(`.pane[data-pane="${t}"]`), x = infoTahap(t);
      pane.querySelector('fieldset').disabled = !!x.selesai;
      pane.classList.toggle('kunci', !!x.selesai);
      const info = pane.querySelector('[data-info-kunci]');
      const buka = (x.riwayat_buka || []).slice(-1)[0];
      if (x.selesai) {
        info.className = 'info-kunci alert alert-success';
        info.innerHTML = `<i class="ti ti-lock me-1"></i>Tahap ini selesai &amp; terkunci — ${esc(x.selesai.oleh || '')}, ${esc(wkt(x.selesai.waktu))}.` + (K.boleh_buka ? ' Untuk koreksi gunakan <b>Buka kunci</b>.' : ' Koreksi hanya dapat dibuka oleh dokter / admin.');
      } else if (buka) {
        info.className = 'info-kunci alert alert-warning';
        info.innerHTML = `<i class="ti ti-lock-open me-1"></i>Kunci dibuka oleh ${esc(buka.oleh)} (${esc(wkt(buka.waktu))}): ${esc(buka.alasan)}`;
      } else info.className = 'info-kunci d-none';
    });
    form.querySelector('#sec-umum fieldset').disabled = TAHAP.some(selesai);
    const x = infoTahap(AKTIF_TAHAP);
    $id('rtBtnSimpan').classList.toggle('d-none', !!x.selesai);
    $id('rtBtnSelesai').classList.toggle('d-none', !!x.selesai);
    $id('rtBtnBuka').classList.toggle('d-none', !x.selesai || !K.boleh_buka);
  }
  function aturCetak() {
    const ada = REKAM && REKAM[PK];
    [['rtBtnCetak', AKTIF_TAHAP], ['rtBtnCetakSemua', '']].forEach(([id, t]) => {
      const b = $id(id);
      b.classList.toggle('disabled', !ada);
      b.setAttribute('aria-disabled', ada ? 'false' : 'true');
      b.title = ada ? (t ? 'Cetak tahap ' + JUDUL_TAHAP[t] : 'Cetak semua tahap') : 'Simpan dulu untuk mencetak';
      if (ada) b.href = urlCetak(REKAM[PK], t);
      else b.removeAttribute('href');
    });
  }
  function pilihTahap(t, gulir = true) {
    AKTIF_TAHAP = t;
    form.querySelectorAll('.pane').forEach(p => p.classList.toggle('d-none', p.dataset.pane !== t));
    if (!terisi(t) && !kotor[t] && cfg.isianAwal) cfg.isianAwal(t, u);
    if (cfg.setelahPilih) cfg.setelahPilih(t, u);
    hitung();
    aturStepper();
    aturKunci();
    aturCetak();
    setTimeout(gambarSemuaGrafik, 30);
    if (gulir) window.scrollTo({ top: stepper.getBoundingClientRect().top + window.scrollY - 80, behavior: 'smooth' });
  }
  stepper.addEventListener('click', e => { const b = e.target.closest('[data-tahap]'); if (b) pilihTahap(b.dataset.tahap); });

  /* ---------- buka / baru ---------- */
  const judulRekam = () => cfg.judul ? cfg.judul(REKAM) : ((REKAM.data.tindakan || cfg.nama) + ' · ' + tglId(REKAM.tanggal_tindakan));
  function tampilkan(judul) {
    $id('rtJudul').textContent = judul;
    const st = REKAM ? REKAM.status : 'Draft';
    $id('rtStatus').textContent = st;
    $id('rtStatus').className = 'tag ' + kelasStatus(st);
    form.classList.remove('d-none');
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    renderRiwayat();
  }
  const adaKotor = () => Object.values(kotor).some(Boolean);
  async function konfirmasiBuang() {
    if (!adaKotor() || form.classList.contains('d-none')) return true;
    const r = await Swal.fire({ icon: 'question', title: 'Buang perubahan yang belum disimpan?', showCancelButton: true, confirmButtonText: 'Buang', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', cancelButtonColor: '#475569', reverseButtons: true });
    return r.isConfirmed;
  }
  function resetKotor() { ['umum', ...TAHAP].forEach(t => tandaiKotor(t, false)); }
  const tahapBerjalan = () => TAHAP.find(t => !selesai(t)) || TAHAP[TAHAP.length - 1];
  $id('rtBtnBaru').addEventListener('click', async () => {
    if (!(await konfirmasiBuang())) return;
    REKAM = null;
    isiSemua(Object.assign({ tanggal_tindakan: K.hari_ini }, K.prefill || {}));
    resetKotor();
    tampilkan(cfg.nama + ' baru');
    pilihTahap(TAHAP[0]);
  });
  async function bukaRekam(id, tahap) {
    const res = await api(API + '&id=' + encodeURIComponent(id));
    REKAM = res.data;
    isiSemua(REKAM.data || {});
    resetKotor();
    tampilkan(judulRekam());
    pilihTahap(tahap || tahapBerjalan());
  }
  riwayat.addEventListener('click', async e => {
    const b = e.target.closest('[data-buka]'), d = e.target.closest('[data-hapus]');
    if (b) {
      if (!(await konfirmasiBuang())) return;
      bukaRekam(b.dataset.buka).catch(err => Swal.fire('Gagal', err.message, 'error'));
    }
    if (d) {
      const r = DATA.find(x => +x[PK] === +d.dataset.hapus);
      const x = await Swal.fire({
        icon: 'warning', title: 'Hapus draft ' + cfg.nama.toLowerCase() + '?', html: `<b>${esc(r.tindakan || '')}</b> (${esc(tglId(r.tanggal_tindakan))}) akan dihapus.`,
        showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', cancelButtonColor: '#475569', reverseButtons: true
      });
      if (!x.isConfirmed) return;
      api(API + '&id=' + encodeURIComponent(r[PK]), { method: 'DELETE' }).then(res => {
        toast(res.message);
        if (REKAM && +REKAM[PK] === +r[PK]) { REKAM = null; form.classList.add('d-none'); resetKotor(); }
        muat();
      }).catch(err => Swal.fire('Gagal', err.message, 'error'));
    }
  });
  $id('rtBtnTutup').addEventListener('click', async () => {
    if (!(await konfirmasiBuang())) return;
    form.classList.add('d-none');
    REKAM = null;
    resetKotor();
    renderRiwayat();
  });

  /* ---------- simpan ---------- */
  function tandai(field, pesan) {
    if (!field) return false;
    const t = Object.keys(FIELDS).find(x => FIELDS[x][field]);
    if (t && t !== 'umum' && t !== AKTIF_TAHAP) pilihTahap(t, false);
    const el = $id('f_' + field) || form.querySelector(`[data-f="${field}"]`);
    if (!el) return false;
    const sec = el.closest('[data-syarat],[data-grup]');
    if (sec && sec.classList.contains('d-none') && semuaBagian) { semuaBagian.checked = true; aturTampilan(); }
    el.classList.add('is-invalid');
    const kol = el.closest('[class*="col-"]') || el.parentElement;
    const fb = kol && kol.querySelector('.invalid-feedback');
    if (fb) fb.textContent = pesan;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (el.focus) el.focus({ preventScroll: true });
    return true;
  }
  /** Nilai hasil normalisasi server untuk tahap yang baru disimpan (mis. tabel diurutkan menurut jam). */
  const pilihHitung = d => Object.fromEntries(Object.keys(FIELDS[AKTIF_TAHAP]).concat(Object.keys(FIELDS.umum)).filter(k => k in d).map(k => [k, d[k]]));
  async function kirim(aksi, ekstra = {}) {
    if (menyimpan) return;
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
    const t = AKTIF_TAHAP;
    const umum = bacaTahap('umum');
    if (aksi !== 'buka') {
      for (const [k, lbl] of cfg.wajibUmum || []) if (!umum[k]) return tandai(k, lbl + ' wajib diisi.');
    }
    menyimpan = true;
    const btn = $id(aksi === 'selesai' ? 'rtBtnSelesai' : aksi === 'buka' ? 'rtBtnBuka' : 'rtBtnSimpan'), label = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…';
    try {
      const rev = { umum: infoTahap('umum').rev || 0, [t]: infoTahap(t).rev || 0 };
      const res = await api(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(Object.assign({ id: REKAM ? REKAM[PK] : null, tahap: t, aksi, rev, umum, data: bacaTahap(t) }, ekstra)) });
      REKAM = res.rekam;
      tandaiKotor(t, false);
      tandaiKotor('umum', false);
      if (aksi !== 'buka') isiSemua(Object.assign(bacaSemuaForm(), pilihHitung(REKAM.data)));
      toast(res.message);
      tampilkan(judulRekam());
      const i = TAHAP.indexOf(t);
      const lanjut = aksi === 'selesai' && i < TAHAP.length - 1 && !(cfg.lanjut && cfg.lanjut(t, REKAM) === false) ? TAHAP[i + 1] : t;
      pilihTahap(lanjut, lanjut !== t);
      muat();
    } catch (err) {
      if (err.konflik) {
        Swal.fire({ icon: 'warning', title: 'Data sudah diubah', text: err.message, confirmButtonText: 'Muat ulang rekam' }).then(() => { resetKotor(); bukaRekam(REKAM[PK], t); });
      } else if (!(err.field && tandai(err.field, err.message))) Swal.fire('Gagal', err.message, 'error');
    } finally {
      menyimpan = false;
      btn.disabled = false;
      btn.innerHTML = label;
    }
  }
  $id('rtBtnSimpan').addEventListener('click', () => kirim('simpan'));
  $id('rtBtnSelesai').addEventListener('click', async () => {
    const r = await Swal.fire({ icon: 'question', title: 'Tandai tahap ' + JUDUL_TAHAP[AKTIF_TAHAP] + ' selesai?', text: 'Isian tahap ini akan dikunci. Koreksi sesudahnya harus dibuka oleh dokter / admin dan tercatat di log.', showCancelButton: true, confirmButtonText: 'Ya, selesai', cancelButtonText: 'Batal', confirmButtonColor: '#16a34a', cancelButtonColor: '#475569', reverseButtons: true });
    if (r.isConfirmed) kirim('selesai');
  });
  $id('rtBtnBuka').addEventListener('click', async () => {
    if (adaKotor()) { Swal.fire('Simpan dulu', 'Simpan atau buang perubahan di tahap lain sebelum membuka kunci.', 'info'); return; }
    const r = await Swal.fire({ icon: 'warning', title: 'Buka kunci tahap ' + JUDUL_TAHAP[AKTIF_TAHAP] + '?', text: 'Tahap sesudahnya yang sudah selesai ikut dibuka. Tulis alasan koreksi:', input: 'text', inputAttributes: { maxlength: 300 }, inputValidator: v => (!v || v.trim().length < 5) ? 'Alasan minimal 5 karakter.' : undefined, showCancelButton: true, confirmButtonText: 'Buka kunci', cancelButtonText: 'Batal', confirmButtonColor: '#d97706', cancelButtonColor: '#475569', reverseButtons: true });
    if (r.isConfirmed) kirim('buka', { alasan: r.value.trim() });
  });
  window.addEventListener('beforeunload', e => { if (adaKotor() && !form.classList.contains('d-none')) { e.preventDefault(); e.returnValue = ''; } });

  muat();
  return u;
};
