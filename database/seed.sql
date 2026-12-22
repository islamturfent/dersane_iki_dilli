USE `dcrm_db`;

-- Tüm Sistem Modülleri (11 Bağımsız Modül - Tamamı Süper Admin Tarafından Aktif/Pasif Edilebilir)
INSERT INTO `modules` (`slug`, `name`, `name_tr`, `name_en`, `description`, `description_tr`, `description_en`, `icon`, `category`, `is_active`, `is_core`, `sort_order`) VALUES
('dashboard', 'Genel Bakış Paneli', 'Genel Bakış Paneli', 'Dashboard Overview', 'Özet istatistikler, son kayıtlar, kartlar ve yaklaşan ödemeler', 'Özet istatistikler, son kayıtlar, kartlar ve yaklaşan ödemeler', 'Summary metrics, recent students, cards, and upcoming payments', 'home', 'crm', 1, 0, 1),
('kanban', 'Kanban Panoları (Trello)', 'Kanban Panoları (Trello)', 'Kanban Boards (Trello)', 'Sürükle-bırak aday takip, görev ve kayıt hunisi panoları', 'Sürükle-bırak aday takip, görev ve kayıt hunisi panoları', 'Drag-and-drop lead pipeline, tasks, and enrollment boards', 'columns', 'crm', 1, 0, 2),
('students', 'Öğrenci & Veli Yönetimi', 'Öğrenci & Veli Yönetimi', 'Students & Parents', 'Öğrenci profilleri, veli iletişimi, fotoğraf ve kayıt durumları', 'Öğrenci profilleri, veli iletişimi, fotoğraf ve kayıt durumları', 'Student profiles, parent contacts, photos, and enrollment status', 'users', 'crm', 1, 0, 3),
('courses', 'Ders & Sınıf Programları', 'Ders & Sınıf Programları', 'Courses & Classes', 'YKS, LGS, KPSS kurs grupları, öğretmen ve derslik planlama', 'YKS, LGS, KPSS kurs grupları, öğretmen ve derslik planlama', 'Course groups, teacher assignment, schedules, and classrooms', 'book', 'crm', 1, 0, 4),
('finance', 'Ödeme & Taksit Takibi', 'Ödeme & Taksit Takibi', 'Payments & Finance', 'Kayıt ücretleri, taksit planları ve tahsilat durumu yönetimi', 'Kayıt ücretleri, taksit planları ve tahsilat durumu yönetimi', 'Tuition fees, installment plans, and payment tracking', 'wallet', 'crm', 1, 0, 5),
('roles', 'Rol & Yetki Yönetimi', 'Rol & Yetki Yönetimi', 'Roles & Permissions', 'Bağımsız rol oluşturma ve modül bazlı yetki matrisi modülü', 'Bağımsız rol oluşturma ve modül bazlı yetki matrisi modülü', 'Independent custom role builder and module permission matrix', 'shield', 'crm', 1, 0, 6),
('staff', 'Personel & Kullanıcılar', 'Personel & Kullanıcılar', 'Staff & Users', 'Müdür, sekreter, öğretmen ve diğer personellerin profil yönetimi', 'Müdür, sekreter, öğretmen ve diğer personellerin profil yönetimi', 'Manage principals, secretaries, teachers, and custom staff profiles', 'briefcase', 'crm', 1, 0, 7),
('reports', 'Raporlama & Analitik', 'Raporlama & Analitik', 'Reports & Analytics', 'Kayıt dönüşüm oranları, finansal özet ve pano istatistikleri', 'Kayıt dönüşüm oranları, finansal özet ve pano istatistikleri', 'Conversion funnels, financial summaries, and board analytics', 'chart', 'crm', 1, 0, 8),
('profile', 'Profil & Fotoğraf Yönetimi', 'Profil & Fotoğraf Yönetimi', 'User Profile & Photo', 'Kullanıcıların kendi kişisel bilgilerini, fotoğrafını ve şifresini yönetmesi', 'Kullanıcıların kendi kişisel bilgilerini, fotoğrafını ve şifresini yönetmesi', 'Self-service personal profile editor, photo upload, and password change', 'user', 'account', 1, 0, 9),
('theme', 'Tema & Renk Özelleştirme', 'Tema & Renk Özelleştirme', 'Theme & Color Studio', 'Kurumsal renk paleti, canlı önizleme ve karanlık mod yönetimi', 'Kurumsal renk paleti, canlı önizleme ve karanlık mod yönetimi', 'Brand color palette customizer, live preview, and dark mode toggle', 'palette', 'system', 1, 0, 10),
('seo', 'SEO & Vitrin Yönetimi', 'SEO & Vitrin Yönetimi', 'SEO & Public Showcase', 'Meta etiketleri, Open Graph, robots.txt, sitemap.xml ve vitrin ayarları', 'Meta etiketleri, Open Graph, robots.txt, sitemap.xml ve vitrin ayarları', 'Meta tags, Open Graph, robots.txt, sitemap.xml, and showcase pages', 'globe', 'system', 1, 0, 11);

