<?php
//typage stricte "5" pas comme 5
declare(strict_types=1);
//parametre peut etre une chaine de caracter ou null 5ater najem n3aytelha config() fer8a et je recupere toute la configuration w najem n3adi config(db) nrecuperi parametre de base kahaw
function config(?string $cle = null)
{
    // static bech mayo93odch y3ayet ll fichier config.php 9adeh mn marra hawka toul ml memoire y recuperi donnees
    static $cfg = null;
    //ken configuration mahich deja chargee w esta3melna === pour une comparaison stricte
    if ($cfg === null) {
        //on charge fichier de configuration require inclut un autre fichier et execute son contenu DIR contient chemin de dossier ou se trouve fichier actuel
        $cfg = require __DIR__ . '/config.php';
    }
    //si on n a pas de cle on retourne toute la configuration sinon on retourne juste la la partie de configuration qui correspond a cette cle
    return $cle === null ? $cfg : ($cfg[$cle] ?? null);
}
// elle retourne pdo PHP Data Objects ili hia interface najmou n communikiw biha maa sql
function db(): PDO
{
    //static pour eviter de creer un nouveau pdo a chaque appel 
    static $pdo = null;
    //ken deja aandi cnx mn8ir le n3awd
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    //on recupere juste la partie base de donne
    $c   = config('db');
    //on construit notre chaine de cnx dsn Data Source Name
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $c['host'],
        $c['port'] ?? 3306,
        $c['name'],
        $c['charset']
    );

    try {
        //on cree un nouveau objet pdo na3tiwh fil constructeur mte3ou chaine de connexion ili t5oss cnx mt3 lbase w m3ah username w password mt3 base 
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            //ERRMODE_EXCEPTION signifie que lorsqu'une erreur survient, PDO déclenche une exception
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            //Elle définit la manière dont les résultats SQL seront récupérés
            //FETCH_ASSOC signifie que les résultats seront retournés sous forme de tableaux associatifs.
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            //PDO demande à MySQL de préparer réellement les requêtes, au lieu de simuler leur préparation côté PHP prévenir les injections SQL
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('[LearnAYOP] Connexion BDD impossible : ' . $e->getMessage());
        http_response_code(500);
        //Si debug vaut true, on affiche le message détaillé de l'erreur Si debug vaut false, on affiche un message
        exit(config('debug') ? 'Erreur BDD : ' . $e->getMessage() : 'Service momentanément indisponible.');
    }
    //on retourne le pdo pour l utiliser
    return $pdo;
}