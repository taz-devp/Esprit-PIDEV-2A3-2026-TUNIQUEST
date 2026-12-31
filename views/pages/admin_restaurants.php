<?php
// Back-office ADMIN : CRUD des restaurants. Variables : $restaurants, $editing
$isEdit = is_array($editing);
$v = fn(string $k) => e((string)($editing[$k] ?? ''));
?>
<div class="page-head">
    <div>
        <h2>Restaurants</h2>
        <p>Gérez les restaurants. Les tables s'ajoutent dans « Ressources » en choisissant le restaurant.</p>
    </div>
</div>

<div class="grid grid-2-1" style="align-items:start;">
    <div class="card">
        <div class="card-body card-flush">
            <div class="card-head">
                <div>
                    <h3 class="card-title">Liste</h3>
                    <p class="card-subtitle"><?= count($restaurants) ?> restaurant(s)</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="table table-striped-odd">
                    <thead><tr><th>Restaurant</th><th>Ville</th><th>Cuisine</th><th>Tables</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($restaurants)): ?>
                        <tr><td colspan="5" class="empty">Aucun restaurant.</td></tr>
                    <?php else: foreach ($restaurants as $h): ?>
                        <tr>
                            <td><strong><?= e($h['name']) ?></strong></td>
                            <td><?= e($h['city']) ?></td>
                            <td><?= e($h['cuisine'] ?: '-') ?></td>
                            <td><?= (int)$h['rooms'] ?></td>
                            <td class="text-end">
                                <a class="btn btn-outline-neutral btn-sm" href="index.php?page=admin-restaurants&amp;edit=<?= (int)$h['id'] ?>">Modifier</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce restaurant ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_restaurant">
                                    <input type="hidden" name="restaurant_id" value="<?= (int)$h['id'] ?>">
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

    <div class="card">
        <div class="card-body">
            <h3 class="card-title sm mb-4"><?= $isEdit ? "Modifier le restaurant #" . (int)$editing['id'] : 'Ajouter un restaurant' ?></h3>
            <form method="post" enctype="multipart/form-data" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isEdit ? 'update_restaurant' : 'create_restaurant' ?>">
                <?php if ($isEdit): ?><input type="hidden" name="restaurant_id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>

                <?php foreach ([
                    'name'      => ['Nom', 'required|minlen:2|maxlen:150'],
                    'city'      => ['Ville', 'required|minlen:2|maxlen:100'],
                    'cuisine'   => ['Cuisine (optionnel)', 'maxlen:100'],
                    'address'   => ['Adresse (optionnel)', 'maxlen:255'],
                    'phone'     => ['Téléphone (optionnel)', 'phone'],
                    'website'   => ['Site web (optionnel)', 'url|maxlen:255'],
                    'image_url' => ["URL de l'image (optionnel)", 'url|maxlen:255'],
                ] as $field => [$label, $rules]): ?>
                    <div class="form-group">
                        <label class="form-label" for="h_<?= $field ?>"><?= e($label) ?></label>
                        <input id="h_<?= $field ?>" class="form-control" type="text" name="<?= $field ?>" data-rules="<?= $rules ?>" value="<?= $v($field) ?>">
                    </div>
                <?php endforeach; ?>
                <div class="form-group">
                    <label class="form-label" for="img_file">Ou choisir une photo sur le PC (JPG, PNG, WEBP, 2 Mo max)</label>
                    <input id="img_file" class="form-control" type="file" name="image_file" accept=".jpg,.jpeg,.png,.webp" data-rules="image">
                </div>
                <div class="form-group">
                    <label class="form-label" for="h_desc">Description</label>
                    <textarea id="h_desc" class="form-control" name="description" rows="3" data-rules="required|minlen:10|maxlen:2000"><?= $v('description') ?></textarea>
                </div>

                <button type="submit" class="btn btn-primary btn-block"><?= $isEdit ? 'Enregistrer les modifications' : "Ajouter le restaurant" ?></button>
                <?php if ($isEdit): ?>
                    <a href="index.php?page=admin-restaurants" class="btn btn-outline-neutral btn-block" style="margin-top:8px;">Annuler</a>
                <?php endif; ?>
            </form>
        </div>
    </div>
</div>
