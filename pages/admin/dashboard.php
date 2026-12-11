<?php
require_once __DIR__.'/../../includes/admin_page.php';
admin_page_start('Administration','dashboard','Operational overview. Verify live data before making service decisions.');
?>
<div id="alert" class="alert error" hidden></div>
<div class="grid grid-4" id="stats">
  <div class="card stat"><div class="label">Active people</div><div class="value" id="usersActive">—</div><div class="meta" id="usersMeta"></div></div>
  <div class="card stat"><div class="label">Open reports</div><div class="value" id="reportsOpen">—</div><div class="meta" id="reportsMeta"></div></div>
  <div class="card stat"><div class="label">Today’s pickups</div><div class="value" id="todaySchedules">—</div><div class="meta">Scheduled for today</div></div>
  <div class="card stat"><div class="label">Active depots</div><div class="value" id="activeDepots">—</div><div class="meta" id="crewMeta"></div></div>
</div>
<div class="grid grid-2" style="margin-top:1rem">
  <section class="card card-pad">
    <div class="section-title">Report queue</div><h2 style="margin:.25rem 0 1rem">Recent open reports</h2>
    <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Category / resident</th><th>Status</th></tr></thead><tbody id="recentReports"><tr><td colspan="3" class="muted">Loading…</td></tr></tbody></table></div>
    <p><a class="btn btn-secondary" href="/projects/ecokampala/pages/admin/reports.php">Open report triage</a></p>
  </section>
  <section class="card card-pad">
    <div class="section-title">Admin workspace</div><h2 style="margin:.25rem 0 1rem">Manage operations</h2>
    <div class="list">
      <a class="list-item" href="/projects/ecokampala/pages/admin/users.php"><span><strong>People directory</strong><br><small class="muted">Review account roles and status</small></span><span>›</span></a>
      <a class="list-item" href="/projects/ecokampala/pages/admin/operations.php"><span><strong>Pickup operations</strong><br><small class="muted">Create or cancel future schedules</small></span><span>›</span></a>
      <a class="list-item" href="/projects/ecokampala/pages/admin/depots.php"><span><strong>Depot directory</strong><br><small class="muted">View depots, accepted materials and verifiers</small></span><span>›</span></a>
    </div>
    <p class="help" style="margin-top:1rem">SMS, voice, push and payment services are not connected. This dashboard does not dispatch notifications or payments.</p>
  </section>
</div>
<section class="card card-pad" style="margin-top:1rem"><div class="section-title">Accountability</div><h2 style="margin:.25rem 0 1rem">Recent admin actions</h2><div class="table-wrap"><table><thead><tr><th>When</th><th>Administrator</th><th>Action</th><th>Record / details</th></tr></thead><tbody id="auditRows"><tr><td colspan="4">Loading…</td></tr></tbody></table></div><p class="help">Writes made through this portal are recorded in the admin audit log.</p></section>
<script>
(async()=>{const alert=document.getElementById('alert');try{const d=await App.api('/admin/summary'),c=d.counts||{};document.getElementById('usersActive').textContent=c.users_active??0;document.getElementById('usersMeta').textContent=`${c.users_pending??0} pending · ${c.users_total??0} total`;document.getElementById('reportsOpen').textContent=c.reports_open??0;document.getElementById('reportsMeta').textContent=`${c.reports_unassigned??0} unassigned · ${c.reports_total??0} total`;document.getElementById('todaySchedules').textContent=c.schedules_today??0;document.getElementById('activeDepots').textContent=c.depots_active??0;document.getElementById('crewMeta').textContent=`${c.crews_active??0} active crews · ${c.support_open??0} open support requests`;const rows=d.recent_reports||[];document.getElementById('recentReports').innerHTML=rows.length?rows.map(r=>`<tr><td>${App.esc(r.reference_code||'')}</td><td>${App.esc(r.category_name||'')}<br><small>${App.esc(r.resident_name||'')}</small></td><td>${App.esc(r.status||'')}</td></tr>`).join(''):'<tr><td colspan="3" class="empty">No open reports.</td></tr>';const audits=d.recent_actions||[];document.getElementById('auditRows').innerHTML=audits.length?audits.map(a=>`<tr><td>${App.esc(a.created_at||'')}</td><td>${App.esc(a.admin_name||'')}</td><td>${App.esc(a.action||'')}</td><td>${App.esc(a.entity_type||'')} #${App.esc(String(a.entity_id||''))}<br><small>${App.esc(a.details_json||'')}</small></td></tr>`).join(''):'<tr><td colspan="4" class="empty">No admin actions recorded yet.</td></tr>';}catch(e){App.setAlert(alert,'error',e.message||'Unable to load admin summary.');}})();
</script>
<?php page_end(['role'=>'admin']); ?>