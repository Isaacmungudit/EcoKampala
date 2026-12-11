<?php
require_once __DIR__.'/../../includes/portal_page.php';
portal_page_start('Operations','operations','authority','Read-only view of pickup schedules and crew status.');
?>
<div id="alert" class="alert error" hidden></div>
<div class="grid grid-2">
  <section class="card card-pad">
    <div class="section-title">Schedules</div><h2 style="margin:.25rem 0 1rem">Pickup schedule list</h2>
    <div class="table-wrap"><table><thead><tr><th>Date / time</th><th>Zone / crew</th><th>Waste</th><th>Status</th></tr></thead><tbody id="rows"><tr><td colspan="4">Loading…</td></tr></tbody></table></div>
    <p class="help">Latest 100 schedules. Schedule creation and cancellation are administrator-only actions.</p>
  </section>
  <section class="card card-pad">
    <div class="section-title">Crews</div><h2 style="margin:.25rem 0 1rem">Collection crews</h2>
    <div class="table-wrap"><table><thead><tr><th>Crew</th><th>Status</th></tr></thead><tbody id="crewRows"><tr><td colspan="2">Loading…</td></tr></tbody></table></div>
  </section>
</div>
<script>
(async()=>{const alert=document.getElementById('alert');try{const d=await App.api('/authority/operations');
const rows=d.schedules||[];
document.getElementById('rows').innerHTML=rows.length?rows.map(s=>`<tr><td><strong>${App.esc(s.pickup_date||'')}</strong><br><small>${App.esc(s.time_window||'')}</small></td><td>${App.esc(s.zone_name||'')}<br><small>${App.esc(s.crew_name||'Unassigned')}</small></td><td>${App.esc(s.waste_type||'')}<br><small>${App.esc(s.notes||'')}</small></td><td>${App.esc(s.status||'')}</td></tr>`).join(''):'<tr><td colspan="4" class="empty">No schedules found.</td></tr>';
const crews=d.crews||[];
document.getElementById('crewRows').innerHTML=crews.length?crews.map(c=>`<tr><td>${App.esc(c.name||'')}</td><td><span class="badge ${c.status==='active'?'':'muted'}">${App.esc(c.status||'')}</span></td></tr>`).join(''):'<tr><td colspan="2" class="empty">No crews configured.</td></tr>';
}catch(e){App.setAlert(alert,'error',e.message||'Unable to load operations.');}})();
</script>
<?php page_end(['role'=>'authority']); ?>
