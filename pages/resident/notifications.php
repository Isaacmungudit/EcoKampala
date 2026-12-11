<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Notifications',['role'=>'resident','active'=>'notifications','heading'=>'Notifications','sub'=>'Your EcoKampala updates.','top_action'=>'<button class="btn" id="readAll" type="button">Mark all read</button>']);
?>
<div id="alert" class="alert error" hidden></div>
<div class="card card-pad"><div id="list" class="list"><div class="empty">Loading...</div></div></div>
<script>
async function load(){
  try{ const d=await App.api('/notifications'); const list=document.getElementById('list'); list.innerHTML='';
    if(!d.items.length){ list.innerHTML='<div class="empty">No notifications.</div>'; return; }
    d.items.forEach(n=>{ const div=document.createElement('div'); div.className='list-item'; div.innerHTML=`<div><strong>${App.esc(n.title)}</strong> ${n.is_read?'<span class="badge muted">Read</span>':'<span class="badge">Unread</span>'}<div class="muted">${App.fmtDateTime(n.created_at)}</div><div>${App.esc(n.body)}</div></div><div>${n.is_read?'':`<button class="btn btn-secondary" data-id="${n.id}">Mark read</button>`}</div>`; list.appendChild(div); });
    list.querySelectorAll('[data-id]').forEach(b=>b.addEventListener('click',async()=>{ try{ await App.api('/notifications/'+b.dataset.id+'/read',{method:'PATCH'}); load(); }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message); }}));
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load notifications.'); }
}
document.getElementById('readAll').addEventListener('click', async ()=>{ try{ await App.api('/notifications/read-all',{method:'POST'}); load(); }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message); } });
load();
</script>
<?php page_end(['role'=>'resident']); ?>
