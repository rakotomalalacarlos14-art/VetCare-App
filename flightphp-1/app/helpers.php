<?php
// Petites fonctions utilisées partout dans l'application.

declare(strict_types=1);

/** Échappe un texte avant de l'afficher dans le HTML (protection XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Affiche une vue à l'intérieur de la mise en page commune (layout.php).
 * Exemple : render('clients/list', ['title' => 'Clients', 'clients' => $clients]);
 */
function render(string $view, array $data = []): void
{
    echo page($view, $data);
}

/** Construit le HTML complet d'une page (vue + mise en page) sans l'afficher. */
function page(string $view, array $data = []): string
{
    $data['content'] = Flight::view()->fetch($view, $data);
    return Flight::view()->fetch('layout', $data + ['flash' => take_flash()]);
}

/** Enregistre un message à afficher sur la page suivante. $type : 'success' ou 'error'. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/** Récupère le message enregistré (puis l'efface pour qu'il ne s'affiche qu'une fois). */
function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/** Transforme une date SQL (2026-12-08 ou 2026-12-08 10:30:00) en date française (08/12/2026). */
function date_fr(?string $date): string
{
    if ($date === null || $date === '') {
        return '';
    }
    $time = strtotime($date);
    return $time === false ? '' : date('d/m/Y', $time);
}

/** Jeton de session pour les formulaires. */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}
