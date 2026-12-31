<?php
/** Devise choisie par le visiteur (cookie), limitée à celles de config/currency.php. */
function currency(): array
{
    static $all = null;
    $all ??= require dirname(__DIR__) . '/config/currency.php';
    $code = is_string($_COOKIE['currency'] ?? null) && isset($all[$_COOKIE['currency']]) ? $_COOKIE['currency'] : 'TND';
    return ['code' => $code] + $all[$code];
}

/** Montant enregistré en dinars, affiché dans la devise choisie. Le paiement reste en dinars. */
function tq_money(float $tnd): string
{
    $c = currency();
    return number_format($tnd / $c['rate'], 2, ',', ' ') . ' ' . $c['label'];
}

/** Vrai sur le site public : le back office reste toujours en dinars. */
function tq_is_front(): bool
{
    $c = $_GET['c'] ?? '';
    return basename($_SERVER['SCRIPT_NAME'] ?? '') !== 'marketplace_admin.php' && !(is_string($c) && str_starts_with($c, 'admin'));
}
