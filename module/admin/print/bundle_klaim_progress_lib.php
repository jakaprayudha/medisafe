<?php
/**
 * Progres pembuatan Bundle Klaim (bundle_klaim.php -> ?progress=<token>), dibaca bundle_klaim_progress.php.
 * Disimpan sebagai berkas JSON kecil di folder temp sistem. Isinya hanya nama langkah/dokumen dan statusnya
 * (tanpa data pasien); token acak dari browser (32 heksadesimal) berfungsi sebagai kunci.
 */

function klaimProgresBerkas(string $token): ?string
{
   if (!preg_match('/^[a-f0-9]{32}$/', $token)) return null;
   return rtrim(sys_get_temp_dir(), '/') . '/medisafe_klaim_progres_' . $token . '.json';
}

class KlaimProgres
{
   private ?string $berkas;
   private array $d = ['langkah' => [], 'tahap' => 'mulai', 'mulai' => 0, 'pesan' => null];

   public function __construct(string $token)
   {
      $this->berkas = klaimProgresBerkas($token);
      $this->d['mulai'] = time();
   }

   /** @param array<string,string> $langkah kunci => label */
   public function mulai(array $langkah): void
   {
      foreach ($langkah as $k => $label) $this->d['langkah'][$k] = ['label' => $label, 'status' => 'antri', 'ket' => null];
      $this->d['tahap'] = 'proses';
      $this->tulis();
   }

   public function proses(string $k): void { $this->set($k, 'proses'); }
   public function selesai(string $k): void { $this->set($k, 'selesai'); }
   public function lewati(string $k, string $ket): void { $this->set($k, 'lewati', $ket); }

   public function gagal(string $k, string $pesan): void
   {
      $this->d['tahap'] = 'gagal';
      $this->d['pesan'] = $pesan;
      $this->set($k, 'gagal', $pesan);
   }

   public function tuntas(): void
   {
      $this->d['tahap'] = 'tuntas';
      $this->tulis();
   }

   private function set(string $k, string $status, ?string $ket = null): void
   {
      if (!isset($this->d['langkah'][$k])) return;
      $this->d['langkah'][$k]['status'] = $status;
      $this->d['langkah'][$k]['ket'] = $ket;
      $this->tulis();
   }

   private function tulis(): void
   {
      if (!$this->berkas) return;
      $out = ['tahap' => $this->d['tahap'], 'pesan' => $this->d['pesan'], 'detik' => time() - $this->d['mulai'], 'langkah' => array_values($this->d['langkah'])];
      $tmp = $this->berkas . '.' . getmypid();
      if (@file_put_contents($tmp, json_encode($out, JSON_UNESCAPED_UNICODE)) !== false) @rename($tmp, $this->berkas);
   }
}
