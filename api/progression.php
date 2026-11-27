<?php
declare(strict_types=1);
//typage stricte
require __DIR__ . '/config.php';

$u = utilisateur_courant();
//PHP regarde dans la session serveur ($_SESSION) si le visiteur est connecté :
//S'il est connecté : $u contient ses infos (ex. : ['id' => 7, 'nom' => 'Sami']).
//S'il n'est pas connecté (visiteur invité) : $u vaut null (rien).

// Sur courses.php, un visiteur non connecté (ou un admin en consultation) a simplement une progression vide
if (!$u || ($u['role'] ?? '') === 'admin') {//anonyme ou admin
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        json_out(['ok' => true, 'connecte' => (bool) $u, 'cours' => new stdClass()]);//connecte ama progression vide
    }
    if ($u) {
        // Admin : on simule un succès sans rien écrire en base de données
        json_out(['ok' => true, 'ignore' => true]);
    }
    json_out(['ok' => false, 'erreur' => 'Connexion requise'], 401);
}

$uid = (int) $u['id'];//recupere id et transforme en int 

// Helper : renvoie l'état complet de progression de l'utilisateur connecté
function etat_progression(PDO $pdo, int $uid): array
{
    $coursMap = [];

    // 1. Récupérer tous les éléments terminés
    $st = $pdo->prepare('SELECT cours_id, element_id FROM progression_elements WHERE utilisateur_id = ?');
    $st->execute([$uid]);
    foreach ($st->fetchAll() as $row) {
        $cid = $row['cours_id'];
        if (!isset($coursMap[$cid])) {
            $coursMap[$cid] = ['terminees' => [], 'position' => 0, 'videos' => new stdClass()];
        }
        $coursMap[$cid]['terminees'][] = $row['element_id'];
    }
    // Exemple de structure obtenue dans $coursMap :
// [
//     'C001' => [                                  
//         'terminees' => ['lecon-1', 'quiz-1'],   
//         'position'  => 0,                        
//         'videos'    => {}                        
//     ],
//     'C002' => [                                  
//         'terminees' => ['lecon-1'],              
//         'position'  => 0,                       
//         'videos'    => {}                        
//     ]
// ]

    // 2. Récupérer les positions et temps vidéos (derniere pg ouvertes)
    $st = $pdo->prepare('SELECT cours_id, position_actuelle, videos_json FROM progression_cours WHERE utilisateur_id = ?');
    $st->execute([$uid]);
    foreach ($st->fetchAll() as $row) {
        $cid = $row['cours_id'];
        if (!isset($coursMap[$cid])) {
            $coursMap[$cid] = ['terminees' => [], 'position' => 0, 'videos' => new stdClass()];
        }
        $coursMap[$cid]['position'] = (int) $row['position_actuelle'];
        $videos = $row['videos_json'] ? json_decode($row['videos_json'], true) : null;
        $coursMap[$cid]['videos'] = is_array($videos) && count($videos) > 0 ? $videos : new stdClass();
    }

    return empty($coursMap) ? [] : $coursMap;
}
//idha methode mta3 requete get :envoyer le bilan au navigateur
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $etat = etat_progression($pdo, $uid);
    json_out([
        'ok'       => true,
        'connecte' => true,
        'cours'    => empty($etat) ? new stdClass() : $etat,
    ]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Vérification token (code secret elli teb3athli fi url s7i7 walle)
    $envoye  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    $attendu = $_SESSION['csrf'] ?? '';
    if (!is_string($envoye) || $attendu === '' || !hash_equals($attendu, $envoye)) {
        json_out(['ok' => false, 'erreur' => 'Jeton de sécurité CSRF invalide'], 403);
    }

    $data    = lire_json();
    $action  = $data['action'] ?? '';
    $coursId = $data['cours']  ?? '';
// forme mta3 id el cours s7i7a walle
    if (!preg_match('/^C\d{3,}$/', $coursId)) {
        json_out(['ok' => false, 'erreur' => 'Identifiant de cours invalide'], 400);
    }
//terminer une leçon ou quizz//nthabet mel id mta3 element elli da5lou
    if ($action === 'terminer') {
        $elementId = trim((string) ($data['element'] ?? ''));
        if ($elementId === '' || strlen($elementId) > 100) {
            json_out(['ok' => false, 'erreur' => 'Identifiant élément invalide'], 400);
        }//insertion fi progression_elem
        $st = $pdo->prepare(
            'INSERT IGNORE INTO progression_elements (utilisateur_id, cours_id, element_id) VALUES (?, ?, ?)'
        );
        $st->execute([$uid, $coursId, $elementId]);
        json_out(['ok' => true]);
    }
//etudiant badel el page 
    if ($action === 'position') {
        $pos = max(0, (int) ($data['position'] ?? 0));//esta3malna el max bech nthabet elli howa mech negatif
        $st  = $pdo->prepare(
            'INSERT INTO progression_cours (utilisateur_id, cours_id, position_actuelle)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE position_actuelle = VALUES(position_actuelle)'//kenou mawjoud nbaddel juste el position mte3ou
        );
        $st->execute([$uid, $coursId, $pos]);
        json_out(['ok' => true]);
    }

    if ($action === 'video') {
        $videoId = trim((string) ($data['video'] ?? ''));
        $temps   = max(0, (float) ($data['temps'] ?? 0));
        if ($videoId === '' || strlen($videoId) > 80) {
            json_out(['ok' => false, 'erreur' => 'Identifiant vidéo invalide'], 400);
        }
//ne5ou liste mta3 les videos elli 3andi fi cours
        $st = $pdo->prepare('SELECT videos_json FROM progression_cours WHERE utilisateur_id = ? AND cours_id = ?');
        $st->execute([$uid, $coursId]);
        $existant = $st->fetchColumn();
        //met à jour ou ajoute la clé de cette vidéo avec le temps arrondi à 1 chiffre après la virgule (ex. 45.2 secondes).
        $videos   = $existant ? (json_decode($existant, true) ?: []) : [];
        $videos[$videoId] = round($temps, 1);
//n9ayed el progession jdida mta3 cours
        $st = $pdo->prepare(
            'INSERT INTO progression_cours (utilisateur_id, cours_id, videos_json)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE videos_json = VALUES(videos_json)'
        );
        $st->execute([$uid, $coursId, json_encode($videos)]);
        json_out(['ok' => true]);
    }
//requete post ama les formes moch kifma ena n7eb
    json_out(['ok' => false, 'erreur' => 'Action inconnue'], 400);
}
//lahi get w lahi post 
json_out(['ok' => false, 'erreur' => 'Méthode non autorisée'], 405);