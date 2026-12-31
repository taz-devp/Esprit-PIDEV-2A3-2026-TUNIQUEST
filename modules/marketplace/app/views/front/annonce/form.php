<?php $v = fn(string $k) => e($annonce[$k] ?? ''); ?>
<section class="contact-section">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-8">
        <h2 class="contact-title">Ajouter un service</h2>
        <form class="form-contact" method="post" novalidate data-validate action="<?= e(url('annonce', 'create')) ?>">
          <?= csrf_field() ?>
          <div class="row">
            <div class="col-12">
              <div class="form-group">
                <label for="titre">Titre</label>
                <input class="form-control <?= isset($errors['titre']) ? 'is-invalid-field' : '' ?>" type="text" id="titre" name="titre" value="<?= $v('titre') ?>" data-rules="required|minlen:5|maxlen:150" placeholder="Ex : Excursion dans le désert">
                <?= field_error($errors, 'titre') ?>
              </div>
            </div>
            <div class="col-12">
              <div class="form-group">
                <label for="description">Description</label>
                <textarea class="form-control" id="description" name="description" rows="5" style="height:auto !important" data-rules="required|minlen:20"><?= $v('description') ?></textarea>
                <?= field_error($errors, 'description') ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="prix">Prix (DT)</label>
                <input class="form-control <?= isset($errors['prix']) ? 'is-invalid-field' : '' ?>" type="text" inputmode="decimal" id="prix" name="prix" value="<?= $v('prix') ?>" data-rules="required|number|gt:0" placeholder="Ex : 120.50">
                <?= field_error($errors, 'prix') ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="id_categorie">Catégorie</label>
                <select class="form-control <?= isset($errors['id_categorie']) ? 'is-invalid-field' : '' ?>" id="id_categorie" name="id_categorie" data-rules="required">
                  <option value="">-- Choisir --</option>
                  <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['id_categorie'] ?>" <?= (string) ($annonce['id_categorie'] ?? '') === (string) $c['id_categorie'] ? 'selected' : '' ?>><?= e($c['nom_categorie']) ?></option>
                  <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'id_categorie') ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="date_debut">Date de début</label>
                <input class="form-control <?= isset($errors['date_debut']) ? 'is-invalid-field' : '' ?>" type="date" id="date_debut" name="date_debut" value="<?= $v('date_debut') ?>" min="<?= date('Y-m-d') ?>" data-rules="required|notpast">
                <?= field_error($errors, 'date_debut') ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="date_fin">Date de fin</label>
                <input class="form-control <?= isset($errors['date_fin']) ? 'is-invalid-field' : '' ?>" type="date" id="date_fin" name="date_fin" value="<?= $v('date_fin') ?>" data-rules="required|after:#date_debut">
                <?= field_error($errors, 'date_fin') ?>
              </div>
            </div>
            <div class="col-12">
              <div class="form-group">
                <label for="localisation">Localisation</label>
                <input class="form-control <?= isset($errors['localisation']) ? 'is-invalid-field' : '' ?>" type="text" id="localisation" name="localisation" value="<?= $v('localisation') ?>" data-rules="required|minlen:2|maxlen:150" placeholder="Ex : Hammamet">
                <?= field_error($errors, 'localisation') ?>
              </div>
            </div>
            <div class="col-12">
              <div class="form-group">
                <label for="nom_partageur">Nom de la personne qui partage le service</label>
                <input class="form-control <?= isset($errors['nom_partageur']) ? 'is-invalid-field' : '' ?>" type="text" id="nom_partageur" name="nom_partageur" value="<?= $v('nom_partageur') ?>" maxlength="120" required placeholder="Ex : Ahmed Ben Ali">
                <?= field_error($errors, 'nom_partageur') ?>
              </div>
            </div>
            <div class="col-12">
              <div class="form-group">
                <label>Langues parlées</label>
                <?php $selectedLanguages = (array) ($annonce['spoken_languages'] ?? []); ?>
                <div class="d-flex flex-wrap" style="gap:18px">
                  <?php foreach (['Arabe', 'Français', 'English', 'Deutsch', 'Italiano', 'Español'] as $lang): ?>
                    <label style="font-weight:normal;display:inline-flex;align-items:center;gap:6px">
                      <input type="checkbox" name="spoken_languages[]" value="<?= e($lang) ?>" <?= in_array($lang, $selectedLanguages, true) ? 'checked' : '' ?>>
                      <?= e($lang) ?>
                    </label>
                  <?php endforeach; ?>
                </div>
                <?= field_error($errors, 'spoken_languages') ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="telephone_professionnel">Téléphone professionnel</label>
                <input class="form-control <?= isset($errors['telephone_professionnel']) ? 'is-invalid-field' : '' ?>" type="tel" id="telephone_professionnel" name="telephone_professionnel" value="<?= $v('telephone_professionnel') ?>" required placeholder="+216 71 000 000">
                <?= field_error($errors, 'telephone_professionnel') ?>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label for="email_professionnel">Email professionnel</label>
                <input class="form-control <?= isset($errors['email_professionnel']) ? 'is-invalid-field' : '' ?>" type="email" id="email_professionnel" name="email_professionnel" value="<?= $v('email_professionnel') ?>" required placeholder="contact@example.tn">
                <?= field_error($errors, 'email_professionnel') ?>
              </div>
            </div>
          </div>
          <div class="form-group">
            <label for="capacite">Nombre de places</label>
            <input class="form-control" type="number" min="1" max="500" id="capacite" name="capacite" value="<?= $v('capacite') ?>" required>
          </div>
          <div class="form-group mt-3">
            <button type="submit" class="boxed-btn3">Publier le service</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</section>
