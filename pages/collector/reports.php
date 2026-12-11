<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['collector','admin'])){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Assigned Reports',['role'=>'collector','active'=>'reports','heading'=>'Assigned reports','sub'=>'New resident reports and resolution workflow.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem"><div class="section-title">Reports</div><div id="list" class="list"><div class="empty">Loading...</div></div></div>
<div class="card card-pad"><div class="section-title">Report detail</div><div id="detail" class="muted">Select a report.</div></div>

<script>
async function load(){ try{ const d=await App.api('/collector/reports'); const list=document.getElementById('list'); list.innerHTML=''; if(!d.items.length){list.innerHTML='<div class="empty">No reports.</div>';return;}
  d.items.forEach(r=>{ const div=document.createElement('div'); div.className='list-item'; div.innerHTML=`<div><strong>${App.esc(r.reference_code)}</strong><div class="muted">${App.esc(r.category_name)} • ${App.esc(r.resident_name)}</div><span class="badge ${r.status==='resolved'?'muted':'warn'}">${App.esc(r.status)}</span></div><button class="btn btn-secondary" data-id="${r.id}">View</button>`; list.appendChild(div); });
  list.querySelectorAll('[data-id]').forEach(b=>b.addEventListener('click',()=>show(b.dataset.id)));
}catch(e){ App.setAlert(alert,'error',e.message); }}
async function show(id){ try{ const d=await App.api('/collector/reports/'+id); const r=d.item; document.getElementById('detail').innerHTML=`<p><strong>${App.esc(r.reference_code)}</strong> — ${App.esc(r.category_name)}</p><p>${App.esc(r.description)}</p><p><strong>Location:</strong> ${App.esc(r.location_text)}</p><div style="display:flex;gap:.5rem;flex-wrap:wrap">${(r.photos||[]).map(p=>`<img src="/projects/ecokampala${App.esc(p)}" style="width:110px;height:84px;object-fit:cover;border-radius:10px">`).join('')}</div><hr class="divider"><form id="resolveForm"><div class="field"><label for="resolution_note">Resolution note</label><textarea name="resolution_note" id="resolution_note" placeholder="What was done?"></textarea></div><div class="field"><label for="after_photo">After-resolution photo</label><input type="file" name="after_photo" id="after_photo" accept="image/*"></div><button class="btn btn-primary btn-block" type="submit">Mark resolved</button></form>`;
 document.getElementById('resolveForm').addEventListener('submit', async e=>{ e.preventDefault(); const fd=new FormData(e.target); try{ await App.api('/collector/reports/'+id+'/resolve',{method:'POST',body:fd}); App.setAlert(ok,'success','Report marked resolved.'); load(); }catch(err){ App.setAlert(alert,'error',err.message); } });
}catch(e){ App.setAlert(alert,'error',e.message); }}
const alert=document.getElementById('alert'), ok=document.getElementById('ok'); load();
</script>
<?php page_end(['role'=>'collector']); ?>