-- Roller
INSERT INTO `roles` (`id`, `slug`, `name`, `description`, `color`, `is_system`, `is_super_admin`, `is_active`) VALUES
(1, 'super-admin', 'Süper Admin', 'Tüm modüller, renk temaları, SEO ve sistem ayarlarında tam yetki', '#6d28d9', 1, 1, 1),
(2, 'mudur', 'Müdür', 'Dersane yönetimi, personel, finans, öğrenciler, panolar ve raporlar', '#0284c7', 1, 0, 1),
(3, 'sekreter', 'Sekreter', 'Aday/öğrenci kayıt, veli iletişimi, kanban takibi ve tahsilat girişi', '#059669', 1, 0, 1),
(4, 'ogretmen', 'Öğretmen', 'Ders grupları, öğrenci takibi ve eğitim görev panoları', '#d97706', 1, 0, 1),
(5, 'rehberlik', 'Rehberlik Uzmanı', 'Özel oluşturulmuş rol örneği: öğrenci takip ve kanban danışmanlığı', '#e11d48', 0, 0, 1);

-- Rol Yetkileri
INSERT INTO `role_permissions` (`role_id`, `module_slug`, `can_view`, `can_create`, `can_edit`, `can_delete`) VALUES
-- Müdür
(2, 'dashboard', 1, 0, 0, 0),
(2, 'kanban', 1, 1, 1, 1),
(2, 'students', 1, 1, 1, 1),
(2, 'courses', 1, 1, 1, 1),
(2, 'finance', 1, 1, 1, 1),
(2, 'roles', 1, 1, 1, 0),
(2, 'staff', 1, 1, 1, 0),
(2, 'reports', 1, 0, 0, 0),
(2, 'profile', 1, 0, 1, 0),
(2, 'theme', 0, 0, 0, 0),
(2, 'seo', 1, 0, 1, 0),
-- Sekreter
(3, 'dashboard', 1, 0, 0, 0),
(3, 'kanban', 1, 1, 1, 0),
(3, 'students', 1, 1, 1, 0),
(3, 'courses', 1, 0, 0, 0),
(3, 'finance', 1, 1, 1, 0),
(3, 'roles', 0, 0, 0, 0),
(3, 'staff', 1, 0, 0, 0),
(3, 'reports', 1, 0, 0, 0),
(3, 'profile', 1, 0, 1, 0),
(3, 'theme', 0, 0, 0, 0),
(3, 'seo', 0, 0, 0, 0),
-- Öğretmen
(4, 'dashboard', 1, 0, 0, 0),
(4, 'kanban', 1, 1, 1, 0),
(4, 'students', 1, 0, 1, 0),
(4, 'courses', 1, 0, 1, 0),
(4, 'finance', 0, 0, 0, 0),
(4, 'roles', 0, 0, 0, 0),
(4, 'staff', 0, 0, 0, 0),
(4, 'reports', 1, 0, 0, 0),
(4, 'profile', 1, 0, 1, 0),
(4, 'theme', 0, 0, 0, 0),
(4, 'seo', 0, 0, 0, 0),
-- Rehberlik (Özel Rol)
(5, 'dashboard', 1, 0, 0, 0),
(5, 'kanban', 1, 1, 1, 0),
(5, 'students', 1, 1, 1, 0),
(5, 'courses', 1, 0, 0, 0),
(5, 'finance', 0, 0, 0, 0),
(5, 'roles', 0, 0, 0, 0),
(5, 'staff', 0, 0, 0, 0),
(5, 'reports', 1, 0, 0, 0),
(5, 'profile', 1, 0, 1, 0),
(5, 'theme', 0, 0, 0, 0),
(5, 'seo', 0, 0, 0, 0);

