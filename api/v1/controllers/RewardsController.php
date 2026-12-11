<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class RewardsController {
    private static function resident() { $u=require_role(['resident']); $pdo=db(); $s=$pdo->prepare('SELECT r.*, z.name zone_name FROM residents r LEFT JOIN zones z ON z.id=r.zone_id WHERE r.user_id=?'); $s->execute([$u['id']]); $r=$s->fetch(); if(!$r) json_error('not_found','Resident not found',404); return $r; }
    private static function balance(int $rid): int { $pdo=db(); $s=$pdo->prepare('SELECT COALESCE(SUM(points),0) FROM points_transactions WHERE resident_id=?'); $s->execute([$rid]); return (int)$s->fetchColumn(); }

    public static function summary(): void {
        $r=self::resident(); $bal=self::balance($r['id']);
        json_response(['balance'=>$bal,'goal'=>500,'goal_progress'=>min(100,$bal?round($bal/500*100):0),'level'=>$r['resident_level'],'zone'=>$r['zone_name']]);
    }
    public static function catalog(): void { require_role(['resident']); $pdo=db(); json_response(['items'=>$pdo->query('SELECT id,name,description,points_cost,fulfillment_method FROM rewards WHERE active=1 ORDER BY points_cost')->fetchAll()]); }
    public static function waysToEarn(): void { require_role(['resident']); json_response(['items'=>[
        ['action'=>'Dropping off e-waste','points'=>'Configurable per material/kg (server-verified at depot)'],
        ['action'=>'Correct waste sorting','points'=>'Configurable (program rule)'],
        ['action'=>'Reporting illegal dumping','points'=>'Configurable after verification; default 0 until confirmed'],
        ['action'=>'Participating in ward clean-up activities','points'=>'Configurable (program rule)'],
    ],'note'=>'Point values are configurable and awarded only by trusted server-side processes.']); }

    public static function redeem(): void {
        $r=self::resident(); $d=read_json_body(); $rewardId=(int)($d['reward_id'] ?? 0);
        if($rewardId<=0) json_error('validation_error','reward_id is required.',422);
        $pdo=db();
        $pdo->beginTransaction();
        try {
            $residentLock=$pdo->prepare('SELECT id FROM residents WHERE id=? FOR UPDATE'); $residentLock->execute([(int)$r['id']]);
            if(!$residentLock->fetch()) { $pdo->rollBack(); json_error('not_found','Resident not found.',404); }
            $rw=$pdo->prepare('SELECT id,name,points_cost,active FROM rewards WHERE id=? FOR UPDATE'); $rw->execute([$rewardId]); $reward=$rw->fetch();
            if(!$reward || !$reward['active']) { $pdo->rollBack(); json_error('not_found','Reward not available.',404); }
            $balStmt=$pdo->prepare('SELECT COALESCE(SUM(points),0) FROM points_transactions WHERE resident_id=? FOR UPDATE'); $balStmt->execute([$r['id']]); $bal=(int)$balStmt->fetchColumn();
            $cost=(int)$reward['points_cost'];
            if($bal < $cost) { $pdo->rollBack(); json_error('insufficient_points','Insufficient points. You need '.($cost-$bal).' more points.',422,['needed'=>$cost-$bal,'balance'=>$bal]); }
            $ref='RDM-' . strtoupper(substr(bin2hex(random_bytes(4)),0,8));
            $pdo->prepare('INSERT INTO redemptions (resident_id,reward_id,points_spent,status,reference_code) VALUES (?,?,?,"pending",?)')->execute([$r['id'],$rewardId,$cost,$ref]);
            $redId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO points_transactions (resident_id,type,points,source_type,source_id,description) VALUES (?,"redeem",?,?,?,?)')
                ->execute([$r['id'], -$cost, 'redemption', $redId, 'Redeemed: '.$reward['name']]);
            $pdo->commit();
            json_response(['ok'=>true,'reference'=>$ref,'balance'=>$bal-$cost],201);
        } catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); json_error('server_error','Unable to redeem reward.',500); }
    }

    public static function redemptions(): void { $r=self::resident(); $pdo=db(); $s=$pdo->prepare('SELECT rd.*, rw.name reward_name, rw.fulfillment_method FROM redemptions rd JOIN rewards rw ON rw.id=rd.reward_id WHERE rd.resident_id=? ORDER BY rd.created_at DESC'); $s->execute([$r['id']]); json_response(['items'=>$s->fetchAll()]); }
    public static function transactions(): void { $r=self::resident(); $pdo=db(); $s=$pdo->prepare('SELECT id,type,points,source_type,description,created_at FROM points_transactions WHERE resident_id=? ORDER BY created_at DESC LIMIT 100'); $s->execute([$r['id']]); json_response(['items'=>$s->fetchAll()]); }
    public static function standings(): void {
        require_role(['resident']); $pdo=db();
        $rows=$pdo->query('SELECT u.full_name, z.name zone_name, COALESCE(SUM(pt.points),0) balance FROM residents r JOIN users u ON u.id=r.user_id LEFT JOIN zones z ON z.id=r.zone_id LEFT JOIN points_transactions pt ON pt.resident_id=r.id GROUP BY r.id ORDER BY balance DESC, u.full_name ASC LIMIT 20')->fetchAll();
        json_response(['items'=>$rows,'note'=>'Demo standings based on current ledger totals.']);
    }
}
