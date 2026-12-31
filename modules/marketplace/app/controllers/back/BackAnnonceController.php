<?php
declare(strict_types=1);

class BackAnnonceController extends Controller
{
    protected string $area = 'back';

    private const EMPTY = [
        'titre' => '', 'description' => '', 'prix' => '', 'date_debut' => '',
        'date_fin' => '', 'localisation' => '', 'id_categorie' => '',
        'nom_partageur' => '', 'spoken_languages' => [], 'telephone_professionnel' => '', 'email_professionnel' => '',
        'capacite' => '10',
    ];

    public function indexAction(): void
    {
        $filters = [
            'categorie' => (int) ($_GET['categorie'] ?? 0),
            'q'         => trim((string) ($_GET['q'] ?? '')),
            'statut'    => in_array($_GET['statut'] ?? '', Annonce::STATUTS, true) ? (string) $_GET['statut'] : '',
            'owner'     => $this->role() === 'organisateur' ? (int) $_SESSION['user_id'] : 0,   // l'organisateur ne voit que les siens
        ];
        $this->render('annonce/index', [
            'title'      => 'Services',
            'active'     => 'annonce',
            'annonces'   => Annonce::search($filters),
            'categories' => Categorie::all(),
            'filters'    => $filters,
        ]);
    }

    public function createAction(): void
    {
        $this->requireOrganisateur();
        $data = self::EMPTY;
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, self::EMPTY) + self::EMPTY;
            $errors = Annonce::validate($data, true);
            if (!$errors) {
                $new = new Annonce($data);
                $new->save();
                Annonce::setOwner((int) $new->getId(), (int) $_SESSION['user_id']);
                Annonce::setCapacite((int) $new->getId(), (int) $data['capacite']);
                $mod = Annonce::moderate($data);
                if ($mod['flagged']) {
                    Annonce::setStatut((int) $new->getId(), 'en_attente', ContentModerator::note($mod['reasons']));
                }
                $this->flash('success', 'Service ajouté avec succès.');
                $this->redirect('annonce');
            }
        }
        $this->renderForm($data, $errors, true);
    }

    public function editAction(): void
    {
        $this->requireOrganisateur();
        $id = (int) ($_GET['id'] ?? 0);
        $this->requireOwner($id);
        $annonce = Annonce::find($id);
        if (!$annonce) {
            $this->notFound();
        }
        $data = $annonce->toArray() + ['capacite' => (string) Annonce::capacite($id)];
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, self::EMPTY) + self::EMPTY;
            $errors = Annonce::validate($data, false, $id);
            if (!$errors) {
                (new Annonce($data + ['id_annonce' => $id]))->save();
                Annonce::setCapacite($id, (int) $data['capacite']);
                $mod = Annonce::moderate($data);
                if ($mod['flagged']) {
                    Annonce::setStatut($id, 'en_attente', ContentModerator::note($mod['reasons']));
                }
                $this->flash('success', 'Service modifié avec succès.');
                $this->redirect('annonce');
            }
        }
        $data['id_annonce'] = $id;
        $this->renderForm($data, $errors, false);
    }

    /** Valide une annonce déposée au Front Office et retenue par la modération automatique (POST + CSRF). */
    public function approveAction(): void
    {
        $this->requireAdmin();
        if (!$this->isPost()) {
            $this->notFound();
        }
        $this->verifyCsrf();
        Annonce::approve((int) ($_POST['id'] ?? 0))
            ? $this->flash('success', 'Service validé : il est maintenant visible au Front Office.')
            : $this->flash('error', 'Ce service n\'est pas en attente de modération.');
        $this->redirect('annonce');
    }

    public function deleteAction(): void
    {
        $this->requireOrganisateur();
        if (!$this->isPost()) {
            $this->notFound();
        }
        $this->verifyCsrf();
        $this->requireOwner((int) ($_POST['id'] ?? 0));
        $annonce = Annonce::find((int) ($_POST['id'] ?? 0));
        if ($annonce) {
            $annonce->delete();
            $this->flash('success', 'Service supprimé.');
        }
        $this->redirect('annonce');
    }

    private function requireOwner(int $id): void
    {
        if (Annonce::ownerId($id) !== (int) $_SESSION['user_id']) {
            $this->flash('error', 'Vous ne pouvez gérer que vos propres services.');
            $this->redirect('annonce');
        }
    }

    private function renderForm(array $data, array $errors, bool $isNew): void
    {
        $this->render('annonce/form', [
            'title'      => $isNew ? 'Nouveau service' : 'Modifier le service',
            'active'     => 'annonce',
            'annonce'    => $data,
            'errors'     => $errors,
            'isNew'      => $isNew,
            'categories' => Categorie::all(),
        ]);
    }
}
