<?php
// Petites fonctions utilisées partout dans l'application.

declare(strict_types=1);

/** Échappe un texte avant de l'afficher dans le HTML (protection XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Fil d'Ariane commun : [[libellé, adresse], ..., [page actuelle]]. */
function breadcrumbs(array $items): string
{
    array_unshift($items, ['Accueil', '/']);
    $parts = [];
    $last = array_key_last($items);
    foreach ($items as $index => $item) {
        $label = e($item[0]);
        $parts[] = $index === $last
            ? '<span aria-current="page">' . $label . '</span>'
            : '<a href="' . e($item[1]) . '">' . $label . '</a>';
    }
    return '<nav class="breadcrumb" aria-label="Fil d’Ariane">'
        . implode('<span aria-hidden="true"> › </span>', $parts) . '</nav>';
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

/** Conserve uniquement les champs explicitement autorisés par le contrôleur, jamais les mots de passe. */
function form_error_redirect(string $path, array $data, array $errors, int $status = 422): void
{
    $token = bin2hex(random_bytes(16));
    $_SESSION['form_errors'][$token] = compact('path', 'data', 'errors', 'status');
    // Limite la mémoire de session quand plusieurs formulaires sont ouverts.
    $_SESSION['form_errors'] = array_slice($_SESSION['form_errors'], -10, null, true);
    Flight::redirect($path . '?saisie=' . $token, 303);
}

/** Une erreur se réaffiche par GET : Retour et Rafraîchir ne renvoient aucun POST. */
function form_error_state(string $path): ?array
{
    $token = Flight::request()->query['saisie'] ?? '';
    $state = is_string($token) ? ($_SESSION['form_errors'][$token] ?? null) : null;
    if (!is_array($state) || $state['path'] !== $path) return null;
    Flight::response()->status($state['status']);
    return $state;
}

/** Après succès, les anciennes erreurs de ce formulaire ne doivent plus réapparaître. */
function forget_form_errors(string $path): void
{
    foreach ($_SESSION['form_errors'] ?? [] as $token => $state) {
        if ($state['path'] === $path) unset($_SESSION['form_errors'][$token]);
    }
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

/**
 * Adresse d'une liste avec ses paramètres (tri, recherche, filtres, page).
 * $params : paramètres actuels, DÉJÀ vérifiés par le contrôleur (jamais $_GET brut).
 * $changes : paramètres à modifier, ex. ['page' => 2]. Les valeurs vides sont retirées.
 */
function list_url(string $path, array $params, array $changes = []): string
{
    $params = array_filter(array_merge($params, $changes), fn ($v) => $v !== null && $v !== '');
    return $path . ($params === [] ? '' : '?' . http_build_query($params));
}

/**
 * En-tête de colonne triable : un lien qui trie par cette colonne.
 * Un clic sur la colonne déjà triée inverse l'ordre. Retour à la page 1 à chaque nouveau tri.
 */
function sort_header(string $label, string $column, string $path, array $params): string
{
    $active = ($params['tri'] ?? '') === $column;
    $order = $params['ordre'] ?? 'asc';
    $next = $active && $order === 'asc' ? 'desc' : 'asc';
    $url = list_url($path, $params, ['tri' => $column, 'ordre' => $next, 'page' => null]);

    $ariaSort = $active ? ($order === 'asc' ? 'ascending' : 'descending') : 'none';
    $arrow = $active ? ($order === 'asc' ? ' ▲' : ' ▼') : '';
    $hint = $active && $order === 'asc' ? 'trier par ordre décroissant' : 'trier par ordre croissant';

    return '<th aria-sort="' . $ariaSort . '"><a class="sort" href="' . e($url) . '" title="' . e($hint) . '">'
        . e($label) . $arrow . '</a></th>';
}

/** Lit « tri » et « ordre » dans l'adresse ; une valeur inconnue est remplacée par la valeur par défaut. */
function read_sort(array $allowed, string $default): array
{
    $query = Flight::request()->query;
    $sort = is_string($query['tri'] ?? null) && in_array($query['tri'], $allowed, true) ? $query['tri'] : $default;
    $order = ($query['ordre'] ?? '') === 'desc' ? 'desc' : 'asc';
    return ['tri' => $sort, 'ordre' => $order];
}

/**
 * Motif LIKE « contient ce texte ». Les caractères spéciaux de LIKE (% et _) tapés par
 * l'utilisateur sont échappés : ils sont cherchés tels quels (à utiliser avec ESCAPE '\\').
 */
function like_pattern(string $text): string
{
    return '%' . addcslashes($text, '%_\\') . '%';
}

/** Lit le texte recherché « q » dans l'adresse (100 caractères au plus). */
function read_search(): string
{
    $q = Flight::request()->query['q'] ?? '';
    return is_string($q) ? mb_substr(trim($q), 0, 100) : '';
}

/** Lit un paramètre de l'adresse s'il fait partie des valeurs autorisées, sinon ''. */
function read_choice(string $name, array $allowed): string
{
    $value = Flight::request()->query[$name] ?? '';
    return is_string($value) && in_array($value, $allowed, true) ? $value : '';
}

/** Lit une date AAAA-MM-JJ dans l'adresse ; une date invalide (ex. 2026-02-31) donne ''. */
function read_date(string $name): string
{
    $value = Flight::request()->query[$name] ?? '';
    if (!is_string($value)) {
        return '';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $value);
    return $date !== false && $date->format('Y-m-d') === $value ? $value : '';
}

/**
 * Mémorise l'adresse de la liste telle que l'utilisateur l'a laissée (recherche, filtres, tri, page).
 * $url est construite par list_url() à partir des paramètres VÉRIFIÉS.
 */
function remember_list(string $path, string $url): void
{
    $_SESSION['last_list'][$path] = $url;
}

/** Adresse pour « Retour à la liste » : la liste mémorisée, sinon la liste sans paramètre. */
function back_to_list(string $path): string
{
    $url = $_SESSION['last_list'][$path] ?? '';
    return is_string($url) && ($url === $path || str_starts_with($url, $path . '?')) ? $url : $path;
}

/** Vrai si au moins une recherche ou un filtre est actif (le tri n'en est pas un). */
function has_filters(array $params): bool
{
    foreach ($params as $name => $value) {
        if (!in_array($name, ['tri', 'ordre'], true) && $value !== '') {
            return true;
        }
    }
    return false;
}

/** Montant en ariary lisible : 20000 → « 20 000 Ar ». */
function money(int $amount): string
{
    return number_format($amount, 0, ',', ' ') . ' Ar';
}

/** Jeton de session pour les formulaires. */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Vérifie le jeton CSRF d'un formulaire POST ; sinon, arrête avec une page 403. */
function csrf_check(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        Flight::halt(403, page('errors/403', [
            'title'   => 'Formulaire expiré',
            'message' => 'Le formulaire a expiré ou est invalide. Revenez en arrière, rechargez la page et réessayez.',
        ]));
    }
}

// ================= Authentification et rôles =================

/** Niveau de chaque rôle : un rôle a tous les droits des rôles de niveau inférieur. */
const ROLE_LEVELS = [
    'utilisateur'    => 1,
    'gestionnaire'   => 2,
    'administrateur' => 3,
];

/** Libellé affiché pour chaque rôle. */
const ROLE_LABELS = [
    'utilisateur'    => 'Utilisateur',
    'gestionnaire'   => 'Gestionnaire',
    'administrateur' => 'Administrateur',
];

/**
 * Utilisateur connecté (id, name, email, role), ou null pour un visiteur.
 * Le rôle est relu en base à chaque requête : il ne vient jamais du navigateur.
 */
function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $id = $_SESSION['user_id'] ?? null;
        $user = is_int($id) ? (new UserModel(Flight::db()))->findById($id) : null;
    }

    return $user;
}

