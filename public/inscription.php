<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../src/inscription.php';
require_once __DIR__ . '/../src/mail.php';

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

// Champs texte obligatoires : nom technique => [libellé humain, longueur max SQL]
$champs = [
    'nom'         => ['Nom', 100],
    'prenom'      => ['Prénom', 100],
    'telephone'   => ['GSM / Téléphone', 20],
    'email'       => ['Adresse e-mail', 180],
    'adresse'     => ['Adresse postale', 255],
    'code_postal' => ['Code postal', 10],
    'ville'       => ['Ville', 100],
];

// Initialisations avant le POST pour que le premier affichage GET fonctionne
$valeurs = array_fill_keys(array_keys($champs), '');
$consentement = false;
$erreurs = [];
$erreurServeur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Vérification CSRF
    $jetonRecu = $_POST['csrf_token'] ?? null;
    if (
        !is_string($jetonRecu)
        || !hash_equals($_SESSION['csrf_inscription'], $jetonRecu)
    ) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Requête refusée (jeton de sécurité invalide ou expiré). Rechargez le formulaire et réessayez.');
    }

    // 2. Validation des 7 champs texte
    foreach ($champs as $cle => [$libelle, $max]) {
        $brut = $_POST[$cle] ?? '';
        if (!is_string($brut)) {
            $erreurs[$cle] = "Le champ $libelle a un format invalide.";
            continue;
        }
        $valeur = trim($brut);
        $valeurs[$cle] = $valeur;

        if ($valeur === '') {
            $erreurs[$cle] = "Le champ $libelle est obligatoire.";
        } elseif (mb_strlen($valeur, 'UTF-8') > $max) {
            $erreurs[$cle] = "Le champ $libelle ne doit pas dépasser $max caractères.";
        }
    }

    // 3. Normalisation et validation de l'e-mail (seulement s'il n'a pas déjà d'erreur)
    if ($valeurs['email'] !== '') {
        $valeurs['email'] = mb_strtolower($valeurs['email'], 'UTF-8');
    }
    if (!isset($erreurs['email']) && filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL) === false) {
        $erreurs['email'] = 'Le champ Adresse e-mail n’est pas une adresse valide.';
    }

    // 4. Validation du mot de passe (sans trim)
    $motDePasseBrut = $_POST['mot_de_passe'] ?? '';
    $motDePasse = is_string($motDePasseBrut) ? $motDePasseBrut : '';
    if ($motDePasse === '') {
        $erreurs['mot_de_passe'] = 'Le champ Mot de passe est obligatoire.';
    } elseif (!motDePasseValide($motDePasse)) {
        $erreurs['mot_de_passe'] = 'Le champ Mot de passe doit contenir au moins 10 caractères (72 octets maximum), avec 1 majuscule, 1 minuscule, 1 chiffre et 1 caractère spécial.';
    }

    // 5. Validation du consentement RGPD
    $consentement = isset($_POST['consentement_rgpd']) && $_POST['consentement_rgpd'] === '1';
    if (!$consentement) {
        $erreurs['consentement_rgpd'] = 'Vous devez accepter le traitement de vos données personnelles (RGPD).';
    }

    // 6. Enregistrement en base si aucune erreur, sinon HTTP 422
    if ($erreurs === []) {
        $hash = password_hash($motDePasse, PASSWORD_BCRYPT, ['cost' => 12]);

        try {
            $stmt = db()->prepare(SQL_INSCRIPTION);
            $stmt->execute([
                'role_id'              => 1,
                'email'                => $valeurs['email'],
                'mot_de_passe'         => $hash,
                'nom'                  => $valeurs['nom'],
                'prenom'               => $valeurs['prenom'],
                'telephone'            => $valeurs['telephone'],
                'adresse'              => $valeurs['adresse'],
                'code_postal'          => $valeurs['code_postal'],
                'ville'                => $valeurs['ville'],
                'consentement_rgpd_le' => date('Y-m-d H:i:s'),
            ]);

            $envoye = envoyerEmailBienvenue($valeurs['email'], $valeurs['prenom']);
            $_SESSION['csrf_inscription'] = bin2hex(random_bytes(32));

            if ($envoye) {
                header('Location: /inscription.php?ok=1');
            } else {
                header('Location: /inscription.php?ok=1&mail=0');
            }
            exit;
        } catch (PDOException $ex) {
            if (($ex->errorInfo[1] ?? null) === 1062) {
                $erreurs['email'] = 'Un compte existe déjà avec cette adresse.';
                http_response_code(422);
            } else {
                error_log($ex->getMessage());
                $erreurServeur = 'Une erreur technique est survenue. Veuillez réessayer plus tard.';
                http_response_code(500);
            }
        }
    } else {
        http_response_code(422);
    }
}

