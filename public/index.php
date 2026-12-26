<?php
declare(strict_types=1);
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../config/helpers.php';

$menus = db()->query(
    'SELECT id, titre, description, nb_personnes_min, prix_min
     FROM menu WHERE actif = 1 ORDER BY titre'
)->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nos menus | Vite &amp; Gourmand</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<main>
  <h1>Nos menus</h1>
  <?php if (!$menus): ?>
    <p>Aucun menu n’est proposé pour le moment.</p>
  <?php endif; ?>
  <?php foreach ($menus as $m): ?>
    <article>
      <h2><?= e($m['titre']) ?></h2>
      <p><?= e($m['description']) ?></p>
      <p class="prix"><?= prix($m['prix_min']) ?> pour <?= (int) $m['nb_personnes_min'] ?> personnes minimum</p>
      <p><a href="/menu.php?id=<?= (int) $m['id'] ?>">Voir le détail : <?= e($m['titre']) ?></a></p>
    </article>
  <?php endforeach; ?>
</main>
</body>
</html>
