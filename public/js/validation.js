// Validation côté client (la validation PHP reste obligatoire côté serveur)
function setError(input, message) {
  const small = input.parentElement.querySelector('.error-msg');
  if (small) small.textContent = message;
  input.classList.toggle('invalid', message !== '');
  return message === '';
}

function isEmail(v) {
  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v);
}

function passwordOk(v) {
  return /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z0-9\s])\S{8,}$/.test(v);
}

// Coche les règles pendant la saisie
document.querySelector('#form-register input[name="password"]')?.addEventListener('input', (e) => {
  document.querySelectorAll('.pw-rules li').forEach((li) => {
    li.classList.toggle('ok', new RegExp(li.dataset.rule).test(e.target.value));
  });
});

const validators = {
  'form-login': (f) => {
    let ok = true;
    ok = setError(f.email, isEmail(f.email.value.trim()) ? '' : 'Email invalide.') && ok;
    ok = setError(f.password, f.password.value ? '' : 'Mot de passe requis.') && ok;
    return ok;
  },

  'form-register': (f) => {
    let ok = true;
    ok = setError(f.nom, f.nom.value.trim().length >= 2 ? '' : 'Le nom doit contenir au moins 2 caractères.') && ok;
    ok = setError(f.email, isEmail(f.email.value.trim()) ? '' : 'Email invalide.') && ok;
    ok = setError(f.password, passwordOk(f.password.value) ? '' : 'Le mot de passe ne respecte pas toutes les règles.') && ok;
    return ok;
  },

  'form-event': (f) => {
    let ok = true;
    const titre = f.titre.value.trim();
    ok = setError(f.titre, titre.length >= 3 && titre.length <= 150 ? '' : 'Titre : 3 à 150 caractères.') && ok;
    ok = setError(f.lieu, f.lieu.value.trim() ? '' : 'Le lieu est obligatoire.') && ok;

    const debut = new Date(f.date_debut.value);
    const fin = new Date(f.date_fin.value);
    const isNew = !f.querySelector('input[name="id"]');

    if (!f.date_debut.value || isNaN(debut)) {
      ok = setError(f.date_debut, 'Date de début invalide.') && ok;
    } else if (isNew && debut <= new Date()) {
      ok = setError(f.date_debut, 'La date de début doit être dans le futur.') && ok;
    } else {
      setError(f.date_debut, '');
    }

    if (!f.date_fin.value || isNaN(fin)) {
      ok = setError(f.date_fin, 'Date de fin invalide.') && ok;
    } else if (f.date_debut.value && fin <= debut) {
      ok = setError(f.date_fin, 'La date de fin doit être après le début.') && ok;
    } else {
      setError(f.date_fin, '');
    }

    const cap = parseInt(f.capacite_max.value, 10);
    ok = setError(f.capacite_max, Number.isInteger(cap) && cap >= 1 ? '' : 'La capacité doit être un entier positif.') && ok;
    return ok;
  },
};


// ---- Catégories de billets (Back Office) ----
validators['form-category'] = (f) => {
  let ok = true;
  const nom = f.nom.value.trim();
  ok = setError(f.nom, nom.length >= 2 && nom.length <= 100 ? '' : 'Nom : 2 à 100 caractères.') && ok;

  const prix = parseFloat(f.prix.value.replace(',', '.'));
  ok = setError(f.prix, !isNaN(prix) && prix >= 0 ? '' : 'Le prix doit être un nombre positif ou nul.') && ok;

  const q = parseInt(f.quantite.value, 10);
  ok = setError(f.quantite, Number.isInteger(q) && q >= 1 ? '' : 'La quantité doit être un entier positif.') && ok;

  const debut = new Date(f.vente_debut.value);
  const fin = new Date(f.vente_fin.value);
  ok = setError(f.vente_debut, f.vente_debut.value && !isNaN(debut) ? '' : 'Date de début invalide.') && ok;
  if (!f.vente_fin.value || isNaN(fin)) {
    ok = setError(f.vente_fin, 'Date de fin invalide.') && ok;
  } else if (f.vente_debut.value && fin <= debut) {
    ok = setError(f.vente_fin, 'La fin doit être après le début de vente.') && ok;
  } else {
    setError(f.vente_fin, '');
  }
  return ok;
};

// ---- Réservation d'un billet (Front Office) ----
validators['form-ticket'] = (f) => {
  const radios = f.querySelectorAll('input[name="category_id"]');
  if (radios.length === 0) return true;                  // événement gratuit sans catégorie
  const chosen = Array.from(radios).some((r) => r.checked);
  document.getElementById('ticket-error').textContent = chosen ? '' : 'Veuillez choisir une catégorie de billet.';
  return chosen;
};

Object.keys(validators).forEach((id) => {
  const form = document.getElementById(id);
  if (form && !form.dataset.bound) {
    form.dataset.bound = '1';
    form.addEventListener('submit', (e) => {
      if (!validators[id](form)) e.preventDefault();
    });
  }
});
