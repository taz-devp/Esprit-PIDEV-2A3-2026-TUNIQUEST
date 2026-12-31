<?php
/**
 * views/partials/star_picker.php
 * Sélecteur d'étoiles 1..5 (boutons radio + CSS : fonctionne sans JavaScript, compatible CSP).
 * Envoie le champ "rating" (1 à 5), comme l'ancien <select>.
 * Expects: $currentRating (int, 0 = aucune étoile choisie)
 */
$currentRating = (int) ($currentRating ?? 0);
?>
<style>
    .star-picker { display: inline-flex; flex-direction: row-reverse; justify-content: flex-end; gap: 2px; }
    .star-picker input { position: absolute; opacity: 0; width: 1px; height: 1px; }
    .fo-page .star-picker label, .star-picker label {
        margin: 0; padding: 0 2px; font-size: 38px; line-height: 1; color: #d0d0d0; cursor: pointer; display: inline-block;
    }
    .star-picker input:checked ~ label,
    .star-picker label:hover,
    .star-picker label:hover ~ label { color: #f9ab00; }
    .star-picker input:focus-visible + label { outline: 2px solid var(--chrome-blue); border-radius: 4px; }
</style>
<div class="star-picker" role="radiogroup" aria-label="Note de 1 à 5 étoiles">
    <?php for ($i = 5; $i >= 1; $i--): ?>
        <input type="radio" id="star<?= $i ?>" name="rating" value="<?= $i ?>" <?= $currentRating === $i ? 'checked' : '' ?>>
        <label for="star<?= $i ?>" title="<?= $i ?> étoile<?= $i > 1 ? 's' : '' ?>">&#9733;</label>
    <?php endfor; ?>
</div>
<div class="field-hint">Cliquez sur une étoile : 1 = mauvais, 5 = excellent.</div>
