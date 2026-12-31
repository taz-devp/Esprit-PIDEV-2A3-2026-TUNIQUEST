
<?php
$pageTitle = 'Connexion';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - TuniQuest</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/back/assets/main-D5ZJjTKu.css">
    <script defer src="<?= BASE_URL ?>assets/back/assets/main-yyuNVI5H.js"></script>
</head>

<body class="[--body-font-size:13px] [--input-btn-font-size:13px] bg-subtle">

<main class="mx-auto grid min-h-dvh max-w-[55.375rem] content-center items-center gap-8 px-4 py-12 lg:grid-cols-[1fr_23.5rem] lg:gap-20">

    <div class="text-center lg:text-start">
        <div class="flex justify-center lg:mb-12 lg:justify-start">
            <a href="<?= BASE_URL ?>index.php?action=home" class="flex items-center gap-2 text-2xl font-bold text-default no-underline">
                TuniQuest
            </a>
        </div>

        <img src="<?= BASE_URL ?>assets/images/logo-tuniquest.png" alt="TuniQuest" style="display:block;width:220px;margin:0 auto 16px">
        <h1 class="mb-5 hidden text-[2rem] leading-[1.4] font-bold text-default lg:block">
            Bienvenue sur TuniQuest
        </h1>

        <p class="mb-0 hidden max-w-77 leading-[1.65] text-muted lg:block">
            Connectez-vous pour accéder à votre espace d'administration touristique.
        </p>
    </div>

    <div class="card mx-auto w-full max-w-[23.5rem]">
        <div class="card-body p-6">

            <h2 class="mb-2 text-[1.375rem] font-semibold text-default">
                Connexion
            </h2>

            <p class="mb-8 text-default">
                Accédez à votre espace TuniQuest
            </p>

            <?php if (!empty($erreur)): ?>
                <div class="alert alert-danger mb-5">
                    <?= htmlspecialchars($erreur) ?>
                </div>
            <?php endif; ?>

            <form action="<?= BASE_URL ?>index.php?action=login" method="POST" class="flex flex-col">

                <label class="mb-2 font-medium" for="email">Adresse email</label>
                <input
                    type="email"
                    class="form-control form-control-bordered mb-5"
                    id="email"
                    name="email"
                    placeholder="Votre adresse email"
                    autocomplete="email"
                    required
                >

                <label class="mb-2 font-medium" for="password">Mot de passe</label>
                <div class="input-group-icon">
                    <input
                        type="password"
                        class="form-control form-control-bordered pe-11"
                        id="password"
                        name="password"
                        placeholder="Votre mot de passe"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="form-control-icon-end flex cursor-pointer text-muted hover:text-default"
                        data-password-toggle="#password"
                        aria-label="Afficher le mot de passe"
                    >
                        <span>Afficher</span>
                    </button>
                </div>

                <button type="submit" class="btn btn-primary mt-6 w-full">
                    Se connecter
                </button>

            </form>

            <div class="mt-6 text-center">
                <a href="<?= BASE_URL ?>index.php?action=home" class="link link-primary link-hover">
                    Retour au site
                </a>
            </div>

        </div>
    </div>

</main>

</body>
</html>
