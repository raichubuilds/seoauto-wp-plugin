# AutoSEO WordPress Plugin – Copilot Context

Bu repo, AutoSEO SaaS ürünü için geliştirilen WordPress eklentisidir.

## Proje Amacı

- WordPress sitelerinden AutoSEO SaaS API’sine güvenli bağlantı kurmak.
- Kullanıcının WordPress panelinden API ayarlarını yönetebilmesini sağlamak.
- İlk sürümde mümkün olduğunca sade, stabil ve bakımı kolay ilerlemek (MVP).

## Teknik Kararlar (Şimdilik)

- Dil: PHP (WordPress plugin standardı)
- Mimari: Basit sınıf tabanlı yapı (`includes/`, `admin/`)
- Ayar yönetimi: `options` API
- Güvenlik: nonce + capability check + sanitize/escape
- Namespace kullanımı: Şimdilik yok (MVP sadeliği)

## Kodlama Kuralları

- WordPress coding style ve mevcut repo stilini koru.
- Gereksiz soyutlama veya kompleks mimari ekleme.
- Public API’leri sebepsiz kırma.
- Metinleri i18n için `__()` / `esc_html__()` ile yaz.

## İlk Öncelikler

1. Eklenti aktivasyonunda temel ayarların hazır olması
2. Admin’de SaaS API URL + API Key alanlarının yönetimi
3. Sağlıklı HTTP istek altyapısı için temel sınıf (sonraki adım)
4. Basit loglama/diagnostic yaklaşımı (sonraki adım)

## Sonraki Iterasyon Fikirleri

- `wp_remote_post/get` ile API client sınıfı
- İçerik analizi tetikleme butonu
- Cron ile arka plan senkronizasyonu
- Site health entegrasyonu

## Agent Notu

Bu dosya, ajanın proje bağlamını hızlı hatırlaması içindir. Kullanıcı özel talimatı varsa her zaman onu önceliklendir.

## Çalışma Dizini Notu (Güncel)

- Bu workspace artık sadece plugin repo değil, tam WordPress kök dizinidir.
- WordPress root: `c:/xampp/htdocs/autoseo-wp-plugin`
- Plugin geliştirme dizini: `wp-content/plugins/autoseo-wp-plugin`
- Eklentiyle ilgili kod değişikliklerinde öncelik plugin klasöründedir; WordPress core dosyalarına gereksiz müdahale edilmez.

## Git Durumu Notu

- Klasörde `.git` yoksa git komutları hata verebilir.
- Gerekirse kullanıcı isteğiyle bu kökte `git init` yapılıp takip başlatılır.
