<?php
// Front Office : défis, participation, points et récompenses
class ChallengeController
{
    private Participation $participation;

    public function __construct()
    {
        $this->participation = new Participation();
    }

    public function index(): void
    {
        $challenges = (new Challenge())->visibles();
        $user = currentUser();
        $mine = $user ? $this->participation->ofUser((int) $user['id']) : [];
        $score = $user ? $this->participation->score((int) $user['id']) : null;
        $ranking = $this->participation->ranking();
        render('front/challenges', compact('challenges', 'mine', 'score', 'ranking'));
    }

    public function rewards(): void
    {
        $rewards = (new Reward())->all();
        $user = currentUser();
        $score = $user ? $this->participation->score((int) $user['id']) : null;
        render('front/rewards', compact('rewards', 'score'));
    }

    /** Mon espace : niveau, preuves à envoyer, codes de récompense */
    public function mine(): void
    {
        requireLogin();
        $id = (int) currentUser()['id'];
        $mine = $this->participation->ofUser($id);
        $score = $this->participation->score($id);
        $claims = $this->participation->claimsOf($id);
        render('front/my_challenges', compact('mine', 'score', 'claims'));
    }

    public function join(): void
    {
        requireLogin();
        requirePost();
        $error = $this->participation->join((int) ($_POST['id'] ?? 0), (int) currentUser()['id']);
        flash($error ? 'error' : 'success', $error ?? 'C’est parti ! Réalisez le défi puis envoyez votre preuve.');
        redirect('challenge', $error ? 'index' : 'mine');
    }

    public function submit(): void
    {
        requireLogin();
        requirePost();
        $proof = trim((string) ($_POST['preuve'] ?? ''));
        $length = mb_strlen($proof);
        $error = $length < 10 || $length > 500 ? 'Le récit doit contenir entre 10 et 500 caractères.' : null;
        $photo = '';
        if (!$error) {
            [$error, $photo] = tq_upload('photo');
        }
        if (!$error) {
            $error = $this->participation->submit((int) ($_POST['id'] ?? 0), (int) currentUser()['id'], $proof, $photo);
            if ($error && $photo !== '') {
                unlink(TQ_ROOT . '/' . $photo);   // photo refusée : on ne la garde pas
            }
        }
        flash($error ? 'error' : 'success', $error ?? 'Preuve envoyée : un administrateur va la vérifier.');
        redirect('challenge', 'mine');
    }

    public function claim(): void
    {
        requireLogin();
        requirePost();
        [$error, $code] = $this->participation->claim((int) ($_POST['id'] ?? 0), (int) currentUser()['id']);
        flash($error ? 'error' : 'success', $error ?? "Récompense obtenue ! Votre code : $code");
        redirect('challenge', $error ? 'rewards' : 'mine');
    }
}
