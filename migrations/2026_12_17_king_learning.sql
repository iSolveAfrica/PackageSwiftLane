-- Mr. GEE learns from the team (helpers/support_learn.php creates these too, on first use).
CREATE TABLE IF NOT EXISTS cdb_cs_learned (
      id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
      question TEXT NOT NULL,
      question_key VARCHAR(191) NOT NULL DEFAULT '',
      answer TEXT NULL,
      status ENUM('unanswered','suggested','approved','dismissed') NOT NULL DEFAULT 'unanswered',
      source ENUM('unanswered','staff_reply','manual') NOT NULL DEFAULT 'unanswered',
      conversation_id INT UNSIGNED NULL, ticket_id INT UNSIGNED NULL, message_id INT UNSIGNED NULL,
      customer_id INT UNSIGNED NULL, answered_by INT UNSIGNED NULL, approved_by INT UNSIGNED NULL,
      times_asked INT UNSIGNED NOT NULL DEFAULT 1, times_used INT UNSIGNED NOT NULL DEFAULT 0,
      helpful INT UNSIGNED NOT NULL DEFAULT 0, not_helpful INT UNSIGNED NOT NULL DEFAULT 0,
      created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
      KEY idx_status (status, updated_at), KEY idx_key (question_key), KEY idx_conv (conversation_id)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cdb_cs_king_votes (
      message_id INT UNSIGNED NOT NULL PRIMARY KEY,
      conversation_id INT UNSIGNED NOT NULL, customer_id INT UNSIGNED NOT NULL,
      helpful TINYINT(1) NOT NULL, created_at DATETIME NOT NULL,
      KEY idx_at (created_at)
  ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
