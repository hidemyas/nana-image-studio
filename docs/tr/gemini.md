# Gemini bağlantısı
Sahne oluşturma, nesne ve arka plan kaldırma ile çözünürlük artırma Google Gemini kullanır. Bu araçlar ücretli olabilir. Yerel kırpma bu bağlantıyı kullanmaz.

## Anahtarı tanımlayın

1. [Google AI Studio](https://aistudio.google.com/api-keys) üzerinden projeniz için anahtar oluşturun. Seçtiğiniz modelin erişimini ve [ücretlerini](https://ai.google.dev/gemini-api/docs/pricing) kontrol edin.
2. **Ayarlar → Nana Image Studio → Gemini bağlantısı** bölümünde API anahtarını girin. **Görsel modeli** seçip **Ayarları kaydet** düğmesine basın.
3. **Bağlantıyı test et** ile seçili modele erişimi doğrulayın. Bu test bir fotoğraf göndermez ve üretim kotasının yeterli olduğunu garanti etmez.
4. Hassas bilgi içermeyen bir fotoğrafta tek bir deneme yapın. Üretimden önce [istek sınırlarını](privacy.md) belirleyin.

![Gemini modeli ve prompt ayarları](../images/screenshot-6.png)

## Hangi anahtar kullanılır?

Öncelik sırasıyla wp-config.php içindeki **WP_AI_IMG_API_KEY** sabiti, ayarlardaki şifreli anahtar ve uyumlu WordPress Google bağlayıcısıdır. Paneldeki anahtarı değiştirdiğiniz hâlde eski hesap kullanılıyorsa **Anahtar kaynağı** alanına bakın.

Panelde kayıt için PHP Sodium gerekir. WordPress güvenlik anahtarlarını veya salt değerlerini değiştirdiyseniz kayıtlı anahtarı tekrar girin. Anahtarı destek mesajlarına, ekran görüntülerine veya Git deposuna eklemeyin.

## Prompt havuzu

**Prompt ekle** ile “Katalog” adlı bir kayıt oluşturun. Aşağıdaki talimatı girin, **Varsayılan** seçeneğini işaretleyin ve kaydedin. Yeni yüklemede bu kayıt seçilir. Üretim yalnızca **Görsel üret** düğmesine bastığınızda başlar.

> Ürünü açık gri bir fonda göster. Işık sol üstten gelsin. Etiketi, logoyu ve ürünün oranlarını koru. Altına yumuşak bir gölge ekle.

---

[← Hızlı başlangıç](README.md)　[Yerel kırpma →](crop.md)
