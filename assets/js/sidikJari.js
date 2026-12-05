/**
 * Panel sidik jari pasien (scanner USB Fingerspot + aplikasi FlexCodeSDK.exe di PC loket).
 *   SidikJari.panel(elemen, idPatient, namaPasien) -> tampilkan status + tombol Rekam / Verifikasi
 *   SidikJari.tautkan(visitID)                       -> catat kunjungan yang diverifikasi sidik jari
 * Server: controller/admisi/sidikJariController.php, endpoint SDK module/fingerspot/fingerspot-sdk.php.
 */
(function () {
    const API = 'controller/admisi/sidikJariController.php';
    const JARI = {
        jempol_kanan: 'Jempol kanan', telunjuk_kanan: 'Telunjuk kanan', tengah_kanan: 'Jari tengah kanan',
        jempol_kiri: 'Jempol kiri', telunjuk_kiri: 'Telunjuk kiri', tengah_kiri: 'Jari tengah kiri'
    };
    const esc = s => String(s == null ? '' : s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const tgl = s => { if (!s) return '-'; const d = new Date(String(s).replace(' ', 'T')); return isNaN(d) ? s : d.toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' }); };
    let ctx = null;          // {el, id, nama}
    let tokenVerif = null;   // token verifikasi berhasil untuk pasien aktif
    let polling = null;

    function api(data, post) {
        const opsi = { cache: 'no-store', credentials: 'same-origin' };
        let url = API;
        if (post) { opsi.method = 'POST'; opsi.body = new URLSearchParams(data); }
        else url += '?' + new URLSearchParams(data);
        return fetch(url, opsi).then(r => r.json().catch(() => ({ success: false, message: 'Respons server tidak valid (HTTP ' + r.status + ')' })));
    }

    function render(st) {
        if (!ctx) return;
        const el = ctx.el;
        if (!st || !st.success) { el.innerHTML = `<div class="sj-box small text-danger"><i class="fas fa-fingerprint me-1"></i>${esc((st && st.message) || 'Gagal memuat status sidik jari')}</div>`; return; }
        if (!st.alat) {
            el.innerHTML = `<div class="sj-box small text-muted"><i class="fas fa-fingerprint me-1"></i>Alat sidik jari belum diatur${st.bisa_hapus ? ' — <a href="module/admin/setting_sidik_jari">atur di Pengaturan &gt; Sidik Jari</a>' : ''}.</div>`;
            return;
        }
        const verifOk = tokenVerif && tokenVerif.id === ctx.id;
        let html = '<div class="sj-box d-flex align-items-center flex-wrap gap-2">';
        html += `<span class="sj-ico ${st.terdaftar ? (verifOk ? 'ok' : 'ada') : ''}"><i class="fas fa-fingerprint"></i></span><div class="flex-grow-1 small" style="min-width:160px">`;
        if (st.terdaftar) {
            html += verifOk ? `<b class="text-success"><i class="fas fa-circle-check me-1"></i>Terverifikasi sidik jari</b><div class="text-muted">${esc(tokenVerif.jam)}</div>`
                : `<b>Sidik jari terekam</b><div class="text-muted">${esc(st.jari || '-')} · ${esc(tgl(st.tanggal))}${st.verifikasi_terakhir ? ' · verifikasi terakhir ' + esc(tgl(st.verifikasi_terakhir)) : ''}</div>`;
        } else {
            html += '<b>Belum ada sidik jari</b><div class="text-muted">Rekam sidik jari pasien untuk verifikasi identitas berikutnya.</div>';
        }
        html += '</div><div class="d-flex gap-1 flex-wrap">';
        if (st.terdaftar && !verifOk) html += '<button type="button" class="btn btn-sm btn-success" data-sj="verifikasi"><i class="fas fa-fingerprint me-1"></i>Verifikasi</button>';
        html += `<button type="button" class="btn btn-sm ${st.terdaftar ? 'btn-outline-secondary' : 'btn-primary'}" data-sj="daftar"><i class="fas fa-hand-pointer me-1"></i>${st.terdaftar ? 'Rekam ulang' : 'Rekam sidik jari'}</button>`;
        if (st.terdaftar && st.bisa_hapus) html += '<button type="button" class="btn btn-sm btn-outline-danger" data-sj="hapus" title="Hapus sidik jari"><i class="fas fa-trash"></i></button>';
        html += '</div></div>';
        el.innerHTML = html;
    }

    function muat() {
        if (!ctx) return;
        const id = ctx.id;
        ctx.el.innerHTML = '<div class="sj-box small text-muted"><span class="spinner-border spinner-border-sm me-2"></span>Memuat status sidik jari…</div>';
        api({ aksi: 'status', id_patient: id }).then(st => { if (ctx && ctx.id === id) { ctx.st = st; render(st); } });
    }

    function bukaSdk(href) {
        const a = document.createElement('a');
        a.href = href;
        a.style.display = 'none';
        document.body.appendChild(a);
        a.click();
        setTimeout(() => a.remove(), 500);
    }

    function berhenti() { if (polling) { clearInterval(polling); polling = null; } }

    async function jalankan(jenis) {
        if (!ctx) return;
        const id = ctx.id, nama = ctx.nama;
        let jari = '';
        if (jenis === 'daftar') {
            const r = await Swal.fire({
                title: 'Rekam sidik jari', html: `<div class="small text-muted mb-2">${esc(nama)}</div>Pilih jari yang akan direkam:`,
                input: 'select', inputOptions: JARI, inputValue: 'jempol_kanan', showCancelButton: true, confirmButtonText: 'Mulai rekam', cancelButtonText: 'Batal'
            });
            if (!r.isConfirmed) return;
            jari = r.value;
        }
        const m = await api({ aksi: 'mulai', id_patient: id, jenis, jari }, true);
        if (!m.success) return Swal.fire('Sidik jari', m.message || 'Gagal memulai', 'error');
        bukaSdk(m.href);
        const batas = (m.batas || 20) + 40;
        let sisa = batas;
        const judul = jenis === 'daftar' ? 'Tempelkan jari pada alat' : 'Verifikasi sidik jari';
        const ket = jenis === 'daftar'
            ? `Tempelkan <b>${esc(JARI[jari])}</b> pasien ke scanner <b>4 kali</b> sampai aplikasi Fingerspot selesai.`
            : 'Minta pasien menempelkan jari yang sudah direkam ke scanner.';
        Swal.fire({
            title: judul,
            html: `<div class="mb-2"><i class="fas fa-fingerprint fa-3x text-primary sj-denyut"></i></div><div>${ket}</div>
                   <div class="small text-muted mt-2">Menunggu aplikasi FlexCode SDK… <span id="sjSisa">${sisa}</span> detik</div>
                   <div class="small text-muted mt-1">Aplikasi tidak terbuka? Pastikan FlexCodeSDK terpasang di PC ini. <a href="#" id="sjUlang">Buka ulang</a></div>`,
            showConfirmButton: false, showCancelButton: true, cancelButtonText: 'Batal', allowOutsideClick: false,
            didOpen: () => { const u = document.getElementById('sjUlang'); if (u) u.onclick = e => { e.preventDefault(); bukaSdk(m.href); }; }
        }).then(r => { if (r.dismiss) berhenti(); });
        berhenti();
        polling = setInterval(() => {
            sisa--;
            const s = document.getElementById('sjSisa'); if (s) s.textContent = Math.max(0, sisa);
            if (sisa % 2) return; // cek tiap ±2 detik
            api({ aksi: 'cek', t: m.token }).then(c => {
                if (!polling || !c.success) return;
                if (c.status === 'menunggu' && sisa > 0) return;
                berhenti();
                if (c.status === 'berhasil') {
                    if (jenis === 'verifikasi') tokenVerif = { id, token: m.token, jam: 'Diverifikasi ' + new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) };
                    Swal.fire({ icon: 'success', title: jenis === 'daftar' ? 'Sidik jari tersimpan' : 'Sidik jari cocok', text: nama, timer: 1800, showConfirmButton: false });
                } else {
                    Swal.fire({ icon: 'error', title: jenis === 'daftar' ? 'Rekam sidik jari gagal' : 'Verifikasi gagal',
                        text: c.status === 'menunggu' || c.status === 'kedaluwarsa' ? (jenis === 'verifikasi' ? 'Sidik jari tidak cocok atau waktu habis.' : 'Waktu habis, ulangi rekam.') : (c.pesan || 'Gagal') });
                }
                if (ctx && ctx.id === id) muat();
            });
        }, 1000);
    }

    async function hapus() {
        if (!ctx) return;
        const r = await Swal.fire({ icon: 'warning', title: 'Hapus sidik jari?', text: ctx.nama, showCancelButton: true, confirmButtonText: 'Hapus', cancelButtonText: 'Batal' });
        if (!r.isConfirmed) return;
        const h = await api({ aksi: 'hapus', id_patient: ctx.id }, true);
        if (!h.success) return Swal.fire('Gagal', h.message || 'Gagal menghapus', 'error');
        if (tokenVerif && tokenVerif.id === ctx.id) tokenVerif = null;
        muat();
    }

    document.addEventListener('click', e => {
        const b = e.target.closest('[data-sj]');
        if (!b || !ctx || !ctx.el.contains(b)) return;
        const a = b.dataset.sj;
        if (a === 'hapus') hapus(); else jalankan(a);
    });

    if (!document.getElementById('sjGaya')) {
        const st = document.createElement('style');
        st.id = 'sjGaya';
        st.textContent = `.sj-box{border:1px dashed #d6dce5;border-radius:12px;padding:10px 12px;background:#fbfcfe}
.sj-ico{width:38px;height:38px;border-radius:10px;display:inline-flex;align-items:center;justify-content:center;background:#eef2f7;color:#7c8fac;font-size:1.15rem}
.sj-ico.ada{background:#e8efff;color:#5d87ff}.sj-ico.ok{background:#e6fffa;color:#13a689}
@keyframes sjDenyut{0%,100%{opacity:1}50%{opacity:.35}}.sj-denyut{animation:sjDenyut 1.2s ease-in-out infinite}`;
        document.head.appendChild(st);
    }

    window.SidikJari = {
        panel(el, idPatient, nama) {
            if (!el) return;
            berhenti();
            if (!idPatient) { ctx = null; el.innerHTML = ''; return; }
            if (!tokenVerif || tokenVerif.id !== idPatient) tokenVerif = null;
            ctx = { el, id: idPatient, nama: nama || '' };
            muat();
        },
        kosongkan(el) { berhenti(); ctx = null; tokenVerif = null; if (el) el.innerHTML = ''; },
        terverifikasi() { return !!(tokenVerif && ctx && tokenVerif.id === ctx.id); },
        tautkan(visitID) {
            if (!tokenVerif || !visitID) return;
            const t = tokenVerif.token;
            tokenVerif = null;
            api({ aksi: 'tautkan', t, visit_ID: visitID }, true);
        }
    };
})();
