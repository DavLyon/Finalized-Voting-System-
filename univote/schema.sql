-- ============================================================
-- UniVote – Secure E-Voting System  |  Database Schema
-- Run this on your cloud MySQL database BEFORE deploying.
-- Compatible with: Railway, PlanetScale, Aiven, Clever Cloud
-- ============================================================

CREATE TABLE IF NOT EXISTS users (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    student_id    VARCHAR(20)      NOT NULL UNIQUE,
    full_name     VARCHAR(100)     NOT NULL,
    email         VARCHAR(100)     NOT NULL UNIQUE,
    department    VARCHAR(100)     DEFAULT '',
    faculty       VARCHAR(100)     DEFAULT '',
    level         VARCHAR(10)      DEFAULT '',
    password_hash VARCHAR(255)     NOT NULL,
    role          ENUM('voter','admin','committee') NOT NULL DEFAULT 'voter',
    is_verified   TINYINT(1)       NOT NULL DEFAULT 0,
    is_active     TINYINT(1)       NOT NULL DEFAULT 1,
    created_at    TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP        DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS elections (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    title         VARCHAR(200)     NOT NULL,
    description   TEXT,
    start_time    DATETIME         NOT NULL,
    end_time      DATETIME         NOT NULL,
    status        ENUM('pending','active','closed') NOT NULL DEFAULT 'pending',
    created_by    INT UNSIGNED,
    created_at    TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS positions (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    election_id   INT UNSIGNED     NOT NULL,
    title         VARCHAR(100)     NOT NULL,
    description   TEXT,
    display_order INT              DEFAULT 0,
    FOREIGN KEY (election_id) REFERENCES elections(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS candidates (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    position_id   INT UNSIGNED     NOT NULL,
    full_name     VARCHAR(100)     NOT NULL,
    student_id    VARCHAR(20)      DEFAULT '',
    department    VARCHAR(100)     DEFAULT '',
    manifesto     TEXT,
    FOREIGN KEY (position_id) REFERENCES positions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS votes (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    election_id   INT UNSIGNED     NOT NULL,
    position_id   INT UNSIGNED     NOT NULL,
    candidate_id  INT UNSIGNED     NOT NULL,
    voter_token   VARCHAR(64)      NOT NULL,
    vote_hash     VARCHAR(64)      NOT NULL,
    cast_at       TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (election_id)  REFERENCES elections(id),
    FOREIGN KEY (position_id)  REFERENCES positions(id),
    FOREIGN KEY (candidate_id) REFERENCES candidates(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS voter_registry (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED     NOT NULL,
    election_id   INT UNSIGNED     NOT NULL,
    voter_token   VARCHAR(64)      NOT NULL,
    voted_at      TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_vote (user_id, election_id),
    FOREIGN KEY (user_id)      REFERENCES users(id),
    FOREIGN KEY (election_id)  REFERENCES elections(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS otp_tokens (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED     NOT NULL,
    otp_code      VARCHAR(10)      NOT NULL,
    expires_at    DATETIME         NOT NULL,
    is_used       TINYINT(1)       DEFAULT 0,
    created_at    TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS audit_log (
    id            INT UNSIGNED     AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED,
    action        VARCHAR(100)     NOT NULL,
    details       TEXT,
    ip_address    VARCHAR(45),
    created_at    TIMESTAMP        DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user    (user_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ── Default admin account (password: Admin@1234 — CHANGE AFTER FIRST LOGIN) ──
INSERT IGNORE INTO users (student_id, full_name, email, password_hash, role, is_verified, is_active)
VALUES (
    'ADMIN001',
    'System Administrator',
    'admin@univote.edu',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    'admin',
    1,
    1
);
-- Note: The default password hash above is for 'password' — replace immediately.
-- To generate your own: php -r "echo password_hash('YourPassword', PASSWORD_BCRYPT);"
