<?php
// KVKK Akademi içeriği. Bilgilendirme amaçlıdır; dayanak maddeler ders sonunda gösterilir.
return [
 'pass'=>7,
 'lessons'=>[
  ['title'=>'Kişisel veri nedir?','minutes'=>2,'basis'=>'KVKK m.3 ve m.6',
   'body'=>['Kimliği belirli veya belirlenebilir bir gerçek kişiye ilişkin her türlü bilgi kişisel veridir. Ad ve telefon kadar, bir kişiyle ilişkilendirilebilen IP adresi veya kamera görüntüsü de buna girer.','Sağlık, din, biyometrik veri ve ceza mahkûmiyeti gibi bazı veriler “özel nitelikli” sayılır. Bunların işlenmesi daha sıkı şartlara bağlıdır.'],
   'example'=>'“Ayşe Y., 0555…” kişisel veridir. “Bu ay 40 sipariş aldık” ise tek başına kimseyi göstermediği için kişisel veri değildir.'],
  ['title'=>'Veri sorumlusu kimdir?','minutes'=>2,'basis'=>'KVKK m.3 ve m.12',
   'body'=>['Verinin neden ve nasıl işleneceğine karar veren kişi veya kuruluş veri sorumlusudur. Çoğu zaman bu, şirketin kendisidir.','Onun adına veri işleyen dış firmalara “veri işleyen” denir. Barındırma hizmeti buna örnektir. Bir firmayla çalışmak, veri sorumlusunun yükümlülüklerini ortadan kaldırmaz.'],
   'example'=>'Müşteri listesini tutan mağaza veri sorumlusu, listeyi mağaza adına saklayan sunucu firması veri işleyendir.'],
  ['title'=>'Aydınlatma metninde ne olmalı?','minutes'=>3,'basis'=>'KVKK m.10',
   'body'=>['Veri toplanırken kişiye beş şey söylenir: veri sorumlusunun kimliği, işleme amacı, verinin kime ve neden aktarılabileceği, toplama yöntemi ile hukuki sebep ve kişinin hakları.','“Hizmetimizi geliştirmek için” gibi genel ifadeler yerine “siparişinizi teslim etmek için” gibi somut amaçlar yazın.'],
   'example'=>'VeriLex’in altı çekirdek kontrolü bu başlıklara dayanır. Kendi metninizi Genel bakış sayfasında deneyebilirsiniz.'],
  ['title'=>'Açık rıza ile aydınlatma aynı şey mi?','minutes'=>2,'basis'=>'KVKK m.3, m.5 ve m.10',
   'body'=>['Hayır. Aydınlatma bilgi vermektir ve kişinin onayına bağlı değildir. Açık rıza ise belirli bir konuda, bilgilendirmeye dayanan ve özgür iradeyle verilen onaydır.','Her işleme için rıza gerekmez. Sözleşmenin ifası veya hukuki yükümlülük gibi başka sebepler varsa rıza istemek yanıltıcı olabilir. İki süreci ayrı yürütün.'],
   'example'=>'“Metni okuyarak rıza vermiş sayılırsınız” cümlesi yanlıştır; okumak rıza vermek değildir.'],
  ['title'=>'Haklar, başvuru ve ihlal','minutes'=>3,'basis'=>'KVKK m.11, m.12 ve m.13; Kurul’un 24.01.2019 tarihli ve 2019/10 sayılı kararı',
   'body'=>['Kişi; verisinin işlenip işlenmediğini öğrenme, düzeltilmesini veya şartları oluştuğunda silinmesini isteme gibi haklara sahiptir. Başvuru en kısa sürede ve en geç 30 gün içinde sonuçlandırılır.','Veriler başkalarının eline geçerse durum öğrenildikten sonra gecikmeksizin ve en geç 72 saat içinde Kurula bildirilir. Etkilenen kişilere de makul olan en kısa sürede haber verilir.'],
   'example'=>'Müşteri 1 Mart’ta başvurduysa yanıtı son güne bırakmadan, en geç 31 Mart’a kadar verin.'],
 ],
 // Doğru yanıt: options dizisindeki sıra (0'dan başlar).
 'quiz'=>[
  ['q'=>'Hangisi tek başına kişisel veri değildir?','options'=>['Bir müşterinin telefon numarası','Aylık toplam sipariş sayısı','Bir çalışanın fotoğrafı'],'answer'=>1,'why'=>'Toplam sayı belirli bir kişiyi göstermez.'],
  ['q'=>'Hangisi özel nitelikli kişisel veridir?','options'=>['E-posta adresi','Sipariş numarası','Sağlık bilgisi'],'answer'=>2,'why'=>'Sağlık verisi KVKK m.6’da sayılır.'],
  ['q'=>'Veri sorumlusu kimdir?','options'=>['İşleme amacını ve yöntemini belirleyen','Yalnızca bilgisayarları onaran','Verisi işlenen kişi'],'answer'=>0,'why'=>'Kararı veren kişi veya kuruluş veri sorumlusudur.'],
  ['q'=>'Mağaza adına müşteri listesini saklayan sunucu firması genellikle nedir?','options'=>['İlgili kişi','Veri işleyen','Kurul'],'answer'=>1,'why'=>'Veri sorumlusunun adına ve onun yetkisiyle işler.'],
  ['q'=>'Hangisi aydınlatma metninde bulunması gereken bir bilgidir?','options'=>['Şirketin yıllık cirosu','Çalışan sayısı','İşleme amacı'],'answer'=>2,'why'=>'İşleme amacı KVKK m.10’da sayılır.'],
  ['q'=>'Hangi amaç ifadesi daha uygundur?','options'=>['Siparişinizi teslim etmek','Her türlü amaçla kullanmak','Gerekli görülen işler'],'answer'=>0,'why'=>'Amaç belirli ve açık olmalıdır.'],
  ['q'=>'Aydınlatma metnini okumak rıza vermek anlamına gelir mi?','options'=>['Evet, her zaman','Hayır, ayrı süreçlerdir','Yalnızca internette'],'answer'=>1,'why'=>'Aydınlatma bilgi vermektir, rıza ayrı alınır.'],
  ['q'=>'Hangisi açık rızanın bir unsurudur?','options'=>['Sessiz kalmak','Önceden işaretli kutu','Özgür iradeyle açıklanmak'],'answer'=>2,'why'=>'Rıza belirli konuda, bilgilendirmeye dayalı ve özgür iradeyle açıklanır.'],
  ['q'=>'İlgili kişinin başvurusu en geç kaç günde sonuçlandırılır?','options'=>['30 gün','60 gün','90 gün'],'answer'=>0,'why'=>'KVKK m.13: en kısa sürede ve en geç otuz gün.'],
  ['q'=>'Veri ihlali öğrenildikten sonra Kurula en geç ne zaman bildirilir?','options'=>['24 saat','72 saat','30 gün'],'answer'=>1,'why'=>'Kurul’un 2019/10 sayılı kararı süreyi 72 saat olarak yorumlar.'],
 ],
];
