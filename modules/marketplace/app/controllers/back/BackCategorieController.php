<?php
declare(strict_types=1);

class BackCategorieController extends Controller
{
    public function __construct()
    {
        $this->requireAdmin();
    }

    protected string $area = 'back';

    public function indexAction(): void
    {
        $this->render('categorie/index', [
            'title'      => 'Catégories',
            'active'     => 'categorie',
            'categories' => Categorie::all(),
        ]);
    }

    public function createAction(): void
    {
        $data = ['nom_categorie' => '', 'description' => ''];
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, $data) + $data;
            $errors = Categorie::validate($data);
            if (!$errors) {
                (new Categorie($data))->save();
                $this->flash('success', 'Catégorie ajoutée avec succès.');
                $this->redirect('categorie');
            }
        }
        $this->renderForm($data, $errors, true);
    }

    public function editAction(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $categorie = Categorie::find($id);
        if (!$categorie) {
            $this->notFound();
        }
        $data = $categorie->toArray();
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, $data) + $data;
            $errors = Categorie::validate($data, $id);
            if (!$errors) {
                (new Categorie(array_merge($data, ['id_categorie' => $id])))->save();
                $this->flash('success', 'Catégorie modifiée avec succès.');
                $this->redirect('categorie');
            }
        }
        $data['id_categorie'] = $id;
        $this->renderForm($data, $errors, false);
    }

    public function deleteAction(): void
    {
        if (!$this->isPost()) {
            $this->notFound();
        }
        $this->verifyCsrf();
        $categorie = Categorie::find((int) ($_POST['id'] ?? 0));
        if ($categorie) {
            try {
                $categorie->delete(); // règle métier : refusée si la catégorie contient des services
                $this->flash('success', 'Catégorie supprimée.');
            } catch (RuntimeException $ex) {
                $this->flash('error', $ex->getMessage());
            }
        }
        $this->redirect('categorie');
    }

    private function renderForm(array $data, array $errors, bool $isNew): void
    {
        $this->render('categorie/form', [
            'title'     => $isNew ? 'Nouvelle catégorie' : 'Modifier la catégorie',
            'active'    => 'categorie',
            'categorie' => $data,
            'errors'    => $errors,
            'isNew'     => $isNew,
        ]);
    }
}
