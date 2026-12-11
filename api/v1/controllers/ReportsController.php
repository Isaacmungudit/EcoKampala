<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class ReportsController {
    private static function resident(): array {
        $u=require_role(['resident']); $pdo=db();
        $s=$pdo->prepare('SELECT r.*, u.full_name FROM residents r JOIN users u ON u.id=r.user_id WHERE r.user_id=?');
        $s->execute([$u['id']]); $r=$s->fetch(); if(!$r) json_error('not_found','Resident not found.',404); return $r;
    }

    public static function categories(): void {
        $pdo=db(); json_response(['items'=>$pdo->query('SELECT id,code,name FROM report_categories ORDER BY id')->fetchAll()]);
    }

    public static function create(): void {
        $r=self::resident(); $pdo=db();
        $categoryId=(int)($_POST['category_id'] ?? 0);
        $location=trim((string)($_POST['location'] ?? ''));
        $landmark=trim((string)($_POST['landmark'] ?? ''));
        $desc=trim((string)($_POST['description'] ?? ''));
        $lat = ($_POST['latitude'] ?? '') !== '' ? (float)$_POST['latitude'] : null;
        $lng = ($_POST['longitude'] ?? '') !== '' ? (float)$_POST['longitude'] : null;
        $sms = !empty($_POST['sms_updates']) ? 1 : 0;
        if($categoryId<=0) json_error('validation_error','Report category is required.',422);
        $categoryCheck=$pdo->prepare('SELECT id FROM report_categories WHERE id=?'); $categoryCheck->execute([$categoryId]);
        if(!$categoryCheck->fetch()) json_error('validation_error','Select a valid report category.',422);
        if($location==='') json_error('validation_error','Location is required.',422);
        if($desc==='') json_error('validation_error','Description is required.',422);
        if(mb_strlen($location)>255 || mb_strlen($landmark)>255) json_error('validation_error','Location and landmark must be 255 characters or fewer.',422);
        if(mb_strlen($desc)>140) json_error('validation_error','Description max 140 characters.',422);
        if(($lat!==null && (!is_finite($lat)||$lat < -90||$lat > 90)) || ($lng!==null && (!is_finite($lng)||$lng < -180||$lng > 180))) json_error('validation_error','Invalid latitude or longitude.',422);

        $files = $_FILES['photos'] ?? null;
        if(!$files || empty($files['name'])) {
            json_error('validation_error','At least one photo is required.',422);
        }
        $indices=[];
        if(is_array($files['name'])) {
            foreach(array_keys($files['name']) as $i) if(($files['name'][$i]??'')!=='' || (int)($files['error'][$i]??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE) $indices[]=$i;
        } elseif($files['name']!=='') $indices[] = null;
        if(count($indices)<1) json_error('validation_error','At least one photo is required.',422);
        if(count($indices)>3) json_error('validation_error','Maximum 3 photos allowed.',422);
        $uploads=[]; $finfo=new finfo(FILEINFO_MIME_TYPE);
        foreach($indices as $i) {
            $err=(int)(is_array($files['error'])?($files['error'][$i]??UPLOAD_ERR_NO_FILE):$files['error']);
            $tmp=is_array($files['tmp_name'])?($files['tmp_name'][$i]??''):$files['tmp_name'];
            $size=(int)(is_array($files['size'])?($files['size'][$i]??0):$files['size']);
            if($err!==UPLOAD_ERR_OK) json_error('validation_error','One of the photos could not be uploaded.',422);
            if($size<=0||$size>5*1024*1024) json_error('validation_error','Each photo must be between 1 byte and 5MB.',422);
            $mime=$finfo->file($tmp); $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$mime]??null;
            if(!$ext) json_error('validation_error','Only JPG, PNG, and WEBP photos are allowed.',422);
            $uploads[]=['tmp'=>$tmp,'ext'=>$ext];
        }

        $uploadDir = dirname(__DIR__, 3) . '/uploads/reports';
        if(!is_dir($uploadDir) && !mkdir($uploadDir,0775,true) && !is_dir($uploadDir)) json_error('server_error','Unable to prepare photo storage.',500);
        $saved=[];
        $pdo->beginTransaction();
        try {
            $ref = 'RPT-' . strtoupper(substr(bin2hex(random_bytes(4)),0,8));
            $crewStmt=$pdo->prepare('SELECT id FROM collector_crews WHERE zone_id=? AND status="active" ORDER BY id LIMIT 1');
            $crewStmt->execute([(int)($r['zone_id']??0)]); $assignedCrewId=$crewStmt->fetchColumn();
            $stmt=$pdo->prepare('INSERT INTO waste_reports (reference_code,resident_id,assigned_crew_id,category_id,location_text,latitude,longitude,landmark,description,sms_updates,status,submitted_at) VALUES (?,?,?,?,?,?,?,?,?,?,"submitted",NOW())');
            $stmt->execute([$ref,$r['id'],$assignedCrewId?:null,$categoryId,$location,$lat,$lng,$landmark?:null,$desc,$sms]);
            $reportId=(int)$pdo->lastInsertId();
            foreach($uploads as $i=>$upload){
                $fname = $ref . '-' . ($i+1) . '-' . bin2hex(random_bytes(4)) . '.' . $upload['ext'];
                $dest = $uploadDir . '/' . $fname;
                if(!move_uploaded_file($upload['tmp'],$dest)) throw new RuntimeException('Unable to save photo.');
                $rel = '/uploads/reports/' . $fname;
                $pdo->prepare('INSERT INTO report_photos (report_id,file_path) VALUES (?,?)')->execute([$reportId,$rel]);
                $saved[]=$rel;
            }
            $pdo->commit();
            json_response(['ok'=>true,'id'=>$reportId,'reference'=>$ref,'photos'=>$saved],201);
        } catch(Throwable $e) {
            if($pdo->inTransaction()) $pdo->rollBack();
            foreach($saved as $rel){ $p=dirname(__DIR__,3).$rel; if(is_file($p)) @unlink($p); }
            json_error('server_error','Unable to submit report. Check the photos and try again.',500);
        }
    }

    public static function index(): void {
        $r=self::resident(); $pdo=db();
        $stmt=$pdo->prepare('SELECT wr.*, rc.name category_name FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id WHERE wr.resident_id=? ORDER BY wr.submitted_at DESC');
        $stmt->execute([$r['id']]); json_response(['items'=>$stmt->fetchAll()]);
    }

    public static function show(array $params): void {
        $r=self::resident(); $pdo=db(); $id=(int)$params['id'];
        $stmt=$pdo->prepare('SELECT wr.*, rc.name category_name FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id WHERE wr.id=? AND wr.resident_id=? LIMIT 1');
        $stmt->execute([$id,$r['id']]); $row=$stmt->fetch();
        if(!$row) json_error('not_found','Report not found.',404);
        $p=$pdo->prepare('SELECT id,file_path,created_at FROM report_photos WHERE report_id=? ORDER BY id'); $p->execute([$id]);
        $row['photos']=$p->fetchAll();
        $timeline=[['status'=>'submitted','at'=>$row['submitted_at'],'note'=>'Report submitted.']];
        if($row['status']!=='submitted') $timeline[]=['status'=>$row['status'],'at'=>$row['updated_at'],'note'=>$row['resolution_note'] ?: 'Status updated.'];
        $row['timeline']=$timeline;
        json_response(['item'=>$row]);
    }
}
