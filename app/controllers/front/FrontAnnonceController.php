<?php
declare(strict_types=1);

class FrontAnnonceController extends Controller
{
    protected string $area = 'front';

    private const EMPTY = [
        'titre' => '', 'description' => '', 'prix' => '', 'date_debut' => '',
        'date_fin' => '', 'localisation' => '', 'id_categorie' => '',
        'nom_partageur' => '', 'spoken_languages' => [], 'telephone_professionnel' => '', 'email_professionnel' => '',
    ];

    /** Liste publique : seulement les annonces non expirées, filtrables par catégorie / mot-clé. */
    public function indexAction(): void
    {
        $filters = [
            'categorie'   => (int) ($_GET['categorie'] ?? 0),
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'only_active' => true,
        ];
        $this->render('annonce/index', [
            'title'      => 'Annonces',
            'annonces'   => Annonce::search($filters),
            'categories' => Categorie::all(),
            'filters'    => $filters,
        ]);
    }

    public function showAction(): void
    {
        $annonce = Annonce::findWithCategorie((int) ($_GET['id'] ?? 0));
        if (!$annonce) {
            $this->notFound();
        }
        $this->render('annonce/show', ['title' => $annonce['titre'], 'annonce' => $annonce]);
    }

    /** Dépôt d'une annonce depuis le Front Office. */
    public function createAction(): void
    {
        $data = self::EMPTY;
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, self::EMPTY) + self::EMPTY;
            $errors = Annonce::validate($data, true);
            if (!$errors) {
                $annonce = new Annonce($data);
                $annonce->save();
                $this->flash('success', 'Votre annonce a bien été publiée.');
                $this->redirect('annonce', 'show', ['id' => $annonce->getId()]);
            }
        }
        $this->render('annonce/form', [
            'title'      => 'Déposer une annonce',
            'annonce'    => $data,
            'errors'     => $errors,
            'categories' => Categorie::all(),
        ]);
    }
}
