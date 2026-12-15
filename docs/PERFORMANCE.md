# PostgreSQL model benchmarks / PostgreSQL model ölçümleri

Joomla 6.2.2, PHP 8.4.27, PostgreSQL 17, local Unix socket, four CPU quota and 32 GiB memory limit. Each case ran once for warm-up and five times for measurement. Values are medians in milliseconds. SQL times are Joomla DebugMonitor intervals. Model time excludes full HTTP rendering. Samples are insufficient for stable tail percentiles.

Yerel Unix soketi, dört işlemci kotası ve 32 GiB bellek sınırı kullanıldı. Her işlem bir ısınma ve beş ölçüm turundan geçti. Değerler milisaniye cinsinden ortancadır. SQL süresi Joomla DebugMonitor aralıklarını gösterir. Model ölçümü HTTP sayfa oluşturmayı içermez. Bu örnek sayısından güvenilir P95 veya P99 çıkarılamaz.

Use a new empty jtbench database, jt_ prefix and fresh package 1.0.20. Run the following, upgrade to 1.0.21 and repeat just the PHP command. Repeat with n=1000 on another database. Never seed an operational installation.

Yeni ve boş bir jtbench veritabanında jt_ ön ekiyle 1.0.20 kurun. Aşağıdaki komutları çalıştırın. 1.0.21’e yükseltip yalnızca PHP komutunu yineleyin. Ayrı bir veritabanında n=1000 ile tekrarlayın. Canlı kurulumda yapay veri oluşturmayın.

```sh
psql -d jtbench100000 -v n=100000 -f tests/scale.sql
php tests/benchmark.php /path/to/cms 5
```

100,000 users, topics, subscriptions and queued items each. 1,000,000 replies, ten categories, one 10,000-reply thread.

| Case | Queries | SQL 1.0.20 | SQL 1.0.21 | Model 1.0.20 | Model 1.0.21 |
|---|---:|---:|---:|---:|---:|
| Home | 2 | 3615.8 | 1188.5 | 3616.6 | 1189.8 |
| Directory | 1 | 797.9 | 600.7 | 798.6 | 601.9 |
| Latest | 1 | 2583.9 | 969.9 | 2584.4 | 970.7 |
| One category | 1 | 203.3 | 204.7 | 203.6 | 205.2 |
| Solved | 1 | 172.6 | 179.9 | 172.9 | 180.1 |
| Popular | 1 | 2903.3 | 845.2 | 2905.5 | 847.4 |
| First page | 4 | 3.6 | 2.9 | 4.6 | 3.6 |
| Last page | 4 | 5.9 | 10.5 | 7.2 | 11.4 |

Peak PHP bytes across cases were 8,083,640 and 8,083,368 respectively. On 1,000 topics with all 10,000 replies in one topic, home medians were 732.7 and 48.8 ms. Only broad sort queries changed. Cache, query planning and machine load affect all figures. The last page was slower in the second run. Large aggregate scans remain expensive.

PHP bellek zirvesi sırasıyla 8.083.640 ve 8.083.368 bayttı. 1.000 konu ve tek konuda 10.000 yanıtla ana sayfa ortancaları 732,7 ve 48,8 ms oldu. Yalnızca geniş sıralama sorguları değişti. Önbellek, sorgu planları ve sistem yükü sonuçları etkiler. İkinci ölçümde son sayfa yavaşladı. Büyük toplama sorgularının maliyeti hâlâ yüksektir.

## Additional measurements / Ek ölçümler

On the large site with SEF off, serve Joomla at 127.0.0.1:9110 and run `python3 tests/latency.py`. Six sequential HTTP requests per path including one warm-up, no subresources. Responses include the Cassiopeia template. Run `php tests/benchmark.php /path/to/cms 100 first last dashboard` for the separate warm model sample.

Büyük test sitesini SEF kapalıyken 127.0.0.1:9110 adresinde çalıştırın. Her yol için biri ısınma olmak üzere altı sıralı HTTP isteği yapıldı. Cassiopeia sayfası ölçüme dâhil, bağımlı dosyalar hariçtir. Yüz tekrarlı model denemesi ayrı ölçüldü.

| HTTP GET | P50 ms |
|---|---:|
| Home | 1713.0 |
| Category | 494.5 |
| Directory | 838.9 |
| Popular | 865.5 |
| Latest | 863.4 |
| Solved | 316.8 |
| First | 201.7 |
| Accepted reply on last page | 187.1 |

| Warm model, 100 samples | Queries | P50 ms | P95 ms | P99 ms |
|---|---:|---:|---:|---:|
| First page | 4 | 3.979 | 17.787 | 21.933 |
| Last page | 4 | 8.203 | 22.783 | 92.004 |
| Dashboard legacy file count | 1 | 0.203 | 0.555 | 0.898 |

With the disposable jtbench database selected in PGDATABASE, configure Joomla SMTP at 127.0.0.1 port 1026 without authentication or TLS, then run `python3 tests/mail_batch.py /path/to/cms`. This modifies the test ACL, enables mail and consumes a batch. A single batch from 100,000 pending entries delivered 50 individual messages to the loopback sink in 3,040.38 ms with 611 database calls and 14,975,888 peak PHP bytes. This is not an end-to-end throughput forecast.

