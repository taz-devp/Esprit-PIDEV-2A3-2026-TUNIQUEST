<!-- offers_area_start -->
<div class="offers_area padding_top">
  <div class="container">
    <div class="row">
      <div class="col-xl-12">
        <div class="section_title text-center mb-100">
          <span>Marketplace</span>
          <h3>Annonces disponibles</h3>
        </div>
      </div>
    </div>

    <div class="filter-bar">
      <a class="pill <?= !$filters['categorie'] ? 'active' : '' ?>" href="<?= e(url('annonce', 'index', array_filter(['q' => $filters['q']]))) ?>">Toutes</a>
      <?php foreach ($categories as $c): ?>
        <a class="pill <?= (int) $filters['categorie'] === (int) $c['id_categorie'] ? 'active' : '' ?>"
           href="<?= e(url('annonce', 'index', array_filter(['categorie' => $c['id_categorie'], 'q' => $filters['q']]))) ?>"><?= e($c['nom_categorie']) ?></a>
      <?php endforeach; ?>
      <br>
      <form method="get" action="<?= e(SELF) ?>">
        <input type="hidden" name="c" value="annonce">
        <?php if ($filters['categorie']): ?><input type="hidden" name="categorie" value="<?= (int) $filters['categorie'] ?>"><?php endif; ?>
        <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Titre ou lieu…">
        <button type="submit">Rechercher</button>
      </form>
    </div>

    <div class="row">
      <?php foreach ($annonces as $a): ?>
        <div class="col-xl-4 col-md-6" style="margin-bottom:50px">
          <div class="single_offers">
            <div class="about_thumb">
              <img src="<?= asset('front/img/offers/' . (($a['id_annonce'] % 3) + 1) . '.png') ?>" alt="<?= e($a['titre']) ?>">
            </div>
            <h3><a href="<?= e(url('annonce', 'show', ['id' => $a['id_annonce']])) ?>"><?= e($a['titre']) ?></a></h3>
            <ul>
              <li>Catégorie : <?= e($a['nom_categorie']) ?></li>
              <li>Prix : <?= e(money($a['prix'])) ?></li>
              <li>Lieu : <?= e($a['localisation']) ?></li>
              <li>Du <?= e(date_fr($a['date_debut'])) ?> au <?= e(date_fr($a['date_fin'])) ?></li>
            </ul>
            <a href="<?= e(url('annonce', 'show', ['id' => $a['id_annonce']])) ?>" class="book_now">Voir les détails</a>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$annonces): ?>
        <div class="col-12 text-center"><p>Aucune annonce ne correspond à votre recherche.</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>
<!-- offers_area_end -->
