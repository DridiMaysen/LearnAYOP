<?php
require 'config.php';
require_admin();
//ya9ra deta elli jetou mel requete http w ye9semhom meta w cours
$data  = lire_json();
$meta  = $data['meta']  ?? null;
$cours = $data['cours'] ?? null;
//validation de données
if (!$meta || !$cours || empty($cours['modules']) || empty($cours['quizFinal'])) {
    json_out(['ok' => false, 'erreur' => 'Données du cours incomplètes'], 400);
}
foreach (['titreCarte','tag','niveau','matiere','matiereLabel','difficulte','cover','icone','description'] as $c) {
    if (empty($meta[$c])) json_out(['ok' => false, 'erreur' => "Champ manquant : $c"], 400);
}
//nettoyage w creation l titre el cours
function slug($t) {
    $t = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $t);//yna77i les caracteres accentués
    $t = strtolower(trim(preg_replace('/[^a-zA-Z0-9]+/', '-', $t), '-'));//ay caractere moch alphanumérique yroddou -
    return $t ?: 'cours';//idha titre mafih 7ata caractere valide nab3eth cours
}

try {
    $pdo->beginTransaction();

    //nfarkes 3la akber id 3andi fi table bech  ne5ou id elli ba3dou lel cours elli ba3dou
    $max = (int) $pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(id,2) AS UNSIGNED)),0) FROM cours")->fetchColumn();
    $id  = 'C' . str_pad($max + 1, 3, '0', STR_PAD_LEFT);//fabriquation de l'id suivant

    //  garantie une clé unique
    $base = slug($meta['titreCarte']);
    $cle  = $base; $n = 2;
    $st = $pdo->prepare('SELECT COUNT(*) FROM cours WHERE cle = ?');
    while (true) {
        $st->execute([$cle]);
        if (!$st->fetchColumn()) break;
        $cle = $base . '-' . $n++;
    }

    $pdo->prepare('INSERT INTO cours
        (id,cle,sigle,titre_carte,tag,niveau,matiere,matiere_label,difficulte,cover,icone,description,contenu)
        VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([
            $id, $cle, $meta['sigle'] ?? $meta['titreCarte'], $meta['titreCarte'],
            $meta['tag'], $meta['niveau'], $meta['matiere'], $meta['matiereLabel'],
            $meta['difficulte'], $meta['cover'], $meta['icone'], $meta['description'],
            json_encode($cours, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),//transformer php en json w les parametres pour les accents wyrod url blech des anti slash
        ]);

    $pdo->commit();//commit (enregistrement fi base)
    json_out(['ok' => true, 'id' => $id, 'cle' => $cle]);
    //gestion erreur
} catch (Exception $e) {
    $pdo->rollBack();
    json_out(['ok' => false, 'erreur' => 'Erreur base de données'], 500);
}