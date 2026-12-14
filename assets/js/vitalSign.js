/**
 * Validasi tanda vital global (dimuat dari module/admin/library.php, berlaku di semua halaman yang memakainya).
 *
 * - Mengenali kolom vital sign dari id/name (suhu, nadi, respirasi/rr, saturasi/spo2, sistole/sistolik, diastole/diastolik,
 *   tinggi, berat, lingkar perut, termasuk variasi camelCase / snake_case).
 * - Nilai di luar batas wajar: kolom merah + pesan di bawahnya + toast, dan tombol simpan di form/modal yang sama DITAHAN
 *   sampai diperbaiki (batas kunci). Batas sama dengan utility/vitalSign.php (server juga menolak).
 * - Nilai wajar tapi di luar normal dewasa (mis. demam): hanya keterangan kuning, tetap boleh disimpan.
 * Matikan untuk satu kolom/area dengan atribut data-vs-off.
 */
(function () {
  'use strict';
  if (window.vitalSign) return;

  // [label, min, maks, satuan, normalMin, normalMaks, contoh]  (normal: dewasa, hanya untuk keterangan)
  var BATAS = {
    sistole: ['Tekanan darah sistole', 50, 300, 'mmHg', 90, 139, '120'],
    diastole: ['Tekanan darah diastole', 20, 200, 'mmHg', 60, 89, '80'],
    suhu: ['Suhu', 30, 43, '°C', 36, 37.5, '36,5'],
    nadi: ['Nadi', 20, 250, 'x/menit', 60, 100, '80'],
    respirasi: ['Respirasi', 4, 80, 'x/menit', 12, 24, '20'],
    saturasi: ['Saturasi (SpO₂)', 50, 100, '%', 95, 100, '98'],
    tinggi: ['Tinggi badan', 30, 250, 'cm', null, null, '160'],
    berat: ['Berat badan', 0.5, 350, 'kg', null, null, '60'],
    lingkar_perut: ['Lingkar perut', 20, 250, 'cm', null, null, '80']
  };
  var NAMA = {
    sistole: 'sistole', sistolik: 'sistole', tekanandarahsistole: 'sistole',
    diastole: 'diastole', diastolik: 'diastole', tekanandarahdiastole: 'diastole',
    suhu: 'suhu',
    nadi: 'nadi',
    respirasi: 'respirasi', rr: 'respirasi',
    saturasi: 'saturasi', spo2: 'saturasi', saturasioksigen: 'saturasi',
    tinggi: 'tinggi', tinggibadan: 'tinggi',
    berat: 'berat', beratbadan: 'berat',
    lingkarperut: 'lingkar_perut',
    tekanandarah: 'td' // satu kolom teks "120/80"
  };
  var TOMBOL_SIMPAN = /simpan|save|kirim|submit/i;

  function angkaTeks(n) { return String(Math.round(n * 10) / 10).replace('.', ','); }
  function norm(s) { return String(s || '').toLowerCase().replace(/[_\-\s]/g, ''); }

  function jenis(el) {
    if (!el || el.tagName !== 'INPUT' || el.type === 'hidden' || el.disabled || el.readOnly) return null;
    if (el.closest('[data-vs-off]')) return null;
    return NAMA[norm(el.id)] || NAMA[norm(el.name)] || null;
  }

  function baca(el) {
    var v = String(el.value || '').trim().replace(',', '.');
    if (v === '') return el.validity && el.validity.badInput ? NaN : null;
    return /^-?\d+(\.\d+)?$/.test(v) ? parseFloat(v) : NaN;
  }

  /** Cari pasangan sistole/diastole terdekat. */
  function pasangan(el, target) {
    for (var p = el.parentElement; p && p !== document.body; p = p.parentElement) {
      var c = p.querySelectorAll('input');
      for (var i = 0; i < c.length; i++) if (c[i] !== el && jenis(c[i]) === target) return c[i];
    }
    return null;
  }

  /** Hasil cek satu kolom: {tingkat: 'salah'|'perhatian'|null, pesan} */
  function cek(el) {
    var k = jenis(el);
    if (!k) return { tingkat: null };
    if (k === 'td') return cekTd(el);
    var b = BATAS[k], n = baca(el), rentang = angkaTeks(b[1]) + '–' + angkaTeks(b[2]) + ' ' + b[3];
    if (n === null) return { tingkat: null };
    if (isNaN(n)) return { tingkat: 'salah', pesan: b[0] + ' harus berupa angka (' + rentang + ').' };
    if (n < b[1] || n > b[2]) {
      var saran = 'Contoh pengisian: ' + b[6] + ' ' + b[3] + '.';
      if (k === 'suhu' && n >= 300 && n <= 430) saran = 'Sepertinya tanda koma terlewat: ' + angkaTeks(n) + ' → ' + angkaTeks(n / 10) + ' °C.';
      else if (k === 'tinggi' && n > 0.3 && n < 2.5) saran = 'Isi dalam sentimeter, bukan meter: ' + angkaTeks(n) + ' m → ' + angkaTeks(n * 100) + ' cm.';
      else if (k === 'berat' && n >= 1000) saran = 'Isi dalam kilogram, bukan gram: ' + angkaTeks(n) + ' g → ' + angkaTeks(n / 1000) + ' kg.';
      else if (n === 0) saran = 'Kosongkan bila tidak diukur.';
      return { tingkat: 'salah', pesan: b[0] + ' ' + angkaTeks(n) + ' ' + b[3] + ' di luar batas wajar (' + rentang + '). ' + saran };
    }
    if (k === 'sistole' || k === 'diastole') {
      var lain = pasangan(el, k === 'sistole' ? 'diastole' : 'sistole'), m = lain ? baca(lain) : null;
      if (m !== null && !isNaN(m)) {
        var s = k === 'sistole' ? n : m, d = k === 'sistole' ? m : n;
        if (s <= d) return {
          tingkat: 'salah', pesan: 'Sistole (' + angkaTeks(s) + ') harus lebih besar dari diastole (' + angkaTeks(d) + '). Mungkin terbalik?',
          // satu input-group sistole/diastole: pesan cukup ditulis sekali (di sistole)
          diam: k === 'diastole' && !!el.closest('.input-group') && el.closest('.input-group') === lain.closest('.input-group')
        };
      }
    }
    // keterangan normal dewasa; dilewati bila halaman sudah punya penanda normal sendiri (triase: .vf[data-min])
    if (b[4] !== null && !el.closest('[data-min][data-max]:not(input)')) {
      if (n < b[4]) return { tingkat: 'perhatian', pesan: 'Di bawah normal dewasa (' + angkaTeks(b[4]) + '–' + angkaTeks(b[5]) + ' ' + b[3] + ').' };
      if (n > b[5]) return { tingkat: 'perhatian', pesan: 'Di atas normal dewasa (' + angkaTeks(b[4]) + '–' + angkaTeks(b[5]) + ' ' + b[3] + ').' };
    }
    return { tingkat: null };
  }

  /** Kolom tekanan darah gabungan "120/80". */
  function cekTd(el) {
    var v = String(el.value || '').trim();
    if (v === '' || v === '/') return { tingkat: null };
    var m = v.match(/^(\d+(?:[.,]\d+)?)\s*\/\s*(\d+(?:[.,]\d+)?)$/);
    if (!m) return { tingkat: 'salah', pesan: 'Tekanan darah harus berformat sistole/diastole, contoh 120/80.' };
    var s = parseFloat(m[1].replace(',', '.')), d = parseFloat(m[2].replace(',', '.')), bs = BATAS.sistole, bd = BATAS.diastole;
    if (s < bs[1] || s > bs[2]) return { tingkat: 'salah', pesan: 'Sistole ' + angkaTeks(s) + ' mmHg di luar batas wajar (' + bs[1] + '–' + bs[2] + ' mmHg). Contoh pengisian: 120/80.' };
    if (d < bd[1] || d > bd[2]) return { tingkat: 'salah', pesan: 'Diastole ' + angkaTeks(d) + ' mmHg di luar batas wajar (' + bd[1] + '–' + bd[2] + ' mmHg). Contoh pengisian: 120/80.' };
    if (s <= d) return { tingkat: 'salah', pesan: 'Sistole (' + angkaTeks(s) + ') harus lebih besar dari diastole (' + angkaTeks(d) + '). Mungkin terbalik?' };
    if (s > bs[5] || d > bd[5]) return { tingkat: 'perhatian', pesan: 'Di atas normal dewasa (90–139 / 60–89 mmHg).' };
    if (s < bs[4] || d < bd[4]) return { tingkat: 'perhatian', pesan: 'Di bawah normal dewasa (90–139 / 60–89 mmHg).' };
    return { tingkat: null };
  }

  function wadahPesan(el) {
    var jangkar = el.closest('.input-group') || el;
    if (jangkar.parentElement && jangkar.parentElement.classList.contains('d-flex') && !jangkar.classList.contains('input-group')) jangkar = jangkar.parentElement;
    var id = el.id || el.name;
    var ada = jangkar.parentElement && jangkar.parentElement.querySelector(':scope > .vs-pesan[data-untuk="' + CSS.escape(id) + '"]');
    if (ada) return ada;
    var div = document.createElement('div');
    div.className = 'vs-pesan';
    div.setAttribute('data-untuk', id);
    div.setAttribute('role', 'alert');
    jangkar.insertAdjacentElement('afterend', div);
    return div;
  }

  function tampil(el, h) {
    el.classList.toggle('is-invalid', h.tingkat === 'salah');
    el.classList.toggle('vs-perhatian', h.tingkat === 'perhatian');
    if (h.tingkat === 'salah') el.setAttribute('aria-invalid', 'true'); else el.removeAttribute('aria-invalid');
    var tulis = h.tingkat && !h.diam;
    var w = (tulis || el.classList.contains('vs-ada-pesan')) ? wadahPesan(el) : null;
    if (!w) return h;
    el.classList.toggle('vs-ada-pesan', !!tulis);
    w.className = 'vs-pesan' + (!tulis ? '' : h.tingkat === 'salah' ? ' vs-salah' : h.tingkat === 'perhatian' ? ' vs-awas' : '');
    w.innerHTML = '';
    if (tulis) {
      var i = document.createElement('i');
      i.className = h.tingkat === 'salah' ? 'ti ti-alert-circle' : 'ti ti-info-circle';
      w.appendChild(i);
      w.appendChild(document.createTextNode(' ' + h.pesan));
    }
    return h;
  }

  function periksa(el) {
    var h = tampil(el, cek(el)), k = jenis(el);
    // perbarui pasangan TD agar pesan "sistole > diastole" muncul/hilang di keduanya
    if (k === 'sistole' || k === 'diastole') {
      var lain = pasangan(el, k === 'sistole' ? 'diastole' : 'sistole');
      if (lain) tampil(lain, cek(lain));
    }
    return h;
  }

  function toast(ikon, judul, teks) {
    if (window.Swal && Swal.fire) {
      Swal.fire({ toast: true, position: 'top-end', icon: ikon, title: judul, text: teks, timer: 5000, timerProgressBar: true, showConfirmButton: false });
    }
  }

  // ---- interaksi per kolom ----
  document.addEventListener('focusin', function (e) {
    var k = jenis(e.target);
    if (!k || k === 'td') return;
    // samakan validasi bawaan browser dengan batas di atas
    e.target.min = BATAS[k][1];
    e.target.max = BATAS[k][2];
    if (!e.target.getAttribute('step')) e.target.step = 'any';
  });
  document.addEventListener('input', function (e) {
    if (!jenis(e.target)) return;
    // saat mengetik: hanya hapus tanda merah bila sudah benar, pesan baru muncul saat kolom ditinggalkan
    var h = cek(e.target);
    if (h.tingkat !== 'salah' && e.target.classList.contains('is-invalid')) periksa(e.target);
  });
  document.addEventListener('change', function (e) {
    if (!jenis(e.target)) return;
    var nilaiLama = e.target.getAttribute('data-vs-ditoast');
    var h = periksa(e.target);
    if (h.tingkat === 'salah' && nilaiLama !== e.target.value) {
      e.target.setAttribute('data-vs-ditoast', e.target.value);
      toast('warning', 'Periksa nilai tanda vital', h.pesan);
    }
  });

  // ---- tahan simpan bila ada nilai di luar batas ----
  function kolomDalam(lingkup, form) {
    var semua = document.querySelectorAll('input'), out = [];
    for (var i = 0; i < semua.length; i++) {
      var el = semua[i];
      if (!jenis(el)) continue;
      if (form ? el.form === form : (lingkup === document || lingkup.contains(el))) out.push(el);
    }
    return out;
  }

  function tampilkanTab(el) {
    var pane = el.closest('.tab-pane');
    if (!pane || pane.classList.contains('active') || !pane.id) return;
    var t = document.querySelector('[data-bs-target="#' + CSS.escape(pane.id) + '"], a[href="#' + CSS.escape(pane.id) + '"]');
    if (t) t.click();
  }

  /** Cek semua kolom vital di lingkup; true bila boleh lanjut simpan. */
  function bolehSimpan(lingkup, form) {
    var salah = [];
    kolomDalam(lingkup, form).forEach(function (el) {
      var h = periksa(el);
      if (h.tingkat === 'salah') salah.push({ el: el, pesan: h.pesan });
    });
    if (!salah.length) return true;
    var pertama = salah[0].el;
    tampilkanTab(pertama);
    setTimeout(function () { try { pertama.focus({ preventScroll: false }); pertama.select && pertama.select(); } catch (x) {} }, 50);
    var pesan = salah.map(function (s) { return s.pesan; });
    if (window.Swal && Swal.fire && !pertama.closest('.modal.show')) {
      var ul = document.createElement('ul');
      ul.className = 'text-start mb-0 ps-3 small';
      pesan.forEach(function (p) { var li = document.createElement('li'); li.textContent = p; ul.appendChild(li); });
      Swal.fire({ icon: 'warning', title: 'Tanda vital belum wajar', html: ul, footer: 'Perbaiki kolom yang ditandai merah, lalu simpan lagi.', confirmButtonText: 'Perbaiki' })
        .then(function () { try { pertama.focus(); } catch (x) {} });
    } else if (window.Swal && Swal.fire) {
      toast('warning', 'Tanda vital belum wajar', pesan.join(' '));
    } else {
      alert('Tanda vital belum wajar:\n- ' + pesan.join('\n- '));
    }
    return false;
  }

  function lingkupTombol(btn) {
    return btn.closest('.modal, .tab-pane, .card, .offcanvas') || document;
  }

  document.addEventListener('click', function (e) {
    var btn = e.target.closest && e.target.closest('button, input[type=submit], a.btn');
    if (!btn || btn.closest('[data-vs-off]') || btn.hasAttribute('data-vs-lewati')) return;
    var submit = (btn.tagName === 'BUTTON' && (btn.getAttribute('type') || 'submit') === 'submit' && btn.form) || (btn.type === 'submit' && btn.form);
    var teks = (btn.id || '') + ' ' + (btn.name || '') + ' ' + (btn.textContent || btn.value || '');
    if (!submit && !TOMBOL_SIMPAN.test(teks)) return;
    var form = btn.form || null, ok;
    if (form && kolomDalam(null, form).length) ok = bolehSimpan(null, form);
    else if (TOMBOL_SIMPAN.test(teks)) ok = bolehSimpan(lingkupTombol(btn), null); // tombol simpan AJAX di luar form
    else return;
    if (!ok) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  }, true);

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || form.closest('[data-vs-off]')) return;
    if (!bolehSimpan(null, form)) {
      e.preventDefault();
      e.stopImmediatePropagation();
    }
  }, true);

  var css = document.createElement('style');
  css.textContent = '.vs-pesan{font-size:.78rem;line-height:1.3;margin-top:.25rem}.vs-pesan:empty{display:none}' +
    '.vs-pesan.vs-salah{color:var(--bs-danger,#dc3545);font-weight:500}.vs-pesan.vs-awas{color:#b7791f}' +
    'input.vs-perhatian{border-color:#f0ad4e!important}';
  document.head.appendChild(css);

  window.vitalSign = { BATAS: BATAS, cek: cek, periksa: periksa, bolehSimpan: bolehSimpan };
})();
