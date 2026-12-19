<?php
/**
 * Modal Racikan Anak, di-include module/admin/permintaan_farmasi.php bila pasien di bawah 18 tahun.
 * Butuh $raAnak (hasil raPasien), $noVisit, dan $h. Semua hitungan dari controller/farmasi/racikan.php (hitung=1).
 */
if (!isset($raAnak, $noVisit, $h)) exit;
?>
<style>
  #raModal .modal-body { background: #f6f8fb; }
  #raModal .kotak { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; margin-bottom: 12px; }
  #raModal .form-label { font-size: .8rem; font-weight: 600; color: #1e293b; margin-bottom: 4px; }
  #raModal .req { color: #dc2626; }
  #raModal .bahan { border: 1px solid #e2e8f0; border-radius: 12px; padding: 12px; margin-bottom: 10px; }
  #raModal .hasil { border-radius: 10px; padding: 8px 12px; font-size: .85rem; background: #f1f5f9; color: #475569; }
  #raModal .hasil.ok { background: #ecfdf5; color: #065f46; }
  #raModal .ingat { color: #92400e; font-size: .82rem; }
  #raModal .terima { background: #eff6ff; border: 1px solid #bfdbfe; border-radius: 12px; padding: 12px 16px; color: #1e3a8a; }
  #raModal .terima .besar { font-size: 1.25rem; font-weight: 700; }
  #raModal .select2-container .select2-selection--single { height: 38px; border-color: #dfe5ef; }
  #raModal .select2-container .select2-selection--single .select2-selection__rendered { line-height: 36px; }
  #raModal .select2-container .select2-selection--single .select2-selection__arrow { height: 36px; }
</style>
<div class="modal fade" id="raModal" tabindex="-1" aria-labelledby="raJudul" aria-hidden="true">
  <div class="modal-dialog modal-xl modal-dialog-scrollable">
    <form id="raForm" class="modal-content" novalidate>
      <div class="modal-header">
        <div>
          <h5 class="modal-title" id="raJudul"><i class="ti ti-mood-kid me-1"></i>Racikan Anak</h5>
          <small class="text-muted" id="raInfo"></small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
        <div class="kotak">
          <div class="row g-3">
            <div class="col-6 col-md-3">
              <label class="form-label">Umur</label>
              <input type="text" class="form-control bg-light" id="raUmur" readonly value="<?= $h($raAnak['umur']) ?>">
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label" for="raBb">Berat badan <span class="req">*</span></label>
              <div class="input-group"><input type="number" class="form-control ra-hitung" id="raBb" min="0.5" max="200" step="any"><span class="input-group-text">kg</span></div>
              <div class="form-text" id="raBbKet"></div>
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label" for="raKali">Diminum <span class="req">*</span></label>
              <div class="input-group"><input type="number" class="form-control ra-hitung" id="raKali" min="1" max="12" step="1"><span class="input-group-text">× sehari</span></div>
            </div>
            <div class="col-6 col-md-3">
              <label class="form-label" for="raHari">Selama <span class="req">*</span></label>
              <div class="input-group"><input type="number" class="form-control ra-hitung" id="raHari" min="1" max="90" step="1"><span class="input-group-text">hari</span></div>
            </div>
            <div class="col-md-5">
              <label class="form-label" for="raNama">Nama racikan <span class="req">*</span></label>
              <input type="text" class="form-control" id="raNama" maxlength="255" placeholder="mis. Racikan batuk anak">
            </div>
            <div class="col-md-3">
              <label class="form-label" for="raSatuan">Bentuk <span class="req">*</span></label>
              <select class="form-select" id="raSatuan"><option>Pulvis</option><option>Kapsul</option></select>
            </div>
            <div class="col-md-4">
              <label class="form-label" for="raKet">Keterangan minum</label>
              <input type="text" class="form-control" id="raKet" maxlength="150" placeholder="mis. sesudah makan">
            </div>
            <div class="col-12">
              <label class="form-label" for="raTemplate">Ambil dari template</label>
              <select class="form-select" id="raTemplate" style="width:100%"></select>
              <div class="form-text">Dosis dari template dihitung ulang dengan umur dan berat badan pasien ini.</div>
            </div>
          </div>
        </div>

        <div class="kotak">
          <div class="d-flex justify-content-between align-items-center mb-2">
            <h6 class="mb-0 fw-semibold">Bahan dan dosis</h6>
            <button type="button" class="btn btn-outline-primary btn-sm" id="raTambah"><i class="ti ti-plus me-1"></i>Tambah Bahan</button>
          </div>
          <div id="raBahan"></div>
        </div>

        <div class="terima" id="raTerima" role="status"></div>
      </div>
      <div class="modal-footer">
        <div class="form-check me-auto">
          <input class="form-check-input" type="checkbox" id="raSimpanTemplate">
          <label class="form-check-label" for="raSimpanTemplate">Simpan sebagai template racikan anak</label>
        </div>
        <button type="button" class="btn btn-outline-dark" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-primary" id="raSimpan" disabled><i class="ti ti-device-floppy me-1"></i>Simpan Racikan</button>
      </div>
    </form>
  </div>
