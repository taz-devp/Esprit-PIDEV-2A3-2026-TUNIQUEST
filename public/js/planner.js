// Itinéraires et préférences (site public)

/* ---------- 1. Filtre par durée ---------- */
(() => {
  const list = document.querySelector('[data-tr-list]');
  if (!list) return;
  const chips = document.querySelectorAll('[data-tr-days]');
  chips.forEach((chip) => chip.addEventListener('click', () => {
    chips.forEach((c) => c.classList.toggle('on', c === chip));
    const [min, max] = chip.dataset.trDays ? chip.dataset.trDays.split('-').map(Number) : [0, 999];
    let shown = 0;
    list.querySelectorAll('[data-tr-duration]').forEach((el) => {
      const ok = Number(el.dataset.trDuration) >= min && Number(el.dataset.trDuration) <= max;
      el.hidden = !ok;
      shown += ok ? 1 : 0;
    });
    document.querySelector('[data-tr-total]').textContent = shown;
    document.querySelector('[data-tr-empty]').hidden = shown > 0;
  }));
})();

/* ---------- 2. Carnet de voyage : budget, dates, calendrier, impression ---------- */
(() => {
  const box = document.querySelector('[data-tr-budget]');
  if (!box) return;
  const people = box.querySelector('[data-tr-people]');
  const total = box.querySelector('[data-tr-total-price]');
  const start = box.querySelector('[data-tr-start]');
  const price = Number(box.dataset.price);
  const pad = (n) => String(n).padStart(2, '0');

  const refresh = (n) => {
    people.textContent = n;
    total.textContent = `${(price * n).toFixed(2).replace('.', ',')} ${box.dataset.label}`;
  };
  box.querySelectorAll('[data-tr-step]').forEach((b) => b.addEventListener('click', () => {
    refresh(Math.min(20, Math.max(1, Number(people.textContent) + Number(b.dataset.trStep))));
  }));
  refresh(2);

  // Date choisie, ou null avec un message sous le champ
  const chosen = () => {
    const now = new Date();
    const today = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
    let error = '';
    if (!start.value) error = 'Choisissez une date de départ.';
    else if (start.value < today) error = 'La date de départ est déjà passée.';
    setError(start, error);
    return error ? null : new Date(`${start.value}T12:00:00`);
  };
  const plus = (date, days) => new Date(date.getFullYear(), date.getMonth(), date.getDate() + days, 12);

  start.addEventListener('change', () => {
    const date = chosen();
    document.querySelectorAll('[data-tr-date]').forEach((el) => {
      el.textContent = date ? ` · ${plus(date, Number(el.dataset.trDate) - 1).toLocaleDateString('fr-FR', { weekday: 'long', day: 'numeric', month: 'long' })}` : '';
    });
  });

  box.querySelector('[data-tr-print]').addEventListener('click', () => window.print());

  // Fichier .ics : une journée par étape, lisible par Google Agenda, Outlook et les téléphones
  box.querySelector('[data-tr-ics]').addEventListener('click', () => {
    const date = chosen();
    if (!date) { start.focus(); return; }
    const day = (d) => `${d.getFullYear()}${pad(d.getMonth() + 1)}${pad(d.getDate())}`;
    const text = (s) => s.replace(/\\/g, '\\\\').replace(/([,;])/g, '\\$1').replace(/\r?\n/g, '\\n');
    const stamp = new Date().toISOString().replace(/[-:]|\.\d{3}/g, '');
    const events = [...document.querySelectorAll('[data-tr-stop]')].map((el, i) => {
      const n = Number(el.querySelector('[data-tr-date]').dataset.trDate) - 1;
      return ['BEGIN:VEVENT', `UID:${stamp}-${i}@tuniquest`, `DTSTAMP:${stamp}`, `DTSTART;VALUE=DATE:${day(plus(date, n))}`,
        `DTEND;VALUE=DATE:${day(plus(date, n + 1))}`, `SUMMARY:${text(el.dataset.trStop)}`, `DESCRIPTION:${text(box.dataset.title)}`, 'END:VEVENT'].join('\r\n');
    });
    const ics = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//TuniQuest//FR', ...events, 'END:VCALENDAR', ''].join('\r\n');
    const link = document.createElement('a');
    link.href = URL.createObjectURL(new Blob([ics], { type: 'text/calendar' }));
    link.download = 'tuniquest-itineraire.ics';
    link.click();
    URL.revokeObjectURL(link.href);
  });
})();

/* ---------- 3. Quiz « Quel voyageur êtes-vous ? » ---------- */
(() => {
  const quiz = document.querySelector('[data-tr-quiz]');
  if (!quiz) return;
  const profiles = JSON.parse(quiz.dataset.profiles);
  const out = quiz.querySelector('[data-tr-result]');
  const plain = (s) => s.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
  const value = (name) => quiz.querySelector(`[name=quiz_${name}]:checked`)?.value;

  quiz.addEventListener('change', () => {
    const [decor, envie, budget] = ['decor', 'envie', 'budget'].map(value);
    if (!decor || !envie || !budget || !profiles.length) return;
    // décor = 3 points par mot trouvé, envie = 2, budget proche = jusqu'à 2, un itinéraire disponible = 1
    const hits = (text, words) => words.split('|').filter((w) => plain(text).includes(w)).length;
    const best = profiles
      .map((p) => ({ ...p, score: hits(p.text, decor) * 3 + hits(p.text, envie) * 2 + Math.max(0, 2 - Math.abs(p.budget - Number(budget)) / 200) + (p.trips ? 1 : 0) }))
      .sort((a, b) => b.score - a.score)[0];
    out.hidden = false;
    out.replaceChildren();
    const title = document.createElement('p');
    title.append('Votre profil : ');
    const name = document.createElement('strong');
    name.textContent = best.label;
    title.append(name);
    const link = document.createElement('a');
    link.className = 'ev-btn';
    link.href = best.trips ? `planner.php?c=planner&pref=${best.id}` : `#pref-${best.id}`;
    link.textContent = best.trips ? `Voir mes ${best.trips} itinéraire(s)` : 'Voir ce profil';
    out.append(title, link);
    document.querySelectorAll('.tr-match').forEach((el) => el.classList.remove('tr-match'));
    document.getElementById(`pref-${best.id}`)?.classList.add('tr-match');
    out.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  });
})();
