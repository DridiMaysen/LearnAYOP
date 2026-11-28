<?php
//typage stricte
declare(strict_types=1);


const MAX_ECHECS_EMAIL = 5;      // nb d'échecs autorisés par email
const MAX_ECHECS_IP    = 20;     // nb par adresse IP
const FENETRE_ECHECS   = 900;    // 9adech to93od mtblouki 15min

//hash de mot de passe artificiel bech ken l email mahouch mawjoud fl base mn aslou yo93od nafs lwa9t
const HASH_FACTICE = '$2y$10$heOFnCfkX2rnYGFIgRL30e3sDTi6UKbzwJKu55BtEeqOLAmyMncNS';

/* ---------- BLOC A : l'utilisateur connecté ---------- */

/** Renvoie l'utilisateur connecté (tableau) ou null */
//n3adiwlha parametre recharger bech ki nheb n forci rechargement mt3 usercourant par exemple ken badaltlou role mte3ou w houwa connecte
//n forcih yemchi ll base w yudati l cache w hakeka fil redirection baad mn8lotech
function utilisateur_courant(bool $recharger = false): ?array
{
    static $cache = false;               // static évite de refaire la requête à chaque appel
    if ($cache !== false && !$recharger) {//ken aandi user fl cache w manich bech nchargi user jdid
        return $cache;// nrecuperi l user edheka
    }
    //baad mnaaml cnx mrigla l id mt3 user yetsajel fl session
    //houni 93da nrecuperi fih kenou mawjoud sinon null mafam had m connecti
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return $cache = null;
    }
    //n recuperi l user ml base nstammlou prepare w execute bech n evitix injection sql
    $st = db()->prepare('SELECT id, nom, email, role FROM utilisateurs WHERE id = ?');
    $st->execute([(int) $id]);
    //nrecupri ligne mt3 user sinon null
    $u = $st->fetch() ?: null;
    //dans le cas que l user connecte et entre temps fassa5neh ml base donc nsuprimh ml session
    if (!$u) {                           // le compte a été supprimé entre-temps
        unset($_SESSION['user_id']);
    }
    //memoriser resulatat dans le cache et la retourner
    return $cache = $u;
}

/** Ouvre la session de l'utilisateur après un mot de passe correct. */
function connecter_utilisateur(int $id): void
{
    session_regenerate_id(true);          // NOUVEL identifiant : anti "session fixation" w tsupprimi l ancien id cote serveur
    $_SESSION['user_id'] = $id;
    $_SESSION['derniere_activite'] = time();
    unset($_SESSION['csrf']);             // nouveau jeton CSRF après changement de privilèges
    utilisateur_courant(true);            // actualise immédiatement le cache
}

