<?php
/**
 * views/layout.php
 * Global HTML layout (YallaDev + red theme + MVC routes)
 * Expects: $title (string), $content (string)
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'YallaDev', ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        :root {
            --bg-page: #f4f6f9;
            --bg-card: #ffffff;
            --border: #cbd5e1;
            --primary: #dc2626;
            --primary-dark: #b91c1c;
            --text: #0f172a;
            --text-muted: #64748b;
            --danger-bg: #fef2f2;
            --danger-text: #991b1b;
            --success-bg: #dcfce7;
            --success-text: #166534;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--bg-page);
            color: var(--text);
            min-height: 100vh;
        }

        .navbar {
            background-color: var(--bg-card);
            padding: 15px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.06);
        }

        .brand-logo {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            text-decoration: none;
            color: var(--text);
        }

        .logo-mark {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            background-color: var(--primary);
            color: #ffffff;
            font-weight: 800;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }

        .logo-text {
            font-weight: 700;
            font-size: 1.15rem;
            letter-spacing: -0.3px;
        }

        .logo-text span {
            color: var(--primary);
        }

        .nav-links {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .nav-link {
            padding: 8px 14px;
            border: 1px solid var(--border);
            background: #fff;
            color: var(--text);
            border-radius: 6px;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: all 0.2s;
        }

        .nav-link:hover {
            background-color: #f8fafc;
        }

        .nav-link.active, .nav-link.primary {
            background-color: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }

        .nav-link.primary:hover, .nav-link.active:hover {
            background-color: var(--primary-dark);
        }

        .container {
            max-width: 480px;
            margin: 40px auto;
            padding: 0 15px;
        }

        .card {
            background: var(--bg-card);
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
        }

        .card-header {
            margin-bottom: 20px;
        }

        .card-header h1, .card-header h2 {
            font-size: 1.5rem;
            margin-bottom: 6px;
            color: var(--text);
        }

        .card-header p {
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .text-danger {
            color: var(--primary) !important;
        }

        .form-group {
            margin-bottom: 16px;
        }

        label {
            display: block;
            font-size: 0.88rem;
            font-weight: 600;
            margin-bottom: 6px;
            color: #334155;
        }

        input, select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid var(--border);
            border-radius: 8px;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s;
        }

        input:focus, select:focus {
            border-color: var(--primary);
        }

        .btn {
            width: 100%;
            padding: 11px;
            border: none;
            border-radius: 8px;
            font-size: 0.95rem;
            font-weight: 600;
            cursor: pointer;
            transition: background-color 0.2s;
        }

        .btn-primary {
            background-color: var(--primary);
            color: #fff;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-secondary {
            background-color: #e2e8f0;
            color: #334155;
        }

        .btn-secondary:hover {
            background-color: #cbd5e1;
        }

        .card-footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.9rem;
            color: var(--text-muted);
        }

        .card-footer a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .warning-box {
            background-color: var(--danger-bg);
            border-left: 4px solid var(--primary);
            color: var(--danger-text);
            padding: 12px;
            border-radius: 6px;
            font-size: 0.85rem;
            margin-bottom: 18px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 0.9rem;
            font-weight: 500;
        }

        .alert-error {
            background-color: #fee2e2;
            color: var(--danger-text);
            border: 1px solid #fecaca;
        }

        .alert-success {
            background-color: var(--success-bg);
            color: var(--success-text);
            border: 1px solid #bbf7d0;
        }

        .modal {
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(15, 23, 42, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 15px;
            z-index: 50;
        }

        .modal-content {
            background: #fff;
            padding: 25px;
            border-radius: 12px;
            max-width: 380px;
            width: 100%;
            text-align: center;
        }

        .modal-content h3 {
            margin-bottom: 10px;
            color: var(--text);
        }

        .modal-content p {
            font-size: 0.9rem;
            color: var(--text-muted);
            margin-bottom: 20px;
        }

        .modal-actions {
            display: flex;
            gap: 10px;
        }

        .hidden {
            display: none !important;
        }
    </style>
</head>
<body>
    <nav class="navbar">
        <a href="index.php?action=home" class="brand-logo" aria-label="YallaDev">
            <span class="logo-mark" aria-hidden="true">YD</span>
            <span class="logo-text">Yalla<span>Dev</span></span>
        </a>

        <div class="nav-links">
            <?php if (!empty($_SESSION['user_id'])): ?>
                <a href="index.php?action=dashboard" class="nav-link">Mon espace</a>
                <a href="index.php?action=deactivate" class="nav-link active">Désactiver compte</a>
                <a href="index.php?action=logout" class="nav-link">Déconnexion</a>
            <?php else: ?>
                <a href="index.php?action=login" class="nav-link">Connexion</a>
                <a href="index.php?action=register" class="nav-link primary">Créer un compte</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="container">
        <?= $content ?>
    </main>
</body>
</html>