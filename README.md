# Dersane CRM (TR / EN)

Framework kullanmadan **PHP 8**, **MySQL (PDO)**, **TypeScript / Vanilla JS** ve **Vanilla CSS3** ile geliştirilmiş, **Türkçe / İngilizce** çift dilli, **PWA destekli** ve **modüler** dersane yönetim sistemi.

## Öne Çıkan Özellikler

- **Çift Dil Desteği (TR / EN):** Arayüz, modül adları ve bildirimler arasında anlık dil geçişi.
- **Modüler Mimari & Modül Yöneticisi:** Süper yönetici panelinden tüm modülleri dinamik olarak açıp kapatabilme.
- **Öğrenci Portalı:** Öğrencilerin ders notlarını, çalışma önerilerini, ders programlarını, rehberlik randevularını ve deneme karnelerini takip edebildiği özel portal.
- **Online TYT / AYT Deneme Sınavı:** PDF/görsel soru kitapçığı + yan ekranda klasik optik cevap formu, otomatik sayaç, 4 yanlış 1 doğru (ÖSYM) net/puan hesaplama, karne oluşturma ve basılı deneme sonucu girişi.
- **Kanban Panoları:** Sürükle-bırak destekli aday, görev ve kayıt hunisi yönetimi.
- **Öğrenci, Veli & Ders Yönetimi:** Öğrenci profilleri, veli iletişim bilgileri, YKS/LGS/KPSS grup ve derslik planlama.
- **Rehberlik & Mesajlaşma:** Online rehberlik randevu sistemi, canlı görüşme/sohbet odası ve kurum içi mesajlaşma.
- **Finans & Taksit Takibi:** Kayıt ücretleri, taksit planları ve tahsilat durumu takibi.
- **Rol & Yetki Matrisi (RBAC):** Özel roller tanımlama ve modül bazlı görüntüleme/ekleme/düzenleme/silme yetkileri.
- **Tema, SEO & Vitrin:** Kurumsal renk paleti, karanlık mod, logo/favicon yönetimi, SEO ayarları ve herkese açık vitrin sayfaları.
- **PWA Desteği:** Mobil uygulama görünümü, alt gezinme çubuğu ve Service Worker önbellekleme.

## Teknoloji Yığını

- **Backend:** PHP 8+ (Framework-free MVC, PDO)
- **Veritabanı:** MySQL / MariaDB
- **Frontend:** TypeScript (`src/ts` → `assets/js`), Vanilla CSS3

## Kurulum

1. Projeyi web sunucusu kök dizinine (örn. `xampp/htdocs/dcrm`) kopyalayın.
2. MySQL üzerinde `dcrm_db` veritabanını oluşturun ve `database/` klasöründeki SQL dosyalarını sırayla içe aktarın:
   - `database/schema.sql`
   - `database/exams_migration.sql`
   - `database/portal_messages_guidance_migration.sql`
   - `database/seed.sql` *(opsiyonel demo verileri)*
3. Veritabanı bağlantı bilgilerini `app/Config/config.php` dosyasından düzenleyin.
4. TypeScript dosyalarında değişiklik yaparsanız derlemek için:
   ```bash
   npm install
   npm run build:ts
   ```
