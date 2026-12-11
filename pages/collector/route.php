<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['collector','admin'])){header('Location:/projects/ecokampala/pages/login.php');exit;}
$firstName=trim(explode(' ',(string)($_SESSION['user']['name']??'Collector'))[0]);
page_start("Today's Route",['role'=>'collector','active'=>'route','heading'=>'Today\'s route','sub'=>date('l, j M').' • '.$firstName.', here are your assigned stops.']);
?>
<div id="alert" class="alert error" hidden></div>

<div class="hero">
  <div class="eyebrow">Collection progress</div>
  <div style="font-size:1.8rem;font-weight:800;margin:.2rem 0" id="progress">-</div>
  <div style="color:rgba(255,255,255,.85)">Stops completed today</div>
  <div style="display:flex;gap:.6rem;margin-top:.8rem;flex-wrap:wrap">
    <span class="badge chip-accent" id="status">-</span>
    <a class="btn" style="background:#fff;color:var(--teal-700)" href="/projects/ecokampala/pages/collector/delay.php"><?php echo ek_icon('clock'); ?> Post delay</a>
  </div>
</div>

<div class="card card-pad" style="margin-top:1rem"><div class="section-title"><?php echo ek_icon('list'); ?> Stops</div><div id="stops" class="list"><div class="empty">Loading...</div></div></div>
<script>
async function load(){ try{ const d=await App.api('/collector/route'); document.getElementById('progress').textContent=`${d.progress.completed} / ${d.progress.total}`; document.getElementById('status').textContent=d.schedule?d.schedule.status:'No schedule';
  const el=document.getElementById('stops'); el.innerHTML=''; if(!d.stops.length){ el.innerHTML='<div class="empty">No stops assigned for today.</div>'; return; }
  d.stops.forEach(s=>{ const div=document.createElement('div'); div.className='list-card'; div.style.marginBottom='.7rem'; const maps=`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(s.address)}`;
    div.innerHTML=`<div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start"><div><div class="eyebrow">Stop #${s.stop_order}</div><strong style="font-size:1rem">${App.esc(s.address)}</strong><div class="muted">${App.esc(s.landmark||'')}</div><div class="muted">Resident: ${App.esc(s.resident_name||'N/A')} ${s.resident_mobile?`• <a href="tel:${encodeURIComponent(s.resident_mobile)}">${App.esc(s.resident_mobile)}</a>`:''}</div></div><span class="badge ${s.status==='collected'?'muted':s.status==='problem'?'danger':'warn'}">${App.esc(s.status)}</span></div><div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.7rem"><a class="btn btn-secondary" target="_blank" href="${maps}">Navigate</a><button class="btn btn-primary" data-status="collected" data-id="${s.id}">Mark collected</button><button class="btn btn-secondary" data-status="problem" data-id="${s.id}">Problem</button></div>`;
    el.appendChild(div);
  });
  el.querySelectorAll('[data-status]').forEach(b=>b.addEventListener('click', async ()=>{
    if(b.dataset.status==='problem'){ const type=prompt('Problem type: Waste not ready / Access blocked / Mixed waste / Other','Waste not ready'); if(!type) return; const note=prompt('Optional note','')||''; await App.api(`/collector/stops/${b.dataset.id}/problem`,{method:'POST',body:{problem_type:type,note}}); }
    else await App.api(`/collector/stops/${b.dataset.id}/status`,{method:'POST',body:{status:'collected'}});
    load();
  }));
 }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message); }}
load();
</script>
<?php page_end(['role'=>'collector']); ?>
