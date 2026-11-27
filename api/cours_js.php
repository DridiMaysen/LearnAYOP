<?php
require 'config.php';
header('Content-Type: application/javascript; charset=utf-8');

$catalogue      = [];
$catalogueAdmin = [];
$donnees        = new stdClass();//(un objet vide en PHP) garantit que json_encode() produira un objet JSON {}

foreach ($pdo->query('SELECT * FROM cours ORDER BY id') as $r) {//tous les cours triés par id
    $visible = (int) ($r['visible'] ?? 1);
    //Mapping SQL (snake_case) → JavaScript (camelCase

    $item = [
        'id'           => $r['id'],
        'cle'          => $r['cle'],
        'sigle'        => $r['sigle'],
        'titreCarte'   => $r['titre_carte'],
        'tag'          => $r['tag'],
        'niveau'       => $r['niveau'],
        'matiere'      => $r['matiere'],
        'matiereLabel' => $r['matiere_label'],
        'difficulte'   => $r['difficulte'],
        'cover'        => $r['cover'],
        'icone'        => $r['icone'],
        'emoji'        => $r['icone'],
        'description'  => $r['description'],
        'visible'      => $visible,
    ];

    $catalogueAdmin[] = $item;//chaque cours rahou affiché fi catalogue admin
    if ($visible === 1) {//naffichi lel les etudiants quen les cours visible=1
        $catalogue[] = $item;
    }

    $donnees->{$r['cle']} = json_decode($r['contenu']);//ta9ra el cours mel sql bech tab3thou lel client
}//decode texte en objet php

$opt = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
echo 'window.CATALOGUE = ' . json_encode($catalogue, $opt) . ";\n";//affichage mta3 catalog public
echo 'window.CATALOGUE_ADMIN = ' . json_encode($catalogueAdmin, $opt) . ";\n";// catalog admin
echo 'const donneesCours = ' . json_encode($donnees, $opt) . ";\n";// affichage lecon et quizz