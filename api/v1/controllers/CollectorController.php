<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class CollectorController {
    public static function depotOptions(): void {
        $u=require_role(['collector','depot_operator','admin']); $pdo=db();
        if (($u['role'] ?? '') === 'admin') {
            $s=$pdo->query('SELECT d.id,d.name FROM depots d WHERE d.active=1 ORDER BY d.name');
        } else {
            $s=$pdo->prepare('SELECT d.id,d.name FROM depots d JOIN depot_verifiers dv ON dv.depot_id=d.id WHERE d.active=1 AND dv.user_id=? ORDER BY d.name');
            $s->execute([(int)$u['id']]);
        }
        $items=$s->fetchAll(); $materials=$pdo->prepare('SELECT material_name,points_per_kg,payout_per_kg FROM depot_materials WHERE depot_id=? ORDER BY material_name');
        foreach($items as &$item){ $materials->execute([(int)$item['id']]); $item['materials']=$materials->fetchAll(); }
        unset($item); json_response(['items'=>$items]);
    }

    private static function collector(): array {
        $u=require_role(['collector']);
        $pdo=db(); $s=$pdo->prepare('SELECT c.*, u.full_name,u.mobile,u.profile_photo_path, cc.name crew_name, cc.truck_number, cc.rating_avg, cc.rating_count FROM collectors c JOIN users u ON u.id=c.user_id LEFT JOIN collector_crews cc ON cc.id=c.crew_id WHERE c.user_id=?');
        $s->execute([$u['id']]); $c=$s->fetch();
        if(!$c) json_error('not_found','Collector profile not found.',404);
        return $c;
    }

    public static function route(): void {
        $c=self::collector(); $pdo=db(); $crewId=(int)$c['crew_id'];
        $sched=$pdo->prepare('SELECT * FROM pickup_schedules WHERE crew_id=? AND pickup_date=CURDATE() ORDER BY id LIMIT 1'); $sched->execute([$crewId]); $schedule=$sched->fetch();
        $stops=[]; $progress=['total'=>0,'completed'=>0];
        if($schedule){ $s=$pdo->prepare('SELECT cs.*, u.full_name resident_name, u.mobile resident_mobile FROM collection_stops cs LEFT JOIN residents r ON r.id=cs.resident_id LEFT JOIN users u ON u.id=r.user_id WHERE cs.schedule_id=? ORDER BY cs.stop_order'); $s->execute([$schedule['id']]); $stops=$s->fetchAll(); $progress['total']=count($stops); $progress['completed']=count(array_filter($stops,fn($x)=>$x['status']==='collected')); }
        json_response(['schedule'=>$schedule,'stops'=>$stops,'progress'=>$progress]);
    }

    public static function stopStatus(array $p): void {
        $c=self::collector(); $d=read_json_body(); $status=$d['status']??''; if(!in_array($status,['collected','pending','problem'],true)) json_error('validation_error','Invalid status',422);
        $pdo=db(); $stmt=$pdo->prepare('SELECT cs.id FROM collection_stops cs JOIN pickup_schedules ps ON ps.id=cs.schedule_id WHERE cs.id=? AND ps.crew_id=?');
        $stmt->execute([(int)$p['id'],(int)$c['crew_id']]); if(!$stmt->fetch()) json_error('not_found','Stop not found',404);
        $pdo->prepare('UPDATE collection_stops SET status=?, completed_at=IF(?="collected",NOW(),NULL) WHERE id=?')->execute([$status,$status,(int)$p['id']]);
        json_response(['ok'=>true]);
    }
    public static function stopProblem(array $p): void {
        $c=self::collector(); $d=read_json_body(); $type=trim((string)($d['problem_type']??'')); $note=trim((string)($d['note']??''));
        $allowed=['Waste not ready','Access blocked','Mixed waste','Other']; if(!in_array($type,$allowed,true)) json_error('validation_error','Invalid problem type',422);
        $pdo=db(); $stmt=$pdo->prepare('SELECT cs.id FROM collection_stops cs JOIN pickup_schedules ps ON ps.id=cs.schedule_id WHERE cs.id=? AND ps.crew_id=?');
        $stmt->execute([(int)$p['id'],(int)$c['crew_id']]); if(!$stmt->fetch()) json_error('not_found','Stop not found',404);
        $pdo->prepare('UPDATE collection_stops SET status="problem", problem_type=?, problem_note=? WHERE id=?')->execute([$type,$note,(int)$p['id']]);
        json_response(['ok'=>true]);
    }

    public static function assignedReports(): void {
        $c=self::collector(); $pdo=db();
        $s=$pdo->prepare('SELECT wr.*, rc.name category_name, u.full_name resident_name FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id JOIN residents r ON r.id=wr.resident_id JOIN users u ON u.id=r.user_id WHERE wr.assigned_crew_id=? ORDER BY wr.submitted_at DESC');
        $s->execute([(int)$c['crew_id']]); json_response(['items'=>$s->fetchAll()]);
    }
    public static function reportDetail(array $p): void {
        $c=self::collector(); $pdo=db(); $s=$pdo->prepare('SELECT wr.*, rc.name category_name, u.full_name resident_name, u.mobile resident_mobile FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id JOIN residents r ON r.id=wr.resident_id JOIN users u ON u.id=r.user_id WHERE wr.id=? AND wr.assigned_crew_id=? LIMIT 1');
        $s->execute([(int)$p['id'],(int)$c['crew_id']]); $row=$s->fetch(); if(!$row) json_error('not_found','Report not found',404);
        $ph=$pdo->prepare('SELECT file_path FROM report_photos WHERE report_id=? ORDER BY id'); $ph->execute([$row['id']]); $row['photos']=$ph->fetchAll(PDO::FETCH_COLUMN);
        json_response(['item'=>$row]);
    }
    public static function resolveReport(array $p): void {
        $c=self::collector(); $note=trim((string)($_POST['resolution_note'] ?? '')); $pdo=db(); $id=(int)$p['id'];
        $s=$pdo->prepare('SELECT id FROM waste_reports WHERE id=? AND assigned_crew_id=?'); $s->execute([$id,(int)$c['crew_id']]); if(!$s->fetch()) json_error('not_found','Report not found',404);
        $afterPath=null;
        if(!empty($_FILES['after_photo']) && $_FILES['after_photo']['error']===UPLOAD_ERR_OK){
            $f=$_FILES['after_photo']; if($f['size']>5*1024*1024) json_error('validation_error','Photo too large',422);
            $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
            if(!$ext) json_error('validation_error','Invalid photo type',422);
            $dir=dirname(__DIR__,3).'/uploads/reports'; if(!is_dir($dir)) mkdir($dir,0775,true);
            $name='resolved-'.$id.'-'.bin2hex(random_bytes(4)).'.'.$ext;
            if(!move_uploaded_file($f['tmp_name'],$dir.'/'.$name)) json_error('server_error','Unable to save photo.',500);
            $afterPath='/uploads/reports/'.$name;
        }
        $pdo->prepare('UPDATE waste_reports SET status="resolved", resolved_at=NOW(), resolution_note=?, resolution_photo_path=COALESCE(?,resolution_photo_path), assigned_crew_id=COALESCE(assigned_crew_id,?) WHERE id=?')
            ->execute([$note,$afterPath,$c['crew_id'] ?: null,$id]);
        json_response(['ok'=>true]);
    }

    public static function postDelay(): void {
        $c=self::collector(); $d=read_json_body(); $reason=trim((string)($d['reason']??'')); $minutes=(int)($d['delay_minutes']??0);
        if($reason===''||$minutes<=0) json_error('validation_error','Reason and delay minutes required.',422);
        $pdo=db(); $sched=$pdo->prepare('SELECT id FROM pickup_schedules WHERE crew_id=? AND pickup_date=CURDATE() ORDER BY id LIMIT 1'); $sched->execute([(int)$c['crew_id']]); $schedule=$sched->fetch();
        $pdo->prepare('INSERT INTO delay_alerts (crew_id,schedule_id,reason,delay_minutes,message,sms_dispatched) VALUES (?,?,?,?,?,0)')
            ->execute([(int)$c['crew_id'],$schedule['id']??null,$reason,$minutes,'Collection delayed by '.$minutes.' minutes: '.$reason]);
        json_response(['ok'=>true,'sms_dispatched'=>false,'message'=>'Delay recorded. SMS dispatch not confirmed unless provider integration is configured.']);
    }

    public static function verifyDropoff(): void {
        $u=require_role(['collector','depot_operator','admin']);
        $d=read_json_body(); $mobile=normalize_mobile((string)($d['resident_mobile']??''));
        $weightRaw=$d['weight_kg']??null; $weight=is_numeric($weightRaw)?(float)$weightRaw:0.0;
        $material=trim((string)($d['material_name']??'')); $depotId=(int)($d['depot_id']??0);
        if(!valid_mobile($mobile)) json_error('validation_error','Valid resident mobile required.',422);
        if(!is_finite($weight)||$weight<=0||$weight>1000) json_error('validation_error','Weight must be between 0 and 1000 kg.',422);
        if($depotId<=0) json_error('validation_error','Select an assigned depot.',422);
        if($material==='') json_error('validation_error','Material required.',422);
        $pdo=db();
        $pdo->beginTransaction();
        try {
            $auth=$pdo->prepare('SELECT d.id FROM depots d WHERE d.id=? AND d.active=1 AND (?="admin" OR EXISTS (SELECT 1 FROM depot_verifiers dv WHERE dv.depot_id=d.id AND dv.user_id=?))');
            $auth->execute([$depotId,$u['role'],(int)$u['id']]);
            if(!$auth->fetch()) { $pdo->rollBack(); json_error('forbidden','You are not assigned to verify at this depot.',403); }
            $rs=$pdo->prepare('SELECT r.id resident_id, u.full_name FROM residents r JOIN users u ON u.id=r.user_id WHERE u.mobile=? LIMIT 1 FOR UPDATE'); $rs->execute([$mobile]); $resident=$rs->fetch();
            if(!$resident){ $pdo->rollBack(); json_error('not_found','Resident not found.',404); }
            $ms=$pdo->prepare('SELECT dm.points_per_kg,dm.payout_per_kg FROM depot_materials dm JOIN depots d ON d.id=dm.depot_id WHERE dm.depot_id=? AND dm.material_name=? AND d.active=1 LIMIT 1'); $ms->execute([$depotId,$material]); $mat=$ms->fetch();
            if(!$mat) { $pdo->rollBack(); json_error('validation_error','Material is not accepted at this depot.',422); }
            $pointsPerKg=(float)$mat['points_per_kg']; $payoutPerKg=(float)$mat['payout_per_kg'];
            $points = (int) floor($weight * $pointsPerKg);
            $payout = round($weight * $payoutPerKg,2);
            $ref='DRP-' . strtoupper(substr(bin2hex(random_bytes(4)),0,8));
            $pdo->prepare('INSERT INTO dropoff_verifications (resident_id,depot_id,verified_by_user_id,material_name,weight_kg,points_awarded,payout_amount,status,verified_at,reference_code) VALUES (?,?,?,?,?,?,?,"verified",NOW(),?)')
                ->execute([$resident['resident_id'],$depotId,$u['id'],$material,$weight,$points,$payout,$ref]);
            $dropId=(int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO points_transactions (resident_id,type,points,source_type,source_id,description) VALUES (?,"earn",?,?,?,?)')
                ->execute([$resident['resident_id'],$points,'dropoff',$dropId,"Verified drop-off: {$material} {$weight}kg"]);
            $pdo->prepare('UPDATE residents SET kilograms_recycled = kilograms_recycled + ? WHERE id=?')->execute([$weight,$resident['resident_id']]);
            $pdo->commit();
            json_response(['ok'=>true,'reference'=>$ref,'resident'=>$resident['full_name'],'weight_kg'=>$weight,'material'=>$material,'points_awarded'=>$points,'payout_amount'=>$payout]);
        } catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); json_error('server_error','Unable to verify drop-off.',500); }
    }

    public static function profile(): void { $c=self::collector(); json_response(['item'=>$c]); }
}
