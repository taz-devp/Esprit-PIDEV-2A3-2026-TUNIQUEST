<?php
// Back-office ADMIN : catalogue des ressources (ajout / modification / suppression)
// Variables : $resources, $editing (ligne a modifier ou null)
$isEdit = is_array($editing);
$v = fn(string $k, $d = '') => e((string)($editing[$k] ?? $d));
?>
<div class="page-head">
    <div>
        <h2>Ressources</h2>
        <p>Gérez le catalogue : stock total, statut et description de chaque ressource.</p>
    </div>
</div>

<div class="grid grid-2-1" style="align-items:start;">
    <!-- Liste -->
    <div class="card">
        <div class="card-body card-flush">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Catalogue</h3>
                    <p class="card-subtitle"><?= count($resources) ?> ressource(s)</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table table-striped-odd">
                    <thead>
                        <tr>
                            <th>Ressource</th>
                            <th>Type</th>
                            <th>Prix / unité</th>
                            <th>Stock total</th>
                            <th>Dispo maintenant</th>
                            <th>Statut</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($resources)): ?>
                        <tr><td colspan="7" class="empty">Aucune ressource.</td></tr>
                    <?php else: foreach ($resources as $res): ?>
                        <tr>
                            <td><strong><?= e($res['name']) ?></strong></td>
                            <td><?= e($res['type']) ?></td>
                            <td><?= number_format((float)($res['price'] ?? 0), 2) ?> TND</td>
                            <td><?= (int)$res['total_qty'] ?></td>
                            <td><?= (int)$res['available_now'] ?><?php if ((int)$res['available_now'] <= 0): ?> <span class="badge badge-warning">Complet aujourd’hui</span><?php endif; ?></td>
                            <td><span class="badge <?= $res['status'] === 'Disponible' ? 'badge-primary' : 'badge-secondary' ?>"><?= e($res['status']) ?></span></td>
                            <td class="text-end">
                                <a class="btn btn-outline-neutral btn-sm" href="index.php?page=resources&amp;edit=<?= (int)$res['id'] ?>">Modifier</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer cette ressource et son historique de réservations ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_resource">
                                    <input type="hidden" name="resource_id" value="<?= (int)$res['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Formulaire ajout / modification -->
    <div class="card">
        <div class="card-body">
            <h3 class="card-title sm mb-4"><?= $isEdit ? 'Modifier la ressource #' . (int)$editing['id'] : 'Ajouter une ressource' ?></h3>
            <form method="post" enctype="multipart/form-data" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isEdit ? 'update_resource' : 'create_resource' ?>">
                <?php if ($isEdit): ?><input type="hidden" name="resource_id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>

                <div class="form-group">
                    <label class="form-label" for="res_name">Nom</label>
                    <input id="res_name" class="form-control" type="text" name="name" maxlength="150" data-rules="required|minlen:2|maxlen:150" value="<?= $v('name') ?>" required>
                </div>
                <div class="form-group">
                    <span class="form-label">Type</span>
                    <div class="tq-radios" role="radiogroup" aria-label="Type">
                        <?php $current = (string)($editing['type'] ?? '');
                        $types = Resource::TYPES + ($current !== '' && !isset(Resource::TYPES[$current]) ? [$current => $current] : []);
                        foreach ($types as $value => $label): ?>
                            <label><input type="radio" name="type" value="<?= e($value) ?>" data-rules="radio" <?= $current === $value ? 'checked' : '' ?>> <span><?= e($label) ?></span></label>
                        <?php endforeach; ?>
                    </div>
                    <small class="text-muted">Chambre ou table : écrivez le nom de l'hôtel ou du restaurant dans « Nom » (ex : Chambre double - Dar Said).</small>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="res_qty">Stock total</label>
                        <input id="res_qty" class="form-control" type="number" name="total_qty" min="1" max="1000" data-rules="required|int|min:1|max:1000" value="<?= $v('total_qty', '1') ?>" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="res_price">Prix / unité (TND)</label>
                        <input id="res_price" class="form-control" type="number" name="price" min="0" step="0.01" data-rules="required|number|min:0|max:100000" value="<?= $v('price', '50') ?>" required>
                        <small class="text-muted" id="price_fx" data-rates="<?= e(json_encode(require __DIR__ . '/../../config/currency.php')) ?>"></small>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="res_status">Statut</label>
                        <select id="res_status" class="form-control" name="status">
                            <?php foreach (['Disponible', 'Indisponible'] as $st): ?>
                                <option value="<?= $st ?>" <?= (($editing['status'] ?? 'Disponible') === $st) ? 'selected' : '' ?>><?= $st ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label" for="res_img">URL de l'image (optionnel)</label>
                    <input id="res_img" class="form-control" type="text" name="image_url" data-rules="url|maxlen:255" value="<?= $v('image_url') ?>" placeholder="https://...">
                </div>
                <div class="form-group">
                    <label class="form-label" for="img_file">Ou choisir une photo sur le PC (JPG, PNG, WEBP, 2 Mo max)</label>
                    <input id="img_file" class="form-control" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" data-rules="image">
                </div>
                <div class="form-group">
                    <label class="form-label" for="res_desc">Description</label>
                    <textarea id="res_desc" class="form-control" name="description" rows="3" data-rules="required|minlen:10|maxlen:2000" required><?= $v('description') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter au catalogue' ?></button>
                <?php if ($isEdit): ?>
                    <a href="index.php?page=resources" class="btn btn-outline-neutral btn-block" style="margin-top:8px;">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
<script>
// Equivalent du prix en euro et en dollar pendant la saisie.
(function () {
    var input = document.getElementById('res_price'), out = document.getElementById('price_fx');
    var rates = JSON.parse(out.dataset.rates);
    function show() {
        var v = Number(input.value.replace(',', '.'));
        out.textContent = input.value !== '' && v >= 0 ? '≈ ' + (v / rates.EUR.rate).toFixed(2) + ' €  |  ' + (v / rates.USD.rate).toFixed(2) + ' $' : '';
    }
    input.addEventListener('input', show);
    show();
})();
</script>
