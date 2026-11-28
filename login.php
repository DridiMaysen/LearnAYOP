<?php
require __DIR__ . '/includes/bootstrap.php';
//verifie rsi l utilisateur est deja connecte w naamelou redirection selon role
if ($u = utilisateur_courant()) {
    rediriger($u['role'] === 'admin' ? 'administration.php' : 'courses.php');
}

$erreur = null;
//bech nconservi l adresse ili saisi si cnx echoue
$email  = '';
//ki yheb par exemple yodol ll lecon w houwa mouch connecte twalli l url login.php?redirect=lesson.php
$cibleDemandee = $_GET['redirect'] ?? $_POST['redirect'] ?? null;
//ken formulaire tbaath mtaa cnx
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    //verifier jeton ili maa requete
    csrf_verifier();
    //nrecuperi l email w normalisih
    $email    = normaliser_email((string) ($_POST['email'] ?? ''));
    //n effectue cnx
    $resultat = tenter_connexion($email, (string) ($_POST['mot_de_passe'] ?? ''));
    //ken cnx mrigla 
    if ($resultat['ok']) {
        //nhtou ili houwa user courant
        $u = utilisateur_courant(true);
        //naamelou redirection hasb role ken fama cible houwa deja hab yod5lelha 9bla may connecti
        $destination = ($u && $u['role'] === 'admin')
            ? 'administration.php'
            : redirection_sure($cibleDemandee, 'courses.php');

        rediriger($destination);
    }
    //n recuperi l erreur bech baad n affichiha fl formulaire
    $erreur = $resultat['erreur'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - LearnAYOP</title>
    <meta name="description" content="Connectez-vous à votre espace membre LearnAYOP pour accéder à vos cours et suivre votre progression.">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/auth.css">
</head>
<body>
<?php require __DIR__ . '/includes/navbar.php'; ?>
<main>
    <section class="auth-card">
        <p class="eyebrow">ESPACE MEMBRE</p>
        <h1>Connexion</h1>

        <?php if ($erreur): ?>
            <div class="auth-alert" role="alert"><?= e($erreur) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <?= csrf_champ() ?>
            <?php if (is_string($cibleDemandee) && $cibleDemandee !== ''): ?>
                <input type="hidden" name="redirect" value="<?= e($cibleDemandee) ?>">
            <?php endif; ?>

            <label for="email">Adresse email</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>"
                   autocomplete="username" maxlength="150" required autofocus>

            <label for="mot_de_passe">Mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe"
                   autocomplete="current-password" maxlength="72" required>

            <button type="submit" class="primary-button">Se connecter</button>
        </form>

        <p class="auth-alt">Pas encore de compte ? <a href="register.php">Créer un compte</a></p>
    </section>
</main>
<script src="js/menu.js" defer></script>
</body>
</html>