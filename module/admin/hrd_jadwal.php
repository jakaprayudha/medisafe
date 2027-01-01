<?php
$title = 'Jadwal Shift';
$hrdJudul = 'Jadwal Shift';
$hrdSub = 'Klik sel untuk memilih shift. Jadwal dipakai untuk menghitung keterlambatan dan alpa.';
$hrdIkon = 'fa-calendar-alt';
$hrdAksi = '<span class="d-flex gap-2 align-items-center" id="bUnduh"></span><button class="btn btn-light" id="btnShift"><i class="fas fa-clock me-1"></i>Master Shift</button>'
  . '<button class="btn btn-primary" id="btnMassal"><i class="fas fa-th me-1"></i>Isi Massal</button>';
$hrdCss = '
  .jd-wrap{overflow:auto;max-height:calc(100vh - 260px)}
  .jd{border-collapse:separate;border-spacing:0;font-size:.78rem}
  .jd th,.jd td{border-bottom:1px solid #eef0f4;border-right:1px solid #f3f4f7;text-align:center;padding:0;min-width:34px;height:34px}
  .jd thead th{position:sticky;top:0;background:#fff;z-index:2;font-weight:600;color:#7b8494;padding:4px 2px;line-height:1.1}
  .jd thead th.mg{color:#dc2626}
  .jd .nm{position:sticky;left:0;background:#fff;z-index:1;text-align:left;padding:4px 10px;min-width:190px;max-width:220px}
  .jd thead .nm{z-index:3}
  .jd td.sel{cursor:pointer}
  .jd td.sel:hover{outline:2px solid #5d87ff;outline-offset:-2px}
  .jd .kd{display:flex;align-items:center;justify-content:center;width:100%;height:100%;font-weight:700;color:#fff}
  .jd .lb{color:#94a3b8;font-weight:600}
  .jd .ct{background:repeating-linear-gradient(45deg,#fff7e8,#fff7e8 4px,#fff 4px,#fff 8px);color:#d97706;font-weight:600}
  .jd th.hi,.jd td.hi{background:#f5f8ff}
  #jdMenu{position:fixed;z-index:1060;min-width:180px;max-height:60vh;overflow:auto}
';
ob_start(); ?>
<div class="dropdown-menu shadow" id="jdMenu"></div>

<div class="modal fade" id="mShift" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Master Shift</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <form class="row g-2 align-items-end mb-3" id="fShift" autocomplete="off">
          <input type="hidden" name="id">
          <div class="col-md-3"><label class="form-label small">Nama</label><input class="form-control form-control-sm" name="nama" maxlength="40" placeholder="Pagi" required></div>
          <div class="col-md-1"><label class="form-label small">Kode</label><input class="form-control form-control-sm" name="kode" maxlength="5" placeholder="P" required></div>
          <div class="col-md-2"><label class="form-label small">Masuk</label><input type="time" class="form-control form-control-sm" name="jam_masuk" required></div>
          <div class="col-md-2"><label class="form-label small">Pulang</label><input type="time" class="form-control form-control-sm" name="jam_pulang" required></div>
          <div class="col-md-2"><label class="form-label small">Toleransi (mnt)</label><input type="number" class="form-control form-control-sm" name="toleransi" min="0" max="240" value="10"></div>
          <div class="col-md-1"><label class="form-label small">Warna</label><input type="color" class="form-control form-control-sm form-control-color" name="warna" value="#5d87ff"></div>
          <div class="col-md-1"><button class="btn btn-sm btn-primary w-100" type="submit">Simpan</button></div>
          <div class="col-12 d-flex gap-3 small">
            <div class="form-check"><input class="form-check-input" type="checkbox" id="shAktif" checked><label class="form-check-label" for="shAktif">Aktif</label></div>
            <a href="javascript:;" id="shBaru" class="d-none">Batal ubah</a>
            <span class="text-muted">Jam pulang lebih kecil dari jam masuk = shift malam (pulang hari berikutnya).</span>
          </div>
        </form>
        <table class="table table-sm hrd-table mb-0"><thead><tr><th>Kode</th><th>Nama</th><th>Jam</th><th>Toleransi</th><th>Status</th><th></th></tr></thead><tbody id="tShift"></tbody></table>
      </div>
    </div>
  </div>
</div>

<div class="modal fade" id="mMassal" tabindex="-1">
  <div class="modal-dialog modal-lg">
    <form class="modal-content" id="fMassal">
      <div class="modal-header"><h5 class="modal-title">Isi Jadwal Massal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-3">
          <div class="col-md-5">
            <label class="form-label">Pegawai</label>
            <div class="border rounded p-2" style="max-height:260px;overflow:auto" id="msPegawai"></div>
            <div class="small mt-1"><a href="javascript:;" id="msSemua">Pilih semua</a> · <a href="javascript:;" id="msTidak">Kosongkan</a></div>
          </div>
          <div class="col-md-7">
            <div class="row g-3">
              <div class="col-6"><label class="form-label">Dari tanggal</label><input type="date" class="form-control" name="tgl_mulai" required></div>
              <div class="col-6"><label class="form-label">Sampai</label><input type="date" class="form-control" name="tgl_selesai" required></div>
              <div class="col-12">
                <label class="form-label">Hari</label>
                <div class="d-flex flex-wrap gap-2" id="msHari"></div>
              </div>
              <div class="col-12"><label class="form-label">Isi dengan</label><select class="form-select" name="id_shift" id="msShift"></select></div>
              <div class="col-12 hrd-kecil">Jadwal yang sudah ada pada tanggal &amp; pegawai terpilih akan ditimpa.</div>
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary">Terapkan</button></div>
    </form>
  </div>
</div>
<?php $hrdModal = ob_get_clean();
require '_hrd_atas.php'; ?>
<div class="card hrd-card">
  <div class="card-body">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
      <button class="btn btn-light btn-sm" id="bPrev"><i class="fas fa-chevron-left"></i></button>
      <input type="month" class="form-control form-control-sm" id="qBulan" style="max-width:170px">
      <button class="btn btn-light btn-sm" id="bNext"><i class="fas fa-chevron-right"></i></button>
      <input type="search" class="form-control form-control-sm ms-2" id="qCari" placeholder="Cari pegawai / unit…" style="max-width:220px">
      <div class="ms-auto d-flex flex-wrap gap-2 small" id="legend"></div>
    </div>
    <div class="jd-wrap"><table class="jd" id="tJadwal"></table></div>
  </div>
</div>
<?php require '_hrd_bawah.php'; ?>
<script>
  (function() {
    const { api, kirim, sukses, esc, HARI, JENIS_CUTI, bulanIni, hariIni, tombolUnduh } = HRD;
    let bulan = bulanIni(), D = { pegawai: [], shift: [], jadwal: [], cuti: [] }, peta = {}, cutiPeta = {};
    const mShift = new bootstrap.Modal(document.getElementById('mShift'));
    const mMassal = new bootstrap.Modal(document.getElementById('mMassal'));
    const menu = document.getElementById('jdMenu');

    const tglList = () => {
      const [y, m] = bulan.split('-').map(Number);
      const n = new Date(y, m, 0).getDate();
      return Array.from({ length: n }, (_, i) => `${bulan}-${String(i + 1).padStart(2, '0')}`);
    };
    const shiftById = id => D.shift.find(s => String(s.id) === String(id));
    const teksJam = s => `${s.jam_masuk.slice(0, 5)}–${s.jam_pulang.slice(0, 5)}`;

    async function muat() {
      $('#qBulan').val(bulan);
      const j = await api({ aksi: 'jadwal_get', bulan });
      if (!j.success) { $('#tJadwal').html(`<tr><td class="text-danger p-4">${esc(j.message)}</td></tr>`); return; }
      D = j;
      peta = {};
      D.jadwal.forEach(x => { peta[x.id_pegawai + '|' + x.tanggal] = x.id_shift === null ? 'L' : String(x.id_shift); });
      cutiPeta = {};
      D.cuti.forEach(c => { for (let t = c.tgl_mulai; t <= c.tgl_selesai; t = geser(t, 1)) cutiPeta[c.id_pegawai + '|' + t] = c.jenis; });
      $('#legend').html(D.shift.filter(s => +s.aktif).map(s => `<span><span class="badge" style="background:${esc(s.warna)}">${esc(s.kode)}</span> ${esc(s.nama)} ${teksJam(s)}</span>`).join('')
        + '<span><span class="badge bg-light text-secondary">L</span> Libur</span>');
      gambar();
    }
    function geser(t, n) {
      const d = new Date(t + 'T00:00:00');
      d.setDate(d.getDate() + n);
      return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    }

    function isiSel(idp, t) {
      const v = peta[idp + '|' + t];
      const c = cutiPeta[idp + '|' + t];
      if (c && !v) return `<span class="kd ct" title="${esc(JENIS_CUTI[c])}">${c === 'sakit' ? 'S' : c === 'izin' ? 'I' : 'C'}</span>`;
      if (v === 'L') return '<span class="kd lb">L</span>';
      const s = v && shiftById(v);
      if (!s) return '';
      return `<span class="kd" style="background:${esc(s.warna)}" title="${esc(s.nama)} ${teksJam(s)}${c ? ' · ' + esc(JENIS_CUTI[c]) : ''}">${esc(s.kode)}${c ? '*' : ''}</span>`;
    }

    function gambar() {
      const q = $('#qCari').val().toLowerCase().trim();
      const peg = D.pegawai.filter(p => !q || (p.nama + ' ' + (p.unit || '') + ' ' + (p.jabatan || '')).toLowerCase().includes(q));
      const tl = tglList(), now = hariIni();
      let h = '<thead><tr><th class="nm">Pegawai</th>' + tl.map(t => {
        const d = new Date(t + 'T00:00:00');
        return `<th class="${d.getDay() === 0 ? 'mg' : ''} ${t === now ? 'hi' : ''}">${HARI[d.getDay()]}<br>${d.getDate()}</th>`;
      }).join('') + '</tr></thead><tbody>';
      h += peg.length ? peg.map(p => `<tr><td class="nm"><div class="fw-semibold text-truncate">${esc(p.nama)}</div><div class="hrd-kecil text-truncate">${esc([p.jabatan, p.unit].filter(Boolean).join(' · '))}</div></td>`
        + tl.map(t => `<td class="sel ${t === now ? 'hi' : ''}" data-p="${p.id}" data-t="${t}">${isiSel(p.id, t)}</td>`).join('') + '</tr>').join('')
        : `<tr><td class="nm text-muted py-4" colspan="${tl.length + 1}">Belum ada pegawai aktif. Tambahkan di Data Pegawai.</td></tr>`;
      $('#tJadwal').html(h + '</tbody>');
    }

    // ===== menu pilih shift per sel =====
    let selAktif = null;
    $(document).on('click', '#tJadwal td.sel', function(e) {
      e.stopPropagation();
      selAktif = this;
      const aktif = D.shift.filter(s => +s.aktif);
      menu.innerHTML = (aktif.length ? aktif.map(s => `<a class="dropdown-item" href="javascript:;" data-v="${s.id}"><span class="badge me-2" style="background:${esc(s.warna)}">${esc(s.kode)}</span>${esc(s.nama)} <span class="text-muted small">${teksJam(s)}</span></a>`).join('')
          : '<span class="dropdown-item-text small text-muted">Belum ada shift. Buat di Master Shift.</span>')
        + '<div class="dropdown-divider"></div><a class="dropdown-item" href="javascript:;" data-v="L"><span class="badge bg-light text-secondary me-2">L</span>Libur</a>'
        + '<a class="dropdown-item text-danger" href="javascript:;" data-v=""><i class="fas fa-eraser me-2"></i>Kosongkan</a>';
      const r = this.getBoundingClientRect();
      menu.style.left = Math.min(r.left, window.innerWidth - 220) + 'px';
      menu.style.top = Math.min(r.bottom + 2, window.innerHeight - 260) + 'px';
      menu.classList.add('show');
    });
    $(document).on('click', () => menu.classList.remove('show'));
    $('.jd-wrap').on('scroll', () => menu.classList.remove('show'));
    $(menu).on('click', 'a[data-v]', async function(e) {
      e.preventDefault();
      menu.classList.remove('show');
      const v = String($(this).data('v'));
      const { p, t } = selAktif.dataset;
      const h = await kirim({ aksi: 'jadwal_simpan', id_pegawai: p, tanggal: t, id_shift: v });
      if (!h) return;
      if (v === '') delete peta[p + '|' + t]; else peta[p + '|' + t] = v;
      selAktif.innerHTML = isiSel(p, t);
    });

    $('#qBulan').on('change', function() { if (this.value) { bulan = this.value; muat(); } });
    $('#bPrev').on('click', () => { bulan = geser(bulan + '-01', -1).slice(0, 7); muat(); });
    $('#bNext').on('click', () => { bulan = geser(bulan + '-01', 40).slice(0, 7); muat(); });
    $('#qCari').on('input', gambar);

    // ===== master shift =====
    const fS = document.getElementById('fShift');
    function resetShift() { fS.reset(); fS.id.value = ''; $('#shAktif').prop('checked', true); $('#shBaru').addClass('d-none'); }
    function tabelShift() {
      $('#tShift').html(D.shift.length ? D.shift.map(s => `<tr>
          <td><span class="badge" style="background:${esc(s.warna)}">${esc(s.kode)}</span></td><td>${esc(s.nama)}</td><td>${teksJam(s)}${s.jam_pulang < s.jam_masuk ? ' <span class="badge bg-dark-subtle text-dark">malam</span>' : ''}</td>
          <td>${+s.toleransi} mnt</td><td>${+s.aktif ? 'Aktif' : '<span class="text-muted">Nonaktif</span>'}</td>
          <td class="text-end text-nowrap"><button class="btn btn-sm btn-light s-edit" data-id="${s.id}"><i class="fas fa-pen"></i></button>
          <button class="btn btn-sm btn-light text-danger s-hapus" data-id="${s.id}"><i class="fas fa-trash"></i></button></td></tr>`).join('')
        : '<tr><td colspan="6" class="text-center text-muted py-3">Belum ada shift. Contoh: Pagi (P) 07:00–14:00, Siang (S) 14:00–21:00, Malam (M) 21:00–07:00.</td></tr>');
    }
    tombolUnduh('#bUnduh', () => ({ jenis: 'jadwal', bulan }));
    $('#btnShift').on('click', () => { resetShift(); tabelShift(); mShift.show(); });
    $('#shBaru').on('click', resetShift);
    $(document).on('click', '.s-edit', function() {
      const s = shiftById($(this).data('id'));
      fS.id.value = s.id; fS.nama.value = s.nama; fS.kode.value = s.kode; fS.jam_masuk.value = s.jam_masuk.slice(0, 5);
      fS.jam_pulang.value = s.jam_pulang.slice(0, 5); fS.toleransi.value = s.toleransi; fS.warna.value = s.warna;
      $('#shAktif').prop('checked', +s.aktif === 1); $('#shBaru').removeClass('d-none');
    });
    $(document).on('click', '.s-hapus', async function() {
      const r = await Swal.fire({ icon: 'warning', title: 'Hapus shift?', showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
      if (!r.isConfirmed) return;
      if (await kirim({ aksi: 'shift_hapus', id: $(this).data('id') })) { await muat(); tabelShift(); }
    });
    $(fS).on('submit', async function(e) {
      e.preventDefault();
      const d = Object.fromEntries(new FormData(fS));
      d.aksi = 'shift_simpan';
      d.aktif = $('#shAktif').is(':checked') ? '1' : '0';
      if (await kirim(d)) { resetShift(); await muat(); tabelShift(); }
    });

    // ===== isi massal =====
    const fM = document.getElementById('fMassal');
    $('#msHari').html([1, 2, 3, 4, 5, 6, 0].map(i => `<div class="form-check form-check-inline m-0"><input class="form-check-input ms-hari" type="checkbox" id="h${i}" value="${i}" checked><label class="form-check-label" for="h${i}">${HARI[i]}</label></div>`).join(''));
    $('#btnMassal').on('click', () => {
      $('#msPegawai').html(D.pegawai.map(p => `<div class="form-check"><input class="form-check-input ms-p" type="checkbox" value="${p.id}" id="mp${p.id}"><label class="form-check-label" for="mp${p.id}">${esc(p.nama)} <span class="hrd-kecil">${esc(p.unit || '')}</span></label></div>`).join('') || '<div class="text-muted small">Belum ada pegawai aktif.</div>');
      $('#msShift').html(D.shift.filter(s => +s.aktif).map(s => `<option value="${s.id}">${esc(s.kode)} — ${esc(s.nama)} (${teksJam(s)})</option>`).join('') + '<option value="L">Libur</option><option value="">Kosongkan jadwal</option>');
      const tl = tglList();
      fM.tgl_mulai.value = tl[0];
      fM.tgl_selesai.value = tl[tl.length - 1];
      mMassal.show();
    });
    $('#msSemua').on('click', () => $('.ms-p').prop('checked', true));
    $('#msTidak').on('click', () => $('.ms-p').prop('checked', false));
    $(fM).on('submit', async function(e) {
      e.preventDefault();
      const pegawai = $('.ms-p:checked').map((_, el) => el.value).get();
      const hari = $('.ms-hari:checked').map((_, el) => +el.value).get();
      if (!pegawai.length) return Swal.fire('Pilih pegawai', 'Centang minimal satu pegawai.', 'info');
      if (!hari.length) return Swal.fire('Pilih hari', 'Centang minimal satu hari.', 'info');
      const h = await kirim({ aksi: 'jadwal_massal', pegawai: JSON.stringify(pegawai), hari: JSON.stringify(hari), tgl_mulai: fM.tgl_mulai.value, tgl_selesai: fM.tgl_selesai.value, id_shift: $('#msShift').val() });
      if (!h) return;
      mMassal.hide();
      sukses(h.message);
      muat();
    });

    muat();
  })();
</script>
</body>

</html>
