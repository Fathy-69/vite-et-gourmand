<?php
// Emplacement : public/api/menus.php
declare(strict_types=1);
require_once __DIR__ . '/../../config/database.php';

header('Content-Type: application/json; charset=utf-8');

// Lit un paramètre : null = filtre non renseigné, erreur 400 = valeur invalide ou < $min
function lire(string $nom, int $filtre, int|float $min = 0): int|float|null
{
    $brut = $_GET[$nom] ?? '';
    if ($brut === '') {
        return null;
    }
    $valeur = filter_var($brut, $filtre);
    if ($valeur === false || $valeur < $min) {
        http_response_code(400);
        echo json_encode(['erreur' => "Valeur invalide : $nom"], JSON_UNESCAPED_UNICODE);
        exit;
    }
    return $valeur;
}

$conditions = ['m.actif = 1'];
$params = [];

// Filtre : prix maximum (borne haute autorisée à 0)
$prixMax = lire('prix_max', FILTER_VALIDATE_FLOAT);
if ($prixMax !== null) {
    $conditions[] = 'm.prix_min <= :prix_max';
    $params['prix_max'] = $prixMax;
}

// Filtre : prix minimum (borne basse autorisée à 0)
$prixMin = lire('prix_min', FILTER_VALIDATE_FLOAT);
if ($prixMin !== null) {
    $conditions[] = 'm.prix_min >= :prix_min';
    $params['prix_min'] = $prixMin;
}

// Filtre : thème (identifiant strictement positif)
$themeId = lire('theme_id', FILTER_VALIDATE_INT, 1);
if ($themeId !== null) {
    $conditions[] = 'm.theme_id = :theme_id';
    $params['theme_id'] = $themeId;
}

// Filtre : régime (identifiant strictement positif)
$regimeId = lire('regime_id', FILTER_VALIDATE_INT, 1);
if ($regimeId !== null) {
    $conditions[] = 'm.regime_id = :regime_id';
    $params['regime_id'] = $regimeId;
}

// Filtre : nombre de personnes (Option A : au moins 1 convive)
$nbPersonnes = lire('nb_personnes', FILTER_VALIDATE_INT, 1);
if ($nbPersonnes !== null) {
    $conditions[] = 'm.nb_personnes_min <= :nb_personnes';
    $params['nb_personnes'] = $nbPersonnes;
}

// Cohérence de la fourchette de prix
if ($prixMin !== null && $prixMax !== null && $prixMin > $prixMax) {
    http_response_code(400);
    echo json_encode(
        ['erreur' => 'Le prix minimum ne peut pas dépasser le prix maximum.'],
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

$sql = 'SELECT m.id, m.titre, m.description, m.prix_min, m.nb_personnes_min,
               t.libelle AS theme, r.libelle AS regime
        FROM menu m
        JOIN theme t ON t.id = m.theme_id
        JOIN regime r ON r.id = m.regime_id
        WHERE ' . implode(' AND ', $conditions) . '
        ORDER BY m.prix_min, m.titre';

try {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    echo json_encode($stmt->fetchAll(), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (PDOException | JsonException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    echo json_encode(['erreur' => 'Service momentanément indisponible'], JSON_UNESCAPED_UNICODE);
}
