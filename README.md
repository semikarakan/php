# Teknik Servis İş Takip Sistemi

Bilgisayar ve elektronik tamir atölyesinde teslim alınan cihazların arıza tespiti, fiyat teklifi, müşteri onayı, öncelik durumu ve onarım sürecini takip etmek için geliştirilmiş PHP web uygulamasıdır.

## Çalışan Özellikler
- Kullanıcı girişi ve oturum yönetimi (PHP session, `password_hash` ve `password_verify`).
- Servis kaydı ekleme, listeleme, detay görüntüleme, güncelleme ve silme (CRUD).
- Her kayıt için benzersiz kimlik (`uniqid`) kullanımı.
- Detay sayfasından hızlı durum/onay/not güncelleme ve servis fişi yazdırma.
- Kayıtların `veri/kayitlar.json` dosyasında kalıcı olarak saklanması ve bozuk JSON dosyasına karşı koruma.
- Sunucu tarafında zorunlu alan, telefon uzunluğu, sayısal/negatif ücret, tarih ve liste seçenekleri doğrulaması.
- Durum, cihaz türü, metin arama ve tarih/ücret sıralaması.
- Tema, filtre ve sıralama tercihlerinin `localStorage` üzerinde saklanıp yeniden açılışta uygulanması.

## Yerel Çalıştırma (XAMPP)
1. Proje klasörünü `C:\xampp\htdocs\servis-takip` dizinine kopyalayın.
2. XAMPP Control Panel üzerinden **Apache** servisini başlatın (varsayılan port: `80`).
3. Tarayıcıdan şu adresi açın:
   `http://localhost/servis-takip/giris.php`

## Veri Dosyalarının Konumu
- Servis kayıtları: `veri/kayitlar.json`
- Demo kullanıcı hesabı (hashlenmiş parola): `veri/kullanicilar.json` (ilk açılışta otomatik oluşur)
- Web erişim koruması: `veri/.htaccess` ile `veri/` klasörüne tarayıcıdan doğrudan erişim engellenmiştir.

## Demo Giriş Bilgisi
- **Kullanıcı adı:** `teknisyen`
- **Parola:** `servis123`

## localStorage Tercihleri
- `servis_tema`: Açık veya koyu tema tercihini saklar.
- `servis_durum_filtresi`: Seçilen son onarım durumu filtresini saklar.
- `servis_tur_filtresi`: Seçilen son cihaz türü filtresini saklar.
- `servis_siralama`: Tablo sıralama tercihini saklar.
- Parola, parola hashi ve oturum bilgisi `localStorage` içinde saklanmaz.

## Bilinen Eksikler ve Sınırlamalar
- Üyelik oluşturma ekranı bulunmamaktadır; sistem tek demo personel hesabı ile çalışır.
- Çoklu kullanıcı rol ve yetkilendirme sistemi yoktur.