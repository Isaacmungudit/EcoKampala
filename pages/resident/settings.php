<?php
require_once __DIR__.'/../../includes/layout.php';
require_once __DIR__.'/../../api/v1/config/database.php';
require_once __DIR__.'/../../api/v1/utils/auth.php';
start_api_session(); if(empty($_SESSION['user'])||!in_array($_SESSION['user']['role'],['resident','admin'],true)){header('Location:/projects/ecokampala/pages/login.php');exit;}
page_start('Settings',['role'=>'resident','active'=>'settings','heading'=>'Profile & settings','sub'=>'Manage your profile, zone, mobile number and notification preferences.']);
?>
<div id="alert" class="alert error" hidden></div><div id="ok" class="alert success" hidden></div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div class="section-title">Profile</div>
  <form id="profileForm">
    <div class="field"><label for="full_name">Full name</label><input name="full_name" id="full_name"></div>
    <div class="field"><label for="email">Email (optional)</label><input name="email" id="email" type="email"></div>
    <div class="form-row">
      <div class="field"><label for="household_type">Household type</label><input name="household_type" id="household_type"></div>
      <div class="field"><label for="household_size">Household size</label><input name="household_size" id="household_size" type="number" min="1"></div>
    </div>
    <div class="field"><label for="preferred_language">Preferred language</label><select name="preferred_language" id="preferred_language"><option value="en">English</option><option value="lug">Luganda</option></select></div>
    <button class="btn btn-primary btn-block" type="submit">Save profile</button>
  </form>
  <hr class="divider">
  <form id="photoForm"><div class="field"><label for="photo">Profile photo</label><input type="file" name="photo" id="photo" accept="image/*" required></div><button class="btn btn-secondary" type="submit">Upload photo</button></form>
</div>

<div class="card card-pad" style="margin-bottom:1rem">
  <div class="section-title">Zone &amp; mobile</div>
  <form id="zoneForm">
    <div class="field"><label for="division_id">Division</label><select id="division_id"></select></div>
    <div class="field"><label for="zone_id">Zone</label><select id="zone_id"></select></div>
    <button class="btn btn-primary btn-block" type="submit">Save zone</button>
  </form>
  <hr class="divider">
  <form id="mobileForm"><div class="field"><label for="new_mobile">New mobile number</label><input id="new_mobile" placeholder="+2567XXXXXXXX"></div><button class="btn btn-secondary" type="submit">Send OTP</button></form>
  <form id="mobileVerifyForm" style="margin-top:.75rem"><div class="field"><label for="mobile_otp">Verification code</label><input id="mobile_otp" maxlength="6" inputmode="numeric"></div><button class="btn btn-secondary" type="submit">Verify mobile change</button></form>
</div>

<div class="card card-pad">
  <div class="section-title">Notification preferences</div>
  <form id="prefsForm">
    <div class="form-row">
      <div class="field"><label for="channel">Channel</label><select id="channel"><option value="sms">SMS</option><option value="voice">Voice</option><option value="push">Push</option></select></div>
      <div class="field"><label for="language">Alert language</label><select id="language"><option value="en">English</option><option value="lug">Luganda</option></select></div>
    </div>
    <label style="display:flex;gap:.55rem;align-items:center;margin-bottom:.5rem"><input type="checkbox" id="evening_reminder" style="width:auto"> Evening reminder</label>
    <label style="display:flex;gap:.55rem;align-items:center;margin-bottom:.5rem"><input type="checkbox" id="truck_en_route" style="width:auto"> Truck en-route alerts</label>
    <label style="display:flex;gap:.55rem;align-items:center;margin-bottom:.5rem"><input type="checkbox" id="missed_pickup_updates" style="width:auto"> Missed pickup updates</label>
    <label style="display:flex;gap:.55rem;align-items:center;margin-bottom:.9rem"><input type="checkbox" id="rewards_statements" style="width:auto"> Rewards statements</label>
    <button class="btn btn-primary btn-block" type="submit">Save preferences</button>
  </form>
</div>

