<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Direct Calls',['role'=>'resident','active'=>'calls','heading'=>'Direct calls','sub'=>'Your community, a call away. Calls use your device dialer.']);
?>
<div id="alert" class="alert error" hidden></div>
<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">Community contacts</div><div id="contacts" class="list"></div></div>
<div class="card card-pad"><div class="section-title">Recent calls</div><div id="calls" class="list"></div></div>
<div class="help" style="margin-top:.8rem">Phone calls use airtime. Video calls use data.</div>
<script>
async function load(){
  try{ const [c,cl]=await Promise.all([App.api('/contacts'),App.api('/calls')]);
    const list=document.getElementById('contacts'); list.className=''; list.innerHTML=''; c.items.forEach(x=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=`<div><strong>${App.esc(x.name)}</strong><div class="muted">${App.esc(x.type)} • ${App.esc(x.phone||'No phone')}</div></div><div>${x.phone?`<a class="btn btn-primary" href="tel:${encodeURIComponent(x.phone)}" data-log='${JSON.stringify({contact_id:x.id,contact_name:x.name,phone_number:x.phone})}'>Call</a>`:''}</div>`; list.appendChild(d); });
    list.querySelectorAll('[data-log]').forEach(a=>a.addEventListener('click', async ()=>{ const payload=JSON.parse(a.dataset.log); payload.direction='outgoing'; payload.status='initiated'; try{ await App.api('/calls',{method:'POST',body:payload}); setTimeout(load,500); }catch(e){} }));
    const clist=document.getElementById('calls'); clist.className=''; clist.innerHTML=''; if(!cl.items.length){ clist.innerHTML='<div class="empty">No call logs.</div>'; return; }
    cl.items.forEach(x=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=`<div><strong>${App.esc(x.contact_name)}</strong><div class="muted">${App.esc(x.phone_number)} • ${App.fmtDateTime(x.call_time)}</div></div><span class="badge muted">${App.esc(x.status)}</span>`; clist.appendChild(d); });
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message); }
}
load();
</script>
<?php page_end(['role'=>'resident']); ?>
