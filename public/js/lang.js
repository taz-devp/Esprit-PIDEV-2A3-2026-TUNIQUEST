// Version anglaise : traduit les textes ajoutés par JavaScript (messages d'erreur, confirmations, résultats).
// Mêmes règles que core/lang.php, même dictionnaire (lang/en.json).
(() => {
  const script = document.currentScript;
  const exact = new Map();
  const patterns = [];
  const number = '\\d+(?:[.,\\u00a0\\u202f ]\\d+)*';

  const translate = (text, depth = 0) => {
    if (depth > 4 || !/\p{L}/u.test(text)) return null;
    const [, before, core, after] = text.match(/^(\s*)([\s\S]*?)(\s*)$/);
    const key = core.replace(/\s+/g, ' ').replace(/’/g, "'");
    const wrap = (s) => before + s + after;
    if (exact.has(key)) return wrap(exact.get(key));
    const numbers = [];
    const generic = key.replace(new RegExp(number, 'g'), (n) => { numbers.push(n); return '{n}'; });
    if (numbers.length && exact.has(generic)) return wrap(exact.get(generic).replace(/\{n\}/g, () => numbers.shift() ?? ''));
    for (const [regex, en] of patterns) {
      const m = key.match(regex);
      if (m) {
        const values = m.slice(1);
        return wrap(en.replace(/\{[xn]\}/g, () => { const v = values.shift() ?? ''; return translate(v, depth + 1) ?? v; }));
      }
    }
    const cut = key.match(/^(.+\S)(\.\.\.|…)$/u);
    if (cut) {
      const t = translate(cut[1], depth + 1);
      if (t !== null) return wrap(t + cut[2]);
    }
    for (const sep of [' · ', ' | ', ' → ', ' : ', ' — ', ' – ', ' - ', ' / ', ', ', ' & ']) {
      if (key.includes(sep)) {
        let done = false;
        const pieces = sep === ' : ' ? [key.slice(0, key.indexOf(sep)), key.slice(key.indexOf(sep) + 3)] : key.split(sep);
        const parts = pieces.map((p) => { const t = translate(p, depth + 1); done = done || t !== null; return t ?? p; });
        if (done) return wrap(parts.join(sep === ' : ' ? ': ' : sep));
      }
    }
    const m = key.match(/^([^\p{L}\p{N}{]*)(.+?)([^\p{L}\p{N})}]*)$/u);
    if (m && (m[1] || m[3])) {
      const t = translate(m[2], depth + 1);
      if (t !== null) return wrap(m[1] + t + (/^\s*[:?!]/.test(m[3]) ? m[3].trimStart() : m[3]));
    }
    return null;
  };

  const attributes = ['placeholder', 'title', 'alt', 'aria-label'];
  const skip = 'script,style,textarea,.tq-user,.tq-chat-messages';
  const textNode = (node) => {
    if (!node.parentElement || node.parentElement.closest(skip)) return;
    const t = translate(node.data);
    if (t !== null && t !== node.data) node.data = t;
  };
  const element = (el) => attributes.forEach((name) => {
    if (!el.hasAttribute(name)) return;
    const t = translate(el.getAttribute(name));
    if (t !== null && t !== el.getAttribute(name)) el.setAttribute(name, t);
  });
  const tree = (root) => {
    if (root.nodeType === Node.TEXT_NODE) { textNode(root); return; }
    if (root.nodeType !== Node.ELEMENT_NODE) return;
    element(root);
    root.querySelectorAll('[placeholder],[title],[alt],[aria-label]').forEach(element);
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    while (walker.nextNode()) textNode(walker.currentNode);
  };

  window.tqTranslate = (text) => translate(String(text)) ?? text;
  ['alert', 'confirm'].forEach((name) => {
    const original = window[name].bind(window);
    window[name] = (text) => original(window.tqTranslate(text));
  });

  fetch(script.dataset.dict).then((r) => r.json()).then((dict) => {
    Object.entries(dict).forEach(([fr, en]) => {
      if (!fr.includes('{x}')) { exact.set(fr, en); return; }
      const source = fr.replace(/[.*+?^$()|[\]\\]/g, '\\$&').replace(/\{x\}/g, '(.+?)').replace(/\{n\}/g, `(${number})`);
      patterns.push([new RegExp(`^${source}$`, 'u'), en]);
    });
    tree(document.body);
    new MutationObserver((changes) => changes.forEach((c) => {
      if (c.type === 'characterData') textNode(c.target);
      else if (c.type === 'attributes') element(c.target);
      else c.addedNodes.forEach(tree);
    })).observe(document.body, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: attributes });
  }).catch(() => {});
})();
