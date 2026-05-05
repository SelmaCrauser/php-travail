<?php
require_once 'config.php';
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login) || empty($password)) {
        $error = "Veuillez remplir tous les champs.";
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT id, password FROM users WHERE login = ?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $stmt->bind_result($id, $hash);
        $stmt->fetch();

        if ($id && password_verify($password, $hash)) {
            $_SESSION['user_id']    = $id;
            $_SESSION['user_login'] = $login;
            header('Location: dashboard.php');
            exit;
        } else {
            $error = "Identifiant ou mot de passe incorrect.";
        }
        $db->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — Selma Stratégie Digitale</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #faf7f4;
            min-height: 100vh;
            display: flex;
        }

        .panel-left {
            width: 45%;
            background: #1a1a2e;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: flex-end;
            padding: 48px;
        }

        .panel-left::before {
            content: '';
            position: absolute;
            top: -100px; right: -100px;
            width: 400px; height: 400px;
            border-radius: 50%;
            background: rgba(229, 75, 75, 0.12);
        }

        .panel-left::after {
            content: '';
            position: absolute;
            bottom: 80px; left: -60px;
            width: 260px; height: 260px;
            border-radius: 50%;
            background: rgba(229, 75, 75, 0.07);
        }

        .panel-tag {
            display: inline-block;
            background: #e54b4b;
            color: #fff;
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.25em;
            text-transform: uppercase;
            padding: 6px 14px;
            margin-bottom: 20px;
            width: fit-content;
        }

        .panel-left h2 {
            font-family: 'DM Serif Display', serif;
            font-size: 2.6rem;
            color: #fff;
            line-height: 1.2;
            margin-bottom: 20px;
            position: relative;
            z-index: 1;
        }

        .panel-left h2 span { color: #e54b4b; }

        .panel-left p {
            color: #8888aa;
            font-size: 0.88rem;
            line-height: 1.7;
            position: relative;
            z-index: 1;
        }

        .panel-dots {
            display: flex;
            gap: 8px;
            margin-top: 40px;
            position: relative;
            z-index: 1;
        }

        .panel-dots span {
            width: 8px; height: 8px;
            border-radius: 50%;
            background: #333355;
        }

        .panel-dots span.active { background: #e54b4b; width: 24px; border-radius: 4px; }

        .panel-right {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px;
        }

        .form-wrapper { width: 100%; max-width: 400px; }

        .brand { margin-bottom: 40px; }

        .brand-name {
            font-family: 'DM Serif Display', serif;
            font-size: 1.6rem;
            color: #1a1a2e;
        }

        .brand-name span { color: #e54b4b; }

        .brand-sub {
            font-size: 0.72rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: #aaa;
            margin-top: 4px;
        }

        h3 {
            font-family: 'DM Serif Display', serif;
            font-size: 1.5rem;
            color: #1a1a2e;
            margin-bottom: 6px;
        }

        .form-desc {
            font-size: 0.82rem;
            color: #999;
            margin-bottom: 32px;
        }

        .form-group { margin-bottom: 18px; }

        label {
            display: block;
            font-size: 0.72rem;
            font-weight: 600;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: #555;
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="password"] {
            width: 100%;
            padding: 13px 16px;
            border: 1.5px solid #e8e2db;
            border-radius: 8px;
            background: #fff;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.9rem;
            color: #1a1a2e;
            outline: none;
            transition: border-color 0.25s;
        }

        input:focus { border-color: #e54b4b; }

        .btn {
            width: 100%;
            padding: 14px;
            background: #e54b4b;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            margin-top: 8px;
            transition: background 0.25s;
        }

        .btn:hover { background: #cc3333; }

        .alert-error {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 0.82rem;
            margin-bottom: 20px;
            background: #fde8e8;
            color: #c0392b;
            border: 1px solid #f5c6c6;
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 24px 0;
            color: #ccc;
            font-size: 0.75rem;
        }

        .divider::before, .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e8e2db;
        }

        .link-text {
            text-align: center;
            font-size: 0.82rem;
            color: #999;
        }

        .link-text a { color: #e54b4b; text-decoration: none; font-weight: 500; }
        .link-text a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="panel-left">
        <div class="panel-tag">Stratégie Digitale</div>
        <p>Connectez-vous pour accéder à votre espace de gestion pédagogique.</p>
        <div class="panel-dots">
            <span></span>
            <span class="active"></span>
            <span></span>
        </div>
    </div>

    <div class="panel-right">
        <div class="form-wrapper">
            <div class="brand">
                <div class="brand-name">Selma<span>.</span></div>
                <div class="brand-sub">Stratégie Digitale</div>
            </div>

            <h3>Connexion</h3>
            <p class="form-desc">Accédez à votre tableau de bord.</p>

            <?php if ($error): ?>
                <div class="alert-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Identifiant</label>
                    <input type="text" name="login" placeholder="Votre identifiant" value="<?= htmlspecialchars($_POST['login'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Mot de passe</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn">Se connecter</button>
            </form>

            <div class="divider">ou</div>
            <p class="link-text">Pas encore de compte ? <a href="register.php">S'inscrire</a></p>
        </div>
    </div>
</body>
</html>
