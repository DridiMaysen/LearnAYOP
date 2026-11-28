<?php
require __DIR__ . '/includes/bootstrap.php';

// On ne se déconnecte qu'avec un POST + jeton CSRF (le bouton de la navbar).
// Si quelqu'un ouvre simplement logout.php dans son navigateur : rien ne se passe.
//ken yod5ol toul ll page logout mithel fil url fonc l methode get donc naamelou redirection toul ll index.php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php');
}
//sinon n verifi jeton ili fi requete
//n3ayet ll methode deconnecter
//w nraj3ou ll page login
csrf_verifier();
deconnecter_utilisateur();
rediriger('login.php');