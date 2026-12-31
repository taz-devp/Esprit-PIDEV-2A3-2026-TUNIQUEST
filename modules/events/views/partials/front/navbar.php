<?php
// $currentPage est fourni par render() (ex: 'events'). Valeur par défaut au cas où.
$currentPage = $currentPage ?? '';

if (!function_exists('navActive')) {
    function navActive(string $page, string $currentPage): string
    {
        return $page === $currentPage ? 'active' : '';
    }
}
$isStaff = $user && in_array($user['role'], ['admin', 'organisateur'], true);
?>
    <!-- recherche rapide (icône en haut à droite) -->
    <details class="ev-find no-print">
        <summary aria-label="Rechercher un événement" title="Rechercher un événement">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/></svg>
        </summary>
        <form method="get" action="events.php">
            <input type="hidden" name="c" value="event">
            <label>Nom ou lieu <input type="text" class="form-control" name="q"></label>
            <label>Date <input type="date" class="form-control" name="date"></label>
            <button class="ev-btn" type="submit">Rechercher</button>
        </form>
    </details>
    <!-- header-start -->
<?php require TQ_ROOT . '/core/header.php'; ?>
    <!-- header-end -->
