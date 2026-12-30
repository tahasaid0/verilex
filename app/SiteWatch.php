<?php
declare(strict_types=1);
// Site Nöbetçisi: herkese açık aydınlatma sayfalarını düzenli okur, metin değişince sahibine bildirir.
const WATCH_LIMIT=5;
const WATCH_INTERVAL=82800; // 23 saat: günde bir çalışan zamanlanmış görev gün atlamaz.
const WATCH_HISTORY=20;
/** Tablolar 4. şema adımıyla gelir; kurulmamışsa yalnızca bu sayfa kapalıdır, sitenin geri kalanı çalışır. */
function watchReady(): bool {
    try { return (bool)query('SELECT version FROM schema_migrations WHERE version=4')->fetchColumn(); }
    catch(PDOException) { return false; }
}
function watchKinds(): array { return ['first'=>'İlk kayıt','changed'=>'Metin değişti','error'=>'Sayfaya ulaşılamadı','recovered'=>'Sayfa yeniden açıldı']; }
function watchedSites(int $userId): array {
    return query('SELECT w.*,(SELECT COUNT(*) FROM watch_events e WHERE e.site_id=w.id AND e.seen=0) AS unseen FROM watched_sites w WHERE w.user_id=? ORDER BY w.id DESC',[$userId])->fetchAll();
}
function watchUnseen(array $u): int {
    return (int)query('SELECT COUNT(*) FROM watch_events e JOIN watched_sites w ON w.id=e.site_id WHERE w.user_id=? AND e.seen=0',[$u['id']])->fetchColumn();
}
function findWatchedSite(int $id,array $u): array {
    $site=query('SELECT * FROM watched_sites WHERE id=? AND user_id=?',[$id,$u['id']])->fetch();
    if(!$site) throw new DomainException('İzlenen site bulunamadı.');
    return $site;
}
function watchEvent(int $siteId,string $kind,?int $score,string $content,string $detail,bool $seen=false): void {
    query('INSERT INTO watch_events(site_id,kind,score,content,detail,seen,created_at) VALUES(?,?,?,?,?,?,?)',[$siteId,$kind,$score,$content,mb_substr($detail,0,250),(int)$seen,date('c')]);
}
function addWatchedSite(array $u,array $input,?callable $fetch=null): int {
    $raw=trim(inputString($input,'url'));
    // Adres ve alan adı denetimi UrlImport içindedir: iç ağ ve yerel adresler reddedilir.
    $url=$fetch?$raw:UrlImport::validateUrl($raw);
    if(strlen($url)>500) throw new DomainException('Web adresi en fazla 500 karakter olabilir.');
    $hash=hash('sha256',$url);
    if((int)query('SELECT COUNT(*) FROM watched_sites WHERE user_id=?',[$u['id']])->fetchColumn()>=WATCH_LIMIT) throw new DomainException('En fazla '.WATCH_LIMIT.' site izleyebilirsiniz. Yeni site için birini kaldırın.');
    if(query('SELECT id FROM watched_sites WHERE user_id=? AND url_hash=?',[$u['id'],$hash])->fetchColumn()) throw new DomainException('Bu adresi zaten izliyorsunuz.');
    $page=($fetch??[UrlImport::class,'fetch'])($url);
    $text=(string)$page['content'];$score=Analyzer::run($text)['score'];$now=time();
    db()->beginTransaction();
    try {
        query('INSERT INTO watched_sites(user_id,url,url_hash,title,content,content_hash,score,status,last_error,next_check,checked_at,created_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)',
            [$u['id'],$url,$hash,mb_substr((string)$page['title'],0,150),$text,watchHash($text),$score,'ok','',$now+WATCH_INTERVAL,date('c'),date('c')]);
        $id=(int)db()->lastInsertId();watchEvent($id,'first',$score,$text,'',true);db()->commit();return $id;
    } catch(Throwable $ex) {
        db()->rollBack();
        if($ex instanceof PDOException && substr((string)$ex->getCode(),0,2)==='23') throw new DomainException('Bu adresi zaten izliyorsunuz.');
        throw $ex;
    }
}
/** Yalnızca boşluk düzeni değişen sayfalar değişmiş sayılmaz. */
function watchHash(string $text): string { return hash('sha256',trim((string)preg_replace('/\s+/u',' ',$text))); }
/** @return string same|changed|error|recovered|busy */
function checkWatchedSite(array $site,?callable $fetch=null,bool $seen=false): string {
    $id=(int)$site['id'];
    // Aynı anda çalışan zamanlanmış ve elle kontrolden yalnızca biri devam eder.
    $next=max(time()+WATCH_INTERVAL,(int)$site['next_check']+1);
    if(!query('UPDATE watched_sites SET next_check=? WHERE id=? AND next_check=?',[$next,$id,$site['next_check']])->rowCount()) return 'busy';
    try { $page=($fetch??[UrlImport::class,'fetch'])($site['url']); }
    catch(DomainException $ex) {
        query("UPDATE watched_sites SET status='error',last_error=?,checked_at=? WHERE id=?",[mb_substr($ex->getMessage(),0,250),date('c'),$id]);
        if($site['status']!=='error') { watchEvent($id,'error',null,'',$ex->getMessage(),$seen);pruneWatchEvents($id); }
        return 'error';
    }
    $text=(string)$page['content'];$hash=watchHash($text);$changed=$hash!==$site['content_hash'];$score=$changed?Analyzer::run($text)['score']:(int)$site['score'];
    db()->beginTransaction();
    try {
        query("UPDATE watched_sites SET title=?,content=?,content_hash=?,score=?,status='ok',last_error='',checked_at=? WHERE id=?",[mb_substr((string)$page['title'],0,150),$changed?$text:$site['content'],$hash,$score,date('c'),$id]);
        if($changed) watchEvent($id,'changed',$score,$text,'Kapsam skoru '.(int)$site['score'].' → '.$score,$seen);
        elseif($site['status']==='error') watchEvent($id,'recovered',$score,'','',$seen);
        pruneWatchEvents($id);db()->commit();
    } catch(Throwable $ex) { db()->rollBack();throw $ex; }
    return $changed?'changed':($site['status']==='error'?'recovered':'same');
}
function pruneWatchEvents(int $siteId): void {
    $old=query('SELECT id FROM watch_events WHERE site_id=? ORDER BY id DESC LIMIT 1000 OFFSET '.WATCH_HISTORY,[$siteId])->fetchAll(PDO::FETCH_COLUMN);
    foreach($old as $id) query('DELETE FROM watch_events WHERE id=?',[$id]);
}
function removeWatchedSite(array $u,int $id): void { query('DELETE FROM watched_sites WHERE id=?',[findWatchedSite($id,$u)['id']]); }
/** Süresi gelen siteler: bin/watch-sites.php tarafından zamanlanmış görevle çalıştırılır. */
function runWatch(int $limit=20,?callable $fetch=null): array {
    $out=['checked'=>0,'changed'=>0,'error'=>0,'mail'=>0];
    $sites=query('SELECT w.*,u.email,s.verified_at FROM watched_sites w JOIN users u ON u.id=w.user_id LEFT JOIN account_security s ON s.user_id=u.id WHERE w.next_check<=? ORDER BY w.next_check LIMIT '.$limit,[time()])->fetchAll();
    foreach($sites as $site) {
        try { $result=checkWatchedSite($site,$fetch); }
        catch(Throwable $ex) { error_log('[VeriLex] site watch failed type='.get_class($ex));$out['error']++;continue; }
        if($result==='busy') continue;
        $out['checked']++;if($result==='changed') $out['changed']++;if($result==='error') $out['error']++;
        // E-posta yalnızca doğrulanmış adrese gider; kapalıysa uyarı menüde ve sayfada görünür.
        if($result==='changed' && $site['verified_at'] && deliverMail($site['email'],'VeriLex: izlediğiniz metin değişti',"İzlediğiniz sayfanın metni değişti:\n".$site['url']."\n\nFarkları görmek için VeriLex hesabınızda Site Nöbetçisi sayfasını açın.")) $out['mail']++;
    }
    return $out;
}
/** Seçilen değişikliğin önceki ve yeni metni. */
function watchChange(int $siteId,int $eventId): ?array {
    $new=query("SELECT * FROM watch_events WHERE id=? AND site_id=? AND kind='changed'",[$eventId,$siteId])->fetch();
    if(!$new) return null;
    $old=query("SELECT * FROM watch_events WHERE site_id=? AND id<? AND kind IN ('first','changed') ORDER BY id DESC LIMIT 1",[$siteId,$eventId])->fetch();
    return $old?['before'=>$old,'after'=>$new]:null;
}
