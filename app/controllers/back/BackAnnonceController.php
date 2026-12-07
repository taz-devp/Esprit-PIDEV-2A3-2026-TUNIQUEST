<?php
declare(strict_types=1);

class BackAnnonceController extends Controller
{
    protected string $area = 'back';

    private const EMPTY = [
        'titre' => '', 'description' => '', 'prix' => '', 'date_debut' => '',
        'date_fin' => '', 'localisation' => '', 'id_categorie' => '',
        'nom_partageur' => '', 'spoken_languages' => [], 'telephone_professionnel' => '', 'email_professionnel' => '',
    ];

    public function indexAction(): void
    {
        $filters = [
            'categorie' => (int) ($_GET['categorie'] ?? 0),
            'q'         => trim((string) ($_GET['q'] ?? '')),
        ];
        $this->render('annonce/index', [
            'title'      => 'Annonces',
            'active'     => 'annonce',
            'annonces'   => Annonce::search($filters),
            'categories' => Categorie::all(),
            'filters'    => $filters,
        ]);
    }

    public function createAction(): void
    {
        $data = self::EMPTY;
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, self::EMPTY) + self::EMPTY;
            $errors = Annonce::validate($data, true);
            if (!$errors) {
                (new Annonce($data))->save();
                $this->flash('success', 'Annonce ajoutée avec succès.');
                $this->redirect('annonce');
            }
        }
        $this->renderForm($data, $errors, true);
    }

    public function editAction(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $annonce = Annonce::find($id);
        if (!$annonce) {
            $this->notFound();
        }
        $data = $annonce->toArray();
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, self::EMPTY) + self::EMPTY;
            $errors = Annonce::validate($data, false, $id);
            if (!$errors) {
                (new Annonce($data + ['id_annonce' => $id]))->save();
                $this->flash('success', 'Annonce modifiée avec succès.');
                $this->redirect('annonce');
            }
        }
        $data['id_annonce'] = $id;
        $this->renderForm($data, $errors, false);
    }

    public function deleteAction(): void
    {
        if (!$this->isPost()) {
            $this->notFound();
        }
        $this->verifyCsrf();
        $annonce = Annonce::find((int) ($_POST['id'] ?? 0));
        if ($annonce) {
            $annonce->delete();
            $this->flash('success', 'Annonce supprimée.');
        }
        $this->redirect('annonce');
    }

    private function renderForm(array $data, array $errors, bool $isNew): void
    {
        $this->render('annonce/form', [
            'title'      => $isNew ? 'Nouvelle annonce' : 'Modifier l\'annonce',
            'active'     => 'annonce',
            'annonce'    => $data,
            'errors'     => $errors,
            'isNew'      => $isNew,
            'categories' => Categorie::all(),
        ]);
    }
}
