/*
 * Panduan suara kiosk antrean (module/admisi/counter-ticket) untuk pasien disabilitas / lansia.
 * - Setiap tombol / pilihan yang disentuh dibacakan (Web Speech API, bahasa Indonesia) + bunyi klik singkat.
 * - Pindah langkah, pesan dialog, dan nomor antrean dibacakan otomatis.
 * - Tombol #ktSuaraToggle menyalakan / mematikan suara (tersimpan di perangkat, default aktif).
 * Tidak mengubah alur halaman: hanya mendengarkan event klik & perubahan tampilan.
 */
(function () {
  'use strict';
  const KUNCI = 'kioskSuara';
  const synth = window.speechSynthesis || null;
  let aktif = localStorage.getItem(KUNCI) !== '0';
  let suaraId = null;
  let terakhir = { teks: '', waktu: 0 };
  let audioCtx = null;

  function pilihSuara() {
    if (!synth) return;
    const v = synth.getVoices();
    suaraId = v.find(x => /^id([-_]|$)/i.test(x.lang) && /google/i.test(x.name)) || v.find(x => /^id([-_]|$)/i.test(x.lang)) || null;
  }
  if (synth) {
    pilihSuara();
    if ('onvoiceschanged' in synth) synth.addEventListener('voiceschanged', pilihSuara);
  }

  const bersih = s => String(s || '').replace(/\s+/g, ' ').replace(/\(\s*\d+\s*\)/g, '').trim();

  /** baca teks; potong = hentikan ucapan sebelumnya (untuk sentuhan baru) */
  function ucap(teks, potong) {
    teks = bersih(teks);
    if (!aktif || !synth || !teks) return;
    const now = Date.now();
    if (teks === terakhir.teks && now - terakhir.waktu < 700) return; // cegah dobel (label + input)
    terakhir = { teks, waktu: now };
    if (potong) synth.cancel();
    const u = new SpeechSynthesisUtterance(teks.slice(0, 300));
    u.lang = 'id-ID';
    if (suaraId) u.voice = suaraId;
    u.rate = 0.95;
    synth.speak(u);
  }

  function bunyi() {
    if (!aktif) return;
    try {
      audioCtx = audioCtx || new (window.AudioContext || window.webkitAudioContext)();
      const o = audioCtx.createOscillator(), g = audioCtx.createGain();
      o.frequency.value = 880;
      g.gain.setValueAtTime(0.12, audioCtx.currentTime);
      g.gain.exponentialRampToValueAtTime(0.0001, audioCtx.currentTime + 0.08);
      o.connect(g).connect(audioCtx.destination);
      o.start();
      o.stop(audioCtx.currentTime + 0.09);
    } catch (e) { /* abaikan */ }
  }

  /** "A-012" -> "A 0 1 2" agar dibaca per karakter */
  const eja = s => bersih(s).replace(/[-–]/g, ' ').split('').join(' ').replace(/\s+/g, ' ');

  const NAMA_TOMBOL = { BACKSPACE: 'hapus', ' ': 'spasi', DONE: 'selesai' };

  function teksElemen(el) {
    if (el.matches('[data-key]')) {
      const k = el.getAttribute('data-key');
      return NAMA_TOMBOL[k] || k.toLowerCase();
    }
    if (el.matches('.kt-choice-btn')) {
      const t = el.querySelector('.kt-choice-title'), d = el.querySelector('.kt-choice-desc');
      return (t ? t.textContent : '') + '. ' + (d ? d.textContent : '');
    }
    if (el.matches('input[type="radio"], input[type="checkbox"]')) {
      const l = el.id && document.querySelector('label[for="' + el.id + '"]');
      return l ? l.innerText : '';
    }
    return el.getAttribute('aria-label') || el.getAttribute('title') || el.innerText || el.value || '';
  }

  // sentuhan pada tombol / pilihan
  document.addEventListener('click', e => {
    if (e.target.closest('#ktSuaraToggle')) return;
    const el = e.target.closest('button, a, label, [role="button"], .pd-item, .pd-dk, input[type="radio"], input[type="checkbox"]');
    if (!el || el.closest('#ktPrintFrame')) return;
    bunyi();
    ucap(teksElemen(el), true);
  }, true);

  // kolom isian: bacakan petunjuknya saat disentuh
  document.addEventListener('focusin', e => {
    const el = e.target;
    if (!el.matches || !el.matches('input:not([type="radio"]):not([type="checkbox"]), select, textarea')) return;
    ucap(el.getAttribute('data-kb-label') || el.getAttribute('aria-label') || el.getAttribute('placeholder') || '', false);
  });

  // pindah langkah: bacakan judul langkah (dan nomor antrean di layar hasil)
  function umumkanLangkah(sec) {
    if (sec.id === 'ktStepResult') {
      setTimeout(() => {
        const no = (document.getElementById('ktTicketNumber') || {}).textContent || '';
        const lab = (document.getElementById('ktTicketLabel') || {}).textContent || 'Nomor antrean Anda';
        const lay = (document.getElementById('ktTicketSubtitle') || {}).textContent || '';
        ucap(`${lab}. ${eja(no)}. ${lay}. Silakan ambil tiket Anda dan tunggu panggilan.`, true);
      }, 300);
      return;
    }
    const h = sec.querySelector('h2, h3');
    const p = sec.querySelector('.kt-hero-sub, h3 + p');
    if (h) ucap(h.textContent + (p ? '. ' + p.textContent : ''), false);
  }
  const langkah = document.querySelectorAll('section[id^="ktStep"]');
  const obsLangkah = new MutationObserver(list => {
    list.forEach(m => {
      const s = m.target;
      const tadiSembunyi = (m.oldValue || '').split(/\s+/).includes('d-none');
      if (tadiSembunyi && !s.classList.contains('d-none')) umumkanLangkah(s);
    });
  });
  langkah.forEach(s => obsLangkah.observe(s, { attributes: true, attributeFilter: ['class'], attributeOldValue: true }));

  // dialog SweetAlert: bacakan judul & isi
  new MutationObserver(list => {
    list.forEach(m => m.addedNodes.forEach(n => {
      if (n.nodeType !== 1) return;
      const pop = n.matches('.swal2-container') ? n.querySelector('.swal2-popup') : (n.matches('.swal2-popup') ? n : null);
      if (!pop) return;
      setTimeout(() => {
        const t = pop.querySelector('.swal2-title'), c = pop.querySelector('.swal2-html-container');
        ucap((t ? t.innerText : '') + '. ' + (c ? c.innerText : ''), true);
      }, 150);
    }));
  }).observe(document.body, { childList: true });

  // tombol nyala / mati suara
  const tombol = document.getElementById('ktSuaraToggle');
  function tampilTombol() {
    if (!tombol) return;
    tombol.classList.toggle('mati', !aktif);
    tombol.setAttribute('aria-pressed', aktif ? 'true' : 'false');
    tombol.innerHTML = aktif
      ? '<i class="fas fa-volume-high me-2"></i>Suara Aktif'
      : '<i class="fas fa-volume-xmark me-2"></i>Suara Mati';
  }
  if (tombol) {
    if (!synth) tombol.title = 'Browser tidak mendukung suara';
    tombol.addEventListener('click', () => {
      aktif = !aktif;
      localStorage.setItem(KUNCI, aktif ? '1' : '0');
      tampilTombol();
      if (aktif) { bunyi(); ucap('Panduan suara aktif', true); } else if (synth) synth.cancel();
    });
    tampilTombol();
  }

  window.KioskSuara = { ucap, eja };
})();
