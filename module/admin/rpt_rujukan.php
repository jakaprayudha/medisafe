<?php
$title = 'Laporan Rujukan';
require '../../controller/view.php';
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    .min-w-0 { min-width: 0; }
    .rn-icon { width: 40px; height: 40px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 1rem; flex-shrink: 0; }
    .rn-kpi { border: 1px solid #e5eaef; border-radius: 12px; background: #fff; padding: 14px 16px; height: 100%; transition: border-color .15s, box-shadow .15s; }
    .rn-kpi[data-status] { cursor: pointer; }
    .rn-kpi[data-status]:hover { border-color: #c9d2dc; box-shadow: 0 4px 14px rgba(0, 0, 0, .05); }
    .rn-kpi.on { border-color: var(--c); box-shadow: 0 0 0 3px color-mix(in srgb, var(--c) 18%, transparent); }
    .rn-val { font-size: 1.35rem; font-weight: 700; color: #2a3547; line-height: 1.2; white-space: nowrap; }
    .rn-label { font-size: .75rem; color: #6c757d; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rn-sub { font-size: .7rem; color: #98a2b3; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .rn-sec { font-size: .72rem; font-weight: 700; color: #5a6a85; text-transform: uppercase; letter-spacing: .4px; }
    .rn-chips .btn { border-radius: 20px; font-size: .75rem; padding: .2rem .7rem; background: #fff; border: 1px solid #e5eaef; color: #5a6a85; }
    .rn-chips .btn.active { background: #5d87ff; border-color: #5d87ff; color: #fff; }
    .rn-filter .form-label { font-size: .72rem; color: #6c757d; margin-bottom: 2px; }
    .rn-loading { position: relative; }
    .rn-loading::after { content: ''; position: absolute; inset: 0; background: rgba(255, 255, 255, .6); border-radius: inherit; z-index: 3; }
    .rn-bar { position: fixed; top: 0; left: 0; height: 3px; background: #5d87ff; z-index: 9999; transition: width .3s, opacity .3s; }
    .rn-badge { font-size: .7rem; font-weight: 600; padding: .25em .6em; border-radius: 20px; white-space: nowrap; }
    #rnTable td { font-size: .82rem; vertical-align: middle; white-space: nowrap; }
    #rnTable th { font-size: .75rem; color: #5a6a85; font-weight: 600; white-space: nowrap; }
    .rn-warn { background: #fff8ec; border: 1px solid #ffe2b3; border-radius: 10px; padding: 8px 12px; font-size: .8rem; color: #8a5a00; }
    .skel { display: inline-block; height: 1.1rem; width: 60px; border-radius: 6px; background: linear-gradient(90deg, #eef1f4 25%, #f6f8fb 50%, #eef1f4 75%); background-size: 200% 100%; animation: sk 1.2s infinite; }
    @keyframes sk { to { background-position: -200% 0; } }
  </style>
</head>

<body>
  <div class="rn-bar" id="rnBar" style="width:0"></div>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">

          <!-- HEADER + FILTER -->
          <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
              <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <span class="rn-icon bg-warning-subtle text-warning"><i class="fas fa-share-square"></i></span>
                <div class="min-w-0 flex-grow-1">
                  <h5 class="fw-semibold mb-0">Laporan Rujukan</h5>
                  <div class="text-muted small" id="rnPeriode">Pasien yang dirujuk keluar berdasarkan tanggal kunjungan</div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                  <button type="button" class="btn btn-success btn-sm" id="btnExcel" disabled><i class="fas fa-file-excel me-1"></i>Export Excel</button>
                </div>
              </div>

              <div class="rn-chips d-flex flex-wrap gap-1 mb-3">
                <button type="button" class="btn" data-preset="7">7 hari</button>
                <button type="button" class="btn" data-preset="30">30 hari</button>
                <button type="button" class="btn" data-preset="bulan">Bulan ini</button>
                <button type="button" class="btn" data-preset="bulanlalu">Bulan lalu</button>
                <button type="button" class="btn" data-preset="3bulan">3 bulan</button>
                <button type="button" class="btn" data-preset="tahun">Tahun ini</button>
              </div>

              <div class="row g-2 rn-filter align-items-end">
                <div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="fromDate">Kunjungan dari</label><input type="date" id="fromDate" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="toDate">Sampai</label><input type="date" id="toDate" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="doctorSelect">Dokter</label><select id="doctorSelect" class="form-select form-select-sm"><option value="">Semua dokter</option></select></div>
                <div class="col-6 col-md-3 col-xl-2"><label class="form-label" for="poliSelect">Poli</label><select id="poliSelect" class="form-select form-select-sm"><option value="">Semua poli</option></select></div>
                <div class="col-12 col-md-6 col-xl"><label class="form-label" for="jenisSelect">Jenis rujukan</label>
                  <select id="jenisSelect" class="form-select form-select-sm"><option value="">Semua jenis</option></select></div>
                <div class="col-12 col-md-6 col-xl-auto d-grid"><button type="button" class="btn btn-light btn-sm" id="btnReset"><i class="fas fa-undo me-1"></i>Reset</button></div>
              </div>
              <div class="small text-danger mt-2" id="rnErr" hidden></div>
            </div>
          </div>

          <!-- KPI -->
          <div class="row g-3 mb-3">
            <div class="col-6 col-md-3"><div class="rn-kpi"><div class="d-flex align-items-center gap-2 mb-1"><span class="rn-icon bg-warning-subtle text-warning"><i class="fas fa-share-square"></i></span>
              <div class="min-w-0"><div class="rn-val" id="kTotal"><span class="skel"></span></div><div class="rn-label">Rujukan keluar</div></div></div><div class="rn-sub" id="kTotalSub">&nbsp;</div></div></div>
            <div class="col-6 col-md-3"><div class="rn-kpi" title="Rasio rujukan = rujukan ÷ kunjungan yang tidak batal pada periode & filter dokter/poli yang sama"><div class="d-flex align-items-center gap-2 mb-1"><span class="rn-icon bg-danger-subtle text-danger"><i class="fas fa-percent"></i></span>
              <div class="min-w-0"><div class="rn-val" id="kRasio"><span class="skel"></span></div><div class="rn-label">Rasio rujukan</div></div></div><div class="rn-sub" id="kRasioSub">&nbsp;</div></div></div>
            <div class="col-6 col-md-3"><div class="rn-kpi"><div class="d-flex align-items-center gap-2 mb-1"><span class="rn-icon bg-primary-subtle text-primary"><i class="fas fa-user-injured"></i></span>
              <div class="min-w-0"><div class="rn-val" id="kPasien"><span class="skel"></span></div><div class="rn-label">Pasien dirujuk</div></div></div><div class="rn-sub" id="kPasienSub">&nbsp;</div></div></div>
            <div class="col-6 col-md-3"><div class="rn-kpi" title="Rujukan yang punya data faskes tujuan dari PCare"><div class="d-flex align-items-center gap-2 mb-1"><span class="rn-icon bg-success-subtle text-success"><i class="fas fa-hospital"></i></span>
              <div class="min-w-0"><div class="rn-val" id="kTujuan"><span class="skel"></span></div><div class="rn-label">Faskes tujuan tercatat</div></div></div><div class="rn-sub" id="kTujuanSub">&nbsp;</div></div></div>
          </div>

          <!-- GRAFIK -->
          <div class="row g-3 mb-3">
            <div class="col-xl-8"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="d-flex justify-content-between align-items-center mb-1"><div class="rn-sec" id="trenJudul">Tren rujukan</div><div class="small text-muted" id="trenInfo"></div></div>
              <div id="chTren" style="min-height:270px"></div></div></div></div>
            <div class="col-xl-4"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="rn-sec mb-1">Jenis rujukan</div><div id="chJenis" style="min-height:270px"></div></div></div></div>
            <div class="col-md-6"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="rn-sec mb-1">Faskes tujuan terbanyak</div><div id="chFaskes" style="min-height:250px"></div></div></div></div>
            <div class="col-md-6"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="rn-sec mb-1">Spesialis tujuan</div><div id="chSpesialis" style="min-height:250px"></div></div></div></div>
            <div class="col-md-6 col-xl-4"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="rn-sec mb-1">Diagnosis terbanyak</div><div id="chDiag" style="min-height:250px"></div></div></div></div>
            <div class="col-md-6 col-xl-4"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="rn-sec mb-1">Dokter perujuk</div><div id="chDokter" style="min-height:250px"></div></div></div></div>
            <div class="col-md-6 col-xl-4"><div class="card border-0 shadow-sm h-100 mb-0"><div class="card-body">
              <div class="rn-sec mb-1">Poli asal</div><div id="chPoli" style="min-height:250px"></div></div></div></div>
          </div>

          <!-- TABEL -->
          <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
              <div class="mb-2"><h6 class="fw-semibold mb-0">Data rujukan</h6><div class="small text-muted" id="tabelInfo"></div></div>
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 w-100" id="rnTable">
                  <thead><tr><th>Tanggal</th><th>Pasien</th><th>L/P · Umur</th><th>Poli</th><th>Dokter</th><th>Jenis</th><th>Faskes Tujuan</th><th>Spesialis</th><th>Rencana</th><th>Diagnosis</th><th>Jenis Bayar</th></tr></thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>
  <?php require 'library.php'; ?>
  <script>
    (function() {
      const API = 'controller/report/rujukanController.php';
      const PALET = ['#5d87ff', '#13deb9', '#ffae1f', '#fa896b', '#a855f7', '#539bff', '#14b8a6', '#f472b6', '#94a3b8', '#64748b', '#0ea5e9'];
      const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      const WJ = { vertikal: 'bg-danger-subtle text-danger', horizontal: 'bg-info-subtle text-info', aps: 'bg-warning-subtle text-warning', ranap: 'bg-primary-subtle text-primary', rme: 'bg-secondary-subtle text-secondary' };
      const $id = id => document.getElementById(id);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const fmt = n => Number(n || 0).toLocaleString('id-ID');
      const d1 = n => String(n).replace('.', ',');
      const ymd = d => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
      const tglIndo = s => { const t = String(s || '').split('-'); return t.length === 3 ? (+t[2]) + ' ' + BULAN[+t[1] - 1] + ' ' + t[0] : (t.length === 2 ? BULAN[+t[1] - 1] + ' ' + t[0] : s); };
      const KPI = ['kTotal', 'kRasio', 'kPasien', 'kTujuan'];
      let D = null, ctrl = null, seq = 0;
      const charts = {};

      function filter() {
        return { fromDate: $id('fromDate').value, toDate: $id('toDate').value, doctor: $id('doctorSelect').value, poli: $id('poliSelect').value, jenis: $id('jenisSelect').value };
      }
      function qs(f, extra) {
        const q = new URLSearchParams();
        Object.entries(Object.assign({}, f, extra || {})).forEach(([k, v]) => { if (v !== '' && v != null) q.set(k, v); });
        return q.toString();
      }
      function preset(p) {
        const n = new Date();
        let a = new Date(n), b = new Date(n);
        if (p === '7') a.setDate(a.getDate() - 6);
        else if (p === '30') a.setDate(a.getDate() - 29);
        else if (p === 'bulan') a = new Date(n.getFullYear(), n.getMonth(), 1);
        else if (p === 'bulanlalu') { a = new Date(n.getFullYear(), n.getMonth() - 1, 1); b = new Date(n.getFullYear(), n.getMonth(), 0); }
        else if (p === '3bulan') a = new Date(n.getFullYear(), n.getMonth() - 2, 1);
        else if (p === 'tahun') a = new Date(n.getFullYear(), 0, 1);
        return [ymd(a), ymd(b)];
      }
      function tandaiPreset() {
        const f = $id('fromDate').value, t = $id('toDate').value;
        document.querySelectorAll('[data-preset]').forEach(b => { const [a, z] = preset(b.dataset.preset); b.classList.toggle('active', a === f && z === t); });
      }

      let tunda;
      const muatNanti = () => { clearTimeout(tunda); tunda = setTimeout(muat, 250); };
      async function muat() {
        const f = filter(), err = $id('rnErr');
        if (!f.fromDate || !f.toDate) return;
        if (f.toDate < f.fromDate) { err.textContent = 'Tanggal "Sampai" lebih awal dari "Kunjungan dari".'; err.hidden = false; return; }
        if ((new Date(f.toDate) - new Date(f.fromDate)) / 864e5 + 1 > 366) { err.textContent = 'Rentang maksimal 366 hari.'; err.hidden = false; return; }
        err.hidden = true;
        tandaiPreset();
        try { history.replaceState(null, '', location.pathname + '?' + qs(f)); } catch (e) {}
        if (ctrl) ctrl.abort();
        ctrl = new AbortController();
        const ini = ++seq;
        sibuk(true);
        try {
          const r = await fetch(API + '?' + qs(f), { signal: ctrl.signal, credentials: 'same-origin', cache: 'no-store' });
          const j = await r.json().catch(() => null);
          if (ini !== seq) return;
          if (!r.ok || !j || j.status !== 'success') throw new Error((j && j.message) || 'Gagal memuat laporan (HTTP ' + r.status + ').');
          D = j;
          isiOpsi(j.opsi, f);
          tampil();
        } catch (e) {
          if (e.name === 'AbortError' || ini !== seq) return;
          D = null;
          tabel.clear().draw();
          $id('rnTable').querySelector('tbody').innerHTML = `<tr><td colspan="11" class="text-center text-danger py-5"><i class="fas fa-exclamation-circle fa-2x d-block mb-2"></i>${esc(e.message)}<div class="mt-2"><button class="btn btn-sm btn-primary" id="rnRetry">Coba lagi</button></div></td></tr>`;
          $id('rnRetry').onclick = muat;
          KPI.forEach(id => $id(id).textContent = '-');
          $id('btnExcel').disabled = true;
        } finally {
          if (ini === seq) sibuk(false);
        }
      }
      function sibuk(on) {
        const bar = $id('rnBar');
        if (on) { bar.style.opacity = 1; bar.style.width = '70%'; } else { bar.style.width = '100%'; setTimeout(() => { bar.style.opacity = 0; bar.style.width = 0; }, 300); }
        document.querySelectorAll('.rn-kpi, [id^=ch]').forEach(el => el.classList.toggle('rn-loading', on));
      }
      function isiOpsi(o, f) {
        if (!o) return;
        const set = (id, list, semua, val) => {
          const sel = $id(id), ada = list.some(x => String(x.v) === String(val));
          sel.innerHTML = `<option value="">${semua}</option>` + list.map(x => `<option value="${esc(x.v)}">${esc(x.t)}</option>`).join('') + (val && !ada ? `<option value="${esc(val)}">${esc(val)}</option>` : '');
          sel.value = val || '';
        };
        set('doctorSelect', o.dokter.map(d => ({ v: d, t: d })), 'Semua dokter', f.doctor);
        set('poliSelect', o.poli.map(d => ({ v: d, t: d })), 'Semua poli', f.poli);
        set('jenisSelect', Object.entries(o.jenis).map(([v, t]) => ({ v, t })), 'Semua jenis', f.jenis);
      }

      function tampil() {
        const r = D.ringkasan, f = D.filter;
        $id('rnPeriode').innerHTML = '<i class="far fa-calendar me-1"></i>Kunjungan ' + esc(tglIndo(f.from)) + (f.from !== f.to ? ' – ' + esc(tglIndo(f.to)) : '') + ' · ' + f.hari + ' hari · ' + esc(f.label);
        $id('kTotal').textContent = fmt(r.total);
        $id('kTotalSub').textContent = 'Rata-rata ' + d1(Math.round(r.total / Math.max(1, f.hari) * 10) / 10) + ' / hari';
        $id('kRasio').textContent = r.rasio === null ? '-' : d1(r.rasio) + '%';
        $id('kRasioSub').textContent = 'dari ' + fmt(r.kunjungan) + ' kunjungan' + (f.jenis ? ' (jenis terpilih)' : '');
        $id('kPasien').textContent = fmt(r.pasien);
        $id('kPasienSub').textContent = r.total > r.pasien ? fmt(r.total - r.pasien) + ' rujukan berulang' : 'Tanpa rujukan berulang';
        $id('kTujuan').textContent = fmt(r.tujuan_tercatat);
        $id('kTujuanSub').textContent = r.total ? Math.round(r.tujuan_tercatat / r.total * 100) + '% punya data PCare' : ' ';
        grafik(r);
        isiTabel();
        $id('btnExcel').disabled = !r.total;
      }

      function chart(id, opt) {
        const el = $id(id);
        if (typeof ApexCharts === 'undefined') { el.innerHTML = '<div class="text-center text-muted small py-5">Grafik tidak tersedia.</div>'; return; }
        if (charts[id]) { charts[id].updateOptions(opt, true, false); return; }
        charts[id] = new ApexCharts(el, Object.assign({}, opt, { chart: Object.assign({ fontFamily: 'inherit', toolbar: { show: false }, animations: { enabled: false }, parentHeightOffset: 0 }, opt.chart) }));
        charts[id].render();
      }
      const kosong = { noData: { text: 'Tidak ada data', style: { color: '#98a2b3' } } };
      const grid = { borderColor: '#eef1f4', strokeDashArray: 3 };
      const barH = (id, data, warna) => chart(id, Object.assign({}, kosong, {
        chart: { type: 'bar', height: Math.max(250, data.length * 28 + 30) },
        series: [{ name: 'Rujukan', data: data.map(d => d.jumlah) }],
        xaxis: { categories: data.map(d => d.nama.length > 34 ? d.nama.slice(0, 33) + '…' : d.nama), tickAmount: Math.min(5, Math.max(1, ...data.map(d => d.jumlah))), labels: { formatter: v => Number.isInteger(+v) ? fmt(v) : '' } },
        yaxis: { labels: { maxWidth: 210, style: { fontSize: '11px' } } },
        plotOptions: { bar: { horizontal: true, barHeight: '62%', borderRadius: 3, distributed: !warna } },
        colors: warna ? [warna] : PALET, legend: { show: false },
        dataLabels: { enabled: true, formatter: v => fmt(v), style: { fontSize: '10px' } }, grid,
        tooltip: { y: { formatter: v => fmt(v) } }
      }));

      function grafik(r) {
        const t = r.tren;
        const lab = t.map(x => r.periode === 'hari' ? (+x.t.slice(8)) + ' ' + BULAN[+x.t.slice(5, 7) - 1] : tglIndo(x.t));
        $id('trenJudul').textContent = 'Tren rujukan (' + (r.periode === 'hari' ? 'harian' : 'bulanan') + ')';
        const puncak = t.reduce((m, x) => x.n > m.n ? x : m, { n: 0, t: null });
        $id('trenInfo').textContent = puncak.t ? 'Terbanyak ' + fmt(puncak.n) + ' pada ' + tglIndo(puncak.t) : '';
        chart('chTren', Object.assign({}, kosong, {
          chart: { type: 'bar', height: 270 },
          series: [{ name: 'Rujukan', data: r.total ? t.map(x => x.n) : [] }],
          colors: ['#ffae1f'],
          xaxis: { categories: lab, labels: { rotate: -45, hideOverlappingLabels: true, style: { fontSize: '10px' } }, tickAmount: Math.min(t.length, 16) },
          yaxis: { labels: { formatter: v => fmt(Math.round(v)) } },
          plotOptions: { bar: { columnWidth: t.length > 40 ? '85%' : '60%', borderRadius: 2 } },
          dataLabels: { enabled: false }, grid, tooltip: { y: { formatter: v => fmt(v) } }
        }));
        const jenis = r.jenis.filter(j => j.jumlah);
        chart('chJenis', Object.assign({}, kosong, {
          chart: { type: 'donut', height: 270 },
          series: jenis.map(d => d.jumlah), labels: jenis.map(d => d.nama), colors: PALET,
          legend: { position: 'bottom', fontSize: '11px' }, dataLabels: { formatter: v => Math.round(v) + '%' },
          plotOptions: { pie: { donut: { size: '62%', labels: { show: true, total: { show: true, label: 'Rujukan', formatter: w => fmt(w.globals.seriesTotals.reduce((a, b) => a + b, 0)) } } } } },
          tooltip: { y: { formatter: v => fmt(v) } }
        }));
        barH('chFaskes', r.faskes, '#13deb9');
        barH('chSpesialis', r.spesialis, '#539bff');
        barH('chDiag', r.diagnosa, '#a855f7');
        barH('chDokter', r.dokter);
        barH('chPoli', r.poli, '#fa896b');
      }

      const jq = window.jQuery;
      const tabel = jq('#rnTable').DataTable({
        data: [], deferRender: true, pageLength: 25, lengthMenu: [5, 10, 25, 50, 100, 250], order: [[0, 'desc']], autoWidth: false,
        language: { search: 'Cari:', lengthMenu: 'Tampil _MENU_', info: '_START_–_END_ dari _TOTAL_ rujukan', infoEmpty: '0 rujukan', infoFiltered: '(disaring dari _MAX_)', zeroRecords: 'Tidak ada data yang cocok', emptyTable: 'Tidak ada rujukan pada periode ini', paginate: { previous: '‹', next: '›' } },
        columns: [
          { data: 'urut', render: (d, t, r) => t === 'display' ? `<span class="fw-semibold">${esc(tglIndo(r.tanggal))}</span> <span class="small text-muted">${esc(r.jam)}</span>` : d },
          { data: 'nama', render: (d, t, r) => t === 'display' ? `<div class="fw-semibold">${esc(d)}</div><div class="small text-muted">${esc(r.rm || '-')}${r.noKartu ? ' · ' + esc(r.noKartu) : ''}</div>` : d + ' ' + r.rm + ' ' + r.noKartu },
          { data: 'umur', render: (d, t, r) => t === 'display' ? esc(r.gender) + ' · ' + (d ?? '-') : (d ?? -1) },
          { data: 'poli', render: (d, t) => t === 'display' ? (d ? esc(d) : '<span class="text-muted">-</span>') : d },
          { data: 'dokter', render: (d, t) => t === 'display' ? esc(d) : d },
          { data: 'jenis_label', render: (d, t, r) => t === 'display' ? `<span class="rn-badge ${WJ[r.jenis] || ''}">${esc(d)}</span>` : d },
          { data: 'tujuan', render: (d, t, r) => t === 'display' ? (d || r.kdppk ? `${esc(d || '-')}${r.kdppk ? '<div class="small text-muted">' + esc(r.kdppk) + '</div>' : ''}` : '<span class="text-muted">-</span>') : d + ' ' + r.kdppk },
          { data: 'spesialis', render: (d, t) => t === 'display' ? (d ? esc(d) : '<span class="text-muted">-</span>') : d },
          { data: 'rencana', render: (d, t) => t === 'display' ? (d ? esc(tglIndo(d)) : '<span class="text-muted">-</span>') : (d || '') },
          { data: 'diag_kode', render: (d, t, r) => t === 'display' ? (d ? `<span class="fw-semibold">${esc(d)}</span>${r.diag_nama ? ' <span class="small">' + esc(r.diag_nama) + '</span>' : ''}` : '<span class="text-muted">-</span>') : d + ' ' + r.diag_nama },
          { data: 'bayar', render: (d, t) => t === 'display' ? (d ? esc(d) : '<span class="text-muted">-</span>') : d }
        ]
      });
      function isiTabel() {
        const k = D.kolom;
        const rows = D.data.map(a => { const o = {}; k.forEach((c, i) => o[c] = a[i]); o.urut = o.tanggal + ' ' + o.jam; return o; });
        tabel.clear().rows.add(rows).draw();
        $id('tabelInfo').textContent = fmt(rows.length) + ' rujukan · faskes tujuan, spesialis & rencana dari data PCare (jika ada)';
      }

      $id('btnExcel').addEventListener('click', () => {
        const btn = $id('btnExcel'), label = btn.innerHTML, token = Date.now().toString(36);
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan…';
        const selesai = () => { clearInterval(cek); btn.innerHTML = label; btn.disabled = !(D && D.ringkasan.total); };
        const cek = setInterval(() => { if (document.cookie.includes('rj_unduh=' + token)) selesai(); }, 500);
        setTimeout(selesai, 120000);
        const ifr = document.createElement('iframe');
        ifr.hidden = true;
        ifr.addEventListener('load', () => {
          if (document.cookie.includes('rj_unduh=' + token)) return;
          let pesan = '';
          try { pesan = (ifr.contentDocument.body.innerText || '').trim().slice(0, 300); } catch (e) {}
          selesai();
          Swal.fire('Export gagal', pesan || 'Server tidak mengirim file Excel.', 'error');
        });
        ifr.src = 'module/report/export_rujukan.php?' + qs(filter(), { token });
        document.body.appendChild(ifr);
        setTimeout(() => ifr.remove(), 130000);
      });

      document.querySelectorAll('[data-preset]').forEach(b => b.addEventListener('click', () => {
        const [a, z] = preset(b.dataset.preset);
        $id('fromDate').value = a; $id('toDate').value = z;
        muat();
      }));
      ['fromDate', 'toDate'].forEach(id => $id(id).addEventListener('change', muatNanti));
      ['doctorSelect', 'poliSelect', 'jenisSelect'].forEach(id => $id(id).addEventListener('change', muat));
      $id('btnReset').addEventListener('click', () => {
        const [a, z] = preset('bulan');
        $id('fromDate').value = a; $id('toDate').value = z;
        ['doctorSelect', 'poliSelect', 'jenisSelect'].forEach(id => $id(id).value = '');
        muat();
      });

      const u = new URLSearchParams(location.search);
      const [a, z] = preset('bulan');
      $id('fromDate').value = u.get('fromDate') || a;
      $id('toDate').value = u.get('toDate') || z;
      ['doctor:doctorSelect', 'poli:poliSelect', 'jenis:jenisSelect'].forEach(p => {
        const [k, id] = p.split(':');
        if (u.get(k)) $id(id).innerHTML = `<option value="${esc(u.get(k))}" selected>${esc(u.get(k))}</option>`;
      });
      muat();
    })();
  </script>
</body>

</html>
