# JT Forum 1.3.0 · Quality report / Kalite raporu

2026-12-16 · [English](#english) · [Türkçe](#türkçe) · [1.3.0](1.3.0.md) · [1.0.21 / 1.0.22](https://github.com/joomtheme/JT-Forum/blob/v1.0.22/docs/QUALITY-REPORT.md)

## English

**Recommendation for JoomlaTR.org** — Start with a limited pilot. The installation and upgrade checks passed. The forum homepage had the highest median response time in the local test. Measure it again with the site's template, caching and expected concurrency before opening the forum to everyone. Rehearse [recovery](BACKUP-RESTORE.md#english) with the database, site and private files together.

### What passed

Results apply to [v1.3.0](https://github.com/joomtheme/JT-Forum/releases/tag/v1.3.0) on Joomla 6.2.2. See the [release commit checks](https://github.com/joomtheme/JT-Forum/actions/runs/49831838514), [publication](https://github.com/joomtheme/JT-Forum/actions/runs/49833155996) and [checks after archiving earlier packages](https://github.com/joomtheme/JT-Forum/actions/runs/49839082378).

| Environment | Verified scope |
| --- | --- |
| PHP 8.3.37, 8.4.28, 8.5.13 | PHP and JavaScript syntax, XML, translations, permission fixtures and package checks |
| PHP 8.4.28 with MySQL 8.4.13 and PostgreSQL 18.7 | Fresh install and direct upgrades from 1.0.1, 1.0.20–1.0.23, 1.1.0–1.1.2 and 1.2.0. Schema 1.3.0, aliases, counters and pagination |
| PHP 8.4.28 with PostgreSQL 18.7 | Settings, ACL, disabled plugin state, uninstall protection, moderation, conflicting edits, subscriptions and local SMTP retry. Restore to a separate database compared eight tables and two private file digests |
| Chromium 160.0.8195.19, Firefox 162.0 and WebKit 27.2 on the PostgreSQL job | [Responsive checks](../tests/browser.py) at 320, 375, 390, 768, 1024, 1440 and 1920 px. Dark mode covered a subset |
| Local PHP 8.4.27, PostgreSQL 17.12, Chromium 156.0.8078.79 | Joomla discovered 1.3.0 from the public feed on an isolated 1.2.0 site. The changelog opened and the update preserved the data, settings, permissions and plugin states checked by the test |

Specialized browser tests used Chromium. They covered full and selected quotes, drafts and source links, attachment switches and gallery, post links and keyboard focus, SEF routing, login return and two-session edit conflicts. [Attachment validation](../tests/attachments.php) covered static WebP, rejection of animated WebP and missing decoder support. Turkish tests used extension translations with test language metadata and English core fallback.

The public ZIP and checksum matched the repository copies. The update feed and changelog matched the release tag. ZIP SHA-256 is `b5ffad0fdba608489d2f2a24b16be4f1d432b95359b46116322a5a7af46bf44d`.

### Email notifications

- **Manual check on a different version.** The site operator confirmed that topic and category follow controls worked and email reached an external inbox after opting in. The exact version was not recorded. For a topic, select **Follow topic** and then **Enable email notifications**. Category email is a separate choice. **Unfollow category** alongside **Enable email notifications** means the category is followed with email off.
- **1.3.0 automated checks.** The suite verified delivery and retries on a local SMTP server. Delivery to an external mailbox remains unverified for this build.

### Findings and limits

- [Local measurements](PERFORMANCE.md) with 100,000 topics and one million replies gave HTTP medians of **1,029.14 ms** for the homepage and **106.06 ms** for the last page of a 10,000-reply topic. Five sequential requests per case cannot establish production capacity.
- PHPStan level 3 passed. Joomla PHPCS 3.13.6 still reported **5,261 errors and 67 warnings**, down from 5,395 and 70 on v1.2.0. Three spacing and brace rules each gained one finding in `site/tmpl/forum/default_discussions.php`. PHPCS is advisory.
- [Test coverage](TESTING.md) excludes later Joomla 6.x releases, MariaDB for 1.3.0, full browser runs on PHP 8.3 and 8.5, physical devices and a full accessibility audit.

## Türkçe

**JoomlaTR.org için öneri** — Sınırlı bir pilotla başlayın. Kurulum ve yükseltme kontrolleri geçti. Yerel ölçümde ortanca yanıt süresi en yüksek sayfa forum ana sayfasıydı. Forumu herkese açmadan önce sitenin şablonu, önbellek ayarları ve beklenen eş zamanlı kullanıcı sayısıyla ölçümü tekrarlayın. Veritabanını, siteyi ve özel dosyaları birlikte [geri yüklemeyi](BACKUP-RESTORE.md#türkçe) deneyin.

### Başarılı kontroller

Sonuçlar Joomla 6.2.2 üzerinde [v1.3.0](https://github.com/joomtheme/JT-Forum/releases/tag/v1.3.0) için geçerlidir. [Sürüm kontrolleri](https://github.com/joomtheme/JT-Forum/actions/runs/49831838514), [yayımlama işlemi](https://github.com/joomtheme/JT-Forum/actions/runs/49833155996) ve [eski paketler arşivlendikten sonraki kontroller](https://github.com/joomtheme/JT-Forum/actions/runs/49839082378) GitHub’da kayıtlıdır.

| Ortam | Doğrulanan kapsam |
| --- | --- |
| PHP 8.3.37, 8.4.28, 8.5.13 | PHP ve JavaScript sözdizimi, XML, çeviriler, örnek yetkiler ve paket kontrolleri |
| PHP 8.4.28 ile MySQL 8.4.13 ve PostgreSQL 18.7 | Temiz kurulum ve 1.0.1, 1.0.20–1.0.23, 1.1.0–1.1.2 ve 1.2.0 sürümlerinden doğrudan yükseltme. 1.3.0 şeması, takma adlar, sayaçlar ve sayfalama |
| PHP 8.4.28 ile PostgreSQL 18.7 | Ayarlar, erişim izinleri, kapalı eklentinin durumunun korunması, kaldırma koruması, moderasyon, düzenleme çakışmaları, abonelikler ve yerel SMTP ile yeniden gönderim. Ayrı bir veritabanına geri yükleme sonrasında sekiz tablo ve iki özel dosyanın özetleri karşılaştırıldı |
| PostgreSQL testinde Chromium 160.0.8195.19, Firefox 162.0 ve WebKit 27.2 | 320, 375, 390, 768, 1024, 1440 ve 1920 piksel genişlikte [ekran düzeni kontrolleri](../tests/browser.py). Koyu tema bunların bir bölümünde denendi |
| Yerel PHP 8.4.27, PostgreSQL 17.12, Chromium 156.0.8078.79 | Yalıtılmış 1.2.0 kurulumunda Joomla, herkese açık güncelleme akışından 1.3.0’ı buldu. Değişiklik günlüğü açıldı. Güncelleme sonrasında test kapsamındaki veriler, ayarlar, yetkiler ve eklenti durumları korundu |

Özelliğe özel tarayıcı testlerinde Chromium kullanıldı. Tam ve seçili metin alıntıları, taslaklar, kaynak bağlantıları, dosya türü ayarları, galeri, ileti bağlantıları, klavye odağı, SEF adresleri, giriş sonrası dönüş ve iki oturumda düzenleme çakışmaları sınandı. [Dosya doğrulama testleri](../tests/attachments.php) statik WebP’yi, hareketli WebP’nin reddini ve kod çözücü bulunmadığındaki davranışı kapsadı. Türkçe testlerinde JT Forum çevirileri ve geçici dil tanımı kullanıldı. Joomla çekirdek metinleri İngilizce kaldı.

Yayımlanan ZIP ve sağlama toplamı dosyası depodaki kopyalarla, güncelleme akışı ve değişiklik günlüğü de sürüm etiketindeki dosyalarla eşleşti. ZIP’in SHA-256 değeri `b5ffad0fdba608489d2f2a24b16be4f1d432b95359b46116322a5a7af46bf44d`.

### E-posta bildirimleri

- **Başka bir sürümde yapılan manuel test.** Site yöneticisi konu ve kategori takibinin çalıştığını, bildirimleri açınca e-postanın gelen kutusuna ulaştığını doğruladı. Denenen sürümün numarası belirtilmedi. Konu bildirimleri için önce **Konuyu takip et**, ardından **E-posta bildirimlerini aç** seçilir. Kategori için e-posta tercihi ayrıdır. **Kategori takibini bırak** ile **E-posta bildirimlerini aç** birlikte görünüyorsa kategori takip ediliyor, ancak o kategori için e-posta kapalıdır.
- **1.3.0 otomatik testleri.** Yerel SMTP sunucusunda teslimat ve yeniden gönderim doğrulandı. Bu sürümde harici bir posta kutusuna teslimat henüz doğrulanmadı.

### Bulgular ve sınırlar

- 100 bin konu ve 1 milyon yanıtla yapılan [yerel ölçümlerde](PERFORMANCE.md) ortanca HTTP yanıt süresi ana sayfada **1.029,14 ms**, 10 bin yanıtlı konunun son sayfasında **106,06 ms** oldu. Her sayfaya art arda gönderilen beş istek canlı ortam kapasitesini belirlemeye yetmez.
- PHPStan 3. seviye kontrolü geçti. Joomla kurallarıyla PHPCS 3.13.6, v1.2.0’da 5.395 hata ve 70 uyarı, v1.3.0’da **5.261 hata ve 67 uyarı** bildirdi. `site/tmpl/forum/default_discussions.php` dosyasında boşluk ve süslü parantezlerle ilgili üç kuralın her birinde birer ek bulgu var. PHPCS sonuçları sürüm yayımlamayı engellemiyor.
- Daha yeni Joomla 6.x sürümleri, 1.3.0 ile MariaDB, PHP 8.3 ve 8.5 üzerinde tüm tarayıcı testleri, fiziksel cihazlar ve kapsamlı erişilebilirlik denetimi [test kapsamı](TESTING.md) dışında kaldı.
