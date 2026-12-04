<?php
/**
 * Laporan Detail Kunjungan: tanggal, pasien, no. BPJS, anamnesa, tanda vital, diagnosa, terapi obat per kunjungan.
 * Data: controller/report/kunjunganDetailController.php · Export: module/report/export_kunjungan_detail.php
 */
$title = 'Laporan Detail Kunjungan';
require '../../controller/view.php';
session_write_close();
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <style>
    @keyframes kd-spin { to { transform: rotate(360deg); } }
    .kd .spin { display: inline-block; animation: kd-spin 1s linear infinite; }
    .kd .kartu { background: #fff; border: 1px solid #e5eaef; border-radius: 14px; padding: 16px 18px; }
    .kd .sub { font-size: .76rem; color: #475569; }
    .kd-ikon { width: 40px; height: 40px; border-radius: 10px; display: inline-flex; align-items: center; justify-content: center; font-size: 1.15rem; flex-shrink: 0; }
    .kd-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 10px; }
    .kd-filter label { font-size: .72rem; color: #475569; display: block; margin-bottom: 2px; }
    .kd-filter .form-control, .kd-filter .form-select { font-size: .84rem; height: 34px; padding-top: 4px; padding-bottom: 4px; }
    .kd-cepat .btn { font-size: .78rem; padding: 6px 10px; background: #fff; border: 1px solid #cbd5e1; color: #1f2937; font-weight: 600; }
    .kd-cepat .btn:hover { background: #f1f5f9; }
    .kd-cepat .btn.active, .kd-cepat .btn.active:hover { background: #1e293b; border-color: #1e293b; color: #fff; }
    .kd-kpi { background: #fff; border: 1px solid #e5eaef; border-radius: 14px; padding: 12px 14px; height: 100%; }
    .kd-kpi .l { font-size: .75rem; color: #475569; font-weight: 600; display: flex; gap: 6px; align-items: center; }
    .kd-kpi .l i { font-size: 1rem; color: #64748b; }
    .kd-kpi .n { font-size: 1.4rem; font-weight: 800; color: #0f172a; line-height: 1.2; margin-top: 4px; font-variant-numeric: tabular-nums; }
    .kd-kpi .d { font-size: .74rem; color: #475569; margin-top: 2px; }
    #tblKd { font-size: .8rem; }
    #tblKd thead th { font-size: .7rem; text-transform: uppercase; letter-spacing: .03em; color: #475569; font-weight: 600; white-space: nowrap; background: #f8fafc; }
    #tblKd td { vertical-align: top; padding-left: 8px; padding-right: 8px; }
    #tblKd thead th { padding-left: 8px; padding-right: 8px; }
    #tblKd .nw { white-space: nowrap; }
    .kd-pot { display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; min-width: 130px; max-width: 210px; white-space: pre-line; }
    .kd-vital { display: flex; flex-wrap: wrap; gap: 3px; min-width: 130px; max-width: 160px; }
    .kd-vital span { background: #f1f5f9; border-radius: 5px; padding: 1px 6px; font-size: .72rem; color: #334155; white-space: nowrap; }
    .kd-vital span b { color: #0f172a; }
    .kd-bpjs { display: inline-block; white-space: nowrap; font-size: .7rem; font-weight: 700; border-radius: 5px; padding: 0 6px; background: #dcfce7; color: #166534; }
    .kd-kosong { color: #94a3b8; }
    .kd-memuat { opacity: .55; pointer-events: none; }
    .kd-b { font-size: .76rem; font-weight: 600; padding: 3px 9px; border-radius: 6px; border: 1px solid #1e293b; background: #1e293b; color: #fff; display: inline-flex; gap: 4px; align-items: center; }
    .kd-b:hover { background: #0f172a; color: #fff; }
    .kd-det h6 { font-size: .74rem; text-transform: uppercase; letter-spacing: .05em; color: #0f766e; font-weight: 700; margin: 14px 0 6px; }
    .kd-det table { width: 100%; font-size: .84rem; }
    .kd-det td { padding: 4px 8px; border-bottom: 1px solid #eef1f5; vertical-align: top; }
    .kd-det td:first-child { color: #64748b; width: 34%; }
    .kd-det .isi { white-space: pre-line; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require 'sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require 'navbar.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid kd">

          <div class="kartu mb-3">
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
              <span class="kd-ikon bg-primary-subtle text-primary"><i class="ti ti-report-medical"></i></span>
              <div class="flex-grow-1" style="min-width:0">
                <h5 class="fw-semibold mb-0">Laporan Detail Kunjungan</h5>
                <div class="sub"><span id="kdPeriode">-</span> · <span id="kdUpdate">memuat…</span></div>
              </div>
              <button type="button" class="btn btn-sm btn-success" id="btnExcel" disabled><i class="ti ti-file-spreadsheet me-1"></i>Download Excel</button>
            </div>
            <div class="kd-filter">
              <div>
                <label>Periode (tanggal kunjungan)</label>
                <div class="btn-group kd-cepat" id="kdCepat">
                  <button type="button" class="btn" data-r="hari">Hari ini</button>
                  <button type="button" class="btn" data-r="minggu">Minggu ini</button>
                  <button type="button" class="btn" data-r="minggulalu">Minggu lalu</button>
                  <button type="button" class="btn" data-r="7">7 hari</button>
                  <button type="button" class="btn" data-r="bulan">Bulan ini</button>
                </div>
              </div>
              <div><label for="kdDari">Dari</label><input type="date" id="kdDari" class="form-control"></div>
              <div><label for="kdSampai">Sampai</label><input type="date" id="kdSampai" class="form-control"></div>
              <div>
                <label for="kdStatus">Status</label>
                <select id="kdStatus" class="form-select" style="min-width:130px">
                  <option value="">Semua (tanpa batal)</option>
                  <option value="selesai">Selesai</option>
                  <option value="proses">Belum selesai</option>
                  <option value="batal">Batal</option>
                </select>
              </div>
              <div><label for="kdPoli">Poli</label><select id="kdPoli" class="form-select" style="min-width:140px"><option value="">Semua</option></select></div>
              <div><label for="kdDokter">Dokter</label><select id="kdDokter" class="form-select" style="min-width:170px"><option value="">Semua</option></select></div>
              <div><label for="kdPenjamin">Penjamin</label><select id="kdPenjamin" class="form-select" style="min-width:140px"><option value="">Semua</option></select></div>
              <button type="button" class="btn btn-dark btn-sm" id="btnTerapkan" style="height:34px"><i class="ti ti-filter me-1"></i>Tampilkan</button>
            </div>
          </div>

          <div id="kdIsi">
            <div class="row g-3 mb-3">
              <div class="col-6 col-xl-2"><div class="kd-kpi"><div class="l"><i class="ti ti-stethoscope"></i>Kunjungan</div><div class="n" id="kKunj">-</div><div class="d" id="kKunjD">&nbsp;</div></div></div>
              <div class="col-6 col-xl-2"><div class="kd-kpi"><div class="l"><i class="ti ti-users"></i>Pasien</div><div class="n" id="kPasien">-</div><div class="d">pasien unik</div></div></div>
              <div class="col-6 col-xl-2"><div class="kd-kpi"><div class="l"><i class="ti ti-id-badge-2"></i>BPJS</div><div class="n" id="kBpjs">-</div><div class="d" id="kBpjsD">&nbsp;</div></div></div>
              <div class="col-6 col-xl-2"><div class="kd-kpi"><div class="l"><i class="ti ti-heartbeat"></i>Tanda vital terisi</div><div class="n" id="kTtv">-</div><div class="d" id="kTtvD">&nbsp;</div></div></div>
              <div class="col-6 col-xl-2"><div class="kd-kpi"><div class="l"><i class="ti ti-clipboard-heart"></i>Diagnosa terisi</div><div class="n" id="kDiag">-</div><div class="d" id="kDiagD">&nbsp;</div></div></div>
              <div class="col-6 col-xl-2"><div class="kd-kpi"><div class="l"><i class="ti ti-pill"></i>Dengan resep</div><div class="n" id="kObat">-</div><div class="d" id="kObatD">&nbsp;</div></div></div>
            </div>

            <div class="kartu mb-3">
              <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div><h6 class="fw-bold mb-0">Rincian kunjungan</h6><div class="sub" id="detailSub">-</div></div>
                <input type="search" id="kdCari" class="form-control form-control-sm" placeholder="Cari nama / RM / BPJS / diagnosa / obat" style="max-width:300px">
              </div>
              <div class="table-responsive">
                <table class="table table-hover mb-0 w-100" id="tblKd">
                  <thead>
                    <tr>
                      <th style="width:1%"></th>
                      <th>Tanggal</th>
                      <th>Pasien</th>
                      <th>Poli / dokter</th>
                      <th>Anamnesa</th>
                      <th>Tanda vital</th>
                      <th>Diagnosa</th>
                      <th>Terapi obat</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <div class="modal fade" id="mdDetail" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <div><h5 class="modal-title mb-0" id="mdJudul">Detail kunjungan</h5><div class="sub" id="mdSub"></div></div>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
        </div>
        <div class="modal-body kd-det" id="mdIsi"></div>
      </div>
    </div>
  </div>

  <?php require 'library.php'; ?>
  <script>
    (function() {
      "use strict";
      const API = 'controller/report/kunjunganDetailController.php';
      const KUNCI = 'laporanKunjunganDetail.filter';
      const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
      const HARI_INI = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });
      const $id = id => document.getElementById(id);
      const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
      const ang = n => Number(n || 0).toLocaleString('id-ID');
      const pct = (a, b) => b ? Math.round(a / b * 100) + '%' : '0%';
      const tglID = d => { const [y, m, h] = String(d).split('-'); return `${+h} ${BULAN[+m - 1]} ${y}`; };
      const geser = (ymd, n) => { const d = new Date(ymd + 'T12:00:00'); d.setDate(d.getDate() + n); return d.toISOString().slice(0, 10); };
      const senin = ymd => { const d = new Date(ymd + 'T12:00:00'); return geser(ymd, -((d.getDay() + 6) % 7)); };
      function rentang(r) {
        if (r === 'hari') return [HARI_INI, HARI_INI];
        if (r === 'minggu') return [senin(HARI_INI), HARI_INI];
        if (r === 'minggulalu') { const s = geser(senin(HARI_INI), -7); return [s, geser(s, 6)]; }
        if (r === '7') return [geser(HARI_INI, -6), HARI_INI];
        return [HARI_INI.slice(0, 8) + '01', HARI_INI];
      }

      let f = { from: senin(HARI_INI), to: HARI_INI, status: '', poli: '', dokter: '', penjamin: '' };
      try { const s = JSON.parse(localStorage.getItem(KUNCI) || 'null'); if (s && s.f) { Object.assign(f, s.f); if (s.hari !== HARI_INI) { f.from = senin(HARI_INI); f.to = HARI_INI; } } } catch (e) {}
      const simpan = () => { try { localStorage.setItem(KUNCI, JSON.stringify({ hari: HARI_INI, f })); } catch (e) {} };
      $id('kdDari').value = f.from; $id('kdSampai').value = f.to; $id('kdStatus').value = f.status;
      $id('kdDari').max = $id('kdSampai').max = HARI_INI;
      const qs = tambah => new URLSearchParams(Object.assign({ from: f.from, to: f.to, status: f.status, poli: f.poli, dokter: f.dokter, penjamin: f.penjamin }, tambah || {})).toString();
      const tandai = () => document.querySelectorAll('#kdCepat .btn').forEach(b => { const r = rentang(b.dataset.r); b.classList.toggle('active', r[0] === f.from && r[1] === f.to); });

      const kosong = '<span class="kd-kosong">-</span>';
      const pot = v => v ? `<div class="kd-pot" title="${esc(v)}">${esc(v)}</div>` : kosong;
      function vital(r) {
        const v = [['TD', r.td], ['N', r.nadi], ['RR', r.rr], ['S', r.suhu ? r.suhu + '°' : ''], ['SpO₂', r.spo2 ? r.spo2 + '%' : ''], ['BB', r.bb], ['TB', r.tb]].filter(x => x[1]);
        return v.length ? `<div class="kd-vital">${v.map(x => `<span>${x[0]} <b>${esc(x[1])}</b></span>`).join('')}</div>` : kosong;
      }

      const table = $('#tblKd').DataTable({
        data: [], deferRender: true, order: [[1, 'asc']], pageLength: 25, lengthMenu: [5, 10, 25, 50, 100, 250],
        dom: 'rt<"d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3"ilp>',
        language: { thousands: '.', info: '_START_–_END_ dari _TOTAL_ kunjungan', infoEmpty: '0 kunjungan', infoFiltered: '(disaring dari _MAX_)', lengthMenu: '_MENU_ / halaman',
          zeroRecords: '<div class="text-center sub p-3">Tidak ada kunjungan yang cocok.</div>', emptyTable: '<div class="text-center sub p-3">Belum ada kunjungan pada periode ini.</div>', paginate: { previous: '‹', next: '›' } },
        columns: [
          { data: null, orderable: false, render: (r, t, x, m) => t !== 'display' ? '' : `<button type="button" class="kd-b" data-i="${m.row}"><i class="ti ti-eye"></i>Detail</button>` },
          { data: null, className: 'nw', render: (r, t) => t !== 'display' ? `${r.tanggal} ${r.jam}` : `${esc(tglID(r.tanggal))}<div class="sub">${esc(r.jam || '')} · ${esc(r.status)}</div>` },
          { data: null, render: (r, t) => t !== 'display' ? `${r.pasien} ${r.nomor_rm} ${r.bpjs} ${r.nik}` :
              `<div class="fw-semibold nw">${esc(r.pasien)}</div><div class="sub nw">RM ${esc(r.nomor_rm || '-')}${r.jk || r.usia ? ' · ' + esc([r.jk, r.usia].filter(Boolean).join(', ')) : ''}</div>`
              + (r.bpjs ? `<span class="kd-bpjs">BPJS ${esc(r.bpjs)}</span>` : '') },
          { data: null, render: (r, t) => t !== 'display' ? `${r.poli} ${r.dokter} ${r.penjamin}` : `<div class="nw">${esc(r.poli || '-')}</div><div class="sub nw">${esc(r.dokter || '-')}</div><div class="sub nw">${esc(r.penjamin)}</div>` },
          { data: null, orderable: false, render: (r, t) => t !== 'display' ? `${r.keluhan} ${r.pemeriksaan_fisik}` : pot(r.keluhan) },
          { data: null, orderable: false, render: (r, t) => t !== 'display' ? '' : vital(r) },
          { data: null, render: (r, t) => t !== 'display' ? `${r.diagnosa} ${r.diagnosa_sekunder}` : pot([r.diagnosa, r.diagnosa_sekunder].filter(Boolean).join('\n')) },
          { data: null, orderable: false, render: (r, t) => t !== 'display' ? `${r.obat} ${r.terapi}` : pot(r.obat || r.terapi) },
        ],
      });
      let tCari;
      $id('kdCari').addEventListener('input', function() { clearTimeout(tCari); tCari = setTimeout(() => table.search(this.value).draw(), 200); });

      // detail lengkap satu kunjungan
      const modal = new bootstrap.Modal($id('mdDetail'));
      const barisDet = (l, v) => `<tr><td>${esc(l)}</td><td class="isi">${v ? esc(v) : kosong}</td></tr>`;
      $('#tblKd tbody').on('click', 'button.kd-b', function() {
        const r = table.row(this.closest('tr')).data();
        if (!r) return;
        $id('mdJudul').textContent = r.pasien;
        $id('mdSub').textContent = `${tglID(r.tanggal)} ${r.jam || ''} · ${r.visit_ID}`;
        $id('mdIsi').innerHTML =
          '<h6>Pasien &amp; kunjungan</h6><table>' + [['No. RM', r.nomor_rm], ['No. BPJS', r.bpjs], ['NIK', r.nik], ['Jenis kelamin / usia', [r.jk, r.usia].filter(Boolean).join(', ')],
            ['Tanggal lahir', r.tgl_lahir ? tglID(r.tgl_lahir) : ''], ['Alamat', r.alamat], ['Poli', r.poli], ['Dokter', r.dokter], ['Penjamin', r.penjamin], ['Status', r.status]].map(x => barisDet(...x)).join('') + '</table>'
          + '<h6>Anamnesa &amp; pemeriksaan</h6><table>' + [['Keluhan / anamnesa', r.keluhan], ['Riwayat penyakit sekarang', r.rps], ['Riwayat penyakit dahulu', r.rpd], ['Alergi', r.alergi], ['Pemeriksaan fisik', r.pemeriksaan_fisik]].map(x => barisDet(...x)).join('') + '</table>'
          + '<h6>Tanda vital</h6><table>' + [['Tekanan darah', r.td ? r.td + ' mmHg' : ''], ['Nadi', r.nadi ? r.nadi + ' x/menit' : ''], ['Respirasi', r.rr ? r.rr + ' x/menit' : ''], ['Suhu', r.suhu ? r.suhu + ' °C' : ''],
            ['SpO₂', r.spo2 ? r.spo2 + ' %' : ''], ['Berat / tinggi badan', [r.bb ? r.bb + ' kg' : '', r.tb ? r.tb + ' cm' : ''].filter(Boolean).join(' / ')], ['Lingkar perut', r.lp ? r.lp + ' cm' : ''], ['IMT', r.imt]].map(x => barisDet(...x)).join('') + '</table>'
          + '<h6>Diagnosa &amp; terapi</h6><table>' + [['Diagnosa utama', r.diagnosa], ['Diagnosa sekunder', r.diagnosa_sekunder], ['Terapi obat', r.obat], ['Terapi / tindakan', r.terapi], ['Status pulang / tindak lanjut', r.tindak_lanjut]].map(x => barisDet(...x)).join('') + '</table>';
        modal.show();
      });

      function isiOpsi(sel, items, nilai) {
        const ada = items.some(o => o.id === nilai);
        $id(sel).innerHTML = '<option value="">Semua</option>' + (nilai && !ada ? `<option value="${esc(nilai)}">${esc(nilai)}</option>` : '') + items.map(o => `<option value="${esc(o.id)}">${esc(o.nama)}</option>`).join('');
        $id(sel).value = nilai;
      }
      let sibuk = false, opsiAda = false;

      async function muat() {
        const d = $id('kdDari').value || HARI_INI, s = $id('kdSampai').value || d;
        if (s < d) return Swal.fire('Tanggal tidak valid', '"Sampai" tidak boleh sebelum "Dari".', 'warning');
        if ((new Date(s) - new Date(d)) / 864e5 > 30) return Swal.fire('Rentang terlalu panjang', 'Maksimal 31 hari. Untuk data mingguan pilih "Minggu ini" / "Minggu lalu".', 'warning');
        if (sibuk) return;
        sibuk = true;
        Object.assign(f, { from: d, to: s, status: $id('kdStatus').value });
        if (opsiAda) Object.assign(f, { poli: $id('kdPoli').value, dokter: $id('kdDokter').value, penjamin: $id('kdPenjamin').value });
        simpan(); tandai();
        $id('kdIsi').classList.add('kd-memuat');
        $id('btnTerapkan').innerHTML = '<i class="ti ti-loader-2 spin me-1"></i>Memuat';
        try {
          const r = await fetch(API + '?' + qs(opsiAda ? {} : { opsi: 1 }), { credentials: 'same-origin' });
          const j = await r.json().catch(() => ({}));
          if (!r.ok || j.status !== 'success') throw new Error(j.message || 'Server tidak merespon (' + r.status + ').');
          if (j.opsi) {
            opsiAda = true;
            isiOpsi('kdPoli', j.opsi.poli.map(x => ({ id: x, nama: x })), f.poli);
            isiOpsi('kdDokter', j.opsi.dokter.map(x => ({ id: x, nama: x })), f.dokter);
            isiOpsi('kdPenjamin', j.opsi.penjamin, f.penjamin);
          }
          render(j);
          $id('kdUpdate').textContent = 'diperbarui ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
        } catch (e) {
          $id('kdUpdate').textContent = 'gagal memuat';
          Swal.fire('Gagal memuat laporan', e.message, 'error');
        } finally {
          sibuk = false;
          $id('kdIsi').classList.remove('kd-memuat');
          $id('btnTerapkan').innerHTML = '<i class="ti ti-filter me-1"></i>Tampilkan';
        }
      }

      function render(j) {
        const k = j.ringkasan, p = j.periode;
        $id('kdPeriode').textContent = p.from === p.to ? tglID(p.from) : `${tglID(p.from)} – ${tglID(p.to)}`;
        $id('btnExcel').disabled = !k.kunjungan;
        $id('kKunj').textContent = ang(k.kunjungan);
        const hari = Math.round((new Date(p.to) - new Date(p.from)) / 864e5) + 1;
        $id('kKunjD').textContent = `${hari} hari · rata-rata ${ang(Math.round(k.kunjungan / hari * 10) / 10)}/hari`;
        $id('kPasien').textContent = ang(k.pasien);
        $id('kBpjs').textContent = ang(k.bpjs); $id('kBpjsD').textContent = pct(k.bpjs, k.kunjungan) + ' dari kunjungan';
        $id('kTtv').textContent = pct(k.ttv, k.kunjungan); $id('kTtvD').textContent = `${ang(k.ttv)} kunjungan`;
        $id('kDiag').textContent = pct(k.diagnosa, k.kunjungan); $id('kDiagD').textContent = `${ang(k.diagnosa)} kunjungan`;
        $id('kObat').textContent = pct(k.obat, k.kunjungan); $id('kObatD').textContent = `${ang(k.obat)} kunjungan`;
        $id('detailSub').textContent = j.data_total > j.data.length
          ? `Menampilkan ${ang(j.data.length)} kunjungan terbaru dari ${ang(j.data_total)} — unduh Excel untuk data lengkap`
          : `${ang(j.data_total)} kunjungan · klik Detail untuk data lengkap per kunjungan`;
        table.clear().rows.add(j.data).draw();
      }

      $id('btnExcel').addEventListener('click', function() {
        const btn = this, token = Date.now().toString(36), label = btn.innerHTML;
        btn.disabled = true; btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan…';
        const selesai = () => { clearInterval(cek); btn.innerHTML = label; btn.disabled = false; };
        const cek = setInterval(() => { if (document.cookie.includes('kd_unduh=' + token)) selesai(); }, 500);
        setTimeout(selesai, 120000);
        const ifr = document.createElement('iframe');
        ifr.hidden = true;
        ifr.addEventListener('load', () => {
          let pesan = ''; try { pesan = (ifr.contentDocument.body.innerText || '').trim().slice(0, 300); } catch (e) {}
          if (document.cookie.includes('kd_unduh=' + token)) return;
          selesai(); Swal.fire('Export gagal', pesan || 'Server tidak mengirim file Excel.', 'error');
        });
        ifr.src = 'module/report/export_kunjungan_detail.php?' + qs({ token });
        document.body.appendChild(ifr);
        setTimeout(() => ifr.remove(), 130000);
      });

      document.querySelectorAll('#kdCepat .btn').forEach(b => b.addEventListener('click', () => { const r = rentang(b.dataset.r); $id('kdDari').value = r[0]; $id('kdSampai').value = r[1]; muat(); }));
      $id('btnTerapkan').addEventListener('click', muat);
      ['kdStatus', 'kdPoli', 'kdDokter', 'kdPenjamin'].forEach(i => $id(i).addEventListener('change', muat));
      ['kdDari', 'kdSampai'].forEach(i => $id(i).addEventListener('keydown', e => { if (e.key === 'Enter') muat(); }));

      tandai();
      muat();
    })();
  </script>
</body>

</html>
