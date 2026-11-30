CREATE TABLE IF NOT EXISTS cdb_internal_chat_polls (
 message_id BIGINT UNSIGNED NOT NULL PRIMARY KEY, chat_id BIGINT UNSIGNED NOT NULL,
 question VARCHAR(300) NOT NULL, options TEXT NOT NULL, multi TINYINT NOT NULL DEFAULT 0,
 closed TINYINT NOT NULL DEFAULT 0, created_by INT NOT NULL, created_at DATETIME NOT NULL, closed_at DATETIME NULL,
 KEY idx_chat(chat_id, message_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_votes (
 message_id BIGINT UNSIGNED NOT NULL, user_id INT NOT NULL, option_idx TINYINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
 PRIMARY KEY(message_id, user_id, option_idx)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_prefs (
 user_id INT NOT NULL PRIMARY KEY,
 chat_whatsapp TINYINT NOT NULL DEFAULT 1, chat_email TINYINT NOT NULL DEFAULT 1,
 announce_whatsapp TINYINT NOT NULL DEFAULT 1, announce_email TINYINT NOT NULL DEFAULT 1,
 updated_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_notify_log (
 chat_id BIGINT UNSIGNED NOT NULL, user_id INT NOT NULL, at DATETIME NOT NULL,
 PRIMARY KEY(chat_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
