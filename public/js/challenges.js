// Module Challenges & Récompenses
// Chargé après validation.js : on réutilise sa fonction setError(champ, message).

/* ---------- 1. Contrôle de saisie (100 % JavaScript) ---------- */

// Chaque règle reçoit la valeur (et le formulaire) et retourne le message d'erreur, ou '' si c'est bon.
const cqTexte = (nom, min, max) => (v) => {
  const n = [...v].length;
  if (n === 0) return `${nom} est obligatoire.`;
  if (n < min) return `${nom} : au moins ${min} caractères (${n} saisis).`;
  if (n > max) return `${nom} : ${max} caractères maximum (${n} saisis).`;
  return '';
};

const cqPoints = (v) => {
  if (v === '') return 'Les points sont obligatoires.';
  if (!/^\d+$/.test(v)) return 'Les points doivent être un nombre entier positif (chiffres seulement).';
  if (Number(v) < 1 || Number(v) > 100000) return 'Les points doivent être entre 1 et 100000.';
  return '';
};

const cqChoix = (message) => (v) => (v === '' ? message : '');

const cqRules = {
  'form-challenge': {
    titre: cqTexte('Le titre', 3, 150),
    description: cqTexte('La description', 10, 1000),
    date_debut: (v) => (v === '' ? 'La date de début est obligatoire.' : ''),
    date_fin: (v, f) => {
      if (v === '') return 'La date de fin est obligatoire.';
      // Format AAAA-MM-JJ : la comparaison de texte suit l'ordre des dates
      if (f.date_debut.value && v <= f.date_debut.value) return 'La date de fin doit être après la date de début.';
      return '';
    },
    points: cqPoints,
    statut: cqChoix('Veuillez choisir un statut.'),
  },
  'form-reward': {
    nom: cqTexte('Le nom', 3, 150),
    description: cqTexte('La description', 10, 1000),
    points_requis: cqPoints,
    type: cqChoix('Veuillez choisir un type.'),
  },
};

Object.keys(cqRules).forEach((id) => {
  const form = document.getElementById(id);
  if (!form) return;
  const rules = cqRules[id];
  const touched = new Set();
  const check = (name) => setError(form.elements[name], rules[name](form.elements[name].value.trim(), form));

  Object.keys(rules).forEach((name) => {
    const field = form.elements[name];
    // Quand on quitte le champ : premier contrôle
    field.addEventListener('blur', () => {
      if (field.value.trim() !== '') { touched.add(name); check(name); }
    });
    // Ensuite, le message se met à jour pendant la saisie
    field.addEventListener('input', () => {
      if (touched.has(name) || field.classList.contains('invalid')) check(name);
      if (name === 'date_debut' && form.elements.date_fin.value) check('date_fin');
    });
  });

  form.addEventListener('submit', (e) => {
    const wrong = Object.keys(rules).filter((name) => { touched.add(name); return !check(name); });
    if (wrong.length) {
      e.preventDefault();               // le formulaire n'est pas envoyé
      form.elements[wrong[0]].focus();  // curseur sur la première erreur
    }
  });
});

// Compteur de caractères sous les descriptions
document.querySelectorAll('[data-cq-counter]').forEach((area) => {
  const out = document.createElement('span');
  out.className = 'cq-count';
  area.after(out);
  const update = () => { out.textContent = `${[...area.value.trim()].length} / ${area.dataset.cqCounter}`; };
  area.addEventListener('input', update);
  update();
});

/* ---------- 2. Listes : recherche, filtre, tri, sans recharger la page ---------- */

(() => {
  const list = document.querySelector('[data-cq-list]');
  if (!list) return;
  const items = Array.from(list.querySelectorAll('[data-cq-item]'));
  const search = document.querySelector('[data-cq-search]');
  const filter = document.querySelector('[data-cq-filter]');
  const sort = document.querySelector('[data-cq-sort]');
  const budget = document.querySelector('[data-cq-budget]');
  const heads = Array.from(document.querySelectorAll('[data-cq-sortby]'));
  const total = document.querySelector('[data-cq-total]');
  const empty = document.querySelector('[data-cq-empty]');

  // Sans accents ni majuscules : "medina" trouve "Médina"
  const plain = (s) => s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');
  // Titre, description, dates, points et type / statut (pas les boutons)
  const texts = new Map(items.map((it) => {
    const copy = it.cloneNode(true);
    copy.querySelectorAll('form, a').forEach((x) => x.remove());
    return [it, plain(copy.textContent)];
  }));

  function apply() {
    const q = plain(search.value.trim());
    let shown = 0;
    items.forEach((it) => {
      const ok = texts.get(it).includes(q)
        && (!filter || !filter.value || it.dataset[filter.dataset.cqFilter] === filter.value);
      it.hidden = !ok;
      if (ok) shown++;
    });
    total.textContent = shown;
    empty.hidden = shown > 0;
  }

  function sortBy(key, dir) {
    const sign = dir === 'desc' ? -1 : 1;
    items.slice()
      .sort((a, b) => sign * a.dataset[key].localeCompare(b.dataset[key], 'fr', { numeric: true }))
      .forEach((it) => list.appendChild(it));
  }

  // "J'ai combien de points ?" : montre les récompenses accessibles
  function showUnlocked() {
    const v = budget.value.trim();
    const ok = setError(budget, v === '' || /^\d{1,6}$/.test(v) ? '' : 'Entrez un nombre entier positif.');
    items.forEach((it) => {
      const badge = it.querySelector('[data-cq-unlock]');
      badge.hidden = v === '' || !ok;
      if (badge.hidden) return;
      const missing = Number(it.dataset.points) - Number(v);
      badge.className = 'ev-badge ' + (missing <= 0 ? 'confirmee' : 'wait');
      badge.textContent = missing <= 0 ? 'Débloquée' : `Encore ${missing} point(s)`;
    });
  }

  search.addEventListener('input', apply);
  filter?.addEventListener('change', apply);
  budget?.addEventListener('input', showUnlocked);
  sort?.addEventListener('change', () => sortBy(...sort.value.split(':')));

  heads.forEach((th) => th.addEventListener('click', () => {
    const dir = th.dataset.cqDir === 'asc' ? 'desc' : 'asc';
    heads.forEach((h) => delete h.dataset.cqDir);
    th.dataset.cqDir = dir;
    sortBy(th.dataset.cqSortby, dir);
  }));

  document.querySelector('[data-cq-reset]').addEventListener('click', () => {
    search.value = '';
    if (filter) filter.value = '';
    if (sort) sort.selectedIndex = 0;
    if (budget) { budget.value = ''; showUnlocked(); }
    heads.forEach((h) => delete h.dataset.cqDir);
    items.forEach((it) => list.appendChild(it));   // ordre de départ
    apply();
  });
})();

