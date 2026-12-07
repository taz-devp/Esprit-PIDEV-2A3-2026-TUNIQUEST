/**
 * Validation JavaScript des formulaires (Front + Back).
 * Usage : <form data-validate novalidate> et sur chaque champ data-rules="required|minlen:5|after:#date_debut"
 * Les messages s'affichent dans <div data-error-for="nom_du_champ">.
 * La validation est refaite côté serveur (PHP) : le JS améliore seulement l'expérience.
 */
(function () {
  'use strict';

  function todayLocal() {
    var d = new Date();
    var m = String(d.getMonth() + 1).padStart(2, '0');
    var j = String(d.getDate()).padStart(2, '0');
    return d.getFullYear() + '-' + m + '-' + j;
  }

  // chaque règle renvoie true si OK, sinon le message d'erreur
  var rules = {
    required: function (v) { return v.trim() !== '' || 'Ce champ est obligatoire.'; },
    minlen: function (v, n) { return v.trim() === '' || v.trim().length >= +n || 'Minimum ' + n + ' caractères.'; },
    maxlen: function (v, n) { return v.trim().length <= +n || 'Maximum ' + n + ' caractères.'; },
    number: function (v) { return v.trim() === '' || (v.trim() !== '' && isFinite(v.replace(',', '.'))) || 'Veuillez saisir un nombre.'; },
    gt: function (v, n) { return v.trim() === '' || parseFloat(v.replace(',', '.')) > +n || 'La valeur doit être supérieure à ' + n + '.'; },
    letters: function (v) { return v.trim() === '' || /^[\p{L}][\p{L}\s'’-]*$/u.test(v.trim()) || 'Lettres uniquement.'; },
    notpast: function (v) { return v === '' || v >= todayLocal() || 'La date ne peut pas être dans le passé.'; },
    after: function (v, selector, form) {
      var other = form.querySelector(selector);
      return v === '' || !other || other.value === '' || v >= other.value ||
        'La date de fin ne peut pas précéder la date de début.';
    }
  };

  function errorBox(form, field) {
    return form.querySelector('[data-error-for="' + field.name + '"]');
  }

  function showError(form, field, message) {
    var box = errorBox(form, field);
    if (box) box.textContent = message || '';
    field.classList.toggle('is-invalid-field', !!message);
    field.setAttribute('aria-invalid', message ? 'true' : 'false');
  }

  function validateField(form, field) {
    var list = (field.getAttribute('data-rules') || '').split('|').filter(Boolean);
    for (var i = 0; i < list.length; i++) {
      var idx = list[i].indexOf(':');
      var name = idx === -1 ? list[i] : list[i].slice(0, idx);
      var arg = idx === -1 ? undefined : list[i].slice(idx + 1);
      var result = rules[name] ? rules[name](field.value, arg, form) : true;
      if (result !== true) {
        showError(form, field, result);
        return false;
      }
    }
    showError(form, field, '');
    return true;
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var fields = Array.prototype.slice.call(form.querySelectorAll('[data-rules]'));

    fields.forEach(function (field) {
      ['blur', 'input', 'change'].forEach(function (evt) {
        field.addEventListener(evt, function () {
          // n'affiche pas d'erreur "obligatoire" pendant la frappe d'un champ encore vierge
          if (evt === 'input' && field.value === '' && !field.classList.contains('is-invalid-field')) return;
          validateField(form, field);
          // revalider les champs dépendants (ex : date de fin quand la date de début change)
          if (field.id) {
            fields.forEach(function (other) {
              if (other !== field && other.value !== '' &&
                  (other.getAttribute('data-rules') || '').indexOf('after:#' + field.id) !== -1) {
                validateField(form, other);
              }
            });
          }
        });
      });
    });

    form.addEventListener('submit', function (event) {
      var firstInvalid = null;
      fields.forEach(function (field) {
        if (!validateField(form, field) && !firstInvalid) firstInvalid = field;
      });
      if (firstInvalid) {
        event.preventDefault();
        firstInvalid.focus();
      }
    });
  });

  // confirmation avant suppression : <form data-confirm="Supprimer ?">
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
    });
  });
})();
