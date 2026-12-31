// Formulaires Itinéraire et Profil de préférence (back office).
// Chargé après validation.js, qui fournit setError() et validators.

// ---- Profil de préférence ----
validators['form-preference'] = (f) => {
  let ok = true;
  const label = f.label.value.trim();
  ok = setError(f.label, label.length >= 2 && label.length <= 150 ? '' : 'Libellé : 2 à 150 caractères.') && ok;
  const budget = parseFloat(f.default_budget.value.replace(',', '.'));
  ok = setError(f.default_budget, !isNaN(budget) && budget > 0 ? '' : 'Le budget doit être supérieur à 0 DT.') && ok;
  ok = setError(f.interests, f.interests.value.trim() !== '' ? '' : 'Les centres d\'intérêt sont obligatoires.') && ok;
  return ok;
};

// ---- Itinéraire (Trip) ----
validators['form-trip'] = (f) => {
  let ok = true;
  const title = f.title.value.trim();
  ok = setError(f.title, title.length >= 3 && title.length <= 150 ? '' : 'Titre : 3 à 150 caractères.') && ok;
  ok = setError(f.preference_id, f.preference_id.value ? '' : 'Veuillez choisir un profil de préférence.') && ok;
  ok = setError(f.region, f.region.value.trim() !== '' ? '' : 'La région est obligatoire.') && ok;
  ok = setError(f.stops, f.stops.value.trim() !== '' ? '' : 'Les étapes sont obligatoires.') && ok;

  const days = parseInt(f.duration.value, 10);
  const opt = f.preference_id.options[f.preference_id.selectedIndex];
  const budget = opt ? parseFloat(opt.dataset.budget || '0') : 0;
  const dailyCost = parseFloat(f.dataset.dailyCost || '80');
  if (!Number.isInteger(days) || days < 1 || days > 30) {
    ok = setError(f.duration, 'La durée doit être comprise entre 1 et 30 jours.') && ok;
  } else if (budget > 0 && days * dailyCost > budget) {
    ok = setError(f.duration, `Coût estimé (${(days * dailyCost).toFixed(2)} DT) supérieur au budget (${budget.toFixed(2)} DT).`) && ok;
  } else {
    setError(f.duration, '');
  }
  return ok;
};

(() => {
  const tripForm = document.getElementById('form-trip');
  if (!tripForm) return;
  const prefSelect = document.getElementById('tripPrefId');
  const durationInput = document.getElementById('tripDuration');
  const stopsArea = document.getElementById('tripStops');
  const preview = document.getElementById('tripCostPreview');
  const dailyCost = parseFloat(tripForm.dataset.dailyCost || '80');
  function updateTripHelpers() {
    const days = parseInt(durationInput?.value || '0', 10) || 0;
    const opt = prefSelect ? prefSelect.options[prefSelect.selectedIndex] : null;
    const budget = opt ? parseFloat(opt.dataset.budget || '0') : 0;
    if (preview) {
      const est = days * dailyCost;
      preview.textContent = days > 0
        ? `Coût estimé : ${est.toFixed(2).replace('.', ',')} DT` + (budget > 0 ? ` / Budget max : ${budget.toFixed(2).replace('.', ',')} DT` : '')
        : '';
    }
  }

  // Un lieu cliqué devient le programme du jour suivant (jamais deux fois le même lieu)
  document.querySelectorAll('[data-tr-places] button').forEach((b) => b.addEventListener('click', () => {
    const lines = stopsArea.value.split('\n').map((l) => l.trim()).filter(Boolean);
    if (lines.some((l) => l.toLowerCase().endsWith(b.textContent.toLowerCase()))) return setError(stopsArea, 'Ce lieu est déjà dans le programme.');
    if (lines.length >= 30) return setError(stopsArea, '30 jours maximum.');
    lines.push(`Jour ${lines.length + 1} : ${b.textContent}`);
    stopsArea.value = lines.join('\n');
    durationInput.value = Math.max(parseInt(durationInput.value, 10) || 0, lines.length);
    setError(stopsArea, '');
    updateTripHelpers();
  }));

  durationInput?.addEventListener('input', updateTripHelpers);
  prefSelect?.addEventListener('change', updateTripHelpers);
  updateTripHelpers();
})();

['form-preference', 'form-trip'].forEach((id) => {
  const form = document.getElementById(id);
  if (!form || form.dataset.bound) return;
  form.dataset.bound = '1';
  form.addEventListener('submit', (e) => {
    if (!validators[id](form)) e.preventDefault();
  });
});
