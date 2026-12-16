# Contributing / Katkı

Use a disposable Joomla 6.2.2 site, PHP 8.3–8.5, Node.js and Python 3. Run from the checkout. Stage new source paths before building because the builder reads tracked files.

Yalıtılmış bir Joomla 6.2.2 sitesi, PHP 8.3–8.5, Node.js ve Python 3 kullanın. Komutları depo kökünde çalıştırın. Paketleme aracı Git’in izlediği dosyaları okuduğu için yeni kaynakları önce Git’e ekleyin.

```sh
python3 tools/build.py --preview
python3 tests/check.py
php tests/permissions.php /path/to/joomla
(cd dist && sha256sum -c pkg_jtforum-preview.zip.sha256)
```

Install with Joomla’s extension installer. Test a clean site and direct upgrades from 1.0.1, 1.0.20–1.0.23, 1.1.0, 1.1.1, 1.1.2 and 1.2.0 with seeded content on both SQL drivers. Check guest, member and moderator access, both languages, keyboard navigation and small screens. Submit a focused PR with reproduction steps, test evidence and rollback guidance.

Joomla eklenti yöneticisini kullanın. Her iki SQL sürücüsünde temiz kurulumu ve örnek içerikle 1.0.1, 1.0.20–1.0.23, 1.1.0, 1.1.1, 1.1.2 ve 1.2.0 sürümlerinden doğrudan güncellemeyi sınayın. Ziyaretçi, üye ve moderatör erişimini, iki dili, klavye kullanımını ve küçük ekranları kontrol edin. Çekme isteğine sorunu tekrarlama adımlarını, test sonuçlarını ve geri dönüş yöntemini ekleyin.
