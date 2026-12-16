# Release checks / Sürüm kontrolleri

Use only disposable installations with the jt_ prefix. Never point these tests at production. Use the verified Joomla 6.2.2 archive in .github/workflows/quality.yml. Run from the repository root with PHP 8.3–8.5, Python 3, Node, Composer and PostgreSQL client tools. The GitHub workflow is the executable reference for runner preparation and the MySQL matrix.

Yalnızca jt_ ön ekli, silinebilir test kurulumları kullanın. Canlı site üzerinde çalıştırmayın. İş akışında özeti doğrulanan Joomla 6.2.2 arşivini kullanın. Depo kökünde PHP 8.3–8.5, Python 3, Node, Composer ve PostgreSQL istemci araçları gerekir. GitHub iş akışı MySQL testlerini ve ortam hazırlığını da gösterir.

```sh
composer install --no-plugins
python3 tools/build.py --preview
python3 tests/check.py
php tests/permissions.php /path/to/cms
JT_CMS=/path/to/cms vendor/bin/phpstan analyse --memory-limit=1G
vendor/bin/phpcs --report=summary
(cd dist && sha256sum -c pkg_jtforum-preview.zip.sha256)
```

Set PGHOST, PGUSER, PGPASSWORD and PGDATABASE for each new empty database. Extract Joomla separately for each run. The integration user needs CREATEDB for the restore check. Use a virtual environment for Python. The SMTP capture uses loopback port 1026 only. Port 9101 must be free. JT_EXECUTABLE can specify local Chromium for a single-engine run. JT_AXE may point to axe.min.js.

Her çalıştırmada ayrı boş veritabanı için PGHOST, PGUSER, PGPASSWORD ve PGDATABASE tanımlayın. Joomla’yı ayrı dizinlere çıkarın. Geri yükleme denemesi için CREATEDB izni gerekir. Python sanal ortamı kullanın. Test postaları yalnızca yerel 1026 portunda yakalanır. 9101 portu boş olmalıdır. Tek tarayıcı testinde JT_EXECUTABLE yerel Chromium yolunu, JT_AXE ise axe.min.js yolunu gösterebilir.

```sh
PGDATABASE=jtqa_old bash tests/lifecycle.sh /tmp/old 1.0.1
PGDATABASE=jtqa_previous bash tests/lifecycle.sh /tmp/previous 1.0.20
PGDATABASE=jtqa_21 bash tests/lifecycle.sh /tmp/previous21 1.0.21
PGDATABASE=jtqa_22 bash tests/lifecycle.sh /tmp/previous22 1.0.22
PGDATABASE=jtqa_23 bash tests/lifecycle.sh /tmp/previous23 1.0.23
PGDATABASE=jtqa_110 bash tests/lifecycle.sh /tmp/previous110 1.1.0
PGDATABASE=jtqa_111 bash tests/lifecycle.sh /tmp/previous111 1.1.1
PGDATABASE=jtqa_112 bash tests/lifecycle.sh /tmp/previous112 1.1.2
PGDATABASE=jtqa_120 bash tests/lifecycle.sh /tmp/previous120 1.2.0
pip install playwright aiosmtpd==1.4.6
python -m playwright install --with-deps chromium firefox webkit
PGDATABASE=jtqa_ci JT_BROWSERS="chromium firefox webkit" bash tests/site.sh /tmp/qa
PGDATABASE=jtqa_updates bash tests/site.sh /tmp/updates --updates
PGDATABASE=jtqa_sef bash tests/site.sh /tmp/sef --sef
```

