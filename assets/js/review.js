/**
 * assets/js/review.js
 * Module 4 : contrôle de saisie côté client (Input Validation) + confirmation des suppressions.
 * Les mêmes règles sont revérifiées côté serveur (ReviewController / ReviewReportController) :
 * ce script améliore l'expérience mais ne remplace JAMAIS la validation PHP.
 *
 * Fichier externe (et non inline) pour respecter la CSP : default-src 'self'.
 */
(function () {
    'use strict';

    var RULES = {
        review: function (form) {
            var errors = [];
            var rating = parseInt(form.elements['rating'].value, 10);
            if (isNaN(rating) || rating < 1 || rating > 5) {
                errors.push('Rating must be between 1 and 5.');
            }
            var comment = form.elements['commentaire'].value.trim();
            if (comment.length < 10 || comment.length > 500) {
                errors.push('Comment must be 10 to 500 characters.');
            }
            // Photo facultative : 2 Mo max, JPG / PNG / WebP (le serveur recontrôle le vrai type du fichier)
            var photoInput = form.elements['photo'];
            if (photoInput && photoInput.files && photoInput.files.length > 0) {
                var photo = photoInput.files[0];
                if (['image/jpeg', 'image/png', 'image/webp'].indexOf(photo.type) === -1) {
                    errors.push('The photo must be a JPG, PNG or WebP image.');
                } else if (photo.size > 2 * 1024 * 1024) {
                    errors.push('The photo is too large (2 MB maximum).');
                }
            }
            return errors;
        },
        report: function (form) {
            var errors = [];
            var reason = form.elements['reason'].value.trim();
            if (reason.length < 10 || reason.length > 255) {
                errors.push('Reason must be 10 to 255 characters.');
            }
            if (form.elements['category'] && form.elements['category'].value === '') {
                errors.push('Please choose a category.');
            }
            return errors;
        }
    };

    function showErrors(box, errors) {
        while (box.firstChild) {
            box.removeChild(box.firstChild);
        }
        errors.forEach(function (message) {
            var line = document.createElement('div');
            line.textContent = message; // textContent : jamais innerHTML (anti-XSS)
            box.appendChild(line);
        });
        box.style.display = 'block';
        box.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    // 1) Validation des formulaires marqués data-validate="review|report"
    var validated = document.querySelectorAll('form[data-validate]');
    Array.prototype.forEach.call(validated, function (form) {
        var rule = RULES[form.getAttribute('data-validate')];
        var box = document.getElementById('js-errors');
        if (!rule || !box) {
            return;
        }
        form.addEventListener('submit', function (event) {
            var errors = rule(form);
            if (errors.length > 0) {
                event.preventDefault();
                showErrors(box, errors);
            } else {
                box.style.display = 'none';
            }
        });
    });

    // 2) Confirmation avant suppression : <form data-confirm="Message">
    var confirmForms = document.querySelectorAll('form[data-confirm]');
    Array.prototype.forEach.call(confirmForms, function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });
})();