function deconnecter_utilisateur(): void
{
    //vider session en memoire
    $_SESSION = [];
    //nverifi si php yestaaml fil cookie bech yjeri les sessions
    if (ini_get('session.use_cookies')) {
        //nrecuperi les parametres de cookie
        $p = session_get_cookie_params();

        setcookie(session_name(), '', [
            'expires'  => time() - 3600,//expires date nbadelha b date fl passe bech nvaigateur ysuprimiha mn aandou
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    //supprime les donnes session cote serveur
    session_destroy();
}

/* ---------- BLOC B : contrôle d'accès (gardes) ---------- */

/** À mettre en haut d'une page réservée aux connectés. */
function exiger_connexion(): array
{
    $u = utilisateur_courant();//nrecuperi user courant
    //ken mafama hata user connecte
    if (!$u) {
        //on recupere les parametres transmis dans l url baad ?
        $qs   = $_SERVER['QUERY_STRING'] ?? '';
        //donne le chemin du script php actuel z nconcatini les parametres
        $page = basename($_SERVER['SCRIPT_NAME']) . ($qs !== '' ? '?' . $qs : '');
        //baad mayaaml el connexion bel shih nhezou toul ll page ili ken fiha
        rediriger('login.php?redirect=' . urlencode($page));   // on reviendra ici après la connexion
    }
    //on retourne les donnees mt3 user connecte
    return $u;
}

/** À mettre en haut d'une page réservée aux administrateurs. */
function exiger_admin(): array
{
    $u = exiger_connexion();//lezmou ykoun connecte deja
    if ($u['role'] !== 'admin') {//nverifi role mte3ou kenou mouch admin n9olou acces refuse
        http_response_code(403);
        exit('Accès refusé : espace réservé aux administrateurs.');
    }
    return $u;
}

/*  protection contre la force brute*/
//verifier si une adresse email ou ip a trop d echecs
function trop_d_echecs(string $email, string $ip): bool
{
    //calcule la date et l'heure correspondant à 15 minutes avant le moment actuel
    $depuis = gmdate('Y-m-d H:i:s', time() - FENETRE_ECHECS);

    //on supprime les échecs plus vieux que la fenêtre
    db()->prepare('DELETE FROM tentatives_connexion WHERE tente_le < ?')->execute([$depuis]);
    //nrecuperi nombre de tentatives mn base bl email w ili 3ndhom tentative akber mn depuis
    $st = db()->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE email = ? AND tente_le >= ?');
    $st->execute([$email, $depuis]);
    //ken fet max ili definitou yrajaali true
    if ((int) $st->fetchColumn() >= MAX_ECHECS_EMAIL) {
        return true;
    }
    //n recuperi tentative bl ip
    $st = db()->prepare('SELECT COUNT(*) FROM tentatives_connexion WHERE ip = ? AND tente_le >= ?');
    $st->execute([$ip, $depuis]);
    return (int) $st->fetchColumn() >= MAX_ECHECS_IP;
}
//enregistrer les echecs kol ma nverifi w yatla3 email w ela password 8alet
function enregistrer_echec(string $email, string $ip): void
{
    db()->prepare('INSERT INTO tentatives_connexion (email, ip, tente_le) VALUES (?, ?, ?)')
        ->execute([$email, $ip, gmdate('Y-m-d H:i:s')]);
}
//effacer les echecs par email ki cnx tkoun reussite
function effacer_echecs(string $email): void
{
    db()->prepare('DELETE FROM tentatives_connexion WHERE email = ?')->execute([$email]);
}

/* la connexion */
//te5ou email w password w traja3li tableau ok fih true or false w erreurs null w ella liste des erreurs 

/** @return array{ok:bool, erreur:?string} */
function tenter_connexion(string $email, string $mdp): array
{
    //normalisi l email
    $email = normaliser_email($email);
    //nrecuperi l adresse ip bech nlimit tentatives de connexion
    $ip    = adresse_ip();
    //ken deja aandou barcha tentatives 
    if (trop_d_echecs($email, $ip)) {
        return ['ok' => false, 'erreur' => 'Trop de tentatives. Réessayez dans quelques minutes.'];
    }
    //je cherche l utilisateur par son email et je recupere son mot de passe et son id 
    //je le recherche par email car il est enregistre en hash deja
    $st = db()->prepare('SELECT id, mot_de_passe FROM utilisateurs WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    // password_verify est appelé dans TOUS les cas, même si l'email n'existe pas
    //C'est une fonction PHP qui vérifie si un mot de passe correspond à un hash enregistré
    //ken email n existe pas fil base deja bech yestaaaml el hash el fake w yjarreb bih bech yo93od nafs temps d execution 
    // et verife aussi que l user exister
    $ok = password_verify($mdp, $u['mot_de_passe'] ?? HASH_FACTICE) && $u;

    if (!$ok) {
        //ken cnx failed nsajel fel echecs
        enregistrer_echec($email, $ip);
        // Même message que l'email existe ou non : on ne révèle pas qui est inscrit
        return ['ok' => false, 'erreur' => 'Email ou mot de passe incorrect.'];
    }

    // Si PHP a changé son algorithme par défaut, on re-hashe le mot de passe au passage
    //verifier que password yest7a9  rehash jdid
    //ken eyy update table users bl mot de passe jdid ili 3matlou hash wehed e5er
    if (password_needs_rehash($u['mot_de_passe'], PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE utilisateurs SET mot_de_passe = ? WHERE id = ?')
            ->execute([password_hash($mdp, PASSWORD_DEFAULT), $u['id']]);
    }
    //ken cnx mrigla nfass5 les echecs mt3 user heka
    effacer_echecs($email);
    //naamelou session w ngeneri id de session w kol chay
    connecter_utilisateur((int) $u['id']);
    return ['ok' => true, 'erreur' => null];
}

/*inscription  */


/** @return array{ok:bool, erreurs:array<string,string>} */
function inscrire_utilisateur(string $nom, string $email, string $mdp, string $confirmation): array
{
    //tableau pour les erreurs
    $erreurs = [];
    //enlever les espaces 9bal mnsajlou les noms
    $nom   = trim(preg_replace('/\s+/u', ' ', $nom));
    $email = normaliser_email($email);
    //masta3malnech strln 5ater tehsseb en octet
    $longueurNom = preg_match_all('/./u', $nom);      // compte les caractères (accents inclus)
    //contrainte al saisie mt3 nom kenou a9al mn 2 w akber mn 100 n generi erreur
    if ($longueurNom < 2 || $longueurNom > 100) {
        $erreurs['nom'] = 'Le nom doit contenir entre 2 et 100 caractères.';
    }
    //contrainte ala email ken taille mte3ou akther mn 150 octets et ne respecte pas format mt3 l email generer une erreur
    if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = 'Adresse email invalide.';
    }
    // bcrypt ignore ce qui dépasse 72 octets : on refuse plutôt que de tronquer en silence
    //contrainte al mot de passe kenou a9al mn 8 w le akther mn 72 generer une erreur
    if (strlen($mdp) < 8 || strlen($mdp) > 72) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit faire entre 8 et 72 caractères.';
        //lezem au moins fih lettre w chiffre
    } elseif (!preg_match('/[A-Za-z]/', $mdp) || !preg_match('/\d/', $mdp)) {
        $erreurs['mot_de_passe'] = 'Le mot de passe doit contenir au moins une lettre et un chiffre.';
    }
    //ken les deux mot de passe mahomch kif kif y generi erreur
    if ($mdp !== $confirmation) {
        $erreurs['confirmation'] = 'Les deux mots de passe ne correspondent pas.';
    }
    //ken aandi des erreurs
    if ($erreurs) {
        return ['ok' => false, 'erreurs' => $erreurs];
    }
    //inserer nouveau user
    try {
        // Le rôle est écrit EN DUR ici : on ne le lit jamais depuis le formulaire par defaut etudiant
        //les admins nasna3hom mn ligne de commande
        //password hashe
        db()->prepare("INSERT INTO utilisateurs (nom, email, mot_de_passe, role) VALUES (?, ?, ?, 'etudiant')")
            ->execute([$nom, $email, password_hash($mdp, PASSWORD_DEFAULT)]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {           // contrainte UNIQUE violée : email déjà pris
            return ['ok' => false, 'erreurs' => ['email' => 'Cette adresse email est déjà utilisée.']];
        }
        throw $e;                                  // autre erreur : on ne la masque pas
    }
    //connecter l user e5er wehed inseritou
    connecter_utilisateur((int) db()->lastInsertId());
    return ['ok' => true, 'erreurs' => []];
}