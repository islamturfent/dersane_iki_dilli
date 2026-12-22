USE `dcrm_db`;

-- 1. Link students to login accounts (users.id)
ALTER TABLE `students`
  ADD COLUMN IF NOT EXISTS `user_id` INT UNSIGNED NULL AFTER `id`;

-- 2. Student Course Grades (Ders Notları)
CREATE TABLE IF NOT EXISTS `student_grades` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NULL,
  `teacher_id` INT UNSIGNED NULL,
  `subject_name` VARCHAR(100) NOT NULL,
  `assessment_title` VARCHAR(140) NOT NULL,
  `score` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `max_score` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `graded_at` DATE NOT NULL,
  `teacher_note` VARCHAR(255) DEFAULT '',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_sg_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sg_course` FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_sg_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Student Recommendations & Upcoming Tasks / Etütler (Katılacağı / Önerilenler)
CREATE TABLE IF NOT EXISTS `student_recommendations` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `rec_type` ENUM('etut', 'sinav', 'kaynak', 'calisma_plani', 'duyuru') NOT NULL DEFAULT 'calisma_plani',
  `title` VARCHAR(160) NOT NULL,
  `description` TEXT NULL,
  `event_date` DATE NULL,
  `is_completed` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_sr_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_sr_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Messaging Module (Öğrenci <-> Öğretmen / Rehberlik / Personel)
CREATE TABLE IF NOT EXISTS `messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `sender_id` INT UNSIGNED NOT NULL,
  `receiver_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_msg_pair` (`sender_id`, `receiver_id`, `created_at`),
  INDEX `idx_msg_unread` (`receiver_id`, `is_read`),
  CONSTRAINT `fk_msg_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_msg_receiver` FOREIGN KEY (`receiver_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Guidance Service & Online Counseling Appointments (Rehberlik Servisi)
CREATE TABLE IF NOT EXISTS `guidance_appointments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `counselor_id` INT UNSIGNED NOT NULL,
  `topic` VARCHAR(160) NOT NULL,
  `appointment_date` DATE NOT NULL,
  `time_slot` VARCHAR(20) NOT NULL DEFAULT '14:00',
  `is_online` TINYINT(1) NOT NULL DEFAULT 1,
  `status` ENUM('beklemede', 'onaylandi', 'devam_ediyor', 'tamamlandi', 'iptal') NOT NULL DEFAULT 'beklemede',
  `room_code` VARCHAR(80) NOT NULL DEFAULT '',
  `meeting_url` VARCHAR(255) DEFAULT '',
  `student_notes` TEXT NULL,
  `counselor_notes` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT `fk_ga_student` FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ga_counselor` FOREIGN KEY (`counselor_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Live Chat / Session Notes inside Online Counseling Room
CREATE TABLE IF NOT EXISTS `guidance_session_messages` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `appointment_id` INT UNSIGNED NOT NULL,
  `sender_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_gsm_appt` FOREIGN KEY (`appointment_id`) REFERENCES `guidance_appointments`(`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_gsm_sender` FOREIGN KEY (`sender_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Register New Independent Modules (All Toggleable Active/Passive by Super Admin)
INSERT INTO `modules` (`slug`, `name`, `name_tr`, `name_en`, `description`, `description_tr`, `description_en`, `icon`, `category`, `is_active`, `is_core`, `sort_order`) VALUES
('portal', 'Öğrenci Portalı & Notlar', 'Öğrenci Portalı & Notlar', 'Student Portal & Grades', 'Öğrencilerin kendi ders notlarını, sınav karnelerini, katılacağı etkinlikleri ve önerileri gördüğü ekran', 'Öğrencilerin kendi ders notlarını, sınav karnelerini, katılacağı etkinlikleri ve önerileri gördüğü ekran', 'Student dashboard for grades, exam results, upcoming sessions, and advisor recommendations', 'award', 'crm', 1, 0, 2),
('messages', 'Mesajlaşma', 'Mesajlaşma', 'Messaging', 'Öğrenciler ile öğretmenler ve rehberlik servisi arasında anlık mesajlaşma modülü', 'Öğrenciler ile öğretmenler ve rehberlik servisi arasında anlık mesajlaşma modülü', 'Direct messaging between students, teachers, and counselors', 'message', 'crm', 1, 0, 6),
('guidance', 'Rehberlik Servisi & Online Görüşme', 'Rehberlik Servisi & Online Görüşme', 'Guidance & Online Counseling', 'Randevu sistemi, canlı video/sohbet odalı online rehberlik ve görüşme notları', 'Randevu sistemi, canlı video/sohbet odalı online rehberlik ve görüşme notları', 'Counseling appointment booking, live online video/chat guidance room, and session notes', 'heart', 'crm', 1, 0, 7)
ON DUPLICATE KEY UPDATE
  name_tr = VALUES(name_tr), name_en = VALUES(name_en),
  description_tr = VALUES(description_tr), description_en = VALUES(description_en),
  icon = VALUES(icon);

-- 8. Built-in Student Role (Öğrenci)
INSERT IGNORE INTO `roles` (`id`, `slug`, `name`, `description`, `color`, `is_system`, `is_super_admin`, `is_active`) VALUES
(6, 'ogrenci', 'Öğrenci', 'Kendi ders notları, sınav sonuçları, öneriler, öğretmen mesajlaşma ve online rehberlik erişimi', '#0ea5e9', 1, 0, 1);

-- Permissions for existing roles on new modules
INSERT IGNORE INTO `role_permissions` (`role_id`, `module_slug`, `can_view`, `can_create`, `can_edit`, `can_delete`) VALUES
-- Müdür
(2, 'portal', 1, 1, 1, 1),
(2, 'messages', 1, 1, 1, 0),
(2, 'guidance', 1, 1, 1, 1),
-- Sekreter
(3, 'portal', 1, 0, 0, 0),
(3, 'messages', 1, 1, 1, 0),
(3, 'guidance', 1, 1, 1, 0),
-- Öğretmen
(4, 'portal', 1, 1, 1, 1),
(4, 'messages', 1, 1, 1, 0),
(4, 'guidance', 1, 1, 1, 0),
-- Rehberlik Uzmanı
(5, 'portal', 1, 1, 1, 1),
(5, 'messages', 1, 1, 1, 0),
(5, 'guidance', 1, 1, 1, 1),
-- Öğrenci (STRICTLY scoped to student-facing modules)
(6, 'portal', 1, 0, 1, 0),
(6, 'exams', 1, 0, 0, 0),
(6, 'messages', 1, 1, 0, 0),
(6, 'guidance', 1, 1, 0, 0),
(6, 'profile', 1, 0, 1, 0);

-- 9. Create Demo Student User Accounts (Password: 123456) & Link to Students Table
INSERT IGNORE INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `title`, `branch`, `birth_date`, `address`, `bio`, `preferred_lang`, `is_active`) VALUES
(6, 6, 'Emre', 'Şahin', 'emre.sahin@ornek.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0541 111 22 33', '12. Sınıf Öğrencisi', 'YKS (Sayısal)', '2008-05-12', 'Kadıköy / İstanbul', 'Hedef: İTÜ Bilgisayar Mühendisliği.', 'tr', 1),
(7, 6, 'Zeynep', 'Çelik', 'zeynep.celik@ornek.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0542 222 33 44', '8. Sınıf Öğrencisi', 'LGS', '2012-02-18', 'Üsküdar / İstanbul', 'LGS matematik odaklı hazırlık.', 'tr', 1);

UPDATE `students` SET `user_id` = 6 WHERE `id` = 1 AND `user_id` IS NULL;
UPDATE `students` SET `user_id` = 7 WHERE `id` = 2 AND `user_id` IS NULL;

-- 10. Sample Student Grades (Ders Notları)
INSERT IGNORE INTO `student_grades` (`id`, `student_id`, `course_id`, `teacher_id`, `subject_name`, `assessment_title`, `score`, `max_score`, `graded_at`, `teacher_note`) VALUES
(1, 1, 1, 4, 'Matematik (AYT)', 'Türev - İntegral Konu Tarama #1', 92.00, 100.00, '2026-12-10', 'İşlem hızın çok iyi, grafik yorumlama sorularında dikkatini koru.'),
(2, 1, 1, 4, 'Geometri', 'Analitik Geometri Quiz', 84.00, 100.00, '2026-12-14', 'Çember analitiği tekrarı önerilir.'),
(3, 1, 1, 4, 'Fizik (TYT/AYT)', 'Elektrik & Manyetizma Değerlendirme', 88.00, 100.00, '2026-12-17', 'Devre analizi sorularında yüksek başarı.'),
(4, 2, 2, 4, 'LGS Matematik', 'Yeni Nesil Problemler Denemesi', 78.00, 100.00, '2026-12-16', 'Soru köklerini dikkatli okuyarak 90+ seviyesine çıkabilirsin.');

-- 11. Sample Recommendations & Upcoming Sessions (Katılacağı & Önerilenler)
INSERT IGNORE INTO `student_recommendations` (`id`, `student_id`, `created_by`, `rec_type`, `title`, `description`, `event_date`, `is_completed`) VALUES
(1, 1, 4, 'etut', 'Birebir Geometri Soru Çözüm Etüdü', 'Murat Öztürk ile A-101 dersliğinde analitik geometri soru çözümü.', '2026-12-23', 0),
(2, 1, 5, 'calisma_plani', 'Haftalık 2 Adet TYT Matematik Branş Denemesi', 'Süre tutarak (55 dk) çözülüp yanlış analizi çıkarılacak.', '2026-12-25', 0),
(3, 1, 5, 'sinav', 'AYT Alan Yeterlilik Denemesi #1 Katılımı', 'Online Deneme Sınavı modülünden bu hafta içinde tamamlanmalı.', '2026-12-26', 0),
(4, 1, 4, 'kaynak', 'Limit & Süreklilik Özet Fasikülü Tekrarı', 'Derste dağıtılan fasikülün son 3 testi tamamlandı.', '2026-12-18', 1);

-- 12. Sample Student <-> Teacher / Counselor Messages
INSERT IGNORE INTO `messages` (`id`, `sender_id`, `receiver_id`, `body`, `is_read`, `created_at`) VALUES
(1, 6, 4, 'Hocam merhaba, türev maksimum-minimum problemlerinde 14. soruda takıldım. Yarın etütte bakabilir miyiz?', 1, '2026-12-20 15:10:00'),
(2, 4, 6, 'Merhaba Emre, elbette! Yarın 16:00''da A-101 dersliğinde birebir bakalım, diğer takıldığın soruları da işaretle.', 0, '2026-12-20 15:24:00'),
(3, 5, 6, 'Emre selam, son TYT denemendeki net artışın harika! Bu haftaki online rehberlik görüşmemizde AYT çalışma programını güncelleyelim.', 0, '2026-12-21 11:05:00');

-- 13. Sample Guidance Appointments (Online Rehberlik Randevusu)
INSERT IGNORE INTO `guidance_appointments` (`id`, `student_id`, `counselor_id`, `topic`, `appointment_date`, `time_slot`, `is_online`, `status`, `room_code`, `student_notes`, `counselor_notes`) VALUES
(1, 1, 5, 'TYT-AYT Net Analizi & Haftalık Ders Programı', '2026-12-22', '17:00', 1, 'onaylandi', 'AkademiPlusRehberlikOda1001', 'AYT Matematik ve Fizik dengeleme konusunda destek almak istiyorum.', 'Son TYT denemesinde 6.75 net ortalaması iyi. AYT için günlük 40 soru hedefi planlanacak.'),
(2, 2, 5, 'LGS Sınav Kaygısı ve Zaman Yönetimi', '2026-12-23', '15:30', 1, 'beklemede', 'AkademiPlusRehberlikOda1002', 'Denemelerde süreyi yetiştirmekte zorlanıyorum.', '');

INSERT IGNORE INTO `guidance_session_messages` (`id`, `appointment_id`, `sender_id`, `body`) VALUES
(1, 1, 5, 'Merhaba Emre, online rehberlik odamız hazır! Randevu saatinde bu ekrandan görüntülü görüşmeye katılabilir veya buradan not paylaşabilirsin.');
