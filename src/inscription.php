<?php
declare(strict_types=1);

/**
 * Vérifie qu'un mot de passe respecte la politique attendue :
 * - entre 10 caractères (longueur Unicode via mb_strlen) et 72 octets max (limite bcrypt)
 * - au moins 1 majuscule (\p{Lu})
 * - au moins 1 minuscule (\p{Ll})
 * - au moins 1 chiffre (\d)
 * - au moins 1 caractère spécial (ni lettre ni chiffre : [^\p{L}\p{N}])
 */
function motDePasseValide(string $mdp): bool
{
    if (strlen($mdp) > 72) {
        return false;
    }

    if (mb_strlen($mdp, 'UTF-8') < 10) {
        return false;
    }

    return preg_match('/\p{Lu}/u', $mdp) === 1
        && preg_match('/\p{Ll}/u', $mdp) === 1
        && preg_match('/\d/u', $mdp) === 1
        && preg_match('/[^\p{L}\p{N}]/u', $mdp) === 1;
}

const SQL_INSCRIPTION = <<<'SQL'
INSERT INTO utilisateur (
    role_id,
    email,
    mot_de_passe,
    nom,
    prenom,
    telephone,
    adresse,
    code_postal,
    ville,
    consentement_rgpd_le
)
VALUES (
    :role_id,
    :email,
    :mot_de_passe,
    :nom,
    :prenom,
    :telephone,
    :adresse,
    :code_postal,
    :ville,
    :consentement_rgpd_le
)
SQL;
