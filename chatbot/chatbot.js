(() => {
  const root = document.getElementById('tq-chatbot');
  if (!root || root.dataset.ready) return;
  root.dataset.ready = '1';
  const launch = root.querySelector('.tq-chat-launch');
  const panel = root.querySelector('.tq-chat-panel');
  const close = root.querySelector('.tq-chat-close');
  const form = root.querySelector('.tq-chat-form');
  const input = root.querySelector('#tq-chat-input');
  const list = root.querySelector('.tq-chat-messages');
  const send = form.querySelector('button');
  const tr = (text) => window.tqTranslate ? window.tqTranslate(text) : text;   // version anglaise du site
  const storageKey = 'tq_chat_history_v1';
  let history = [];
  try { const saved = JSON.parse(localStorage.getItem(storageKey) || '[]'); if (Array.isArray(saved)) history = saved.filter(x => x && ['user','assistant'].includes(x.role) && typeof x.content === 'string').slice(-14); } catch (_) {}
  const save = () => { try { localStorage.setItem(storageKey, JSON.stringify(history.slice(-14))); } catch (_) {} };
  const add = (role, content, extra = '') => { const node = document.createElement('div'); node.className = `tq-msg ${role === 'user' ? 'tq-user' : 'tq-bot'} ${extra}`; node.textContent = content; list.appendChild(node); list.scrollTop = list.scrollHeight; return node; };
  history.forEach(m => add(m.role, m.content));
  launch.addEventListener('click', () => { panel.hidden = !panel.hidden; launch.setAttribute('aria-expanded', String(!panel.hidden)); if (!panel.hidden) input.focus(); });
  close.addEventListener('click', () => { panel.hidden = true; launch.setAttribute('aria-expanded','false'); });
  form.addEventListener('submit', async e => {
    e.preventDefault(); const message = input.value.trim(); if (!message || send.disabled) return;
    input.value = ''; add('user', message); history.push({role:'user',content:message}); save();
    const typing = add('assistant', tr('Tunis Quest AI écrit…'),'tq-typing'); send.disabled = true;
    try {
      const response = await fetch(root.dataset.endpoint, {method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({messages:history.slice(-14)})});
      const data = await response.json(); if (!response.ok) throw new Error(data.error || 'Erreur de connexion.');
      typing.remove(); add('assistant', data.answer); history.push({role:'assistant',content:data.answer}); history = history.slice(-14); save();
    } catch (err) { typing.remove(); add('assistant', tr(err.message || 'Impossible de contacter le chatbot.')); }
    finally { send.disabled = false; input.focus(); }
  });
})();
