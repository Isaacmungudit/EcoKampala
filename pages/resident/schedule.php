<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Schedule',['role'=>'resident','active'=>'schedule','heading'=>'Collection schedule','sub'=>'Upcoming pickups for your zone. Cached for offline viewing.']);
?>
<div id="alert" class="alert error" hidden></div><div id="offline" class="alert info" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div style="display:flex;gap:.75rem;align-items:center;justify-content:space-between;flex-wrap:wrap">
    <div>
      <div class="eyebrow">Free SMS eve-alerts</div>
      <div class="lead" style="margin-top:.25rem">Get an SMS the night before collection — works even without mobile data.</div>
    </div>
    <span class="badge">0 UGX</span>
  </div>
</div>

<div class="card card-pad">
  <div class="section-title"><?php echo ek_icon('calendar'); ?> Upcoming pickups</div>
  <div id="rows" class="list"><div class="empty">Loading...</div></div>
</div>

<script>
const STATUS_CLASS={scheduled:'',en_route:'warn',completed:'muted',missed:'danger',delayed:'warn',cancelled:'danger'};
function card(it){
  const badge=STATUS_CLASS[it.status]||'';
  return `<div class="list-card" style="margin-bottom:.7rem">
    <div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start">
      <div>
        <strong style="font-size:1rem">${App.esc(it.waste_type)}</strong>
        <div class="muted" style="margin-top:.2rem">${App.fmtDate(it.pickup_date)} • ${App.esc(it.time_window)}</div>
        <div class="muted">Crew: ${App.esc(it.crew_name||'Assigned crew')}</div>
      </div>
      <span class="badge ${badge}">${App.esc(it.status)}</span>
    </div>
    <div style="display:flex;gap:.5rem;margin-top:.7rem">
      <button class="btn btn-secondary" data-alert="${it.id}" data-active="${it.has_alert?1:0}">${it.has_alert?'Turn off SMS':'Get SMS reminder'}</button>
    </div>
  </div>`;
}
async function loadSchedule(){
  try{
    const {data,offline,ts} = await App.getCached('/schedule','cache_schedule',300000);
    document.getElementById('offline').hidden=!offline;
    if(offline) document.getElementById('offline').textContent='Offline/cached view. Last synced: ' + new Date(ts).toLocaleString();
    const rows=document.getElementById('rows'); rows.className='';
    if(!data.items.length){ rows.innerHTML='<div class="empty">No schedule available.</div>'; return; }
    rows.innerHTML=data.items.map(card).join('');
    rows.querySelectorAll('[data-alert]').forEach(btn=>btn.addEventListener('click', async ()=>{
      const id=btn.dataset.alert; const active=btn.dataset.active==='1';
      btn.disabled=true;
      try{
        if(active) await App.api(`/schedule/${id}/alert`,{method:'DELETE'}); else await App.api(`/schedule/${id}/alert`,{method:'POST',body:{channel:'sms'}});
        await loadSchedule();
      }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Unable to update reminder.'); }
      finally{ btn.disabled=false; }
    }));
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load schedule.'); }
}
loadSchedule();
</script>
<?php page_end(['role'=>'resident']); ?>
