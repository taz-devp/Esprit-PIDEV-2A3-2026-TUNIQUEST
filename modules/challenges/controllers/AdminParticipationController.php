<?php
// Back Office : vérification des preuves et remise des récompenses
class AdminParticipationController
{
    private Participation $model;

    public function __construct()
    {
        requireBackOffice();
        $this->model = new Participation();
    }

    public function index(): void
    {
        $participations = $this->model->all();
        $claims = $this->model->claims();
        render('back/participations', compact('participations', 'claims'));
    }

    public function approve(): void
    {
        requirePost();
        $ok = $this->model->approve((int) ($_POST['id'] ?? 0));
        flash($ok ? 'success' : 'error', $ok ? 'Preuve validée : les points sont ajoutés.' : 'Cette preuve a déjà été traitée.');
        redirect('admin_participation');
    }

    public function refuse(): void
    {
        requirePost();
        $comment = trim((string) ($_POST['commentaire'] ?? ''));
        if (mb_strlen($comment) < 5 || mb_strlen($comment) > 255) {
            flash('error', 'Expliquez le refus en 5 à 255 caractères.');
        } else {
            $ok = $this->model->refuse((int) ($_POST['id'] ?? 0), $comment);
            flash($ok ? 'success' : 'error', $ok ? 'Preuve refusée : le voyageur peut en envoyer une autre.' : 'Cette preuve a déjà été traitée.');
        }
        redirect('admin_participation');
    }

    public function deliver(): void
    {
        requirePost();
        $ok = $this->model->deliver((int) ($_POST['id'] ?? 0));
        flash($ok ? 'success' : 'error', $ok ? 'Récompense marquée comme remise.' : 'Cette récompense est déjà remise.');
        redirect('admin_participation');
    }
}
