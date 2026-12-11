<?php
require_once __DIR__.'/../../includes/admin_page.php';
admin_page_start('People','users','Search accounts, create portal users and update roles or status.');
?>
<div id="alert" class="alert error" hidden></div>
<div id="ok" class="alert success" hidden></div>
<section class="card card-pad" style="margin-bottom:1rem">
  <div class="section-title">New account</div><h2 style="margin:.25rem 0 1rem">Create a portal account</h2>
  <form id="createForm">
    <div class="form-row">
      <div class="field"><label for="full_name">Full name</label><input id="full_name" maxlength="150" required></div>
      <div class="field"><label for="mobile">Mobile number</label><input id="mobile" type="tel" placeholder="+2567XXXXXXXX" required></div>
    </div>
    <div class="form-row">
      <div class="field"><label for="email">Email (optional)</label><input id="email" type="email" maxlength="150"></div>
      <div class="field"><label for="role">Role</label><select id="role" required><option value="resident">Resident</option><option value="collector">Collector</option><option value="depot_operator">Depot operator</option><option value="authority">Authority</option><option value="admin">Admin</option></select></div>
    </div>
    <div class="field" id="crewWrap" hidden><label for="crew_id">Crew (collectors)</label><select id="crew_id"><option value="">Leave unassigned</option></select></div>
    <div class="field"><label for="password">Password (optional)</label><input id="password" type="text" minlength="8" autocomplete="new-password" placeholder="Leave blank to auto-generate"><div class="help">At least 8 characters. A generated password is shown once after creation.</div></div>
    <button class="btn btn-primary" type="submit">Create account</button>
  </form>
  <p id="created" class="alert success" style="margin-top:1rem" hidden></p>
</section>
<section class="card card-pad">
  <form id="filterForm" class="form-row">
    <div class="field"><label for="q">Search name, mobile or email</label><input id="q" placeholder="Search people"></div>
    <div class="field"><label for="filterRole">Role</label><select id="filterRole"><option value="">All roles</option><option value="resident">Resident</option><option value="collector">Collector</option><option value="depot_operator">Depot operator</option><option value="admin">Admin</option><option value="authority">Authority</option></select></div>
    <div class="field"><label for="filterStatus">Account status</label><select id="filterStatus"><option value="">All statuses</option><option value="active">Active</option><option value="pending">Pending</option><option value="suspended">Suspended</option></select></div>
    <div class="field" style="align-self:end"><button class="btn btn-primary" type="submit">Search</button></div>
  </form>
  <p id="limitNote" class="help"></p>
  <div class="table-wrap"><table><thead><tr><th>Name / ID</th><th>Mobile / email</th><th>Role</th><th>Status</th><th>Zone / crew</th><th>Action</th></tr></thead><tbody id="rows"><tr><td colspan="6">Loading…</td></tr></tbody></table></div>
</section>
<script>
const ROLES=['resident','collector','depot_operator','admin','authority'];
const STATUSES=['active','pending','suspended'];
const roleOptions=sel=>ROLES.map(r=>`<option value="${r}" ${r===sel?'selected':''}>${r}</option>`).join('');
const statusOptions=sel=>STATUSES.map(s=>`<option value="${s}" ${s===sel?'selected':''}>${s}</option>`).join('');
async function loadCrews(){try{const d=await App.api('/admin/operations');document.getElementById('crew_id').innerHTML='<option value="">Leave unassigned</option>'+(d.crews||[]).map(c=>`<option value="${Number(c.id)}">${App.esc(c.name)}</option>`).join('');}catch{}}
document.getElementById('role').addEventListener('change',e=>{document.getElementById('crewWrap').hidden=e.target.value!=='collector';});
async function loadUsers(e){if(e)e.preventDefault();const box=document.getElementById('alert');App.setAlert(box,'error','');const p=new URLSearchParams();if(q.value.trim())p.set('q',q.value.trim());if(filterRole.value)p.set('role',filterRole.value);if(filterStatus.value)p.set('status',filterStatus.value);try{const d=await App.api('/admin/users?'+p.toString()),rows=d.items||[];document.getElementById('limitNote').textContent=`Showing up to ${d.limit||100} matching records.`;document.getElementById('rows').innerHTML=rows.length?rows.map(u=>`<tr><td><strong>${App.esc(u.full_name||'')}</strong><br><small>#${App.esc(String(u.id))}</small></td><td>${App.esc(u.mobile||'')}<br><small>${App.esc(u.email||'')}</small></td><td><select class="roleSel" data-id="${Number(u.id)}">${roleOptions(u.role)}</select></td><td><select class="statusSel" data-id="${Number(u.id)}">${statusOptions(u.status)}</select></td><td>${App.esc(u.zone_name||'—')}<br><small>${App.esc(u.crew_name||'')}</small></td><td><button class="btn btn-secondary saveUser" data-id="${Number(u.id)}" type="button">Save</button></td></tr>`).join(''):'<tr><td colspan="6" class="empty">No matching users.</td></tr>';document.querySelectorAll('.saveUser').forEach(b=>b.addEventListener('click',async()=>{const id=b.dataset.id;const role=document.querySelector(`.roleSel[data-id="${id}"]`).value;const status=document.querySelector(`.statusSel[data-id="${id}"]`).value;b.disabled=true;try{await App.api('/admin/users/'+id,{method:'PATCH',body:{role,status}});App.setAlert(box,'error','');App.setAlert(document.getElementById('ok'),'success','Account updated.');await loadUsers();}catch(err){App.setAlert(box,'error',err.message||'Unable to update account.');}finally{b.disabled=false;}}));}catch(err){App.setAlert(box,'error',err.message||'Unable to load user list.');}}
document.getElementById('filterForm').addEventListener('submit',loadUsers);
document.getElementById('createForm').addEventListener('submit',async e=>{e.preventDefault();const box=document.getElementById('alert'),created=document.getElementById('created');App.setAlert(box,'error','');created.hidden=true;const body={full_name:full_name.value.trim(),mobile:mobile.value.trim(),email:email.value.trim(),role:role.value,password:password.value};if(role.value==='collector'&&crew_id.value)body.crew_id=Number(crew_id.value);try{const r=await App.api('/admin/users',{method:'POST',body});created.hidden=false;created.textContent=r.temporary_password?`Account created. Temporary password: ${r.temporary_password} (share securely; shown once).`:'Account created.';e.target.reset();document.getElementById('crewWrap').hidden=true;await loadUsers();}catch(err){App.setAlert(box,'error',err.message||'Unable to create account.');}});
loadCrews();loadUsers();
</script>
<?php page_end(['role'=>'admin']); ?>
