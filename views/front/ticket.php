<div class="ev-card ticket">
  <h3><?= e($reg['titre']) ?></h3>
  <p><strong>Participant :</strong> <?= e($reg['user_nom']) ?></p>
  <p><strong>Date :</strong> <?= e(formatDate($reg['date_debut'])) ?> - <?= e(formatDate($reg['date_fin'])) ?></p>
  <p><strong>Lieu :</strong> <?= e($reg['lieu']) ?></p>
  <p><strong>Catégorie :</strong> <?= e($reg['categorie_nom'] ?: 'Standard') ?></p>
  <p><strong>Prix :</strong> <?= e(money($reg['prix_paye'])) ?></p>
  <div id="qr" class="qr"></div>
  <p class="code"><?= e($reg['code_billet']) ?></p>
  <button class="ev-btn no-print" onclick="window.print()">Imprimer le billet</button>
</div>
<a class="no-print" href="index.php?c=registration&a=mine">&larr; Mes inscriptions</a>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  if (window.QRCode) {
    new QRCode(document.getElementById('qr'), { text: <?= json_encode($reg['code_billet']) ?>, width: 150, height: 150 });
  }
</script>
