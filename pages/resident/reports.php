<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('My Reports',['role'=>'resident','active'=>'reports','heading'=>'My reports','sub'=>'Track submitted reports and resolution status.','top_action'=>'<a class="btn" href="/projects/ecokampala/pages/resident/report-new.php">'.ek_icon('add').' New</a>']);
?>
<div id="alert" class="alert error" hidden></div>
<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">Recent reports</div><div id="rows" class="list"><div class="empty">Loading...</div></div></div>
<div class="card card-pad"><div class="section-title">Report detail</div><div id="detail" class="muted">Select a report to view details.</div></div>
<script>
async function load(){
  try{
    const d=await App.api('/reports'); const rows=document.getElementById('rows'); rows.className=''; rows.innerHTML='';
    if(!d.items.length){ rows.innerHTML='<div class="empty">No reports yet.</div>'; return; }
    d.items.forEach(r=>{
      const cls={submitted:'',assigned:'warn',in_progress:'warn',resolved:'muted',rejected:'danger'}[r.status]||'';
      const div=document.createElement('div'); div.className='list-card'; div.style.marginBottom='.6rem';
      div.innerHTML=`<div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start"><div><strong>${App.esc(r.category_name)}</strong><div class="muted">${App.esc(r.reference_code)}</div><div class="muted">${App.fmtDateTime(r.submitted_at)}</div></div><span class="badge ${cls}">${App.esc(r.status)}</span></div><button class="btn btn-secondary" style="margin-top:.6rem" data-id="${r.id}">View details</button>`;
      rows.appendChild(div);
    });
    rows.querySelectorAll('[data-id]').forEach(b=>b.addEventListener('click',()=>show(b.dataset.id)));
  }catch(e){ App.setAlert(document.getElementById('alert'),'error',e.message||'Failed to load reports.'); }
}
async function show(id){
  const el=document.getElementById('detail'); el.textContent='Loading...';
  try{
    const d=await App.api('/reports/'+id); const r=d.item;
    el.innerHTML=`<p><strong>Reference:</strong> ${App.esc(r.reference_code)}</p><p><strong>Category:</strong> ${App.esc(r.category_name)}</p><p><strong>Location:</strong> ${App.esc(r.location_text)}</p><p><strong>Description:</strong> ${App.esc(r.description)}</p><p><strong>Status:</strong> ${App.esc(r.status)}</p>${r.resolution_note?`<p><strong>Resolution:</strong> ${App.esc(r.resolution_note)}</p>`:''}<div class="section-title">Photos</div><div style="display:flex;gap:.5rem;flex-wrap:wrap;margin-top:.5rem">${(r.photos||[]).map(p=>`<img src="/projects/ecokampala${App.esc(p.file_path)}" alt="Report photo" style="width:110px;height:84px;object-fit:cover;border-radius:10px;border:1px solid var(--line)">`).join('')||'<span class="muted">No photos</span>'}</div><div class="section-title">Timeline</div><ul>${(r.timeline||[]).map(t=>`<li><strong>${App.esc(t.status)}</strong> — ${App.fmtDateTime(t.at)}: ${App.esc(t.note||'')}</li>`).join('')}</ul>`;
  }catch(e){ el.textContent=e.message||'Unable to load report.'; }
}
load();
</script>
<?php page_end(['role'=>'resident']); ?>
