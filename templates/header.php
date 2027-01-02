<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../src/auth.php';

$utilisateur = utilisateurConnecte();
$nomAffiche = '';
if ($utilisateur !== null) {
    $prenom = trim((string) ($utilisateur['prenom'] ?? ''));
    $nomAffiche = $prenom !== '' ? $prenom : (string) $utilisateur['email'];
}
?>
<header class="site-header">
  <nav class="site-nav" aria-label="Navigation principale">
    <a class="site-marque" href="/">Vite &amp; Gourmand</a>
    <a href="/">Nos menus</a>

    <div class="nav-compte">
      <?php if ($utilisateur !== null): ?>
        <span class="utilisateur-info">
          Bonjour <?= e($nomAffiche) ?> (<?= e((string) $utilisateur['role']) ?>)
        </span>
        <form method="post" action="/deconnexion.php" class="formulaire-deconnexion">
          <input type="hidden" name="csrf_token" value="<?= e(jetonCsrf('csrf_deconnexion')) ?>">
          <button type="submit">Déconnexion</button>
        </form>
      <?php else: ?>
        <a href="/connexion.php">Connexion</a>
        <a href="/inscription.php">Créer un compte</a>
      <?php endif; ?>
    </div>
  </nav>
</header>
