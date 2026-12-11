<?php
require_once __DIR__.'/../../includes/portal_page.php';
portal_page_start('Depot Overview','dashboard','depot_operator','Your assigned depots and verified drop-offs.');
?>
<div id="alert" class="alert error" hidden></div>
<div class="grid grid-2" id="stats">
  <div class="card stat"><div class="label">Assigned depots</div><div class="value" id="statDepots">—</div><div class="meta">Active assignments</div></div>
  <div class="card stat"><div class="label">Verified today</div><div class="value" id="statToday">—</div><div class="meta" id="statTotal"></div></div>
  <div class="card stat"><div class="label">Weight verified</div><div class="value" id="statWeight">—</div><div class="meta">Kilograms, all time</div></div>
  <div class="card stat"><div class="label">Points awarded</div><div class="value" id="statPoints">—</div><div class="meta" id="statPayout"></div></div>
</div>
<div class="card card-pad" style="margin-top:1rem">
  <div class="section-title">Quick actions</div>
  <div class="list">
    <a class="list-item" href="/projects/ecokampala/pages/depot/verify.php"><span><strong>Verify a drop-off</strong><br><small class="muted">Confirm a resident, material and weight</small></span><span>›</span></a>
    <a class="list-item" href="/projects/ecokampala/pages/depot/history.php"><span><strong>Verification history</strong><br><small class="muted">Review recent verified drop-offs</small></span><span>›</span></a>
  </div>
</div>
<section class="card card-pad" style="margin-top:1rem">
  <div class="section-title">Recent activity</div><h2 style="margin:.25rem 0 1rem">Latest verifications</h2>
  <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Resident / material</th><th>Weight</th><th>Points</th></tr></thead><tbody id="recent"><tr><td colspan="4" class="muted">Loading…</td></tr></tbody></table></div>
</section>
<script>
(async()=>{const alert=document.getElementById('alert');try{const d=await App.api('/depot/summary'),c=d.counts||{};
document.getElementById('statDepots').textContent=c.depots??0;
document.getElementById('statToday').textContent=c.today??0;
document.getElementById('statTotal').textContent=`${c.total??0} total verified`;
document.getElementById('statWeight').textContent=`${Number(c.weight_kg||0)} kg`;
document.getElementById('statPoints').textContent=Number(c.points||0);
document.getElementById('statPayout').textContent=`Payout ${Number(c.payout||0)}`;
const rows=d.recent||[];
document.getElementById('recent').innerHTML=rows.length?rows.map(r=>`<tr><td>${App.esc(r.reference_code||'')}</td><td>${App.esc(r.resident_name||'')}<br><small>${App.esc(r.material_name||'')} · ${App.esc(r.depot_name||'')}</small></td><td>${App.esc(String(r.weight_kg||0))} kg</td><td>${App.esc(String(r.points_awarded||0))}</td></tr>`).join(''):'<tr><td colspan="4" class="empty">No verifications yet.</td></tr>';
}catch(e){App.setAlert(alert,'error',e.message||'Unable to load depot summary.');}})();
</script>
<?php page_end(['role'=>'depot_operator']); ?>
