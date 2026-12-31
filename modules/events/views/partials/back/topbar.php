<?php
$initial = mb_strtoupper(mb_substr($user['nom'] ?? '?', 0, 1));
?>
<header class="sticky top-0 z-10 flex h-(--topbar-height) items-center gap-4 border-b border-default bg-default px-4 sm:px-6 lg:px-8">
    <button type="button" class="btn btn-icon size-auto p-0 text-muted lg:hidden"
            data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir le menu">
        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" aria-hidden="true" viewBox="0 0 24 24"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>
    </button>
    <h1 class="sr-only"><?= e($pageTitle) ?></h1>

    <div class="ms-auto flex items-center gap-4 lg:-me-2">
        <a href="events.php?c=event" class="hidden text-muted hover:text-default sm:inline">Voir le site</a>

        <div class="dropdown ms-2.5">
            <button type="button" class="flex items-center gap-2 text-start" data-bs-toggle="dropdown" aria-expanded="false">
                <span class="flex size-8 items-center justify-center rounded-full bg-primary text-sm font-semibold text-white"><?= e($initial) ?></span>
                <span class="hidden leading-tight sm:block">
                    <span class="block text-sm text-default"><?= e($user['nom'] ?? '') ?></span>
                    <span class="block text-xs text-muted"><?= e($user['role'] ?? '') ?></span>
                </span>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <a class="dropdown-item" href="events.php?c=registration&a=mine">Mes inscriptions</a>
                <a class="dropdown-item" href="events.php?c=event">Voir le site</a>
                <hr class="dropdown-divider">
                <a class="dropdown-item" href="events.php?c=auth&a=logout">Déconnexion</a>
            </div>
        </div>
    </div>
</header>
