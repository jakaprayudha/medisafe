/**
 * Halaman catatan RME (module/admin/catatan_view.php). cfg:
 *   field {key: {tipe, label, kolom?, jumlah?, kategori?, wajib?}}, syarat {kodeBagian: [field, [nilai...]]},
 *   api (URL controller dengan jenis & no), cetak (URL formulir), no, rm, nama (judul singkat), jenis.
 * Skor (pilihan berawalan "angka – ") dan kategori dihitung sama seperti rcHitung() di server.
 */
window.RmeCatatan = function (cfg) {
  'use strict';
  const $id = i => document.getElementById(i);
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const BLN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const wkt = s => { const m = String(s || '').match(/^(\d{4})-(\d{2})-(\d{2}) (\d{2}:\d{2})/); return m ? (+m[3]) + ' ' + BLN[m[2] - 1] + ' ' + m[1] + ', ' + m[4] : '-'; };
  const toast = (title, icon = 'success') => Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 2400 });
  const F = cfg.field, form = $id('rcForm'), daftar = $id('rcDaftar');
  let K = {}, DATA = [], AKTIF = null, kotor = false, menyimpan = false;

  async function api(url, opt) {
    const r = await fetch(url, opt);
    const j = await r.json().catch(() => ({ status: 'error', message: 'Respon server tidak valid.' }));
    if (!r.ok || j.status !== 'success') { const e = new Error(j.message || 'Terjadi kesalahan.'); e.field = j.field; throw e; }
    return j;
  }

  /* ---------- isi / baca ---------- */
  function barisTabel(key, r = {}) {
    const tr = document.createElement('tr');
    tr.innerHTML = `<td><button type="button" class="btn btn-sm btn-outline-danger" data-hapus-baris title="Hapus baris"><i class="ti ti-x"></i></button></td>` +
      Object.entries(F[key].kolom).map(([ck, c]) => {
        const v = esc(r[ck] ?? '');
        if (c[1] === 'select') return `<td><select class="form-select form-select-sm" data-col="${ck}"><option value="">—</option>${c[2].map(o => `<option${o === r[ck] ? ' selected' : ''}>${esc(o)}</option>`).join('')}</select></td>`;
        if (c[1] === 'number') return `<td><input type="number" inputmode="decimal" step="any" class="form-control form-control-sm" data-col="${ck}" value="${v}" style="width:84px"></td>`;
        return `<td><input type="${c[1]}" class="form-control form-control-sm" data-col="${ck}" value="${v}" placeholder="${esc(typeof c[2] === 'string' ? c[2] : '')}" maxlength="255"></td>`;
      }).join('');
    form.querySelector(`[data-tabel="${key}"]`).appendChild(tr);
    return tr;
  }
  const SEDERHANA = ['date', 'time', 'text', 'textarea', 'number', 'select'];
  function isiField(key, v) {
    const t = F[key].tipe;
    if (SEDERHANA.includes(t)) form.querySelector(`[data-f="${key}"]`).value = v ?? '';
    else if (t === 'radio') form.querySelectorAll(`[name="r_${key}"]`).forEach(r => r.checked = r.value === v);
    else if (t === 'checks') form.querySelectorAll(`[data-checks="${key}"] input`).forEach(c => c.checked = Array.isArray(v) && v.includes(c.value));
    else if (t === 'tabel') {
      form.querySelector(`[data-tabel="${key}"]`).innerHTML = '';
      (Array.isArray(v) && v.length ? v : [{}]).forEach(r => barisTabel(key, r));
    }
  }
  function bacaField(key) {
    const t = F[key].tipe;
    if (SEDERHANA.includes(t)) return form.querySelector(`[data-f="${key}"]`).value.trim();
    if (t === 'radio') return (form.querySelector(`[name="r_${key}"]:checked`) || {}).value || '';
    if (t === 'checks') return [...form.querySelectorAll(`[data-checks="${key}"] input:checked`)].map(c => c.value);
    if (t === 'tabel') return [...form.querySelectorAll(`[data-tabel="${key}"] tr`)].map(tr => Object.fromEntries([...tr.querySelectorAll('[data-col]')].map(el => [el.dataset.col, el.value.trim()])))
      .filter(r => Object.values(r).some(v => v !== ''));
    return '';
  }
  const bacaSemua = () => Object.fromEntries(Object.keys(F).filter(k => F[k].tipe !== 'calc').map(k => [k, bacaField(k)]));

  /* ---------- hitung & tampilan ---------- */
  const skor = v => { const m = String(v || '').match(/^(\d+)\s*–/); return m ? +m[1] : null; };
  function hitung() {
    const d = bacaSemua();
    const nilai = {};
    Object.entries(F).forEach(([k, def]) => {
      if (def.tipe !== 'calc' || !def.jumlah) return;
      const isi = def.jumlah.filter(x => d[x] !== '' && d[x] !== undefined);
      nilai[k] = isi.length === def.jumlah.length ? String(def.jumlah.reduce((a, x) => a + skor(d[x]), 0)) : '';
    });
    Object.entries(F).forEach(([k, def]) => {
      if (def.tipe !== 'calc' || !def.kategori) return;
      const v = def.kategori.dari in nilai ? nilai[def.kategori.dari] : d[def.kategori.dari];
      let lbl = '';
      if (v !== '' && v !== undefined && isFinite(+v)) def.kategori.batas.forEach(([min, l]) => { if (+v >= min) lbl = l; });
      nilai[k] = lbl;
    });
    Object.entries(nilai).forEach(([k, v]) => {
      const el = form.querySelector(`[data-calc="${k}"]`);
      if (!el) return;
      el.value = v;
      const kat = F[k].kategori;
      el.classList.toggle('nilai-buruk', !!(kat && v && (kat.buruk || []).includes(v)));
      el.classList.toggle('nilai-ok', !!(kat && v && !(kat.buruk || []).includes(v)));
    });
    Object.entries(cfg.syarat || {}).forEach(([kode, [f, vals]]) => {
      form.querySelector(`[data-syarat="${kode}"]`).classList.toggle('d-none', !vals.includes(d[f]));
    });
  }
  form.addEventListener('input', e => { kotor = true; e.target.classList.remove('is-invalid'); hitung(); });
  form.addEventListener('change', () => { kotor = true; hitung(); });
  form.addEventListener('click', e => {
    const t = e.target.closest('[data-tambah-baris]'), h = e.target.closest('[data-hapus-baris]');
    if (t) { barisTabel(t.dataset.tambahBaris).querySelector('[data-col]').focus(); kotor = true; }
    if (h) {
      const tb = h.closest('tbody');
      if (tb.children.length <= 1) h.closest('tr').querySelectorAll('[data-col]').forEach(el => el.value = '');
      else h.closest('tr').remove();
      kotor = true;
    }
  });

  /* ---------- daftar ---------- */
  function muat() {
    return api(cfg.api).then(res => {
      DATA = res.data || [];
      K = res.kunjungan || {};
      $id('dl_nakes').innerHTML = ((res.saran || {}).nakes || []).map(v => `<option value="${esc(v)}">`).join('');
      $id('rcBatal').classList.toggle('d-none', !K.batal);
      $id('rcBaru').disabled = !!K.batal;
      render();
    }).catch(e => { daftar.innerHTML = `<tr><td colspan="4" class="kosong text-danger">${esc(e.message)}</td></tr>`; });
  }
  const urlCetak = id => cfg.cetak + '?' + new URLSearchParams({ no: cfg.no, rm: cfg.rm, id });
  function render() {
    $id('rcJumlah').textContent = DATA.length ? `· ${DATA.length} catatan` : '';
    // kategori (skor) catatan terbaru sebagai peringatan, mis. risiko jatuh tinggi
    const p = $id('rcPeringatan'), akhir = DATA[0];
    const kat = akhir ? Object.entries(F).filter(([k, d]) => d.kategori && akhir.data[k]) : [];
    p.classList.toggle('d-none', !kat.length);
    p.innerHTML = kat.length ? '<small class="text-muted me-1 align-self-center">Terakhir (' + esc(wkt(akhir.waktu)) + '):</small>' + kat.map(([k, d]) =>
      `<span class="${(d.kategori.buruk || []).includes(akhir.data[k]) ? 'buruk' : 'ok'}">${esc((s => s.charAt(0).toUpperCase() + s.slice(1))(F[d.kategori.dari].label.replace(/^Skor /, '')))}: ${esc(akhir.data[k])}</span>`).join('') : '';
    if (!DATA.length) {
      daftar.innerHTML = `<tr><td colspan="4" class="kosong">Belum ada catatan untuk kunjungan ini.${K.batal ? '' : ' Klik <b>Catatan baru</b> untuk memulai.'}</td></tr>`;
      return;
    }
    daftar.innerHTML = DATA.map((r, i) => `<tr class="${AKTIF && +AKTIF.id_catatan === +r.id_catatan ? 'aktif' : ''}">
      <td><div class="aksi d-flex gap-1">
        ${K.batal ? '' : `<button type="button" class="btn btn-sm btn-primary" data-ubah="${i}" title="Ubah"><i class="ti ti-pencil"></i></button>`}
        <a class="btn btn-sm btn-outline-dark" href="${esc(urlCetak(r.id_catatan))}" target="_blank" rel="noopener" title="Cetak"><i class="ti ti-printer"></i></a>
        ${K.batal ? '' : `<button type="button" class="btn btn-sm btn-danger" data-hapus="${i}" title="Hapus"><i class="ti ti-trash"></i></button>`}
      </div></td>
      <td class="waktu">${esc(wkt(r.waktu))}</td>
      <td>${esc(r.petugas || '-')}</td>
      <td class="ringkas-sel">${esc(r.ringkasan || '-')}${r.updated_by ? `<small>diubah ${esc(r.updated_by)}</small>` : ''}</td>
    </tr>`).join('');
  }
  daftar.addEventListener('click', async e => {
    const u = e.target.closest('[data-ubah]'), d = e.target.closest('[data-hapus]');
    if (u && await konfirmasiBuang()) buka(DATA[u.dataset.ubah]);
    if (d) {
      const r = DATA[d.dataset.hapus];
      const x = await Swal.fire({ icon: 'warning', title: 'Hapus ' + cfg.nama.toLowerCase() + '?', text: wkt(r.waktu) + ' · ' + (r.ringkasan || ''), showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', cancelButtonColor: '#475569', reverseButtons: true });
      if (!x.isConfirmed) return;
      api(cfg.api + '&id=' + encodeURIComponent(r.id_catatan), { method: 'DELETE' }).then(res => {
        toast(res.message);
        if (AKTIF && +AKTIF.id_catatan === +r.id_catatan) tutup();
        muat();
      }).catch(err => Swal.fire('Gagal', err.message, 'error'));
    }
  });

  /* ---------- buka / tutup ---------- */
  function bersihGalat() {
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    form.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');
  }
  async function konfirmasiBuang() {
    if (!kotor || form.classList.contains('d-none')) return true;
    const r = await Swal.fire({ icon: 'question', title: 'Buang perubahan yang belum disimpan?', showCancelButton: true, confirmButtonText: 'Buang', cancelButtonText: 'Batal', confirmButtonColor: '#dc2626', cancelButtonColor: '#475569', reverseButtons: true });
    return r.isConfirmed;
  }
  function buka(r) {
    bersihGalat();
    AKTIF = r;
    const d = r ? r.data : Object.assign({}, K.prefill || {});
    Object.keys(F).forEach(k => { if (F[k].tipe !== 'calc') isiField(k, d[k]); });
    const tgl = form.querySelector('[data-f="tanggal"]');
    if (tgl) { tgl.max = K.hari_ini || ''; tgl.min = K.masuk || ''; }
    hitung();
    $id('rcJudul').textContent = r ? 'Ubah ' + cfg.nama.toLowerCase() + ' · ' + wkt(r.waktu) : cfg.nama + ' baru';
    const c = $id('rcCetak');
    c.classList.toggle('d-none', !r);
    if (r) c.href = urlCetak(r.id_catatan);
    form.classList.remove('d-none');
    kotor = false;
    render();
    form.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }
  function tutup() { form.classList.add('d-none'); AKTIF = null; kotor = false; render(); }
  $id('rcBaru').addEventListener('click', async () => { if (await konfirmasiBuang()) buka(null); });
  $id('rcTutup').addEventListener('click', async () => { if (await konfirmasiBuang()) tutup(); });

  /* ---------- simpan ---------- */
  function tandai(field, pesan) {
    const el = $id('f_' + field) || form.querySelector(`[data-f="${field}"]`);
    if (!el) return false;
    const sec = el.closest('[data-syarat]');
    if (sec) sec.classList.remove('d-none');
    el.classList.add('is-invalid');
    const kol = el.closest('[class*="col-"]') || el.parentElement;
    const fb = kol && kol.querySelector('.invalid-feedback');
    if (fb) fb.textContent = pesan;
    el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    if (el.focus) el.focus({ preventScroll: true });
    return true;
  }
  form.addEventListener('submit', async e => {
    e.preventDefault();
    if (menyimpan) return;
    bersihGalat();
    const d = bacaSemua();
    // wajib di bagian yang tampil (server memeriksa ulang)
    for (const [k, def] of Object.entries(F)) {
      if (!def.wajib) continue;
      const sec = form.querySelector(`[data-f="${k}"], #f_${k}`)?.closest('[data-syarat]');
      if (sec && sec.classList.contains('d-none')) continue;
      if (d[k] === '' || (Array.isArray(d[k]) && !d[k].length)) return tandai(k, def.label + ' wajib diisi.');
    }
    menyimpan = true;
    const btn = $id('rcSimpan'), label = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan…';
    try {
      const res = await api(cfg.api, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: AKTIF ? AKTIF.id_catatan : null, data: d }) });
      toast(res.message);
      kotor = false;
      await muat();
      const baru = DATA.find(x => +x.id_catatan === +res.id);
      if (baru) buka(baru);
    } catch (err) {
      if (!(err.field && tandai(err.field, err.message))) Swal.fire('Gagal', err.message, 'error');
    } finally {
      menyimpan = false;
      btn.disabled = false;
      btn.innerHTML = label;
    }
  });
  window.addEventListener('beforeunload', e => { if (kotor && !form.classList.contains('d-none')) { e.preventDefault(); e.returnValue = ''; } });

  muat();
};
