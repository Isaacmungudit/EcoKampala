<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Sorting Guide',['role'=>'resident','active'=>'guides','heading'=>'Sorting guide','sub'=>'Know what goes where. Save guides for offline use.']);
?>
<div id="alert" class="alert error" hidden></div><div id="offline" class="alert info" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div class="section-title">Guides</div>
  <div id="guides" class="list"><div class="empty">Loading...</div></div>
  <button class="btn btn-secondary btn-block" id="cacheBtn" type="button" style="margin-top:.9rem">Save guides offline</button>
</div>

<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">Guide detail</div><div id="detail" class="muted">Select a guide to read it.</div></div>

<div class="card card-pad"><div class="section-title">How to dispose</div><div id="options" class="list"></div></div>

<script>
async function load(){
  try{
    const g = await App.getCached('/guides','cache_guides',3600000);
    document.getElementById('offline').hidden=!g.offline; if(g.offline) document.getElementById('offline').textContent='Offline/cached guides. Last synced: '+new Date(g.ts).toLocaleString();
    const list=document.getElementById('guides'); list.innerHTML='';
    g.data.items.forEach(it=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=`<div><strong>${App.esc(it.title)}</strong><div class="muted">${App.esc(it.summary)}</div></div><button class="btn btn-secondary" data-id="${it.id}">View</button>`; list.appendChild(d); });
    list.querySelectorAll('[data-id]').forEach(b=>b.addEventListener('click',()=>show(b.dataset.id)));
    const opts=await App.getCached('/disposal-options','cache_disposal_options',3600000);
    const o=document.getElementById('options'); o.innerHTML=''; opts.data.items.forEach(it=>{ const div=document.createElement('div'); div.className='list-item'; div.innerHTML=`<div><strong>${App.esc(it.type)}</strong><div class="muted">${App.esc(it.description)}</div></div><span class="badge">${App.esc(it.action)}</span>`; o.appendChild(div); });
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load guides.'); }
}
async function show(id){
  try{ const d=await App.api('/guides/'+id); const g=d.item; App.setCache('cache_guide_'+id,g); document.getElementById('detail').innerHTML=`<h3 style="margin-top:0">${App.esc(g.title)}</h3><p>${App.esc(g.content)}</p>`; }
  catch(e){ const c=App.getCache('cache_guide_'+id); if(c){ const g=c.value; document.getElementById('detail').innerHTML=`<div class="alert info">Showing cached guide.</div><h3>${App.esc(g.title)}</h3><p>${App.esc(g.content)}</p>`; } else document.getElementById('detail').textContent=e.message||'Unable to load guide.'; }
}
document.getElementById('cacheBtn').addEventListener('click', async ()=>{ try{ const g=await App.api('/guides'); App.setCache('cache_guides',g); for(const it of g.items){ const d=await App.api('/guides/'+it.id); App.setCache('cache_guide_'+it.id,d.item);} App.setAlert(document.getElementById('offline'),'info','Guides saved for offline viewing on this device.'); document.getElementById('offline').hidden=false; }catch(e){ App.setAlert(document.getElementById('alert'),'error','Unable to cache guides.'); }});
load();
</script>
<?php page_end(['role'=>'resident']); ?>
