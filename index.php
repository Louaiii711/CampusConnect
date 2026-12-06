<?php
require_once __DIR__ . '/config.php';
startSession();
header('Cache-Control: no-store');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validToken($_POST['csrf'] ?? null)) {
        $error = 'Session expirée. Actualisez la page.';
    } elseif (($_POST['action'] ?? '') === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: /');
        exit;
    } elseif (!in_array('sqlite', PDO::getAvailableDrivers(), true)) {
        $error = 'PHP ne dispose pas de PDO SQLite. Consultez le README ou utilisez GitHub Codespaces.';
    } else {
        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';
        $account = is_string($email) ? query('SELECT * FROM utilisateurs WHERE email = ?', [trim($email)])->fetch() : false;
        if ($account && is_string($password) && password_verify($password, $account['mot_de_passe'])) {
            session_regenerate_id(true);
            $_SESSION = ['user_id'=>$account['id'], 'csrf'=>bin2hex(random_bytes(32))];
            header('Location: /');
            exit;
        }
        $error = 'Adresse email ou mot de passe incorrect.';
    }
}
$user = currentUser();
$role = $user['role'] ?? '';
$staff = in_array($role, ['admin','gestionnaire'], true);
$admin = $staff;
$names = ['admin'=>'Administration EPSI', 'gestionnaire'=>'Espace gestionnaire', 'etudiant'=>'Espace étudiant'];
$page = $_GET['page'] ?? ($staff ? 'dashboard' : 'offres');
$allowed = $staff ? ['dashboard','entreprises','offres'] : ['offres'];
if ($admin) $allowed[] = 'utilisateurs';
if (!in_array($page, $allowed, true)) $page = $allowed[0];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= h($_SESSION['csrf']) ?>">
    <title>CampusConnect — EPSI Lille</title>
    <link rel="stylesheet" href="/style.css">
</head>
<body>
<header>
    <div><h1>CampusConnect <small>EPSI Lille</small></h1><p>Entreprises partenaires et opportunités professionnelles</p></div>
    <?php if ($user): ?>
        <form method="post"><input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>"><input type="hidden" name="action" value="logout"><button>Déconnexion</button></form>
    <?php endif; ?>
</header>
<?php if (!$user): ?>
    <main class="login card">
        <p class="eyebrow">ESPACE ÉCOLE</p>
        <h2>Connexion</h2>
        <p class="muted">Connectez-vous avec le compte fourni par votre école.</p>
        <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
            <label>Adresse email<input type="email" name="email" required autocomplete="username"></label>
            <label>Mot de passe<input type="password" name="password" required autocomplete="current-password"></label>
            <button class="wide">Se connecter</button>
        </form>
        <p class="muted small">Les comptes sont fournis par l’administration. Aucune inscription publique.</p>
    </main>
<?php else: ?>
    <div class="layout" id="app" data-role="<?= h($role) ?>" data-page="<?= h($page) ?>">
        <aside>
            <p class="eyebrow"><?= h($names[$role]) ?></p>
            <strong><?= h($user['nom']) ?></strong>
            <nav>
                <?php foreach (['dashboard'=>'Tableau de bord','entreprises'=>'Entreprises','offres'=>'Offres','utilisateurs'=>'Comptes utilisateurs'] as $key=>$label): ?>
                    <?php if (in_array($key,$allowed,true)): ?><a class="<?= $page===$key?'active':'' ?>" href="/?page=<?= $key ?>"><?= h($label) ?></a><?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <p class="small muted">CampusConnect · B1</p>
        </aside>
        <main class="workspace">
            <p class="eyebrow"><?= h($names[$role]) ?></p>
            <?php if ($error): ?><p class="error"><?= h($error) ?></p><?php endif; ?>
            <div id="notice" role="status" aria-live="polite"></div>
            <?php if ($page==='dashboard'): ?>
                <h2>Tableau de bord</h2><p class="muted">Vue d’ensemble des partenaires et des offres.</p>
                <div id="results" class="stats">Chargement…</div>
                <div class="card quick"><h3>Accès rapides</h3><a class="button" href="/?page=entreprises">Gérer les entreprises</a> <a class="button" href="/?page=offres">Gérer les offres</a></div>
            <?php elseif ($page==='entreprises'): ?>
                <div class="toolbar"><h2>Entreprises partenaires</h2><button id="add">+ Ajouter une entreprise</button></div>
                <form id="editor" class="card editor" hidden>
                    <h3 id="form-title">Ajouter une entreprise</h3>
                    <label>Nom *<input name="nom" required maxlength="150"></label>
                    <label>Secteur<input name="secteur" maxlength="150"></label>
                    <label>Ville<input name="ville" maxlength="150"></label>
                    <label>Site web<input type="url" name="site_web" placeholder="https://…" maxlength="500"></label>
                    <div class="actions"><button>Enregistrer</button><button type="button" class="secondary" id="cancel">Annuler</button></div>
                </form>
                <label class="filter">Recherche<input id="search" placeholder="Nom, secteur, ville…"></label>
                <div id="results" class="cards">Chargement…</div>
            <?php elseif ($page==='offres'): ?>
                <div class="toolbar"><h2><?= $staff?'Gestion des offres':'Offres disponibles' ?></h2><?php if ($staff): ?><button id="add">+ Publier une offre</button><?php endif; ?></div>
                <p class="muted"><?= $staff?'Publiez et mettez à jour les opportunités.':'Trouvez votre prochain stage ou votre alternance.' ?></p>
                <?php if ($staff): ?>
                    <form id="editor" class="card editor" hidden>
                        <h3 id="form-title">Ajouter une offre</h3>
                        <label>Titre *<input name="titre" required maxlength="150"></label>
                        <label>Entreprise *<select name="entreprise_id" required></select></label>
                        <label>Type *<select name="type"><option value="stage">Stage</option><option value="alternance">Alternance</option></select></label>
                        <label>Statut *<select name="statut"><option value="ouverte">Ouverte</option><option value="clôturée">Clôturée</option></select></label>
                        <label>Description<textarea name="description" rows="4" maxlength="5000"></textarea></label>
                        <div class="actions"><button>Enregistrer</button><button type="button" class="secondary" id="cancel">Annuler</button></div>
                    </form>
                <?php endif; ?>
                <div class="card filters"><label>Recherche<input id="search" placeholder="Titre, entreprise, ville…"></label><label>Type<select id="type"><option value="">Tous</option><option value="stage">Stage</option><option value="alternance">Alternance</option></select></label><?php if ($staff): ?><label>Statut<select id="status"><option value="">Tous</option><option value="ouverte">Ouverte</option><option value="clôturée">Clôturée</option></select></label><?php endif; ?></div>
                <div id="results" class="cards">Chargement…</div>
            <?php else: ?>
                <h2>Comptes de démonstration</h2><p class="muted">Trois comptes prédéfinis. Consultation uniquement.</p><div id="results" class="cards">Chargement…</div>
            <?php endif; ?>
        </main>
    </div>
    <script src="app.js?v=2"></script>
<?php endif; ?>
</body>
</html>
