<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session();
$role=(($_SESSION['user']['role']??'')==='resident'?'resident':'public');
$guest=$role==='public';
page_start('Help & Support',['role'=>$role,'active'=>'help','heading'=>'Need a hand?','sub'=>'Support center, FAQs and local council contacts.']);
if($guest){
?><div class="app-shell">
<header class="topbar">
  <div class="page-title"><h1>Need a hand?</h1><p>Support center, FAQs and local council contacts.</p></div>
  <div class="actions"><a class="btn" href="/projects/ecokampala/pages/login.php">Sign in</a></div>
</header>
<main class="main">
<?php } ?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div class="section-title">Quick help</div>
  <div class="pill-row">
    <a class="pill" href="/projects/ecokampala/pages/resident/guides.php">Sorting guide</a>
    <a class="pill" href="/projects/ecokampala/pages/resident/schedule.php">Pickup schedule</a>
    <a class="pill" href="/projects/ecokampala/pages/resident/my-collector.php">My collector</a>
  </div>
</div>

<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">Frequently asked</div><div id="topics" class="list"><div class="empty">Loading...</div></div></div>

<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">LC1 &amp; KCCA contacts</div><div id="contacts" class="list"></div></div>

<div class="card card-pad">
  <div class="section-title">Send a support request</div>
  <form id="supportForm">
    <div class="field"><label for="topic">Topic</label><input name="topic" id="topic" required placeholder="e.g. Missed pickup"></div>
    <div class="field"><label for="sdesc">Description</label><textarea name="description" id="sdesc" required placeholder="Tell us what happened"></textarea></div>
    <div class="field"><label for="reply_mobile">Reply mobile number</label><input name="reply_mobile" id="reply_mobile" placeholder="+2567XXXXXXXX" required></div>
    <button class="btn btn-primary btn-block" type="submit">Submit request</button>
  </form>
  <p class="help" style="margin-top:.6rem">A support officer will reply by SMS to the number you provide.</p>
</div>
<script>
const isGuest=<?php echo $guest?'true':'false'; ?>;
(async()=>{
  if(isGuest){
    document.getElementById('topics').innerHTML='<div class="empty">Sign in to view FAQs and your zone contacts.</div>';
    document.getElementById('contacts').innerHTML='<div class="empty">Sign in to view LC1 and KCCA contacts.</div>';
    return;
  }
  try{ const t=await App.api('/help/topics'); const el=document.getElementById('topics'); el.innerHTML=''; t.items.forEach(x=>{ const d=document.createElement('details'); d.className='list-card'; d.style.marginBottom='.6rem'; d.innerHTML=`<summary style="cursor:pointer;font-weight:700">${App.esc(x.title)}</summary><div class="muted" style="margin-top:.4rem">${App.esc(x.body)}</div>`; el.appendChild(d); }); if(!t.items.length) el.innerHTML='<div class="empty">No topics available.</div>'; }catch(e){ document.getElementById('topics').innerHTML='<div class="empty">Topics unavailable.</div>'; }
  try{ const [lc,k]=await Promise.all([App.api('/contacts/lc1').catch(()=>({items:[]})), App.api('/contacts/kcca').catch(()=>({items:[]}))]); const c=document.getElementById('contacts'); c.innerHTML=''; [...lc.items,...k.items].forEach(x=>{ const d=document.createElement('div'); d.className='list-item'; d.innerHTML=`<div><strong>${App.esc(x.name)}</strong><div class="muted">${App.esc(x.phone||'')} ${x.email?('• '+App.esc(x.email)):''}</div></div>${x.phone?`<a class="btn btn-secondary" href="tel:${encodeURIComponent(x.phone)}">Call</a>`:''}`; c.appendChild(d); }); if(!c.children.length) c.innerHTML='<div class="empty">Contacts unavailable until verified.</div>'; }catch(e){}
})();
document.getElementById('supportForm').addEventListener('submit', async e=>{ e.preventDefault(); const fd=new FormData(e.target); const body={topic:fd.get('topic'),description:fd.get('description'),reply_mobile:fd.get('reply_mobile')}; try{ const r=await App.api('/support-requests',{method:'POST',body}); App.setAlert(ok,'success','Request submitted. Reference: '+r.reference); e.target.reset(); }catch(err){ App.setAlert(alert,'error',err.message||'Submit failed.'); } });
const alert=document.getElementById('alert'), ok=document.getElementById('ok');
</script>
<?php if($guest){ echo '</main></div>'; } page_end(['role'=>$role]); ?>
