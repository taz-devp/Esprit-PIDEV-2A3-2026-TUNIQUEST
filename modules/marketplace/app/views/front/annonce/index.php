<?php
// Paramètres de recherche conservés d'un lien à l'autre (catégorie, pagination, tri...)
$keep = array_filter([
    'q'        => $filters['q'],
    'sort'     => $filters['sort'] !== 'recent' ? $filters['sort'] : '',
    'prix_min' => $filters['prix_min'],
    'prix_max' => $filters['prix_max'],
    'etat'     => $filters['etat'],
]);
$pageUrl = static fn(int $p): string => url('annonce', 'index', array_filter($keep + ['categorie' => $filters['categorie'], 'page' => $p > 1 ? $p : 0]));
?>
<!-- offers_area_start -->
<div class="offers_area padding_top">
  <div class="container">
    <div class="row">
      <div class="col-xl-12">
        <div class="section_title text-center mb-100">
          <span>Marketplace</span>
          <h3>Services disponibles</h3>
        </div>
      </div>
    </div>

    <div class="filter-bar">
      <a class="pill <?= !$filters['categorie'] ? 'active' : '' ?>" href="<?= e(url('annonce', 'index', $keep)) ?>">Tous</a>
      <?php foreach ($categories as $c): ?>
        <a class="pill <?= (int) $filters['categorie'] === (int) $c['id_categorie'] ? 'active' : '' ?>"
           href="<?= e(url('annonce', 'index', ['categorie' => $c['id_categorie']] + $keep)) ?>"><?= e($c['nom_categorie']) ?></a>
      <?php endforeach; ?>
      <br>
      <form method="get" action="<?= e(SELF) ?>" class="adv-search">
        <input type="hidden" name="c" value="annonce">
        <?php if ($filters['categorie']): ?><input type="hidden" name="categorie" value="<?= (int) $filters['categorie'] ?>"><?php endif; ?>
        <input type="text" name="q" value="<?= e($filters['q']) ?>" placeholder="Titre ou lieu…">
        <input type="number" name="prix_min" min="0" step="1" value="<?= e($filters['prix_min']) ?>" placeholder="Prix min" class="num" aria-label="Prix minimum">
        <input type="number" name="prix_max" min="0" step="1" value="<?= e($filters['prix_max']) ?>" placeholder="Prix max" class="num" aria-label="Prix maximum">
        <select name="etat" aria-label="Période">
          <option value="">Toutes les périodes</option>
          <option value="en_cours" <?= $filters['etat'] === 'en_cours' ? 'selected' : '' ?>>En cours</option>
          <option value="a_venir" <?= $filters['etat'] === 'a_venir' ? 'selected' : '' ?>>À venir</option>
        </select>
        <select name="sort" aria-label="Trier par">
          <?php foreach (['recent' => 'Plus récentes', 'debut_asc' => 'Bientôt disponibles', 'price_asc' => 'Prix croissant', 'price_desc' => 'Prix décroissant'] as $k => $label): ?>
            <option value="<?= e($k) ?>" <?= $filters['sort'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
        <button type="submit">Rechercher</button>
      </form>
      <p class="result-count"><?= (int) $pagination['total'] ?> service(s) trouvé(s)
        <?php if ($keep || $filters['categorie']): ?> · <a href="<?= e(url('annonce')) ?>">Réinitialiser</a><?php endif; ?></p>
    </div>

    <div class="row">
      <?php foreach ($annonces as $a): ?>
        <div class="col-xl-4 col-md-6" style="margin-bottom:50px">
          <div class="single_offers">
            <div class="about_thumb">
              <?= tq_img('', $a['titre'] . ' ' . $a['nom_categorie'], (int) $a['id_annonce']) ?>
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
        <div class="col-12 text-center"><p>Aucun service ne correspond à votre recherche.</p></div>
      <?php endif; ?>
    </div>

    <?php if ($pagination['pages'] > 1): ?>
      <nav class="pagination-bar" aria-label="Pagination">
        <?php if ($pagination['page'] > 1): ?><a class="pill" href="<?= e($pageUrl($pagination['page'] - 1)) ?>">&laquo; Précédent</a><?php endif; ?>
        <?php for ($p = 1; $p <= $pagination['pages']; $p++): ?>
          <a class="pill <?= $p === $pagination['page'] ? 'active' : '' ?>" href="<?= e($pageUrl($p)) ?>"><?= $p ?></a>
        <?php endfor; ?>
        <?php if ($pagination['page'] < $pagination['pages']): ?><a class="pill" href="<?= e($pageUrl($pagination['page'] + 1)) ?>">Suivant &raquo;</a><?php endif; ?>
      </nav>
    <?php endif; ?>
  </div>
</div>
<!-- offers_area_end -->
