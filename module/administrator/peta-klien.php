<?php
$title = 'Peta Klien';
require '../../controller/view.php';

// Data semua faskes: hanya superadmin/administrator.
if (!isset($_SESSION['uid_user']) || !in_array($_SESSION['roles'] ?? '', ['superadmin', 'administrator'], true)) {
  header('Location: ../../');
  exit;
}
?>
<!doctype html>
<html lang="id">

<head>
  <base href="../../">
  <?php require '../../assets/template/head.php'; ?>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin="">
  <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" crossorigin="">
  <style>
    .pk-kpi { border: 0; border-radius: 14px; }
    .pk-kpi .ico { width: 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; }
    .pk-kpi .angka { font-size: 1.45rem; font-weight: 700; line-height: 1.1; color: #111827; }
    .pk-kpi .ket { font-size: .78rem; color: #6b7280; }
    #pkPeta { height: 600px; border-radius: 14px; z-index: 0; }
    /* pin klinik: SVG berwarna + salib medis, bayangan agar menonjol di atas peta */
    .pk-pin { filter: drop-shadow(0 3px 3px rgba(0, 0, 0, .35)); transition: transform .15s; transform-origin: 50% 100%; }
    .pk-pin:hover { transform: scale(1.2); }
    .pk-pin.aktif svg { animation: pkMuncul .35s ease-out both; }
    @keyframes pkMuncul { from { transform: translateY(-10px); opacity: 0; } }
    /* gelembung kelompok */
    .pk-klaster { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
      background: rgba(93, 135, 255, .28); }
    .pk-klaster b { width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
      background: #4f46e5; color: #fff; font-size: .85rem; border: 3px solid #fff; box-shadow: 0 2px 6px rgba(0, 0, 0, .35); }
    .pk-klaster.besar b { background: #db2777; }
    .pk-legenda span { display: inline-flex; align-items: center; gap: 6px; margin-right: 16px; font-size: .8rem; color: #374151; }
    .pk-legenda svg { width: 16px; height: 21px; filter: drop-shadow(0 1px 1px rgba(0, 0, 0, .3)); }
    .pk-prov { max-height: 600px; overflow: auto; }
    .pk-prov .baris { display: block; width: 100%; text-align: left; border: 0; background: none; padding: 7px 4px; border-bottom: 1px solid #f1f3f6; }
    .pk-prov .baris:hover { background: #f8faff; }
    .pk-prov .bar { height: 6px; border-radius: 4px; background: #e8efff; margin-top: 4px; overflow: hidden; }
    .pk-prov .bar b { display: block; height: 100%; background: linear-gradient(90deg, #5d87ff, #13deb9); border-radius: 4px; }
    .pk-pop { min-width: 230px; font-size: .82rem; }
    .pk-pop .nm { font-weight: 700; font-size: .92rem; color: #111827; }
    .pk-pop .lbl { color: #6b7280; }
    .leaflet-popup-content { margin: 12px 14px; }
    .pk-tabel td, .pk-tabel th { font-size: .82rem; }
  </style>
</head>

<body>
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <?php require '../admin/sidebar.php'; ?>
    <div class="body-wrapper">
      <?php require '../admin/navbar-master.php'; ?>
      <div class="body-wrapper-inner">
        <div class="container-fluid">

          <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
            <div>
              <h4 class="fw-semibold mb-1"><i class="fas fa-map-location-dot text-primary me-2"></i>Peta Penyebaran Klien</h4>
              <div class="text-muted small">Lokasi faskes pengguna MediSafe. Koordinat dari Master Satu Sehat; bila belum diisi, ditampilkan di titik tengah provinsi (perkiraan).</div>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <select class="form-select form-select-sm" id="pkStatus" style="width:auto">
                <option value="">Semua status</option>
                <option value="aktif">Aktif</option>
                <option value="nonaktif">Nonaktif</option>
              </select>
              <select class="form-select form-select-sm" id="pkLayanan" style="width:auto">
                <option value="">Semua layanan</option>
                <option value="bpjs">Rekanan BPJS</option>
                <option value="umum">Klinik umum</option>
              </select>
              <input type="search" class="form-control form-control-sm" id="pkCari" placeholder="Cari klinik / kota…" style="width:200px">
              <button class="btn btn-sm btn-light" id="pkMuat" title="Muat ulang"><i class="fas fa-sync-alt"></i></button>
            </div>
          </div>

          <div class="row g-3 mb-3" id="pkKpi">
            <?php foreach ([
              ['kTotal', 'Total klien', 'fa-hospital', '#5d87ff', '#ecf2ff'],
              ['kAktif', 'Klien aktif', 'fa-circle-check', '#13a689', '#e6fffa'],
              ['kProv', 'Provinsi', 'fa-map', '#8b5cf6', '#f3efff'],
              ['kKota', 'Kota / kabupaten', 'fa-city', '#0ea5e9', '#e0f4fd'],
              ['kKunj', 'Kunjungan 30 hari', 'fa-user-doctor', '#f59e0b', '#fef5e5'],
              ['kTitik', 'Dengan koordinat', 'fa-location-dot', '#ef4444', '#fdecec'],
            ] as [$id, $lbl, $ico, $warna, $latar]): ?>
              <div class="col-6 col-md-4 col-xl-2">
                <div class="card pk-kpi shadow-sm h-100">
                  <div class="card-body p-3 d-flex gap-3 align-items-center">
                    <div class="ico" style="color:<?= $warna ?>;background:<?= $latar ?>"><i class="fas <?= $ico ?>"></i></div>
                    <div class="min-w-0">
                      <div class="angka" id="<?= $id ?>">-</div>
                      <div class="ket" id="<?= $id ?>Ket"><?= $lbl ?></div>
                    </div>
                  </div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="row g-3 mb-3">
            <div class="col-xl-9">
              <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-3">
                  <div id="pkPeta"></div>
                  <div class="pk-legenda mt-2">
                    <span data-pin="aktif">Aktif (ada kunjungan 30 hari)</span>
                    <span data-pin="sepi">Aktif, tanpa kunjungan 30 hari</span>
                    <span data-pin="nonaktif">Nonaktif</span>
                    <span data-pin="aktif kira">Lokasi perkiraan (titik tengah provinsi)</span>
                    <span><b class="d-inline-flex align-items-center justify-content-center rounded-circle text-white" style="width:20px;height:20px;background:#4f46e5;font-size:.65rem">5</b>Kelompok klinik (klik untuk memperbesar)</span>
                  </div>
                </div>
              </div>
            </div>
            <div class="col-xl-3">
              <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-3">
                  <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-semibold mb-0">Per provinsi</h6>
                    <button class="btn btn-sm btn-link p-0" id="pkSemua">Lihat semua</button>
                  </div>
                  <div class="pk-prov" id="pkProv"><div class="text-muted small">Memuat…</div></div>
                </div>
              </div>
            </div>
          </div>

          <div class="card shadow-sm border-0">
            <div class="card-body p-3">
              <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="fw-semibold mb-0">Daftar klien <span class="text-muted fw-normal small" id="pkJml"></span></h6>
                <a href="module/administrator/master-satu-sehat" class="small"><i class="fas fa-location-crosshairs me-1"></i>Lengkapi koordinat di Master Satu Sehat</a>
              </div>
              <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 pk-tabel">
                  <thead>
                    <tr class="text-muted">
                      <th>Klinik</th>
                      <th>Kota / kabupaten</th>
                      <th>Provinsi</th>
                      <th class="text-center">Layanan</th>
                      <th class="text-end">Pasien</th>
                      <th class="text-end">Kunjungan 30 hr</th>
                      <th>Kontrak</th>
                      <th class="text-center">Lokasi</th>
                    </tr>
                  </thead>
                  <tbody id="pkTabel"><tr><td colspan="8" class="text-center text-muted py-4">Memuat…</td></tr></tbody>
                </table>
              </div>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <?php require '../admin/library.php'; ?>
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
  <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
  <script>
    (function() {
      const API = 'controller/master/petaKlienController.php';
      const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
      const angka = n => Number(n || 0).toLocaleString('id-ID');
      const tgl = s => { if (!s) return '-'; const d = new Date(s + 'T00:00:00'); return isNaN(d) ? s : d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }); };
      const INDONESIA = [[-11.2, 94.7], [6.3, 141.1]];
      let semua = [], tampil = [], provFokus = '';

      const peta = L.map('pkPeta', { zoomSnap: 0.25, scrollWheelZoom: true }).fitBounds(INDONESIA);
      L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
      }).addTo(peta);
      const kelompok = L.markerClusterGroup({
        showCoverageOnHover: false, maxClusterRadius: 45, spiderfyOnMaxZoom: true,
        iconCreateFunction: c => {
          const n = c.getChildCount();
          return L.divIcon({ className: '', html: `<div class="pk-klaster ${n >= 10 ? 'besar' : ''}"><b>${n}</b></div>`, iconSize: [44, 44], iconAnchor: [22, 22] });
        }
      });
      peta.addLayer(kelompok);
      const penanda = new Map();

      // provinsi yang bukan dari isian profil faskes
      const KET_PROV = { kota: 'diduga dari nama kota / alamat', koordinat: 'diduga dari koordinat', bawaan: 'belum diisi — dianggap Sumatera Utara' };
      function kelas(d) { return (!d.aktif ? 'nonaktif' : d.kunjungan_30 > 0 ? 'aktif' : 'sepi') + (d.perkiraan ? ' kira' : ''); }
      const WARNA = { aktif: '#16a34a', sepi: '#f97316', nonaktif: '#64748b' };
      /** Pin SVG 30x40: badan berwarna status + lingkaran putih berisi salib medis; perkiraan = transparan + garis putus-putus. */
      function pinSvg(k, w = 30, h = 40) {
        const st = k.split(' ')[0], kira = k.includes('kira'), c = WARNA[st] || WARNA.aktif;
        return `<svg width="${w}" height="${h}" viewBox="0 0 30 40" xmlns="http://www.w3.org/2000/svg">
          <path d="M15 1C7.3 1 1 7.2 1 14.9c0 10.4 12.2 23 13.3 24.1.4.4 1 .4 1.4 0C16.8 37.9 29 25.3 29 14.9 29 7.2 22.7 1 15 1z"
            fill="${c}" fill-opacity="${kira ? .55 : 1}" stroke="${kira ? '#1f2937' : '#fff'}" stroke-width="2" ${kira ? 'stroke-dasharray="3 2"' : ''}/>
          <circle cx="15" cy="14.5" r="8" fill="#fff"/>
          <path d="M13.3 9.5h3.4v3.3H20v3.4h-3.3v3.3h-3.4v-3.3H10v-3.4h3.3z" fill="${c}"/></svg>`;
      }
      document.querySelectorAll('.pk-legenda [data-pin]').forEach(e => e.insertAdjacentHTML('afterbegin', pinSvg(e.dataset.pin)));
      function labelKontrak(d) {
        return { aktif: '<span class="badge bg-success-subtle text-success">s/d ' + esc(tgl(d.kontrak_akhir)) + '</span>',
          segera: '<span class="badge bg-warning-subtle text-warning-emphasis">berakhir ' + esc(tgl(d.kontrak_akhir)) + '</span>',
          habis: '<span class="badge bg-danger-subtle text-danger">habis ' + esc(tgl(d.kontrak_akhir)) + '</span>',
          tanpa: '<span class="badge bg-secondary-subtle text-secondary">belum ada</span>' }[d.kontrak];
      }
      function popup(d) {
        return `<div class="pk-pop"><div class="nm">${esc(d.nama)}</div>
          <div class="mb-2">${d.aktif ? '<span class="badge bg-success-subtle text-success">Aktif</span>' : '<span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>'}
            ${d.bpjs ? '<span class="badge bg-primary-subtle text-primary">Rekanan BPJS</span>' : '<span class="badge bg-info-subtle text-info">Klinik umum</span>'}</div>
          <div>${esc([d.alamat, d.kecamatan, d.kota, d.provinsi].filter(Boolean).join(', ') || 'Alamat belum diisi')}</div>
          ${d.perkiraan ? '<div class="text-warning-emphasis mt-1"><i class="fas fa-triangle-exclamation me-1"></i>Lokasi perkiraan (titik tengah provinsi)</div>' : ''}
          ${KET_PROV[d.provinsi_sumber] ? `<div class="text-muted mt-1" style="font-size:.75rem"><i class="fas fa-circle-info me-1"></i>Provinsi ${KET_PROV[d.provinsi_sumber]}</div>` : ''}
          <hr class="my-2">
          <div class="d-flex justify-content-between"><span class="lbl">Pasien</span><b>${angka(d.pasien)}</b></div>
          <div class="d-flex justify-content-between"><span class="lbl">Kunjungan 30 hari</span><b>${angka(d.kunjungan_30)}</b></div>
          <div class="d-flex justify-content-between"><span class="lbl">Kunjungan terakhir</span><b>${esc(tgl(d.kunjungan_akhir))}</b></div>
          <div class="d-flex justify-content-between"><span class="lbl">Kontrak</span><span>${labelKontrak(d)}</span></div>
          ${d.pic ? `<div class="d-flex justify-content-between"><span class="lbl">PIC</span><span>${esc(d.pic)}${d.telp ? ' · ' + esc(d.telp) : ''}</span></div>` : ''}
          <div class="mt-2"><a href="module/administrator/master-faskes" class="small">Buka Data Faskes</a></div></div>`;
      }

      function filter() {
        const st = $('#pkStatus').val(), ly = $('#pkLayanan').val(), q = $('#pkCari').val().trim().toLowerCase();
        tampil = semua.filter(d => (!st || (st === 'aktif') === d.aktif) && (!ly || (ly === 'bpjs') === d.bpjs)
          && (!q || [d.nama, d.kota, d.provinsi, d.kode].join(' ').toLowerCase().includes(q)));
        gambar();
      }

      function gambar() {
        // KPI
        const aktif = tampil.filter(d => d.aktif);
        const prov = new Set(tampil.map(d => d.provinsi).filter(Boolean));
        const kota = new Set(tampil.map(d => (d.kota || '').toLowerCase()).filter(Boolean));
        const titik = tampil.filter(d => d.lat !== null && !d.perkiraan).length;
        $('#kTotal').text(angka(tampil.length));
        $('#kTotalKet').text(`Total klien · ${tampil.filter(d => d.bpjs).length} BPJS / ${tampil.filter(d => !d.bpjs).length} umum`);
        $('#kAktif').text(angka(aktif.length));
        $('#kAktifKet').text(`Aktif · ${aktif.filter(d => d.kunjungan_30 > 0).length} ada kunjungan`);
        $('#kProv').text(angka(prov.size));
        $('#kKota').text(angka(kota.size));
        $('#kKunj').text(angka(tampil.reduce((a, d) => a + d.kunjungan_30, 0)));
        $('#kTitik').text(`${titik}/${tampil.length}`);
        $('#kTitikKet').text(`Koordinat tepat · ${tampil.filter(d => d.lat === null).length} tanpa lokasi`);

        // peta
        kelompok.clearLayers();
        penanda.clear();
        const batas = [];
        tampil.forEach(d => {
          if (d.lat === null || d.lng === null) return;
          const k = kelas(d);
          const m = L.marker([d.lat, d.lng], {
            icon: L.divIcon({ className: '', html: `<div class="pk-pin ${k}">${pinSvg(k)}</div>`, iconSize: [30, 40], iconAnchor: [15, 39], popupAnchor: [0, -34] }),
            title: d.nama, riseOnHover: true
          });
          m.bindPopup(popup(d));
          kelompok.addLayer(m);
          penanda.set(d.id, m);
          batas.push([d.lat, d.lng]);
        });

        // per provinsi
        const hit = {};
        tampil.forEach(d => { const p = d.provinsi || 'Provinsi belum diisi'; (hit[p] = hit[p] || { n: 0, aktif: 0, kunj: 0 }); hit[p].n++; if (d.aktif) hit[p].aktif++; hit[p].kunj += d.kunjungan_30; });
        const KOSONG = 'Provinsi belum diisi';
        const urut = Object.entries(hit).sort((a, b) => (a[0] === KOSONG) - (b[0] === KOSONG) || b[1].n - a[1].n || a[0].localeCompare(b[0]));
        const maks = Math.max(1, ...urut.map(u => u[1].n));
        $('#pkProv').html(urut.length ? urut.map(([p, v]) => `<button type="button" class="baris" data-prov="${esc(p)}">
            <div class="d-flex justify-content-between small"><span class="fw-semibold ${provFokus === p ? 'text-primary' : ''}">${esc(p)}</span><span><b>${v.n}</b> <span class="text-muted">klien</span></span></div>
            <div class="bar"><b style="width:${Math.max(6, v.n / maks * 100)}%"></b></div>
            <div class="text-muted" style="font-size:.72rem">${v.aktif} aktif · ${angka(v.kunj)} kunjungan 30 hari</div></button>`).join('')
          : '<div class="text-muted small">Tidak ada data.</div>');

        // tabel
        $('#pkJml').text(`(${tampil.length})`);
        $('#pkTabel').html(tampil.length ? tampil.map(d => `<tr data-id="${d.id}" style="cursor:pointer">
            <td><div class="fw-semibold">${esc(d.nama)}</div><div class="text-muted" style="font-size:.72rem">${esc(d.kode || '')}${d.aktif ? '' : ' · <span class="text-danger">nonaktif</span>'}</div></td>
            <td>${esc(d.kota || '-')}</td>
            <td>${esc(d.provinsi || '-')}${KET_PROV[d.provinsi_sumber] ? ` <span class="badge bg-warning-subtle text-warning-emphasis" title="Provinsi ${KET_PROV[d.provinsi_sumber]}">dugaan</span>` : ''}</td>
            <td class="text-center">${d.bpjs ? '<span class="badge bg-primary-subtle text-primary">BPJS</span>' : '<span class="badge bg-info-subtle text-info">Umum</span>'}</td>
            <td class="text-end">${angka(d.pasien)}</td>
            <td class="text-end">${angka(d.kunjungan_30)}</td>
            <td>${labelKontrak(d)}</td>
            <td class="text-center">${d.lat === null ? '<span class="text-danger small" title="Isi provinsi di profil faskes atau koordinat di Master Satu Sehat">tanpa lokasi</span>'
              : d.perkiraan ? '<span class="text-warning-emphasis small">perkiraan</span>' : '<i class="fas fa-location-dot text-success" title="Koordinat tepat"></i>'}</td></tr>`).join('')
          : '<tr><td colspan="8" class="text-center text-muted py-4">Tidak ada klien sesuai filter.</td></tr>');

        return batas;
      }

      function fokusSemua() {
        provFokus = '';
        const b = tampil.filter(d => d.lat !== null).map(d => [d.lat, d.lng]);
        if (b.length) peta.fitBounds(b, { padding: [40, 40], maxZoom: 11 }); else peta.fitBounds(INDONESIA);
      }

      function muat() {
        $('#pkTabel').html('<tr><td colspan="8" class="text-center text-muted py-4"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</td></tr>');
        fetch(API, { cache: 'no-store' }).then(r => r.json()).then(j => {
          if (j.status !== 'success') throw new Error(j.message || 'Gagal memuat');
          semua = j.data || [];
          filter();
          fokusSemua();
        }).catch(e => $('#pkTabel').html(`<tr><td colspan="8" class="text-center text-danger py-4">${esc(e.message)}</td></tr>`));
      }

      $('#pkStatus, #pkLayanan').on('change', () => { filter(); fokusSemua(); });
      let tunda;
      $('#pkCari').on('input', () => { clearTimeout(tunda); tunda = setTimeout(() => { filter(); fokusSemua(); }, 250); });
      $('#pkMuat').on('click', muat);
      $('#pkSemua').on('click', () => { fokusSemua(); gambar(); });
      $(document).on('click', '#pkProv .baris', function() {
        provFokus = String($(this).data('prov'));
        const b = tampil.filter(d => (d.provinsi || 'Provinsi belum diisi') === provFokus && d.lat !== null).map(d => [d.lat, d.lng]);
        if (b.length) peta.fitBounds(b, { padding: [60, 60], maxZoom: 12 });
        gambar();
        document.getElementById('pkPeta').scrollIntoView({ behavior: 'smooth', block: 'center' });
      });
      $(document).on('click', '#pkTabel tr[data-id]', function() {
        const m = penanda.get(+$(this).data('id'));
        if (!m) return;
        document.getElementById('pkPeta').scrollIntoView({ behavior: 'smooth', block: 'center' });
        kelompok.zoomToShowLayer(m, () => m.openPopup());
      });
      // ukuran peta benar setelah transisi halaman / sidebar berubah
      window.addEventListener('resize', () => peta.invalidateSize());
      setTimeout(() => peta.invalidateSize(), 300);
      muat();
    })();
  </script>
</body>

</html>
