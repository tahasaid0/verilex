# Site Nöbetçisi kurulumu

Site Nöbetçisi iki yeni tablo kullanır (4. şema adımı). Tablolar kurulmadan yalnızca bu sayfa kapalıdır; sitenin diğer bölümleri çalışır.

1. Veritabanını yedekleyin.
2. `upgrade.php` sayfasını açıp yönetici hesabıyla güncellemeyi uygulayın.
3. Otomatik kontrol için cPanel Cron Jobs üzerinden her saat başı şu komutu çalıştırın (PHP yolunu ve dizini hostinge göre uyarlayın):

```cron
0 * * * * /PHP_8_3_CLI_YOLU /UYGULAMA_YOLU/bin/watch-sites.php
```

Her site yaklaşık günde bir kontrol edilir; saatlik görev yalnızca süresi gelenleri okur. Görev kurulmazsa siteler kendiliğinden kontrol edilmez, “Şimdi kontrol et” düğmesi yine çalışır.

E-posta uyarısı yalnızca e-posta hizmeti etkinse ve kullanıcının adresi doğrulanmışsa gönderilir. Menüdeki uyarı sayısı her durumda görünür.

Metni JavaScript ile yüklenen veya otomatik erişimi engelleyen siteler okunamaz. Tarih gibi sürekli değişen içerik barındıran sayfalar gereksiz uyarı üretebilir.
