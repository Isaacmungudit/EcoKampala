<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['collector','depot_operator','admin'])){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Verify Drop-off',['role'=>'collector','active'=>'verify','heading'=>'Verify drop-off','sub'=>'Server-side verification awards points. The frontend never sets balances.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div class="eyebrow">Intake scan</div>
  <div class="lead" style="margin-top:.25rem">Confirm the resident and accepted material. Points are calculated by the server.</div>
</div>

<div class="card card-pad" style="margin-bottom:1rem"><form id="form">
  <div class="section-title">1. Resident &amp; depot</div>
  <div class="field"><label for="resident_mobile">Resident mobile number</label><input id="resident_mobile" name="resident_mobile" type="tel" placeholder="+2567XXXXXXXX" required></div>
  <div class="field"><label for="depot_id">Assigned depot</label><select id="depot_id" name="depot_id" required><option value="">Loading assigned depots...</option></select></div>
  <div class="section-title" style="margin-top:.6rem">2. Material &amp; weight</div>
  <div class="field"><label for="material_name">Accepted material</label><select id="material_name" name="material_name" required><option value="">Select a depot first</option></select></div>
  <div class="field"><label for="weight_kg">Weight (kg)</label><input id="weight_kg" name="weight_kg" type="number" min="0.1" step="0.1" required></div>
  <button class="btn btn-primary btn-block" type="submit" disabled><?php echo ek_icon('check'); ?> Verify drop-off</button>
</form></div>

<div class="card card-pad"><div class="section-title">Confirmation</div><div id="result" class="muted">No verification yet.</div></div>

<script>
const alert=document.getElementById('alert'), ok=document.getElementById('ok');
const depotSelect=document.getElementById('depot_id'), materialSelect=document.getElementById('material_name'), submitBtn=document.querySelector('#form button[type="submit"]');
let authorizedDepots=[];
function updateMaterials(){
 const depot=authorizedDepots.find(d=>String(d.id)===depotSelect.value);
 materialSelect.innerHTML='<option value="">Select material</option>';
 (depot?.materials||[]).forEach(m=>{const o=document.createElement('option');o.value=m.material_name;o.textContent=m.material_name;materialSelect.appendChild(o);});
 submitBtn.disabled=!depot||!depot.materials?.length;
}
depotSelect.addEventListener('change',updateMaterials);
(async()=>{try{
 const d=await App.api('/collector/depot-options'); authorizedDepots=d.items||[];
 depotSelect.innerHTML=authorizedDepots.length?'<option value="">Select assigned depot</option>':'<option value="">No depot assigned to this account</option>';
 authorizedDepots.forEach(x=>{const o=document.createElement('option');o.value=x.id;o.textContent=x.name;depotSelect.appendChild(o);});
 updateMaterials();
 if(!authorizedDepots.length) App.setAlert(alert,'error','This account is not assigned to verify drop-offs at a depot.');
}catch(e){depotSelect.innerHTML='<option value="">Unable to load depots</option>';App.setAlert(alert,'error',e.message||'Unable to load assigned depots.');}})();
document.getElementById('form').addEventListener('submit', async e=>{ e.preventDefault(); App.setAlert(alert,'error',''); App.setAlert(ok,'success',''); const fd=new FormData(e.target); const body=Object.fromEntries(fd.entries()); body.depot_id=Number(body.depot_id); body.weight_kg=Number(body.weight_kg);
 try{ const r=await App.api('/collector/dropoffs/verify',{method:'POST',body}); App.setAlert(ok,'success','Drop-off verified. Reference: '+r.reference); document.getElementById('result').innerHTML=`<p><strong>Resident:</strong> ${App.esc(r.resident)}</p><p><strong>Material:</strong> ${App.esc(r.material)}</p><p><strong>Weight:</strong> ${r.weight_kg} kg</p><p><strong>Points awarded (server):</strong> ${r.points_awarded}</p><p><strong>Payout:</strong> ${r.payout_amount}</p>`; }
 catch(err){ App.setAlert(alert,'error',err.message); }
});
</script>
<?php page_end(['role'=>'collector']); ?>
