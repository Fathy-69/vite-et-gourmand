<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/auth.php';

demarrerSession();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    header('Content-Type: text/plain; charset=utf-8');
    exit('Méthode non autorisée.');
}

verifierCsrf('csrf_deconnexion');
deconnecterUtilisateur();

header('Location: /connexion.php?deconnecte=1', true, 303);
exit;
