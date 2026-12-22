-- Dersane CRM Veritabanı Şeması (Pure MariaDB / MySQL, UTF8MB4, Modüler & TR/EN İki Dilli)
CREATE DATABASE IF NOT EXISTS `dcrm_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `dcrm_db`;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `exam_answers`;
DROP TABLE IF EXISTS `exam_attempts`;
DROP TABLE IF EXISTS `exam_questions`;
DROP TABLE IF EXISTS `exams`;
DROP TABLE IF EXISTS `user_remember_tokens`;
DROP TABLE IF EXISTS `kanban_comments`;
DROP TABLE IF EXISTS `kanban_checklists`;
DROP TABLE IF EXISTS `kanban_cards`;
DROP TABLE IF EXISTS `kanban_lists`;
DROP TABLE IF EXISTS `kanban_boards`;
DROP TABLE IF EXISTS `payments`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `role_permissions`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `roles`;
DROP TABLE IF EXISTS `modules`;
DROP TABLE IF EXISTS `settings`;
DROP TABLE IF EXISTS `seo_pages`;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Modüller (Tüm sistem modülleri - Süper Admin Aktif/Pasif Yönetimi, TR/EN)
CREATE TABLE `modules` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(50) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `name_tr` VARCHAR(100) NOT NULL DEFAULT '',
  `name_en` VARCHAR(100) NOT NULL DEFAULT '',
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `description_tr` VARCHAR(255) NOT NULL DEFAULT '',
  `description_en` VARCHAR(255) NOT NULL DEFAULT '',
  `icon` VARCHAR(40) NOT NULL DEFAULT 'grid',
  `category` VARCHAR(30) NOT NULL DEFAULT 'crm',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `is_core` TINYINT(1) NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Roller (Sekreter, Öğretmen, Müdür, Süper Admin + Özel Roller)
CREATE TABLE `roles` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(60) NOT NULL UNIQUE,
  `name` VARCHAR(100) NOT NULL,
  `description` VARCHAR(255) NOT NULL DEFAULT '',
  `color` VARCHAR(20) NOT NULL DEFAULT '#0079bf',
  `is_system` TINYINT(1) NOT NULL DEFAULT 0,
  `is_super_admin` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Rol Yetkileri (Modül Bazlı)
CREATE TABLE `role_permissions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL,
  `module_slug` VARCHAR(50) NOT NULL,
  `can_view` TINYINT(1) NOT NULL DEFAULT 0,
  `can_create` TINYINT(1) NOT NULL DEFAULT 0,
  `can_edit` TINYINT(1) NOT NULL DEFAULT 0,
  `can_delete` TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY `uniq_role_module` (`role_id`, `module_slug`),
  CONSTRAINT `fk_rp_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Kullanıcılar / Personel (Profil + Foto + Dil Tercihi)
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `role_id` INT UNSIGNED NOT NULL,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `email` VARCHAR(140) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT '',
  `title` VARCHAR(100) DEFAULT '',
  `branch` VARCHAR(100) DEFAULT '',
  `birth_date` DATE NULL,
  `national_id` VARCHAR(20) DEFAULT '',
  `address` TEXT NULL,
  `bio` TEXT NULL,
  `emergency_contact` VARCHAR(160) DEFAULT '',
  `avatar_path` VARCHAR(255) DEFAULT '',
  `preferred_lang` VARCHAR(5) NOT NULL DEFAULT 'tr',
  `notify_email` TINYINT(1) NOT NULL DEFAULT 1,
  `notify_board` TINYINT(1) NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Öğrenciler & Veliler (Profil + Foto Dahil)
CREATE TABLE `students` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `first_name` VARCHAR(80) NOT NULL,
  `last_name` VARCHAR(80) NOT NULL,
  `email` VARCHAR(140) DEFAULT '',
  `phone` VARCHAR(30) DEFAULT '',
  `national_id` VARCHAR(20) DEFAULT '',
  `birth_date` DATE NULL,
  `grade_level` VARCHAR(140) DEFAULT '',
  `exam_target` VARCHAR(60) DEFAULT 'YKS (TYT-AYT)',
  `parent_name` VARCHAR(120) DEFAULT '',
  `parent_phone` VARCHAR(30) DEFAULT '',
  `parent_relation` VARCHAR(40) DEFAULT 'Veli',
  `address` TEXT NULL,
  `notes` TEXT NULL,
  `avatar_path` VARCHAR(255) DEFAULT '',
  `status` ENUM('aday', 'gorusmede', 'deneme', 'kayitli', 'pasif') NOT NULL DEFAULT 'aday',
  `assigned_staff_id` INT UNSIGNED NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_students_staff` FOREIGN KEY (`assigned_staff_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Dersler / Kurs Grupları
CREATE TABLE `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `title` VARCHAR(140) NOT NULL,
  `exam_type` VARCHAR(60) NOT NULL DEFAULT 'YKS',
  `teacher_id` INT UNSIGNED NULL,
  `schedule_text` VARCHAR(160) DEFAULT '',
  `room` VARCHAR(60) DEFAULT '',
  `capacity` INT UNSIGNED NOT NULL DEFAULT 18,
  `tuition_fee` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `description` TEXT NULL,
  `booklet_path` VARCHAR(255) NOT NULL DEFAULT '',
  `booklet_type` ENUM('pdf', 'image', 'none') NOT NULL DEFAULT 'none',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_courses_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Öğrenci - Ders Kayıtları
CREATE TABLE `enrollments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `enrolled_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('aktif', 'tamamlandi', 'iptal') NOT NULL DEFAULT 'aktif',
  UNIQUE KEY `uniq_student_course` (`student_id`, `course_id`),
  CONSTRAINT `fk_enroll_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enroll_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Ödeme & Taksit Takibi
CREATE TABLE `payments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(140) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `due_date` DATE NOT NULL,
  `paid_at` DATETIME NULL,
  `is_paid` TINYINT(1) NOT NULL DEFAULT 0,
  `payment_method` VARCHAR(50) DEFAULT 'Nakit',
  `notes` VARCHAR(255) DEFAULT '',
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pay_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_user` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Trello-Benzeri Kanban Panoları
CREATE TABLE `kanban_boards` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(120) NOT NULL UNIQUE,
  `title` VARCHAR(120) NOT NULL,
  `description` VARCHAR(255) DEFAULT '',
  `bg_color` VARCHAR(20) NOT NULL DEFAULT '#0079bf',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_board_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Kanban Sütunları (Listeler)
CREATE TABLE `kanban_lists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `board_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(100) NOT NULL,
  `color` VARCHAR(20) NOT NULL DEFAULT '#5e6c84',
  `position` INT NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_list_board` FOREIGN KEY (`board_id`) REFERENCES `kanban_boards`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Kanban Kartları
CREATE TABLE `kanban_cards` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `list_id` INT UNSIGNED NOT NULL,
  `board_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `description` TEXT NULL,
  `label_text` VARCHAR(50) DEFAULT '',
  `label_color` VARCHAR(20) DEFAULT '#61bd4f',
  `cover_color` VARCHAR(20) DEFAULT '',
  `priority` ENUM('dusuk', 'normal', 'yuksek', 'acil') NOT NULL DEFAULT 'normal',
  `due_date` DATE NULL,
  `student_id` INT UNSIGNED NULL,
  `assigned_to` INT UNSIGNED NULL,
  `position` INT NOT NULL DEFAULT 0,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_card_list` FOREIGN KEY (`list_id`) REFERENCES `kanban_lists`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_card_board` FOREIGN KEY (`board_id`) REFERENCES `kanban_boards`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_card_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_card_assignee` FOREIGN KEY (`assigned_to`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_card_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Kart Alt Görevleri (Switch ile Tamamlanır)
CREATE TABLE `kanban_checklists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `card_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(180) NOT NULL,
  `is_done` TINYINT(1) NOT NULL DEFAULT 0,
  `position` INT NOT NULL DEFAULT 0,
  CONSTRAINT `fk_chk_card` FOREIGN KEY (`card_id`) REFERENCES `kanban_cards`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Kart Yorumları / Aktivite
CREATE TABLE `kanban_comments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `card_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NULL,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_cmt_card` FOREIGN KEY (`card_id`) REFERENCES `kanban_cards`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cmt_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Sistem, Tema Renkleri ve SEO Ayarları
CREATE TABLE `settings` (
  `setting_key` VARCHAR(80) PRIMARY KEY,
  `setting_value` TEXT NOT NULL,
  `setting_group` VARCHAR(40) NOT NULL DEFAULT 'general',
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Sayfa Bazlı SEO Yönetimi
CREATE TABLE `seo_pages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `route_path` VARCHAR(120) NOT NULL UNIQUE,
  `title` VARCHAR(160) NOT NULL,
  `meta_description` VARCHAR(300) NOT NULL DEFAULT '',
  `meta_keywords` VARCHAR(255) NOT NULL DEFAULT '',
  `og_title` VARCHAR(160) NOT NULL DEFAULT '',
  `og_description` VARCHAR(300) NOT NULL DEFAULT '',
  `is_indexable` TINYINT(1) NOT NULL DEFAULT 1,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Süresiz Kalıcı Oturum (Remember-Me) Tokenları (PWA & Web)
CREATE TABLE `user_remember_tokens` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `selector` VARCHAR(32) NOT NULL UNIQUE,
  `validator_hash` VARCHAR(64) NOT NULL,
  `user_agent` VARCHAR(255) DEFAULT '',
  `last_used_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_urt_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Online Deneme Sınavları (TYT & AYT - ÖSYM Uyumlu)
CREATE TABLE `exams` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `title` VARCHAR(160) NOT NULL,
  `exam_type` ENUM('TYT', 'AYT') NOT NULL DEFAULT 'TYT',
  `ayt_field` ENUM('GENEL', 'SAY', 'EA', 'SOZ') NOT NULL DEFAULT 'GENEL',
  `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 165,
  `penalty_rule` TINYINT(1) NOT NULL DEFAULT 1,
  `show_solutions` TINYINT(1) NOT NULL DEFAULT 1,
  `description` TEXT NULL,
  `booklet_path` VARCHAR(255) NOT NULL DEFAULT '',
  `booklet_type` ENUM('pdf', 'image', 'none') NOT NULL DEFAULT 'none',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_exam_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Sınav Soruları (5 Şıklı A-B-C-D-E, TYT/AYT Bölüm Bazlı)
CREATE TABLE `exam_questions` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT UNSIGNED NOT NULL,
  `section_code` VARCHAR(30) NOT NULL,
  `question_no` INT UNSIGNED NOT NULL DEFAULT 1,
  `topic` VARCHAR(100) DEFAULT '',
  `question_text` TEXT NOT NULL,
  `opt_a` VARCHAR(400) NOT NULL,
  `opt_b` VARCHAR(400) NOT NULL,
  `opt_c` VARCHAR(400) NOT NULL,
  `opt_d` VARCHAR(400) NOT NULL,
  `opt_e` VARCHAR(400) NOT NULL,
  `correct_option` ENUM('A', 'B', 'C', 'D', 'E') NOT NULL,
  `explanation` TEXT NULL,
  CONSTRAINT `fk_eq_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Öğrenci / Kullanıcı Sınav Oturumları & Karneleri
CREATE TABLE `exam_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `participant_name` VARCHAR(140) NOT NULL DEFAULT '',
  `started_at` DATETIME NOT NULL,
  `finished_at` DATETIME NULL,
  `status` ENUM('in_progress', 'completed') NOT NULL DEFAULT 'in_progress',
  `source` ENUM('online', 'paper') NOT NULL DEFAULT 'online',
  `correct_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `wrong_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `blank_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `total_net` DECIMAL(6,2) NOT NULL DEFAULT 0.00,
  `estimated_score` DECIMAL(6,2) NOT NULL DEFAULT 100.00,
  `section_summary_json` TEXT NULL,
  CONSTRAINT `fk_ea_exam` FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ea_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_ea_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Optik Form Cevapları (Otomatik Kayıt)
CREATE TABLE `exam_answers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `attempt_id` INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `selected_option` ENUM('A', 'B', 'C', 'D', 'E') NULL,
  `is_flagged` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `uniq_attempt_question` (`attempt_id`, `question_id`),
  CONSTRAINT `fk_eans_attempt` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_eans_question` FOREIGN KEY (`question_id`) REFERENCES `exam_questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
