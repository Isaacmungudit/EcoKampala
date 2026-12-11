(() => {
  const cfg = window.EK_I18N || { locale: 'en', map: {} };
  const map = cfg.map || {};
  const isLuganda = cfg.locale === 'lug';
  const skipSelector = 'script,style,noscript,textarea,code,pre,.material-symbols-rounded,[data-i18n-skip],.no-i18n';
  const attrNames = ['placeholder', 'title', 'aria-label', 'alt'];
  const patterns = isLuganda ? [
    [/^Goal progress (\d+)% of (\d+)$/, 'Ekigendererwa $1% ku $2'],
    [/^(\d+)% of (\d+)$/, '$1% ku $2'],
    [/^(\d+) pts • (.+)$/, '$1 obubonero • $2'],
    [/^Crew: (.+)$/, 'Ttiimu: $1'],
    [/^Truck (.+) • (.+)$/, 'Lokoozi $1 • $2'],
    [/^Materials: (.+)$/, 'Ebintu: $1'],
    [/^Hours: (.+)$/, 'Saawa: $1'],
    [/^Contact: (.+)$/, 'Kukwatako: $1'],
    [/^Reference: (.+)$/, 'Kyapa: $1'],
    [/^Category: (.+)$/, 'Kika: $1'],
    [/^Location: (.+)$/, 'Kifo: $1'],
    [/^Description: (.+)$/, 'Ennyinyonnyola: $1'],
    [/^Status: (.+)$/, 'Embeera: $1'],
    [/^Resolution: (.+)$/, 'Okukomekkereza: $1'],
    [/^Zone: (.+)$/, 'Kifo: $1'],
    [/^Division: (.+)$/, 'Kitundu: $1'],
    [/^Household: (.+)$/, 'Amaka: $1'],
    [/^Offline\/cached view\. Last synced: (.+)$/, 'Okulaba awatali yintaneeti. Kunsemba okusemba: $1'],
    [/^Offline\/cached guides\. Last synced: (.+)$/, 'Ebiragiro ebiterekeddwa. Kunsemba okusemba: $1'],
    [/^Redeemed\. Reference: (.+)$/, 'Kutwaliddwa. Kyapa: $1'],
    [/^Request submitted\. Reference: (.+)$/, 'Okusaba kuweereddwa. Kyapa: $1'],
    [/^Report submitted\. Reference: (.+)$/, 'Alipoota eweereddwa. Kyapa: $1'],
  ] : [];

  function translatePart(part) {
    const key = part.trim();
    if (!key) return part;
    if (map[key] != null) return map[key];
    for (const sep of [' • ', ': ', ', ']) {
      if (part.includes(sep)) return part.split(sep).map(translatePart).join(sep);
    }
    return part;
  }

  function translateValue(value) {
    if (!value) return value;
    const trimmed = value.trim();
    if (!trimmed) return value;
    let out = map[trimmed];
    if (out == null) {
      for (const [pattern, replacement] of patterns) {
        if (pattern.test(trimmed)) { out = trimmed.replace(pattern, replacement); break; }
      }
    }
    out = translatePart(out == null ? trimmed : out);
    if (out == null || out === trimmed) return value;
    const lead = value.match(/^\s*/)[0];
    const trail = value.match(/\s*$/)[0];
    return lead + out + trail;
  }

  function shouldSkip(node) {
    const el = node && node.nodeType === 1 ? node : (node ? node.parentElement : null);
    return !!(el && el.closest && el.closest(skipSelector));
  }

  function translateTextNode(node) {
    if (!node || node.nodeType !== 3 || shouldSkip(node)) return;
    const next = translateValue(node.nodeValue);
    if (next !== node.nodeValue) node.nodeValue = next;
  }

  function translateAttributes(el) {
    if (!el || el.nodeType !== 1 || shouldSkip(el)) return;
    for (const name of attrNames) {
      if (!el.hasAttribute(name)) continue;
      const value = el.getAttribute(name);
      const next = translateValue(value);
      if (next !== value) el.setAttribute(name, next);
    }
  }

  function translateElement(root) {
    if (!root) return;
    if (root.nodeType === 3) { translateTextNode(root); return; }
    if (root.nodeType !== 1 && root.nodeType !== 9 && root.nodeType !== 11) return;
    if (root.nodeType === 1) {
      if (shouldSkip(root)) return;
      translateAttributes(root);
    }
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT, {
      acceptNode(node) {
        return shouldSkip(node) ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
      }
    });
    let node;
    while ((node = walker.nextNode())) translateTextNode(node);
    if (root.querySelectorAll) {
      root.querySelectorAll('[placeholder],[title],[aria-label],[alt]').forEach(translateAttributes);
    }
  }

  function start() {
    if (!isLuganda) return;
    translateElement(document.body);
    const observer = new MutationObserver((mutations) => {
      for (const mutation of mutations) {
        if (mutation.type === 'characterData') {
          translateTextNode(mutation.target);
        } else if (mutation.type === 'childList') {
          mutation.addedNodes.forEach((node) => {
            if (node.nodeType === 3) translateTextNode(node);
            else if (node.nodeType === 1) translateElement(node);
          });
        }
      }
    });
    observer.observe(document.body, { childList: true, subtree: true, characterData: true });
  }

  const app = (typeof App !== 'undefined') ? App : null;
  if (app) {
    app.t = (text) => translateValue(String(text ?? ''));
    app.locale = cfg.locale;
    app.translateDom = translateElement;
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
