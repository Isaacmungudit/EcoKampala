<?php
require_once __DIR__.'/../../includes/portal_page.php';
portal_page_start('Depots','depots','authority','Read-only review of depot locations, accepted materials and rates.');
?>
<div id="alert" class="alert error" hidden></div>
<div id="cards" class="grid grid-2"><div class="card card-pad muted">Loading depot directory…</div></div>
<p class="help" style="margin-top:1rem">Depot and material configuration is administrator-only. Confirm all addresses, materials and rates with the responsible operator before relying on them.</p>
<script>
(async()=>{const alert=document.getElementById('alert');try{const d=await App.api('/authority/depots'),items=d.items||[];document.getElementById('cards').innerHTML=items.length?items.map(x=>`<article class="card card-pad"><div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start"><div><h2 style="margin:.1rem 0 .35rem">${App.esc(x.name||'')}</h2><div>${App.esc(x.address||'')}</div></div><span class="badge ${Number(x.active)?'':'muted'}">${Number(x.active)?'Active':'Inactive'}</span></div><p class="help">${App.esc(x.opening_hours||'Hours not set')} · ${App.esc(x.contact_phone||'No phone listed')}</p><div class="section-title">Accepted materials</div>${(x.materials||[]).length?`<div class="table-wrap"><table><thead><tr><th>Material</th><th>Points/kg</th><th>Payout/kg</th></tr></thead><tbody>${x.materials.map(m=>`<tr><td>${App.esc(m.material_name||'')}</td><td>${App.esc(String(m.points_per_kg))}</td><td>${App.esc(String(m.payout_per_kg))}</td></tr>`).join('')}</tbody></table></div>`:'<p class="muted">No materials configured.</p>'}</article>`).join(''):'<div class="card card-pad empty">No depots configured.</div>';}catch(e){App.setAlert(alert,'error',e.message||'Unable to load depots.');}})();
</script>
<?php page_end(['role'=>'authority']); ?>
