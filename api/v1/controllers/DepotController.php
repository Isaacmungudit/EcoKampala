<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class DepotController {
    private static function operator(): array {
        $u = require_role(['depot_operator','admin']);
        $s = db()->prepare('SELECT role,status FROM users WHERE id=? LIMIT 1');
        $s->execute([(int)$u['id']]); $f = $s->fetch();
        if (!$f || !in_array($f['role'], ['depot_operator','admin'], true) || $f['status'] !== 'active') {
            $_SESSION = []; json_error('forbidden', 'Depot account is inactive.', 403);
        }
        return $u;
    }

    private static function depotIds(PDO $pdo, array $u): array {
        if (($u['role'] ?? '') === 'admin') {
            return array_map('intval', $pdo->query('SELECT id FROM depots WHERE active=1')->fetchAll(PDO::FETCH_COLUMN));
        }
        $s = $pdo->prepare('SELECT dv.depot_id FROM depot_verifiers dv JOIN depots d ON d.id=dv.depot_id WHERE dv.user_id=? AND d.active=1');
        $s->execute([(int)$u['id']]);
        return array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }

    private static function placeholders(array $ids): string {
        return implode(',', array_fill(0, count($ids), '?'));
    }

    public static function summary(): void {
        $u = self::operator(); $pdo = db(); $ids = self::depotIds($pdo, $u);
        if (!$ids) {
            json_response(['counts'=>['depots'=>0,'today'=>0,'total'=>0,'weight_kg'=>0,'points'=>0,'payout'=>0],'recent'=>[],'depots'=>[]]);
        }
        $ph = self::placeholders($ids);
        $stmt = $pdo->prepare("SELECT COUNT(*) total,
            COALESCE(SUM(CASE WHEN DATE(verified_at)=CURDATE() THEN 1 ELSE 0 END),0) today,
            COALESCE(SUM(weight_kg),0) weight_kg,
            COALESCE(SUM(points_awarded),0) points,
            COALESCE(SUM(payout_amount),0) payout
          FROM dropoff_verifications WHERE status='verified' AND depot_id IN ($ph)");
        $stmt->execute($ids); $counts = $stmt->fetch() ?: [];
        $counts['depots'] = count($ids);
        $recent = $pdo->prepare("SELECT dv.reference_code,dv.material_name,dv.weight_kg,dv.points_awarded,dv.payout_amount,dv.verified_at,d.name depot_name,u.full_name resident_name
          FROM dropoff_verifications dv JOIN depots d ON d.id=dv.depot_id JOIN residents r ON r.id=dv.resident_id JOIN users u ON u.id=r.user_id
          WHERE dv.status='verified' AND dv.depot_id IN ($ph) ORDER BY dv.id DESC LIMIT 8");
        $recent->execute($ids);
        $depots = $pdo->prepare("SELECT id,name FROM depots WHERE id IN ($ph) ORDER BY name"); $depots->execute($ids);
        json_response(['counts'=>$counts,'recent'=>$recent->fetchAll(),'depots'=>$depots->fetchAll()]);
    }

    public static function verifications(): void {
        $u = self::operator(); $pdo = db(); $ids = self::depotIds($pdo, $u);
        if (!$ids) { json_response(['items'=>[],'limit'=>100,'depots'=>[]]); }
        $ph = self::placeholders($ids);
        $depotId = (int)($_GET['depot_id'] ?? 0);
        $where = "dv.status='verified' AND dv.depot_id IN ($ph)";
        $args = $ids;
        if ($depotId > 0 && in_array($depotId, $ids, true)) { $where .= ' AND dv.depot_id=?'; $args[] = $depotId; }
        $stmt = $pdo->prepare("SELECT dv.reference_code,dv.material_name,dv.weight_kg,dv.points_awarded,dv.payout_amount,dv.verified_at,d.name depot_name,u.full_name resident_name,u.mobile resident_mobile
          FROM dropoff_verifications dv JOIN depots d ON d.id=dv.depot_id JOIN residents r ON r.id=dv.resident_id JOIN users u ON u.id=r.user_id
          WHERE $where ORDER BY dv.id DESC LIMIT 100");
        $stmt->execute($args);
        $depots = $pdo->prepare("SELECT id,name FROM depots WHERE id IN ($ph) ORDER BY name"); $depots->execute($ids);
        json_response(['items'=>$stmt->fetchAll(),'limit'=>100,'depots'=>$depots->fetchAll()]);
    }
}
