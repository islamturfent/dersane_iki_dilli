# PWA Mobil Uygulama Menüsü — Korunan Referans Tasarım

> **ÖNEMLİ KURAL:** Bu projedeki PWA alt navigasyon barı (`#pwaBottomNav`) ve alttan kayan uygulama çekmecesi (`#pwaAppSheet`) kullanıcı tarafından onaylanmıştır. **Değiştirilmemeli**, bozulmamalı ve sonraki projeler için örnek şablon olarak kullanılmalıdır.

## Mimari Özeti

1. **Sabit Alt Uygulama Çubuğu (`#pwaBottomNav`)**
   - `html.pwa-standalone` (kurulu PWA) ve `@media (max-width: 960px)` ekranlarda otomatik görünür; kurulu PWA'da sol yan menü (`.sidebar`) ve **sol üstteki hamburger menü butonu (`#sidebarOpenBtn` / `.mobile-menu-btn`) sadece PWA modunda tamamen gizlenir/kaldırılır** (normal web tarayıcısında mobil hamburger menü korunur).
   - Güvenli alan desteği: `padding: 6px 6px calc(6px + env(safe-area-inset-bottom))` + `viewport-fit=cover`.
   - En fazla **4 ana modül sekmesi** (aktif ve yetkili modüllerden otomatik seçilir) + sağda **5. "Menü / Menu" (`#pwaMoreBtn`)** sekmesi.
   - Aktif sekmede yumuşak hap (pill) ikon vurgusu (`rgba(0, 121, 191, 0.14)` + `--color-primary`).

2. **Alttan Kayan Uygulama Çekmecesi (`#pwaAppSheet`)**
   - Üstte tutamaç çubuğu (`.pwa-sheet-handle`), kullanıcı bilgisi başlığı ve kapatma butonu.
   - **3 sütunlu uygulama simgesi ızgarası** (`.pwa-app-grid` / `.pwa-app-tile`) — tüm aktif ve yetkili modülleri yerel mobil uygulama başlatıcısı gibi listeler.
   - Alt kısımda **TR | EN** dil seçici ve **Çıkış Yap** butonu.
   - `Escape` tuşu, arka plana tıklama ve kapatma butonuyla yumuşak kayma animasyonuyla (`cubic-bezier(0.22, 1, 0.36, 1)`) kapanır.

3. **PWA Başlangıç & Süresiz Oturum Davranışı**
   - `manifest.webmanifest` içinde `display: "standalone"` ve `start_url: "/<base>/giris?source=pwa"`.
   - Kurulu PWA giriş ekranında vitrin üst/alt menülerini gizler (`.pwa-login-screen`).
   - Daha önce giriş yapan kullanıcılar `user_remember_tokens` + `DCRM_REMEMBER` (`HttpOnly`, 10 yıl yenilenen çerez) ile çıkış yapana kadar şifre sormadan doğrudan panele geçer.

## İlgili Kaynak Dosyalar
- HTML Şablonu: `app/Views/layouts/app.php` (`#pwaBottomNav`, `#pwaAppSheet`)
- CSS Stilleri: `assets/css/app.css` (`PWA Native Mobile-App Bottom Navigation & App Launcher Sheet` bölümü)
- TypeScript Kontrolcüsü: `src/ts/pwa.ts` (`initPwa`)
- Manifest & Service Worker: `app/Controllers/PublicController.php` (`manifest()`, `serviceWorker()`)
- Süresiz Kalıcı Oturum: `app/Core/Auth.php` (`issuePersistentToken()`, `restoreFromRememberCookie()`)
