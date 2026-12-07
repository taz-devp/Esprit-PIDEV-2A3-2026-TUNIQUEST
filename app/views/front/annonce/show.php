<div class="offers_area padding_top">
  <div class="container">
    <div class="row">
      <div class="col-lg-6">
        <div class="about_thumb">
          <img src="<?= asset('front/img/offers/' . (($annonce['id_annonce'] % 3) + 1) . '.png') ?>" alt="<?= e($annonce['titre']) ?>" style="width:100%">
        </div>
      </div>
      <div class="col-lg-6">
        <span class="badge-etat <?= e($annonce['etat']) ?>"><?= e(Annonce::etatLabel($annonce['etat'])) ?></span>
        <h3><?= e($annonce['titre']) ?></h3>
        <div class="prix-tag"><?= e(money($annonce['prix'])) ?></div>
        <p><?= nl2br(e($annonce['description'])) ?></p>
        <ul class="detail-list">
          <li><strong>Catégorie</strong> <?= e($annonce['nom_categorie']) ?></li>
          <li><strong>Localisation</strong> <?= e($annonce['localisation']) ?></li>
          <li><strong>Début</strong> <?= e(date_fr($annonce['date_debut'])) ?></li>
          <li><strong>Fin</strong> <?= e(date_fr($annonce['date_fin'])) ?></li>
          <li><strong>Partagé par</strong> <?= e($annonce['nom_partageur'] ?? '') ?></li>
          <li><strong>Langues parlées</strong> <?= e(implode(', ', (array) json_decode($annonce['spoken_languages'] ?? '[]', true))) ?></li>
          <li><strong>Téléphone professionnel</strong> <?= e($annonce['telephone_professionnel'] ?? '') ?></li>
          <li><strong>Email professionnel</strong> <?= e($annonce['email_professionnel'] ?? '') ?></li>
        </ul>
        <p style="margin-top:30px"><a class="boxed-btn3" href="<?= e(url('annonce')) ?>">Retour aux annonces</a></p>
      </div>
    </div>
  </div>
</div>
