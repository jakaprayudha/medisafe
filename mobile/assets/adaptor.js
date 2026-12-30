/*
 * Adaptor form pemeriksaan mobile. Logika form dokter tetap satu sumber dengan web (controller/admisi/helper.js dan
 * controller/doctor/kunjunganrj.js); berkas ini hanya mengganti komponen tampilannya dengan versi mobile:
 *   select2 -> lembar pilihan dengan pencarian, SweetAlert -> MS.tanya / MS.toast, modal Bootstrap -> lembar bawah,
 *   flatpickr -> pemilih tanggal bawaan HP. Dimuat setelah jQuery, sebelum helper.js.
 */
(function ($) {
  'use strict';
  var esc = MS.esc;

  // skrip web memakai alamat relatif dari akar situs, sedangkan <base> aplikasi adalah /mobile/
  var perlu = /^(controller|module|uploads|assets\/js)\//;
  $.ajaxPrefilter(function (o) { if (perlu.test(o.url)) o.url = '../' + o.url; });
  var bukaAsli = window.open;
  window.open = function (u, t, s) { return bukaAsli.call(window, perlu.test(String(u)) ? '../' + u : u, t, s); };

  // ---------- SweetAlert ----------
  var tutupKini = null, JENIS = { warning: 'awas', error: 'err', success: 'ok' };
  // satu kesalahan yang menandai dua kolom (mis. sistole/diastole) cukup disebut sekali
  function tunggalkan(el) { var ada = {}; el.querySelectorAll('li').forEach(function (l) { var t = l.textContent.trim(); if (ada[t]) l.remove(); ada[t] = 1; }); }
  window.Swal = {
    fire: function (a, b, c) {
      var o = typeof a === 'object' && a !== null ? a : { title: a, text: b, icon: c };
      if (o.toast) { MS.toast(o.text || o.title || '', o.icon === 'success' ? 'ok' : o.icon === 'error' || o.icon === 'warning' ? 'err' : ''); return Promise.resolve({ isConfirmed: false }); }
      Swal.close();
      var satu = !o.showCancelButton, html = o.html;
      if (o.footer) { var k = document.createElement('div'); if (html instanceof Node) k.appendChild(html); else k.innerHTML = html || esc(o.text || ''); k.insertAdjacentHTML('beforeend', '<p class="mt-kaki">' + o.footer + '</p>'); html = k; }
      return MS.tanya({
        judul: o.title, isi: o.text, html: html, jenis: JENIS[o.icon] || '', bahaya: o.icon === 'warning' && !satu && /hapus|batal/i.test(o.confirmButtonText || ''),
        ya: o.showConfirmButton === false ? null : o.confirmButtonText || 'OK', tidak: satu ? null : o.cancelButtonText || 'Batal', tetap: o.allowOutsideClick === false,
        saatBuka: function (tutup, el) { tutupKini = tutup; tunggalkan(el); if (o.timer) setTimeout(function () { tutup(false); }, o.timer); if (o.didOpen) o.didOpen(el); }
      }).then(function (ya) { return { isConfirmed: ya, isDismissed: !ya, value: ya }; });
    },
    close: function () { if (tutupKini) { tutupKini(false); tutupKini = null; } },
    showLoading: function () { var i = document.querySelector('.mt-lembar .mt-isi'); if (i) { i.hidden = false; i.insertAdjacentHTML('afterbegin', '<span class="m-spin tampil"></span>'); } }
  };

  // ---------- select2 ----------
  function teksPilih(sel) { var o = sel.options[sel.selectedIndex]; return o && o.value !== '' ? o.textContent.trim() : ''; }
  function segarkan(sel) {
    var b = sel.__tombol; if (!b) return;
    var t = teksPilih(sel), kosong = (sel.options[0] && sel.options[0].value === '' ? sel.options[0].textContent.trim() : '') || sel.__opsi.placeholder || 'Pilih';
    b.firstChild.textContent = t || kosong;
    b.classList.toggle('kosong', !t);
    b.disabled = sel.disabled;
  }
  function pasang(sel, opsi) {
    sel.__opsi = $.extend(sel.__opsi || {}, opsi);
    (opsi.data || []).forEach(function (d) { sel.add(new Option(d.text, d.id, false, false)); });
    if (!sel.__tombol) {
      var b = document.createElement('button');
      b.type = 'button'; b.className = 'pf-input pf-pilih'; b.innerHTML = '<span></span>' + MS.ikon('bawah');
      b.setAttribute('aria-haspopup', 'dialog');
      var l = sel.id && document.querySelector('label[for="' + sel.id + '"]');
      if (l) { l.id = l.id || 'lbl-' + sel.id; b.id = 'btn-' + sel.id; l.setAttribute('for', b.id); b.setAttribute('aria-labelledby', l.id + ' ' + b.id); }
      sel.classList.add('pf-asli'); sel.tabIndex = -1; sel.setAttribute('aria-hidden', 'true');
      sel.insertAdjacentElement('afterend', b);
      sel.__tombol = b;
      b.addEventListener('click', function () { bukaPilihan(sel); });
      $(sel).on('change.select2', function () { segarkan(sel); });
      new MutationObserver(function () { segarkan(sel); }).observe(sel, { childList: true, subtree: true, attributes: true, attributeFilter: ['disabled'] });
    }
    segarkan(sel);
  }
  function bukaPilihan(sel) {
    if (sel.disabled) return;
    var o = sel.__opsi, ajax = o.ajax, jumlah = sel.options.length, cari = !!ajax || jumlah > 8, l = sel.id && document.getElementById('lbl-' + sel.id);
    var w = document.createElement('div');
    w.className = 'mt-wadah pilihan';
    w.innerHTML = '<div class="pa-lapis"></div><div class="pa-lembar mt-pilihan' + (cari ? ' tinggi' : '') + '" role="dialog" aria-modal="true"><div class="pa-lembar-pegangan"></div>'
      + '<div class="pa-lembar-atas"><h2></h2><button type="button" class="pb-tombol" aria-label="Tutup">' + MS.ikon('tutup') + '</button></div>'
      + (cari ? '<label class="pr-cari-kotak"><span>' + MS.ikon('cari') + '</span><span class="pm-sr">Cari</span><input type="search" autocomplete="off" placeholder="' + (ajax ? 'Ketik kode atau nama, minimal 3 huruf' : 'Cari') + '"></label>' : '')
      + '<div class="mt-daftar" role="listbox"></div>' + (o.allowClear && sel.value ? '<button type="button" class="mt-hapus">Hapus pilihan</button>' : '') + '</div>';
    w.querySelector('h2').textContent = l ? l.textContent.replace('*', '').trim() : 'Pilih';
    document.body.appendChild(w);
    var lapis = w.firstChild, lembar = w.lastChild, daftar = w.querySelector('.mt-daftar'), inp = w.querySelector('input'), hasil = [], jam = 0, xhr = null;
    function tutup() { lapis.classList.remove('buka'); lembar.classList.remove('buka'); document.removeEventListener('keydown', kunci); if (xhr) xhr.abort(); setTimeout(function () { w.remove(); }, 230); sel.__tombol.focus({ preventScroll: true }); }
    function kunci(e) { if (e.key === 'Escape') tutup(); }
    function pesan(t) { daftar.innerHTML = '<p class="mt-pesan">' + esc(t) + '</p>'; }
    function tulis(a) {
      hasil = a;
      if (!a.length) return pesan(ajax ? 'Diagnosis tidak ditemukan.' : 'Tidak ada pilihan yang cocok.');
      daftar.innerHTML = a.map(function (x, i) {
        var akt = String(x.id) === String(sel.value || ''), t = String(x.text), tacc = / : (NON )?TACC$/.exec(t);
        return '<button type="button" role="option" aria-selected="' + akt + '" data-i="' + i + '"' + (akt ? ' class="aktif"' : '') + '><span>' + esc(tacc ? t.slice(0, tacc.index) : t) + '</span>'
          + (tacc ? '<em class="' + (tacc[1] ? 'bisa' : 'tacc') + '">' + (tacc[1] ? 'Non TACC' : 'TACC') + '</em>' : '') + (akt ? MS.ikon('cek') : '') + '</button>';
      }).join('');
    }
    function lokal() {
      var q = inp ? inp.value.trim().toLowerCase() : '';
      tulis([].slice.call(sel.options).filter(function (x) { return x.value !== '' && !x.disabled && (!q || x.textContent.toLowerCase().indexOf(q) !== -1); }).map(function (x) { return { id: x.value, text: x.textContent.trim() }; }));
    }
    function jauh() {
      var q = inp.value.trim(), min = o.minimumInputLength || 0;
      clearTimeout(jam);
      if (xhr) { xhr.abort(); xhr = null; }
      if (q.length < min) return pesan('Ketik ' + (min - q.length) + ' huruf lagi untuk mencari.');
      pesan('Mencari…');
      jam = setTimeout(function () {
        var ini = xhr = $.ajax({ url: ajax.url, dataType: ajax.dataType || 'json', data: ajax.data({ term: q }) });
        ini.done(function (d) { if (ini === xhr) { xhr = null; tulis(ajax.processResults(d).results); } })
          .fail(function (x, s) { if (s !== 'abort' && ini === xhr) { xhr = null; pesan('Gagal mengambil daftar. Periksa koneksi lalu coba lagi.'); } });
      }, ajax.delay || 250);
    }
    daftar.addEventListener('click', function (e) {
      var b = e.target.closest('[data-i]'); if (!b) return;
      var x = hasil[+b.getAttribute('data-i')], $s = $(sel);
      if (ajax && ![].some.call(sel.options, function (p) { return p.value === String(x.id); })) sel.add(new Option(x.text, x.id, true, true));
      $s.val(String(x.id)).trigger('change');
      $s.trigger({ type: 'select2:select', params: { data: x } });
      tutup();
    });
    var hp = w.querySelector('.mt-hapus');
    if (hp) hp.onclick = function () { $(sel).val(null).trigger('change').trigger('select2:clear'); tutup(); };
    lapis.onclick = tutup;
    w.querySelector('.pb-tombol').onclick = tutup;
    document.addEventListener('keydown', kunci);
    if (inp) inp.addEventListener('input', ajax ? jauh : lokal);
    if (ajax) pesan('Ketik minimal ' + (o.minimumInputLength || 1) + ' huruf untuk mencari.'); else lokal();
    requestAnimationFrame(function () { requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); }); });
    if (ajax && inp) inp.focus({ preventScroll: true });
    var akt = daftar.querySelector('.aktif'); if (akt) daftar.scrollTop = akt.offsetTop - 80;
  }
  $.fn.select2 = function (o) {
    return this.each(function () {
      if (this.tagName !== 'SELECT') return;
      if (o === 'open') return bukaPilihan(this);
      if (typeof o !== 'string') pasang(this, o || {});
    });
  };

  // ---------- flatpickr & modal Bootstrap ----------
  window.flatpickr = function (s, o) {
    var el = document.querySelector(s); if (!el) return;
    var kini = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Jakarta' });
    if (o && o.minDate === 'today') el.min = kini;
    if (o && o.defaultDate === 'today' && !el.value) el.value = kini;
  };
  $.fn.modal = function (a) {
    return this.each(function () {
      var m = this, lapis = m.querySelector('.pa-lapis'), lembar = m.querySelector('.pa-lembar');
      if (a === 'show') { m.hidden = false; requestAnimationFrame(function () { requestAnimationFrame(function () { lapis.classList.add('buka'); lembar.classList.add('buka'); }); }); }
      else { lapis.classList.remove('buka'); lembar.classList.remove('buka'); setTimeout(function () { m.hidden = true; }, 230); }
    });
  };
  $(document).on('click', '[data-tutup-modal]', function () { $(this).closest('.pf-modal').modal('hide'); });

  // ---------- kepala form: pasien, kembali, dan penjagaan isian yang belum disimpan ----------
  window.FormPeriksa = function () {
    var q = new URLSearchParams(location.search), no = q.get('no') || '', rm = q.get('rm') || '';
    if (!no) { location.replace('periksa'); return null; }
    var k = document.getElementById('mKembali'), ubah = false;
    k.innerHTML = MS.ikon('kembali');
    k.href = 'rekam-medis?no=' + encodeURIComponent(no) + '&rm=' + encodeURIComponent(rm);
    document.querySelectorAll('input[name=nomor_visit]').forEach(function (x) { x.value = no; });
    document.querySelectorAll('input[name=nomor_rm]').forEach(function (x) { x.value = rm; });
    function nama() { try { var p = JSON.parse(sessionStorage.getItem('ms_pasien') || 'null'); if (p && p.no === no) { document.getElementById('mSub').textContent = p.nama + ' · ' + p.ket; return true; } } catch (e) {} return false; }
    // dibuka langsung tanpa lewat rekam medis: ambil data pasien dari server
    function info() {
      return fetch('rekam.php?no=' + encodeURIComponent(no), { credentials: 'same-origin', cache: 'no-store', headers: { 'X-Requested-With': 'medisafe-mobile' } }).then(function (r) { return r.json(); }).then(function (d) {
        if (!d.ok) return;
        try { sessionStorage.setItem('ms_pasien', JSON.stringify({ no: no, nama: d.pasien.nama, ket: [d.pasien.gender, d.pasien.umur, MS.rm(d.pasien.rm)].filter(Boolean).join(' · ') })); } catch (e) {}
        nama();
        return d;
      }).catch(function () {});
    }
    nama();
    MS.sesi();
    // hanya perubahan dari pengguna (bukan saat data dimuat) yang dianggap belum disimpan
    document.addEventListener('input', function (e) { if (e.isTrusted && e.target.form) ubah = true; }, true);
    document.addEventListener('click', function (e) { if (e.isTrusted && e.target.closest('.mt-pilihan [data-i], [data-picker-for] button, .pilihFaskes, .mt-hapus')) ubah = true; }, true);
    window.addEventListener('beforeunload', function (e) { if (ubah) { e.preventDefault(); e.returnValue = ''; } });
    k.addEventListener('click', function (e) {
      if (!ubah) return;
      e.preventDefault(); e.stopImmediatePropagation();
      MS.tanya({ jenis: 'awas', judul: 'Keluar tanpa menyimpan?', isi: 'Isian yang belum disimpan akan hilang.', ya: 'Keluar', tidak: 'Lanjut mengisi', bahaya: true }).then(function (ya) { if (ya) { ubah = false; location.href = k.href; } });
    });
    return { no: no, rm: rm, info: info, bersih: function () { ubah = false; } };
  };
})(jQuery);
