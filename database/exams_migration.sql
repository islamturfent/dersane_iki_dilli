USE `dcrm_db`;

CREATE TABLE IF NOT EXISTS `exams` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `slug` VARCHAR(140) NOT NULL UNIQUE,
  `title` VARCHAR(160) NOT NULL,
  `exam_type` ENUM('TYT', 'AYT') NOT NULL DEFAULT 'TYT',
  `ayt_field` ENUM('GENEL', 'SAY', 'EA', 'SOZ') NOT NULL DEFAULT 'GENEL',
  `duration_minutes` INT UNSIGNED NOT NULL DEFAULT 165,
  `penalty_rule` TINYINT(1) NOT NULL DEFAULT 1,
  `show_solutions` TINYINT(1) NOT NULL DEFAULT 1,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_exam_creator` FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `exam_questions` (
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

CREATE TABLE IF NOT EXISTS `exam_attempts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `exam_id` INT UNSIGNED NOT NULL,
  `student_id` INT UNSIGNED NULL,
  `user_id` INT UNSIGNED NULL,
  `participant_name` VARCHAR(140) NOT NULL DEFAULT '',
  `started_at` DATETIME NOT NULL,
  `finished_at` DATETIME NULL,
  `status` ENUM('in_progress', 'completed') NOT NULL DEFAULT 'in_progress',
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