/* ---------- 3. Fenêtre de confirmation avant suppression ---------- */

document.querySelectorAll('form[data-cq-confirm]').forEach((form) => {
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    const box = document.createElement('dialog');
    box.className = 'cq-dialog';
    const text = document.createElement('p');
    text.textContent = form.dataset.cqConfirm;
    const actions = document.createElement('div');
    const button = (label, cls, onClick) => {
      const b = document.createElement('button');
      b.type = 'button'; b.className = cls; b.textContent = label;
      b.addEventListener('click', onClick);
      actions.append(b);
    };
    const back = document.querySelector('.bk-layout') !== null;   // boutons du back office ou du site
    button('Annuler', back ? 'btn btn-outline-neutral' : 'btn btn-light', () => box.close());
    button(form.dataset.cqYes || 'Supprimer', back ? 'btn btn-secondary' : 'ev-btn', () => form.submit());
    box.addEventListener('close', () => box.remove());
    box.append(text, actions);
    document.body.append(box);
    box.showModal();
  });
});

/* ---------- 4. Temps restant de chaque défi ---------- */

document.querySelectorAll('[data-cq-end]').forEach((el) => {
  const day = (s) => { const [y, m, d] = s.split('-').map(Number); return Date.UTC(y, m - 1, d) / 86400000; };
  const n = new Date();
  const today = Date.UTC(n.getFullYear(), n.getMonth(), n.getDate()) / 86400000;
  const toStart = day(el.dataset.cqStart) - today;
  const toEnd = day(el.dataset.cqEnd) - today;
  if (toStart > 0) el.textContent = `Commence dans ${toStart} jour(s)`;
  else if (toEnd > 0) el.textContent = `Se termine dans ${toEnd} jour(s)`;
  else el.textContent = toEnd === 0 ? 'Dernier jour !' : 'Terminé';
});

/* ---------- 5. Animations : compteurs et confettis ---------- */

if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.querySelectorAll('[data-cq-count]').forEach((el) => {
    const target = Number(el.dataset.cqCount);
    const start = performance.now();
    const step = (now) => {
      const p = Math.min(Math.max((now - start) / 900, 0), 1);
      el.textContent = Math.round(target * p);
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  });

  // Confettis après une création réussie (message flash "créé")
  const flash = document.querySelector('main [role="alert"]');
  if (flash && /créée? avec succès/.test(flash.textContent)) {
    const colors = ['#775da6', '#70b6c1', '#f3cc5c', '#f9837c'];
    for (let i = 0; i < 45; i++) {
      const c = document.createElement('span');
      c.className = 'cq-confetti';
      c.style.left = `${Math.random() * 100}vw`;
      c.style.background = colors[i % colors.length];
      c.style.animationDelay = `${Math.random() * 0.5}s`;
      c.addEventListener('animationend', () => c.remove());
      document.body.append(c);
    }
  }
}

/* ---------- Preuve d'un défi et refus par l'admin (contrôle en JavaScript) ---------- */

document.querySelectorAll('[data-cq-proof]').forEach((form) => {
  const text = form.elements.preuve;
  const file = form.elements.photo;
  const checkText = () => setError(text, cqTexte('Le récit', 10, 500)(text.value.trim()));
  const checkFile = () => {
    const f = file.files[0];
    if (!f) return setError(file, '');
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(f.type)) return setError(file, 'La photo doit être au format JPG, PNG ou WEBP.');
    return setError(file, f.size > 2 * 1024 * 1024 ? 'La photo ne doit pas dépasser 2 Mo.' : '');
  };
  text.addEventListener('input', () => { if (text.classList.contains('invalid')) checkText(); });
  file.addEventListener('change', checkFile);
  form.addEventListener('submit', (e) => {
    const ok = [checkText(), checkFile()].every(Boolean);
    if (!ok) e.preventDefault();
  });
});

document.querySelectorAll('[data-cq-refuse]').forEach((form) => {
  form.addEventListener('submit', (e) => {
    const field = form.elements.commentaire;
    if (!setError(field, cqTexte('La raison', 5, 255)(field.value.trim()))) e.preventDefault();
  });
});
