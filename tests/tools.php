<?php
declare(strict_types=1);
// Metin Oluşturucu, KVKK Akademi içeriği ve Site Nöbetçisi. Ağ erişimi kullanılmaz.
$path=tempnam(sys_get_temp_dir(),'verilex-tools-');putenv('KVKK_TEST_DB='.$path);
putenv('MAIL_ENABLED=1');putenv('MAIL_FROM=sender@example.test');putenv('MAIL_TEST_OUTBOX='.$path.'.mail');
if(getenv('DB_DRIVER')==='mysql' && !str_starts_with(getenv('DB_NAME')?:'','verilex_test_')) exit('Disposable database required.');
require __DIR__.'/../app/bootstrap.php';$checks=0;
function check(bool $value,string $label): void {global $checks;if(!$value)throw new RuntimeException($label);$checks++;echo 'PASS: '.$label.PHP_EOL;}
function rejects(callable $run,string $label): void {try {$run();} catch(DomainException) {check(true,$label);return;} check(false,$label);}
try {
 $input=['company'=>'Deniz Kitabevi Ltd. Şti.','address'=>'Örnek Mahallesi No:2 İzmir','email'=>'kvkk@deniz.test','audience'=>'Müşteriler','sector'=>'E-ticaret','years'=>'10',
  'data'=>['identity','contact'],'purposes'=>['order','invoice'],'channels'=>['site'],'transfer'=>'yes','recipients'=>['cargo']];
 $draft=TextBuilder::build($input);$result=Analyzer::run($draft['content']);
 check($result['score']===100 && !array_filter($result['criteria'],fn($c)=>$c['status']!=='found'),'Tam yanıtlanan taslak sekiz kontrolü karşılar');
 check(!str_contains($draft['content'],'mali müşavir') && !str_contains($draft['content'],'pazarlama'),'Seçilmeyen bilgi metne eklenmez');
 check(str_contains($draft['content'],'en fazla 10 yıl') && !str_contains($draft['content'],'..'),'Süre yazılır ve noktalama bozulmaz');
 check(str_contains(TextBuilder::build(['basis'=>['order'=>'consent']]+$input)['content'],'açık rızası'),'Seçilen hukuki sebep kullanılır');
 check(str_contains(TextBuilder::build(['transfer'=>'no']+$input)['content'],'aktarılmaz') && !str_contains(TextBuilder::build(['transfer'=>'no']+$input)['content'],'kargo'),'Aktarım yok seçimi alıcıları yazmaz');
 foreach(['company'=>'','email'=>'x','years'=>'0','data'=>[],'purposes'=>'order','channels'=>['bilinmeyen'],'transfer'=>'','recipients'=>[],'audience'=>'x','basis'=>['order'=>['x']],'sector'=>['x']] as $key=>$bad) rejects(fn()=>TextBuilder::build([$key=>$bad]+$input),'Geçersiz alan reddedilir: '.$key);

 $academy=require ROOT.'/app/academy.php';
 check(count($academy['lessons'])===5 && count($academy['quiz'])===10 && $academy['pass']<=10,'Akademi 5 ders ve 10 soru içerir');
 check(!array_filter($academy['quiz'],fn($q)=>!isset($q['options'][$q['answer']]) || count(array_unique($q['options']))!==3 || $q['why']===''),'Her sorunun geçerli yanıtı ve açıklaması var');

 Database::migrate();
 foreach(['a','b'] as $n) query('INSERT INTO users(name,email,password,role,created_at) VALUES(?,?,?,?,?)',[$n,$n.'@test.invalid','x','user',date('c')]);
 $a=query('SELECT * FROM users WHERE id=1')->fetch();$b=query('SELECT * FROM users WHERE id=2')->fetch();securityState(1);securityState(2);
 query('UPDATE account_security SET verified_at=? WHERE user_id=1',[date('c')]);
 $body=(require ROOT.'/app/samples.php')[1]['content'];$down=false;
 $fetch=function() use(&$body,&$down) {if($down) throw new DomainException('Web sayfası açılamadı (HTTP 500).');return ['title'=>'Sayfa','content'=>$body];};
 $id=addWatchedSite($a,['url'=>'https://site.test/kvkk'],$fetch);$load=fn()=>findWatchedSite($id,$a);
 check($id>0 && watchUnseen($a)===0,'İlk kayıt uyarı üretmez');
 rejects(fn()=>addWatchedSite($a,['url'=>'https://site.test/kvkk'],$fetch),'Aynı adres iki kez eklenmez');
 rejects(fn()=>findWatchedSite($id,$b),'Başka kullanıcının sitesi okunamaz');rejects(fn()=>removeWatchedSite($b,$id),'Başka kullanıcının sitesi silinemez');
 foreach(['http://127.0.0.1/','http://localhost/','http://192.168.1.1/','file:///etc/passwd'] as $bad) rejects(fn()=>addWatchedSite($a,['url'=>$bad]),'İç adres reddedilir: '.$bad);
 check(runWatch(20,$fetch)['checked']===0,'Süresi gelmeyen site kontrol edilmez');
 $body=str_replace(' ',"  ",$body);check(checkWatchedSite($load(),$fetch)==='same','Yalnızca boşluk farkı değişiklik sayılmaz');
 $stale=$load();$body.=' Kanunun 11. maddesi uyarınca bilgi talep etme ve silinmesini isteme haklarınız vardır.';
 query('UPDATE watched_sites SET next_check=0');$run=runWatch(20,$fetch);
 check($run['changed']===1 && $run['mail']===1 && watchUnseen($a)===1 && watchUnseen($b)===0,'Değişiklik yalnızca sahibine bildirilir');
 check(!str_contains((string)file_get_contents($path.'.mail'),'Bulut'),'E-postaya sayfa metni yazılmaz');
 check(checkWatchedSite($stale,$fetch)==='busy','Eski kopyayla ikinci kontrol çalışmaz');
 $event=(int)query("SELECT id FROM watch_events WHERE kind='changed'")->fetchColumn();$change=watchChange($id,$event);
 check(count(array_filter(sentenceDiff($change['before']['content'],$change['after']['content'])['after'],fn($p)=>str_contains($p['text'],'11. ') || $p['changed']))>0,'Önceki ve yeni metin karşılaştırılır');
 $down=true;check(checkWatchedSite($load(),$fetch)==='error' && checkWatchedSite($load(),$fetch)==='error','Erişim hatası yakalanır');
 check((int)query("SELECT COUNT(*) FROM watch_events WHERE kind='error'")->fetchColumn()===1 && $load()['content']!=='','Süren hata tek uyarı üretir, metin korunur');
 $down=false;check(checkWatchedSite($load(),$fetch)==='recovered','Sayfanın geri gelmesi kaydedilir');
 for($i=0;$i<25;$i++) {$body.=' Ek cümle '.$i.'.';checkWatchedSite($load(),$fetch);}
 check((int)query('SELECT COUNT(*) FROM watch_events WHERE site_id=?',[$id])->fetchColumn()===WATCH_HISTORY,'Geçmiş sınırlanır');
 for($i=0;$i<4;$i++) addWatchedSite($a,['url'=>'https://site.test/'.$i],$fetch);
 rejects(fn()=>addWatchedSite($a,['url'=>'https://site.test/fazla'],$fetch),'Site sayısı sınırlanır');
 query('DELETE FROM users WHERE id=1');check((int)query('SELECT COUNT(*) FROM watch_events')->fetchColumn()===0,'Hesap silinince izleme kayıtları silinir');
 db()->exec('DROP TABLE watch_events');db()->exec('DROP TABLE watched_sites');query('DELETE FROM schema_migrations WHERE version=4');
 check(schemaReady() && !watchReady(),'Nöbetçi kurulmamışken site çalışmaya devam eder');Database::migrate();check(watchReady(),'Güncelleme nöbetçiyi açar');
 echo "\n$checks araç kontrolü başarılı.\n";
} finally {@unlink($path);@unlink($path.'.mail');}
