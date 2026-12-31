<?php $v = fn(string $k) => e($annonce[$k] ?? ''); ?>
<div class="mb-7">
  <h2 class="mb-2.5 text-4xl leading-[1.2] font-bold text-default"><?= e($title) ?></h2>
  <p class="mb-0 text-muted">Tous les champs sont obligatoires.</p>
</div>

<div class="card max-w-4xl">
  <div class="card-body">
    <form method="post" novalidate data-validate action="<?= e($isNew ? url('annonce', 'create') : url('annonce', 'edit', ['id' => $annonce['id_annonce']])) ?>" class="grid gap-6 md:grid-cols-2">
      <?= csrf_field() ?>

      <div class="md:col-span-2">
        <label for="titre" class="mb-1.5 block text-default">Titre</label>
        <input type="text" id="titre" name="titre" value="<?= $v('titre') ?>" class="form-control form-control-bordered <?= isset($errors['titre']) ? 'is-invalid-field' : '' ?>" data-rules="required|minlen:5|maxlen:150" placeholder="Ex : Excursion dans le désert" />
        <?= field_error($errors, 'titre') ?>
      </div>

      <div class="md:col-span-2">
        <label for="description" class="mb-1.5 block text-default">Description</label>
        <textarea id="description" name="description" rows="5" class="form-control form-control-bordered <?= isset($errors['description']) ? 'is-invalid-field' : '' ?>" data-rules="required|minlen:20"><?= $v('description') ?></textarea>
        <?= field_error($errors, 'description') ?>
      </div>

      <div>
        <label for="prix" class="mb-1.5 block text-default">Prix (DT)</label>
        <input type="text" inputmode="decimal" id="prix" name="prix" value="<?= $v('prix') ?>" class="form-control form-control-bordered <?= isset($errors['prix']) ? 'is-invalid-field' : '' ?>" data-rules="required|number|gt:0" placeholder="Ex : 120.50" />
        <?= field_error($errors, 'prix') ?>
      </div>

      <div>
        <label for="id_categorie" class="mb-1.5 block text-default">Catégorie</label>
        <select id="id_categorie" name="id_categorie" class="form-select <?= isset($errors['id_categorie']) ? 'is-invalid-field' : '' ?>" data-rules="required">
          <option value="">-- Choisir --</option>
          <?php foreach ($categories as $c): ?>
            <option value="<?= (int) $c['id_categorie'] ?>" <?= (string) ($annonce['id_categorie'] ?? '') === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
          <?php endforeach; ?>
        </select>
        <?= field_error($errors, 'id_categorie') ?>
      </div>

      <div>
        <label for="date_debut" class="mb-1.5 block text-default">Date de début</label>
        <input type="date" id="date_debut" name="date_debut" value="<?= $v('date_debut') ?>" <?= $isNew ? 'min="' . date('Y-m-d') . '"' : '' ?> class="form-control form-control-bordered <?= isset($errors['date_debut']) ? 'is-invalid-field' : '' ?>" data-rules="required<?= $isNew ? '|notpast' : '' ?>" />
        <?= field_error($errors, 'date_debut') ?>
      </div>

      <div>
        <label for="date_fin" class="mb-1.5 block text-default">Date de fin</label>
        <input type="date" id="date_fin" name="date_fin" value="<?= $v('date_fin') ?>" class="form-control form-control-bordered <?= isset($errors['date_fin']) ? 'is-invalid-field' : '' ?>" data-rules="required|after:#date_debut" />
        <?= field_error($errors, 'date_fin') ?>
      </div>

      <div class="md:col-span-2">
        <label for="localisation" class="mb-1.5 block text-default">Localisation</label>
        <input type="text" id="localisation" name="localisation" value="<?= $v('localisation') ?>" class="form-control form-control-bordered <?= isset($errors['localisation']) ? 'is-invalid-field' : '' ?>" data-rules="required|minlen:2|maxlen:150" placeholder="Ex : Hammamet" />
        <?= field_error($errors, 'localisation') ?>
      </div>

      <div class="md:col-span-2">
        <label for="nom_partageur" class="mb-1.5 block text-default">Nom de la personne qui partage le service</label>
        <input type="text" id="nom_partageur" name="nom_partageur" value="<?= $v('nom_partageur') ?>" maxlength="120" required class="form-control form-control-bordered <?= isset($errors['nom_partageur']) ? 'is-invalid-field' : '' ?>" />
        <?= field_error($errors, 'nom_partageur') ?>
      </div>
      <div class="md:col-span-2">
        <span class="mb-1.5 block text-default">Langues parlées</span>
        <?php $selectedLanguages = (array) ($annonce['spoken_languages'] ?? []); ?>
        <div class="flex flex-wrap gap-4">
          <?php foreach (['Arabe', 'Français', 'English', 'Deutsch', 'Italiano', 'Español'] as $lang): ?>
            <label class="inline-flex items-center gap-2"><input type="checkbox" name="spoken_languages[]" value="<?= e($lang) ?>" <?= in_array($lang, $selectedLanguages, true) ? 'checked' : '' ?> /> <?= e($lang) ?></label>
          <?php endforeach; ?>
        </div>
        <?= field_error($errors, 'spoken_languages') ?>
      </div>
      <div>
        <label for="telephone_professionnel" class="mb-1.5 block text-default">Téléphone professionnel</label>
        <input type="tel" id="telephone_professionnel" name="telephone_professionnel" value="<?= $v('telephone_professionnel') ?>" required class="form-control form-control-bordered <?= isset($errors['telephone_professionnel']) ? 'is-invalid-field' : '' ?>" />
        <?= field_error($errors, 'telephone_professionnel') ?>
      </div>
      <div>
        <label for="email_professionnel" class="mb-1.5 block text-default">Email professionnel</label>
        <input type="email" id="email_professionnel" name="email_professionnel" value="<?= $v('email_professionnel') ?>" required class="form-control form-control-bordered <?= isset($errors['email_professionnel']) ? 'is-invalid-field' : '' ?>" />
        <?= field_error($errors, 'email_professionnel') ?>
      </div>
      <div>
        <label for="capacite" class="mb-1.5 block text-default">Nombre de places</label>
        <input type="number" min="1" max="500" id="capacite" name="capacite" value="<?= $v('capacite') ?>" required class="form-control form-control-bordered" />
      </div>
      <div class="flex gap-4 md:col-span-2">
        <button type="submit" class="btn btn-primary"><?= $isNew ? 'Ajouter' : 'Enregistrer' ?></button>
        <a href="<?= e(url('annonce')) ?>" class="btn btn-outline-neutral no-underline">Annuler</a>
      </div>
    </form>
  </div>
</div>
