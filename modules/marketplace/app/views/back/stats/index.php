<?php
/**
 * app/views/back/stats/index.php  (Back Office)
 * Statistiques du Marketplace : chiffres clés, annonces par catégorie, calendrier de l'offre, tranches de prix,
 * lieux et langues les plus proposés. Graphiques en HTML/SVG pur (aucune librairie externe : marche hors ligne).
 * Expects: $stats (voir AnnonceStatsService::all())
 */
$o = $stats['overview'];
$cats = $stats['byCategorie'];
$months = $stats['byMonth'];
$buckets = $stats['priceBuckets'];
$monthMax = max(1, max($months));
$catMax = max(1, max(array_map(static fn($c) => (int) $c['annonces'], $cats) ?: [1]));
$bucketMax = max(1, max($buckets));
$langs = $stats['languages'];
$langMax = max(1, $langs ? max($langs) : 1);
$monthNames = ['01' => 'Jan', '02' => 'Fév', '03' => 'Mar', '04' => 'Avr', '05' => 'Mai', '06' => 'Juin',
               '07' => 'Juil', '08' => 'Août', '09' => 'Sep', '10' => 'Oct', '11' => 'Nov', '12' => 'Déc'];
$thisMonth = date('Y-m');
?>
<div class="mb-7 flex flex-wrap items-start justify-between gap-6">
  <div>
    <h2 class="mb-2.5 text-4xl leading-[1.2] font-bold text-default">Statistiques</h2>
    <p class="mb-0 text-muted">Vue d'ensemble du Marketplace</p>
  </div>
</div>