-- Kullanıcılar (Tüm demo hesap şifresi: 123456)
INSERT INTO `users` (`id`, `role_id`, `first_name`, `last_name`, `email`, `password_hash`, `phone`, `title`, `branch`, `birth_date`, `address`, `bio`, `emergency_contact`, `avatar_path`, `preferred_lang`, `notify_email`, `notify_board`, `is_active`) VALUES
(1, 1, 'Ahmet', 'Kaya', 'admin@dersanecrm.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0532 100 20 30', 'Kurucu & Süper Admin', 'Sistem Yönetimi', '1986-04-15', 'Kadıköy, İstanbul', 'Dersane CRM sistem yöneticisi ve eğitim teknolojileri sorumlusu.', 'Mehmet Kaya - 0532 999 00 11', '', 'tr', 1, 1, 1),
(2, 2, 'Selin', 'Demir', 'mudur@dersanecrm.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0533 210 30 40', 'Kurum Müdürü', 'Eğitim Yönetimi', '1984-09-22', 'Beşiktaş, İstanbul', '15 yıllık dersane ve sınav hazırlık kurumu yöneticisi.', 'Can Demir - 0533 888 12 12', '', 'tr', 1, 1, 1),
(3, 3, 'Elif', 'Yılmaz', 'sekreter@dersanecrm.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0535 320 40 50', 'Kayıt & Öğrenci İşleri Sekreteri', 'Halkla İlişkiler', '1995-03-11', 'Üsküdar, İstanbul', 'Veli görüşmeleri, öğrenci kayıt ve ödeme takibi sorumlusu.', 'Ayşe Yılmaz - 0535 777 22 33', '', 'tr', 1, 1, 1),
(4, 4, 'Murat', 'Öztürk', 'ogretmen@dersanecrm.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0536 430 50 60', 'Matematik Zümre Başkanı', 'Matematik / Geometri', '1989-11-08', 'Ataşehir, İstanbul', 'TYT-AYT Matematik ve Geometri uzmanı. Birebir soru çözüm koçu.', 'Zeynep Öztürk - 0536 666 44 55', '', 'tr', 1, 1, 1),
(5, 5, 'Zehra', 'Arslan', 'rehberlik@dersanecrm.com', '$2y$10$o5IiAeqfYJVKTshFziv/QuG8iPaAIft8weqEDbdG34Mx70Gm4YlUi', '0537 540 60 70', 'Psikolojik Danışman & Rehber', 'Rehberlik & Koçluk', '1993-06-19', 'Maltepe, İstanbul', 'Sınav kaygısı yönetimi, haftalık ders çalışma programı ve deneme analizi.', 'Ali Arslan - 0537 555 66 77', '', 'tr', 1, 1, 1);

