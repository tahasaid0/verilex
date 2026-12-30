<?php
declare(strict_types=1);
/** Soru-cevaptan aydınlatma metni taslağı üretir. Yanıtlanmayan bilgi uydurulmaz; form tamamlanmadan taslak oluşmaz. */
final class TextBuilder
{
    /** Hukuki sebepler: KVKK m.5. */
    public static function bases(): array
    {
        return [
            'contract'=>'bir sözleşmenin kurulması veya ifasıyla doğrudan doğruya ilgili olarak veri işlemenin gerekli olması (m.5/2-c)',
            'law'=>'kanunlarda açıkça öngörülmesi (m.5/2-a)',
            'obligation'=>'veri sorumlusunun hukuki yükümlülüklerini yerine getirebilmesi için zorunlu olması (m.5/2-ç)',
            'claim'=>'bir hakkın tesisi, kullanılması veya korunması için veri işlemenin zorunlu olması (m.5/2-e)',
            'interest'=>'ilgili kişinin temel hak ve özgürlüklerine zarar vermemek kaydıyla veri sorumlusunun meşru menfaati için zorunlu olması (m.5/2-f)',
            'consent'=>'ilgili kişinin açık rızası (m.5/1)',
        ];
    }
    public static function baseNames(): array
    {
        return ['contract'=>'Sözleşme','law'=>'Kanunda açıkça öngörülme','obligation'=>'Hukuki yükümlülük','claim'=>'Hakkın korunması','interest'=>'Meşru menfaat','consent'=>'Açık rıza'];
    }
    public static function data(): array
    {
        return [
            'identity'=>['Kimlik','ad, soyad'],
            'contact'=>['İletişim','telefon, e-posta, adres'],
            'transaction'=>['Müşteri işlem','sipariş, talep ve fatura bilgileri'],
            'finance'=>['Finans','ödeme ve banka bilgileri'],
            'security'=>['İşlem güvenliği','IP adresi, giriş kayıtları'],
            'visual'=>['Görsel kayıt','kamera görüntüsü, fotoğraf'],
            'employment'=>['Özlük ve mesleki deneyim','özgeçmiş, çalışma bilgileri'],
            'education'=>['Eğitim','öğrenci ve kurs bilgileri'],
        ];
    }
    /** anahtar => [etiket, metindeki ifade, önerilen hukuki sebep] */
    public static function purposes(): array
    {
        return [
            'order'=>['Sipariş ve teslimat','sipariş ve teslimat süreçlerinin yürütülmesi','contract'],
            'membership'=>['Üyelik','üyelik hesabının oluşturulması ve yönetilmesi','contract'],
            'invoice'=>['Fatura ve muhasebe','fatura düzenlenmesi ve muhasebe işlemlerinin yürütülmesi','obligation'],
            'support'=>['Müşteri hizmetleri','müşteri hizmetleri ile talep ve şikâyet süreçlerinin yürütülmesi','contract'],
            'recruit'=>['İşe alım','işe alım başvurularının değerlendirilmesi','contract'],
            'training'=>['Eğitim ve kayıt','eğitim ve öğrenci kayıt işlemlerinin yürütülmesi','contract'],
            'safety'=>['Ziyaretçi ve bina güvenliği','ziyaretçi güvenliğinin sağlanması','interest'],
            'marketing'=>['Kampanya ve pazarlama','pazarlama ve kampanya iletilerinin gönderilmesi','consent'],
        ];
    }
    public static function channels(): array
    {
        return ['site'=>['İnternet sitesi','internet sitesi'],'app'=>['Mobil uygulama','mobil uygulama'],'mail'=>['E-posta','e-posta'],'phone'=>['Telefon / çağrı merkezi','çağrı merkezi'],
            'paper'=>['Basılı form','fiziki formlar'],'camera'=>['Kamera','güvenlik kamerası'],'cookie'=>['Çerezler','çerezler']];
    }
    public static function recipients(): array
    {
        return [
            'cargo'=>['Kargo şirketleri','kargo şirketlerine','teslimatın sağlanması'],
            'payment'=>['Banka ve ödeme kuruluşları','bankalara ve ödeme hizmet sağlayıcılarına','ödeme işlemlerinin yürütülmesi'],
            'it'=>['Bilişim / hosting firması','bilişim alanındaki hizmet sağlayıcılara','teknik altyapının işletilmesi'],
            'accounting'=>['Mali müşavir','mali müşavirlik hizmet sağlayıcısına','muhasebe işlemlerinin yürütülmesi'],
            'public'=>['Yetkili kamu kurumları','yetkili kamu kurumlarına','hukuki yükümlülüklerin yerine getirilmesi'],
            'partner'=>['İş ortakları','iş ortaklarına','ortak yürütülen hizmetin sunulması'],
        ];
    }
    private static function picked(array $input,string $name,array $allowed): array
    {
        $values=$input[$name]??[];
        if(!is_array($values)) return [];
        return array_values(array_filter(array_keys($allowed),fn($key)=>in_array($key,$values,true)));
    }
    private static function line(array $input,string $name): string
    {
        return trim((string)preg_replace('/\s+/u',' ',inputString($input,$name)));
    }
    private static function join(array $items): string
    {
        if(count($items)<2) return $items[0]??'';
        $last=array_pop($items);return implode(', ',$items).' ve '.$last;
    }
    /** @return array{title:string,sector:string,content:string,checks:string[]} */
    public static function build(array $input): array
    {
        $company=self::line($input,'company');$address=self::line($input,'address');$email=mb_strtolower(self::line($input,'email'));
        $audience=self::line($input,'audience');$sector=inputString($input,'sector');$years=self::line($input,'years');
        if(mb_strlen($company)<3 || mb_strlen($company)>150) throw new DomainException('Şirketin tam unvanını yazın (3–150 karakter).');
        if(mb_strlen($address)<10 || mb_strlen($address)>250) throw new DomainException('Açık adresi yazın (10–250 karakter).');
        if(!filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>190) throw new DomainException('Başvurular için geçerli bir e-posta adresi yazın.');
        if(!in_array($sector,sectors(),true)) throw new DomainException('Geçerli bir sektör seçin.');
        if(!in_array($audience,self::audiences(),true)) throw new DomainException('Metnin kimler için olduğunu seçin.');
        $data=self::picked($input,'data',self::data());$purposes=self::picked($input,'purposes',self::purposes());
        $channels=self::picked($input,'channels',self::channels());$recipients=self::picked($input,'recipients',self::recipients());
        if(!$data) throw new DomainException('Topladığınız en az bir veri türünü seçin.');
        if(!$purposes) throw new DomainException('En az bir işleme amacı seçin.');
        if(!$channels) throw new DomainException('Verileri topladığınız en az bir kanalı seçin.');
        $transfer=inputString($input,'transfer');
        if(!in_array($transfer,['yes','no'],true)) throw new DomainException('Verileri başkalarıyla paylaşıp paylaşmadığınızı seçin.');
        if($transfer==='yes' && !$recipients) throw new DomainException('Verileri paylaştığınız en az bir alıcı grubu seçin.');
        if(!preg_match('/^\d{1,2}$/D',$years) || (int)$years<1 || (int)$years>50) throw new DomainException('Saklama süresini 1–50 yıl arasında yazın.');

        $basis=[];$chosen=is_array($input['basis']??null)?$input['basis']:[];
        foreach($purposes as $key) {
            $value=$chosen[$key]??self::purposes()[$key][2];
            if(!is_string($value) || !isset(self::bases()[$value])) throw new DomainException('Geçerli bir hukuki sebep seçin.');
            $basis[$value][]=self::purposes()[$key][1];
        }
        $dataText=self::join(array_map(fn($k)=>mb_strtolower(str_replace(['İ','I'],['i','ı'],self::data()[$k][0])).' ('.self::data()[$k][1].')',$data));
        $out=[];
        $out[]=mb_strtoupper(str_replace(['i','ı'],['İ','I'],$audience)).' İÇİN KİŞİSEL VERİLERİN İŞLENMESİNE İLİŞKİN AYDINLATMA METNİ';
        $out[]="1. Veri Sorumlusu\nVeri sorumlusu: ".rtrim($company,'.').".\nBu metin, 6698 sayılı Kişisel Verilerin Korunması Kanunu’nun (Kanun) 10. maddesi kapsamında hazırlanmıştır.\nAdres: ".$address;
        $out[]="2. İşlenen Kişisel Veriler\nİşlenen veri türleri şunlardır: ".$dataText.'.';
        $out[]="3. İşleme Amaçları\nKişisel verileriniz aşağıdaki amaçlarla işlenmektedir:\n".implode("\n",array_map(fn($k)=>'- '.self::upper(self::purposes()[$k][1]).' amacıyla işlenir.',$purposes));
        if($transfer==='no') $out[]="4. Aktarım ve Alıcı Grupları\nKişisel verileriniz üçüncü kişilere aktarılmaz.";
        else $out[]="4. Aktarım ve Alıcı Grupları\n".implode("\n",array_map(fn($k)=>'- Kişisel verileriniz '.self::recipients()[$k][2].' amacıyla '.self::recipients()[$k][1].' aktarılır.',$recipients));
        $out[]="5. Toplama Yöntemi\nKişisel verileriniz ".self::join(array_map(fn($k)=>self::channels()[$k][1],$channels)).' aracılığıyla toplanmaktadır.';
        $legal=[];foreach($basis as $key=>$items) $legal[]='- '.self::upper(self::join($items)).' için hukuki sebep: '.self::bases()[$key].'.';
        $out[]="6. Hukuki Sebep\n".implode("\n",$legal);
        $out[]="7. Saklama Süresi\nKişisel verileriniz en fazla ".(int)$years." yıl süreyle saklanır; süre sonunda silinir, yok edilir veya anonim hale getirilir.";
        $out[]="8. Haklarınız\nKanunun 11. maddesi uyarınca veri sorumlusuna başvurarak;\n- kişisel verilerinizin işlenip işlenmediğini öğrenme,\n- işlenmişse buna ilişkin bilgi talep etme,\n- işleme amacını ve verilerin amacına uygun kullanılıp kullanılmadığını öğrenme,\n- yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme,\n- eksik veya yanlış işlenmişse düzeltilmesini isteme,\n- Kanunun 7. maddesindeki şartlar çerçevesinde silinmesini veya yok edilmesini isteme,\n- düzeltme, silme ve yok etme işlemlerinin aktarıldığı üçüncü kişilere bildirilmesini isteme,\n- münhasıran otomatik sistemlerle analiz edilmesi suretiyle aleyhinize bir sonucun ortaya çıkmasına itiraz etme,\n- Kanuna aykırı işleme sebebiyle zarara uğramanız hâlinde zararın giderilmesini talep etme\nhaklarına sahipsiniz.";
        $out[]="9. Başvuru Yöntemi\nBaşvurularınızı ".$email." adresine veya yukarıdaki posta adresine iletebilirsiniz.\nTalebiniz, niteliğine göre en kısa sürede ve en geç otuz gün içinde sonuçlandırılır.";

        $checks=['Seçimleriniz şirketinizdeki gerçek uygulamayla birebir aynı mı?','Saklama süresi, mevzuattaki zorunlu sürelerle uyumlu mu? Farklı veriler için farklı süre gerekebilir.',
            'Yurt dışında sunucu veya hizmet kullanıyorsanız Kanunun 9. maddesine göre yurt dışı aktarımı ayrıca ekleyin.',
            'Sağlık, din, biyometrik veri gibi özel nitelikli veriler bu araçta yoktur; işliyorsanız uzmana danışın.'];
        if(isset($basis['consent'])) $checks[]='Açık rızayı aydınlatma metninden ayrı alın; “okudum” kutusu rıza yerine geçmez.';
        if($transfer==='no') $checks[]='“Aktarılmaz” ifadesini kontrol edin: hosting, kargo, mali müşavir ve banka da alıcı sayılabilir.';
        return ['title'=>mb_substr($company,0,120).' · Aydınlatma metni','sector'=>$sector,'content'=>implode("\n\n",$out),'checks'=>$checks];
    }
    public static function audiences(): array { return ['Müşteriler','Üyeler','Çalışan adayları','Öğrenciler','Ziyaretçiler']; }
    private static function upper(string $text): string
    {
        $first=mb_substr($text,0,1);
        return ($first==='i'?'İ':mb_strtoupper($first)).mb_substr($text,1);
    }
}
