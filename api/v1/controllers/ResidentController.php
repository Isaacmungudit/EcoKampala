<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class ResidentController {
    private static function resident(): array {
        $u = require_role(['resident']);
        $pdo = db();
        $stmt = $pdo->prepare('SELECT r.*, u.full_name,u.mobile,u.email,u.profile_photo_path,u.mobile_verified_at,d.name division_name,z.name zone_name
            FROM residents r JOIN users u ON u.id=r.user_id
            LEFT JOIN divisions d ON d.id=r.division_id LEFT JOIN zones z ON z.id=r.zone_id WHERE r.user_id=? LIMIT 1');
        $stmt->execute([$u['id']]);
        $r = $stmt->fetch();
        if (!$r) json_error('not_found','Resident profile not found.',404);
        $r['user_id'] = (int)$r['user_id']; $r['id']=(int)$r['id'];
        return $r;
    }

    private static function pointsBalance(int $residentId): int {
        $pdo=db(); $stmt=$pdo->prepare('SELECT COALESCE(SUM(points),0) bal FROM points_transactions WHERE resident_id=?');
        $stmt->execute([$residentId]); return (int)$stmt->fetchColumn();
    }

    public static function home(): void {
        $r = self::resident(); $pdo=db();
        $balance = self::pointsBalance($r['id']);
        $next = $pdo->prepare('SELECT ps.*, cc.name crew_name, cc.truck_number FROM pickup_schedules ps LEFT JOIN collector_crews cc ON cc.id=ps.crew_id WHERE ps.zone_id=? AND ps.pickup_date>=CURDATE() ORDER BY ps.pickup_date ASC LIMIT 1');
        $next->execute([$r['zone_id']]); $nextPickup = $next->fetch() ?: null;
        $activity = $pdo->prepare('SELECT id,type,points,description,created_at FROM points_transactions WHERE resident_id=? ORDER BY created_at DESC LIMIT 5');
        $activity->execute([$r['id']]);
        $unread = $pdo->prepare('SELECT COUNT(*) c FROM notifications WHERE resident_id=? AND is_read=0'); $unread->execute([$r['id']]);
        json_response([
            'resident'=>['name'=>$r['full_name'],'mobile'=>$r['mobile'],'zone'=>$r['zone_name'],'division'=>$r['division_name'],'level'=>$r['resident_level']],
            'points'=>['balance'=>$balance,'monthly_change'=>0,'goal'=>500,'goal_progress'=>min(100, $balance?round($balance/500*100):0)],
            'next_pickup'=>$nextPickup,
            'recent_activity'=>$activity->fetchAll(),
            'unread_notifications'=>(int)$unread->fetchColumn(),
        ]);
    }

    public static function schedule(): void {
        $r=self::resident(); $pdo=db();
        $stmt=$pdo->prepare('SELECT ps.*, cc.name crew_name, cc.truck_number, cc.driver_name, cc.contact_phone,
            EXISTS(SELECT 1 FROM pickup_alerts pa WHERE pa.pickup_id=ps.id AND pa.resident_id=? AND pa.active=1) has_alert
            FROM pickup_schedules ps LEFT JOIN collector_crews cc ON cc.id=ps.crew_id WHERE ps.zone_id=? AND ps.pickup_date>=CURDATE() ORDER BY ps.pickup_date ASC LIMIT 50');
        $stmt->execute([$r['id'],$r['zone_id']]);
        json_response(['items'=>$stmt->fetchAll()]);
    }

    public static function scheduleOne(array $params): void {
        $r=self::resident(); $pdo=db();
        $stmt=$pdo->prepare('SELECT ps.*, cc.name crew_name, cc.truck_number, cc.driver_name, cc.contact_phone FROM pickup_schedules ps LEFT JOIN collector_crews cc ON cc.id=ps.crew_id WHERE ps.id=? AND ps.zone_id=? LIMIT 1');
        $stmt->execute([(int)$params['id'],$r['zone_id']]); $row=$stmt->fetch();
        if(!$row) json_error('not_found','Pickup not found.',404);
        json_response(['item'=>$row]);
    }

    public static function setAlert(array $params): void {
        $r=self::resident(); $d=read_json_body(); $channel=$d['channel'] ?? 'sms';
        if(!in_array($channel,['sms','voice','push'],true)) json_error('validation_error','Invalid channel.',422);
        $pdo=db(); $pickupId=(int)$params['id'];
        $chk=$pdo->prepare('SELECT id FROM pickup_schedules WHERE id=? AND zone_id=?'); $chk->execute([$pickupId,$r['zone_id']]);
        if(!$chk->fetch()) json_error('not_found','Pickup not found.',404);
        $pdo->prepare('INSERT INTO pickup_alerts (resident_id,pickup_id,channel,active) VALUES (?,?,?,1) ON DUPLICATE KEY UPDATE active=1')
            ->execute([$r['id'],$pickupId,$channel]);
        json_response(['ok'=>true]);
    }

    public static function deleteAlert(array $params): void {
        $r=self::resident(); $pdo=db();
        $pdo->prepare('UPDATE pickup_alerts SET active=0 WHERE resident_id=? AND pickup_id=?')->execute([$r['id'],(int)$params['id']]);
        json_response(['ok'=>true]);
    }

    public static function notifications(): void {
        $r=self::resident(); $pdo=db();
        $stmt=$pdo->prepare('SELECT * FROM notifications WHERE resident_id=? ORDER BY created_at DESC LIMIT 100'); $stmt->execute([$r['id']]);
        json_response(['items'=>$stmt->fetchAll()]);
    }
    public static function readNotification(array $params): void {
        $r=self::resident(); $pdo=db();
        $pdo->prepare('UPDATE notifications SET is_read=1, read_at=NOW() WHERE id=? AND resident_id=?')->execute([(int)$params['id'],$r['id']]);
        json_response(['ok'=>true]);
    }
    public static function readAllNotifications(): void {
        $r=self::resident(); $pdo=db(); $pdo->prepare('UPDATE notifications SET is_read=1, read_at=NOW() WHERE resident_id=? AND is_read=0')->execute([$r['id']]);
        json_response(['ok'=>true]);
    }
}
