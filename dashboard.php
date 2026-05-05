<?php
require_once 'config.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$db      = getDB();
$success = '';
$error   = '';

// Ajout étudiant
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom            = trim($_POST['nom'] ?? '');
    $prenom         = trim($_POST['prenom'] ?? '');
    $specialisation = trim($_POST['specialisation'] ?? '');
    $note           = $_POST['note_moyenne'] ?? '';

    if (empty($nom) || empty($prenom) || empty($specialisation) || $note === '') {
        $error = "Tous les champs sont obligatoires.";
    } elseif (!is_numeric($note) || $note < 0 || $note > 20) {
        $error = "La note doit être comprise entre 0 et 20.";
    } else {
        $stmt = $db->prepare("INSERT INTO etudiants (nom, prenom, specialisation, note_moyenne) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("sssd", $nom, $prenom, $specialisation, $note);
        $stmt->execute();
        $success = "Étudiant ajouté avec succès !";
    }
}

// Suppression
if (isset($_GET['delete'])) {
    $id   = (int)$_GET['delete'];
    $stmt = $db->prepare("DELETE FROM etudiants WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header('Location: dashboard.php');
    exit;
}

// Récupération
$result   = $db->query("SELECT * FROM etudiants ORDER BY nom ASC");
$etudiants = $result->fetch_all(MYSQLI_ASSOC);
$total     = count($etudiants);
$moyenne   = $total > 0 ? array_sum(array_column($etudiants, 'note_moyenne')) / $total : 0;
$top       = $total > 0 ? max(array_column($etudiants, 'note_moyenne')) : 0;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Selma Stratégie Digitale</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Serif+Display&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin:0; padding:0; box-sizing:border-box; }

        :root {
            --red: #e54b4b;
            --navy: #1a1a2e;
            --cream: #faf7f4;
            --border: #ede8e2;
            --text: #2d2d2d;
            --muted: #999;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: var(--cream);
            color: var(--text);
            min-height: 100vh;
            display: flex;
        }

        /* TOPBAR */
        .topbar {
            position: fixed;
            top: 0; left: 0; right: 0;
            height: 60px;
            background: #fff;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 40px;
            z-index: 200;
        }

        .topbar-brand {
            font-family: 'DM Serif Display', serif;
            font-size: 1.3rem;
            color: var(--navy);
        }

        .topbar-brand span { color: var(--red); }

        .topbar-right {
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .topbar-tag {
            font-size: 0.68rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--muted);
        }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.82rem;
            color: var(--text);
        }

        .avatar {
            width: 34px; height: 34px;
            background: var(--red);
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            color: #fff;
            font-size: 0.8rem;
            font-weight: 600;
        }

        .logout-link {
            font-size: 0.78rem;
            color: var(--muted);
            text-decoration: none;
            padding: 7px 16px;
            border: 1px solid var(--border);
            border-radius: 6px;
            transition: all 0.2s;
        }

        .logout-link:hover { border-color: var(--red); color: var(--red); }

        /* LAYOUT */
        .content {
            margin-top: 60px;
            flex: 1;
            padding: 48px 40px;
            max-width: 1100px;
            width: 100%;
            margin-left: auto;
            margin-right: auto;
        }

        /* PAGE HEADER */
        .page-header {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            margin-bottom: 40px;
            padding-bottom: 28px;
            border-bottom: 2px solid var(--navy);
        }

        .page-header-left {}

        .issue-label {
            font-size: 0.65rem;
            letter-spacing: 0.3em;
            text-transform: uppercase;
            color: var(--red);
            font-weight: 600;
            margin-bottom: 8px;
        }

        .page-header h1 {
            font-family: 'DM Serif Display', serif;
            font-size: 2.4rem;
            color: var(--navy);
            line-height: 1.1;
        }

        .page-header-right {
            text-align: right;
        }

        .page-date {
            font-size: 0.75rem;
            color: var(--muted);
        }

        /* STATS STRIP */
        .stats-strip {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 0;
            border: 1px solid var(--border);
            background: #fff;
            margin-bottom: 40px;
        }

        .stat-item {
            padding: 24px 28px;
            border-right: 1px solid var(--border);
        }

        .stat-item:last-child { border-right: none; }

        .stat-label {
            font-size: 0.65rem;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .stat-val {
            font-family: 'DM Serif Display', serif;
            font-size: 2rem;
            color: var(--navy);
        }

        .stat-val.accent { color: var(--red); }

        .stat-sub {
            font-size: 0.72rem;
            color: var(--muted);
            margin-top: 4px;
        }

        /* ALERTS */
        .alert {
            padding: 13px 18px;
            border-radius: 6px;
            font-size: 0.82rem;
            margin-bottom: 28px;
        }

        .alert-error { background: #fde8e8; color: #c0392b; border-left: 3px solid var(--red); }
        .alert-success { background: #e8f8ee; color: #27ae60; border-left: 3px solid #27ae60; }

        /* SECTION TITLE */
        .section-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 16px;
        }

        .section-title {
            font-family: 'DM Serif Display', serif;
            font-size: 1.2rem;
            color: var(--navy);
        }

        .section-count {
            font-size: 0.72rem;
            background: var(--navy);
            color: #fff;
            padding: 4px 10px;
            border-radius: 20px;
        }

        /* TABLE */
        .table-wrap {
            background: #fff;
            border: 1px solid var(--border);
            margin-bottom: 48px;
            overflow-x: auto;
        }

        table { width: 100%; border-collapse: collapse; }

        thead { border-bottom: 2px solid var(--navy); }

        th {
            padding: 14px 20px;
            text-align: left;
            font-size: 0.65rem;
            font-weight: 600;
            letter-spacing: 0.2em;
            text-transform: uppercase;
            color: var(--navy);
        }

        td {
            padding: 16px 20px;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--border);
            color: var(--text);
        }

        tr:last-child td { border-bottom: none; }
        tbody tr:hover td { background: #fdf9f6; }

        .td-name { font-weight: 600; color: var(--navy); }

        .pill {
            display: inline-block;
            padding: 4px 12px;
            background: #f0eee8;
            border-radius: 20px;
            font-size: 0.72rem;
            color: #555;
        }

        .note-chip {
            display: inline-block;
            padding: 5px 12px;
            border-radius: 4px;
            font-size: 0.82rem;
            font-weight: 600;
        }

        .note-high { background: #e8f8ee; color: #27ae60; }
        .note-mid  { background: #fff8e1; color: #e67e22; }
        .note-low  { background: #fde8e8; color: var(--red); }

        .btn-del {
            font-size: 0.72rem;
            color: var(--muted);
            text-decoration: none;
            padding: 5px 12px;
            border: 1px solid var(--border);
            border-radius: 4px;
            transition: all 0.2s;
        }

        .btn-del:hover { border-color: var(--red); color: var(--red); }

        .empty-row td {
            text-align: center;
            padding: 60px;
            color: var(--muted);
            font-style: italic;
        }

        /* FORM */
        .form-section {
            background: #fff;
            border: 1px solid var(--border);
            border-top: 3px solid var(--red);
            padding: 32px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 24px;
        }

        .form-group { display: flex; flex-direction: column; gap: 8px; }
        .form-group.full { grid-column: 1 / -1; }

        label {
            font-size: 0.68rem;
            font-weight: 600;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: #666;
        }

        input[type="text"],
        input[type="number"] {
            padding: 12px 14px;
            border: 1.5px solid var(--border);
            border-radius: 6px;
            background: #faf7f4;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.88rem;
            color: var(--text);
            outline: none;
            transition: border-color 0.2s;
        }

        input:focus { border-color: var(--red); background: #fff; }

        .btn-submit {
            padding: 13px 32px;
            background: var(--navy);
            color: #fff;
            border: none;
            border-radius: 6px;
            font-family: 'DM Sans', sans-serif;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }

        .btn-submit:hover { background: var(--red); }
    </style>
</head>
<body>

<!-- TOPBAR -->
<header class="topbar">
    <div class="topbar-brand">Selma<span>.</span></div>
    <div class="topbar-right">
        <span class="topbar-tag">Stratégie Digitale</span>
        <div class="topbar-user">
            <div class="avatar"><?= strtoupper(substr($_SESSION['user_login'], 0, 1)) ?></div>
            <?= htmlspecialchars($_SESSION['user_login']) ?>
        </div>
        <a href="logout.php" class="logout-link">Déconnexion</a>
    </div>
</header>

<div class="content" style="margin-top:100px;">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="page-header-left">
            <div class="issue-label">Tableau de bord</div>
            <h1>Gestion des<br>Étudiants</h1>
        </div>
        <div class="page-header-right">
            <div class="page-date"><?= date('d F Y') ?></div>
            <div style="font-size:0.72rem; color:#bbb; margin-top:4px;">Stratégie Digitale</div>
        </div>
    </div>

    <!-- STATS -->
    <div class="stats-strip">
        <div class="stat-item">
            <div class="stat-label">Étudiants inscrits</div>
            <div class="stat-val"><?= $total ?></div>
            <div class="stat-sub">dans la formation</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">Moyenne générale</div>
            <div class="stat-val accent"><?= number_format($moyenne, 2) ?></div>
            <div class="stat-sub">sur 20 points</div>
        </div>
        <div class="stat-item">
            <div class="stat-label">Meilleure note</div>
            <div class="stat-val"><?= $top > 0 ? number_format($top, 2) : '—' ?></div>
            <div class="stat-sub">score le plus élevé</div>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <!-- TABLE -->
    <div class="section-header">
        <div class="section-title">Liste des étudiants</div>
        <span class="section-count"><?= $total ?> enregistré<?= $total > 1 ? 's' : '' ?></span>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Nom</th>
                    <th>Prénom</th>
                    <th>Spécialisation</th>
                    <th>Note /20</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($etudiants)): ?>
                    <tr class="empty-row"><td colspan="6">Aucun étudiant enregistré pour le moment.</td></tr>
                <?php else: ?>
                    <?php foreach ($etudiants as $i => $e): ?>
                    <tr>
                        <td style="color:#ccc"><?= str_pad($i + 1, 2, '0', STR_PAD_LEFT) ?></td>
                        <td class="td-name"><?= htmlspecialchars($e['nom']) ?></td>
                        <td><?= htmlspecialchars($e['prenom']) ?></td>
                        <td><span class="pill"><?= htmlspecialchars($e['specialisation']) ?></span></td>
                        <td>
                            <?php
                                $n = $e['note_moyenne'];
                                $cls = $n >= 14 ? 'note-high' : ($n >= 10 ? 'note-mid' : 'note-low');
                            ?>
                            <span class="note-chip <?= $cls ?>"><?= number_format($n, 2) ?></span>
                        </td>
                        <td>
                            <a href="?delete=<?= $e['id'] ?>" class="btn-del"
                               onclick="return confirm('Supprimer cet étudiant ?')">Supprimer</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- FORM -->
    <div class="section-header">
        <div class="section-title">Ajouter un étudiant</div>
    </div>

    <div class="form-section">
        <form method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label>Nom</label>
                    <input type="text" name="nom" placeholder="Ex : DUPONT" value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Prénom</label>
                    <input type="text" name="prenom" placeholder="Ex : Marie" value="<?= htmlspecialchars($_POST['prenom'] ?? '') ?>">
                </div>
                <div class="form-group full">
                    <label>Spécialisation</label>
                    <input type="text" name="specialisation" placeholder="Ex : Marketing Digital" value="<?= htmlspecialchars($_POST['specialisation'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label>Note moyenne (0 – 20)</label>
                    <input type="number" name="note_moyenne" step="0.01" min="0" max="20" placeholder="Ex : 15.50" value="<?= htmlspecialchars($_POST['note_moyenne'] ?? '') ?>">
                </div>
            </div>
            <button type="submit" class="btn-submit">Ajouter l'étudiant</button>
        </form>
    </div>

</div>
</body>
</html>
<?php $db->close(); ?>
