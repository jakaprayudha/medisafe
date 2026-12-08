<?php
/**
 * Tampilan bersama "rekam bertahap" (module/admin/anestesi, module/admin/operasi): render field dari skema,
 * gaya, daftar rekam, identitas tindakan, stepper tahap, dan bar simpan. Logika halaman: assets/js/rmeTahap.js.
 *
 * Skema: [ 'umum' => [judul, ikon, ket, ['U' => [judul, fields]]], <tahap> => [judul, ikon, ket, [kode => [judul, fields, ket?]]] ]
 * Tipe field: date, time, text, textarea, number, select, pilih (opsi diisi JS), radio, checks, calc, tabel (lihat utility/rmeTahap.php).
 */

function rtField(string $key, array $def, callable $h): string
{
   $lebar = (int) ($def['lebar'] ?? 12);
   $wajib = !empty($def['wajib']) ? ' <span class="text-danger">*</span>'
      : (!empty($def['wajib_selesai']) ? ' <span class="text-warning-emphasis" title="Wajib sebelum tahap ditandai selesai">•</span>'
      : (!empty($def['wajib_rr']) ? ' <span class="text-warning-emphasis" title="Wajib bila pasien dirawat di ruang pulih">•</span>' : ''));
   $lbl = '<label class="form-label small fw-semibold" for="f_' . $key . '">' . $h($def['label']) . $wajib . '</label>';
   $fb = '<div class="invalid-feedback"></div>';
   $unit = fn($input) => !empty($def['unit']) ? '<div class="input-group">' . $input . '<span class="input-group-text">' . $h($def['unit']) . '</span></div>' : $input;
   $list = !empty($def['saran']) ? ' list="dl_' . $h($def['saran']) . '"' : '';
   switch ($def['tipe']) {
      case 'date':
      case 'time':
         $el = $lbl . '<input type="' . $def['tipe'] . '" class="form-control" id="f_' . $key . '" data-f="' . $key . '">' . $fb;
         break;
      case 'text':
         $el = $lbl . '<input type="text" class="form-control" id="f_' . $key . '" data-f="' . $key . '" maxlength="' . (int) ($def['max'] ?? 255) . '" placeholder="' . $h($def['ph'] ?? '') . '"' . $list . ' autocomplete="off">' . $fb;
         break;
      case 'textarea':
         $el = '<div class="d-flex align-items-end gap-2">' . $lbl . (!empty($def['templat']) ? '<button type="button" class="btn btn-link btn-sm p-0 ms-auto mb-2" data-templat="' . $key . '"><i class="ti ti-file-text me-1"></i>Pakai templat</button>' : '') . '</div>'
            . '<textarea class="form-control" id="f_' . $key . '" data-f="' . $key . '" rows="' . (int) ($def['baris'] ?? 3) . '" maxlength="' . (int) ($def['max'] ?? 5000) . '" placeholder="' . $h($def['ph'] ?? '') . '"></textarea>' . $fb;
         break;
      case 'pilih':
         $el = $lbl . '<select class="form-select" id="f_' . $key . '" data-f="' . $key . '" data-pilih="' . $key . '"><option value="">' . $h($def['kosong'] ?? '— Pilih —') . '</option></select>' . $fb;
         break;
      case 'number':
         $el = $lbl . $unit('<input type="number" inputmode="decimal" class="form-control" id="f_' . $key . '" data-f="' . $key . '" min="' . $def['min'] . '" max="' . $def['max'] . '" step="' . $h($def['step']) . '">') . '<div class="invalid-feedback d-block"></div>';
         break;
      case 'select':
         $el = $lbl . '<select class="form-select" id="f_' . $key . '" data-f="' . $key . '"><option value="">— Pilih —</option>'
            . implode('', array_map(fn($o) => '<option>' . $h($o) . '</option>', $def['opsi'])) . '</select>' . $fb;
         break;
      case 'radio':
         $el = '<div class="form-label small fw-semibold" id="f_' . $key . '">' . $h($def['label']) . $wajib . '</div><div class="seg" data-radio="' . $key . '">'
            . implode('', array_map(fn($o, $i) => '<input type="radio" name="r_' . $key . '" id="r_' . $key . $i . '" value="' . $h($o) . '"><label for="r_' . $key . $i . '">' . $h($o) . '</label>', $def['opsi'], array_keys($def['opsi'])))
            . '</div><div class="invalid-feedback d-block"></div>';
         break;
      case 'checks':
         $el = '<div class="form-label small fw-semibold" id="f_' . $key . '">' . $h($def['label']) . $wajib . '</div><div class="chips" data-checks="' . $key . '">'
            . implode('', array_map(fn($o, $i) => '<input type="checkbox" id="c_' . $key . $i . '" value="' . $h($o) . '"><label for="c_' . $key . $i . '">' . $h($o) . '</label>', $def['opsi'], array_keys($def['opsi'])))
            . '</div><div class="invalid-feedback d-block"></div>';
         break;
      case 'calc':
         $el = '<label class="form-label small fw-semibold" for="f_' . $key . '">' . $h($def['label']) . ' <i class="ti ti-calculator text-muted" title="Dihitung otomatis"></i></label>'
            . $unit('<input type="text" class="form-control hitung" id="f_' . $key . '" data-calc="' . $key . '" readonly tabindex="-1">');
         break;
      case 'tabel':
         $th = implode('', array_map(fn($c) => '<th>' . $h($c[0]) . '</th>', $def['kolom']));
         $el = '<div class="d-flex align-items-center mb-2" id="f_' . $key . '"><span class="form-label small fw-semibold mb-0">' . $h($def['label']) . $wajib . '</span>'
            . '<button type="button" class="btn btn-sm btn-outline-dark ms-auto" data-tambah-baris="' . $key . '"><i class="ti ti-plus me-1"></i>Tambah baris</button></div>'
            . '<div class="table-responsive"><table class="t t-isi"><thead><tr><th style="width:44px"></th>' . $th . '</tr></thead><tbody data-tabel="' . $key . '"></tbody></table></div><div class="invalid-feedback d-block"></div>'
            . (!empty($def['grafik']) ? '<div class="grafik mt-2" data-grafik="' . $key . '"><div class="grafik-kosong">Grafik tampil setelah baris berjam & bertanda vital diisi.</div></div>' : '');
         break;
      default:
         $el = '';
   }
   $grup = !empty($def['grup']) ? ' data-grup="' . $h($def['grup']) . '"' : '';
   return '<div class="col-md-' . $lebar . '"' . $grup . '>' . $el . '</div>';
}

