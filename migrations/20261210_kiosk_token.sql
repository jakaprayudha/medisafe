-- Login kiosk 30 hari untuk akun role "console" (module/admisi/counter-ticket).
-- Juga dibuat otomatis oleh utility/kioskSesi.php bila belum ada.
CREATE TABLE IF NOT EXISTS kiosk_token (
   id INT AUTO_INCREMENT PRIMARY KEY,
   selector CHAR(24) NOT NULL,
   token_hash CHAR(64) NOT NULL,
   uid_user VARCHAR(100) NOT NULL,
   id_customer INT NOT NULL,
   user_agent VARCHAR(255) NULL,
   created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
   last_used_at DATETIME NULL,
   expires_at DATETIME NOT NULL,
   UNIQUE KEY uk_selector (selector),
   KEY idx_user (uid_user)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
