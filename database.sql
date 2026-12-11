CREATE DATABASE IF NOT EXISTS `campusevent_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `campusevent_db`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP VIEW IF EXISTS `v_events_summary`;
DROP TABLE IF EXISTS `registrations`;
DROP TABLE IF EXISTS `events`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nim`           VARCHAR(20)  NOT NULL,
  `name`          VARCHAR(100) NOT NULL,
  `email`         VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role`          ENUM('student', 'organizer') NOT NULL DEFAULT 'student',
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_nim` (`nim`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(50) NOT NULL,
  `icon`        VARCHAR(16) NOT NULL,
  `cover_class` VARCHAR(40) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `events` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `title`       VARCHAR(100) NOT NULL,
  `category_id` TINYINT UNSIGNED NOT NULL,
  `organizer`   VARCHAR(100) NOT NULL,
  `event_date`  DATE NOT NULL,
  `event_time`  TIME NOT NULL,
  `location`    VARCHAR(120) NOT NULL,
  `capacity`    INT UNSIGNED NOT NULL DEFAULT 50,
  `fee`         ENUM('Gratis', 'Berbayar') NOT NULL DEFAULT 'Gratis',
  `description` TEXT NOT NULL,
  `created_by`  INT UNSIGNED NULL,
  `created_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_events_category` (`category_id`),
  KEY `idx_events_date` (`event_date`),
  KEY `idx_events_created_by` (`created_by`),
  CONSTRAINT `fk_events_category`
    FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT `fk_events_user`
    FOREIGN KEY (`created_by`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `registrations` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED NOT NULL,
  `event_id`      INT UNSIGNED NOT NULL,
  `registered_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_registrations_user_event` (`user_id`, `event_id`),
  KEY `idx_registrations_event` (`event_id`),
  CONSTRAINT `fk_registrations_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT `fk_registrations_event`
    FOREIGN KEY (`event_id`) REFERENCES `events` (`id`)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE VIEW `v_events_summary` AS
SELECT
  e.id,
  e.title,
  c.name        AS category,
  c.icon        AS category_icon,
  c.cover_class AS cover_class,
  e.organizer,
  e.event_date  AS `date`,
  DATE_FORMAT(e.event_time, '%H:%i') AS `time`,
  e.location,
  e.capacity,
  e.fee,
  e.description,
  e.created_by,
  e.created_at,
  COUNT(r.id)   AS registered_count,
  GREATEST(CAST(e.capacity AS SIGNED) - COUNT(r.id), 0) AS remaining_quota
FROM `events` e
INNER JOIN `categories` c ON c.id = e.category_id
LEFT JOIN `registrations` r ON r.event_id = e.id
GROUP BY
  e.id, e.title, c.name, c.icon, c.cover_class,
  e.organizer, e.event_date, e.event_time, e.location,
  e.capacity, e.fee, e.description, e.created_by, e.created_at;

INSERT INTO `users` (`nim`, `name`, `email`, `password_hash`, `role`) VALUES
('2702000001', 'Mahasiswa BINUS', 'mahasiswa@binus.ac.id', '$2y$10$KC3Drdppl4NfJTVPw6VXdOQpXiMgvz4ZGk46WQ8CKcvvu5ZsZjbYK', 'student');

INSERT INTO `categories` (`name`, `icon`, `cover_class`) VALUES
('Seminar',    '🎤', 'cover-seminar'),
('Workshop',   '✍️', 'cover-workshop'),
('Kompetisi',  '🏆', 'cover-competition'),
('Organisasi', '🌱', 'cover-organization');

INSERT INTO `events`
  (`title`, `category_id`, `organizer`, `event_date`, `event_time`, `location`, `capacity`, `fee`, `description`, `created_by`)
VALUES
  (
    'Business Innovation Talk 2026', 1, 'BINUS Business Club',
    '2026-12-17', '13:00:00', 'Auditorium Kampus', 120, 'Gratis',
    'Diskusi inspiratif tentang inovasi bisnis, strategi membangun ide, dan peluang startup bersama praktisi. Cocok untuk mahasiswa yang tertarik pada dunia bisnis dan entrepreneurship.',
    1
  ),
  (
    'UI/UX Design: From Idea to Prototype', 2, 'BINUS Design Society',
    '2026-12-19', '10:00:00', 'Lab Komputer 2', 35, 'Gratis',
    'Workshop hands-on untuk memahami dasar user experience, membuat wireframe, dan menyusun prototype aplikasi. Peserta disarankan membawa laptop.',
    1
  ),
  (
    'Startup Pitch Challenge', 3, 'Entrepreneurship Club',
    '2026-12-22', '09:00:00', 'Ruang Seminar 501', 50, 'Gratis',
    'Tantang dirimu untuk mempresentasikan ide bisnis di hadapan juri. Bangun kemampuan pitching, business model, dan kerja tim.',
    1
  ),
  (
    'Volunteer Day: Campus Care', 4, 'Student Community',
    '2026-12-23', '08:30:00', 'Titik kumpul Lobby', 60, 'Gratis',
    'Aksi bersama untuk menciptakan lingkungan kampus yang lebih nyaman. Terbuka untuk semua mahasiswa yang ingin berkontribusi dan bertemu teman baru.',
    1
  ),
  (
    'Personal Branding for Students', 1, 'Career Development',
    '2026-12-27', '14:00:00', 'Ruang 302', 80, 'Berbayar',
    'Pelajari cara membangun personal branding, menyusun profil profesional, dan menyiapkan diri untuk kesempatan magang maupun karier.',
    1
  ),
  (
    'Excel for Business: Beginner Class', 2, 'Business Technology Club',
    '2026-12-29', '11:00:00', 'Lab Komputer 1', 30, 'Gratis',
    'Kelas praktik spreadsheet untuk kebutuhan bisnis: formula dasar, pengolahan data, dan visualisasi sederhana. Cocok untuk pemula.',
    1
  );
