<div class="offers_area padding_top">
  <div class="container">
    <div class="row">
      <div class="col-lg-6">
        <div class="about_thumb">
          <?= tq_img('', $annonce['titre'] . ' ' . $annonce['nom_categorie'], (int) $annonce['id_annonce'], 'medina', 'style="width:100%;border-radius:14px"') ?>
        </div>
      </div>
      <div class="col-lg-6">
        <span class="badge-etat <?= e($annonce['etat']) ?>"><?= e(Annonce::etatLabel($annonce['etat'])) ?></span>
        <h3><?= e($annonce['titre']) ?></h3>
        <div class="prix-tag">Réservation gratuite</div>
        <p><small>Tarif indicatif sur place : <?= e(money($annonce['prix'])) ?></small></p>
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
        <?php
          $st = tq_pdo()->prepare("SELECT id, total_qty FROM resources WHERE annonce_id = ? AND status = 'Disponible'");
          $st->execute([(int) $annonce['id_annonce']]);
          $res = $st->fetch(PDO::FETCH_ASSOC);
          $min = max(date('Y-m-d\TH:i', time() + 3600), $annonce['date_debut'] . 'T00:00');
          $max = $annonce['date_fin'] . 'T23:59';
        ?>
        <h4 id="reserver" style="margin-top:25px">Réserver ce service</h4>
        <?php if ($res && $min < $max): ?>
          <form method="post" action="index.php?page=book" class="row">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="resource_id" value="<?= (int) $res['id'] ?>">
            <div class="col-md-6 form-group"><label for="start_date">Début</label>
              <input class="form-control" type="datetime-local" id="start_date" name="start_date" min="<?= e($min) ?>" max="<?= e($max) ?>" required></div>
            <div class="col-md-6 form-group"><label for="end_date">Fin</label>
              <input class="form-control" type="datetime-local" id="end_date" name="end_date" min="<?= e($min) ?>" max="<?= e($max) ?>" required></div>
            <div class="col-md-6 form-group"><label for="quantity">Nombre de places</label>
              <input class="form-control" type="number" id="quantity" name="quantity" value="1" min="1" max="<?= (int) $res['total_qty'] ?>" required></div>
            <div class="col-12"><button type="submit" class="boxed-btn3">Réserver gratuitement</button></div>
          </form>
        <?php else: ?>
          <p>Ce service n'est plus disponible à la réservation.</p>
        <?php endif; ?>
        <p style="margin-top:30px"><a href="<?= e(url('annonce')) ?>">← Retour aux services</a></p>
      </div>
    </div>
  </div>
</div>
<?php require_once TQ_ROOT . '/core/reviews_block.php'; tq_reviews_block((int) $annonce['id_annonce'] * 10 + 1); ?>