<script>
async function load(){
  const [me,divs,prefs]=await Promise.all([App.api('/me'),App.api('/divisions'),App.api('/me/notification-preferences')]);
  const r=me.item; ['full_name','email','household_type','household_size','preferred_language'].forEach(k=>{const el=document.getElementById(k); if(el) el.value=r[k]??'';});
  window.__ekLang=r.preferred_language||'en';
  const dSel=document.getElementById('division_id'); dSel.innerHTML='<option value="">Select division</option>'; divs.items.forEach(d=>{ const o=document.createElement('option'); o.value=d.id; o.textContent=d.name; if(String(r.division_id)===String(d.id)) o.selected=true; dSel.appendChild(o); });
  await loadZones(r.division_id, r.zone_id);
  const p=prefs.item||{}; document.getElementById('channel').value=p.channel||'sms'; document.getElementById('language').value=p.language||'en'; ['evening_reminder','truck_en_route','missed_pickup_updates','rewards_statements'].forEach(k=>document.getElementById(k).checked=!!Number(p[k]??1));
}
async function loadZones(divisionId, selected){ const zSel=document.getElementById('zone_id'); zSel.innerHTML='<option value="">Select zone</option>'; if(!divisionId) return; const d=await App.api('/zones?division_id='+divisionId); d.items.forEach(z=>{ const o=document.createElement('option'); o.value=z.id; o.textContent=z.name; if(String(selected)===String(z.id)) o.selected=true; zSel.appendChild(o); }); }
document.getElementById('division_id').addEventListener('change',e=>loadZones(e.target.value));
document.getElementById('profileForm').addEventListener('submit',async e=>{e.preventDefault(); try{ const lang=preferred_language.value; await App.api('/me',{method:'PATCH',body:{full_name:full_name.value,email:email.value,household_type:household_type.value,household_size:household_size.value,preferred_language:lang}}); if(lang!==window.__ekLang){ location.reload(); return; } App.setAlert(ok,'success','Profile saved.'); }catch(err){App.setAlert(alert,'error',err.message);} });
document.getElementById('photoForm').addEventListener('submit',async e=>{e.preventDefault(); try{ await App.api('/me/photo',{method:'POST',body:new FormData(e.target)}); App.setAlert(ok,'success','Photo uploaded.'); }catch(err){App.setAlert(alert,'error',err.message);} });
document.getElementById('zoneForm').addEventListener('submit',async e=>{e.preventDefault(); try{ await App.api('/me/zone',{method:'PUT',body:{division_id:Number(division_id.value),zone_id:Number(zone_id.value)}}); App.setAlert(ok,'success','Zone updated.'); }catch(err){App.setAlert(alert,'error',err.message);} });
document.getElementById('mobileForm').addEventListener('submit',async e=>{e.preventDefault(); try{ const r=await App.api('/me/mobile/change',{method:'POST',body:{new_mobile:new_mobile.value}}); App.setAlert(ok,'success',r.dev_otp?`${r.message} Local development code: ${r.dev_otp}`:r.message); }catch(err){App.setAlert(alert,'error',err.message);} });
document.getElementById('mobileVerifyForm').addEventListener('submit',async e=>{e.preventDefault(); try{ await App.api('/me/mobile/verify',{method:'POST',body:{new_mobile:new_mobile.value,otp:mobile_otp.value}}); App.setAlert(ok,'success','Mobile number updated.'); }catch(err){App.setAlert(alert,'error',err.message);} });
document.getElementById('prefsForm').addEventListener('submit',async e=>{e.preventDefault(); try{ await App.api('/me/notification-preferences',{method:'PUT',body:{channel:channel.value,language:language.value,evening_reminder:evening_reminder.checked,truck_en_route:truck_en_route.checked,missed_pickup_updates:missed_pickup_updates.checked,rewards_statements:rewards_statements.checked}}); App.setAlert(ok,'success','Preferences saved.'); }catch(err){App.setAlert(alert,'error',err.message);} });
const alert=document.getElementById('alert'), ok=document.getElementById('ok');
load().catch(e=>App.setAlert(alert,'error',e.message||'Failed to load settings.'));
</script>
<?php page_end(['role'=>'resident']); ?>
