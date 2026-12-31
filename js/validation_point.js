document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('formPoint');
  if (!form) return;

  function check(champ, message) {
    const span = document.getElementById('err-' + champ);
    const input = document.getElementById(champ);
    span.textContent = message;
    input.style.border = message ? '1px solid red' : '';
    return message === '';
  }

  function validerDestination() {
    const v = document.getElementById('id_destination').value;
    return check('id_destination', v === '' ? 'Veuillez choisir une destination.' : '');
  }

  function validerNom() {
    const v = document.getElementById('nom').value.trim();
    return check('nom', v.length < 3 ? 'Le nom doit contenir au moins 3 caractères.' : '');
  }

  function validerType() {
    const v = document.getElementById('type').value;
    return check('type', v === '' ? 'Veuillez choisir un type.' : '');
  }

  function validerPrix() {
    const v = document.getElementById('prix_entree').value.trim();
    let msg = '';
    if (v === '' || isNaN(v) || Number(v) < 0) msg = 'Le prix doit être positif ou nul (0 = gratuit).';
    return check('prix_entree', msg);
  }

  document.getElementById('id_destination').addEventListener('change', validerDestination);
  document.getElementById('nom').addEventListener('blur', validerNom);
  document.getElementById('type').addEventListener('change', validerType);
  document.getElementById('prix_entree').addEventListener('blur', validerPrix);

  form.addEventListener('submit', function (e) {
    const ok = [validerDestination(), validerNom(), validerType(), validerPrix()];
    if (ok.includes(false)) e.preventDefault();
  });
});