/** Vrai si l'utilisateur connecté a au moins le rôle demandé. */
function can(string $role): bool
{
    $user = current_user();

    return $user !== null && ROLE_LEVELS[$user['role']] >= ROLE_LEVELS[$role];
}

/** Ouvre la session d'un utilisateur. */
function login_user(int $id): void
{
    // Nouvel identifiant de session après la connexion (protection contre la fixation de session).
    session_regenerate_id(true);
    $_SESSION['user_id'] = $id;
}

/** Ferme la session. */
function logout_user(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/**
 * Protège une route : à utiliser dans index.php.
 * - visiteur (non connecté) : renvoyé vers la page de connexion ;
 * - rôle insuffisant : page 403 « Accès refusé ».
 * Exemple : Flight::route('GET /clients', allow('utilisateur', [$clients, 'index']));
 */
function allow(string $role, callable $action): Closure
{
    return function (...$params) use ($role, $action) {
        if (current_user() === null) {
            flash('error', 'Veuillez vous connecter pour accéder à cette page.');
            Flight::redirect('/connexion', 303);
            return;
        }

        if (!can($role)) {
            Flight::halt(403, page('errors/403', [
                'title'   => 'Accès refusé',
                'message' => "Votre rôle ne vous permet pas d'effectuer cette action. Elle est réservée au rôle « "
                    . ROLE_LABELS[$role] . " » ou supérieur.",
            ]));
        }

        $action(...$params);
    };
}

/** Protège une page réservée aux visiteurs (connexion, inscription) : un connecté est renvoyé vers les clients. */
function guest_only(callable $action): Closure
{
    return function (...$params) use ($action) {
        if (current_user() !== null) {
            Flight::redirect('/clients', 303);
            return;
        }
        $action(...$params);
    };
}
