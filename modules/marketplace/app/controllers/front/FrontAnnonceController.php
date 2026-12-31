<?php
declare(strict_types=1);

class FrontAnnonceController extends Controller
{
    protected string $area = 'front';

    private const EMPTY = [
        'titre' => '', 'description' => '', 'prix' => '', 'date_debut' => '',
        'date_fin' => '', 'localisation' => '', 'id_categorie' => '',
        'nom_partageur' => '', 'spoken_languages' => [], 'telephone_professionnel' => '', 'email_professionnel' => '',
        'capacite' => '10',
    ];

    /**
     * Liste publique : annonces publiées et non expirées. Recherche avancée : catégorie, mot-clé, fourchette de prix,
     * période (en cours / à venir), tri, pagination (9 par page).
     */
    public function indexAction(): void
    {
        $num = static fn($v) => ($v === null || $v === '' || !is_numeric(str_replace(',', '.', (string) $v)) || (float) str_replace(',', '.', (string) $v) < 0)
            ? '' : (string) (float) str_replace(',', '.', (string) $v);
        $filters = [
            'categorie'   => (int) ($_GET['categorie'] ?? 0),
            'q'           => trim((string) ($_GET['q'] ?? '')),
            'only_active' => true,
            'prix_min'    => $num($_GET['prix_min'] ?? ''),
            'prix_max'    => $num($_GET['prix_max'] ?? ''),
            'etat'        => in_array($_GET['etat'] ?? '', ['en_cours', 'a_venir'], true) ? (string) $_GET['etat'] : '',
            'sort'        => array_key_exists($_GET['sort'] ?? '', Annonce::SORTS) ? (string) $_GET['sort'] : 'recent',
        ];
        $result = Annonce::searchPage($filters, (int) ($_GET['page'] ?? 1), 9);
        $this->render('annonce/index', [
            'title'      => 'Services',
            'annonces'   => $result['rows'],
            'pagination' => $result,
            'categories' => Categorie::all(),
            'filters'    => $filters,
        ]);
    }

    public function showAction(): void
    {
        $annonce = Annonce::findWithCategorie((int) ($_GET['id'] ?? 0));
        if (!$annonce || ($annonce['statut'] ?? 'publiee') !== 'publiee') {   // une annonce en attente de modération n'est pas visible
            $this->notFound();
        }
        $this->render('annonce/show', ['title' => $annonce['titre'], 'annonce' => $annonce]);
    }

    /** Dépôt d'une annonce depuis le Front Office. */
    public function createAction(): void
    {
        if (empty($_SESSION['user_id'])) {
            header('Location: index.php?page=login');
            exit;
        }
        $this->requireOrganisateur();
        $data = self::EMPTY;
        $errors = [];

        if ($this->isPost()) {
            $this->verifyCsrf();
            $data = array_intersect_key($_POST, self::EMPTY) + self::EMPTY;
            $errors = Annonce::validate($data, true);
            if (!$errors) {
                $annonce = new Annonce($data);
                $annonce->save();
                Annonce::setOwner((int) $annonce->getId(), (int) $_SESSION['user_id']);
                Annonce::setCapacite((int) $annonce->getId(), (int) $data['capacite']);
                // Modération automatique : une annonce suspecte attend la validation d'un administrateur
                $mod = Annonce::moderate($data);
                if ($mod['flagged']) {
                    Annonce::setStatut((int) $annonce->getId(), 'en_attente', ContentModerator::note($mod['reasons']));
                    $this->flash('success', 'Votre service a bien été reçu : il sera publié après validation par un administrateur.');
                    $this->redirect('annonce');
                }
                $this->flash('success', 'Votre service a bien été publié.');
                $this->redirect('annonce', 'show', ['id' => $annonce->getId()]);
            }
        }
        $this->render('annonce/form', [
            'title'      => 'Ajouter un service',
            'annonce'    => $data,
            'errors'     => $errors,
            'categories' => Categorie::all(),
        ]);
    }
}
