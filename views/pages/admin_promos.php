<?php
// Back-office ADMIN : CRUD des codes promo. Variables : $promos, $editing
$isEdit = is_array($editing);
$v = fn(string $k, $d = '') => e((string)($editing[$k] ?? $d));
?>
<div class="page-head">
    <div>
        <h2>Codes promo</h2>
        <p>Remise en pourcentage, une seule fois par client.</p>
    </div>
</div>

<div class="grid grid-2-1" style="align-items:start;">
    <div class="card">
        <div class="card-body card-flush">
            <div class="table-wrap">
                <table class="table table-striped-odd">
                    <thead><tr><th>Code</th><th>Remise</th><th>Expire le</th><th>Utilisé</th><th>Actif</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php if (empty($promos)): ?>
                        <tr><td colspan="6" class="empty">Aucun code promo.</td></tr>
                    <?php else: foreach ($promos as $p): ?>
                        <tr>
                            <td><strong><?= e($p['code']) ?></strong></td>
                            <td><?= (int)$p['percent'] ?> %</td>
                            <td><?= e(date('d/m/Y', strtotime($p['expires_on']))) ?></td>
                            <td><?= (int)$p['used'] ?> / <?= (int)$p['max_uses'] ?></td>
                            <td><?= $p['active'] ? 'Oui' : 'Non' ?></td>
                            <td class="text-end">
                                <a class="btn btn-outline-neutral btn-sm" href="index.php?page=admin-promos&amp;edit=<?= (int)$p['id'] ?>">Modifier</a>
                                <form method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce code ?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_promo">
                                    <input type="hidden" name="promo_id" value="<?= (int)$p['id'] ?>">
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
            <h3 class="card-title sm mb-4"><?= $isEdit ? 'Modifier le code' : 'Ajouter un code' ?></h3>
            <form method="post" data-validate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="<?= $isEdit ? 'update_promo' : 'create_promo' ?>">
                <?php if ($isEdit): ?><input type="hidden" name="promo_id" value="<?= (int)$editing['id'] ?>"><?php endif; ?>
                <div class="form-group">
                    <label class="form-label" for="p_code">Code</label>
                    <input id="p_code" class="form-control" type="text" name="code" maxlength="30" data-rules="required|minlen:3" value="<?= $v('code') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="p_pct">Remise (%)</label>
                    <input id="p_pct" class="form-control" type="number" name="percent" data-rules="required|int|min:1|max:90" value="<?= $v('percent', 10) ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="p_exp">Date d'expiration</label>
                    <input id="p_exp" class="form-control" type="date" name="expires_on" data-rules="required" value="<?= $v('expires_on') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="p_max">Nombre maximal d'utilisations</label>
                    <input id="p_max" class="form-control" type="number" name="max_uses" data-rules="required|int|min:1" value="<?= $v('max_uses', 100) ?>">
                </div>
                <div class="form-group">
                    <label><input type="checkbox" name="active" value="1" <?= !$isEdit || $editing['active'] ? 'checked' : '' ?>> Actif</label>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Enregistrer</button>
                <?php if ($isEdit): ?><a href="index.php?page=admin-promos" class="btn btn-outline-neutral btn-block" style="margin-top:8px;">Annuler</a><?php endif; ?>
            </form>
        </div>
    </div>
</div>
