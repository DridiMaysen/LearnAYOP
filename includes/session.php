<?php
declare(strict_types=1);
//démarrer et gérer une session utilisateur de manière sécurisée ki tconnecti mithel bl email w password w baad to93od tnavigui bin les pages kifeh yaaref kol marra ili houwa enti connecte
//donc l objectif n conservi les donnees mt3 user kol mehou ynavigui bin les pages
//navigateur bech y5ali 3ndou id de session fi cookie ema les donnees mt3 session aand serveur

function demarrer_session(): void
{
    //verifier que deja aandi session no5roj toul
    if (session_status() !== PHP_SESSION_NONE) {
        return;
    }

    //nverifi ken site ye5dem bl https
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

    ini_set('session.use_strict_mode', '1');   // refuse les identifiants inventés kl pirate y imposi aalia identifiant 8alet
    ini_set('session.use_only_cookies', '1');  // jamais d'identifiant dans l'URL id mt3 session dima fl cookie
    ini_set('session.cookie_httponly', '1');   // illisible par JavaScript ki yaaml document.cookie w ya9rah maynajamch sinon ynajm yrecuperi id session ml cookie
    //nom cookie de session
    session_name('LEARNAYOPSESS');
    //configurer les parametres du cookie
    session_set_cookie_params([
        'lifetime' => 0,        // le cookie disparaît à la fermeture du navigateur mahouech permanent
        'path'     => '/',//cookie disponible sur toutes les pages du site
        'secure'   => $https,//cookie ytbaath ken ala https
        'httponly' => true,//bech javascript maya9rach contenu mt3 cookie
        'samesite' => 'Lax',//limite l'envoi du cookie dans les contextes intersites
        //ye7mina ml csrf Cross-Site Request Forgery:exemple ki tconnecti ala leanayop w baad tod5ol ll site malveillant ala nafs navigateur el site heka y7awel yemchi ll learnayop donc ynajem ye5ou el cookie heka
    ]);
    session_start();
    //tawa PHP cherche le cookie contenant l'identifiant de session.
    //Si un identifiant valide est trouvé, PHP récupère les données correspondantes côté serveur.
    //Sinon, PHP crée une nouvelle session et un nouvel identifiant.
    //Les informations de session deviennent accessibles avec $_SESSION

    // Expiration après inactivité
    //n recuperi durre max d inactivite ml fichier config.php (7achti ken bl section session_inactivite)
    $limite = (int) config('session_inactivite');
    //ken aandi dernier_activite msajla nehseb lwa9t 9adeh 93ad ala e5er activite w n9arnou bl valeur limmite ili definitha
    if (isset($_SESSION['derniere_activite']) && (time() - $_SESSION['derniere_activite']) > $limite) {
        $_SESSION = [];                  // on vide la session
        session_regenerate_id(true);     // et on change d'identifiant
    }
    $_SESSION['derniere_activite'] = time();//n actualise derniere activite
}