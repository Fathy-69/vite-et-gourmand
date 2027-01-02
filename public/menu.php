<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../src/auth.php';

demarrerSession();
utilisateurConnecte();

// 1. Contrôler l'identifiant reçu dans l'adresse
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$menu = null;

// 2. Lire le menu avec une requête préparée
if ($id) {
    $stmt = db()->prepare(
        'SELECT m.*, t.libelle AS theme, r.libelle AS regime
         FROM menu m
         JOIN theme t ON t.id = m.theme_id
         JOIN regime r ON r.id = m.regime_id
         WHERE m.id = :id AND m.actif = 1'
    );
    $stmt->execute(['id' => $id]);
    $menu = $stmt->fetch() ?: null;
}

// 3. Lire les plats et leurs allergènes
$plats = [];
if ($menu) {
    $stmt = db()->prepare(
        "SELECT p.titre, p.categorie,
                GROUP_CONCAT(a.libelle ORDER BY a.libelle SEPARATOR ', ') AS allergenes
         FROM menu_plat mp
         JOIN plat p ON p.id = mp.plat_id
         LEFT JOIN plat_allergene pa ON pa.plat_id = p.id
         LEFT JOIN allergene a ON a.id = pa.allergene_id
         WHERE mp.menu_id = :id
         GROUP BY p.id, p.titre, p.categorie
         ORDER BY p.categorie, p.titre"
    );
    $stmt->execute(['id' => $id]);
    $plats = $stmt->fetchAll();
} else {
    http_response_code(404);
}
$titre = $menu['titre'] ?? 'Menu introuvable';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre) ?> | Vite &amp; Gourmand</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../templates/header.php'; ?>
<main>
  <p><a href="/">Retour à tous les menus</a></p>
  <h1><?= e($titre) ?></h1>
  <?php if ($menu): ?>
    <p><?= e($menu['description']) ?></p>

    <section class="conditions" aria-labelledby="titre-conditions">
      <h2 id="titre-conditions">Conditions à lire avant de commander</h2>
      <p><strong><?= e($menu['conditions']) ?></strong></p>
    </section>

    <p>Thème : <?= e($menu['theme']) ?>. Régime : <?= e($menu['regime']) ?>.</p>
    <p class="prix"><?= prix($menu['prix_min']) ?> pour <?= (int) $menu['nb_personnes_min'] ?> personnes minimum</p>
    <p>Commandes encore possibles : <?= (int) $menu['stock'] ?></p>

    <h2>Composition</h2>
    <?php foreach ($plats as $p): ?>
      <h3><?= e(mb_ucfirst_fr($p['categorie'])) ?> : <?= e($p['titre']) ?></h3>
      <p>Allergènes : <?= e($p['allergenes'] ?? 'aucun déclaré') ?></p>
    <?php endforeach; ?>
  <?php else: ?>
    <p>Ce menu n’existe pas ou n’est plus proposé.</p>
  <?php endif; ?>
</main>
</body>
</html>
