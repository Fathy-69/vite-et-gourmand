<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../src/auth.php';

demarrerSession();
utilisateurConnecte();

$themes = db()
    ->query('SELECT id, libelle FROM theme ORDER BY libelle ASC')
    ->fetchAll();

$regimes = db()
    ->query('SELECT id, libelle FROM regime ORDER BY libelle ASC')
    ->fetchAll();

$menus = db()
    ->query(
        'SELECT m.id, m.titre, m.description, m.nb_personnes_min, m.prix_min,
                t.libelle AS theme, r.libelle AS regime
         FROM menu m
         JOIN theme t ON t.id = m.theme_id
         JOIN regime r ON r.id = m.regime_id
         WHERE m.actif = 1
         ORDER BY m.prix_min, m.titre'
    )
    ->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Nos menus | Vite &amp; Gourmand</title>
  <link rel="stylesheet" href="/style.css">
  <script src="/assets/js/menus.js" defer></script>
</head>
<body>
<?php require_once __DIR__ . '/../templates/header.php'; ?>
<main>
  <h1>Nos menus</h1>

  <form id="filtres-menus" class="filtres-menus" method="get" action="/api/menus.php">
    <div class="champ">
      <label for="prix_min">Prix minimum (€)</label>
      <input id="prix_min" name="prix_min" type="number" min="0" step="1">
    </div>

    <div class="champ">
      <label for="prix_max">Prix maximum (€)</label>
      <input id="prix_max" name="prix_max" type="number" min="0" step="1">
    </div>

    <div class="champ">
      <label for="theme_id">Thème</label>
      <select id="theme_id" name="theme_id">
        <option value="">Tous les thèmes</option>
        <?php foreach ($themes as $theme): ?>
          <option value="<?= (int) $theme['id'] ?>"><?= e($theme['libelle']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="champ">
      <label for="regime_id">Régime</label>
      <select id="regime_id" name="regime_id">
        <option value="">Tous les régimes</option>
        <?php foreach ($regimes as $regime): ?>
          <option value="<?= (int) $regime['id'] ?>"><?= e($regime['libelle']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="champ">
      <label for="nb_personnes">Nombre de personnes de votre groupe</label>
      <input id="nb_personnes" name="nb_personnes" type="number" min="1" step="1">
    </div>

    <div class="actions-filtres">
      <button type="reset">Réinitialiser</button>
    </div>
  </form>

  <p id="statut-filtres" class="statut-filtres" role="status" aria-live="polite"></p>

  <section id="liste-menus" class="liste-menus" aria-label="Liste des menus">
    <?php if (!$menus): ?>
      <p>Aucun menu n’est proposé pour le moment.</p>
    <?php endif; ?>
    <?php foreach ($menus as $m): ?>
      <article class="carte-menu">
        <h2><?= e($m['titre']) ?></h2>
        <p class="meta-menu">Thème : <?= e($m['theme']) ?> · Régime : <?= e($m['regime']) ?></p>
        <p><?= e($m['description']) ?></p>
        <p class="prix"><?= prix($m['prix_min']) ?> pour <?= (int) $m['nb_personnes_min'] ?> personnes minimum</p>
        <p><a href="/menu.php?id=<?= (int) $m['id'] ?>">Voir le détail : <?= e($m['titre']) ?></a></p>
      </article>
    <?php endforeach; ?>
  </section>
</main>
</body>
</html>
