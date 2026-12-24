<?php
/**
 * views/partials/photo_field.php
 * Champ "Add a photo of the experience" (facultatif). Le formulaire doit avoir enctype="multipart/form-data".
 * Optional: $currentPhotoUrl (string) -> affiche la photo actuelle + case "Remove this photo" (page d'édition)
 */
$currentPhotoUrl = (string) ($currentPhotoUrl ?? '');
?>
<style>
    .photo-current { display: flex; align-items: center; gap: 14px; margin: 8px 0; }
    .photo-current img { width: 110px; height: 80px; object-fit: cover; border-radius: 6px; border: 1px solid var(--chrome-border); }
    .fo-page .photo-current label { display: flex; align-items: center; gap: 6px; margin: 0; }
    .photo-current input[type=checkbox] { width: auto; }
    .fo-page input[type=file] { width: 100%; padding: 10px; border: 1px dashed var(--chrome-border); background: #fafafa; font-size: 13px; }
</style>
<label for="photo">Add a photo of the experience <span class="field-hint">(optional)</span></label>
<?php if ($currentPhotoUrl !== ''): ?>
    <div class="photo-current">
        <img src="<?= htmlspecialchars($currentPhotoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="Current photo">
        <label><input type="checkbox" name="remove_photo" value="1"> Remove this photo</label>
    </div>
<?php endif; ?>
<input type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp">
<div class="field-hint">JPG, PNG or WebP &middot; 2 MB maximum.<?= $currentPhotoUrl !== '' ? ' Choosing a new file replaces the current photo.' : '' ?></div>