-- Öğrenciler
INSERT INTO `students` (`id`, `slug`, `first_name`, `last_name`, `email`, `phone`, `birth_date`, `grade_level`, `exam_target`, `parent_name`, `parent_phone`, `parent_relation`, `address`, `notes`, `status`, `assigned_staff_id`, `is_active`) VALUES
(1, 'emre-sahin', 'Emre', 'Şahin', 'emre.sahin@ornek.com', '0541 111 22 33', '2008-05-12', '12. Sınıf', 'YKS (Sayısal)', 'Hakan Şahin', '0532 444 55 66', 'Baba', 'Kadıköy / İstanbul', 'TYT netleri 85 civarında, hedef İTÜ Bilgisayar Mühendisliği.', 'kayitli', 3, 1),
(2, 'zeynep-celik', 'Zeynep', 'Çelik', 'zeynep.celik@ornek.com', '0542 222 33 44', '2012-02-18', '8. Sınıf', 'LGS', 'Fatma Çelik', '0533 555 66 77', 'Anne', 'Üsküdar / İstanbul', 'Deneme dersine katıldı, velisi kayıt şartlarını görüşmek istiyor.', 'deneme', 3, 1),
(3, 'kerem-aydin', 'Kerem', 'Aydın', 'kerem.aydin@ornek.com', '0543 333 44 55', '2007-10-03', 'Mezun', 'YKS (Eşit Ağırlık)', 'Mustafa Aydın', '0534 666 77 88', 'Baba', 'Ataşehir / İstanbul', 'Geçen yıl 28 bin sıralama yaptı, bu yıl hukuk hedefliyor.', 'kayitli', 4, 1),
(4, 'defne-koc', 'Defne', 'Koç', 'defne.koc@ornek.com', '0544 444 55 66', '2009-07-24', '11. Sınıf', 'YKS (Sayısal)', 'Sema Koç', '0535 777 88 99', 'Anne', 'Maltepe / İstanbul', 'Web formundan ön kayıt bıraktı, geri dönüş bekliyor.', 'aday', 3, 1),
(5, 'burak-yildiz', 'Burak', 'Yıldız', 'burak.yildiz@ornek.com', '0545 555 66 77', '2008-01-14', '12. Sınıf', 'YKS (Dil - YDT)', 'Kemal Yıldız', '0536 888 99 00', 'Baba', 'Beşiktaş / İstanbul', 'İngilizce seviyesi B2, hafta sonu grubuna kayıt düşünüyor.', 'gorusmede', 5, 1),
(6, 'elif-nur-aksoy', 'Elif Nur', 'Aksoy', 'elifnur.aksoy@ornek.com', '0546 666 77 88', '2012-08-30', '8. Sınıf', 'LGS', 'Sevgi Aksoy', '0537 999 00 11', 'Anne', 'Kartal / İstanbul', 'Matematik ağırlıklı etüt desteği talep ediyor.', 'kayitli', 4, 1);

-- Dersler / Kurs Grupları
INSERT INTO `courses` (`id`, `slug`, `title`, `exam_type`, `teacher_id`, `schedule_text`, `room`, `capacity`, `tuition_fee`, `description`, `is_active`) VALUES
(1, 'yks-sayisal-vip', 'YKS Sayısal VIP Grubu', 'YKS', 4, 'Salı - Perşembe - Cumartesi 09:00-14:00', 'A-101', 14, 48000.00, 'TYT + AYT Sayısal yoğun konu anlatımı, haftalık kurumsal deneme ve birebir koçluk.', 1),
(2, 'lgs-yogun-hazirlik', 'LGS Yoğun Hazırlık Grubu', 'LGS', 4, 'Cumartesi - Pazar 10:00-15:00', 'B-202', 16, 36000.00, 'Yeni nesil soru çözüm teknikleri, paragraf ve matematik odak kampı.', 1),
(3, 'tyt-hizlandirma-kampi', 'TYT Hızlandırma & Deneme Kampı', 'YKS', 4, 'Pazartesi - Çarşamba 16:30-19:30', 'A-104', 20, 24000.00, 'Hızlı tekrar, branş denemeleri ve zaman yönetimi atölyesi.', 1),
(4, 'yks-ea-derece-grubu', 'YKS Eşit Ağırlık Derece Grubu', 'YKS', 5, 'Çarşamba - Cuma - Pazar 13:00-17:30', 'C-301', 15, 44000.00, 'Matematik + Edebiyat-Sosyal odaklı, rehberlik destekli derece sınıfı.', 1);