/** Gaya halaman (warna aksen ikon/huruf bagian bisa diganti). */
function rtGaya(string $latar = '#e0f2fe', string $teks = '#075985'): string
{
   return '<style>
    .rt .kepala { display: flex; flex-wrap: wrap; align-items: center; gap: 12px; margin-bottom: 16px; }
    .rt .kepala .ic { width: 42px; height: 42px; border-radius: 12px; background: ' . $latar . '; color: ' . $teks . '; display: inline-flex; align-items: center; justify-content: center; font-size: 1.3rem; flex-shrink: 0; }
    .rt .kepala h5 { margin: 0; font-weight: 700; color: #0f172a; }
    .rt .kepala small { color: #475569; }
    .rt table.t { width: 100%; border-collapse: collapse; font-size: .86rem; }
    .rt table.t th { font-size: .7rem; text-transform: uppercase; color: #475569; font-weight: 700; background: #f8fafc; border-bottom: 1px solid #e2e8f0; padding: 7px 8px; white-space: nowrap; }
    .rt table.t td { border-bottom: 1px solid #eef2f6; padding: 7px 8px; vertical-align: top; color: #1f2937; }
    .rt table.t-isi td { padding: 4px; }
    .rt table.t-isi td .form-control, .rt table.t-isi td .form-select { min-width: 74px; }
    .rt table.t-isi td input[type=time] { min-width: 96px; }
    .rt table.t tr.aktif td { background: #f0f9ff; }
    .rt .aksi { white-space: nowrap; }
    .rt .aksi .btn { padding: 3px 9px; font-weight: 600; }
    .rt .tag { font-size: .7rem; font-weight: 700; border-radius: 6px; padding: 2px 8px; display: inline-block; white-space: nowrap; }
    .rt .tg-draft { background: #f1f5f9; color: #334155; }
    .rt .tg-selesai { background: #dcfce7; color: #14532d; }
    .rt .tg-ditunda, .rt .tg-batal { background: #fee2e2; color: #991b1b; }
    .rt .kosong { text-align: center; padding: 26px 10px; color: #475569; }
    .rt .progres { display: flex; gap: 4px; }
    .rt .progres span { width: 22px; height: 22px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; font-size: .68rem; font-weight: 800; background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; }
    .rt .progres span.isi { background: #fef3c7; color: #92400e; border-color: #fde68a; }
    .rt .progres span.ok { background: #16a34a; color: #fff; border-color: #16a34a; }
    .rt .stepper { display: flex; gap: 6px; overflow-x: auto; padding: 4px 0 10px; position: sticky; top: 88px; z-index: 6; background: #fff; border-bottom: 1px solid #e2e8f0; margin-bottom: 14px; }
    .rt .stepper button { flex: 1 0 auto; display: flex; align-items: center; gap: 8px; border: 1px solid #e2e8f0; background: #fff; border-radius: 12px; padding: 7px 12px; text-align: left; color: #1f2937; }
    .rt .stepper button .no { width: 26px; height: 26px; border-radius: 50%; background: #f1f5f9; color: #334155; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: .8rem; flex-shrink: 0; }
    .rt .stepper button b { display: block; font-size: .85rem; line-height: 1.1; }
    .rt .stepper button small { display: block; font-size: .7rem; color: #64748b; }
    .rt .stepper button.on { border-color: #0f172a; box-shadow: 0 0 0 1px #0f172a; }
    .rt .stepper button.isi .no { background: #fef3c7; color: #92400e; }
    .rt .stepper button.ok .no { background: #16a34a; color: #fff; }
    .rt .stepper button .titik { width: 8px; height: 8px; border-radius: 50%; background: #f59e0b; display: none; }
    .rt .stepper button.kotor .titik { display: inline-block; }
    .rt .sec { border: 1px solid #e2e8f0; border-radius: 14px; margin-bottom: 14px; }
    .rt .sec-h { display: flex; align-items: center; gap: 8px; padding: 10px 14px; border-bottom: 1px solid #eef2f6; background: #f8fafc; border-radius: 14px 14px 0 0; }
    .rt .sec-h .huruf { width: 26px; height: 26px; border-radius: 8px; background: ' . $latar . '; color: ' . $teks . '; display: inline-flex; align-items: center; justify-content: center; font-weight: 800; font-size: .82rem; }
    .rt .sec-h b { color: #0f172a; }
    .rt .sec-h small { color: #64748b; margin-left: 4px; }
    .rt .sec-b { padding: 14px; }
    .rt .seg { display: flex; gap: 6px; flex-wrap: wrap; }
    .rt .seg input, .rt .chips input { position: absolute; opacity: 0; pointer-events: none; }
    .rt .seg label { flex: 1; text-align: center; border: 1px solid #cbd5e1; border-radius: 8px; padding: 6px 8px; cursor: pointer; font-weight: 600; font-size: .85rem; color: #1f2937; background: #fff; white-space: nowrap; }
    .rt .seg input:checked + label { background: #0f172a; border-color: #0f172a; color: #fff; }
    .rt .seg input:focus-visible + label, .rt .chips input:focus-visible + label { outline: 2px solid #2563eb; outline-offset: 1px; }
    .rt .chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .rt .chips label { border: 1px solid #cbd5e1; border-radius: 999px; padding: 4px 12px; cursor: pointer; font-size: .82rem; font-weight: 600; color: #1f2937; background: #fff; }
    .rt .chips input:checked + label { background: #e0f2fe; border-color: #0284c7; color: #0c4a6e; }
    .rt .chips input:checked + label::before { content: "✓ "; }
    .rt .hitung { background: #f0f9ff !important; color: #0c4a6e; font-weight: 600; }
    .rt .kunci fieldset[disabled] .seg label, .rt .kunci fieldset[disabled] .chips label { cursor: default; opacity: .85; }
    .rt .info-kunci { border-radius: 10px; padding: 8px 12px; font-size: .85rem; margin-bottom: 12px; }
    .rt .grafik { border: 1px solid #e2e8f0; border-radius: 10px; padding: 6px; min-height: 60px; }
    .rt .grafik-kosong { text-align: center; color: #64748b; font-size: .8rem; padding: 18px 0; }
    .rt .bar-simpan { position: sticky; bottom: 0; z-index: 6; background: #fff; border-top: 1px solid #e2e8f0; padding: 10px 0; display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .rt .bar-simpan .info { font-size: .82rem; color: #475569; margin-right: auto; }
    .rt .catatan-info { font-size: .82rem; border-radius: 8px; padding: 6px 10px; background: #f1f5f9; color: #334155; }
    .rt .nilai-ok { background: #dcfce7 !important; color: #14532d !important; }
    .rt .nilai-buruk { background: #fee2e2 !important; color: #991b1b !important; }
  </style>';
}

/**
 * Daftar rekam + formulir bertahap.
 * $o: skema, urut (tahap), syarat (kode bagian => kunci syarat JS), kolom (judul kolom daftar setelah Aksi),
 *     ekstra (tahap => HTML di atas isian tahap), datalist (id saran), labelBaru (teks judul rekam baru).
 */
function rtHalaman(array $o, callable $h): string
{
   $skema = $o['skema'];
   $kolomJml = count($o['kolom']) + 3;
   ob_start(); ?>
   <div class="alert alert-danger d-none" id="rtBatal"><i class="ti ti-ban me-1"></i>Kunjungan ini sudah dibatalkan — rekam baru tidak bisa ditambahkan.</div>
   <div class="table-responsive mb-3">
     <table class="t">
       <thead><tr><th>Aksi</th><?php foreach ($o['kolom'] as $k) echo '<th>' . $h($k) . '</th>'; ?><th>Tahap</th><th>Status</th></tr></thead>
       <tbody id="rtRiwayat" data-kolom="<?= $kolomJml ?>"><tr><td colspan="<?= $kolomJml ?>" class="kosong"><span class="spinner-border spinner-border-sm me-2"></span>Memuat…</td></tr></tbody>
     </table>
   </div>

   <div id="rtForm" class="d-none">
     <div class="d-flex align-items-center gap-2 mb-2">
       <h6 class="fw-bold mb-0" id="rtJudul"></h6>
       <span class="tag tg-draft" id="rtStatus">Draft</span>
     </div>
     <?php [$uJudul, $uIkon, $uKet, $uBagian] = $skema['umum']; ?>
     <section class="sec" id="sec-umum" data-pane="umum">
       <div class="sec-h"><span class="huruf"><i class="ti <?= $uIkon ?>"></i></span><b><?= $h($uJudul) ?></b><small><?= $h($uKet) ?></small></div>
       <fieldset class="sec-b"><div class="row g-3">
         <?php foreach ($uBagian['U'][1] as $key => $def) echo rtField($key, $def, $h); ?>
       </div></fieldset>
     </section>

     <nav class="stepper" id="rtStepper" aria-label="Tahap">
       <?php $i = 0; foreach ($o['urut'] as $t): $i++; ?>
         <button type="button" data-tahap="<?= $t ?>"><span class="no"><?= $i ?></span><span><b><?= $h($skema[$t][0]) ?></b><small data-ket-tahap="<?= $t ?>">Belum diisi</small></span><span class="titik" title="Ada perubahan belum disimpan"></span></button>
       <?php endforeach; ?>
     </nav>

     <?php foreach ($o['urut'] as $t): [, $tIkon, $tKet, $tBagian] = $skema[$t]; ?>
       <div class="pane d-none" data-pane="<?= $t ?>">
         <div class="info-kunci d-none" data-info-kunci="<?= $t ?>"></div>
         <p class="small text-muted mb-3"><i class="ti <?= $tIkon ?> me-1"></i><?= $h($tKet) ?></p>
         <?= $o['ekstra'][$t] ?? '' ?>
         <fieldset>
           <?php foreach ($tBagian as $kode => $bg): [$bJudul, $fields] = $bg; $bKet = $bg[2] ?? ''; ?>
             <section class="sec" data-bagian="<?= $kode ?>"<?= isset($o['syarat'][$kode]) ? ' data-syarat="' . $o['syarat'][$kode] . '"' : '' ?>>
               <div class="sec-h"><span class="huruf"><?= $kode ?></span><b><?= $h($bJudul) ?></b><?= $bKet ? '<small>' . $h($bKet) . '</small>' : '' ?></div>
               <div class="sec-b"><div class="row g-3">
                 <?php foreach ($fields as $key => $def) echo rtField($key, $def, $h); ?>
               </div></div>
             </section>
           <?php endforeach; ?>
         </fieldset>
       </div>
     <?php endforeach; ?>

     <?php if (!empty($o['syarat'])): ?>
       <div class="form-check form-switch small mb-2">
         <input class="form-check-input" type="checkbox" id="rtSemuaBagian">
         <label class="form-check-label" for="rtSemuaBagian">Tampilkan semua bagian (termasuk yang tidak sesuai jenis tindakan)</label>
       </div>
     <?php endif; ?>

     <div class="bar-simpan">
       <span class="info"><span class="text-warning-emphasis">•</span> = wajib sebelum tahap ditandai selesai</span>
       <button type="button" class="btn btn-outline-dark" id="rtBtnTutup">Tutup</button>
       <div class="btn-group">
         <a class="btn btn-outline-dark disabled" id="rtBtnCetak" target="_blank" rel="noopener" aria-disabled="true"><i class="ti ti-printer me-1"></i>Cetak tahap</a>
         <a class="btn btn-outline-dark disabled" id="rtBtnCetakSemua" target="_blank" rel="noopener" aria-disabled="true">Semua</a>
       </div>
       <button type="button" class="btn btn-outline-warning d-none" id="rtBtnBuka"><i class="ti ti-lock-open me-1"></i>Buka kunci</button>
       <button type="button" class="btn btn-outline-primary" id="rtBtnSimpan"><i class="ti ti-device-floppy me-1"></i>Simpan</button>
       <button type="button" class="btn btn-success" id="rtBtnSelesai"><i class="ti ti-circle-check me-1"></i>Simpan &amp; tandai selesai</button>
     </div>
   </div>
   <?php foreach ($o['datalist'] ?? [] as $dl) echo '<datalist id="dl_' . $h($dl) . '"></datalist>'; ?>
   <?php return (string) ob_get_clean();
}

/** Ringkas skema field untuk JavaScript (tipe, kolom tabel, grafik, templat). */
function rtFieldJs(array $fieldTahap): array
{
   return array_map(fn($f) => array_map(fn($d) => ['tipe' => $d['tipe']] + (isset($d['kolom']) ? ['kolom' => $d['kolom']] : []) + (!empty($d['grafik']) ? ['grafik' => true] : []), $f), $fieldTahap);
}
