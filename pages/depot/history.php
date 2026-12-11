<?php
require_once __DIR__.'/../../includes/portal_page.php';
portal_page_start('Verification History','history','depot_operator','Verified drop-offs at your assigned depots.');
?>
<div id="alert" class="alert error" hidden></div>
<section class="card card-pad" style="margin-bottom:1rem">
  <form id="filterForm" class="form-row">
    <div class="field"><label for="depot_id">Depot</label><select id="depot_id"><option value="">All assigned depots</option></select></div>
    <div class="field" style="align-self:end"><button class="btn btn-primary" type="submit">Filter</button></div>
  </form>
  <p id="limitNote" class="help"></p>
  <div class="table-wrap"><table><thead><tr><th>Reference</th><th>Resident</th><th>Depot / material</th><th>Weight</th><th>Points / payout</th><th>Verified</th></tr></thead><tbody id="rows"><tr><td colspan="6">Loading…</td></tr></tbody></table></div>
</section>
<script>
const depotSelect=document.getElementById('depot_id');
let loadedDepots=false;
async function loadHistory(e){if(e)e.preventDefault();const box=document.getElementById('alert');App.setAlert(box,'error','');const p=new URLSearchParams();if(depotSelect.value)p.set('depot_id',depotSelect.value);try{const d=await App.api('/depot/verifications?'+p.toString());if(!loadedDepots){const keep=depotSelect.value;depotSelect.innerHTML='<option value="">All assigned depots</option>'+(d.depots||[]).map(x=>`<option value="${Number(x.id)}">${App.esc(x.name)}</option>`).join('');if(keep)depotSelect.value=keep;loadedDepots=true;}const rows=d.items||[];document.getElementById('limitNote').textContent=`Showing up to ${d.limit||100} records.`;document.getElementById('rows').innerHTML=rows.length?rows.map(r=>`<tr><td>${App.esc(r.reference_code||'')}</td><td>${App.esc(r.resident_name||'')}<br><small>${App.esc(r.resident_mobile||'')}</small></td><td>${App.esc(r.depot_name||'')}<br><small>${App.esc(r.material_name||'')}</small></td><td>${App.esc(String(r.weight_kg||0))} kg</td><td>${App.esc(String(r.points_awarded||0))} pts<br><small>${App.esc(String(r.payout_amount||0))}</small></td><td>${App.esc(r.verified_at||'')}</td></tr>`).join(''):'<tr><td colspan="6" class="empty">No verifications found.</td></tr>';}catch(err){App.setAlert(box,'error',err.message||'Unable to load verification history.');}}
document.getElementById('filterForm').addEventListener('submit',loadHistory);loadHistory();
</script>
<?php page_end(['role'=>'depot_operator']); ?>