-- Öğrenci Ders Kayıtları
INSERT INTO `enrollments` (`student_id`, `course_id`, `status`) VALUES
(1, 1, 'aktif'),
(3, 4, 'aktif'),
(6, 2, 'aktif');

-- Ödemeler / Taksitler
INSERT INTO `payments` (`student_id`, `title`, `amount`, `due_date`, `paid_at`, `is_paid`, `payment_method`, `notes`, `created_by`) VALUES
(1, 'YKS Sayısal - 1. Taksit (Peşinat)', 12000.00, '2026-11-15', '2026-11-14 11:20:00', 1, 'Havale / EFT', 'Dekont alındı', 3),
(1, 'YKS Sayısal - 2. Taksit', 9000.00, '2026-12-20', NULL, 0, 'Kredi Kartı', 'Veli hatırlatma bekleniyor', 3),
(3, 'YKS EA Derece - 1. Taksit', 11000.00, '2026-11-10', '2026-11-10 15:45:00', 1, 'Kredi Kartı', 'Tek çekim ödendi', 3),
(3, 'YKS EA Derece - 2. Taksit', 11000.00, '2026-12-25', NULL, 0, 'Kredi Kartı', '', 3),
(6, 'LGS Hazırlık - Peşinat', 9000.00, '2026-12-01', '2026-12-01 10:15:00', 1, 'Nakit', 'Makbuz #1042 kesildi', 3),
(6, 'LGS Hazırlık - 2. Taksit', 9000.00, '2027-01-05', NULL, 0, 'Havale / EFT', '', 3);

-- Trello-Benzeri Kanban Panoları
INSERT INTO `kanban_boards` (`id`, `slug`, `title`, `description`, `bg_color`, `is_active`, `created_by`) VALUES
(1, 'kayit-hunisi', 'Öğrenci Kayıt Hunisi (CRM)', 'Aday öğrencilerden kesin kayda kadar tüm veli görüşme ve kayıt süreci', '#0079bf', 1, 1),
(2, 'egitim-operasyon', 'Eğitim & Öğretmen Görevleri', 'Deneme sınavları, zümre toplantıları, etüt planları ve rehberlik görevleri', '#0f766e', 1, 2);

-- Kanban Listeleri (Sütunlar)
INSERT INTO `kanban_lists` (`id`, `board_id`, `title`, `color`, `position`) VALUES
(1, 1, 'Yeni Adaylar', '#3b82f6', 1),
(2, 1, 'Telefon & Ön Görüşme', '#f59e0b', 2),
(3, 1, 'Deneme Dersi', '#8b5cf6', 3),
(4, 1, 'Kayıt & Sözleşme', '#ec4899', 4),
(5, 1, 'Kesin Kayıt Tamamlandı', '#10b981', 5),
(6, 2, 'Yapılacaklar', '#64748b', 1),
(7, 2, 'Devam Ediyor', '#0284c7', 2),
(8, 2, 'Müdür Onayında', '#f59e0b', 3),
(9, 2, 'Tamamlandı', '#10b981', 4);

