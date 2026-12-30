<?php
declare(strict_types=1);

function e(string $v): string
{
    return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function prix(string|float $montant): string
{
    return number_format((float) $montant, 2, ',', ' ') . ' €';
}

function mb_ucfirst_fr(string $v): string
{
    return mb_strtoupper(mb_substr($v, 0, 1)) . mb_substr($v, 1);
}
