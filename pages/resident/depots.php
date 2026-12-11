<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Disposal Map',['role'=>'resident','active'=>'depots','heading'=>'E-Waste drop off','sub'=>'Find certified depots, accepted materials and opening hours.']);
?>
<div id="alert" class="alert error" hidden></div>

<div class="card card-pad">
  <div class="field" style="margin-bottom:.6rem"><label for="q">Search</label><input id="q" placeholder="Division, batteries, scrap..."></div>
  <div class="pill-row" style="margin-bottom:.75rem">
    <label class="pill"><input type="checkbox" id="batteries"> Takes batteries</label>
    <label class="pill"><input type="checkbox" id="cash"> Pays cash</label>
    <label class="pill"><input type="checkbox" id="openNow"> Open now</label>
  </div>
  <button class="btn btn-primary btn-block" id="searchBtn" type="button">Search depots</button>
</div>

<div class="card card-pad" style="margin-top:1rem"><div class="section-title"><?php echo ek_icon('pin'); ?> Nearby depots</div><div id="list" class="list"><div class="empty">Loading...</div></div></div>
<div class="card card-pad" style="margin-top:1rem"><div class="section-title">Depot details</div><div id="detail" class="muted">Select a depot to view accepted items.</div></div>

<script>
async function load(){
  const q=document.getElementById('q').value.trim();
  const params=new URLSearchParams(); if(q) params.set('q',q);
  if(document.getElementById('batteries').checked) params.set('batteries','1');
  if(document.getElementById('cash').checked) params.set('cash','1');
  if(document.getElementById('openNow').checked) params.set('open_now','1');
  try{
    const d=await App.api('/depots'+(params.toString()?`?${params}`:'')); const list=document.getElementById('list'); list.className='';
    if(!d.items.length){ list.innerHTML='<div class="empty">No depots found.</div>'; return; }
    list.innerHTML=d.items.map(it=>`<div class="list-card" style="margin-bottom:.7rem">
      <strong style="font-size:1rem">${App.esc(it.name)}</strong>
      <div class="muted" style="margin-top:.2rem">${App.esc(it.address)}</div>
      <div class="muted">${App.esc(it.opening_hours||'Hours not specified')}</div>
      <div class="help">Materials: ${App.esc(it.materials||'N/A')}</div>
      <div style="display:flex;gap:.5rem;margin-top:.6rem">
        <button class="btn btn-secondary" data-id="${it.id}">Details</button>
        <a class="btn btn-primary" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent((it.latitude&&it.longitude)?it.latitude+','+it.longitude:it.address)}">Directions</a>
      </div></div>`).join('');
    list.querySelectorAll('[data-id]').forEach(b=>b.addEventListener('click',()=>detail(b.dataset.id)));
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load depots.'); }
}
async function detail(id){
  const el=document.getElementById('detail'); el.textContent='Loading...';
  try{ const d=await App.api('/depots/'+id); const it=d.item;
    el.innerHTML=`<p><strong>${App.esc(it.name)}</strong></p><p class="muted">${App.esc(it.address)}</p><p><strong>Hours:</strong> ${App.esc(it.opening_hours||'Not specified')}</p><p><strong>Contact:</strong> ${App.esc(it.contact_phone||'Not available')}</p><div class="section-title">Accepted materials</div><ul>${(it.materials||[]).map(m=>`<li>${App.esc(m.material_name)} — ${App.esc(m.points_per_kg)} pts/kg</li>`).join('')||'<li>Not specified</li>'}</ul><div class="pill-row"><a class="btn btn-primary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent((it.latitude&&it.longitude)?it.latitude+','+it.longitude:it.address)}&travelmode=walking">Walk</a><a class="btn btn-secondary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent((it.latitude&&it.longitude)?it.latitude+','+it.longitude:it.address)}&travelmode=driving">Drive</a><a class="btn btn-secondary" target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=${encodeURIComponent((it.latitude&&it.longitude)?it.latitude+','+it.longitude:it.address)}">Boda</a></div>`;
  }catch(e){ el.textContent=e.message||'Unable to load depot.'; }
}
document.getElementById('searchBtn').addEventListener('click', load); load();
</script>
<?php page_end(['role'=>'resident']); ?>