-- Kanban Kartları
INSERT INTO `kanban_cards` (`id`, `list_id`, `board_id`, `title`, `description`, `label_text`, `label_color`, `cover_color`, `priority`, `due_date`, `student_id`, `assigned_to`, `position`, `is_completed`, `created_by`) VALUES
(1, 1, 1, 'Defne Koç - 11. Sınıf YKS Ön Başvuru', 'Web sitesinden bilgi talep etti. Annesi Sema Hanım akşam 18:00 sonrası aranmak istiyor.', 'Sıcak Aday', '#ef4444', '#fee2e2', 'yuksek', '2026-12-20', 4, 3, 1, 0, 3),
(2, 2, 1, 'Burak Yıldız - YDT Hafta Sonu Görüşmesi', 'İngilizce seviye tespit sınavı randevusu verildi. Rehberlik görüşmesi planlanacak.', 'Veli Görüşmesi', '#f59e0b', '#fef3c7', 'normal', '2026-12-22', 5, 5, 1, 0, 3),
(3, 3, 1, 'Zeynep Çelik - LGS Matematik Deneme Dersi', 'Cumartesi 11:00 LGS grubunda misafir öğrenci olarak derse katılacak.', 'LGS 2027', '#8b5cf6', '#ede9fe', 'yuksek', '2026-12-21', 2, 4, 1, 0, 2),
(4, 4, 1, 'Emre Şahin - 2. Taksit & Ders Programı Onayı', 'Taksit ödeme planı güncellenecek ve birebir etüt saatleri tanımlanacak.', 'Finans', '#ec4899', '#fce7f3', 'normal', '2026-12-23', 1, 3, 1, 0, 3),
(5, 5, 1, 'Elif Nur Aksoy - LGS Kesin Kayıt', 'Kayıt sözleşmesi imzalandı, peşinat tahsil edildi, kitap seti teslim edildi.', 'Kayıtlı', '#10b981', '#d1fae5', 'dusuk', '2026-12-15', 6, 3, 1, 1, 3),
(6, 5, 1, 'Kerem Aydın - YKS EA Derece Sınıfı', 'Rehberlik başlangıç görüşmesi tamamlandı, haftalık takip çizelgesi oluşturuldu.', 'Kayıtlı', '#10b981', '#d1fae5', 'normal', '2026-12-12', 3, 5, 2, 1, 2),
(7, 6, 2, 'Aralık Ayı Türkiye Geneli TYT Denemesi', 'Optik formların basımı ve gözetmen öğretmen listesinin hazırlanması gerekiyor.', 'Sınav', '#ef4444', '#fee2e2', 'acil', '2026-12-24', NULL, 2, 1, 0, 2),
(8, 7, 2, '12. Sınıf Veli Bilgilendirme Toplantısı', 'Deneme analiz karnelerinin velilere sunulması için sunum hazırlanıyor.', 'Toplantı', '#0284c7', '#e0f2fe', 'yuksek', '2026-12-26', NULL, 5, 1, 0, 2),
(9, 8, 2, 'Yarıyıl Hızlandırma Kampı Müfredatı', 'Matematik ve Fizik zümresi kamp kitapçık listesini müdür onayına sundu.', 'Müfredat', '#f59e0b', '#fef3c7', 'normal', '2026-12-28', NULL, 4, 1, 0, 4),
(10, 9, 2, 'Sınıf Akıllı Tahta Bakımları', 'Tüm sınıflardaki akıllı tahtaların yazılım güncellemeleri tamamlandı.', 'Altyapı', '#10b981', '#d1fae5', 'dusuk', '2026-12-10', NULL, 1, 1, 1, 1);

-- Kanban Kart Alt Görevleri
INSERT INTO `kanban_checklists` (`card_id`, `title`, `is_done`, `position`) VALUES
(1, 'Veli Sema Hanım ile telefon görüşmesi yap', 0, 1),
(1, 'YKS Sayısal broşürünü WhatsApp üzerinden gönder', 1, 2),
(1, 'Kurum ziyareti için randevu oluştur', 0, 3),
(3, 'LGS deneme sınavı kitapçığını hazırla', 1, 1),
(3, 'Murat Hoca ile sınıf bilgisini teyit et', 1, 2),
(3, 'Ders sonrası veli geri bildirim araması yap', 0, 3),
(7, 'Optik formları matbaadan teslim al', 1, 1),
(7, 'Sınıf oturma planlarını ilan et', 0, 2);

