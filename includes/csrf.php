<?php
declare(strict_types=1);
//se proteger contre une attaque csrf ili hia ki t connecti mithel ala learayop bech te5ou id de session fl cookie mt3k 
//baad temchi thel un site malveillant ynajem site heka ylanci requete ll learayop serveur yaaref ili hia session mt3k
//wl naviagateur chyab3athlek donc el cookie ili fih idsession donc tod5ol ll learayop w tnajem taaml ili theb
//donc nestaaml un jeton secret aleatoire specifique ll session heki donc ay operation serveur ychouf jeton heka 
//ay site mayanjamch yaaref jeton 5ater maynajamch ya9ra l contenu mt3 les pages

//generer le jeton
function csrf_token(): string
{
    //ken mafamech deja un jeton nasna3 wehed
    if (empty($_SESSION['csrf'])) {
        //random_bytes tasna3 32 octets baad bin2hex t7awalhom l hexadecimal
        $_SESSION['csrf'] = bin2hex(random_bytes(32)); // 64 caractères imprévisibles
    }
    //retourner jeton
    return $_SESSION['csrf'];
}

/** À mettre dans CHAQUE <form method="post"> : champ caché contenant le jeton. */
//integrer jeton dans chaque formulaire champ deja hidden
function csrf_champ(): string
{
    //csrf recupere le token et le mettre dans la fonction e ili hia t echapi les caracteres speciaux mt3 html
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** À mettre dans le <head> : sert plus tard aux appels AJAX (fetch). */
//rendre le jeton accessible au JavaScript pour les requêtes AJAX
//par exemple Au lieu de recharger toute la page, JavaScript peut envoyer une requête avec fetch()
//n recuperi jetom ml chamo ili houwa hidden w nabaathou fl headers
//const jeton = document.querySelector('meta[name="csrf-token"]').content;
//fetch('ajouter_cours.php', {
  //  method: 'POST',
    //headers: {
      //  'X-CSRF-Token': jeton
    //},
    //body: new FormData()
//});
function csrf_meta(): string
{
    return '<meta name="csrf-token" content="' . e(csrf_token()) . '">';
}

/** Vérifie le jeton reçu. S'il est absent ou faux : erreur 403 et on s'arrête. */
function csrf_verifier(): void
{
    // Le jeton arrive soit d'un formulaire (_csrf), soit d'un fetch (en-tête X-CSRF-Token)
    //n recuperi jeton ml requete soit ml formulaire (champ hidden ili zedneh) soit ml headers par exemple ki nestamml fetch
    $envoye  = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    //jeton ili msajel aandi fl session deja 
    $attendu = $_SESSION['csrf'] ?? '';

    // hash_equals compare en temps constant (évite les attaques par mesure du temps)
    //ken jeton ili jeni ml requete mahouch chaine w ella session mte3i deja mafihech jeton w ela jeton attendu mahouch houwa envoye
    //ndeclenchi erreur 
    if (!is_string($envoye) || $attendu === '' || !hash_equals($attendu, $envoye)) {
        http_response_code(403);
        //arreter l execution immediatement
        exit('Requête refusée (jeton de sécurité invalide). Rechargez la page et réessayez.');
    }
}