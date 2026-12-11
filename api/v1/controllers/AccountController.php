<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class AccountController {
    private static function residentRow() { $u=require_role(['resident']); $pdo=db(); $s=$pdo->prepare('SELECT r.*, u.full_name,u.mobile,u.email,u.profile_photo_path,d.name division_name,z.name zone_name FROM residents r JOIN users u ON u.id=r.user_id LEFT JOIN divisions d ON d.id=r.division_id LEFT JOIN zones z ON z.id=r.zone_id WHERE r.user_id=?'); $s->execute([$u['id']]); $r=$s->fetch(); if(!$r) json_error('not_found','Resident not found',404); return $r; }

    public static function me(): void { $r=self::residentRow(); $pdo=db(); $bal=$pdo->prepare('SELECT COALESCE(SUM(points),0) FROM points_transactions WHERE resident_id=?'); $bal->execute([$r['id']]); $r['points_balance']=(int)$bal->fetchColumn(); json_response(['item'=>$r]); }

    public static function updateMe(): void {
        $r=self::residentRow(); $d=read_json_body(); $pdo=db();
        $name=trim((string)($d['full_name'] ?? $r['full_name']));
        $email=trim((string)($d['email'] ?? ($r['email'] ?? '')));
        $householdType = isset($d['household_type']) ? trim((string)$d['household_type']) : $r['household_type'];
        $householdSize = isset($d['household_size']) && $d['household_size']!=='' ? (int)$d['household_size'] : null;
        $lang = ($d['preferred_language'] ?? $r['preferred_language']) === 'lug' ? 'lug' : 'en';
        if($name==='') json_error('validation_error','Full name required.',422);
        if($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) json_error('validation_error','Invalid email.',422);
        $pdo->prepare('UPDATE users SET full_name=?, email=? WHERE id=?')->execute([$name,$email?:null,$r['user_id']]);
        $pdo->prepare('UPDATE residents SET household_type=?, household_size=?, preferred_language=? WHERE id=?')->execute([$householdType,$householdSize,$lang,$r['id']]);
        $_SESSION['locale']=$lang;
        json_response(['ok'=>true]);
    }

    public static function uploadPhoto(): void {
        $r=self::residentRow(); if(empty($_FILES['photo']) || $_FILES['photo']['error']!==UPLOAD_ERR_OK) json_error('validation_error','Photo required.',422);
        $f=$_FILES['photo']; if($f['size']>2*1024*1024) json_error('validation_error','Max 2MB.',422);
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
        if(!$ext) json_error('validation_error','Only JPG/PNG/WEBP.',422);
        $dir=dirname(__DIR__,3).'/uploads/profiles'; if(!is_dir($dir)) mkdir($dir,0775,true);
        $name='profile-'.$r['user_id'].'-'.bin2hex(random_bytes(4)).'.'.$ext;
        if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)) json_error('server_error','Upload failed.',500);
        $rel='/uploads/profiles/'.$name; db()->prepare('UPDATE users SET profile_photo_path=? WHERE id=?')->execute([$rel,$r['user_id']]);
        json_response(['ok'=>true,'path'=>$rel]);
    }

    public static function changeMobile(): void {
        if((getenv('APP_ENV')?:'production')==='production') json_error('integration_unavailable','SMS delivery is not configured. Contact the administrator before changing your mobile number.',503);
        $r=self::residentRow(); $d=read_json_body(); require_fields($d,['new_mobile']); $mobile=normalize_mobile((string)$d['new_mobile']);
        if(!valid_mobile($mobile)) json_error('validation_error','Invalid mobile.',422);
        $pdo=db(); $exists=$pdo->prepare('SELECT id FROM users WHERE mobile=? AND id<>?'); $exists->execute([$mobile,$r['user_id']]); if($exists->fetch()) json_error('conflict','Mobile already in use.',422);
        $recent=$pdo->prepare("SELECT COUNT(*) FROM otp_codes WHERE user_id=? AND purpose='mobile_change' AND created_at>DATE_SUB(NOW(),INTERVAL 10 MINUTE)"); $recent->execute([$r['user_id']]);
        if((int)$recent->fetchColumn()>=3) json_error('rate_limited','Too many verification requests. Try again later.',429);
        $code=(string)random_int(100000,999999);
        $pdo->prepare('INSERT INTO otp_codes (mobile,user_id,purpose,code_hash,expires_at) VALUES (?,?,?,?,?)')->execute([$mobile,$r['user_id'],'mobile_change',password_hash($code,PASSWORD_DEFAULT),(new DateTime('+10 minutes'))->format('Y-m-d H:i:s')]);
        if((getenv('APP_ENV')?:'production')!=='production') $_SESSION['dev_last_otp']['mobile_change'][$mobile]=$code;
        $response=['ok'=>true,'message'=>'Verification request recorded. SMS delivery requires a configured provider.'];
        if((getenv('APP_ENV')?:'production')!=='production') $response['dev_otp']=$code;
        json_response($response);
    }
    public static function verifyMobileChange(): void {
        $r=self::residentRow(); $d=read_json_body(); require_fields($d,['new_mobile','otp']); $mobile=normalize_mobile((string)$d['new_mobile']); $otp=trim((string)$d['otp']);
        if(!valid_mobile($mobile)||!preg_match('/^\d{6}$/',$otp)) json_error('validation_error','Invalid mobile or OTP.',422);
        $pdo=db(); $pdo->beginTransaction();
        try {
            $s=$pdo->prepare("SELECT * FROM otp_codes WHERE mobile=? AND user_id=? AND purpose='mobile_change' AND consumed_at IS NULL ORDER BY id DESC LIMIT 1 FOR UPDATE");
            $s->execute([$mobile,$r['user_id']]); $row=$s->fetch();
            if(!$row||strtotime($row['expires_at'])<time()) { $pdo->rollBack(); json_error('invalid_otp','Invalid or expired OTP.',400); }
            if((int)$row['attempts']>=5) { $pdo->rollBack(); json_error('rate_limited','Too many attempts. Request a new code.',429); }
            if(!password_verify($otp,$row['code_hash'])) {
                $pdo->prepare('UPDATE otp_codes SET attempts=attempts+1 WHERE id=?')->execute([$row['id']]); $pdo->commit();
                json_error('invalid_otp','Invalid or expired OTP.',400);
            }
            $exists=$pdo->prepare('SELECT id FROM users WHERE mobile=? AND id<>?'); $exists->execute([$mobile,$r['user_id']]);
            if($exists->fetch()) { $pdo->rollBack(); json_error('conflict','Mobile already in use.',409); }
            $pdo->prepare('UPDATE otp_codes SET consumed_at=NOW() WHERE id=?')->execute([$row['id']]);
            $pdo->prepare('UPDATE users SET mobile=?, mobile_verified_at=NOW() WHERE id=?')->execute([$mobile,$r['user_id']]);
            $pdo->commit();
        } catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); json_error('server_error','Unable to change mobile number.',500); }
        $_SESSION['user']['mobile']=$mobile;
        json_response(['ok'=>true]);
    }

    public static function divisions(): void { require_auth(); json_response(['items'=>db()->query('SELECT id,name FROM divisions ORDER BY name')->fetchAll()]); }
    public static function zones(): void { require_auth(); $divisionId=(int)($_GET['division_id']??0); $pdo=db(); if($divisionId>0){$s=$pdo->prepare('SELECT id,division_id,name,code FROM zones WHERE division_id=? ORDER BY name'); $s->execute([$divisionId]); json_response(['items'=>$s->fetchAll()]); } json_response(['items'=>$pdo->query('SELECT id,division_id,name,code FROM zones ORDER BY division_id,name')->fetchAll()]); }
    public static function setZone(): void {
        $r=self::residentRow(); $d=read_json_body(); $zoneId=(int)($d['zone_id']??0); $divisionId=(int)($d['division_id']??0);
        $pdo=db(); $s=$pdo->prepare('SELECT id,division_id FROM zones WHERE id=?'); $s->execute([$zoneId]); $z=$s->fetch();
        if(!$z || (int)$z['division_id']!==$divisionId) json_error('validation_error','Invalid division/zone.',422);
        $pdo->prepare('UPDATE residents SET division_id=?, zone_id=? WHERE id=?')->execute([$divisionId,$zoneId,$r['id']]);
        json_response(['ok'=>true]);
    }

    public static function getPrefs(): void { $r=self::residentRow(); $pdo=db(); $s=$pdo->prepare('SELECT * FROM notification_preferences WHERE resident_id=?'); $s->execute([$r['id']]); json_response(['item'=>$s->fetch() ?: []]); }
    public static function savePrefs(): void {
        $r=self::residentRow(); $d=read_json_body(); $channel=in_array($d['channel']??'sms',['sms','voice','push'],true)?$d['channel']:'sms';
        $lang=($d['language']??'en')==='lug'?'lug':'en';
        $vals=[$r['id'],$channel,$lang,!empty($d['evening_reminder'])?1:0,!empty($d['truck_en_route'])?1:0,!empty($d['missed_pickup_updates'])?1:0,!empty($d['rewards_statements'])?1:0];
        $sql='INSERT INTO notification_preferences (resident_id,channel,language,evening_reminder,truck_en_route,missed_pickup_updates,rewards_statements) VALUES (?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE channel=VALUES(channel),language=VALUES(language),evening_reminder=VALUES(evening_reminder),truck_en_route=VALUES(truck_en_route),missed_pickup_updates=VALUES(missed_pickup_updates),rewards_statements=VALUES(rewards_statements)';
        db()->prepare($sql)->execute($vals); json_response(['ok'=>true]);
    }

    public static function myCollector(): void {
        $r=self::residentRow(); $pdo=db();
        $s=$pdo->prepare('SELECT cc.* FROM pickup_schedules ps JOIN collector_crews cc ON cc.id=ps.crew_id WHERE ps.zone_id=? ORDER BY ps.pickup_date DESC LIMIT 1');
        $s->execute([$r['zone_id']]); $crew=$s->fetch();
        if(!$crew){ $s=$pdo->prepare('SELECT * FROM collector_crews WHERE zone_id=? AND status="active" LIMIT 1'); $s->execute([$r['zone_id']]); $crew=$s->fetch(); }
        json_response(['item'=>$crew ?: null]);
    }
    public static function rateCollector(): void {
        $r=self::residentRow(); $d=read_json_body(); $crewId=(int)($d['crew_id']??0); $rating=(int)($d['rating']??0);
        $comment=trim((string)($d['comment']??'')); $tip=isset($d['tip_amount']) && $d['tip_amount']!=='' ? (float)$d['tip_amount'] : null;
        if($crewId<=0 || $rating<1 || $rating>5) json_error('validation_error','Valid crew and 1-5 rating required.',422);
        $pdo=db(); $pdo->prepare('INSERT INTO crew_ratings (resident_id,crew_id,rating,comment,tip_amount) VALUES (?,?,?,?,?)')->execute([$r['id'],$crewId,$rating,$comment?:null,$tip]);
        $pdo->prepare('UPDATE collector_crews SET rating_count=rating_count+1, rating_avg=(SELECT AVG(rating) FROM crew_ratings WHERE crew_id=?) WHERE id=?')->execute([$crewId,$crewId]);
        json_response(['ok'=>true,'message'=>'Rating submitted. Tip amount recorded only; no mobile money payment processed.']);
    }

    public static function contacts(): void { $r=self::residentRow(); $pdo=db(); $s=$pdo->prepare('SELECT * FROM contacts WHERE resident_id=? OR is_public=1 ORDER BY is_public, type, name'); $s->execute([$r['id']]); json_response(['items'=>$s->fetchAll()]); }
    public static function calls(): void { $r=self::residentRow(); $pdo=db(); $s=$pdo->prepare('SELECT * FROM call_logs WHERE resident_id=? ORDER BY call_time DESC LIMIT 50'); $s->execute([$r['id']]); json_response(['items'=>$s->fetchAll()]); }
    public static function logCall(): void { $r=self::residentRow(); $d=read_json_body(); $name=trim((string)($d['contact_name']??'')); $phone=trim((string)($d['phone_number']??'')); if($name===''||$phone==='') json_error('validation_error','Contact name and phone required.',422); $pdo=db(); $pdo->prepare('INSERT INTO call_logs (resident_id,contact_id,contact_name,phone_number,direction,status,duration_seconds,call_time) VALUES (?,?,?,?,?,?,?,NOW())')->execute([$r['id'],$d['contact_id']??null,$name,$phone,$d['direction']??'outgoing',$d['status']??'initiated',$d['duration_seconds']??null]); json_response(['ok'=>true],201); }

    public static function helpTopics(): void { require_auth(); json_response(['items'=>[
        ['id'=>'schedule','title'=>'Collection schedule','body'=>'Check your zone schedule, enable reminders, and view cached schedules offline.'],
        ['id'=>'reports','title'=>'Reporting issues','body'=>'Submit missed pickup, roadside pile, overflowing bin, or hazardous e-waste reports with photos.'],
        ['id'=>'rewards','title'=>'EcoPoints and rewards','body'=>'Points are awarded by verified server-side processes and can be redeemed if balance is sufficient.'],
        ['id'=>'account','title'=>'Account and settings','body'=>'Update profile, zone, notification preferences, and verify mobile number changes by OTP.'],
    ]]); }
    public static function supportRequest(): void {
        $d=read_json_body(); require_fields($d,['topic','description','reply_mobile']);
        $topic=trim((string)$d['topic']); $desc=trim((string)$d['description']); $mobile=normalize_mobile((string)$d['reply_mobile']);
        if(!valid_mobile($mobile)) json_error('validation_error','Valid reply mobile required.',422);
        $photoPath=null;
        if(!empty($_FILES['photo']) && $_FILES['photo']['error']===UPLOAD_ERR_OK){ /* multipart handled via POST form */ }
        $residentId=null; if(!empty($_SESSION['user']) && ($_SESSION['user']['role']??'')==='resident'){ $r=self::residentRow(); $residentId=$r['id']; }
        $ref='SUP-' . strtoupper(substr(bin2hex(random_bytes(4)),0,8));
        db()->prepare('INSERT INTO support_requests (resident_id,topic,description,reply_mobile,photo_path,status,reference_code) VALUES (?,?,?,?,?,"open",?)')->execute([$residentId,$topic,$desc,$mobile,$photoPath,$ref]);
        json_response(['ok'=>true,'reference'=>$ref],201);
    }
    public static function lc1Contacts(): void { $u=require_auth(); $pdo=db(); $zoneId=null; if(($u['role']??'')==='resident'){ $r=self::residentRow(); $zoneId=$r['zone_id']; } $s=$pdo->prepare("SELECT * FROM contacts WHERE type='lc1' AND is_public=1 AND (? IS NULL OR zone_id=? OR zone_id IS NULL) ORDER BY name"); $s->execute([$zoneId,$zoneId]); json_response(['items'=>$s->fetchAll()]); }
    public static function kccaContacts(): void { require_auth(); json_response(['items'=>db()->query("SELECT * FROM contacts WHERE type IN ('kcca','support') AND is_public=1 ORDER BY type,name")->fetchAll(),'note'=>'Placeholder contacts until verified.']); }
}