-- Kanban Kart Yorumları
INSERT INTO `kanban_comments` (`card_id`, `user_id`, `body`) VALUES
(1, 3, 'Web formu bugün 14:20''de geldi. Akşam 18:15 için arama notu aldım.'),
(3, 4, 'Zeynep''in önceki deneme sonuçları oldukça iyi, B-202 grubuna çok rahat uyum sağlar.'),
(3, 2, 'Harika, ders sonrasında veliyi odama kahveye davet edelim.');

-- Sistem, Tema Renkleri, Dil ve Genel SEO Ayarları
INSERT INTO `settings` (`setting_key`, `setting_value`, `setting_group`) VALUES
('site_name', 'AkademiPlus Dersane CRM', 'general'),
('site_tagline', 'Modern, Modüler & Trello Tabanlı Dersane Yönetim Sistemi', 'general'),
('site_logo', '', 'general'),
('site_favicon', '', 'general'),
('default_lang', 'tr', 'general'),
('theme_primary', '#0079bf', 'theme'),
('theme_accent', '#026aa7', 'theme'),
('theme_navbar', '#0f172a', 'theme'),
('theme_bg', '#f1f5f9', 'theme'),
('theme_surface', '#ffffff', 'theme'),
('theme_text', '#0f172a', 'theme'),
('theme_board_bg', '#0079bf', 'theme'),
('theme_dark_mode', '0', 'theme'),
('seo_site_title', 'AkademiPlus Dersane CRM | Öğrenci, Kayıt ve Eğitim Yönetim Platformu', 'seo'),
('seo_meta_description', 'Dersaneler ve eğitim kurumları için Trello benzeri kanban panosu, rol yönetimi, öğrenci-veli takibi ve finans modülleri sunan SEO uyumlu modern CRM.', 'seo'),
('seo_meta_keywords', 'dersane crm, öğrenci takip sistemi, eğitim crm, kanban dersane yönetimi, kurs yönetim yazılımı', 'seo'),
('seo_allow_indexing', '1', 'seo'),
('seo_og_image', '', 'seo'),
('seo_org_phone', '+90 216 555 01 99', 'seo'),
('seo_org_address', 'Kadıköy, İstanbul, Türkiye', 'seo');

-- Sayfa Bazlı SEO Kayıtları
INSERT INTO `seo_pages` (`route_path`, `title`, `meta_description`, `meta_keywords`, `og_title`, `og_description`, `is_indexable`) VALUES
('/', 'AkademiPlus Dersane CRM — Modern Eğitim & Kayıt Yönetimi', 'YKS, LGS ve KPSS kursları için sürükle-bırak kanban panosu, dinamik roller ve tam profil yönetimli Dersane CRM.', 'dersane crm, kurs takip, öğrenci yönetimi, yks lgs crm', 'AkademiPlus Dersane CRM', 'Eğitim kurumları için modern, hızlı ve modüler CRM çözümü.', 1),
('/programlar', 'Eğitim Programları ve Kurs Grupları | AkademiPlus', 'YKS Sayısal, Eşit Ağırlık, LGS yoğun hazırlık ve TYT hızlandırma gruplarımızı inceleyin.', 'yks kursu, lgs hazırlık, tyt kampı, dersane programları', 'Eğitim Programlarımız', 'Başarıya götüren VIP ve derece sınıflarımızı keşfedin.', 1),
('/giris', 'Personel Girişi | AkademiPlus Dersane CRM', 'Müdür, sekreter, öğretmen ve yöneticiler için güvenli CRM giriş ekranı.', 'dersane crm giriş, öğretmen paneli, sekreter paneli', 'AkademiPlus CRM Giriş', 'Kurum hesabınızla güvenle giriş yapın.', 0);
