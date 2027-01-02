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
function utilisateurConnecte(bool $recharger = false): ?array
{
    static $cacheCharge = false;
    static $cacheUtilisateur = null;

    if ($recharger) {
        $cacheCharge = false;
        $cacheUtilisateur = null;
    }

    if ($cacheCharge) {
        return $cacheUtilisateur;
    }

    demarrerSession();

    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
        $cacheCharge = true;
        $cacheUtilisateur = null;
        return null;
    }

    $id = (int) $userId;
    if ($id <= 0) {
        $_SESSION = [];
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        $cacheCharge = true;
        $cacheUtilisateur = null;
        return null;
    }

    $stmt = db()->prepare(SQL_UTILISATEUR_ACTIF);
    $stmt->execute(['id' => $id]);
    $utilisateur = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!is_array($utilisateur)) {
        $_SESSION = [];
        if (!headers_sent()) {
            session_regenerate_id(true);
        }
        $cacheCharge = true;
        $cacheUtilisateur = null;
        return null;
    }

    $cacheCharge = true;
    $cacheUtilisateur = $utilisateur;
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

// Empreinte bcrypt factice (coût 12) pour homogénéiser le temps de réponse si l'e-mail est inconnu
const HASH_BCRYPT_FACTICE = '$2y$12$fUpXqEy9ewgQgNyuu.0KnuTW5/SmXeb332Yx3u57yiKTLVlQ2zlqO';

function adresseClientIp(): string
{
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

function tropDeTentativesConnexion(string $email, string $ip, int $maxEchecs = 5, int $fenetreSecondes = 900): bool
{
    $seuil = date('Y-m-d H:i:s', time() - $fenetreSecondes);

    // 5 échecs sur cet e-mail ou 20 échecs depuis la même IP sur la fenêtre de 15 min
    $sql = <<<'SQL'
SELECT
    SUM(email = :email) AS echecs_email,
    SUM(ip_adresse = :ip) AS echecs_ip
FROM tentative_connexion
WHERE reussie = 0
  AND tente_le >= :seuil
  AND (email = :email_filtre OR ip_adresse = :ip_filtre)
SQL;

    $stmt = db()->prepare($sql);
    $stmt->execute([
        'email'        => $email,
        'ip'           => $ip,
        'seuil'        => $seuil,
        'email_filtre' => $email,
        'ip_filtre'    => $ip,
    ]);
    $ligne = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

    return (int) ($ligne['echecs_email'] ?? 0) >= $maxEchecs
        || (int) ($ligne['echecs_ip'] ?? 0) >= ($maxEchecs * 4);
}

function enregistrerTentativeConnexion(string $email, string $ip, bool $reussie): void
{
    $sql = <<<'SQL'
INSERT INTO tentative_connexion (email, ip_adresse, reussie, tente_le)
VALUES (:email, :ip, :reussie, :tente_le)
SQL;

    $stmt = db()->prepare($sql);
    $stmt->execute([
        'email'    => $email,
        'ip'       => $ip,
        'reussie'  => $reussie ? 1 : 0,
        'tente_le' => date('Y-m-d H:i:s'),
    ]);
}

function reinitialiserEchecsConnexion(string $email): void
{
    $stmt = db()->prepare('DELETE FROM tentative_connexion WHERE email = :email AND reussie = 0');
    $stmt->execute(['email' => $email]);
}
