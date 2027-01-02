<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

const SQL_CONNEXION = <<<'SQL'
SELECT
    u.id,
    u.role_id,
    u.email,
    u.mot_de_passe,
    u.prenom,
    u.actif,
    r.libelle AS role
FROM utilisateur AS u
INNER JOIN role AS r ON r.id = u.role_id
WHERE u.email = :email
LIMIT 1
SQL;

const SQL_UTILISATEUR_ACTIF = <<<'SQL'
SELECT
    u.id,
    u.role_id,
    u.email,
    u.nom,
    u.prenom,
    r.libelle AS role
FROM utilisateur AS u
INNER JOIN role AS r ON r.id = u.role_id
WHERE u.id = :id
  AND u.actif = 1
LIMIT 1
SQL;

function estRequeteHttps(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }

    $protoBrut = (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
    $proto = strtolower(trim(explode(',', $protoBrut)[0]));
    return $proto === 'https';
}

function demarrerSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');

    $params = session_get_cookie_params();
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $params['path'] ?: '/',
        'domain'   => $params['domain'] ?: '',
        'secure'   => estRequeteHttps(),
        'httponly' => true,
        'samesite' => 'Strict',
    ]);

    session_start();
}

function jetonCsrf(string $cle = 'csrf'): string
{
    demarrerSession();

    if (empty($_SESSION[$cle]) || !is_string($_SESSION[$cle])) {
        $_SESSION[$cle] = bin2hex(random_bytes(32));
    }

    return $_SESSION[$cle];
}

function verifierCsrf(string $cle = 'csrf', string $champ = 'csrf_token'): void
{
    demarrerSession();

    $attendu = $_SESSION[$cle] ?? null;
    $recu = $_POST[$champ] ?? null;

    if (
        !is_string($attendu)
        || $attendu === ''
        || !is_string($recu)
        || !hash_equals($attendu, $recu)
    ) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Requête refusée (jeton de sécurité invalide ou expiré). Rechargez le formulaire et réessayez.');
    }
}

function renouvelerCsrf(string $cle = 'csrf'): void
{
    demarrerSession();
    $_SESSION[$cle] = bin2hex(random_bytes(32));
}

function connecterUtilisateur(int $userId): void
{
    demarrerSession();

    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['user_id'] = $userId;
}

function deconnecterUtilisateur(): void
{
    demarrerSession();

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool) $params['secure'],
                'httponly' => true,
                'samesite' => $params['samesite'] ?: 'Strict',
            ]
        );
    }

    session_destroy();
}

/**
 * @return array<string, mixed>|null
 */
function utilisateurConnecte(): ?array
{
    demarrerSession();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
        return null;
    }

    $id = (int) $userId;
    if ($id <= 0) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }

    $stmt = db()->prepare(SQL_UTILISATEUR_ACTIF);
    $stmt->execute(['id' => $id]);
    $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!is_array($utilisateur)) {
        $_SESSION = [];
        session_regenerate_id(true);
        return null;
    }

    return $utilisateur;
}

/**
 * @return array<string, mixed>
 */
function exigerRole(string ...$roles): array
{
    $utilisateur = utilisateurConnecte();

    if ($utilisateur === null) {
        header('Location: /connexion.php', true, 303);
        exit;
    }

    if ($roles !== [] && !in_array((string) $utilisateur['role'], $roles, true)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        exit('Accès interdit pour ce rôle.');
    }

    return $utilisateur;
}
