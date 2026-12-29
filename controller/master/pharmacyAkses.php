<?php
// Helper akses master obat per faskes (dipakai pharmacyDetailsController, pharmacyStockController, getPharmacyDocs, uploadPharmacy).
// Obat boleh diakses bila milik faskes sesi, atau master bawaan (id_customer 0) yang belum
// diganti/dihapus faskes tersebut (ms_pharmacy_parrent).

function obatFaskes(mysqli $k, int $idPharmacy, int $idc): ?array
{
   $stmt = $k->prepare(
      "SELECT mp.*, IF(mp.id_customer = 0, 'global', 'faskes') AS sumber
       FROM ms_pharmacy mp
       LEFT JOIN ms_pharmacy_parrent log ON log.parent_id = mp.id_pharmacy AND log.id_customer_real = ?
       WHERE mp.id_pharmacy = ?
         AND (mp.id_customer = ? OR (mp.id_customer = 0 AND log.id IS NULL))
       LIMIT 1"
   );
   if (!$stmt) return null;
   $stmt->bind_param('iii', $idc, $idPharmacy, $idc);
   $stmt->execute();
   $row = $stmt->get_result()->fetch_assoc();
   $stmt->close();
   return $row ?: null;
}

/**
 * Salin obat master bawaan (hasil obatFaskes dengan sumber 'global') menjadi obat milik faskes,
 * lalu sembunyikan master bawaan untuk faskes tsb (ms_pharmacy_parrent status UPDATE).
 * $ubah = kolom yang langsung diisi pada salinan. Mengembalikan id_pharmacy salinan.
 * Melempar RuntimeException bila gagal (transaksi sudah di-rollback).
 */
function obatSalinFaskes(mysqli $k, array $row, int $idc, array $ubah, string $user): int
{
   $k->begin_transaction();
   try {
      $id = (int) $row['id_pharmacy'];
      $stmt = $k->prepare("INSERT INTO ms_pharmacy_parrent (id_customer_real, parent_id, status_log, user) VALUES (?, ?, 'UPDATE', ?)");
      $stmt->bind_param("iis", $idc, $id, $user);
      if (!$stmt->execute()) throw new RuntimeException($stmt->error);
      $stmt->close();

      $baru = $row;
      unset($baru['id_pharmacy'], $baru['created_at'], $baru['sumber']);
      $baru['id_customer'] = $idc;
      foreach ($ubah as $kol => $v) $baru[$kol] = $v;
      $kolom = array_keys($baru);
      $stmt = $k->prepare("INSERT INTO ms_pharmacy (" . implode(',', $kolom) . ") VALUES (" . implode(',', array_fill(0, count($kolom), '?')) . ")");
      $vals = array_values($baru);
      $stmt->bind_param(str_repeat('s', count($kolom)), ...$vals);
      if (!$stmt->execute()) throw new RuntimeException($stmt->error);
      $newId = (int) $k->insert_id;
      $stmt->close();
      $k->commit();
      return $newId;
   } catch (Throwable $e) {
      $k->rollback();
      throw new RuntimeException($e->getMessage(), 0, $e);
   }
}
