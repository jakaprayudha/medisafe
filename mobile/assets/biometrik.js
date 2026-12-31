/*
 * Login biometrik (WebAuthn) aplikasi mobile: sidik jari, wajah, atau PIN HP. Server: mobile/auth.php aksi bio_*.
 * Kunci dibuat dan disimpan HP; di localStorage hanya ada id kunci dan nama pemilik supaya tombolnya tampil di HP yang sudah diaktifkan.
 * MS.bio.siap() -> Promise<boolean>  MS.bio.ingatan() -> {id, nama}|null  MS.bio.aktifkan(password)  MS.bio.masuk()  (keduanya Promise<{ok, pesan, batal?}>)
 */
(function () {
  var KUNCI = 'ms_bio';
  function kode(b) { var s = '', a = new Uint8Array(b); for (var i = 0; i < a.length; i++) s += String.fromCharCode(a[i]); return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, ''); }
  function buka(t) { var s = atob(t.replace(/-/g, '+').replace(/_/g, '/')), a = new Uint8Array(s.length); for (var i = 0; i < s.length; i++) a[i] = s.charCodeAt(i); return a; }
  function ingatan() { try { var d = JSON.parse(localStorage.getItem(KUNCI) || 'null'); return d && d.id ? d : null; } catch (e) { return null; } }
  function lupakan() { try { localStorage.removeItem(KUNCI); } catch (e) {} }

  function siap() {
    if (!window.PublicKeyCredential || !navigator.credentials || !PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable) return Promise.resolve(false);
    return PublicKeyCredential.isUserVerifyingPlatformAuthenticatorAvailable().catch(function () { return false; });
  }
  function galat(e) {
    if (e && (e.name === 'NotAllowedError' || e.name === 'AbortError')) return { ok: false, batal: true, pesan: 'Verifikasi dibatalkan atau waktunya habis.' };
    return { ok: false, pesan: 'HP ini belum bisa memakai login biometrik. Pastikan kunci layar aktif, lalu coba lagi.' };
  }
  function namaHp() {
    var ua = navigator.userAgent, m, h = navigator.userAgentData;
    var umum = (m = /(iPhone|iPad)/.exec(ua)) ? m[1] : /Android/.test(ua) ? 'HP Android' : /Mac OS X/.test(ua) ? 'Mac' : /Windows/.test(ua) ? 'Komputer Windows' : 'Perangkat';
    if (!h || !h.getHighEntropyValues) return Promise.resolve(umum);
    return h.getHighEntropyValues(['model']).then(function (x) { return x.model || umum; }).catch(function () { return umum; });
  }

  function aktifkan(password) {
    return MS.api('bio_siap', { password: password }).then(function (o) {
      if (!o.ok) return o;
      return navigator.credentials.create({ publicKey: {
        challenge: buka(o.tantangan), rp: { id: o.domain, name: 'Medisafe' },
        user: { id: buka(o.user.id), name: o.user.username, displayName: o.user.nama || o.user.username },
        pubKeyCredParams: [{ type: 'public-key', alg: -7 }, { type: 'public-key', alg: -257 }],
        // terikat ke HP ini (bukan passkey yang ikut tersalin ke HP lain), dan HP wajib memverifikasi pemiliknya
        authenticatorSelection: { authenticatorAttachment: 'platform', residentKey: 'discouraged', requireResidentKey: false, userVerification: 'required' },
        attestation: 'none', timeout: 120000
      } }).then(function (k) {
        var r = k.response, spki = r.getPublicKey && r.getPublicKey();
        if (!spki || !r.getAuthenticatorData) return { ok: false, pesan: 'Browser ini belum mendukung login biometrik. Perbarui browser lalu coba lagi.' };
        return namaHp().then(function (hp) {
          return MS.api('bio_daftar', { id: k.id, client: kode(r.clientDataJSON), auth: kode(r.getAuthenticatorData()), kunci: kode(spki), perangkat: hp });
        }).then(function (h) {
          if (h.ok) try { localStorage.setItem(KUNCI, JSON.stringify({ id: k.id, nama: o.user.nama || o.user.username })); } catch (e) {}
          return h;
        });
      }, galat);
    });
  }

  function masuk() {
    var d = ingatan();
    if (!d) return Promise.resolve({ ok: false, pesan: 'Login biometrik belum aktif di HP ini.' });
    return MS.api('bio_opsi', {}).then(function (o) {
      if (!o.ok) return o;
      return navigator.credentials.get({ publicKey: {
        challenge: buka(o.tantangan), rpId: o.domain, userVerification: 'required', timeout: 120000,
        allowCredentials: [{ type: 'public-key', id: buka(d.id), transports: ['internal'] }]
      } }).then(function (k) {
        var r = k.response;
        return MS.api('bio_masuk', { id: k.id, client: kode(r.clientDataJSON), auth: kode(r.authenticatorData), ttd: kode(r.signature) });
      }, galat).then(function (h) {
        if (h.kode === 410) lupakan(); // dicabut atau password sudah diganti
        return h;
      });
    });
  }

  // sama dengan kred_hash di server: menandai "HP ini" di daftar perangkat
  function sidik() {
    var d = ingatan();
    if (!d || !window.crypto || !crypto.subtle) return Promise.resolve('');
    return crypto.subtle.digest('SHA-256', buka(d.id)).then(function (b) { return Array.prototype.map.call(new Uint8Array(b), function (x) { return ('0' + x.toString(16)).slice(-2); }).join(''); });
  }

  MS.bio = { siap: siap, ingatan: ingatan, lupakan: lupakan, aktifkan: aktifkan, masuk: masuk, sidik: sidik };
})();
