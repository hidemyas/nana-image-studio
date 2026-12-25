# Yetkiler, gizlilik ve sınırlar
## Kim düzenleme yapabilir?

Varsayılan olarak yalnızca yöneticiler AI isteği gönderebilir. **Ayarlar → Nana Image Studio → AI erişimi** bölümünde yalnızca ihtiyaç duyan rolleri seçip kaydedin. Kullanıcı ayrıca dosya yükleyebilmeli ve ilgili ortam kaydını düzenleyebilmelidir. Yerel kırpma için AI izni gerekmez.

![Rol izinleri, üst veri temizliği ve istek sınırları](../images/screenshot-7.png)

## Google’a ne gönderilir?

- **Kırpma, stüdyoyu açma ve kayıt** işlemleri Google’a bağlanmaz.
- **Bağlantıyı test et** seçili modeli ve API anahtarını Google’a iletir.
- **Görsel üret** anahtarı, modeli, görsel kopyasını, talimatları, varsa seçili bölgeyi ve çıktı tercihlerini Gemini’ye gönderir.

Üst veri temizliği varsayılan olarak açıktır. GD ile gönderilecek kopyayı yeniden kodlar. Kapatırsanız konum bilgisi gibi veriler dosyada kalabilir. Görselin içinde görünen yüzler veya adresler bu işlemle gizlenmez. Yalnızca paylaşma izniniz olan dosyaları kullanın. [Gemini koşullarını](https://ai.google.dev/gemini-api/terms) ve [Google gizlilik politikasını](https://policies.google.com/privacy) inceleyin.

## Kullanımı sınırlayın

**Site istek sınırları** bölümünde örneğin günlük 10 ve aylık 100 seçin. Önce hangi sınır dolarsa üretim durur. Dönemler sitenin saat dilimine göre yenilenir. Sıfır, ilgili sınırı kapatır. Sağlayıcı hataları da denemeye dahildir. Bağlantı testi ve kırpma sayılmaz.

**Tahmini USD / görsel** alanı girdiğiniz birim fiyatı kullanır. Sıfır tahmini gizler. Gerçek ücret için sağlayıcı panelini kontrol edin ve proje kotası da belirleyin.

## Kaldırma

Eklentiyi silmek bu siteye ait ayarları, şifreli anahtarı ve sayaçları kaldırır. Kaydedilen dosyalar ve orijinal kayıt referansları kalır. Geçici oturum kayıtları kendiliğinden sona erer.

---

[← Karşılaştırma ve kayıt](save.md)　[Sorun giderme →](help.md)
