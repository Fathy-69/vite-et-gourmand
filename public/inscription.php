<?php
declare(strict_types=1);
require __DIR__ . '/../config/helpers.php';

// Configuration du cookie de session avant session_start()
$estHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Strict',
    'secure'   => $estHttps,
]);
session_start();

// Génération du jeton CSRF s'il n'existe pas encore
if (empty($_SESSION['csrf_inscription'])) {
    $_SESSION['csrf_inscription'] = bin2hex(random_bytes(32));
}

// Vérification CSRF sur les requêtes POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jetonRecu = $_POST['csrf_token'] ?? null;
    if (
        !is_string($jetonRecu)
        || !hash_equals($_SESSION['csrf_inscription'], $jetonRecu)
    ) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Requête refusée (jeton de sécurité invalide ou expiré). Rechargez le formulaire et réessayez.');
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Créer un compte | Vite &amp; Gourmand</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<main>
  <p><a href="/">Retour à l’accueil</a></p>
  <h1>Créer un compte</h1>
  <p>Tous les champs sont obligatoires.</p>

  <form class="formulaire-inscription" method="post" action="/inscription.php">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_inscription']) ?>">

    <div class="champ">
      <label for="nom">Nom</label>
      <input id="nom" name="nom" type="text" required maxlength="100" autocomplete="family-name">
    </div>

    <div class="champ">
      <label for="prenom">Prénom</label>
      <input id="prenom" name="prenom" type="text" required maxlength="100" autocomplete="given-name">
    </div>

    <div class="champ">
      <label for="telephone">GSM / Téléphone</label>
      <input id="telephone" name="telephone" type="tel" required maxlength="20" autocomplete="tel">
    </div>

    <div class="champ">
      <label for="email">Adresse e-mail</label>
      <input id="email" name="email" type="email" required maxlength="180" autocomplete="email">
    </div>

    <div class="champ">
      <label for="adresse">Adresse postale</label>
      <input id="adresse" name="adresse" type="text" required maxlength="255" autocomplete="street-address">
    </div>

    <div class="champ">
      <label for="code_postal">Code postal</label>
      <input id="code_postal" name="code_postal" type="text" required maxlength="10" autocomplete="postal-code">
    </div>

    <div class="champ">
      <label for="ville">Ville</label>
      <input id="ville" name="ville" type="text" required maxlength="100" autocomplete="address-level2">
    </div>

    <div class="champ">
      <label for="mot_de_passe">Mot de passe</label>
      <input
        id="mot_de_passe"
        name="mot_de_passe"
        type="password"
        required
        autocomplete="new-password"
        aria-describedby="aide-mdp"
      >
      <p id="aide-mdp" class="aide-champ">
        10 à 72 caractères (moins avec des accents), avec 1 majuscule, 1 minuscule, 1 chiffre et 1 caractère spécial.
      </p>
    </div>

    <div class="champ-case">
      <input id="consentement_rgpd" name="consentement_rgpd" type="checkbox" value="1" required>
      <label for="consentement_rgpd">
        J’accepte le traitement de mes données personnelles pour la création et la gestion de mon compte (RGPD).
      </label>
    </div>

    <button type="submit">Créer mon compte</button>
  </form>
</main>
</body>
</html>
