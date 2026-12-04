-- new-VOTE 資料庫結構
-- MariaDB 10.6+ / InnoDB / utf8mb4

CREATE DATABASE IF NOT EXISTS new_vote
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE new_vote;

-- 使用者（會員 / 管理員）
CREATE TABLE users (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username           VARCHAR(20)  NOT NULL,
  email              VARCHAR(255) NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,
  nickname           VARCHAR(50)  NOT NULL,
  role               ENUM('member','admin')   NOT NULL DEFAULT 'member',
  status             ENUM('active','disabled') NOT NULL DEFAULT 'active',
  failed_login_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
  locked_until       DATETIME NULL,
  last_login_at      DATETIME NULL,
  created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_username (username),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 投票
CREATE TABLE polls (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title             VARCHAR(150) NOT NULL,
  description       TEXT NULL,
  vote_mode         ENUM('guest','member') NOT NULL DEFAULT 'guest',
  choice_type       ENUM('single','multiple') NOT NULL DEFAULT 'single',
  max_choices       TINYINT UNSIGNED NOT NULL DEFAULT 1,
  result_visibility ENUM('always','after_vote','after_end','admin_only') NOT NULL DEFAULT 'after_vote',
  status            ENUM('draft','published','unpublished') NOT NULL DEFAULT 'draft',
  start_at          DATETIME NOT NULL,
  end_at            DATETIME NOT NULL,
  created_by        INT UNSIGNED NOT NULL,
  published_at      DATETIME NULL,
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_polls_list (status, start_at, end_at),
  KEY idx_polls_created_by (created_by),
  CONSTRAINT fk_polls_created_by FOREIGN KEY (created_by) REFERENCES users (id),
  CONSTRAINT chk_polls_time CHECK (end_at > start_at),
  CONSTRAINT chk_polls_max_choices CHECK (max_choices >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 投票選項
CREATE TABLE poll_options (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  poll_id     INT UNSIGNED NOT NULL,
  label       VARCHAR(200) NOT NULL,
  sort_order  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_options_poll (poll_id, sort_order),
  CONSTRAINT fk_options_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 選票（每位投票者對每個投票一筆）
CREATE TABLE ballots (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  poll_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NULL,
  voter_token  CHAR(64) NULL,
  ip_hash      CHAR(64) NOT NULL,
  user_agent   VARCHAR(255) NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_ballots_user  (poll_id, user_id),
  UNIQUE KEY uk_ballots_token (poll_id, voter_token),
  KEY idx_ballots_ip (poll_id, ip_hash, created_at),
  KEY idx_ballots_user (user_id),
  CONSTRAINT fk_ballots_poll FOREIGN KEY (poll_id) REFERENCES polls (id) ON DELETE CASCADE,
  CONSTRAINT fk_ballots_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 選票明細
CREATE TABLE ballot_items (
  ballot_id  BIGINT UNSIGNED NOT NULL,
  option_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (ballot_id, option_id),
  KEY idx_items_option (option_id),
  CONSTRAINT fk_items_ballot FOREIGN KEY (ballot_id) REFERENCES ballots (id) ON DELETE CASCADE,
  CONSTRAINT fk_items_option FOREIGN KEY (option_id) REFERENCES poll_options (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 管理員操作紀錄
CREATE TABLE admin_logs (
  id           BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  admin_id     INT UNSIGNED NOT NULL,
  action       VARCHAR(50) NOT NULL,
  target_type  VARCHAR(30) NOT NULL,
  target_id    INT UNSIGNED NOT NULL,
  detail       TEXT NULL,
  ip_hash      CHAR(64) NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_logs_admin (admin_id, created_at),
  KEY idx_logs_target (target_type, target_id),
  CONSTRAINT fk_logs_admin FOREIGN KEY (admin_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 初始管理員帳號
-- 請先用 PHP 產生密碼雜湊後替換下方 <PASSWORD_HASH>：
--   php -r "echo password_hash('your-password', PASSWORD_DEFAULT), PHP_EOL;"
-- INSERT INTO users (username, email, password_hash, nickname, role)
-- VALUES ('admin', 'admin@example.com', '<PASSWORD_HASH>', '系統管理員', 'admin');
