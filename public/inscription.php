<?php
declare(strict_types=1);
require __DIR__ . '/../config/helpers.php';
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
