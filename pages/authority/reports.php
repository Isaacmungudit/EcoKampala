<?php
require_once __DIR__.'/../../includes/portal_page.php';
portal_page_start('Reports','reports','authority','Read-only view of resident waste reports and their resolution status.');
?>
<div id="alert" class="alert error" hidden></div>
<section class="card card-pad">
  <form id="filterForm" class="form-row">
    <div class="field"><label for="status">Status</label><select id="status"><option value="">All statuses</option><option value="submitted">Submitted</option><option value="assigned">Assigned</option><option value="in_progress">In progress</option><option value="resolved">Resolved</option><option value="rejected">Rejected</option></select></div>
    <div class="field" style="align-self:end"><button class="btn btn-primary" type="submit">Filter</button></div>
  </form>
  <p id="limitNote" class="help"></p>
  <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Category / resident</th><th>Location / zone</th><th>Assigned crew</th><th>Status</th><th>Submitted</th></tr></thead><tbody id="rows"><tr><td colspan="6">Loading…</td></tr></tbody></table></div>
</section>
<script>
async function loadReports(e){if(e)e.preventDefault();const box=document.getElementById('alert');App.setAlert(box,'error','');const p=new URLSearchParams();if(status.value)p.set('status',status.value);try{const d=await App.api('/authority/reports?'+p.toString()),rows=d.items||[];document.getElementById('limitNote').textContent=`Showing up to ${d.limit||100} matching reports.`;document.getElementById('rows').innerHTML=rows.length?rows.map(r=>`<tr><td>${App.esc(r.reference_code||'')}</td><td>${App.esc(r.category_name||'')}<br><small>${App.esc(r.resident_name||'')}</small></td><td>${App.esc(r.location_text||'')}<br><small>${App.esc(r.zone_name||'—')}</small></td><td>${App.esc(r.crew_name||'Unassigned')}</td><td><span class="badge ${r.status==='resolved'?'':r.status==='rejected'?'danger':'warn'}">${App.esc(r.status||'')}</span></td><td>${App.esc(r.submitted_at||'')}</td></tr>`).join(''):'<tr><td colspan="6" class="empty">No matching reports.</td></tr>';}catch(err){App.setAlert(box,'error',err.message||'Unable to load reports.');}}
document.getElementById('filterForm').addEventListener('submit',loadReports);loadReports();
</script>
<?php page_end(['role'=>'authority']); ?>
