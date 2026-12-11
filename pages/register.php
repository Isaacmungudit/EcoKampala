<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../api/v1/config/database.php';
require_once __DIR__ . '/../api/v1/utils/auth.php';
start_api_session();
if (!empty($_SESSION['user'])) { header('Location: /projects/ecokampala/index.php'); exit; }
page_start('Create Account', ['role'=>'public','body_class'=>'auth-page']);
?>
<div class="auth-wrap"><div class="card auth-card">
  <div class="auth-header">
    <div class="brand" style="justify-content:center"><div class="brand-mark"><?php echo ek_icon('recycling'); ?></div><div>EcoKampala</div></div>
    <div class="auth-tagline">A cleaner Kampala, together</div>
    <h1>Create your account</h1>
    <p>Join your community to manage collections, recycle more and earn EcoPoints.</p>
  </div>
  <div id="alert" class="alert error" hidden></div>
  <form id="regForm" novalidate>
    <div class="field"><label for="full_name">Full name</label><input id="full_name" name="full_name" placeholder="Enter your full name" required><div class="error" data-error="full_name"></div></div>
    <div class="field"><label for="mobile">Mobile number</label><input id="mobile" name="mobile" placeholder="+256 7XX XXX XXX" required><div class="help">Use your Ugandan number, without the first 0.</div><div class="error" data-error="mobile"></div></div>
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="8" placeholder="Create a password" required><div class="help">Use at least 8 characters, including a letter and a number.</div><div class="error" data-error="password"></div></div>
    <label style="display:flex;gap:.55rem;align-items:flex-start;margin:.25rem 0 1rem;font-weight:600;font-size:.85rem"><input type="checkbox" id="terms" style="width:auto;margin-top:.15rem"> <span>I agree to the Terms of Service and Privacy Policy.</span></label>
    <div class="error" data-error="terms"></div>
    <button class="btn btn-primary btn-block" type="submit">Create account</button>
  </form>
  <p class="help" style="text-align:center;margin:.85rem 0 0">SMS delivery is not connected yet. Local development runs show a test code on the verification screen.</p>
  <div class="auth-links">Already have an account? <a href="/projects/ecokampala/pages/login.php">Sign in</a></div>
  <div class="auth-links muted" style="margin-top:.4rem">Need help creating your account? <a href="/projects/ecokampala/pages/resident/help.php">Contact your local community support</a></div>
</div></div>
<script>
document.getElementById('regForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const alert = document.getElementById('alert'); alert.hidden=true;
  document.querySelectorAll('[data-error]').forEach(el=>el.textContent='');
  const fd = new FormData(e.target);
  const payload = { full_name: fd.get('full_name').trim(), mobile: fd.get('mobile').trim(), password: fd.get('password'), terms: document.getElementById('terms').checked };
  let ok = true;
  if (payload.full_name.length < 2) { document.querySelector('[data-error="full_name"]').textContent='Full name is required.'; ok=false; }
  if (!/^\+?2567\d{8}$/.test(payload.mobile.replace(/\s+/g,''))) { document.querySelector('[data-error="mobile"]').textContent='Use format +2567XXXXXXXX.'; ok=false; }
  if ((payload.password||'').length < 8) { document.querySelector('[data-error="password"]').textContent='Password must be at least 8 characters.'; ok=false; }
  if (!payload.terms) { document.querySelector('[data-error="terms"]').textContent='You must accept the terms.'; ok=false; }
  if (!ok) return;
  const btn = e.target.querySelector('button'); btn.disabled=true; btn.textContent='Creating account...';
  try {
    await App.api('/auth/register', { method:'POST', body: payload });
    sessionStorage.setItem('pendingVerifyMobile', payload.mobile);
    location.href = '/projects/ecokampala/pages/verify-otp.php';
  } catch (err) { alert.hidden=false; alert.textContent = err.message || 'Registration failed.'; }
  finally { btn.disabled=false; btn.textContent='Create account'; }
});
</script>
<?php page_end(['role'=>'public']); ?>
