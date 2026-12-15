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
