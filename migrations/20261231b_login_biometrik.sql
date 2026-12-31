-- Login biometrik aplikasi mobile (WebAuthn): kunci publik per perangkat. Sidik jari/wajah tidak pernah dikirim ke server.
-- Tabel juga dibuat otomatis oleh utility/biometrik.php (bmSiapTabel) saat pertama dipakai.

CREATE TABLE IF NOT EXISTS auth_biometrik (
   id INT AUTO_INCREMENT PRIMARY KEY,
   uid_user VARCHAR(100) NOT NULL,
   id_customer INT NOT NULL,
   kred_hash CHAR(64) NOT NULL,
   kunci_publik TEXT NOT NULL,
   rp_id VARCHAR(190) NOT NULL,
   hitungan BIGINT UNSIGNED NOT NULL DEFAULT 0,
   sidik_password CHAR(64) NOT NULL,
   perangkat VARCHAR(120) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   last_used_at DATETIME NULL,
   UNIQUE KEY uk_kred (kred_hash),
   KEY idx_user (uid_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
