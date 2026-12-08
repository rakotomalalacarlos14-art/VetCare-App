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
    Flight::render($view, $data, 'content');
    Flight::render('layout', $data + ['flash' => take_flash()]);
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
