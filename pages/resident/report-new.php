<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Report Waste Issue',['role'=>'resident','active'=>'report-new','heading'=>'Report waste issue','sub'=>'Direct priority transmission to your Division Waste Dispatch unit.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div class="eyebrow">Fast civic dispatch</div>
  <div class="lead" style="margin-top:.25rem">Average collector dispatch within 4 hours.</div>
</div>

<div class="card card-pad"><form id="reportForm" enctype="multipart/form-data" novalidate>
  <div class="section-title">1. Issue category</div>
  <div class="field"><label for="category_id">What are you reporting?</label><select id="category_id" name="category_id" required><option value="">Loading...</option></select><div class="error" data-error="category_id"></div></div>

  <div class="section-title" style="margin-top:.6rem">2. Location &amp; landmark</div>
  <div class="field"><label for="location">Location</label><input id="location" name="location" required placeholder="Street, zone, or address"><div class="error" data-error="location"></div></div>
  <div class="field"><label for="landmark">Street landmark</label><input id="landmark" name="landmark" placeholder="Helps the driver navigate"><div class="help">Example: Bugolobi Market Road, near clinic.</div></div>
  <div class="form-row">
    <div class="field"><label for="latitude">Latitude (optional)</label><input id="latitude" name="latitude" inputmode="decimal"></div>
    <div class="field"><label for="longitude">Longitude (optional)</label><input id="longitude" name="longitude" inputmode="decimal"></div>
  </div>

  <div class="section-title" style="margin-top:.6rem">3. Visual verification</div>
  <div class="field"><label for="photos">Photos (1–3)</label><input id="photos" name="photos[]" type="file" accept="image/*" multiple required><div class="help">Images are compressed to save your data bundle.</div><div class="error" data-error="photos"></div></div>

  <div class="section-title" style="margin-top:.6rem">4. Brief description</div>
  <div class="field"><label for="description">Describe the situation</label><textarea id="description" name="description" maxlength="140" placeholder="e.g. blocking a drainage ditch, persistent smoke, large heavy items" required></textarea><div class="help"><span id="descCount">0</span>/140</div><div class="error" data-error="description"></div></div>

  <label style="display:flex;gap:.55rem;align-items:flex-start;margin-bottom:1rem;font-weight:600;font-size:.85rem"><input type="checkbox" name="sms_updates" style="width:auto;margin-top:.15rem"> <span>Receive free SMS ticket updates and driver arrival notice.</span></label>
  <button class="btn btn-primary btn-block" type="submit">Submit report</button>
</form></div>
<script>
const desc=document.getElementById('description'); desc.addEventListener('input',()=>document.getElementById('descCount').textContent=desc.value.length);
(async()=>{ try{ const d=await App.api('/report-categories'); const sel=document.getElementById('category_id'); sel.innerHTML='<option value="">Select category</option>'; d.items.forEach(c=>{ const o=document.createElement('option'); o.value=c.id; o.textContent=c.name; sel.appendChild(o); }); }catch(e){ document.getElementById('category_id').innerHTML='<option value="">Unable to load</option>'; }})();
document.getElementById('reportForm').addEventListener('submit', async (e)=>{
  e.preventDefault(); App.setAlert(document.getElementById('alert'),'error',''); App.setAlert(document.getElementById('ok'),'success',''); document.querySelectorAll('[data-error]').forEach(x=>x.textContent='');
  const f=e.target; const files=[...document.getElementById('photos').files];
  let ok=true;
  if(!f.category_id.value){document.querySelector('[data-error="category_id"]').textContent='Category is required.';ok=false;}
  if(!f.location.value.trim()){document.querySelector('[data-error="location"]').textContent='Location is required.';ok=false;}
  if(!f.description.value.trim()){document.querySelector('[data-error="description"]').textContent='Description is required.';ok=false;}
  if(files.length<1){document.querySelector('[data-error="photos"]').textContent='At least one photo is required.';ok=false;}
  if(files.length>3){document.querySelector('[data-error="photos"]').textContent='Maximum 3 photos.';ok=false;}
  if(!ok) return;
  const fd=new FormData(f);
  const btn=f.querySelector('button'); btn.disabled=true; btn.textContent='Submitting...';
  try{ const r=await App.api('/reports',{method:'POST',body:fd}); App.setAlert(document.getElementById('ok'),'success',`Report submitted. Reference: ${r.reference}`); f.reset(); document.getElementById('descCount').textContent='0'; }
  catch(err){ App.setAlert(document.getElementById('alert'),'error',err.message||'Submission failed.'); }
  finally{ btn.disabled=false; btn.textContent='Submit report'; }
});
</script>
<?php page_end(['role'=>'resident']); ?>