$inscriptionReussie = ($_GET['ok'] ?? '') === '1';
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

  <?php if ($inscriptionReussie): ?>
    <div class="confirmation" role="status">
      <p>
        <?php if (($_GET['mail'] ?? '') === '0'): ?>
          Votre compte a bien été créé, mais l’envoi de l’e-mail de bienvenue n’a pas abouti pour le moment.
        <?php else: ?>
          Votre compte a bien été créé. Un e-mail de bienvenue vous a été envoyé.
        <?php endif; ?>
      </p>
    </div>
  <?php endif; ?>

  <?php if ($erreurServeur !== ''): ?>
    <div class="erreurs" role="alert">
      <p><?= e($erreurServeur) ?></p>
    </div>
  <?php endif; ?>

  <?php if ($erreurs !== []): ?>
    <div class="erreurs" role="alert">
      <h2>Veuillez corriger les erreurs suivantes :</h2>
      <ul>
        <?php foreach ($erreurs as $message): ?>
          <li><?= e($message) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form class="formulaire-inscription" method="post" action="/inscription.php">
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_inscription']) ?>">

    <div class="champ">
      <label for="nom">Nom</label>
      <input id="nom" name="nom" type="text" required maxlength="100" autocomplete="family-name" value="<?= e($valeurs['nom']) ?>">
    </div>

    <div class="champ">
      <label for="prenom">Prénom</label>
      <input id="prenom" name="prenom" type="text" required maxlength="100" autocomplete="given-name" value="<?= e($valeurs['prenom']) ?>">
    </div>

    <div class="champ">
      <label for="telephone">GSM / Téléphone</label>
      <input id="telephone" name="telephone" type="tel" required maxlength="20" autocomplete="tel" value="<?= e($valeurs['telephone']) ?>">
    </div>

    <div class="champ">
      <label for="email">Adresse e-mail</label>
      <input id="email" name="email" type="email" required maxlength="180" autocomplete="email" value="<?= e($valeurs['email']) ?>">
    </div>

    <div class="champ">
      <label for="adresse">Adresse postale</label>
      <input id="adresse" name="adresse" type="text" required maxlength="255" autocomplete="address-line1" value="<?= e($valeurs['adresse']) ?>">
    </div>

    <div class="champ">
      <label for="code_postal">Code postal</label>
      <input id="code_postal" name="code_postal" type="text" required maxlength="10" autocomplete="postal-code" value="<?= e($valeurs['code_postal']) ?>">
    </div>

    <div class="champ">
      <label for="ville">Ville</label>
      <input id="ville" name="ville" type="text" required maxlength="100" autocomplete="address-level2" value="<?= e($valeurs['ville']) ?>">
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
      <input
        id="consentement_rgpd"
        name="consentement_rgpd"
        type="checkbox"
        value="1"
        required
        <?= $consentement ? 'checked' : '' ?>
        <?= isset($erreurs['consentement_rgpd']) ? 'aria-invalid="true" aria-describedby="erreur-rgpd"' : '' ?>
      >
      <label for="consentement_rgpd">
        J’accepte le traitement de mes données personnelles pour la création et la gestion de mon compte (RGPD).
      </label>
    </div>
    <?php if (isset($erreurs['consentement_rgpd'])): ?>
      <p id="erreur-rgpd" class="erreur-champ"><?= e($erreurs['consentement_rgpd']) ?></p>
    <?php endif; ?>

    <button type="submit">Créer mon compte</button>
  </form>
</main>
</body>
</html>
