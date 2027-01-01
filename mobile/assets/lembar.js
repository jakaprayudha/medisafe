// Potongan bersama halaman Laporan, HRD & User mobile: lembar bawah, isian formulir, simpan/bagikan file, pratinjau cetak, dan perpindahan tampilan.
(function () {
  var esc = MS.esc, $ = function (id) { return document.getElementById(id); };

  // ==================== lembar bawah ====================
  var lapis = document.createElement('div'), lembar = document.createElement('form'), kirim = null, asal = null, jamTutup, jaga = false, berubah = false;
  lapis.className = 'pa-lapis'; lapis.id = 'lLapis'; lapis.hidden = true;
  lembar.className = 'pa-lembar'; lembar.id = 'lLembar'; lembar.noValidate = true; lembar.hidden = true;
  lembar.setAttribute('role', 'dialog'); lembar.setAttribute('aria-modal', 'true'); lembar.setAttribute('aria-labelledby', 'lLembarJudul');
  lembar.innerHTML = '<div class="pa-lembar-pegangan"></div><div class="pa-lembar-atas"><h2 id="lLembarJudul"></h2><button type="button" class="pb-tombol" id="lTutup" aria-label="Tutup">' + MS.ikon('tutup') + '</button></div><div id="lLembarIsi"></div>';
  document.body.appendChild(lapis); document.body.appendChild(lembar);

  // jagaIsian: tanya dulu sebelum menutup bila isian sudah diubah
  function buka(judul, html, saatKirim, jagaIsian) {
    clearTimeout(jamTutup);
    if (lembar.hidden) asal = document.activeElement;
    kirim = saatKirim || null; jaga = !!jagaIsian; berubah = false;
    $('lLembarJudul').textContent = judul; $('lLembarIsi').innerHTML = html;
    lapis.hidden = lembar.hidden = false; lembar.scrollTop = 0;
    requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); $('lTutup').focus({ preventScroll: true }); });
    return $('lLembarIsi');
  }
  function tutup() {
    if (lembar.hidden) return;
    kirim = null; berubah = false;
    lapis.classList.remove('buka'); lembar.classList.remove('buka');
    clearTimeout(jamTutup);   // tutup bisa terpanggil dua kali; pewaktu lama akan menutup lembar berikutnya
    jamTutup = setTimeout(function () { lapis.hidden = lembar.hidden = true; $('lLembarIsi').innerHTML = ''; }, 230);
    if (asal && document.contains(asal)) asal.focus({ preventScroll: true });
  }
  function buangDulu() { return MS.tanya({ judul: 'Buang perubahan?', isi: 'Isian yang belum disimpan akan hilang.', jenis: 'awas', ya: 'Buang', tidak: 'Lanjut mengisi', bahaya: true }); }
  function mintaTutup() { if (jaga && berubah) buangDulu().then(function (ya) { if (ya) tutup(); }); else tutup(); }
  function terbuka() { return !lembar.hidden && lembar.classList.contains('buka'); }
  $('lTutup').onclick = lapis.onclick = mintaTutup;
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && terbuka() && !document.querySelector('.mt-wadah')) mintaTutup(); });
  ['input', 'change'].forEach(function (n) { lembar.addEventListener(n, function () { berubah = true; }); });
  lembar.addEventListener('submit', function (e) { e.preventDefault(); if (kirim) kirim(lembar); });

  // ==================== isian ====================
  function isian(label, nama, nilai, o) {
    o = o || {};
    return '<label class="pd-isian"><span>' + label + (o.wajib ? ' <i>wajib</i>' : '') + '</span><input name="' + nama + '" type="' + (o.tipe || 'text') + '" value="' + esc(o.uang ? uang(nilai) : nilai) + '"'
      + (o.maks ? ' maxlength="' + o.maks + '"' : '') + (o.uang ? ' data-uang inputmode="numeric"' : o.mode ? ' inputmode="' + o.mode + '"' : '') + (o.isi ? ' placeholder="' + esc(o.isi) + '"' : '')
      + (o.daftar ? ' list="' + o.daftar + '"' : '') + ' autocomplete="' + (o.auto || 'off') + '"' + (o.atr ? ' ' + o.atr : '') + '>' + (o.ket ? '<small>' + o.ket + '</small>' : '') + '</label>';
  }
  function pilihan(label, nama, nilai, isi, o) {
    o = o || {};
    return '<label class="pd-isian"><span>' + label + (o.wajib ? ' <i>wajib</i>' : '') + '</span><select name="' + nama + '">' + isi.map(function (x) {
      return '<option value="' + esc(x[0]) + '"' + (String(x[0]) === String(nilai == null ? '' : nilai) ? ' selected' : '') + (x[2] ? ' disabled' : '') + '>' + esc(x[1]) + '</option>';
    }).join('') + '</select>' + (o.ket ? '<small>' + o.ket + '</small>' : '') + '</label>';
  }
  function area(label, nama, nilai, o) {
    o = o || {};
    return '<label class="pd-isian"><span>' + label + (o.wajib ? ' <i>wajib</i>' : '') + '</span><textarea name="' + nama + '" rows="' + (o.baris || 2) + '"' + (o.maks ? ' maxlength="' + o.maks + '"' : '') + (o.isi ? ' placeholder="' + esc(o.isi) + '"' : '') + '>' + esc(nilai) + '</textarea>' + (o.ket ? '<small>' + o.ket + '</small>' : '') + '</label>';
  }
  function saklar(label, nama, nyala, ket) {
    return '<label class="pk-saklar"><span><b>' + label + '</b>' + (ket ? '<small>' + ket + '</small>' : '') + '</span><input type="checkbox" role="switch" name="' + nama + '" value="1"' + (nyala ? ' checked' : '') + '></label>';
  }
  function dua(a, b) { return '<div class="pd-dua">' + a + b + '</div>'; }
  function peringatan() { return '<div class="m-alert" data-alert role="alert"></div>'; }
  function tombol(teks) { return '<button type="submit" class="m-btn pm-btn"><span class="m-spin"></span><span class="t">' + teks + '</span></button>'; }
  function uang(n) { n = angka(n); return n ? n.toLocaleString('id-ID') : ''; }
  function angka(v) { return parseInt(String(v == null ? '' : v).replace(/[^0-9]/g, ''), 10) || 0; }
  document.addEventListener('input', function (e) { if (e.target.hasAttribute && e.target.hasAttribute('data-uang')) e.target.value = uang(e.target.value); });
  // nilai semua isian bernama; saklar -> '1' / ''
  function nilai(form) {
    var h = {};
    form.querySelectorAll('[name]').forEach(function (x) {
      if (x.type === 'radio') { if (x.checked) h[x.name] = x.value; }
      else h[x.name] = x.type === 'checkbox' ? (x.checked ? x.value : '') : x.hasAttribute('data-uang') ? angka(x.value) : x.value.trim();
    });
    return h;
  }
  function salah(form, nama, pesan) {
    var el = nama && form.querySelector('[name="' + nama + '"]'), al = form.querySelector('[data-alert]');
    MS.alertSet(al, 'err', pesan);
    if (el) { el.classList.add('salah'); el.addEventListener('input', function h() { el.classList.remove('salah'); el.removeEventListener('input', h); }); el.focus({ preventScroll: true }); el.scrollIntoView({ block: 'center' }); }
    else if (al) al.scrollIntoView({ block: 'center' });
    return false;
  }
  // jalankan pengiriman sekali: tombol terkunci selama proses, pesan gagal tampil di formulir. janji -> { ok, pesan, kolom }
  function proses(form, buat, saatOk) {
    var b = form.querySelector('[type=submit]'), t = b.querySelector('.t').textContent;
    if (b.disabled) return;
    MS.alertHapus(form.querySelector('[data-alert]')); MS.tombolMuat(b, true, 'Menyimpan…');
    buat().then(function (h) { MS.tombolMuat(b, false, t); if (h.ok) saatOk(h); else salah(form, h.kolom, h.pesan || 'Gagal menyimpan.'); });
  }

  // ==================== file & cetak ====================
  function simpan(file, nama) {
    var bagi = false; try { bagi = !!(navigator.canShare && navigator.canShare({ files: [file] })); } catch (e) {}
    var ios = /iP(hone|ad|od)/.test(navigator.userAgent);
    if (!(ios && bagi)) {
      var a = document.createElement('a'), u = URL.createObjectURL(file);
      a.href = u; a.download = file.name; document.body.appendChild(a); a.click(); a.remove();
      setTimeout(function () { URL.revokeObjectURL(u); }, 60000);
    }
    if (!bagi) return MS.toast('File diunduh: ' + file.name, 'ok');
    return MS.tanya({ judul: ios ? 'File siap' : 'File diunduh', isi: file.name, jenis: 'ok', ya: ios ? 'Simpan atau bagikan' : 'Bagikan', tidak: 'Tutup' }).then(function (ya) {
      if (ya) navigator.share({ files: [file], title: nama }).catch(function (e) { if (e.name !== 'AbortError') MS.toast('File tidak bisa dibagikan.', 'err'); });
    });
  }
  // format sama dengan CSV di web (pemisah titik koma + BOM, terbuka rapi di Excel)
  function csv(nama, kepala, baris) {
    var sel = function (v) { v = String(v == null ? '' : v); if (/^[=+@\t\r]/.test(v) || /^-\D/.test(v)) v = "'" + v; return '"' + v.replace(/"/g, '""') + '"'; };
    simpan(new File(['\ufeff' + [kepala].concat(baris).map(function (r) { return r.map(sel).join(';'); }).join('\r\n')], nama, { type: 'text/csv' }), nama);
  }

  // Laporan HRD PDF/Excel (controller/hrd/laporan.php, sama dengan web): pilih format, unduh, lalu bisa dibagikan
  function laporan(judul, d) {
    var isi = buka(judul, '<div class="pl-aksi"><button type="button" data-f="pdf">' + MS.ikon('dokumen') + '<span>PDF<small>Dengan kop klinik, siap cetak</small></span></button><button type="button" data-f="xlsx">' + MS.ikon('unduh') + '<span>Excel<small>Bisa dihitung dan diolah lagi</small></span></button></div>' + peringatan());
    isi.querySelectorAll('[data-f]').forEach(function (b) {
      b.onclick = function () {
        var f = b.getAttribute('data-f'), ket = b.querySelector('small'), semula = ket.textContent, semua = isi.querySelectorAll('[data-f]');
        semua.forEach(function (x) { x.disabled = true; }); ket.textContent = 'Menyiapkan file…'; MS.alertHapus(isi.querySelector('[data-alert]'));
        fetch('../controller/hrd/laporan.php?' + new URLSearchParams(Object.assign({}, d, { format: f })), { credentials: 'same-origin', cache: 'no-store' }).then(function (r) {
          var tipe = r.headers.get('Content-Type') || '';
          if (!r.ok || !/pdf|spreadsheet/.test(tipe)) return r.json().catch(function () { return {}; }).then(function (j) { throw new Error(j.message || 'Laporan gagal dibuat. Coba lagi.'); });
          var nama = (/filename="([^"]+)"/.exec(r.headers.get('Content-Disposition') || '') || [])[1] || 'laporan-hrd.' + f;
          return r.blob().then(function (x) { tutup(); simpan(new File([x], nama, { type: tipe.split(';')[0] }), nama); });
        }).catch(function (e) {
          if (!document.contains(b)) return MS.toast(e.message, 'err');
          semua.forEach(function (x) { x.disabled = false; }); ket.textContent = semula;
          MS.alertSet(isi.querySelector('[data-alert]'), 'err', e instanceof TypeError ? 'Tidak ada koneksi internet.' : e.message);
        });
      };
    });
  }

  // ---------- pengajuan koreksi absensi & lembur (dipakai Kepegawaian saya dan HRD) ----------
  var AJU = { koreksi: 'Koreksi absensi', lembur: 'Lembur' };
  function jamAju(t) { return t ? String(t).slice(11, 16) : ''; }
  function lamaAju(m) { m = +m || 0; return [Math.floor(m / 60) && Math.floor(m / 60) + ' jam', m % 60 && m % 60 + ' menit'].filter(Boolean).join(' ') || '0 menit'; }
  function isiAju(g) { return g.jenis === 'lembur' ? jamAju(g.jam_mulai) + ' sampai ' + jamAju(g.jam_selesai) + ', ' + lamaAju(g.menit) : [g.jam_mulai && 'masuk ' + jamAju(g.jam_mulai), g.jam_selesai && 'pulang ' + jamAju(g.jam_selesai)].filter(Boolean).join(', '); }
  // o: { jenis, tanggal, kunci (jenis tidak bisa diganti), pegawai [[id, nama]], kirim(d) -> janji, lalu(hasil) }
  function ajukan(o) {
    buka(o.pegawai ? 'Input lembur pegawai' : o.kunci ? 'Ajukan ' + AJU[o.jenis].toLowerCase() : 'Ajukan koreksi atau lembur',
      (o.pegawai ? pilihan('Pegawai', 'id_pegawai', '', [['', 'Pilih pegawai']].concat(o.pegawai)) : '') + (o.kunci ? '<input type="hidden" name="jenis" value="' + o.jenis + '">' : pilihan('Jenis', 'jenis', o.jenis, [['koreksi', AJU.koreksi], ['lembur', AJU.lembur]]))
      + isian('Tanggal', 'tanggal', o.tanggal || MD.hariIni(), { tipe: 'date', wajib: 1 }) + dua(isian('Jam masuk', 'jam_mulai', '', { tipe: 'time' }), isian('Jam pulang', 'jam_selesai', '', { tipe: 'time' }))
      + '<p class="pk-ket" id="lAju" style="margin-top:6px"></p>' + area('Alasan', 'alasan', '', { maks: 500, wajib: 1, isi: 'Contoh: lupa absen pulang' }) + peringatan() + tombol(o.pegawai ? 'Simpan' : 'Kirim pengajuan'), function (f) {
      var d = nilai(f), l = d.jenis === 'lembur';
      if (o.pegawai && !d.id_pegawai) return salah(f, 'id_pegawai', 'Pilih pegawai.');
      if (!d.tanggal) return salah(f, 'tanggal', 'Isi tanggalnya.');
      if (l && !d.jam_mulai) return salah(f, 'jam_mulai', 'Isi jam mulai lembur.');
      if (l && !d.jam_selesai) return salah(f, 'jam_selesai', 'Isi jam selesai lembur.');
      if (!l && !d.jam_mulai && !d.jam_selesai) return salah(f, 'jam_mulai', 'Isi jam masuk atau jam pulang yang benar.');
      if (!d.alasan) return salah(f, 'alasan', l ? 'Isi pekerjaan yang dilemburkan.' : 'Isi alasannya.');
      d.aksi = 'pengajuan_ajukan';
      proses(f, function () { return o.kirim(d); }, function (h) { tutup(); MS.toast(h.pesan, 'ok'); o.lalu(h); });
    }, true);
    function atur() {
      var l = lembar.querySelector('[name=jenis]').value === 'lembur', s = function (n, t) { lembar.querySelector('[name=' + n + ']').previousElementSibling.textContent = t; };
      s('jam_mulai', l ? 'Mulai' : 'Jam masuk'); s('jam_selesai', l ? 'Selesai' : 'Jam pulang');
      lembar.querySelector('[name=alasan]').placeholder = l ? 'Contoh: stok opname obat' : 'Contoh: lupa absen pulang';
      $('lAju').textContent = l ? 'Jam selesai lebih kecil dari jam mulai berarti selesai keesokan harinya.' : 'Isi hanya jam yang salah atau belum tercatat. Absensi berubah setelah disetujui HRD.';
    }
    lembar.querySelector('[name=jenis]').addEventListener('change', atur); atur();
  }

  // Halaman cetak web ditampilkan sebagai pratinjau di dalam aplikasi. Cetak otomatisnya ditahan sampai tombol ditekan.
  var lapisCetak = null;
  function cetak(alamat, nama, lebar) {   // lebar: lebar halaman asli dalam piksel (struk thermal lebih sempit)
    tutup();
    var url = new URL(alamat, document.baseURI).href, w = document.createElement('div');
    w.className = 'pl-cetak'; w.setAttribute('role', 'dialog'); w.setAttribute('aria-modal', 'true'); w.setAttribute('aria-label', 'Pratinjau cetak');
    w.innerHTML = '<header><button type="button" class="pb-tombol" data-tutup aria-label="Tutup pratinjau">' + MS.ikon('kembali') + '</button><b>' + esc(nama) + '</b><button type="button" class="pb-tombol" data-besar aria-label="Perbesar atau perkecil">' + MS.ikon('cari') + '</button></header>'
      + '<div class="pl-kertas"><div class="pq-kosong"><p>Menyiapkan pratinjau…</p></div></div><footer><button type="button" class="m-btn pm-btn" data-cetak-ini disabled>Cetak atau simpan PDF</button></footer>';
    document.body.appendChild(w); lapisCetak = w;
    history.pushState({ cetak: 1 }, '', location.href);
    w.querySelector('[data-tutup]').onclick = function () { history.back(); };
    var kertas = w.querySelector('.pl-kertas');
    fetch(url, { credentials: 'same-origin', cache: 'no-store' }).then(function (r) { if (!r.ok) throw 0; return r.text(); }).then(function (t) {
      if (lapisCetak !== w) return;
      if (!/<body/i.test(t) || /Session anda telah berakhir/i.test(t)) throw 0;
      var sisip = '<base href="' + esc(url) + '"><script>window.__cetak=window.print.bind(window);window.print=function(){};<\/script><style>.tools,.toolbar,.no-print{display:none!important}@media screen{body{padding:20px!important;margin:0!important;max-width:none!important}}</style>';
      var fr = document.createElement('iframe'), ukur = document.createElement('div'), W = lebar || 1000, besar = false;
      fr.title = 'Pratinjau ' + nama; ukur.className = 'pl-ukur'; fr.style.width = W + 'px'; fr.style.height = '600px';
      function atur() {
        if (!fr.contentDocument || !fr.contentDocument.body) return;
        var s = besar ? Math.max(1, kertas.clientWidth / W * 1.6) : kertas.clientWidth / W;
        fr.style.height = fr.contentDocument.documentElement.scrollHeight + 'px';
        fr.style.transform = 'scale(' + s + ')'; ukur.style.width = W * s + 'px'; ukur.style.height = fr.offsetHeight * s + 'px';
      }
      fr.onload = function () { atur(); w.querySelector('[data-cetak-ini]').disabled = false; };
      fr.srcdoc = /<head[^>]*>/i.test(t) ? t.replace(/<head[^>]*>/i, function (m) { return m + sisip; }) : sisip + t;
      kertas.innerHTML = ''; ukur.appendChild(fr); kertas.appendChild(ukur);
      w.querySelector('[data-besar]').onclick = function () { besar = !besar; atur(); };
      w.querySelector('[data-cetak-ini]').onclick = function () { fr.contentWindow.focus(); fr.contentWindow.__cetak(); };
    }).catch(function () { if (lapisCetak === w) kertas.innerHTML = '<div class="pq-kosong galat">' + MS.ikon('awas') + '<p>Pratinjau gagal dibuat. Coba lagi beberapa saat.</p></div>'; });
  }
  // true bila pratinjau tadi terbuka
  function tutupCetak() { if (!lapisCetak) return false; lapisCetak.remove(); lapisCetak = null; return true; }

  // ==================== perpindahan tampilan dalam satu halaman ====================
  // o.gambar(param) menggambar tampilan sesuai URL, o.induk(param) = query tampilan di atasnya.
  function rute(o) {
    var aktif = null, kotor = false;
    function kini() { return location.search.replace(/^\?/, ''); }
    function alamat(q) { return location.pathname + (q ? '?' + q : ''); }
    function jalan() { kotor = false; aktif = kini(); tutup(); o.gambar(new URLSearchParams(aktif)); scrollTo(0, 0); }
    function naik() {
      if (history.state && history.state.dalam) return history.back();
      history.replaceState(null, '', alamat(o.induk(new URLSearchParams(aktif)))); jalan();
    }
    window.addEventListener('popstate', function () {
      if (aktif === null) return;
      tutupCetak();
      if (kini() === aktif) return;
      if (terbuka() || kotor) {   // tombol kembali HP: tutup lembar dulu / jangan membuang isian tanpa bertanya
        history.pushState({ dalam: 1 }, '', alamat(aktif));
        if (terbuka()) return mintaTutup();
        return buangDulu().then(function (ya) { if (ya) { kotor = false; history.back(); } });
      }
      jalan();
    });
    return {
      mulai: jalan,
      ganti: function (q) { history.replaceState(history.state, '', alamat(q)); jalan(); },
      ke: function (q) { history.pushState({ dalam: 1 }, '', alamat(q)); jalan(); },
      kembali: function () { if (!kotor) return naik(); buangDulu().then(function (ya) { if (ya) { kotor = false; naik(); } }); },
      selesai: function () { kotor = false; naik(); },
      kotor: function () { kotor = true; },
      bersih: function () { kotor = false; }
    };
  }

  window.ML = { buka: buka, tutup: tutup, terbuka: terbuka, isian: isian, pilihan: pilihan, area: area, saklar: saklar, dua: dua, peringatan: peringatan, tombol: tombol, uang: uang, angka: angka,
    nilai: nilai, salah: salah, proses: proses, simpan: simpan, csv: csv, laporan: laporan, ajukan: ajukan, isiAju: isiAju, lamaAju: lamaAju, AJU: AJU, cetak: cetak, tutupCetak: tutupCetak, rute: rute, el: lembar };
})();
