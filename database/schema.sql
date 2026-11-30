-- BoxPoints schema (MariaDB 10.4+ / MySQL 8+). All tables use InnoDB so that
-- transactions, row locks and foreign keys work.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    role          ENUM('owner','customer') NOT NULL DEFAULT 'customer',
    name          VARCHAR(80)  NOT NULL,
    email         VARCHAR(190) NOT NULL,
    phone         VARCHAR(15)  NULL,
    password_hash VARCHAR(255) NOT NULL,
    status        ENUM('active','blocked') NOT NULL DEFAULT 'active',
    signup_ip     VARCHAR(45)  NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_phone (phone),
    KEY idx_users_signup (signup_ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name           VARCHAR(100) NOT NULL,
    sku            VARCHAR(30)  NOT NULL,
    points_per_box INT UNSIGNED NOT NULL,
    is_active      TINYINT(1)   NOT NULL DEFAULT 1,
    created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_products_sku (sku)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- A production run. Codes only work once the owner activates the batch.
CREATE TABLE IF NOT EXISTS batches (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id   INT UNSIGNED NOT NULL,
    batch_no     VARCHAR(40)  NOT NULL,
    quantity     INT UNSIGNED NOT NULL,
    status       ENUM('draft','active','voided') NOT NULL DEFAULT 'draft',
    expires_on   DATE         NOT NULL,
    created_by   INT UNSIGNED NOT NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    activated_at DATETIME     NULL,
    voided_at    DATETIME     NULL,
    void_reason  VARCHAR(255) NULL,
    UNIQUE KEY uq_batches_no (batch_no),
    CONSTRAINT fk_batches_product FOREIGN KEY (product_id) REFERENCES products (id),
    CONSTRAINT fk_batches_creator FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- One row per box. The code itself is never stored, only its keyed hash.
CREATE TABLE IF NOT EXISTS codes (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id   INT UNSIGNED NOT NULL,
    code_hash  CHAR(64)     NOT NULL,
    code_hint  CHAR(4)      NOT NULL,
    status     ENUM('unused','claimed','void') NOT NULL DEFAULT 'unused',
    claimed_by INT UNSIGNED NULL,
    claimed_at DATETIME     NULL,
    UNIQUE KEY uq_codes_hash (code_hash),
    KEY idx_codes_batch (batch_id, status),
    CONSTRAINT fk_codes_batch FOREIGN KEY (batch_id) REFERENCES batches (id),
    CONSTRAINT fk_codes_user FOREIGN KEY (claimed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- UNIQUE(code_id) is the database-level guarantee that a box is claimed once.
CREATE TABLE IF NOT EXISTS claims (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code_id     INT UNSIGNED NOT NULL,
    user_id     INT UNSIGNED NOT NULL,
    points      INT UNSIGNED NOT NULL,
    status      ENUM('approved','pending','rejected') NOT NULL,
    flag_reason VARCHAR(255) NULL,
    ip_address  VARCHAR(45)  NOT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    reviewed_by INT UNSIGNED NULL,
    reviewed_at DATETIME     NULL,
    review_note VARCHAR(255) NULL,
    UNIQUE KEY uq_claims_code (code_id),
    KEY idx_claims_user (user_id, created_at),
    KEY idx_claims_status (status, created_at),
    KEY idx_claims_ip (ip_address, created_at),
    CONSTRAINT fk_claims_code FOREIGN KEY (code_id) REFERENCES codes (id),
    CONSTRAINT fk_claims_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_claims_reviewer FOREIGN KEY (reviewed_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Every attempt, good or bad. Drives rate limiting and the owner's fraud screen.
CREATE TABLE IF NOT EXISTS claim_attempts (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    ip_address VARCHAR(45)  NOT NULL,
    code_hint  CHAR(4)      NULL,
    outcome    VARCHAR(30)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_attempts_user (user_id, created_at),
    KEY idx_attempts_ip (ip_address, created_at),
    CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS rewards (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    points_cost INT UNSIGNED NOT NULL,
    stock       INT UNSIGNED NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS redemptions (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    reward_id     INT UNSIGNED NOT NULL,
    points_spent  INT UNSIGNED NOT NULL,
    voucher_code  CHAR(11)     NOT NULL,
    request_token CHAR(32)     NOT NULL,
    status        ENUM('requested','fulfilled','cancelled') NOT NULL DEFAULT 'requested',
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolved_at   DATETIME     NULL,
    resolved_by   INT UNSIGNED NULL,
    note          VARCHAR(255) NULL,
    UNIQUE KEY uq_redemptions_voucher (voucher_code),
    UNIQUE KEY uq_redemptions_token (request_token),
    KEY idx_redemptions_user (user_id, created_at),
    KEY idx_redemptions_status (status, created_at),
    CONSTRAINT fk_redemptions_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_redemptions_reward FOREIGN KEY (reward_id) REFERENCES rewards (id),
    CONSTRAINT fk_redemptions_resolver FOREIGN KEY (resolved_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Append-only record of every points movement. Balance = SUM(delta).
CREATE TABLE IF NOT EXISTS points_ledger (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NOT NULL,
    delta         INT          NOT NULL,
    entry_type    ENUM('claim','redemption','refund','adjustment') NOT NULL,
    claim_id      INT UNSIGNED NULL,
    redemption_id INT UNSIGNED NULL,
    note          VARCHAR(255) NOT NULL,
    created_by    INT UNSIGNED NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- A claim can be credited once; a redemption charged once and refunded once.
    UNIQUE KEY uq_ledger_claim (claim_id),
    UNIQUE KEY uq_ledger_redemption (redemption_id, entry_type),
    KEY idx_ledger_user (user_id, created_at),
    CONSTRAINT fk_ledger_user FOREIGN KEY (user_id) REFERENCES users (id),
    CONSTRAINT fk_ledger_claim FOREIGN KEY (claim_id) REFERENCES claims (id),
    CONSTRAINT fk_ledger_redemption FOREIGN KEY (redemption_id) REFERENCES redemptions (id),
    CONSTRAINT fk_ledger_creator FOREIGN KEY (created_by) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Used to slow down password guessing.
CREATE TABLE IF NOT EXISTS login_attempts (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email      VARCHAR(190) NOT NULL,
    ip_address VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_login_email (email, created_at),
    KEY idx_login_ip (ip_address, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- What the owner did and when.
CREATE TABLE IF NOT EXISTS audit_log (
    id         BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_id   INT UNSIGNED NOT NULL,
    action     VARCHAR(50)  NOT NULL,
    details    VARCHAR(255) NOT NULL,
    ip_address VARCHAR(45)  NOT NULL,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_actor FOREIGN KEY (actor_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
