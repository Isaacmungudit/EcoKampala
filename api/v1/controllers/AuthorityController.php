<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class AuthorityController {
    private static function authority(): array {
        $u = require_role(['authority','admin']);
        $s = db()->prepare('SELECT role,status FROM users WHERE id=? LIMIT 1');
        $s->execute([(int)$u['id']]); $f = $s->fetch();
        if (!$f || !in_array($f['role'], ['authority','admin'], true) || $f['status'] !== 'active') {
            $_SESSION = []; json_error('forbidden', 'Authority account is inactive.', 403);
        }
        return $u;
    }

    public static function summary(): void {
        self::authority(); $pdo = db();
        $counts = $pdo->query("SELECT
          (SELECT COUNT(*) FROM users) users_total,
          (SELECT COUNT(*) FROM users WHERE role='resident') residents_total,
          (SELECT COUNT(*) FROM users WHERE role='collector') collectors_total,
          (SELECT COUNT(*) FROM waste_reports) reports_total,
          (SELECT COUNT(*) FROM waste_reports WHERE status IN ('submitted','assigned','in_progress')) reports_open,
          (SELECT COUNT(*) FROM waste_reports WHERE status='resolved') reports_resolved,
          (SELECT COUNT(*) FROM depots WHERE active=1) depots_active,
          (SELECT COUNT(*) FROM collector_crews WHERE status='active') crews_active,
          (SELECT COUNT(*) FROM support_requests WHERE status='open') support_open,
          (SELECT COUNT(*) FROM pickup_schedules WHERE pickup_date=CURDATE()) schedules_today")->fetch();
        $s = $pdo->query("SELECT wr.id,wr.reference_code,wr.status,wr.location_text,wr.submitted_at,rc.name category_name,u.full_name resident_name,cc.name crew_name
          FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id JOIN residents r ON r.id=wr.resident_id JOIN users u ON u.id=r.user_id
          LEFT JOIN collector_crews cc ON cc.id=wr.assigned_crew_id
          WHERE wr.status IN ('submitted','assigned','in_progress') ORDER BY wr.submitted_at DESC LIMIT 8");
        $recent = $s->fetchAll();
        $zones = $pdo->query("SELECT z.name zone_name,d.name division_name,
            (SELECT COUNT(*) FROM waste_reports wr JOIN residents r ON r.id=wr.resident_id WHERE r.zone_id=z.id AND wr.status IN ('submitted','assigned','in_progress')) open_reports
          FROM zones z JOIN divisions d ON d.id=z.division_id ORDER BY d.name,z.name")->fetchAll();
        json_response(['counts'=>$counts,'recent_reports'=>$recent,'zones'=>$zones]);
    }

    public static function reports(): void {
        self::authority(); $status = trim((string)($_GET['status'] ?? '')); $where = ''; $params = [];
        if (in_array($status, ['submitted','assigned','in_progress','resolved','rejected'], true)) { $where = 'WHERE wr.status=?'; $params[] = $status; }
        $s = db()->prepare("SELECT wr.id,wr.reference_code,wr.status,wr.location_text,wr.description,wr.submitted_at,wr.resolved_at,
          rc.name category_name,u.full_name resident_name,cc.name crew_name,z.name zone_name
          FROM waste_reports wr JOIN report_categories rc ON rc.id=wr.category_id JOIN residents r ON r.id=wr.resident_id
          JOIN users u ON u.id=r.user_id LEFT JOIN zones z ON z.id=r.zone_id LEFT JOIN collector_crews cc ON cc.id=wr.assigned_crew_id $where
          ORDER BY FIELD(wr.status,'submitted','assigned','in_progress','resolved','rejected'),wr.submitted_at DESC LIMIT 100");
        $s->execute($params);
        json_response(['items'=>$s->fetchAll(),'limit'=>100]);
    }

    public static function operations(): void {
        self::authority(); $pdo = db();
        $s = $pdo->query("SELECT ps.id,z.name zone_name,cc.name crew_name,ps.pickup_date,ps.time_window,ps.waste_type,ps.status,ps.notes
          FROM pickup_schedules ps JOIN zones z ON z.id=ps.zone_id LEFT JOIN collector_crews cc ON cc.id=ps.crew_id
          ORDER BY ps.pickup_date DESC,ps.id DESC LIMIT 100");
        json_response(['schedules'=>$s->fetchAll(),'crews'=>$pdo->query("SELECT id,name,status FROM collector_crews ORDER BY name")->fetchAll(),'limit'=>100]);
    }

    public static function depots(): void {
        self::authority(); $pdo = db();
        $items = $pdo->query('SELECT id,name,address,opening_hours,accepts_batteries,cash_payment_available,contact_phone,active FROM depots ORDER BY name')->fetchAll();
        $m = $pdo->prepare('SELECT material_name,points_per_kg,payout_per_kg FROM depot_materials WHERE depot_id=? ORDER BY material_name');
        foreach ($items as &$depot) { $m->execute([(int)$depot['id']]); $depot['materials'] = $m->fetchAll(); }
        unset($depot);
        json_response(['items'=>$items]);
    }
}
