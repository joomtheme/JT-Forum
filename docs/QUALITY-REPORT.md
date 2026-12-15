# JT Forum 1.0.22 QA

Baseline v1.0.21. Joomla 6.2.2 was used throughout. Local PHP 8.4.27 with PostgreSQL 17.12 and MariaDB 11.8.9 covered clean installation, direct 1.0.21 upgrade, category counters and page boundaries. MariaDB upgrade snapshots matched for topics, posts, users, categories, ACL assets, private attachment records, subscriptions and extension settings. PostgreSQL exercised the uninstall guard, concurrent edits, member and moderator actions, local SMTP retry and restoration to a separate database with two private file digests.

The local Chromium 156.0.8078.79 run used PHP 8.4.27 and PostgreSQL 17.12. Two independent sessions loaded the same topic, the first saved, and the second retained its Turkish draft and saw a conflict. The stored title remained the first writer’s. Separate model tests exercised a stale reply, missing revision and simultaneous edits. A Finder search returned a Joomla article and a forum topic together. SEF login returned to the second page. Turkish extension strings used fixture metadata with English core fallback. Registration controls and guest, locked and read-only states were checked.

CI on this branch used PHP 8.3.37, 8.4.28 and 8.5.13 for source, permissions and package checks. PHP 8.4.28 ran MySQL 8.4.13 installation and upgrades, plus PostgreSQL 18.7 integration with Chromium 160.0.8195.19, Firefox 162.0 and WebKit 27.2. The two-session and upload tests run on Chromium. The browser suite checks 320, 375, 390, 768, 1024, 1440 and 1920 px, with a smaller dark-theme subset. Check the workflow annotations for versions on subsequent runs.

PHPStan level 3 passed. Advisory Joomla PHPCS decreased from 5,671 errors and 73 warnings to 5,538 and 71 using the same locked ruleset. No new findings by file, rule and message. Changes were limited to touched code. No full browser matrix on PHP 8.3/8.5, full multilingual menus, manual assistive technology audit, production concurrency test or later Joomla 6.x test. See PERFORMANCE.md for variability.

## Türkçe

Karşılaştırma sürümü v1.0.21, Joomla sürümü 6.2.2’dir. Yerel PHP 8.4.27 ile PostgreSQL 17.12 ve MariaDB 11.8.9 üzerinde temiz kurulum, 1.0.21’den yükseltme, kategori sayaçları ve sayfa sınırları sınandı. MariaDB’de yükseltme öncesi ve sonrası içerik, kullanıcı, kategori, yetki, ek, abonelik ve ayar kayıtları eşleşti. PostgreSQL’de kaldırma koruması, üye ve moderatör işlemleri, eş zamanlı düzenleme, yerel SMTP ve iki özel dosyayla geri yükleme denendi.

Yerel Chromium 156.0.8078.79, PHP 8.4.27 ve PostgreSQL 17.12 ile iki oturumda aynı konu açıldı. İlk kayıt korundu, diğer oturum uyarı aldı ve Türkçe taslağı geri geldi. Eski yanıt, eksik sürüm alanı ve eş zamanlı kayıtlar ayrıca modelde denendi. Arama hem Joomla makalesi hem forum konusu getirdi. SEF üzerinden giriş ikinci sayfaya döndü. Türkçe forum metinleri için test üst verisi kullanıldı, çekirdek İngilizceye dönebildi. Üyelik, ziyaretçi, kilit ve salt okunur kategori kuralları denendi.

CI ortamında PHP 8.3.37, 8.4.28 ve 8.5.13 ile kaynak, izin ve paket denetimleri yapıldı. PHP 8.4.28 ile MySQL 8.4.13 kurulum ve yükseltmeleri, PostgreSQL 18.7 ile Chromium 160.0.8195.19, Firefox 162.0 ve WebKit 27.2 testleri çalıştı. İki oturum ve ek yükleme senaryoları Chromium’a özgüdür. Yedi ekran genişliği ve koyu temada daha dar bir örnek kümesi denendi.

PHPStan düzey 3 geçti. Aynı kurallarla PHPCS 5.671 hata ve 73 uyarıdan 5.538 hata ve 71 uyarıya indi. Dosya, kural ve mesaj bazında yeni bulgu yok. PHP 8.3 ve 8.5’te tam tarayıcı matrisi, tüm çok dilli menüler, manuel ekran okuyucu, yoğun canlı trafik ve sonraki Joomla 6.x sürümleri doğrulanmadı. Ölçüm değişkenliği PERFORMANCE.md dosyasındadır.

# JT Forum 1.0.21 QA

Local baseline: Joomla 6.2.2, PHP 8.4.27, PostgreSQL 17, MariaDB 11.8. Clean installs and both direct upgrade paths passed. PostgreSQL also covered default uninstall refusal, explicit removal on a separate site and a restore into a new database with two matching private file digests.

The isolated test suite exercised member edits, blocked writes, moderation, visibility, concurrent replies, likes, subscriptions and accepted answers. A loopback SMTP sink returned a temporary failure, then captured one retry. A scheduled Turkish notification and unsubscribe checks passed. No production mail was sent. Chromium covered seven widths, registration switches, keyboard login return, RTL, dark mode, uploads and the gallery. A SEF topic login returned to page two. Turkish testing used fixture metadata. No assertion of WCAG conformance or production capacity is made.

PHPStan level 3 passed. The Joomla coding standard audit is advisory and has substantial existing findings. Do not auto-format the entire repository as a side effect of release work. See PERFORMANCE.md for timings.

## Türkçe

Joomla 6.2.2 ve PHP 8.4.27 ile PostgreSQL 17 ve MariaDB 11.8 üzerinde temiz kurulum ve iki doğrudan yükseltme yolu geçti. PostgreSQL’de kaldırma koruması, ayrı sitede izinli kaldırma ve iki özel ekle geri yükleme sınandı.

Üye düzenlemeleri, engelli hesaplar, moderasyon, eş zamanlı yanıtlar, beğeniler, abonelikler ve çözüm seçimi denendi. Yerel posta sunucusu geçici hatadan sonra tek teslim aldı. Türkçe zamanlanmış bildirim ve abonelik iptali geçti. Chromium ile yedi genişlik, üyelik seçenekleri, klavyeyle giriş, sağdan sola görünüm, koyu tema, yükleme ve galeri denendi. SEF bağlantısıyla giriş ikinci sayfaya döndü. Türkçe denemesinde test dil bilgisi kullanıldı. Tam WCAG uygunluğu ve canlı kapasite doğrulanmadı.

PHPStan düzey 3 geçti. Joomla kod standardı denetimi çok sayıda eski bulgu bildiriyor. Ölçümler PERFORMANCE.md dosyasındadır.
