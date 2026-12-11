<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class AdminController {
    private static function admin(): array {
        $user=require_role(['admin']);
        $s=db()->prepare("SELECT role,status FROM users WHERE id=? LIMIT 1");$s->execute([(int)$user['id']]);$fresh=$s->fetch();
        if(!$fresh||$fresh['role']!=='admin'||$fresh['status']!=='active'){$_SESSION=[];json_error('forbidden','Administrator account is inactive.',403);}
        return $user;
    }
    private static function id($v): int {$id=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);return $id===false?0:(int)$id;}
    private static function audit(PDO $pdo,array $admin,string $action,string $type,?int $entityId,array $details): void {
        $json=json_encode($details,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
        $s=$pdo->prepare('INSERT INTO admin_audit_log (admin_user_id,action,entity_type,entity_id,details_json) VALUES (?,?,?,?,?)');
        $s->execute([(int)$admin['id'],$action,$type,$entityId,$json===false?'{}':$json]);
    }

    public static function summary(): void {
        self::admin();$pdo=db();
        $counts=$pdo->query("SELECT
          (SELECT COUNT(*) FROM users) users_total,
          (SELECT COUNT(*) FROM users WHERE status='active') users_active,
          (SELECT COUNT(*) FROM users WHERE status='pending') users_pending,
          (SELECT COUNT(*) FROM waste_reports) reports_total,
          (SELECT COUNT(*) FROM waste_reports WHERE status IN ('submitted','assigned','in_progress')) reports_open,
          (SELECT COUNT(*) FROM waste_reports WHERE assigned_crew_id IS NULL AND status='submitted') reports_unassigned,
          (SELECT COUNT(*) FROM depots WHERE active=1) depots_active,
          (SELECT COUNT(*) FROM collector_crews WHERE status='active') crews_active,
          (SELECT COUNT(*) FROM support_requests WHERE status='open') support_open,
          (SELECT COUNT(*) FROM pickup_schedules WHERE pickup_date=CURDATE()) schedules_today")->fetch();
        $s=$pdo->query("SELECT wr.id,wr.reference_code,wr.status,wr.submitted_at,rc.name category_name,u.full_name resident_name
          FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id JOIN residents r ON r.id=wr.resident_id JOIN users u ON u.id=r.user_id
          WHERE wr.status IN ('submitted','assigned','in_progress') ORDER BY wr.submitted_at DESC LIMIT 8");$recent=$s->fetchAll();
        $s=$pdo->query("SELECT al.action,al.entity_type,al.entity_id,al.details_json,al.created_at,u.full_name admin_name FROM admin_audit_log al JOIN users u ON u.id=al.admin_user_id ORDER BY al.id DESC LIMIT 8");
        json_response(['counts'=>$counts,'recent_reports'=>$recent,'recent_actions'=>$s->fetchAll()]);
    }

    public static function users(): void {
        self::admin();$pdo=db();$q=trim((string)($_GET['q']??''));$role=trim((string)($_GET['role']??''));$status=trim((string)($_GET['status']??''));$where=[];$params=[];
        if($q!==''){ $where[]="(u.full_name LIKE ? OR u.mobile LIKE ? OR COALESCE(u.email,'') LIKE ?)";$x='%'.$q.'%';array_push($params,$x,$x,$x); }
        if(in_array($role,['resident','collector','depot_operator','admin','authority'],true)){$where[]='u.role=?';$params[]=$role;}
        if(in_array($status,['active','pending','suspended'],true)){$where[]='u.status=?';$params[]=$status;}
        $sql="SELECT u.id,u.role,u.full_name,u.mobile,u.email,u.status,u.created_at,z.name zone_name,cc.name crew_name
          FROM users u LEFT JOIN residents r ON r.user_id=u.id LEFT JOIN zones z ON z.id=r.zone_id LEFT JOIN collectors c ON c.user_id=u.id LEFT JOIN collector_crews cc ON cc.id=c.crew_id";
        if($where)$sql.=' WHERE '.implode(' AND ',$where);$sql.=' ORDER BY u.created_at DESC,u.id DESC LIMIT 100';
        $s=$pdo->prepare($sql);$s->execute($params);json_response(['items'=>$s->fetchAll(),'limit'=>100]);
    }

    public static function reports(): void {
        self::admin();$status=trim((string)($_GET['status']??''));$where='';$params=[];
        if(in_array($status,['submitted','assigned','in_progress','resolved','rejected'],true)){$where='WHERE wr.status=?';$params[]=$status;}
        $s=db()->prepare("SELECT wr.id,wr.reference_code,wr.status,wr.location_text,wr.description,wr.submitted_at,wr.assigned_crew_id,
          rc.name category_name,u.full_name resident_name,cc.name crew_name FROM waste_reports wr
          JOIN report_categories rc ON rc.id=wr.category_id JOIN residents r ON r.id=wr.resident_id JOIN users u ON u.id=r.user_id
          LEFT JOIN collector_crews cc ON cc.id=wr.assigned_crew_id $where
          ORDER BY FIELD(wr.status,'submitted','assigned','in_progress','resolved','rejected'),wr.submitted_at DESC LIMIT 100");
        $s->execute($params);$crews=db()->query("SELECT id,name FROM collector_crews WHERE status='active' ORDER BY name")->fetchAll();json_response(['items'=>$s->fetchAll(),'crews'=>$crews,'limit'=>100]);
    }

    public static function assignReport(array $p): void {
        $admin=self::admin();$id=self::id($p['id']??0);$d=read_json_body();$raw=$d['assigned_crew_id']??null;$crew=($raw===null||$raw==='')?null:self::id($raw);
        if(!$id||($raw!==null&&$raw!==''&&!$crew))json_error('validation_error','Select a valid crew.',422);
        $pdo=db();$pdo->beginTransaction();
        try{
          $s=$pdo->prepare('SELECT status,assigned_crew_id FROM waste_reports WHERE id=? FOR UPDATE');$s->execute([$id]);$r=$s->fetch();
          if(!$r){$pdo->rollBack();json_error('not_found','Report not found.',404);}
          if(!in_array($r['status'],['submitted','assigned'],true)){$pdo->rollBack();json_error('conflict','Only submitted or assigned reports can be reassigned.',409);}
          if($crew){$c=$pdo->prepare("SELECT id FROM collector_crews WHERE id=? AND status='active'");$c->execute([$crew]);if(!$c->fetch()){$pdo->rollBack();json_error('validation_error','Choose an active crew.',422);}}
          $newStatus=$crew?'assigned':'submitted';$pdo->prepare('UPDATE waste_reports SET assigned_crew_id=?,status=? WHERE id=?')->execute([$crew,$newStatus,$id]);
          self::audit($pdo,$admin,'report_assignment','waste_report',$id,['from_crew_id'=>$r['assigned_crew_id'],'to_crew_id'=>$crew,'from_status'=>$r['status'],'to_status'=>$newStatus]);$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to assign report.',500);}
        json_response(['ok'=>true,'status'=>$newStatus]);
    }

    public static function operations(): void {
        self::admin();$pdo=db();
        $s=$pdo->query("SELECT ps.id,ps.zone_id,z.name zone_name,ps.crew_id,cc.name crew_name,ps.pickup_date,ps.time_window,ps.waste_type,ps.status,ps.notes
          FROM pickup_schedules ps JOIN zones z ON z.id=ps.zone_id LEFT JOIN collector_crews cc ON cc.id=ps.crew_id ORDER BY ps.pickup_date DESC,ps.id DESC LIMIT 100");
        json_response(['schedules'=>$s->fetchAll(),'crews'=>$pdo->query("SELECT id,name,zone_id FROM collector_crews WHERE status='active' ORDER BY name")->fetchAll(),'zones'=>$pdo->query('SELECT id,division_id,name,code FROM zones ORDER BY division_id,name')->fetchAll(),'limit'=>100]);
    }

    public static function createSchedule(): void {
        $admin=self::admin();$d=read_json_body();$zone=self::id($d['zone_id']??0);$crew=empty($d['crew_id'])?null:self::id($d['crew_id']);$date=trim((string)($d['pickup_date']??''));$time=trim((string)($d['time_window']??''));$waste=trim((string)($d['waste_type']??''));$notes=trim((string)($d['notes']??''));$dt=DateTime::createFromFormat('!Y-m-d',$date);
        if(!$zone||!$dt||$dt->format('Y-m-d')!==$date||$date<date('Y-m-d')||$time===''||strlen($time)>50||$waste===''||strlen($waste)>80||strlen($notes)>255)json_error('validation_error','Enter a valid zone, today/future date, time window and waste type.',422);
        $pdo=db();$s=$pdo->prepare('SELECT id FROM zones WHERE id=?');$s->execute([$zone]);if(!$s->fetch())json_error('validation_error','Unknown zone.',422);
        if($crew){$s=$pdo->prepare("SELECT id,zone_id FROM collector_crews WHERE id=? AND status='active'");$s->execute([$crew]);$c=$s->fetch();if(!$c)json_error('validation_error','Choose an active crew.',422);if($c['zone_id']!==null&&(int)$c['zone_id']!==$zone)json_error('validation_error','Crew must serve the selected zone.',422);}
        $pdo->beginTransaction();
        try{$s=$pdo->prepare("INSERT INTO pickup_schedules (zone_id,crew_id,pickup_date,time_window,waste_type,status,notes) VALUES (?,?,?,?,?,'scheduled',?)");$s->execute([$zone,$crew,$date,$time,$waste,$notes?:null]);$id=(int)$pdo->lastInsertId();self::audit($pdo,$admin,'schedule_created','pickup_schedule',$id,['zone_id'=>$zone,'crew_id'=>$crew,'pickup_date'=>$date,'time_window'=>$time,'waste_type'=>$waste]);$pdo->commit();}
        catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to create schedule.',500);}
        json_response(['ok'=>true,'id'=>$id],201);
    }

    public static function setScheduleStatus(array $p): void {
        $admin=self::admin();$id=self::id($p['id']??0);$d=read_json_body();$status=(string)($d['status']??'');
        if(!$id||!in_array($status,['scheduled','cancelled'],true))json_error('validation_error','Only scheduled or cancelled is allowed here.',422);
        $pdo=db();$pdo->beginTransaction();
        try{$s=$pdo->prepare('SELECT status FROM pickup_schedules WHERE id=? FOR UPDATE');$s->execute([$id]);$r=$s->fetch();if(!$r){$pdo->rollBack();json_error('not_found','Schedule not found.',404);}if(!in_array($r['status'],['scheduled','cancelled'],true)){$pdo->rollBack();json_error('conflict','An active/completed collection cannot be changed here.',409);}$pdo->prepare('UPDATE pickup_schedules SET status=? WHERE id=?')->execute([$status,$id]);self::audit($pdo,$admin,'schedule_status_changed','pickup_schedule',$id,['from_status'=>$r['status'],'to_status'=>$status]);$pdo->commit();}
        catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to update schedule status.',500);}
        json_response(['ok'=>true,'status'=>$status]);
    }

    public static function depots(): void {
        self::admin();$pdo=db();$items=$pdo->query('SELECT id,name,address,latitude,longitude,opening_hours,accepts_batteries,cash_payment_available,contact_phone,active FROM depots ORDER BY name')->fetchAll();
        $m=$pdo->prepare('SELECT material_name,points_per_kg,payout_per_kg FROM depot_materials WHERE depot_id=? ORDER BY material_name');$v=$pdo->prepare("SELECT dv.user_id,u.full_name,u.mobile,u.role FROM depot_verifiers dv JOIN users u ON u.id=dv.user_id WHERE dv.depot_id=? ORDER BY u.full_name");
        foreach($items as &$depot){$m->execute([(int)$depot['id']]);$depot['materials']=$m->fetchAll();$v->execute([(int)$depot['id']]);$depot['verifiers']=$v->fetchAll();}unset($depot);json_response(['items'=>$items]);
    }

    public static function createUser(): void {
        $admin=self::admin();$d=read_json_body();
        $role=trim((string)($d['role']??''));$name=trim((string)($d['full_name']??''));$mobile=normalize_mobile((string)($d['mobile']??''));
        $email=trim((string)($d['email']??''));$password=(string)($d['password']??'');
        if(!in_array($role,['resident','collector','depot_operator','admin','authority'],true))json_error('validation_error','Choose a valid role.',422);
        if(strlen($name)<2)json_error('validation_error','Full name is required.',422);
        if(!valid_mobile($mobile))json_error('validation_error','Mobile must be in format +2567XXXXXXXX.',422);
        if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))json_error('validation_error','Enter a valid email or leave it blank.',422);
        $temp=null;if($password===''){$temp=bin2hex(random_bytes(4));$password=$temp;}
        if(strlen($password)<8)json_error('validation_error','Password must be at least 8 characters.',422);
        $pdo=db();$s=$pdo->prepare('SELECT id FROM users WHERE mobile=? LIMIT 1');$s->execute([$mobile]);if($s->fetch())json_error('conflict','Mobile number already registered.',422);
        $pdo->beginTransaction();
        try{
            $stmt=$pdo->prepare('INSERT INTO users (role,full_name,mobile,email,password_hash,mobile_verified_at,status) VALUES (?,?,?,?,?,NOW(),"active")');
            $stmt->execute([$role,$name,$mobile,$email?:null,password_hash($password,PASSWORD_DEFAULT)]);$id=(int)$pdo->lastInsertId();
            if($role==='resident'){$pdo->prepare('INSERT INTO residents (user_id) VALUES (?)')->execute([$id]);$pdo->prepare('INSERT INTO notification_preferences (resident_id) SELECT id FROM residents WHERE user_id=?')->execute([$id]);}
            if($role==='collector'){$crew=empty($d['crew_id'])?null:self::id($d['crew_id']);if($crew){$c=$pdo->prepare("SELECT id FROM collector_crews WHERE id=? AND status='active'");$c->execute([$crew]);if(!$c->fetch()){$pdo->rollBack();json_error('validation_error','Choose an active crew.',422);}}$pdo->prepare('INSERT INTO collectors (user_id,crew_id) VALUES (?,?)')->execute([$id,$crew]);}
            self::audit($pdo,$admin,'user_created','user',$id,['role'=>$role,'mobile'=>$mobile]);$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to create account.',500);}
        json_response(['ok'=>true,'id'=>$id,'temporary_password'=>$temp],201);
    }

    public static function updateUser(array $p): void {
        $admin=self::admin();$id=self::id($p['id']??0);if(!$id)json_error('validation_error','Invalid user.',422);
        $d=read_json_body();$pdo=db();$s=$pdo->prepare('SELECT id,role,status FROM users WHERE id=?');$s->execute([$id]);$u=$s->fetch();if(!$u)json_error('not_found','User not found.',404);
        $role=array_key_exists('role',$d)?trim((string)$d['role']):$u['role'];$status=array_key_exists('status',$d)?trim((string)$d['status']):$u['status'];
        if(!in_array($role,['resident','collector','depot_operator','admin','authority'],true))json_error('validation_error','Invalid role.',422);
        if(!in_array($status,['active','pending','suspended'],true))json_error('validation_error','Invalid status.',422);
        if($id===(int)$admin['id']&&($role!=='admin'||$status!=='active'))json_error('conflict','You cannot remove your own admin access.',409);
        if($u['role']==='admin'&&$u['status']==='active'&&($role!=='admin'||$status!=='active')){$c=$pdo->query("SELECT COUNT(*) c FROM users WHERE role='admin' AND status='active'")->fetch();if((int)$c['c']<=1)json_error('conflict','At least one active administrator is required.',409);}
        $pdo->beginTransaction();
        try{
            $pdo->prepare('UPDATE users SET role=?,status=? WHERE id=?')->execute([$role,$status,$id]);
            if($role==='resident'){$pdo->prepare('INSERT IGNORE INTO residents (user_id) VALUES (?)')->execute([$id]);$pdo->prepare('INSERT IGNORE INTO notification_preferences (resident_id) SELECT id FROM residents WHERE user_id=?')->execute([$id]);}
            if($role==='collector'){$pdo->prepare('INSERT IGNORE INTO collectors (user_id) VALUES (?)')->execute([$id]);}
            self::audit($pdo,$admin,'user_updated','user',$id,['from_role'=>$u['role'],'to_role'=>$role,'from_status'=>$u['status'],'to_status'=>$status]);$pdo->commit();
        }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to update account.',500);}
        json_response(['ok'=>true]);
    }

    public static function assignVerifier(array $p): void {
        $admin=self::admin();$depotId=self::id($p['id']??0);$d=read_json_body();$userId=self::id($d['user_id']??0);
        if(!$depotId||!$userId)json_error('validation_error','Choose a depot and user.',422);
        $pdo=db();$s=$pdo->prepare('SELECT id FROM depots WHERE id=?');$s->execute([$depotId]);if(!$s->fetch())json_error('not_found','Depot not found.',404);
        $s=$pdo->prepare("SELECT id,role FROM users WHERE id=? AND status='active'");$s->execute([$userId]);$u=$s->fetch();if(!$u)json_error('not_found','Active user not found.',404);
        if(!in_array($u['role'],['depot_operator','collector','admin'],true))json_error('validation_error','Only depot operators, collectors or admins can verify drop-offs.',422);
        $pdo->beginTransaction();
        try{$pdo->prepare('INSERT IGNORE INTO depot_verifiers (depot_id,user_id) VALUES (?,?)')->execute([$depotId,$userId]);self::audit($pdo,$admin,'depot_verifier_assigned','depot',$depotId,['user_id'=>$userId]);$pdo->commit();}
        catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to assign verifier.',500);}
        json_response(['ok'=>true]);
    }

    public static function removeVerifier(array $p): void {
        $admin=self::admin();$depotId=self::id($p['id']??0);$userId=self::id($p['user_id']??0);
        if(!$depotId||!$userId)json_error('validation_error','Invalid verifier.',422);
        $pdo=db();$pdo->beginTransaction();
        try{$pdo->prepare('DELETE FROM depot_verifiers WHERE depot_id=? AND user_id=?')->execute([$depotId,$userId]);self::audit($pdo,$admin,'depot_verifier_removed','depot',$depotId,['user_id'=>$userId]);$pdo->commit();}
        catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();json_error('server_error','Unable to remove verifier.',500);}
        json_response(['ok'=>true]);
    }
}
