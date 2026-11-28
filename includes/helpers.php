<?php
declare(strict_types=1);

/**
 * Échappe une valeur avant de l'afficher dans du HTML (protection XSS).
 * RÈGLE : tout ce qui vient d'un utilisateur ou de la base passe par e().
 */
//Cross-Site Scripting (XSS): INJECTION DE CODE JAVASCRIPT PAR LE PIRATE SUR LE NAVIGATEUR DE VICTIME   
//MAANETHA KEN mithel user da5el esmou fi navigateur bl post w baad y3ayet $nom w deja pirate kteb <script>alert('Pirate !')</script> donc bech navigateur ynajem y interpreti script w uexecuti 
//null 5ater une donnée provenant de la base de données peut parfois être vide ou inexistante
function e(?string $valeur): string
{
    //htmlspecialchars tbadel les caracters mt3 html en code bech navigateur may interpritihch comme code html
    //maanetha ken aandi fl code echo e($nom) w pirate ktebli fi champs mt3 nom $nom = "<script>alert('Pirate')</script>" navigateur bech ya9rah texte mahouch bech yexecutih &lt;script&gt;alert(&#039;Pirate&#039;)&lt;/script&gt
   //
    return htmlspecialchars((string) $valeur, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Un email est comparé en minuscules et sans espaces autour. */
function normaliser_email(string $email): string
{
    //trim supprime les espaces situés au début et à la fin d'une chaîne
    //strlower trodhom minuscule
    return strtolower(trim($email));
}

//On n'utilise PAS X-Forwarded-For : client ynajem ybadelha ili hia l entete http 
//on recupere l adresse ip du visiteur
function adresse_ip(): string
{
    //$_SERVER var superglobale php contient des infos sur l user sinon rajaali 0.0.0.0
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/** Redirige vers une page et arrête le script (sinon le code après continuerait à s'exécuter). */
//naatiwha esm page ili bech n7elha w never 5ater fonction ne retourne jamais normalement le contrôle au code appelant
function rediriger(string $page): never
{
    //header tab3th entet ll navigateur
    header('Location: ' . $page);
    exit;
}

/**
 * Valide la page où revenir après la connexion (protection "open redirect").
 * On n'accepte qu'une page .php locale, jamais une adresse externe comme https://evil.com
 */
//ken ena chnaaml redirection site mte3i yaab3eth https://learnayop.com/login.php?next=https://evil.com 
//yemchi l pirate ll next heki w yhot l page mte3ou houa donc tsir redirection todhor mrigla mn aandi ena ema hia pirate 3mlha
//defaut ken fama redirection dangereuse yhezni ll page safe ena definitha
//cible lien mt3i
function redirection_sure(?string $cible, string $defaut = 'dashboard.php'): string
{
    //definina expression regulier ll lien mte3i :Le motif autorise des pages PHP locales avec éventuellement des paramètres dans l'URL
    //ken destination mrigla nraja3ha 
    if (is_string($cible) && preg_match('/^[a-z0-9\-]+\.php(\?[A-Za-z0-9=&_%\-]*)?$/', $cible)) {
        return $cible;
    }
    //sinon nhezou page par defaut securisee
    return $defaut;
}
//par exemple houwa bech yhell profile.php w hia test7a9 cn donc url mte3i chywalli haka login.php?next=profile.php
//baad 3ml cnx w cbn nrecuperi ili baad next w naadih ala redirection(profil.php)ken mrigl taw nemchi sinon yhezmi ll dashboard.php