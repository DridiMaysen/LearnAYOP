<?php
require 'config.php';
require_admin();

$data  = lire_json();
$id    = $data['id']    ?? '';
$meta  = $data['meta']  ?? null;
$cours = $data['cours'] ?? null;

if (!preg_match('/^C\d{3,}$/', $id)) {//id mal formé
    json_out(['ok' => false, 'erreur' => 'Identifiant invalide'], 400);
}
if (!$meta || !$cours || empty($cours['modules']) || empty($cours['quizFinal'])) {//donnees incomplete
    json_out(['ok' => false, 'erreur' => 'Données du cours incomplètes'], 400);
}
foreach (['titreCarte','tag','niveau','matiere','matiereLabel','difficulte','cover','icone','description'] as $c) {
    if (empty($meta[$c])) {//bech nparcourehom el kol w ken famma champ fera8 n5arrej erreur
        json_out(['ok' => false, 'erreur' => "Champ manquant : $c"], 400);
    }
}
//manbadlouch id,cle,visible clé mawjouda fi url w id clé etrangere fi des tales o5rin 
$st = $pdo->prepare('UPDATE cours SET
    sigle = ?, titre_carte = ?, tag = ?, niveau = ?, matiere = ?,
    matiere_label = ?, difficulte = ?, cover = ?, icone = ?, description = ?, contenu = ?
    WHERE id = ?');

$st->execute([
    $meta['sigle'] ?? $meta['titreCarte'],
    $meta['titreCarte'],
    $meta['tag'],
    $meta['niveau'],
    $meta['matiere'],
    $meta['matiereLabel'],
    $meta['difficulte'],
    $meta['cover'],
    $meta['icone'],
    $meta['description'],
    json_encode($cours, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    $id
]);

json_out(['ok' => true, 'id' => $id]);//ok code 200