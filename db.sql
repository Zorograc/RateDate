CREATE DATABASE IF NOT EXISTS ratedate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ratedate;

DROP TABLE IF EXISTS entry_images;
DROP TABLE IF EXISTS events;
DROP TABLE IF EXISTS day_entries;
DROP TABLE IF EXISTS moods;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(180) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    reminder_time TIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE moods (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(60) NOT NULL,
    emoji VARCHAR(16) NOT NULL,
    color CHAR(7) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE day_entries (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    mood_id INT UNSIGNED NOT NULL,
    rating_date DATE NOT NULL,
    rating TINYINT UNSIGNED NOT NULL,
    private_note TEXT NULL,
    public_note VARCHAR(240) NULL,
    visibility ENUM('private', 'public_mood', 'public_full') NOT NULL DEFAULT 'private',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL DEFAULT NULL,
    CONSTRAINT fk_entries_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_entries_mood FOREIGN KEY (mood_id) REFERENCES moods(id),
    CONSTRAINT chk_rating_range CHECK (rating BETWEEN 1 AND 10),
    UNIQUE KEY uniq_user_date (user_id, rating_date),
    INDEX idx_public_date (visibility, rating_date)
) ENGINE=InnoDB;

CREATE TABLE events (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entry_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_events_entry FOREIGN KEY (entry_id) REFERENCES day_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE entry_images (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entry_id INT UNSIGNED NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(180) NOT NULL,
    uploaded_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_images_entry FOREIGN KEY (entry_id) REFERENCES day_entries(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO moods (name, emoji, color) VALUES
('Odlicno', 'fa-face-smile', '#48a868'),
('Mirno', 'fa-face-meh', '#4f8fc9'),
('Utrujeno', 'fa-face-tired', '#8c78b8'),
('Stresno', 'fa-face-grimace', '#d08a38'),
('Slabo', 'fa-face-frown', '#c94f4f');

INSERT INTO users (username, email, password_hash, role, reminder_time) VALUES
('demo', 'demo@ratedate.local', '$2y$10$t3E9hpLOCkZfhyEpft6vceP.4ZydJueiOsey3oHO2SAbfFHOqze62', 'user', '20:00:00'),
('admin', 'admin@ratedate.local', '$2y$10$zE8Xwk4r3JxrGueAw4ELTu/dvo6PolanTZ4ETXIbU6zPP7SJDFuF6', 'admin', '19:30:00');

INSERT INTO day_entries (user_id, mood_id, rating_date, rating, private_note, public_note, visibility) VALUES
(1, 1, CURDATE() - INTERVAL 5 DAY, 9, 'Uspešen dan. Zaključil sem pomembno nalogo in zvečer imel čas zase.', 'Zelo produktiven dan.', 'public_full'),
(1, 2, CURDATE() - INTERVAL 4 DAY, 7, 'Mirnejsi tempo, sprehod in manj telefona.', 'Miren dan.', 'public_mood'),
(1, 4, CURDATE() - INTERVAL 3 DAY, 5, 'Veliko obveznosti in premalo spanja.', 'Naporen dan.', 'public_full'),
(1, 1, CURDATE() - INTERVAL 1 DAY, 8, 'Dober pogovor in urejene stvari za šolo.', 'Dober zaključek dneva.', 'public_full'),
(2, 2, CURDATE(), 8, 'Admin testni vnos.', 'Danes gre dobro.', 'public_mood');

INSERT INTO events (entry_id, title, description) VALUES
(1, 'Zaključena naloga', 'Oddan večji del projekta.'),
(1, 'Vecerni sprehod', 'Kratek odklop po delu.'),
(3, 'Gneca z obveznostmi', 'Prevec stvari naenkrat.');
