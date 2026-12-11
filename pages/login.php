<?php
require_once __DIR__ . '/../includes/layout.php';
require_once __DIR__ . '/../api/v1/config/database.php';
require_once __DIR__ . '/../api/v1/utils/auth.php';
start_api_session();
if (!empty($_SESSION['user'])) { header('Location: /projects/ecokampala/index.php'); exit; }
page_start('Login', ['role'=>'public','body_class'=>'auth-page']);
?>
<div class="auth-wrap"><div class="card auth-card">
  <div class="auth-header">
    <div class="brand" style="justify-content:center"><div class="brand-mark"><?php echo ek_icon('recycling'); ?></div><div>EcoKampala</div></div>
    <div class="auth-tagline">A cleaner Kampala, together</div>
    <h1>Welcome back!</h1>
    <p>Sign in to manage your collections, recycle more and keep earning EcoPoints.</p>
  </div>
  <div id="alert" class="alert error" hidden></div>
  <form id="loginForm" novalidate>
    <div class="field"><label for="mobile">Mobile number</label><input id="mobile" name="mobile" autocomplete="tel" placeholder="+256 7XX XXX XXX" required><div class="error" data-error="mobile"></div></div>
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="current-password" placeholder="Enter your password" required><div class="error" data-error="password"></div></div>
    <div style="display:flex;justify-content:space-between;align-items:center;margin:.1rem 0 1rem">
      <label style="display:flex;gap:.45rem;align-items:center;font-weight:600;font-size:.85rem"><input type="checkbox" name="remember" style="width:auto"> Remember me</label>
      <a href="/projects/ecokampala/pages/forgot-password.php" style="font-size:.85rem;font-weight:700">Forgot password?</a>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Sign in</button>
  </form>
  <div class="auth-links">New to EcoKampala? <a href="/projects/ecokampala/pages/register.php">Create an account</a></div>
  <div class="auth-links muted" style="margin-top:.4rem">Need help signing in? <a href="/projects/ecokampala/pages/resident/help.php">Contact your local community support</a></div>
</div></div>
<script>
document.getElementById('loginForm').addEventListener('submit', async (e) => {
  e.preventDefault();
  const alert = document.getElementById('alert'); alert.hidden = true; alert.textContent='';
  document.querySelectorAll('[data-error]').forEach(el=>el.textContent='');
  const fd = new FormData(e.target);
  const payload = { mobile: fd.get('mobile').trim(), password: fd.get('password'), remember: !!fd.get('remember') };
  let ok = true;
  if (!/^\+?2567\d{8}$/.test(payload.mobile.replace(/\s+/g,''))) { document.querySelector('[data-error="mobile"]').textContent='Use format +2567XXXXXXXX.'; ok=false; }
  if (!payload.password) { document.querySelector('[data-error="password"]').textContent='Password is required.'; ok=false; }
  if (!ok) return;
  const btn = e.target.querySelector('button'); btn.disabled=true; btn.textContent='Signing in...';
  try {
    const res = await App.api('/auth/login', { method:'POST', body: payload });
    location.href = res.redirect || '/projects/ecokampala/index.php';
  } catch (err) { alert.hidden=false; alert.textContent = err.message || 'Login failed.'; }
  finally { btn.disabled=false; btn.textContent='Sign in'; }
});
</script>
<?php page_end(['role'=>'public']); ?>
