// Statistiques : bulle au survol (ou au toucher) des graphiques, et impression.
(() => {
  const tip = document.querySelector('.st-tip');
  if (!tip) return;
  const show = (e) => {
    const mark = e.target.closest('[data-tip]');
    tip.hidden = !mark;
    if (!mark) return;
    tip.textContent = mark.dataset.tip;
    const half = tip.offsetWidth / 2 + 8;
    tip.style.left = `${Math.min(innerWidth - half, Math.max(half, e.clientX))}px`;
    tip.style.top = `${Math.max(48, e.clientY - 14)}px`;
  };
  document.querySelector('.st').addEventListener('pointermove', show);
  document.querySelector('.st').addEventListener('pointerdown', show);
  document.querySelector('.st').addEventListener('pointerleave', () => { tip.hidden = true; });
  document.querySelector('[data-st-print]').addEventListener('click', () => window.print());
})();
