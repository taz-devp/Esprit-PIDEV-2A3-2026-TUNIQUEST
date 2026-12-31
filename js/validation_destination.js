document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('formDestination');
  if (!form) return;

  // Affiche ou efface un message d'erreur, renvoie true si valide
  function check(champ, message) {
    const span = document.getElementById('err-' + champ);
    const input = document.getElementById(champ);
    span.textContent = message;
    input.style.border = message ? '1px solid red' : '';
    return message === '';
  }

  function validerNom() {
    const v = document.getElementById('nom').value.trim();
    let msg = '';
    if (v.length < 3) msg = 'Le nom doit contenir au moins 3 caractères.';
    else if (!/^[A-Za-zÀ-ÿ '\-]+$/.test(v)) msg = 'Le nom ne doit contenir que des lettres.';
    return check('nom', msg);
  }

  function validerPays() {
    const v = document.getElementById('pays').value.trim();
    return check('pays', v === '' ? 'Le pays est obligatoire.' : '');
  }

  function validerDescription() {
    const v = document.getElementById('description').value.trim();
    return check('description', v.length < 10 ? 'La description doit contenir au moins 10 caractères.' : '');
  }

  function validerPrix() {
    const v = document.getElementById('prix_moyen').value.trim();
    let msg = '';
    if (v === '' || isNaN(v) || Number(v) <= 0) msg = 'Le prix doit être un nombre positif.';
    return check('prix_moyen', msg);
  }

  // Validation en direct quand on quitte un champ
  document.getElementById('nom').addEventListener('blur', validerNom);
  document.getElementById('pays').addEventListener('blur', validerPays);
  document.getElementById('description').addEventListener('blur', validerDescription);
  document.getElementById('prix_moyen').addEventListener('blur', validerPrix);

  // Validation à l'envoi
  form.addEventListener('submit', function (e) {
    const ok = [validerNom(), validerPays(), validerDescription(), validerPrix()];
    if (ok.includes(false)) e.preventDefault();
  });
});