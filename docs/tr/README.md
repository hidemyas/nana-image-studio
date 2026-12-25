# Hızlı başlangıç
Nana Image Studio 1.3.1, WordPress ortam kütüphanesine bir görsel stüdyosu ekler. İlk denemede bir ürün fotoğrafını kare kırpıp kopya olarak kaydedin. Bu işlem için Google hesabına veya API anahtarına ihtiyacınız yok.

## Kurulum

1. WordPress **6.5 veya üzeri** ve PHP **8.0 veya üzeri** kullandığınızı kontrol edin. Önce sitenizi yedekleyin.
2. [Nana-Image-Studio-1.3.1.zip dosyasını indirin](https://github.com/hidemyas/nana-image-studio/releases/download/v1.3.1/Nana-Image-Studio-1.3.1.zip). GitHub’ın otomatik oluşturduğu kaynak arşivi yerine sürüme eklenen bu kurulum paketini seçin.
3. Yönetim panelinde **Eklentiler → Yeni Eklenti Ekle → Eklenti Yükle** yolunu izleyin. ZIP dosyasını açmadan seçin, **Şimdi kur** ve **Etkinleştir** düğmelerine basın.
4. **Ayarlar → Nana Image Studio** görünüyorsa kurulum tamamdır. Yalnızca kırpma yapacaksanız Gemini bağlantısını boş bırakın.

## İlk görseliniz

1. **Ortam → Kütüphane** bölümünde ızgara görünümüne geçin. Yerel bir JPEG, PNG veya WebP yükleyin.
2. Yüklemeden sonra stüdyoyu açın. **Olduğu gibi kullan** seçeneği dosyayı değiştirmeden bırakır. Mevcut bir fotoğraf için ek ayrıntılarında **AI ile Düzenle** seçeneğini kullanın.
3. **Kırp → 1:1** ile ürünü ortalayın. **Kırpmayı uygula** ve **Yeni görsel olarak kaydet** adımlarını izleyin.
4. Kütüphaneye dönün. Orijinal dosyanın yanında ayrı bir kare kopya görmelisiniz.

![Yükleme sonrası stüdyo seçimi](../images/screenshot-1.png)

> Arayüz, WordPress kullanıcı dilini izler. Kaydettiğiniz talimatlar dil değiştirildiğinde çevrilmez. Ekran görüntüleri İngilizce arayüzü gösterir.

## Eski sürümden geçiş

WP Nana 1.3.0 (wp-nana) veya wp-ai-img kullanıyorsanız önce sitenizi yedekleyin. Eski eklentiyi devre dışı bırakın ve henüz silmeyin. Yeni klasör adı **nana-image-studio** olduğu için ZIP’i ayrı bir eklenti olarak kurup etkinleştirin.

Her sitede yönetici hesabıyla **Ayarlar → Nana Image Studio** sayfasını açın. 1.3.0 sürümündeki ayarlar, kayıtlı şifreli anahtar ve kullanım sayaçları yeni kayıtlara aktarılır. Modeli, promptları, izinleri ve sınırları kontrol edin. **Bağlantıyı test et** ile erişimi doğrulayın. Eski paketi ancak bu kontrollerden sonra kaldırın.

---

[Gemini bağlantısı →](gemini.md)
