# Sürüm geçmişi

## [1.0.23] - 2026-12-15

### Düzeltmeler
- Forum ana sayfasında ve Kategoriler sayfasında artık yalnızca en üst düzey kategoriler kart olarak gösterilir. Öne çıkarılan alt kategoriler de bu kurala uyar. Alt kategorilere menüdeki girintili bağlantılardan, üst kategori sayfasından ve mevcut adreslerinden erişilebilir. İzinler ve kategori başına konu ve yanıt sayıları korunur.

## [1.0.22] - 2026-12-15

### Değişenler
- Site genelinde çalışan Joomla Akıllı Arama için klavyeyle açılabilen kısa bir açıklama eklendi. Forum başlıklarının dizine eklenme ve görünürlük kuralları korundu.
- Mobil gezinme alanındaki boşluklar azaltıldı. Tek mesajlı konularda zaman çizelgesi gizlenirken varsa içindekiler listesi korundu.

### Düzeltmeler
- Konu ve yanıt düzenlemelerinde ilk açılan içerik ile kayıt sırasındaki içerik yazma kilidi altında karşılaştırılır. Çakışmada taslak geri yüklenir ve kullanıcı uyarılır. Özel düzenleme şablonlarında gizli sürüm alanı bulunmalıdır.

### Performans
- Ana sayfada kategori başına konu ve yayımlanmış yanıt sayıları ayrı hesaplanır. İlerleyen sayfalarda mesaj gövdeleri alınmadan önce sayfa sınırı indeksli yanıt kimliğiyle belirlenir.

### Eklenenler
- İki tarayıcı oturumu, çakışan yanıtlar, makale ve forum arama sonuçları, çözüm bağlantıları, tek mesajlı konu görünümü ve 1.0.21’den doğrudan yükseltme için testler eklendi.

## [1.0.21] - 2026-12-15

### Eklenenler
- Ziyaretçiler için kategori yetkilerini dikkate alan giriş kartı ve konu altı katılım daveti. Görünüm seçeneklerinden her davet ve kayıt bağlantısı ayrı ayrı yönetilebilir.
- Gerçek Joomla kurulumları için izin, tarayıcı, eş zamanlı işlem, SMTP, yedekten dönüş ve ölçek testleri. PHPStan ve Joomla kod standardı raporu.

### Değişenler
- Paket ve bileşen kaldırma işlemleri varsayılan olarak engellenir. Yalnızca yedek doğrulandıktan sonra kalıcı silmeye açıkça izin verilmelidir. Güncelleme için bu ayarı açmayın.
- Joomla’nın giriş ekranı kullanıcıyı konunun veya kategorinin bulunduğu sayfaya döndürür.

### Düzeltmeler
- Ekran okuyucuların konu içeriği için aynı adla iki bölge duyurmasına yol açan iç içe etiketler düzeltildi.
- Paket açıklamasındaki eski önizleme ibaresi kaldırıldı.

### Performans
- Geniş konu listelerinde yanıt sayısı ve son yanıt zamanı tek gruplama işlemiyle hesaplanıyor.

## [1.0.20] - 2026-12-15

### Eklenenler
- Tekrarlanabilir paket oluşturma aracı, PHP 8.3–8.5 için sürekli entegrasyon, dil ve izin testleri.

### Değişenler
- Tarayıcı başlıklarına kategori ve sayfa bilgisi eklendi. Yazma ve düzenleme ekranlarında arama motorlarından sayfayı dizine eklememeleri isteniyor.
- Galeri konum değişikliklerini ekran okuyucuya bildiriyor ve değiştirici tuşlarla kullanılan ok kısayollarını tarayıcıya bırakıyor.

### Düzeltmeler
- 1.0.1’den güncelleme sırasında kapalı eklentiler kapalı kalıyor. İlk kurulum beş eklentiyi de etkinleştiriyor.

### Performans
- İki veritabanında da abonelik hedefi ve bildirim tercihi için dizin eklendi. Alıcılar en fazla 250 kişilik gruplar hâlinde kuyruğa yazılıyor.
- Yazarlar, tepkiler ve etiketler yüklenmeden önce sonraki sayfaya ait satır ayıklanıyor.

## [1.0.1]

Önceki inceleme paketi dist/ dizininde korunuyor.