<style>
  .kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 16px; margin-bottom: 20px; }
  .kpi { background: #fff; border-radius: 12px; padding: 18px 20px; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
  .kpi .l { font-size: 13px; color: #6b7280; }
  .kpi .v { font-size: 22px; white-space: nowrap; font-weight: 700; margin-top: 4px; line-height: 1.2; }
  .kpi .s { font-size: 12px; color: #9ca3af; margin-top: 2px; }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px; }
  @media (max-width: 1000px) { .two { grid-template-columns: 1fr; } }
  .panel { background: #fff; border-radius: 12px; padding: 22px; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
  .panel h3 { font-size: 16px; font-weight: 600; margin: 0 0 16px; }
  .hrow { display: flex; align-items: center; gap: 12px; margin: 10px 0; font-size: 14px; }
  .hrow .lbl { width: 110px; flex-shrink: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .hrow .track { flex: 1; height: 14px; background: #f1f1f4; border-radius: 999px; overflow: hidden; }
  .hrow .fill { display: block; height: 100%; border-radius: 999px; background: var(--color-primary, #7c5cbf); }
  .hrow .cnt { width: 120px; white-space: nowrap; text-align: right; color: #6b7280; font-size: 13px; }
  .loc { display: flex; justify-content: space-between; padding: 9px 0; border-bottom: 1px solid #f1f1f4; font-size: 14px; }
  .loc:last-child { border-bottom: 0; }
  .muted { color: #9ca3af; }
</style>

<div class="kpis">
  <div class="kpi"><div class="l">Services</div><div class="v"><?= (int) $o['total'] ?></div><div class="s"><?= (int) $o['publiees'] ?> publiées · <?= (int) $o['en_attente'] ?> en attente</div></div>
  <div class="kpi"><div class="l">En cours</div><div class="v" style="color:#0891b2"><?= (int) $o['en_cours'] ?></div><div class="s"><?= (int) $o['a_venir'] ?> à venir</div></div>
  <div class="kpi"><div class="l">Expirées</div><div class="v" style="color:#6b7280"><?= (int) $o['expirees'] ?></div><div class="s">masquées du Front Office</div></div>
  <div class="kpi"><div class="l">Prix moyen</div><div class="v"><?= e(money($o['prix_moyen'])) ?></div><div class="s"><?= e(money($o['prix_min'])) ?> – <?= e(money($o['prix_max'])) ?></div></div>
  <div class="kpi"><div class="l">Catégories</div><div class="v"><?= (int) $o['categories'] ?></div><div class="s">&nbsp;</div></div>
</div>

<div class="two">
  <div class="panel">
    <h3>Services par catégorie</h3>
    <?php foreach ($cats as $c): ?>
      <div class="hrow">
        <span class="lbl" title="<?= e($c['nom_categorie']) ?>"><?= e($c['nom_categorie']) ?></span>
        <span class="track"><span class="fill" style="width:<?= round($c['annonces'] / $catMax * 100) ?>%"></span></span>
        <span class="cnt"><?= (int) $c['annonces'] ?> · <?= $c['prix_moyen'] === null ? '—' : e(money($c['prix_moyen'])) ?></span>
      </div>
    <?php endforeach; ?>
    <p class="muted" style="font-size:12px;margin:12px 0 0">Nombre de services · prix moyen</p>
  </div>

  <div class="panel">
    <h3>Calendrier de l'offre (services par mois de début)</h3>
    <?php $w = 520; $h = 190; $padB = 28; $n = count($months); $slot = $w / $n; $bw = $slot * 0.6; $i = 0; ?>
    <svg viewBox="0 0 <?= $w ?> <?= $h ?>" width="100%" role="img" aria-label="Services par mois de début">
      <?php foreach ($months as $ym => $count):
        $bh = $count === 0 ? 0 : max(3, ($h - $padB - 18) * $count / $monthMax);
        $x = $i * $slot + ($slot - $bw) / 2; $y = $h - $padB - $bh;
        [$yy, $mm] = explode('-', $ym); $i++;
        $isNow = $ym === $thisMonth;
      ?>
        <rect x="<?= round($x, 1) ?>" y="<?= round($y, 1) ?>" width="<?= round($bw, 1) ?>" height="<?= round($bh, 1) ?>" rx="3" fill="<?= $isNow ? '#0891b2' : 'var(--color-primary, #7c5cbf)' ?>"/>
        <?php if ($count > 0): ?><text x="<?= round($x + $bw / 2, 1) ?>" y="<?= round($y - 5, 1) ?>" text-anchor="middle" font-size="11" fill="#374151"><?= (int) $count ?></text><?php endif; ?>
        <text x="<?= round($x + $bw / 2, 1) ?>" y="<?= $h - 10 ?>" text-anchor="middle" font-size="10" fill="<?= $isNow ? '#0891b2' : '#9ca3af' ?>"><?= e($monthNames[$mm] ?? $mm) ?></text>
      <?php endforeach; ?>
      <line x1="0" y1="<?= $h - $padB ?>" x2="<?= $w ?>" y2="<?= $h - $padB ?>" stroke="#e5e7eb"/>
    </svg>
    <p class="muted" style="font-size:12px;margin:6px 0 0">Mois courant en bleu.</p>
  </div>
</div>

<div class="two">
  <div class="panel">
    <h3>Répartition par tranche de prix</h3>
    <?php foreach ($buckets as $label => $count): ?>
      <div class="hrow">
        <span class="lbl"><?= e($label) ?></span>
        <span class="track"><span class="fill" style="width:<?= round($count / $bucketMax * 100) ?>%;background:#f59e0b"></span></span>
        <span class="cnt"><?= (int) $count ?></span>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="panel">
    <h3>Langues proposées</h3>
    <?php foreach ($langs as $lang => $count): ?>
      <div class="hrow">
        <span class="lbl"><?= e($lang) ?></span>
        <span class="track"><span class="fill" style="width:<?= round($count / $langMax * 100) ?>%;background:#10b981"></span></span>
        <span class="cnt"><?= (int) $count ?></span>
      </div>
    <?php endforeach; ?>
    <?php if (!$langs): ?><p class="muted">Aucune donnée.</p><?php endif; ?>
  </div>
</div>

<div class="panel">
  <h3>Lieux les plus proposés</h3>
  <?php foreach ($stats['topLocations'] as $l): ?>
    <div class="loc"><span><?= e($l['localisation']) ?></span><strong><?= (int) $l['n'] ?> service(s)</strong></div>
  <?php endforeach; ?>
  <?php if (!$stats['topLocations']): ?><p class="muted">Aucun service.</p><?php endif; ?>
</div>
