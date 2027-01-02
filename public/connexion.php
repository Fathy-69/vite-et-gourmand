<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/helpers.php';
require_once __DIR__ . '/../src/auth.php';

demarrerSession();

if (utilisateurConnecte() !== null) {
    header('Location: /', true, 303);
    exit;
}

$csrfCle = 'csrf_connexion';
$email = '';
$erreur = '';
$statutHttp = 200;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifierCsrf($csrfCle);

    $emailBrut = $_POST['email'] ?? '';
    $mdp = $_POST['mot_de_passe'] ?? '';
    $ip = adresseClientIp();

    $email = is_string($emailBrut) ? mb_strtolower(trim($emailBrut), 'UTF-8') : '';

    if ($email === '' || mb_strlen($email, 'UTF-8') > 180 || !is_string($mdp) || $mdp === '') {
        $erreur = 'Veuillez saisir une adresse e-mail et un mot de passe valides.';
        $statutHttp = 422;
    } elseif (tropDeTentativesConnexion($email, $ip)) {
        $erreur = 'Trop de tentatives infructueuses. Réessayez dans 15 minutes.';
        $statutHttp = 429;
    } else {
        $stmt = db()->prepare(SQL_CONNEXION);
        $stmt->execute(['email' => $email]);
        $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

        $hashCible = is_array($utilisateur) && is_string($utilisateur['mot_de_passe'])
            ? $utilisateur['mot_de_passe']
            : HASH_BCRYPT_FACTICE;

        $motDePasseValide = password_verify($mdp, $hashCible);
        $compteActif = is_array($utilisateur) && (int) $utilisateur['actif'] === 1;

        if (!$motDePasseValide || !$compteActif) {
            enregistrerTentativeConnexion($email, $ip, false);
            $erreur = 'Identifiants incorrects.';
            $statutHttp = 401;
        } else {
            reinitialiserEchecsConnexion($email);
            enregistrerTentativeConnexion($email, $ip, true);
            connecterUtilisateur((int) $utilisateur['id']);

            header('Location: /', true, 303);
            exit;
        }
    }

    http_response_code($statutHttp);
}

$jeton = jetonCsrf($csrfCle);
$deconnecte = ($_GET['deconnecte'] ?? '') === '1';
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Connexion | Vite &amp; Gourmand</title>
  <link rel="stylesheet" href="/style.css">
</head>
<body>
<?php require_once __DIR__ . '/../templates/header.php'; ?>
<main>
  <h1>Connexion</h1>

  <?php if ($deconnecte): ?>
    <div class="confirmation" role="status">
      <p>Vous êtes déconnecté.</p>
    </div>
  <?php endif; ?>

  <?php if ($erreur !== ''): ?>
    <div class="erreurs" role="alert">
      <p><?= e($erreur) ?></p>
    </div>
  <?php endif; ?>

  <form class="formulaire-auth" method="post" action="/connexion.php">
    <input type="hidden" name="csrf_token" value="<?= e($jeton) ?>">

    <div class="champ">
      <label for="email">Adresse e-mail</label>
      <input id="email" name="email" type="email" required maxlength="180" autocomplete="email" value="<?= e($email) ?>">
    </div>

    <div class="champ">
      <label for="mot_de_passe">Mot de passe</label>
      <input id="mot_de_passe" name="mot_de_passe" type="password" required autocomplete="current-password">
    </div>

    <button type="submit">Se connecter</button>
  </form>

  <p>Pas encore de compte ? <a href="/inscription.php">Créer un compte</a></p>
</main>
</body>
</html>