CREATE TABLE IF NOT EXISTS `exam_answers` (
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

-- Modül ve rol yetkilerini ekle
INSERT INTO `modules` (`slug`, `name`, `name_tr`, `name_en`, `description`, `description_tr`, `description_en`, `icon`, `category`, `is_active`, `is_core`, `sort_order`)
VALUES ('exams', 'Online Deneme Sınavı (TYT/AYT)', 'Online Deneme Sınavı (TYT/AYT)', 'Online Mock Exams (TYT/AYT)', 'ÖSYM TYT ve AYT formatında süreli online deneme sınavı, optik form ve net/puan karnesi', 'ÖSYM TYT ve AYT formatında süreli online deneme sınavı, optik form ve net/puan karnesi', 'Timed ÖSYM TYT & AYT mock exams with optical sheet, net calculation, and scorecards', 'clipboard', 'crm', 1, 0, 5)
ON DUPLICATE KEY UPDATE name_tr = VALUES(name_tr), name_en = VALUES(name_en), description_tr = VALUES(description_tr), description_en = VALUES(description_en), icon = VALUES(icon);

INSERT IGNORE INTO `role_permissions` (`role_id`, `module_slug`, `can_view`, `can_create`, `can_edit`, `can_delete`) VALUES
(2, 'exams', 1, 1, 1, 1),
(3, 'exams', 1, 0, 0, 0),
(4, 'exams', 1, 1, 1, 1),
(5, 'exams', 1, 1, 1, 0);

-- Örnek TYT & AYT Kurumsal Deneme Sınavları
INSERT IGNORE INTO `exams` (`id`, `slug`, `title`, `exam_type`, `ayt_field`, `duration_minutes`, `penalty_rule`, `show_solutions`, `description`, `is_active`, `created_by`) VALUES
(1, 'tyt-kurumsal-deneme-1', 'TYT Kurumsal Deneme Sınavı #1 (ÖSYM Formatı)', 'TYT', 'GENEL', 165, 1, 1, 'Türkçe, Sosyal Bilimler, Temel Matematik ve Fen Bilimleri testlerinden oluşan 5 şıklı ve 4 yanlış 1 doğru kuralına sahip TYT denemesi.', 1, 4),
(2, 'ayt-kurumsal-deneme-1', 'AYT Alan Yeterlilik Denemesi #1 (SAY / EA / SÖZ)', 'AYT', 'GENEL', 180, 1, 1, 'Matematik, Fen Bilimleri, Türk Dili ve Edebiyatı-Sosyal 1 ve Sosyal Bilimler 2 bölümlerini içeren AYT deneme sınavı.', 1, 4);

-- TYT Örnek Soruları (4 Resmi Bölüm: turkce, sosyal, matematik, fen)
INSERT IGNORE INTO `exam_questions` (`id`, `exam_id`, `section_code`, `question_no`, `topic`, `question_text`, `opt_a`, `opt_b`, `opt_c`, `opt_d`, `opt_e`, `correct_option`, `explanation`) VALUES
(1, 1, 'turkce', 1, 'Sözcükte Anlam', 'Aşağıdaki cümlelerin hangisinde "tutmak" sözcüğü "bir yeri kaplamak, yer etmek" anlamında kullanılmıştır?', 'Yeni alınan kitaplık odanın neredeyse yarısını tuttu.', 'Soğuk havada yürüyünce elleri buz tuttu.', 'Sözünü her zaman tutan güvenilir bir insandır.', 'Bu takım ligde üst sıralarda tutunmayı başardı.', 'Yağmur başlayınca şemsiyesini sıkıca tuttu.', 'A', '"Odanın yarısını tuttu" ifadesinde yer kaplamak anlamındadır.'),
(2, 1, 'turkce', 2, 'Paragraf / Ana Düşünce', 'Bilim tarihi, yalnızca büyük keşiflerin değil; yanlışlanan varsayımların da tarihidir. Çünkü her başarısız deney, araştırmacıya hangi yolun çıkmaz sokak olduğunu göstererek doğru yönteme biraz daha yaklaştırır. Bu parçadan aşağıdakilerin hangisine ulaşılabilir?', 'Bilimsel çalışmalar sadece kesin sonuçlara ulaştığında değerlidir.', 'Hatalı denemeler bilimsel ilerlemenin doğal ve yol gösterici bir parçasıdır.', 'Geçmişteki kuramlar günümüz bilimini olumsuz etkiler.', 'Bilim insanları deney yapmaktan çok kuramsal çalışmaya ağırlık verir.', 'Yanlışlanan her varsayım bilim tarihinden silinir.', 'B', 'Parça, başarısız deneylerin doğru yönteme yaklaştırdığını vurgulamaktadır.'),
(3, 1, 'sosyal', 3, 'Tarih / İnkılap', 'Türkiye Büyük Millet Meclisinin 23 Nisan 1920''de açılmasıyla aşağıdakilerden hangisi doğrudan gerçekleşmiştir?', 'Saltanatın kaldırılması', 'Ulusal egemenliğe dayalı yeni Türk devletinin temellerinin atılması', 'Lozan Barış Antlaşmasının imzalanması', 'Halifeliğin kaldırılması', 'Harf İnkılabının kabul edilmesi', 'B', 'TBMM''nin açılmasıyla egemenliğin millete ait olduğu ilan edilmiş ve yeni devletin temeli atılmıştır.'),
(4, 1, 'sosyal', 4, 'Coğrafya / İklim', 'Türkiye''de aynı anda farklı mevsim özelliklerinin yaşanabilmesinde aşağıdakilerden hangisi temel etkendir?', 'Ortalama yükseltinin batıdan doğuya artması ve yer şekillerinin çeşitliliği', 'Üç tarafının denizlerle çevrili olması', 'Başlangıç meridyeninin doğusunda yer alması', 'Yüz ölçümünün geniş olması', 'Akarsu rejiminin düzensiz olması', 'A', 'Kısa mesafede değişen yükselti ve yer şekilleri aynı anda farklı iklim/mevsim koşullarını oluşturur.'),
(5, 1, 'matematik', 5, 'Temel Kavramlar & Oran', 'Bir dersanedeki öğrencilerin %40''ı sayısal, %35''i eşit ağırlık ve geriye kalan 50 öğrenci ise dil grubundadır. Buna göre bu dersanede toplam kaç öğrenci vardır?', '150', '180', '200', '220', '250', 'C', 'Dil grubu oranı 100 - (40 + 35) = %25''tir. %25''i 50 ise tamamı 50 × 4 = 200 öğrencidir.'),
(6, 1, 'matematik', 6, 'Problemler / Hız', 'A kentinden B kentine saatte 80 km hızla giden bir araç, dönüşte hızını 100 km/saat''e çıkararak gidiş-dönüşü toplam 9 saatte tamamlıyor. A ile B kentleri arası kaç km''dir?', '320', '360', '400', '420', '450', 'C', 'x/80 + x/100 = 9 => (5x + 4x)/400 = 9 => 9x = 3600 => x = 400 km.'),
(7, 1, 'fen', 7, 'Fizik / Hareket', 'Doğrusal bir yolda durgun halden harekete geçen bir araç 4 m/s² sabit ivme ile 5 saniye hızlanıyor. Aracın bu süre sonunda aldığı yol kaç metredir?', '20 m', '40 m', '50 m', '80 m', '100 m', 'C', 'x = (1/2)·a·t² = (1/2)·4·5² = 2·25 = 50 m.'),
(8, 1, 'fen', 8, 'Kimya / Mol Kavramı', '0,5 mol CO₂ gazı için aşağıdakilerden hangisi doğrudur? (C: 12, O: 16 g/mol)', 'Kütlesi 44 gramdır.', 'Toplam 1,5 mol atom içerir.', 'Normal koşullarda 22,4 litre hacim kaplar.', '0,5 mol oksijen atomu içerir.', '12 gram karbon atomu içerir.', 'B', '1 mol CO₂''de 3 mol atom vardır; 0,5 mol CO₂ toplam 1,5 mol atom içerir.');

-- AYT Örnek Soruları (4 Resmi Bölüm: ayt_mat, ayt_fen, ayt_edeb_sos1, ayt_sos2)
INSERT IGNORE INTO `exam_questions` (`id`, `exam_id`, `section_code`, `question_no`, `topic`, `question_text`, `opt_a`, `opt_b`, `opt_c`, `opt_d`, `opt_e`, `correct_option`, `explanation`) VALUES
(9, 2, 'ayt_mat', 1, 'Türev', 'f(x) = x³ - 6x² + 9x + 4 fonksiyonunun yerel maksimum noktasının apsisi kaçtır?', '0', '1', '2', '3', '4', 'B', 'f''(x) = 3x² - 12x + 9 = 3(x-1)(x-3). x=1 noktasında türev +''dan -''ye geçer, yerel maksimum x=1''dir.'),
(10, 2, 'ayt_mat', 2, 'Logaritma', 'log₂(x - 3) + log₂(x + 1) = 5 denklemini sağlayan x gerçel sayısı kaçtır?', '5', '6', '7', '8', '9', 'C', '(x-3)(x+1) = 2⁵ = 32 => x² - 2x - 35 = 0 => (x-7)(x+5)=0. Tanım kümesi x>3 olduğundan x=7.'),
(11, 2, 'ayt_fen', 3, 'Fizik / Elektrik', 'Dirençleri 6 Ω ve 3 Ω olan iki direnç paralel bağlanarak 12 V gerilimli üretece bağlanıyor. Ana koldan geçen akım şiddeti kaç amperdir?', '2 A', '3 A', '4 A', '6 A', '9 A', 'D', 'Eşdeğer direnç R = (6·3)/(6+3) = 2 Ω. Ohm yasasından I = V/R = 12/2 = 6 A.'),
(12, 2, 'ayt_fen', 4, 'Biyoloji / Fotosentez', 'Kloroplastın stroma sıvısında gerçekleşen ışıktan bağımsız tepkimelerde (Calvin döngüsü) aşağıdakilerden hangisi doğrudan tüketilir?', 'Su (H₂O)', 'Oksijen (O₂)', 'ATP ve NADPH', 'Klorofil', 'Glikoz', 'C', 'Işığa bağımlı evrede üretilen ATP ve NADPH, Calvin döngüsünde karbondioksit indirgenmesinde kullanılır.'),
(13, 2, 'ayt_edeb_sos1', 5, 'Türk Edebiyatı / Divan', 'Aşağıdaki nazım biçimlerinden hangisi beyitlerle kurulur ve her beyti kendi içinde kafiyelidir (aa bb cc ...)?', 'Gazel', 'Kaside', 'Mesnevi', 'Rubai', 'Şarkı', 'C', 'Mesnevi, her beyti kendi arasında (aa, bb, cc...) kafiyelenen ve uzun anlatılara uygun Divan nazım biçimidir.'),
(14, 2, 'ayt_edeb_sos1', 6, 'Tarih / Osmanlı', 'Osmanlı Devleti''nde toprakların mülkiyetinin devlete, kullanım hakkının köylüye ait olduğu ve karşılığında asker yetiştirilen sistem aşağıdakilerden hangisidir?', 'İltizam Sistemi', 'Tımar Sistemi', 'Gedik Sistemi', 'Millet Sistemi', 'Devşirme Sistemi', 'B', 'Tımar (Dirlik) sisteminde devlet arazisi vergi gelirleri karşılığında görevlilere verilir ve cebelü asker yetiştirilirdi.'),
(15, 2, 'ayt_sos2', 7, 'Felsefe / Bilgi Felsefesi', 'Doğru bilginin ancak akıl yürütme ve doğuştan gelen ilkelerle elde edilebileceğini savunan felsefi akım hangisidir?', 'Empirizm', 'Rasyonalizm', 'Pragmatizm', 'Pozitivizm', 'Septisizm', 'B', 'Rasyonalizm (Akılcılık), bilginin kaynağının akıl olduğunu savunur (Descartes, Platon).'),
(16, 2, 'ayt_sos2', 8, 'Coğrafya / Ekonomi', 'Aşağıdaki enerji kaynaklarından hangisi yenilenebilir enerji kaynakları arasında yer alır?', 'Linyit', 'Doğal gaz', 'Jeotermal enerji', 'Taş kömürü', 'Petrol', 'C', 'Jeotermal enerji yer kabuğundaki doğal ısıdan elde edilen yenilenebilir bir enerji kaynağıdır.');

-- Örnek Tamamlanmış Öğrenci Deneme Karnesi
INSERT IGNORE INTO `exam_attempts` (`id`, `exam_id`, `student_id`, `user_id`, `participant_name`, `started_at`, `finished_at`, `status`, `correct_count`, `wrong_count`, `blank_count`, `total_net`, `estimated_score`, `section_summary_json`) VALUES
(1, 1, 1, 1, 'Emre Şahin', '2026-12-18 10:00:00', '2026-12-18 10:18:00', 'completed', 7, 1, 0, 6.75, 437.50, '{"turkce":{"correct":2,"wrong":0,"blank":0,"net":2},"sosyal":{"correct":1,"wrong":1,"blank":0,"net":0.75},"matematik":{"correct":2,"wrong":0,"blank":0,"net":2},"fen":{"correct":2,"wrong":0,"blank":0,"net":2}}'),
(2, 2, 3, 1, 'Kerem Aydın', '2026-12-19 14:00:00', '2026-12-19 14:22:00', 'completed', 6, 1, 1, 5.75, 387.50, '{"ayt_mat":{"correct":2,"wrong":0,"blank":0,"net":2},"ayt_fen":{"correct":1,"wrong":1,"blank":0,"net":0.75},"ayt_edeb_sos1":{"correct":2,"wrong":0,"blank":0,"net":2},"ayt_sos2":{"correct":1,"wrong":0,"blank":1,"net":1}}');
