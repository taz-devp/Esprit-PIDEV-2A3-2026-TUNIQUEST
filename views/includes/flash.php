<?php
// Messages flash (confirmation / erreur apres une redirection) - fournis par Controller::render() dans $flashes
$bootstrapClass = ['success' => 'alert-success', 'error' => 'alert-danger', 'info' => 'alert-info'];
if (!empty($flashes)): ?>
    <div class="tq-flash-wrap">
        <?php foreach ($flashes as $f): ?>
            <div class="alert <?= $bootstrapClass[$f['type']] ?? 'alert-info' ?> alert-dismissible fade show" role="alert">
                <?= e($f['message']) ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Fermer"><span aria-hidden="true">&times;</span></button>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