Only `tests/browser.py` runs on all three configured engines. The other browser suites use Chromium. Check full and selected quotes, post navigation, WebP uploads, gallery access and per-format switches. Check both dashboard languages, category-specific options, older choices, draft recovery, website visibility and sidebar tags. The fixture provides Turkish metadata for JT Forum translations only. See the [quality report](QUALITY-REPORT.md#english), [benchmarks](PERFORMANCE.md) and [backup steps](BACKUP-RESTORE.md#english). Delete disposable databases and protected backup directories after testing according to your retention policy.

Üç tarayıcı motorunda da yalnızca `tests/browser.py` çalışır. Diğer tarayıcı testleri Chromium kullanır. Tam ve seçili metin alıntılarını, iletiler arasında gezinmeyi, WebP yüklemeyi, galeriye erişimi ve dosya türü ayarlarını sınayın. Paneli iki dilde kontrol edin. Kategoriye özel seçenekleri, eski kayıtları, taslak kurtarmayı, web sitesi görünürlüğünü ve yan menü etiketlerini denetleyin. Türkçe dil tanımı yalnızca JT Forum çevirileri içindir. [Kalite raporunu](QUALITY-REPORT.md#türkçe), [performans ölçümlerini](PERFORMANCE.md) ve [yedekleme adımlarını](BACKUP-RESTORE.md#türkçe) inceleyin. Deneme veritabanlarını ve korumalı yedekleri saklama politikanıza göre temizleyin.

## Joomla updates / Joomla güncellemeleri

The `--updates` test installs 1.1.0 on a disposable site, uploads 1.2.0 in Atum and checks package registration. It serves the exact current ZIP and changelog over loopback, changing only the feed URLs. It checks discovery, opens the changelog, installs via Extensions Update and compares data, ACL, settings and plugin states. The fresh installation suite also creates, edits and reloads a topic and reply in TinyMCE to check links.

`--updates` testi geçici bir siteye 1.1.0 kurar, Atum üzerinden 1.2.0 paketini yükler ve paket kaydını denetler. Yalnızca akıştaki adresleri değiştirerek güncel ZIP dosyasını ve değişiklik günlüğünü yerel sunucudan sunar. Güncellemeyi bulur, değişiklik günlüğünü açar, Joomla üzerinden yükler ve verileri, izinleri, ayarları ve eklenti durumlarını karşılaştırır. Temiz kurulum testi ayrıca TinyMCE ile bir konu ve yanıt oluşturur, düzenler ve sayfayı yenileyerek bağlantıları sınar.

### Publishing the feed / Akışı yayımlama

Follow the Joomla 6.2 [update server](https://github.com/joomla/Manual/blob/main/versioned_docs/version-6.2/building-extensions/install-update/update-server.md) and [changelog](https://github.com/joomla/Manual/blob/main/versioned_docs/version-6.2/building-extensions/install-update/installation/change-log.md) guides. In the release PR update the feed with the built ZIP digest and prepend a changelog entry. Retain earlier entries for installed versions. Use the release tag in the update feed’s changelog URL so the dialog cannot reuse a cached copy from the previous release. Keep the stable URL in the package manifest.

After main passes CI, create an annotated tag and run `release.yml` on main. After publication, run `bash tools/publish-feed.sh 1.3.0` with the release version from a clean checkout of that tag. The script verifies the anonymous GitHub downloads against the tag and checksum before advancing the dedicated `joomla-updates` branch. Never merge development changes directly into that branch. Compare both public XML URLs from the package manifest with the tag after caches refresh.

Joomla 6.2 kılavuzlarına göre sürüm PR’ında akışa oluşturduğunuz ZIP’in SHA-256 değerini yazın. Eski değişiklik kayıtlarını koruyup yenisini başa ekleyin. Güncelleme penceresinde eski önbellek kaydının kullanılmaması için akıştaki değişiklik günlüğü adresinde sürüm etiketini kullanın. Paket bildirimindeki sabit adresi koruyun. Ana dalın kontrolleri geçince açıklamalı sürüm etiketini oluşturun ve ana dalda `release.yml` iş akışını çalıştırın. Yayımdan sonra etiketin temiz bir kopyasında sürüm numarasıyla `bash tools/publish-feed.sh 1.3.0` komutunu çalıştırın. Betik dosyaları oturum açmadan GitHub’dan indirir, etiketle ve SHA-256 ile karşılaştırır, ardından `joomla-updates` dalını ilerletir. Bu dala geliştirme değişikliklerini doğrudan birleştirmeyin. Önbellek yenilendiğinde paket bildirimindeki iki XML adresini de etiketle karşılaştırın.

## SEF migration / SEF geçişi

Keep the alias DDL in `1.1.2pl1.sql` so existing preview sites skip that step. Both drivers retain the 1.2.0 migration. The current `1.3.0.sql` advances the schema marker without changing tables. On a copy of a preview site, verify that aliases survive and the schema reaches 1.3.0.

The upgrade adds a nullable topic alias and a unique index on `(catid, alias)`. The installer fills missing aliases in transactions of up to 250 topics. Reinstalling resumes incomplete work. Keep the content guard enabled for later category changes. Use a synchronized backup for rollback. The `--sef` suite upgrades 1.1.2, reinstalls the same build and checks that 506 topic aliases remain stable, including a manually saved alias. It tests collision ordering and exercises Atum, Finder, language menus, guest and member access, pagination and login. Turkish language metadata is a test fixture. No full translation pack is installed.

Önizleme kurulumlarında aynı sütunun ikinci kez eklenmesini önlemek için takma adı ekleyen komutlar `1.1.2pl1.sql` dosyasında kalır. Her iki sürücüde de 1.2.0 geçişi korunur. Güncel `1.3.0.sql` tabloları değiştirmeden şema kaydını ilerletir. Önizleme sitesinin bir kopyasında kayıtlı takma adların korunduğunu ve şemanın 1.3.0 olduğunu doğrulayın.

Güncelleme, boş bırakılabilen konu takma adı sütununu ve `(catid, alias)` benzersiz indeksini ekler. Kurucu eksik takma adları en fazla 250 konuluk işlemlerle tamamlar. Yarım kalan işlem paketi yeniden yüklediğinizde devam eder. Kategori değişiklikleri için içerik koruması açık kalmalıdır. Geri dönüşte aynı anda alınan yedekleri birlikte geri yükleyin. `--sef` testi 1.1.2’yi yükseltir ve aynı paketi yeniden kurar. Elle kaydedilen bir takma ad dâhil 506 konunun takma adlarının değişmediğini doğrular. Çakışma sırasını, Atum’u, Akıllı Arama’yı, dil menülerini, ziyaretçi ve üye erişimini, sayfalamayı ve giriş dönüşünü denetler. Türkçe için test dil tanımı kullanılır. Tam çeviri paketi yüklenmez.
