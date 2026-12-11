const App = (() => {
  const base = '/projects/ecokampala';
  const apiBase = base + '/api/v1';

  async function api(path, opts = {}) {
    const isForm = opts.body instanceof FormData;
    const headers = Object.assign({}, opts.headers || {});
    const method = String(opts.method || 'GET').toUpperCase();
    if (!['GET', 'HEAD', 'OPTIONS'].includes(method)) {
      const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
      if (csrf) headers['X-CSRF-Token'] = csrf;
    }
    if (!isForm && opts.body && typeof opts.body === 'object') {
      headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(opts.body);
    }
    const res = await fetch(apiBase + path, { credentials: 'same-origin', ...opts, headers });
    const text = await res.text();
    let data = null;
    try { data = text ? JSON.parse(text) : null; } catch { data = { raw: text }; }
    if (!res.ok) {
      const err = (data && data.error) ? data.error : { code: 'request_failed', message: 'Request failed.' };
      err.status = res.status;
      throw err;
    }
    return data;
  }

  function qs(sel, root=document){ return root.querySelector(sel); }
  function qsa(sel, root=document){ return [...root.querySelectorAll(sel)]; }
  function fmtDate(s){ if(!s) return ''; const d=new Date(s); return isNaN(d)?s:d.toLocaleDateString(undefined,{year:'numeric',month:'short',day:'numeric'}); }
  function fmtDateTime(s){ if(!s) return ''; const d=new Date(s); return isNaN(d)?s:d.toLocaleString(); }
  function esc(s=''){ return String(s).replace(/[&<>"']/g, c=>({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c])); }
  function setAlert(el, type, msg){ if(!el) return; el.className = 'alert ' + type; el.textContent = msg; el.hidden = !msg; }
  function initShell(){
    document.documentElement.classList.add('js');
  }
  function getCache(key){ try{ const v=JSON.parse(localStorage.getItem(key)||'null'); return v; }catch{return null;} }
  function setCache(key, value){ localStorage.setItem(key, JSON.stringify({value, ts: Date.now()})); }
  async function getCached(path, key, ttlMs=300000){
    const cached = getCache(key);
    if (!navigator.onLine && cached) return { data: cached.value, offline: true, ts: cached.ts };
    try { const data = await api(path); setCache(key, data); return { data, offline:false, ts:Date.now() }; }
    catch (e) { if (cached) return { data: cached.value, offline:true, ts:cached.ts, error:e }; throw e; }
  }

  return { base, apiBase, api, qs, qsa, fmtDate, fmtDateTime, esc, setAlert, initShell, getCache, setCache, getCached };
})();
document.addEventListener('DOMContentLoaded', App.initShell);
