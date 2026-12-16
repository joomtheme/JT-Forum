<p align="center">
  <img src="docs/images/jt-forum.svg" width="80" height="80" alt="JT Forum">
</p>

<h1 align="center">JT Forum</h1>

<p align="center">
  <img src="docs/images/platform.svg" alt="JT Forum 1.3.0 · Joomla 6.2.2+ · PHP 8.3–8.5 · GPL-2.0-or-later">
</p>

<p align="center">
  <a href="README.md" lang="en">English</a> · <strong>Türkçe</strong>
</p>

<p align="center">
  <a href="https://github.com/joomtheme/JT-Forum/releases/download/v1.3.0/pkg_jtforum-1.3.0.zip"><strong>JT Forum 1.3.0 paketini indir (ZIP)</strong></a> · <a href="dist/pkg_jtforum-1.3.0.zip.sha256">SHA-256</a> · <a href="archive/">Eski sürümler</a>
</p>

JT Forum, [Joomla! Türkiye](https://joomlatr.org/) tarafından geliştirilen ücretsiz ve açık kaynaklı bir forum bileşenidir. Üyeler mevcut Joomla hesaplarıyla soru sorabilir, yanıt yazabilir ve tartışmaları takip edebilir.

Konu zaman çizelgesini tasarlarken [Discourse](https://www.discourse.org/)’tan ilham aldık. Çözüm birkaç sayfa ileride olsa bile zaman çizelgesindeki bağlantıyla doğrudan ilgili yanıta gidebilirsiniz.

![Cassiopeia üzerinde kategori menüsü, çözüm olarak işaretlenen yanıt ve o yanıta bağlantı veren zaman çizelgesiyle örnek bir JT Forum konusu](docs/images/topic.png)

## Üyeler için

- **Kategorilere göz atın.** Forum ana sayfasında ve Kategoriler sayfasında yalnızca en üst düzey kategorilerin kartları görünür. Alt kategoriler öne çıkarılsa bile ana sayfada kart olarak gösterilmez. Alt kategorilere üst kategoriyi açarak veya menüdeki girintili bağlantılardan ulaşabilirsiniz.
- **Konu bulun.** Kategorilere ve Joomla etiketlerine göz atın. Çözülen veya çözüm bekleyen konuları filtreleyin. Joomla Akıllı Arama ile site genelinde arama yapın. “Arama neleri kapsar?” bölümünde dizin kurallarını görebilirsiniz. Forumdan yalnızca kategori yolu herkese ve tüm dillere açık olan yayımlanmış konu başlıkları dizine eklenir. Mesajlar ve ekler kapsam dışıdır.
- **Tartışmaları takip edin.** Tek bir konuyu veya tüm kategoriyi takip edebilirsiniz. E-posta bildirimlerini ayrıca açabilirsiniz.
- **İletiler arasında gezinin.** Başlangıç, Son ileti veya kabul edilen yanıt bağlantısını izlediğinizde ilgili ileti numarası vurgulanır. İleti numarasına tıklayarak doğrudan o iletiye gidebilirsiniz.
- **Alıntı yapın.** İletinin altındaki **Alıntıla** düğmesi yazar adını, kaynak bağlantısını ve metni taslağınıza ekler. Yalnızca bir bölümü alıntılamak için önce o bölümü seçin. Yanıtınızı alıntının altına yazın. Dosya ekleri kopyalanmaz. Yayımlanan alıntı bağımsız bir kopyadır. Kaynak ileti sonradan düzenlense veya kaldırılsa bile alıntı değişmez.
- **Çözüm paylaşın.** Yanıtınızı biçimlendirin, dosya ekleyin ve galerideki görseller arasında klavyeyle gezinin.

## Site yöneticileri ve moderatörler için

- **Erişimi yönetin.** Joomla kullanıcı grupları, görüntüleme düzeyleri ve kategori izinleriyle kimlerin hangi içeriğe erişebileceğini belirleyin. JT Forum ekleri web kökünün dışında saklar ve her indirmede yetkiyi kontrol eder.
- **Forumu Atum’dan yönetin.** Bildirimleri inceleyin, konuları sabitleyin veya kilitleyin, yanıtları gizleyin ve çözümü işaretleyin. Form metinlerini ve bildirim nedenlerini **Seçenekler → İçerik bildirimleri** bölümünden düzenleyin.
- **Görünümü özelleştirin.** Açık veya koyu temayı seçin, kategorileri öne çıkarın ve kenar çubuğunu ayarlayın. Türkçe ve İngilizce çeviriler pakete dahildir.

### Önizleme paketinde forum imzası

**JT Forum → Seçenekler → Görünüm** bölümünde **JT Forum imzasını göster** varsayılan olarak açıktır. Yalnızca proje adına tıklandığında GitHub sayfası yeni sekmede açılır. **Hayır** seçeneği imzayı sayfadan tamamen kaldırır. Özel bir `forum/default.php` şablonu kullanıyorsanız imzayı gösteren koşullu bölümü şablonunuza ekleyin.

## Test sitesinde kurulum

> [!IMPORTANT]
> **1.3.0 sürümünü önce yalıtılmış bir test sitesinde deneyin.** GitHub’daki **Code → Download ZIP** seçeneği tüm depoyu indirir. Joomla’ya kurmak için aşağıdaki paketi kullanın.

[`pkg_jtforum-1.3.0.zip`](dist/pkg_jtforum-1.3.0.zip) dosyasını indirin ve [SHA-256 değerini](dist/pkg_jtforum-1.3.0.zip.sha256) doğrulayın. Test sitesi için Joomla 6 serisinde en az 6.2.2 ve PHP 8.3–8.5 gerekir.

1. **Sistem** menüsündeki eklenti yükleme ekranında ZIP paketini açmadan yükleyin.
2. Eklenti yönetimi ekranında JT Forum bileşeninin ve beş eklentisinin etkin olduğunu doğrulayın.
3. **Bileşenler → JT Forum** altında bir kategori oluşturup yayımlayın. Kimlerin okuyabileceğini ve mesaj yazabileceğini belirleyin.
4. Forum için bir menü öğesi ekleyin. Kategoriyi misafir olarak kontrol edin, ardından üye hesabıyla oturum açıp bir soru sorun.

Dosya yükleme ve e-posta bildirimleri ilk kurulumda kapalıdır.

## Yönetim paneli, destek alanları ve etiketler

**Bileşenler → JT Forum** bölümündeki **Tüm konular**, **Açık şikâyetler** ve **Kategoriler** kartlarını kullanın. **Seçenekler** düğmesi yetkili yöneticiler için araç çubuğunda kalır.

1. **Kategorileri yönet** düğmesine basın. Bir forum kategorisini düzenleyip **Destek Alanları** sekmesini açın. Her kategori ayrı yapılandırılır. Başlangıçta tüm alanlar kapalıdır.
2. Joomla sürümü, PHP sürümü ve barındırma hizmeti alanlarını isteğe bağlı veya zorunlu yapabilirsiniz. Açtığınız her sürüm listesine seçenekleri görünmesini istediğiniz sırayla, her satıra bir seçenek gelecek şekilde yazın. “Bilinmiyor” veya “Diğer” seçeneklerini de ekleyebilirsiniz. Barındırma alanına en fazla 120 karakter yazılabilir.
3. Web sitesi alanı açıldığında da isteğe bağlıdır. **Konuyu okuyabilen herkes adresi görebilir.** Herkese açık konularda buna ziyaretçiler de dahildir. Kullanıcı adı veya parola içermeyen bir HTTP ya da HTTPS adresi kullanın.
4. Kaydedip bu kategoride bir konu açın. Doldurulan alanlar başlığın altındaki **Teknik bilgiler** bölümünde görünür. Yanıtlarda bu bilgiler yeniden istenmez. Eski konular sonradan zorunlu kılınan alanlar doldurulmadan düzenlenebilir. Listeden kaldırılan seçeneklerin kayıtlı değerleri korunur. Bir alanı kapatmak, kayıtlı değeri silmeden gizler.

Yalnızca yan menüdeki etiket listesini gizlemek için **Seçenekler → Görünüm → Forum yan menüsünde etiketleri göster** ayarını **Hayır** yapın. Varsayılan değer **Evet**’tir. Kategori menüsü, etiket atama, konu etiketleri ve filtre bağlantıları çalışmaya devam eder.

## Konu bildirimlerini e-postayla alma

1. **Joomla’nın posta ayarlarını kontrol edin.** **Sistem → Kurulum → Genel Yapılandırma → Sunucu → Posta** (System → Setup → Global Configuration → Server → Mail) bölümünde **Posta Gönder** (Send Mail) seçeneğini **Evet** olarak ayarlayın. Posta gönderim yöntemini yapılandırıp kaydedin ve **Test Postası Gönder** (Send Test Mail) ile teslimatı doğrulayın.
2. **Forumda e-posta gönderimini açın.** **Bileşenler → JT Forum → Seçenekler → E-posta bildirimleri** bölümünde **Abonelik e-postalarını etkinleştir** seçeneğini **Evet** olarak ayarlayıp kaydedin.
3. **Eklentileri kontrol edin.** **Sistem → Yönet → Uyum Ekleri** (Plugins) bölümünde **Görev - JT Forum bakımı** ve **System - Schedule Runner** eklentilerini etkinleştirin.
4. **Gönderimi zamanlayın.** **Sistem → Yönet → Zamanlanmış Görevler → Yeni → JT Forum bildirimleri** (JT Forum notifications, `jtforum.maintenance`) yolunu izleyin. Göreve bir başlık verin. Yinelenen bir çalıştırma kuralı (Execution Rule) seçin. Örneğin **Interval, Minutes** seçip **Interval in Minutes** alanına **5** yazın. **Durum** alanını **Etkin** olarak ayarlayıp kaydedin. Otomatik çalıştırma için **Zamanlanmış Görevler → Seçenekler → Lazy Scheduler** ile site ziyaretlerini kullanın veya düzenli bir cron görevi yapılandırın.
5. **Alıcı hesabıyla bildirimleri açın.** Kategoriye erişimi ve **Forum içeriklerini takip et** izni olan bir üyeyle giriş yapın. Konuyu açın. Henüz takip etmiyorsanız **Konuyu takip et** düğmesine, ardından **E-posta bildirimlerini aç** düğmesine basın. Konuyu takip etmek tek başına e-posta gönderimini başlatmaz.
6. **İlk teslimatı sınayın.** Aynı konuya **başka bir hesaptan yeni bir yanıt** yazın. Üyelere kendi yanıtları için bildirim gönderilmez. **Zamanlanmış Görevler** ekranında görev satırındaki **Run Test** seçeneğini kullanın. Joomla 6.2.2’de bu düğme **Run Manually** sütununda **Run Task** adıyla görünür. Alıcının gelen kutusunda ve gereksiz posta klasöründe **JT Forum: Yeni aktivite** iletisini arayın.

Üyeler **Sistem E-postalarını Al** (Receive System Emails) seçeneğini kapalı bırakabilir. Joomla 6.2.2 üzerindeki yalıtılmış JT Forum 1.0.22 testinde aynı alıcı ve konu için yalnızca bu ayarı **Kapalı → Açık → Kapalı** olarak değiştirdik. Kategori izinleri ve konuya ait e-posta aboneliği aynı kaldı. Diğer hesabın her yeni yanıtı için yerel SMTP sunucusuna tam olarak bir e-posta ulaştı ve her çalıştırmada kuyruk boşaldı.

## İzin verilen dosya türleri

**JT Forum → Seçenekler → Dosya ekleri** bölümünde ekleri etkinleştirin ve üyelerin yükleyebileceği türleri seçin. PNG, JPEG (.jpg ve .jpeg), statik WebP, PDF ve UTF-8 TXT için ayrı seçenekler bulunur. Beş tür de başlangıçta seçilidir. Yeni kurulumlarda dosya ekleri varsayılan olarak kapalıdır. Kategori izinleri geçerlidir. Bir türü kapatmak eski dosyalara erişimi değiştirmez. Beş türü de kapatırsanız dosya seçici gizlenir ve mevcut dosyalar indirilebilir.

WebP yüklemek için sunucudaki PHP GD uzantısının WebP okuyabilmesi gerekir. GD ve libwebp kütüphanelerini güncel tutun. Sunucuda bu destek yoksa formda WebP gösterilmez. Hareketli WebP kabul edilmez. Görsellerde her kenar en fazla 4096 piksel, toplam boyut en fazla 16 megapiksel olabilir. Bir mesaja en fazla üç dosya eklenebilir. Dosya başına sınır 1024 KiB’dir. Yöneticiler bu sınırları düşürebilir. Özel `default_discussions.php` şablonunuz varsa Alıntıla düğmesini, dosya seçiciyi, yardım metnini ve galeriyi etkin türlere göre güncelleyin.

## Ziyaretçi davetleri

Yeni üyelerin konu açabildiği forum ve kategori sayfalarında **Soru sormak için giriş yapın** kartı görünür. Yanıt yazılabilen açık konuların altında tek bir katılım daveti bulunur. Girişten sonra aynı sayfaya dönülür. **Seçenekler → Görünüm** altında kartı, tartışma davetini ve üyelik bağlantısını ayrı ayrı kapatabilirsiniz. Üçü de başlangıçta açıktır. Joomla üyeliğe izin vermiyorsa kayıt bağlantısı gösterilmez. Özel üyelik grupları kullanıyorsanız Joomla’nın yeni kullanıcı grubunun kategori izinlerini kontrol edin.

### Güvenli düzenleme

Başka bir oturum değişikliği önce kaydederse düzenleyici sizi uyarır ve taslağınızı geri getirir. Yeniden kaydetmeden önce son mesajla karşılaştırın. Özel `default_discussions.php` şablonlarınıza gizli `jform[revision]` alanını ekleyin. Bu alanı içermeyen eski düzenleme formları aynı uyarıyı verir. Tek mesajlı konularda zaman çizelgesi gizlenir. Uzun konularda zaman çizelgesi ve çözüm bağlantısı korunur.

## Joomla SEF adresleri ve konu takma adları

Kurulum sırasında eksik takma adlar en fazla 250 konuluk gruplar hâlinde oluşturulur. Yeni alt kategorilerin kendi adreslerini kullanabilmesi için içerik koruma eklentisini etkin tutun. Güncellemeden önce yedek alın ve büyük forumlarda bu işlem için zaman ayırın.

- Joomla’nın **Arama Motoru Dostu URL’ler** seçeneğini açın ve JT Forum menü öğesini yayımlayın. Örneğin menü takma adı `forum` ise `/forum/duyurular/forum-kurallari` bir konuyu, `/forum/eklentiler-ve-sablonlar/sablonlar-ve-tasarim` bir alt kategoriyi açar. Joomla’nın adres yeniden yazma ayarına göre yolda `index.php` kalabilir.
- Konu oluştururken takma adı boş bırakırsanız sistem başlıktan üretir. Konuyu düzenleme yetkisi olanlar takma adını da değiştirebilir. Yalnızca başlığı değiştirmek adresi değiştirmez. Bir alt kategoriyle veya aynı kategorideki başka bir konuyla çakışan takma ada `-2`, `-3` gibi bir ek gelir. Alt kategori önceliklidir.
- Yeni konu takma adlarında “Türkiye” için `turkiye`, “Öğüt” için `ogut` kullanılır. Art arda gelen tireler tek tireye indirilir. Daha önce kaydedilen takma adlar korunur.
- Eski sayısal adresler geçerlidir. Takma adları elle değiştirirseniz eski metin tabanlı adreslerden otomatik yönlendirme yapılmaz. Özel şablonlarda konu formunun `alias` alanını da gösterin.

## Konu ve yanıtlarda bağlantılar

Düzenleyicide bağlantı eklerken site kökünden başlayan bir yol (`/kullanim-kosullari` veya `/gizlilik-politikasi`) ya da tam bir HTTP veya HTTPS adresi kullanın. Yeni sekmeyi seçerseniz JT Forum `target="_blank"` değerini korur ve `rel="noopener noreferrer"` ekler. Diğer bağlantılar aynı sekmede açılır. Geçersiz bağlantılar metin olarak görünür. Önceki sürümlerde adresi silinen bağlantıları bir kez yeniden ekleyin. 1.1.2’de kaybolan yeni sekme tercihini yeniden seçin.

## Joomla üzerinden güncelleme

**1.1.1, 1.1.2 veya 1.2.0 kullanıyorsanız** aşağıdaki eklenti güncelleme adımlarını izleyin.

**1.1.0 veya daha eski bir sürüm kullanıyorsanız 1.3.0 tam ZIP paketini bir kez elle yükleyin.** Önce yedek alın. Test kopyasında **Sistem → Kurulum → Eklentiler** ekranından paketi mevcut kurulumun üzerine yükleyin. Joomla, bileşen ve beş eklenti için tek bir **JT Forum** güncelleme sitesi kaydeder. Yeni kurulumlarda bu kayıt kendiliğinden oluşur.

Sonraki uyumlu sürümler için **Sistem → Güncelleme → Eklentiler** ekranında güncellemeleri denetleyin. Değişiklik günlüğünü inceleyin, JT Forum paketini seçin ve **Güncelle** düğmesine basın. Zaten en son sürümü kullanıyorsanız listede JT Forum görünmez. Beklediğiniz bir sürüm görünmüyorsa **Sistem → Yönet → Güncelleme Siteleri** ekranında JT Forum kaydının etkin olduğunu ve sunucunun [güncelleme akışına](https://raw.githubusercontent.com/joomtheme/JT-Forum/joomla-updates/updates/update.xml) HTTPS üzerinden erişebildiğini doğrulayın.

### Doğrudan yükseltme ve geri dönüş

Yedeğe veritabanını, site dosyalarını ve özel ek dizinini dahil edin. Ara sürüm gerekmez. **Paketi kaldırmayın. 1.3.0 sürümünde kaldırma varsayılan olarak engellenir. İzin verilirse forum tabloları silinir.** Forum veya moderasyon şablonlarını özelleştirdiyseniz zorunlu alanları açmadan önce destek alanı düzenini ve gizli sürüm alanını şablonlarınıza ekleyin. Şema sürümünü (1.3.0), kategori izinlerini, ek indirmeyi ve abonelikleri kontrol edin. Geri dönüş için uyumlu dosya ve veritabanı yedeklerini birlikte geri yükleyin.

## Eklentiler ve sorun giderme

- **İçerik** kategori değişikliklerini izler ve kullanımda olan kategorilerin silinmesini engeller.
- **Akıllı Arama** herkese açık konu başlıklarını dizine ekler. Eksik sonuçlarda erişim düzeylerini kontrol edip dizini yenileyin.
- **Gizlilik** veri dışa aktarma ve silme taleplerini işler.
- **Görev** bakım ve bildirim kuyruğunu çalıştırır. E-posta gelmiyorsa zamanlanmış görevi, posta ayarlarını ve üyenin bildirim tercihini kontrol edin.
- **Kullanıcı** hesap silindiğinde forum verilerini işler.

Güncelleme eklenti durumlarını korur. İçerik korumasını açık tutun. Görünmeyen kategoriler için üst kategorilerin yayın durumunu ve erişim düzeylerini inceleyin.

[Sürüm geçmişi](CHANGELOG.tr-TR.md) · [Katkı ve testler](CONTRIBUTING.md) · [Güvenlik](SECURITY.md)

## Geri bildirim ve lisans

[Hata bildirin veya özellik önerin](https://github.com/joomtheme/JT-Forum/issues). Hata bildiriminde Joomla ve PHP sürümlerinizi, sorunu tekrarlamak için izlediğiniz adımları, beklediğiniz sonucu ve karşılaştığınız durumu belirtin.

JT Forum, [GNU Genel Kamu Lisansı’nın 2.0 veya sonraki bir sürümü](LICENSE) kapsamında sunulur.

[Yedekleme ve kurtarma](docs/BACKUP-RESTORE.md) · [Test rehberi](docs/TESTING.md) · [Kalite raporu](docs/QUALITY-REPORT.md)