PGDATABASE ile geçici jtbench veritabanını seçin. Joomla SMTP ayarını yalnızca yerel 127.0.0.1 adresinde 1026 portuna, kimlik doğrulama ve TLS olmadan yapılandırın. Test izinleri değiştirir, postayı açar ve bir grup iletiyi işler. 100.000 bekleyen kayıttan 50 ayrı ileti yerel yakalayıcıya 3.040,38 ms içinde teslim edildi. 611 veritabanı çağrısı ve 14.975.888 bayt PHP bellek zirvesi ölçüldü. Bu sonuç canlı sunucu kapasitesini göstermez.

## 1.0.22 vs v1.0.21

Joomla 6.2.2, PHP 8.4.27, PostgreSQL 17.12, same local socket and 100,000-topic scale database above, same PHP development server on loopback, SEF off. The two Joomla trees had identical settings. The 1.0.22 measurements used the final PHP queries before the last CSS-only visibility and contrast adjustments. Four rounds alternated version order (AB, BA, AB, BA). Run these commands per version in each round, with the matching installation served at 127.0.0.1:9110 for HTTP.

Aynı makinede aynı ayarlarla iki Joomla kurulumu ve yukarıdaki 100.000 konu, 1.000.000 yanıt içeren PostgreSQL veritabanı kullanıldı. Son CSS düzenlemelerinden önce ölçülen PHP sorguları yayımlananlarla aynıdır. Sürüm sırası dört turda dönüşümlü olarak değiştirildi. Her turda ilgili kurulumu aşağıdaki komutlarla ölçün.

```sh
php tests/benchmark.php /path/to/cms 3 home
php tests/benchmark.php /path/to/cms 25 first last
python3 tests/latency.py home solution
```

Discard one warm-up per case per round. Pool the remaining samples per version. Medians in ms, nearest-rank P95/P99 for the 100-sample cases. HTTP includes template output without subresources. SQL is the Joomla DebugMonitor interval. Model times do not include HTTP.

Her tur ve işlemde bir ısınma ölçümü dışarıda bırakıldı. Kalan ölçümler sürüm bazında birleştirildi. Süreler milisaniye cinsinden ortancalardır. 100 örnekli ölçümlerde P95 ve P99 için en yakın sıra yöntemi kullanıldı. HTTP, bağımlı dosyalar hariç şablonu içerir. SQL sütunları Joomla DebugMonitor süreleridir.

| Case | n | Queries | SQL 21 → 22 | P50 21 → 22 | Δ ms | Δ % | P95 21 → 22 | P99 21 → 22 |
|---|---:|---:|---|---|---:|---:|---|---|
| Home model | 12 | 2 | 2106.709 → 1689.302 | 2117.294 → 1694.604 | -422.690 | -19.96 | — | — |
| First model | 100 | 4 | 5.104 → 4.348 | 6.733 → 6.513 | -0.220 | -3.27 | 15.909 → 18.188 | 20.406 → 21.594 |
| Last model | 100 | 4 | 12.508 → 5.432 | 14.736 → 6.320 | -8.416 | -57.11 | 32.248 → 19.256 | 44.282 → 26.716 |
| Home HTTP | 20 | — | — | 2141.16 → 2097.21 | -43.95 | -2.05 | — | — |
| Solution HTTP | 20 | — | — | 309.31 → 282.17 | -27.14 | -8.77 | — | — |

Peak model PHP bytes were 8,085,640 and 8,082,360. Home HTTP samples ranged from 1494.97–3383.08 to 1182.80–6586.12 ms. The difference in HTTP medians is small relative to this noise. First-page tail latency rose. No production throughput claim follows.

The old plan sorted 10,000 rows including bodies to skip 9,950. A trial joining a page of IDs back to the posts table was inconsistent in the full model and was discarded. The selected query finds the preceding published ID in the existing topic/state/id index, then fetches the next 51 published rows. It still traverses skipped index entries. The homepage query avoids COUNT(DISTINCT) over joined replies by counting published topics and replies separately in one SQL statement. Broad activity sorting still reads a large number of rows.

Modelde PHP bellek zirvesi 8.085.640 ve 8.082.360 bayttı. Ana sayfanın HTTP süreleri sırasıyla 1.494,97–3.383,08 ve 1.182,80–6.586,12 ms aralığındaydı. Ortancalar arasındaki fark dalgalanmaya göre küçüktür. İlk sayfanın P95 ve P99 değerleri yükseldi. Canlı trafik kapasitesi ölçülmedi.

Eski plan 9.950 satırı geçmek için gövdeleriyle birlikte 10.000 satır sıralıyordu. Kimlikleri tekrar tabloyla birleştiren ilk deneme modelde tutarlı sonuç vermedi. Seçilen sorgu mevcut indeksten sayfanın öncesindeki son yayımlanmış yanıt kimliğini bulur, ardından en fazla 51 görünür yanıtı getirir. Atlanan indeks kayıtları hâlâ taranır. Ana sayfada konu ve yanıtlar aynı SQL komutu içinde ayrı sayılır. Geniş etkinlik sıralamalarının maliyeti hâlâ yüksektir.
