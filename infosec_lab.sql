-- ══════════════════════════════════════════════════════
--  infosec_lab — Normalized Database Schema
--  Run this once to set up (or re-create) the database.
-- ══════════════════════════════════════════════════════

CREATE DATABASE IF NOT EXISTS infosec_lab
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE infosec_lab;

-- ── users ──────────────────────────────────────────────
-- Stores admin/staff accounts only.
-- Passwords MUST be stored as bcrypt hashes (password_hash).
CREATE TABLE IF NOT EXISTS users (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    username   VARCHAR(50)     NOT NULL UNIQUE,
    password   VARCHAR(255)    NOT NULL,           -- bcrypt hash
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ── courses ────────────────────────────────────────────
-- Normalized lookup table — eliminates course data
-- being duplicated/mistyped on every student row.
CREATE TABLE IF NOT EXISTS courses (
    id          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)    NOT NULL UNIQUE,
    description TEXT,
    PRIMARY KEY (id)
) ENGINE=InnoDB;

-- ── students ───────────────────────────────────────────
-- course_id is a FK to courses — avoids redundancy.
CREATE TABLE IF NOT EXISTS students (
    id         INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    student_id VARCHAR(20)     NOT NULL UNIQUE,    -- School-issued ID
    fullname   VARCHAR(100)    NOT NULL,
    email      VARCHAR(255)    NOT NULL UNIQUE,
    course_id  INT UNSIGNED    NOT NULL,
    created_at DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_course
        FOREIGN KEY (course_id) REFERENCES courses(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT      -- Prevent accidental course deletion with enrolled students
) ENGINE=InnoDB;

-- ── Sample course data ─────────────────────────────────
INSERT IGNORE INTO courses (name, description) VALUES
    ('BSCS',  'Bachelor of Science in Computer Science'),
    ('BSIT',  'Bachelor of Science in Information Technology'),
    ('BSIS',  'Bachelor of Science in Information Systems'),
    ('BSECE', 'Bachelor of Science in Electronics Engineering');


-- ══════════════════════════════════════════════════════
--  BACKUP STRATEGY
-- ══════════════════════════════════════════════════════

-- ── Option A: mysqldump (recommended for small–medium DBs) ─────────────────
--
--  Full backup (run daily via cron):
--
--    mysqldump -u root -p infosec_lab \
--        --single-transaction \
--        --routines \
--        --triggers \
--        --set-gtid-purged=OFF \
--        | gzip > /backups/infosec_lab_$(date +%F).sql.gz
--
--  Crontab entry (2 AM every day):
--    0 2 * * * /usr/bin/mysqldump -u root -p'YOUR_PASS' infosec_lab \
--        --single-transaction | gzip > /backups/infosec_lab_$(date +\%F).sql.gz
--
--  Restore:
--    gunzip < /backups/infosec_lab_2025-01-01.sql.gz | mysql -u root -p infosec_lab

-- ── Option B: Binary Logs (Point-in-Time Recovery) ────────────────────────
--
--  Enable in /etc/mysql/mysql.conf.d/mysqld.cnf:
--    log_bin           = /var/log/mysql/mysql-bin.log
--    binlog_format     = ROW
--    expire_logs_days  = 14
--
--  Recover to a specific point in time:
--    mysqlbinlog --stop-datetime="2025-01-01 14:00:00" \
--        /var/log/mysql/mysql-bin.000001 | mysql -u root -p

-- ── Option C: Automated retention policy ──────────────────────────────────
--
--  Keep 7 daily + 4 weekly + 3 monthly backups.
--  Delete backups older than 90 days:
--
--    find /backups/ -name "*.sql.gz" -mtime +90 -delete
--
--  Store offsite copies on S3, Google Cloud Storage, or similar:
--    aws s3 cp /backups/infosec_lab_$(date +%F).sql.gz s3://your-bucket/db-backups/

-- ══════════════════════════════════════════════════════
