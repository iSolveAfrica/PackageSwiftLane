CREATE TABLE IF NOT EXISTS cdb_internal_chats (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
 kind VARCHAR(8) NOT NULL, direct_key VARCHAR(50) NULL, title VARCHAR(120) NOT NULL DEFAULT '',
 owner_id INT NOT NULL, archived TINYINT NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL,
 UNIQUE KEY uq_direct(direct_key), KEY idx_updated(updated_at,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_members (
 chat_id BIGINT UNSIGNED NOT NULL,user_id INT NOT NULL,joined_at DATETIME NOT NULL,
 last_read_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
 PRIMARY KEY(chat_id,user_id), KEY idx_user(user_id,chat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_messages (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,chat_id BIGINT UNSIGNED NOT NULL,
 sender_id INT NULL,client_key VARCHAR(64) NULL,kind VARCHAR(12) NOT NULL DEFAULT 'text',
 body TEXT NOT NULL,file_key CHAR(48) NULL,file_name VARCHAR(190) NULL,
 mime VARCHAR(80) NULL,bytes BIGINT UNSIGNED NULL,created_at DATETIME NOT NULL,
 UNIQUE KEY uq_retry(chat_id,sender_id,client_key),KEY idx_chat(chat_id,id),KEY idx_sender_time(sender_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS cdb_internal_chat_events (
 id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,chat_id BIGINT UNSIGNED NOT NULL,
 actor_id INT NOT NULL,action VARCHAR(30) NOT NULL,detail TEXT NOT NULL,created_at DATETIME NOT NULL,
 KEY idx_chat(chat_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
