<?php
declare(strict_types=1);
require_once __DIR__ . '/../utils/validate.php';

class ContentController {
    private static function resident() { $u=require_role(['resident']); $pdo=db(); $s=$pdo->prepare('SELECT r.* FROM residents r WHERE r.user_id=?'); $s->execute([$u['id']]); $r=$s->fetch(); if(!$r) json_error('not_found','Resident not found',404); return $r; }

    public static function depots(): void {
        require_auth(); $pdo=db();
        $q = trim((string)($_GET['q'] ?? ''));
        $openNow = isset($_GET['open_now']) && $_GET['open_now']=='1';
        $batteries = isset($_GET['batteries']) && $_GET['batteries']=='1';
        $cash = isset($_GET['cash']) && $_GET['cash']=='1';
        $sql = 'SELECT d.*, GROUP_CONCAT(dm.material_name ORDER BY dm.material_name SEPARATOR ", ") materials FROM depots d LEFT JOIN depot_materials dm ON dm.depot_id=d.id WHERE d.active=1';
        $args=[];
        if($q!==''){ $sql.=' AND (d.name LIKE ? OR d.address LIKE ? OR dm.material_name LIKE ?)'; $args[]="%$q%"; $args[]="%$q%"; $args[]="%$q%"; }
        if($batteries) $sql.=' AND d.accepts_batteries=1';
        if($cash) $sql.=' AND d.cash_payment_available=1';
        $sql.=' GROUP BY d.id ORDER BY d.name';
        $stmt=$pdo->prepare($sql); $stmt->execute($args); $items=$stmt->fetchAll();
        if($openNow) { $now=new DateTimeImmutable('now', new DateTimeZone('Africa/Kampala')); $items=array_values(array_filter($items, fn($d)=>self::isOpenNow($d['opening_hours'] ?? null, $now)!==false)); }
        json_response(['items'=>$items,'filters_note'=>'"Open now" uses published opening hours (Africa/Kampala); verify in depot details.']);
    }
    public static function depot(array $p): void {
        require_auth(); $pdo=db(); $stmt=$pdo->prepare('SELECT * FROM depots WHERE id=? AND active=1'); $stmt->execute([(int)$p['id']]); $d=$stmt->fetch();
        if(!$d) json_error('not_found','Depot not found',404);
        $m=$pdo->prepare('SELECT material_name, points_per_kg, payout_per_kg FROM depot_materials WHERE depot_id=? ORDER BY material_name'); $m->execute([$d['id']]);
        $d['materials']=$m->fetchAll(); json_response(['item'=>$d]);
    }

    public static function guides(): void { require_auth(); $items=self::guideData(); json_response(['items'=>array_map(fn($g)=>['id'=>$g['id'],'title'=>$g['title'],'summary'=>$g['summary']],$items)]); }
    public static function guide(array $p): void { require_auth(); foreach(self::guideData() as $g){ if($g['id']==$p['id']) json_response(['item'=>$g]); } json_error('not_found','Guide not found',404); }
    public static function disposalOptions(): void { require_auth(); json_response(['items'=>[
        ['type'=>'Household collection','description'=>'Use scheduled zone pickup for general waste and approved recyclables.','action'=>'View schedule'],
        ['type'=>'Specialist drop-off','description'=>'Take e-waste, batteries, and hazardous items to approved depots.','action'=>'Find depots'],
        ['type'=>'Community reporting','description'=>'Report illegal dumping or overflowing bins for follow-up.','action'=>'Report issue'],
    ]]); }
    private static function isOpenNow(?string $hours, DateTimeImmutable $now): ?bool {
        $hours = trim((string)$hours);
        if ($hours === '') return null;
        $h = strtoupper(str_replace(['–','—'], '-', $hours));
        if (str_contains($h, '24/7') || str_contains($h, '24 HOURS')) return true;
        if (!preg_match('/^([A-Z]{3})\s*-\s*([A-Z]{3})\s+(\d{1,2})(?::?(\d{2}))?\s*-\s*(\d{1,2})(?::?(\d{2}))?$/', $h, $m)) return null;
        $days = ['SUN'=>0,'MON'=>1,'TUE'=>2,'WED'=>3,'THU'=>4,'FRI'=>5,'SAT'=>6];
        if (!isset($days[$m[1]], $days[$m[2]])) return null;
        $startDay = $days[$m[1]]; $endDay = $days[$m[2]];
        $startMin = ((int)$m[3]) * 60 + (int)($m[4] !== '' ? $m[4] : 0);
        $endMin = ((int)$m[5]) * 60 + (int)($m[6] !== '' ? $m[6] : 0);
        $today = (int)$now->format('w');
        $cur = ((int)$now->format('G')) * 60 + (int)$now->format('i');
        $inDays = $startDay <= $endDay ? ($today >= $startDay && $today <= $endDay) : ($today >= $startDay || $today <= $endDay);
        if (!$inDays) return false;
        if ($startMin <= $endMin) return $cur >= $startMin && $cur < $endMin;
        return $cur >= $startMin || $cur < $endMin;
    }

    private static function guideData(): array { return [
        ['id'=>'batteries','title'=>'Batteries','summary'=>'Store safely and never burn.','content'=>"Do not place batteries in household fires. Tape terminals for damaged lithium batteries. Take to a depot that accepts batteries."],
        ['id'=>'pcb','title'=>'PCB and electronic boards','summary'=>'Handle e-waste carefully.','content'=>'Electronic boards may contain hazardous materials. Keep dry, avoid breaking, and deliver to an approved e-waste depot.'],
        ['id'=>'glass','title'=>'Glass','summary'=>'Prevent injury and contamination.','content'=>'Rinse glass containers, separate from hazardous waste, and wrap broken glass before transport.'],
        ['id'=>'plastics','title'=>'Plastics','summary'=>'Clean and sort before disposal.','content'=>'Rinse containers, remove food residue, and follow local collection guidance for recyclable plastics.'],
    ]; }
}
