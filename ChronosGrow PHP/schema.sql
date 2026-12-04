CREATE DATABASE IF NOT EXISTS pomodoro_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE pomodoro_db;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    session_type ENUM('work', 'short_break', 'long_break') NOT NULL,
    duration_seconds INT UNSIGNED NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_user_session_type_time (user_id, session_type, completed_at),
    KEY idx_sessions_user_completed (user_id, completed_at),
    CONSTRAINT fk_sessions_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS active_timers (
    user_id INT UNSIGNED PRIMARY KEY,
    session_type ENUM('work', 'short_break', 'long_break') NOT NULL DEFAULT 'work',
    duration_seconds INT UNSIGNED NOT NULL DEFAULT 1500,
    remaining_seconds INT UNSIGNED NOT NULL DEFAULT 1500,
    ends_at DATETIME NULL,
    is_running TINYINT(1) NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_active_timer_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
