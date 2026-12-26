<?php
declare(strict_types=1);
require __DIR__ . '/../config/database.php';

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

$menus = [];
$erreur = false;
try {
    $menus = db()->query(
        'SELECT m.titre, m.description, m.nb_personnes_min, m.prix_min,
                t.libelle AS theme, r.libelle AS regime
         FROM menu m
         JOIN theme t ON t.id = m.theme_id
         JOIN regime r ON r.id = m.regime_id
         WHERE m.actif = 1
         ORDER BY m.titre'
    )->fetchAll();
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $erreur = true;
    http_response_code(500);
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nos menus | Vite &amp; Gourmand</title>
  <style>
    body { margin: 0; background: #FEFAE0; color: #212529; font: 1rem/1.6 Roboto, Arial, sans-serif; }
    main { max-width: 46rem; margin: auto; padding: 1.5rem; }
    h1, h2 { color: #722F37; font-family: Outfit, Arial, sans-serif; line-height: 1.2; }
    h1 { border-bottom: 4px solid #D4A373; padding-bottom: .5rem; }
    article { padding: 1rem 0; border-bottom: 1px solid #D4A373; }
    .prix { font-weight: 700; }
  </style>
</head>
<body>
<main>
  <h1>Nos menus</h1>
  <?php if ($erreur): ?>
    <p role="alert">Les menus sont momentanément indisponibles.</p>
  <?php elseif (!$menus): ?>
    <p>Aucun menu n’est proposé pour le moment.</p>
  <?php endif; ?>
  <?php foreach ($menus as $m): ?>
    <article>
      <h2><?= e($m['titre']) ?></h2>
      <p><?= e($m['description']) ?></p>
      <p>Thème : <?= e($m['theme']) ?>. Régime : <?= e($m['regime']) ?>.</p>
      <p class="prix"><?= number_format((float) $m['prix_min'], 2, ',', ' ') ?> € pour <?= (int) $m['nb_personnes_min'] ?> personnes minimum</p>
    </article>
  <?php endforeach; ?>
</main>
</body>
</html>
