# Sürüm geçmişi

## [Yayımlanmamış]

### Eklenenler
- Forum sayfalarının altına varsayılan olarak açık olan JT Forum imzası eklendi. Yalnızca proje adı GitHub’a bağlantı verir. İmza Görünüm sekmesinden kapatılabilir.

## [1.3.0] - 2026-12-16

### Eklenenler
- Alıntıla düğmesi iletiyi veya seçilen bölümü yazar adı ve kaynak bağlantısıyla taslağa ekler. İmleç alıntının altına yerleşir.
- Statik WebP yükleme, küçük resim ve galeri desteği eklendi. WebP yüklemek için GD’nin WebP desteği gerekir. Hareketli görseller kabul edilmez.
- PNG, JPEG, WebP, PDF ve UTF-8 TXT yüklemeleri ayrı ayrı yönetilebilir. Mevcut dosyaların indirme izinleri korunur.

### Değişenler
- Dosya seçici ve yardım metni yalnızca kullanılabilir türleri gösterir. Dosya seçerken veya sürükleyip bırakırken desteklenmeyen tür, boş dosya, boyut ve adet sınırı için ayrı uyarılar gösterilir.

### Düzeltilenler
- Yanıt gönderdikten sonra ve Başlangıç, Son ileti, çözüm veya doğrudan ileti bağlantılarıyla gezinirken tüm iletiyi çevreleyen mavi çerçeve kaldırıldı. Yalnızca ileti numarası vurgulanır ve klavye odağı görünür kalır.
- Joomla güncelleme penceresi değişiklik günlüğünü sürüm etiketinden alır. Böylece önceki sürümden önbellekte kalan dosya yeni sürümün notlarını gizlemez.

## [1.2.0] - 2026-12-16

### Eklenenler
- Joomla menü yolunu, tüm üst kategorilerin takma adlarını ve konuya kaydedilen takma adı kullanan SEF adresleri. Eski sayısal bağlantılar çalışmaya devam eder. Herkese açık kategori ve konu sayfaları kanonik adreslerini bildirir.
- MySQL ve PostgreSQL için kategori ve konu takma adı üzerinde benzersiz indeks, mevcut konuları gruplar halinde işleyen taşıma ve yinelenebilirlik testleri. Konu takma adı ön yüzde ve yönetimde düzenlenebilir.

### Düzeltilenler
- Yeni konu takma adlarında `ö` ve `ü` harfleri `o` ve `u` olarak yazılır. Art arda gelen tireler tek tireye indirilir. Mevcut adresler korunur.
- Konu ve yanıt bağlantılarında yeni sekme seçimi korunur. Sunucu `rel="noopener noreferrer"` ekler. Diğer bağlantılar aynı sekmede açılır.

## [1.1.2] - 2026-12-16

### Düzeltilenler
- Konu ve yanıtları kaydederken veya düzenlerken site kökünden başlayan yollar ile tam HTTP ve HTTPS adresleri korunur. TinyMCE forum mesajlarındaki yolları değiştirmez. Geçersiz bağlantıların metni korunur. Bağlantı adresi dışındaki HTML nitelikleri kaldırılır.

### Değişenler
- Düzenleyici yardımı desteklenen adresleri açıklar. Önceki sürümlerde kaybolan adreslerin yeniden eklenmesi gerekir.
- Testler gerçek düzenleyicide bağlantıların korunmasını ve yalıtılmış güncelleme akışından 1.1.1 üzerine tam sürüm paketinin kurulumunu kapsar. Veritabanı şema sürümü ilerler, tablo yapısı değişmez.

## [1.1.1] - 2026-12-16

### Eklenenler
- Joomla artık JT Forum paketinin tamamı için güncellemeleri denetleyebilir ve iki dilde değişiklik günlüğünü gösterebilir. Kararlı sürüm akışında Joomla ve PHP gereksinimleri, tam ZIP bağlantısı ve SHA-256 değeri yer alır.
- Otomatik testler 1.1.0’dan doğrudan yükseltmeyi, Atum’da elle yüklemeyi ve yerel akıştan bir deneme güncellemesi kurulduğunda verilerin, ayarların ve eklenti durumlarının korunduğunu doğrular.

### Değişenler
- 1.1.0 ve daha eski sürümlerde güncelleme sitesini kaydetmek için tam paketi bir kez elle yükleyin. MySQL ve PostgreSQL şema sürümü 1.1.1’e ilerler. Tablo yapısı değişmez.

## [1.1.0] - 2026-12-16

### Eklenenler
- Joomla sürümü, PHP sürümü ve barındırma hizmeti alanları kategoriye göre isteğe bağlı veya zorunlu yapılabilir. Sürüm listelerinin sırası ayrı ayrı belirlenir. İsteğe bağlı web sitesi alanında adresi kimlerin görebileceği açıklanır. Tüm alanlar başlangıçta kapalıdır.
- Teknik bilgiler konu başına bir kez gösterilir. Değerler sunucuda doğrulanır, taslaklar ve listeden çıkarılmış seçeneklerin kayıtları korunur. Eski konular düzenlenebilir. Teknik bilgiler kişisel verilerin dışa aktarımına dahil edilir ve anonimleştirme sırasında silinir.
- Yan menüdeki etiket listesi konu etiketleri, etiket atama ve filtrelerden bağımsız olarak gizlenebilir. Varsayılan olarak açıktır.

### Değişenler
- Atum yönetim paneli konuları, açık şikâyetleri ve kategorileri ekran genişliğine uyum sağlayan kartlarda sunar.
- MySQL ve PostgreSQL’de konu tablosuna boş bırakılabilen bir sütun eklendi. Doğrudan güncelleme testleri 1.0.23 sürümünü, kategori ayarlarını ve erişim kurallarını da kapsar.

### Düzeltmeler
- Yönetim panelindeki düzenleme formu artık ilk açılan kaydın sürüm bilgisini gönderir. Doğrulama hatalarında ve çakışmalarda taslak geri yüklenir. Teknik bilgilerdeki değişiklikler de çakışma kontrolüne dahildir.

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

İlk inceleme paketi ve sağlama toplamları [arşivde](archive/1.0.1/) korunuyor.
