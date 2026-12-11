<?php
require_once __DIR__.'/../../includes/portal_page.php';
portal_page_start('Authority Overview','dashboard','authority','Read-only oversight of waste reports, operations and depots.');
?>
<div id="alert" class="alert error" hidden></div>
<div class="grid grid-4" id="stats">
  <div class="card stat"><div class="label">Open reports</div><div class="value" id="statOpen">—</div><div class="meta" id="statReportsMeta"></div></div>
  <div class="card stat"><div class="label">Resolved</div><div class="value" id="statResolved">—</div><div class="meta" id="statResolvedMeta"></div></div>
  <div class="card stat"><div class="label">Today’s pickups</div><div class="value" id="statToday">—</div><div class="meta">Scheduled for today</div></div>
  <div class="card stat"><div class="label">Active depots</div><div class="value" id="statDepots">—</div><div class="meta" id="statCrewMeta"></div></div>
</div>
<div class="grid grid-2" style="margin-top:1rem">
  <section class="card card-pad">
    <div class="section-title">Report queue</div><h2 style="margin:.25rem 0 1rem">Recent open reports</h2>
    <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Category / resident</th><th>Zone</th><th>Status</th></tr></thead><tbody id="recentReports"><tr><td colspan="4" class="muted">Loading…</td></tr></tbody></table></div>
    <p><a class="btn btn-secondary" href="/projects/ecokampala/pages/authority/reports.php">Open report list</a></p>
  </section>
  <section class="card card-pad">
    <div class="section-title">Open reports by zone</div><h2 style="margin:.25rem 0 1rem">Zone workload</h2>
    <div class="table-wrap"><table><thead><tr><th>Division</th><th>Zone</th><th>Open</th></tr></thead><tbody id="zoneRows"><tr><td colspan="3" class="muted">Loading…</td></tr></tbody></table></div>
  </section>
</div>
<section class="card card-pad" style="margin-top:1rem">
  <div class="section-title">Oversight</div><h2 style="margin:.25rem 0 1rem">Explore operations</h2>
  <div class="list">
    <a class="list-item" href="/projects/ecokampala/pages/authority/reports.php"><span><strong>Report monitoring</strong><br><small class="muted">Review submitted, assigned and resolved reports</small></span><span>›</span></a>
    <a class="list-item" href="/projects/ecokampala/pages/authority/operations.php"><span><strong>Pickup operations</strong><br><small class="muted">View schedules and crew status</small></span><span>›</span></a>
    <a class="list-item" href="/projects/ecokampala/pages/authority/depots.php"><span><strong>Depot network</strong><br><small class="muted">Review depots, materials and rates</small></span><span>›</span></a>
  </div>
  <p class="help" style="margin-top:1rem">This portal is read-only. Report assignment and schedule changes are handled by administrators.</p>
</section>
<script>
(async()=>{const alert=document.getElementById('alert');try{const d=await App.api('/authority/summary'),c=d.counts||{};
document.getElementById('statOpen').textContent=c.reports_open??0;
document.getElementById('statReportsMeta').textContent=`${c.reports_total??0} total reports`;
document.getElementById('statResolved').textContent=c.reports_resolved??0;
document.getElementById('statResolvedMeta').textContent=`${c.support_open??0} open support requests`;
document.getElementById('statToday').textContent=c.schedules_today??0;
document.getElementById('statDepots').textContent=c.depots_active??0;
document.getElementById('statCrewMeta').textContent=`${c.crews_active??0} active crews · ${c.residents_total??0} residents`;
const rows=d.recent_reports||[];
document.getElementById('recentReports').innerHTML=rows.length?rows.map(r=>`<tr><td>${App.esc(r.reference_code||'')}</td><td>${App.esc(r.category_name||'')}<br><small>${App.esc(r.resident_name||'')}</small></td><td>${App.esc(r.zone_name||'—')}</td><td>${App.esc(r.status||'')}</td></tr>`).join(''):'<tr><td colspan="4" class="empty">No open reports.</td></tr>';
const zones=d.zones||[];
document.getElementById('zoneRows').innerHTML=zones.length?zones.map(z=>`<tr><td>${App.esc(z.division_name||'')}</td><td>${App.esc(z.zone_name||'')}</td><td>${App.esc(String(z.open_reports||0))}</td></tr>`).join(''):'<tr><td colspan="3" class="empty">No zones configured.</td></tr>';
}catch(e){App.setAlert(alert,'error',e.message||'Unable to load authority summary.');}})();
</script>
<?php page_end(['role'=>'authority']); ?>