</div>
<script>
  $(function() {
    const API = 'controller/farmasi/racikan.php';
    const NO = <?= json_encode($noVisit, JSON_HEX_TAG) ?>;
    const PASIEN = <?= json_encode($raAnak, JSON_HEX_TAG) ?>;
    const METODE = <?= json_encode(RA_METODE, JSON_HEX_TAG) ?>;
    const $m = $('#raModal'), $list = $('#raBahan');
    const esc = v => $('<i>').text(v ?? '').html();
    const fmt = v => Number(v).toLocaleString('id-ID', { maximumFractionDigits: 2 });
    let idTiket = null, urut = 0, tunda = null, idBahan = 0;

    function tambah(b = {}) {
      const d = b.dosis || {}, n = ++idBahan;
      const $b = $(`<div class="bahan">
          <div class="row g-2">
            <div class="col-md-8"><label class="form-label">Obat <span class="req">*</span></label><select class="form-select f-obat"></select></div>
            <div class="col-8 col-md-3"><label class="form-label" for="raKek${n}">Kandungan <span class="req">*</span></label>
              <div class="input-group"><input type="number" class="form-control ra-hitung f-kekuatan" id="raKek${n}" min="0" step="any"><span class="input-group-text">mg/tablet</span></div></div>
            <div class="col-4 col-md-1 d-flex align-items-end"><button type="button" class="btn btn-outline-danger w-100 f-hapus" title="Hapus bahan" aria-label="Hapus bahan"><i class="ti ti-trash"></i></button></div>
            <div class="col-md-2"><label class="form-label" for="raDos${n}">Dosis <span class="req">*</span></label><input type="number" class="form-control ra-hitung f-dosis" id="raDos${n}" min="0" step="any"></div>
            <div class="col-md-4"><label class="form-label" for="raMet${n}">Satuan dosis</label><select class="form-select ra-hitung f-metode" id="raMet${n}">${Object.entries(METODE).map(([k, v]) => `<option value="${k}">${esc(v)}</option>`).join('')}</select></div>
            <div class="col-md-3"><label class="form-label" for="raMak${n}">Dosis maksimal</label><div class="input-group"><input type="number" class="form-control ra-hitung f-maks" id="raMak${n}" min="0" step="any" placeholder="Opsional"><span class="input-group-text">mg/kali</span></div></div>
            <div class="col-md-3"><label class="form-label" for="raCat${n}">Keterangan</label><input type="text" class="form-control f-catatan" id="raCat${n}" maxlength="500" placeholder="Opsional"></div>
            <div class="col-12"><div class="hasil"></div></div>
          </div></div>`).data('id', b.id || 0);
      const $o = $b.find('.f-obat');
      if (b.id_pharmacy) $o.append(new Option(b.nama, b.id_pharmacy, true, true));
      $b.find('.f-kekuatan').val(d.kekuatan ?? '');
      $b.find('.f-dosis').val(d.dosis ?? '');
      $b.find('.f-metode').val(d.metode || 'kg_kali');
      $b.find('.f-maks').val(d.maks ?? '');
      $b.find('.f-catatan').val(b.catatan || '');
      $list.append($b);
      $o.select2({
        dropdownParent: $m, width: '100%', placeholder: 'Ketik nama obat...',
        ajax: { url: API, dataType: 'json', delay: 250, data: p => ({ obat: 1, q: p.term || '' }), processResults: r => ({ results: r.results || [] }) }
      }).on('select2:select', e => {
        // ganti obat = kandungan & dosis obat sebelumnya tidak berlaku lagi
        $b.find('.f-kekuatan').val(e.params.data.mg ?? '');
        $b.find('.f-dosis, .f-maks').val('');
        hitung();
      });
    }

    const isi = () => ({
      anak: { bb: $('#raBb').val(), kali: $('#raKali').val(), hari: $('#raHari').val(), ket: $('#raKet').val().trim() },
      bahan: $list.children('.bahan').map(function() {
        const v = k => $(this).find('.f-' + k).val();
        return { id: $(this).data('id'), id_pharmacy: v('obat') || 0, metode: v('metode'), dosis: v('dosis'), maks: v('maks'), kekuatan: v('kekuatan'), catatan: v('catatan') };
      }).get()
    });
    const kirim = data => fetch(API, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data) }).then(r => r.json());

    // hasil selalu dari server; tombol simpan terkunci sampai hasil untuk isian terakhir tampil
    function hitung() {
      const ke = ++urut;
      clearTimeout(tunda);
      $('#raSimpan').prop('disabled', true);
      tunda = setTimeout(() => {
        kirim({ hitung: 1, no: NO, ...isi() })
          .then(r => { if (ke === urut) tampil(r); })
          .catch(() => { if (ke === urut) tampil({ message: 'Hitungan gagal dimuat. Periksa koneksi lalu ubah salah satu isian.' }); });
      }, 250);
    }

    function tampil(r) {
      const $b = $list.children('.bahan');
      if (r.status !== 'success') {
        $b.find('.hasil').removeClass('ok').text('Belum dihitung.');
        $('#raTerima').html(`<i class="ti ti-info-circle me-1"></i>${esc(r.message || 'Lengkapi isian untuk melihat hasil.')}`);
        return;
      }
      const d = r.data, bentuk = $('#raSatuan').val();
      const ingat = a => a.map(t => `<div class="ingat"><i class="ti ti-alert-triangle me-1"></i>${esc(t)}</div>`).join('');
      let siap = $b.length > 0;
      $b.each(function(i) {
        const x = d.bahan[i], obat = $(this).find('.f-obat').val();
        if (!x || !obat) siap = false;
        $(this).find('.hasil').toggleClass('ok', !!x).html(x ?
          `<b>${fmt(x.mg_kali)} mg per bungkus</b> · ${fmt(x.mg_hari)} mg sehari · ambil <b>${fmt(x.total)} tablet</b> untuk ${d.bungkus} bungkus${x.ambil !== x.total ? ` (stok keluar ${x.ambil})` : ''}
           <div class="small">${esc(x.rumus)}</div>${ingat(x.peringatan)}` : 'Isi obat, kandungan, dan dosis untuk melihat hasil.');
      });
      $('#raTerima').html(`<div>Jumlah yang diterima pasien</div><div class="besar">${d.bungkus} ${esc(bentuk)}</div>
        <div>${d.kali} × sehari, 1 ${esc(bentuk)} setiap minum, selama ${d.hari} hari · ${esc(d.umur)} · ${fmt(d.bb)} kg</div>${ingat(d.peringatan)}`);
      $('#raSimpan').prop('disabled', !siap);
    }

    function kosongkan() {
      $list.find('.f-obat').each(function() { if ($(this).data('select2')) $(this).select2('destroy'); });
      $list.empty();
    }

    function muat(d, template) {
      const a = d.anak || {};
      if (!template) $('#raBb').val(a.bb ?? PASIEN.bb ?? '');
      $('#raKali').val(a.kali ?? (d.frek_periode === 'Hari' ? d.frek_kali : '') ?? '');
      $('#raHari').val(a.hari ?? '');
      $('#raKet').val(a.ket ?? '');
      $('#raNama').val(d.nama || '');
      $('#raSatuan').val(/kapsul/i.test(d.satuan || '') ? 'Kapsul' : 'Pulvis');
      kosongkan();
      (d.bahan || []).forEach(b => tambah(template ? { ...b, id: 0 } : b));
      if (!(d.bahan || []).length) tambah();
      hitung();
    }

    function buka(id) {
      idTiket = id || null;
      $('#raInfo').text(idTiket ? `Tiket #${idTiket}` : 'Tiket baru, dibuat saat disimpan');
      $('#raBbKet').text(PASIEN.bb ? 'Dari vital sign kunjungan ini' : 'Belum ada di vital sign, isi manual');
      $('#raSimpanTemplate').prop('checked', false);
      $('#raTemplate').val(null).trigger('change');
      if (!idTiket) {
        muat({});
        $m.modal('show');
        return;
      }
      fetch(`${API}?id=${encodeURIComponent(idTiket)}`).then(r => r.json()).then(r => {
        if (r.status !== 'success') throw new Error(r.message);
        muat(r.data);
        $m.modal('show');
      }).catch(e => Swal.fire('Gagal!', e.message || 'Data racikan tidak dapat dimuat.', 'error'));
    }

    $('#btnRacikanAnak').on('click', () => buka(null));
    $(document).on('click', '.racikan-anak-btn', function() { buka($(this).data('id')); });
    $('#raTambah').on('click', () => { tambah(); hitung(); });
    $list.on('click', '.f-hapus', function() {
      const $b = $(this).closest('.bahan');
      $b.find('.f-obat').select2('destroy');
      $b.remove();
      hitung();
    });
    $m.on('input change', '.ra-hitung, #raSatuan', hitung);
    $('#raNama').on('input', function() { $(this).removeClass('is-invalid'); });

    $('#raTemplate').select2({
      dropdownParent: $m, width: '100%', allowClear: true, placeholder: 'Cari template racikan...',
      ajax: { url: API, dataType: 'json', delay: 250, data: p => ({ templates: 1, anak: 1, q: p.term || '' }), processResults: r => ({ results: r.results || [] }) }
    }).on('select2:select', e => {
      fetch(`${API}?template=${encodeURIComponent(e.params.data.id)}`).then(r => r.json()).then(r => {
        if (r.status !== 'success') throw new Error(r.message);
        muat(r.data, true);
      }).catch(e => Swal.fire('Gagal!', e.message || 'Template tidak dapat dimuat.', 'error'));
    });

    $('#raForm').on('submit', async function(e) {
      e.preventDefault();
      if ($('#raSimpan').prop('disabled')) return;
      if (!$('#raNama').val().trim()) {
        $('#raNama').addClass('is-invalid').trigger('focus');
        return;
      }
      const data = { ...isi(), nama: $('#raNama').val().trim(), satuan: $('#raSatuan').val(), simpan_template: $('#raSimpanTemplate').is(':checked') };
      $('#raSimpan').prop('disabled', true);
      try {
        if (!idTiket) {
          const t = await fetch('controller/visit/permintaanFarmasi', { method: 'POST', body: new URLSearchParams({ id_visit: NO, tipe_obat: 'Racikan' }) }).then(r => r.json());
          if (t.status !== 'success' || !t.id) throw new Error(t.message || 'Tiket gagal dibuat.');
          idTiket = t.id; // simpan ulang setelah gagal memakai tiket yang sama
          $('#raInfo').text(`Tiket #${idTiket}`);
        }
        const r = await kirim({ id: idTiket, ...data });
        if (r.status !== 'success') throw new Error(r.message || 'Racikan gagal disimpan.');
        $m.modal('hide');
        Swal.fire('Berhasil!', r.message, 'success');
      } catch (err) {
        $('#raSimpan').prop('disabled', false);
        Swal.fire('Gagal!', err.message || 'Terjadi kesalahan pada server.', 'error');
      }
      window.muatTiket();
    });
  });
</script>
