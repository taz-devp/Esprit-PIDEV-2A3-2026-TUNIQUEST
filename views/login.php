
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Connexion | TuniQuest</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: linear-gradient(135deg, #101b3d, #243b70, #4266a5);
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 440px;
            background: white;
            padding: 45px 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.25);
            animation: appear 0.7s ease;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 60px;
            height: 60px;
            background: #243b70;
            color: white;
            border-radius: 17px;
            font-size: 28px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .logo h1 {
            color: #243b70;
            font-size: 29px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .logo p {
            color: #8992a5;
            font-size: 13px;
            margin-top: 8px;
        }

        .welcome {
            text-align: center;
            margin-bottom: 30px;
        }

        .welcome h2 {
            color: #17213b;
            font-size: 23px;
            margin-bottom: 9px;
        }

        .welcome p {
            color: #8992a5;
            font-size: 14px;
            line-height: 1.6;
        }

        .error-box {
            background: #fff0f0;
            border: 1px solid #ffcaca;
            color: #d93030;
            padding: 13px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .error-box p {
            margin: 4px 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            color: #26334d;
            font-size: 13px;
            font-weight: 600;
            margin-bottom: 9px;
        }

        .input-wrapper {
            position: relative;
        }

        input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #dce1eb;
            border-radius: 10px;
            outline: none;
            font-size: 14px;
            font-family: inherit;
            transition: 0.3s;
            background: #fafbfe;
        }

        input:focus {
            border-color: #4266a5;
            background: white;
            box-shadow: 0 0 0 3px rgba(66, 102, 165, 0.12);
        }

        .password-input {
            padding-right: 85px;
        }

        .show-password {
            position: absolute;
            right: 13px;
            top: 50%;
            transform: translateY(-50%);
            border: none;
            background: none;
            color: #4266a5;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .login-button {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 10px;
            background: #243b70;
            color: white;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.3s;
            margin-top: 8px;
        }

        .login-button:hover {
            background: #4266a5;
            transform: translateY(-2px);
            box-shadow: 0 8px 18px rgba(36, 59, 112, 0.25);
        }

        .footer {
            text-align: center;
            color: #a0a7b5;
            font-size: 12px;
            margin-top: 30px;
        }

        @media (max-width: 480px) {
            .login-container {
                padding: 35px 25px;
            }

            .logo h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

    <div class="login-container">

        <div class="logo">
            <div class="logo-icon">T</div>
            <h1>TuniQuest</h1>
            <p>Explorez. Découvrez. Vivez la Tunisie.</p>
        </div>

        <div class="welcome">
            <h2>Bienvenue !</h2>
            <p>Connectez-vous à votre compte pour découvrir votre espace.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="error-box">
                <?php foreach ($errors as $error): ?>
                    <p>
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=login">

            <div class="form-group">
                <label for="email">Adresse e-mail</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="exemple@email.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="form-group">
                <label for="password">Mot de passe</label>

                <div class="input-wrapper">
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="password-input"
                        placeholder="Entrez votre mot de passe"
                        autocomplete="current-password"
                        required
                    >

                    <button
                        type="button"
                        class="show-password"
                        onclick="togglePassword()"
                    >
                        Afficher
                    </button>
                </div>
            </div>

            <button type="submit" class="login-button">
                Se connecter →
            </button>

        </form>

        <div class="footer">
            © 2026 TuniQuest. Tous droits réservés.
        </div>

    </div>

    <script>
        function togglePassword() {
            const password = document.getElementById("password");
            const button = document.querySelector(".show-password");

            if (password.type === "password") {
                password.type = "text";
                button.textContent = "Masquer";
            } else {
                password.type = "password";
                button.textContent = "Afficher";
            }
        }
    </script>

</body>
</html>
