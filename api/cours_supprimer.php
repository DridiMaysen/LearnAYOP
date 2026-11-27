<?php
require 'config.php';
require_admin();

$d  = lire_json();
$id = $d['id'] ?? '';//id ou chaine vide
if (!preg_match('/^C\d{3,}$/', $id)) {//forme mta3 identifiant invalide
    json_out(['ok' => false, 'erreur' => 'Identifiant invalide'], 400);
}

$visible = isset($d['visible']) ? (int) (bool) $d['visible'] : 0;// meme si b3atth 5 wala oui twelli true

$st = $pdo->prepare('UPDATE cours SET visible = ? WHERE id = ?');
$st->execute([$visible, $id]);

json_out([
    'ok'      => $st->rowCount() > 0,//nbr de ligne modifié
    'visible' => $visible,
    'erreur'  => $st->rowCount() ? null : 'Cours introuvable ou état inchangé'
]);