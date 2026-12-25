-- WhatsApp chats as support tickets, and Mr. GEE's replies (helpers/wa_desk.php).
-- cdp_umEnsureTables() (helpers/ultramsg.php) applies the same changes on first
-- use, so running this file first is optional. Every statement is safe to repeat (MariaDB).

ALTER TABLE cdb_wa_chats ADD COLUMN IF NOT EXISTS cs_ticket_id INT NULL;      -- the chat's current support ticket
ALTER TABLE cdb_wa_chats ADD COLUMN IF NOT EXISTS reply_mode VARCHAR(10) NULL; -- auto | review | manual; NULL = the mode for all chats
ALTER TABLE cdb_wa_messages ADD COLUMN IF NOT EXISTS cs_msg_id INT NULL;       -- its copy on the ticket; 0 = looked at, not copied
ALTER TABLE cdb_wa_messages ADD COLUMN IF NOT EXISTS origin VARCHAR(10) NULL;  -- king = Mr. GEE, desk = the ticket page
ALTER TABLE cdb_wa_messages ADD KEY IF NOT EXISTS idx_cs (cs_msg_id, ts);

-- Every reply Mr. GEE writes: one per customer message (trigger_id is unique, so two workers never answer twice).
CREATE TABLE IF NOT EXISTS cdb_wa_drafts (
  id INT NOT NULL AUTO_INCREMENT,
  chat_id VARCHAR(80) NOT NULL,
  ticket_id INT NULL,
  trigger_id BIGINT NOT NULL,
  mode VARCHAR(10) NOT NULL DEFAULT 'review',
  status VARCHAR(12) NOT NULL DEFAULT 'thinking',
  body TEXT NULL,
  sent_body TEXT NULL,
  reason VARCHAR(255) NULL,
  decided_by INT NULL,
  decided_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_trigger (trigger_id),
  KEY idx_chat (chat_id, status),
  KEY idx_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Which chat a ticket belongs to (a chat has one current ticket and many earlier ones).
CREATE TABLE IF NOT EXISTS cdb_wa_tickets (
  ticket_id INT NOT NULL,
  chat_id VARCHAR(80) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (ticket_id),
  KEY idx_chat (chat_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Live Watch: where each waiting conversation stands (helpers/cs_watch.php creates it on first use too).
CREATE TABLE IF NOT EXISTS cdb_cs_watch (
  ticket_id INT NOT NULL,
  wait_key VARCHAR(40) NOT NULL DEFAULT '',
  wait_since DATETIME NULL,
  level TINYINT NOT NULL DEFAULT 0,
  mood VARCHAR(10) NOT NULL DEFAULT '',
  note VARCHAR(255) NULL,
  read_at DATETIME NULL,
  acted_at DATETIME NULL,
  last_act VARCHAR(255) NULL,
  PRIMARY KEY (ticket_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
