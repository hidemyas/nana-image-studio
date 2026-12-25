# Sorun giderme
## AI ile Düzenle görünmüyor

Ortam kütüphanesinde liste yerine ızgarayı seçin. Sunucuda bulunan bir JPEG, PNG veya WebP açın. Kullanıcının yükleme ve düzenleme yetkilerini kontrol edin. Eski wp-nana veya wp-ai-img etkinse devre dışı bırakın.

## Üst veriler temizlenemedi

PHP GD etkin olmalıdır. Görseli 20 megapikselin altına indirin. AI girdisi hem temizlikten önce hem sonra en fazla 9 MB olabilir. Küçük bir JPEG ile tekrar deneyin. PHP ve WordPress yükleme sınırlarını da kontrol edin.

## Bağlantı başarılı ama üretim başarısız

Test yalnızca model erişimini denetler. [Anahtar kaynağını](gemini.md), seçilen modelin çıktı boyutunu ve sağlayıcı kotasını kontrol edin. Görsel dönmüyorsa daha kısa bir talimat ve 1K hedef deneyin.

## 429 veya bir dakika bekleyin

Kullanıcı başına kısa süreli sınır için istek göndermeden bir dakika bekleyin. Site sınırı uyarısında [günlük ve aylık sayaçları](privacy.md) inceleyin. Gemini kota uyarısında Google projenizin kotasını kontrol edin. Art arda denemeler site sınırını tüketebilir.

## Oturum sona erdi veya kaynak değişti

Kütüphaneyi yenileyin, güncel dosyayı açıp düzenlemeyi yeniden uygulayın. Kaydedilmemiş sonuçlar geri getirilemez.

## Destek isteyin

[GitHub’da sorun bildirin](https://github.com/hidemyas/nana-image-studio/issues/new) veya [WhatsApp üzerinden yazın](https://wa.me/905102207550?text=Merhaba%20Yusuf%2C%20Nana%20Image%20Studio%20hakk%C4%B1nda%20destek%20almak%20istiyorum.). WordPress, PHP ve Nana Image Studio sürümlerini, görsel biçimi ve boyutunu, izlediğiniz adımları ve hatayı paylaşın. API anahtarı, özel görsel veya oturum bilgisi göndermeyin.

---

[← Yetkiler, gizlilik ve sınırlar](privacy.md)　
