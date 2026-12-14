<?php
// Petites fonctions utilisées partout dans l'application.

declare(strict_types=1);

/** Échappe un texte avant de l'afficher dans le HTML (protection XSS). */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Langue de l'interface : celle enregistrée dans les préférences du compte connecté (base de données),
 * le français pour un visiteur. Lue une fois par requête.
 */
function locale(): string
{
    static $locale = null;
    if ($locale === null) {
        $user = current_user();
        $locale = $user === null ? 'fr' : (new UserPreferenceModel(Flight::db()))->find((int) $user['id'])['locale'];
    }
    return $locale;
}

/**
 * Texte traduit. Exemple : t('nav.clients') ; t('form.errors_many', ['count' => 3]).
 * Les textes sont dans app/lang/<langue>.php. Clé absente : texte français, puis la clé elle-même.
 * $locale force une langue (par exemple juste après l'avoir changée).
 */
function t(string $key, array $params = [], ?string $locale = null): string
{
    static $texts = [];
    $locale ??= locale();
    foreach ([$locale, 'fr'] as $code) {
        $texts[$code] ??= require __DIR__ . '/lang/' . basename($code) . '.php';
    }
    $text = $texts[$locale][$key] ?? $texts['fr'][$key] ?? $key;
    foreach ($params as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}

/** Fil d'Ariane commun : [[libellé, adresse], ..., [page actuelle]]. */
function breadcrumbs(array $items): string
{
    array_unshift($items, [t('nav.home'), '/']);
    $parts = [];
    $last = array_key_last($items);
    foreach ($items as $index => $item) {
        $label = e($item[0]);
        $parts[] = $index === $last
            ? '<span aria-current="page">' . $label . '</span>'
            : '<a href="' . e($item[1]) . '">' . $label . '</a>';
    }
    return '<nav class="breadcrumb" aria-label="' . e(t('nav.breadcrumb')) . '">'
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

/** Date française, à Madagascar, d'un instant enregistré en UTC : 2026-12-10 22:00:00 → 11/12/2026. */
function local_date_fr(string $utc): string
{
    return date_fr(DashboardModel::localDay($utc));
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
function read_sort(array $allowed, string $default, string $defaultOrder = 'asc'): array
{
    $query = Flight::request()->query;
    $sort = is_string($query['tri'] ?? null) && in_array($query['tri'], $allowed, true) ? $query['tri'] : $default;
    $order = in_array($query['ordre'] ?? null, ['asc', 'desc'], true) ? $query['ordre'] : $defaultOrder;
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

/**
 * Résumé des erreurs en haut d'un formulaire : nombre d'erreurs + un lien vers chaque champ.
 * $errors : ['nom_du_champ' => 'message'] ; le lien vise l'élément id="nom_du_champ".
 * Le résumé reçoit le focus au chargement (public/js/app.js) : au clavier ou avec un
 * lecteur d'écran, on arrive directement sur la liste des corrections à faire.
 */
function error_summary(array $errors): string
{
    if ($errors === []) {
        return '';
    }
    $count = count($errors);
    $title = $count > 1 ? t('form.errors_many', ['count' => $count]) : t('form.errors_one');
    $html = '<div class="error-summary" tabindex="-1" aria-labelledby="error-summary-title">'
        . '<p id="error-summary-title"><strong>' . e($title) . '</strong></p><ul>';
    foreach ($errors as $field => $message) {
        // Clé commençant par « _ » : message général (pas de champ précis), donc pas de lien.
        $html .= str_starts_with((string) $field, '_')
            ? '<li>' . e($message) . '</li>'
            : '<li><a href="#' . e((string) $field) . '">' . e($message) . '</a></li>';
    }
    return $html . '</ul></div>';
}

// ------------------------------------------------------------------
// Protection contre le double envoi, côté serveur (jeton à usage unique).
// Chaque formulaire de création reçoit un jeton aléatoire gardé dans la session :
//   ''   = pas encore utilisé
//   URL  = déjà utilisé : adresse de l'élément créé avec ce jeton.
// Un second envoi du même formulaire (double clic sans JavaScript, F5, deux onglets)
// ne crée rien : il est renvoyé vers l'élément déjà créé.
// Les requêtes d'une même session sont traitées l'une après l'autre par PHP
// (verrou du fichier de session) : deux envois simultanés ne peuvent pas passer tous les deux.
// ------------------------------------------------------------------

/** Crée un jeton pour un nouveau formulaire. Seuls les 50 derniers sont gardés. */
function new_form_token(): string
{
    $token = bin2hex(random_bytes(16));
    $tokens = $_SESSION['form_tokens'] ?? [];
    $tokens[$token] = '';
    $_SESSION['form_tokens'] = array_slice($tokens, -50, null, true);
    return $token;
}

/** Jeton envoyé avec le formulaire. */
function posted_form_token(): string
{
    $token = $_POST['form_token'] ?? '';
    return is_string($token) ? $token : '';
}

/** null = jeton inconnu (expiré ou inventé) ; '' = pas encore utilisé ; sinon URL de l'élément déjà créé. */
function form_token_result(string $token): ?string
{
    $result = $_SESSION['form_tokens'][$token] ?? null;
    return is_string($result) ? $result : null;
}

/** Marque le jeton comme utilisé, en retenant l'adresse de l'élément créé. */
function use_form_token(string $token, string $url): void
{
    $_SESSION['form_tokens'][$token] = $url;
}

/** Message affiché quand le jeton est inconnu (formulaire ouvert il y a longtemps, ou session expirée). */
const FORM_EXPIRED = 'Ce formulaire a expiré. Vérifiez les informations, puis cliquez à nouveau sur « Enregistrer ».';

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

/** Vrai si l'adresse e-mail de l'utilisateur connecté est confirmée. */
function email_verified(): bool
{
    return (current_user()['email_verified_at'] ?? null) !== null;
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
function allow(string $role, callable $action, bool $verifiedOnly = true): Closure
{
    return function (...$params) use ($role, $action, $verifiedOnly) {
        if (current_user() === null) {
            flash('error', 'Veuillez vous connecter pour accéder à cette page.');
            Flight::redirect('/connexion', 303);
            return;
        }

        // Adresse e-mail pas encore confirmée : seules les pages ouvertes avec $verifiedOnly = false
        // (vérification, profil, déconnexion) restent accessibles. Contrôle fait côté serveur.
        if ($verifiedOnly && !email_verified()) {
            Flight::redirect('/verification-email', 303);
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

/**
 * Envoi d'e-mail simulé : le message est ajouté à la fin du fichier storage/mails.log
 * (ouvert pendant la démonstration) au lieu de partir sur Internet.
 */
function send_mail(string $to, string $subject, string $body): void
{
    $path = Flight::get('mail.log');
    if (!is_dir(dirname($path))) mkdir(dirname($path), 0775, true);
    $message = "==== " . gmdate('Y-m-d H:i:s') . " UTC\nÀ : $to\nObjet : $subject\n\n$body\n\n";
    file_put_contents($path, $message, FILE_APPEND | LOCK_EX);
}
