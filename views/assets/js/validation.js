/**
 * Validation côté client (JS) — complète la validation serveur (PHP).
 *
 * Usage : <form data-validate> + sur chaque champ  data-rules="required|minlen:2|email"
 * Les messages d'erreur sont affichés sous le champ ; la soumission est bloquée tant qu'un champ est invalide.
 * (La validation native HTML5 est désactivée avec novalidate : tout passe par ce script.)
 */
(function () {
    "use strict";

    var num = function (v) { return parseFloat(String(v).replace(",", ".")); };

    // Règle du mot de passe : même règle que passwordError() dans helpers.php
    var PASSWORD_RULES = [
        ["8 caractères minimum", function (v) { return Array.from(v).length >= 8; }],
        ["Une lettre",           function (v) { return /\p{L}/u.test(v); }],
        ["Un chiffre",           function (v) { return /[0-9]/.test(v); }],
        ["Un symbole (ex. : ! @ # ? %)", function (v) { return /[^\p{L}\p{N}\s]/u.test(v); }]
    ];

    var RULES = {
        password: function (v) {
            if (new TextEncoder().encode(v).length > 72) { return "Mot de passe trop long (72 caractères maximum)."; }
            return PASSWORD_RULES.every(function (r) { return r[1](v); }) || "Le mot de passe ne respecte pas toutes les règles.";
        },
        required: function (v) { return v.trim() !== "" || "Ce champ est obligatoire."; },
        minlen:   function (v, a) { return v.trim().length >= +a || "Minimum " + a + " caractères."; },
        maxlen:   function (v, a) { return v.length <= +a || "Maximum " + a + " caractères."; },
        email:    function (v) { return /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v.trim()) || "Adresse email invalide."; },
        url:      function (v) { return /^(https?:\/\/[^\s]+\.[^\s]+|uploads\/[a-f0-9]{24}\.(jpg|png|webp))$/i.test(v.trim()) || "L'URL doit commencer par http:// ou https://."; },
        int:      function (v) { return /^-?\d+$/.test(v.trim()) || "Nombre entier requis."; },
        number:   function (v) { return (v.trim() !== "" && !isNaN(num(v))) || "Nombre valide requis."; },
        min:      function (v, a) { return num(v) >= +a || "Valeur minimale : " + a + "."; },
        max:      function (v, a) { return num(v) <= +a || "Valeur maximale : " + a + "."; },
        name:     function (v) { return /^[\p{L}][\p{L} .'-]{1,149}$/u.test(v.trim()) || "Nom invalide (lettres uniquement, 2 caractères minimum)."; },
        image:    function (v, a, field) {   // photo choisie sur le PC
            var file = field.files && field.files[0];
            return !file || (/\.(jpe?g|png|webp)$/i.test(file.name) && file.size <= 2 * 1024 * 1024) || "Photo JPG, PNG ou WEBP de 2 Mo maximum.";
        },
        radio:    function (v, a, field, form) {
            return form.querySelector('[name="' + field.name + '"]:checked') !== null || "Choisissez un type.";
        },
        phone:    function (v) { return /^\+?[0-9 ]{8,15}$/.test(v.trim()) || "Téléphone invalide (8 à 15 chiffres)."; },
        digits:   function (v, a) {
            var p = a.split("-").map(Number), lo = p[0], hi = p[1] || p[0];
            return (/^\d+$/.test(v) && v.length >= lo && v.length <= hi) ||
                (lo === hi ? lo + " chiffres attendus." : "Entre " + lo + " et " + hi + " chiffres attendus.");
        },
        match:    function (v, a, f, form) { return v === form.querySelector(a).value || "Les valeurs ne correspondent pas."; },
        future:   function (v) {
            var d = new Date(v);
            return (!isNaN(d) && d.getTime() >= Date.now() - 5 * 60000) || "La date ne peut pas être dans le passé.";
        },
        slot:     function (v, a, f, form) {
            var s = new Date(form.querySelector(a).value), e = new Date(v);
            if (isNaN(s) || isNaN(e)) { return "Dates invalides."; }
            var m = (e - s) / 60000;
            if (m <= 0) { return "La fin doit être postérieure au début."; }
            if (m < 30) { return "Durée minimale : 30 minutes."; }
            if (m > 14 * 1440) { return "Durée maximale : 14 jours."; }
            return true;
        },
        cardnum:  function (v) {   // seules les cartes de demonstration sont acceptees
            return ["4242424242424242", "4000000000000002"].indexOf(v.replace(/\s/g, "")) !== -1 || "Paiement de démonstration : utilisez la carte 4242 4242 4242 4242.";
        },
        tnphone:  function (v) {
            return /^(?:\+216|00216)?[2459]\d{7}$/.test(v.replace(/[\s.\-]/g, "")) || "Numéro tunisien invalide (8 chiffres : 2, 4, 5 ou 9 au début).";
        },
        promo:    function (v) { return /^[A-Za-z0-9_-]{3,30}$/.test(v.trim()) || "Code promo invalide (3 à 30 lettres ou chiffres)."; },
        cardexp:  function (v, a, f, form) {   // champ "mois", compare avec le champ "annee"
            var y = form.querySelector(a).value;
            return y === "" || new Date(2000 + +y, +v, 1) > new Date() || "Carte expirée.";
        },
        card:     function (v) {
            var n = v.replace(/\D/g, ""), sum = 0, i, d;
            if (n.length < 13 || n.length > 19) { return "Numéro de carte invalide."; }
            for (i = 0; i < n.length; i++) {
                d = +n.charAt(n.length - 1 - i);
                if (i % 2 === 1) { d *= 2; if (d > 9) { d -= 9; } }
                sum += d;
            }
            return sum % 10 === 0 || "Numéro de carte invalide.";
        },
        expiry:   function (v) {
            var m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(v.trim());
            if (!m) { return "Format attendu : MM/AA."; }
            var end = new Date(2000 + +m[2], +m[1], 1);   // 1er jour du mois suivant
            return end > new Date() || "Carte expirée.";
        }
    };

    function check(field, form) {
        var spec = field.getAttribute("data-rules");
        if (!spec || field.disabled) { return true; }
        var value = field.value, parts = spec.split("|"), i, name, arg, idx, res;
        var required = parts.indexOf("required") !== -1;
        if (!required && value.trim() === "") { return true; }   // champ optionnel vide : rien à vérifier
        for (i = 0; i < parts.length; i++) {
            idx = parts[i].indexOf(":");
            name = idx === -1 ? parts[i] : parts[i].slice(0, idx);
            arg = idx === -1 ? "" : parts[i].slice(idx + 1);
            if (!RULES[name]) { continue; }
            res = RULES[name](value, arg, field, form);
            if (res !== true) { return res; }
        }
        return true;
    }

    function box(field) {
        var anchor = field.type === "radio" ? field.closest(".tq-radios") : (field.parentElement.querySelector("[data-toggle-btn]") ? field.parentElement : field);
        var next = anchor.nextElementSibling;
        if (!next || !next.classList.contains("v-error")) {
            next = document.createElement("div");
            next.className = "v-error";
            next.setAttribute("role", "alert");
            anchor.parentNode.insertBefore(next, anchor.nextSibling);
        }
        return next;
    }

    function show(field, message) {
        var b = box(field);
        if (message === true) {
            b.textContent = "";
            field.classList.remove("v-invalid");
            field.removeAttribute("aria-invalid");
        } else {
            b.textContent = message;
            field.classList.add("v-invalid");
            field.setAttribute("aria-invalid", "true");
        }
    }

    /** Affiche les règles sous le champ et les coche pendant la saisie. */
    function passwordChecklist(field) {
        var anchor = field.parentElement.querySelector("[data-toggle-btn]") ? field.parentElement : field;
        var list = document.createElement("ul");
        list.className = "pw-rules";
        var items = PASSWORD_RULES.map(function (r) {
            var li = document.createElement("li");
            li.textContent = r[0];
            list.appendChild(li);
            return li;
        });
        function update() {
            items.forEach(function (li, i) { li.classList.toggle("ok", PASSWORD_RULES[i][1](field.value)); });
        }
        anchor.parentNode.insertBefore(list, anchor.nextSibling);
        field.addEventListener("input", update);
        update();
    }

    function init(form) {
        form.setAttribute("novalidate", "novalidate");
        var fields = function () { return form.querySelectorAll("[data-rules]"); };
        Array.prototype.forEach.call(fields(), function (f) {
            if (f.getAttribute("data-rules").split("|").indexOf("password") !== -1) { passwordChecklist(f); }
        });

        form.addEventListener("submit", function (e) {
            var first = null;
            Array.prototype.forEach.call(fields(), function (f) {
                var r = check(f, form);
                show(f, r);
                if (r !== true && !first) { first = f; }
            });
            if (first) {
                e.preventDefault();
                e.stopImmediatePropagation();
                first.focus();
            }
        }, true);

        Array.prototype.forEach.call(fields(), function (f) {
            if (f.type === "radio") { f.addEventListener("change", function () { show(f, check(f, form)); }); return; }
            f.addEventListener("blur", function () { show(f, check(f, form)); });
            f.addEventListener("input", function () {
                if (f.classList.contains("v-invalid")) { show(f, check(f, form)); }
            });
        });
    }

    document.addEventListener("DOMContentLoaded", function () {
        var style = document.createElement("style");
        style.textContent = ".v-error{color:#dc3545;font-size:.82rem;margin-top:4px;min-height:0}" +
            ".v-invalid{border-color:#dc3545 !important}" +
            ".pw-rules{list-style:none;padding:0;margin:8px 0 0;font-size:.82rem;line-height:1.6;color:#6c757d;text-align:left}" +
            ".pw-rules li::before{content:'○ '}.pw-rules li.ok{color:#1d6b34}.pw-rules li.ok::before{content:'✓ '}";
        document.head.appendChild(style);
        Array.prototype.forEach.call(document.querySelectorAll("form[data-validate]"), init);
    });
})();
