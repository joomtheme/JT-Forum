# JT Forum 1.0.21 QA

Local baseline: Joomla 6.2.2, PHP 8.4.27, PostgreSQL 17, MariaDB 11.8. Clean installs and both direct upgrade paths passed. PostgreSQL also covered default uninstall refusal, explicit removal on a separate site and a restore into a new database with two matching private file digests.

The isolated test suite exercised member edits, blocked writes, moderation, visibility, concurrent replies, likes, subscriptions and accepted answers. A loopback SMTP sink returned a temporary failure, then captured one retry. A scheduled Turkish notification and unsubscribe checks passed. No production mail was sent. Chromium covered seven widths, registration switches, keyboard login return, RTL, dark mode, uploads and the gallery. A SEF topic login returned to page two. Turkish testing used fixture metadata. No assertion of WCAG conformance or production capacity is made.

PHPStan level 3 passed. The Joomla coding standard audit is advisory and has substantial existing findings. Do not auto-format the entire repository as a side effect of release work. See PERFORMANCE.md for timings.

## Türkçe

Joomla 6.2.2 ve PHP 8.4.27 ile PostgreSQL 17 ve MariaDB 11.8 üzerinde temiz kurulum ve iki doğrudan yükseltme yolu geçti. PostgreSQL’de kaldırma koruması, ayrı sitede izinli kaldırma ve iki özel ekle geri yükleme sınandı.

Üye düzenlemeleri, engelli hesaplar, moderasyon, eş zamanlı yanıtlar, beğeniler, abonelikler ve çözüm seçimi denendi. Yerel posta sunucusu geçici hatadan sonra tek teslim aldı. Türkçe zamanlanmış bildirim ve abonelik iptali geçti. Chromium ile yedi genişlik, üyelik seçenekleri, klavyeyle giriş, sağdan sola görünüm, koyu tema, yükleme ve galeri denendi. SEF bağlantısıyla giriş ikinci sayfaya döndü. Türkçe denemesinde test dil bilgisi kullanıldı. Tam WCAG uygunluğu ve canlı kapasite doğrulanmadı.

PHPStan düzey 3 geçti. Joomla kod standardı denetimi çok sayıda eski bulgu bildiriyor. Ölçümler PERFORMANCE.md dosyasındadır.
