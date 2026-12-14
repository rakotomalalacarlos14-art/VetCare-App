<?php
// Inscription, connexion et déconnexion.

declare(strict_types=1);

class AuthController
{
    private function model(): UserModel
    {
        return new UserModel(Flight::db());
    }

    /** Lit un champ texte du formulaire POST. */
    private function input(string $name, bool $trim = true): string
    {
        $value = $_POST[$name] ?? '';
        if (!is_string($value)) {
            return '';
        }
        return $trim ? trim($value) : $value;
    }

    /** GET /connexion */
    public function showLogin(): void
    {
        $state = form_error_state('/connexion');
        render('auth/login', ['title' => 'Connexion', 'email' => $state['data']['email'] ?? '', 'error' => $state['errors']['login'] ?? null]);
    }

    /** POST /connexion */
    public function login(): void
    {
        csrf_check();

        $email = $this->input('email');
        $password = $this->input('password', false);
        $user = $this->model()->findByEmailForLogin($email);

        // Message volontairement neutre : on ne dit pas si c'est l'e-mail ou le mot de passe qui est faux.
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            // Le compte visé n'est pas un acteur authentifié ; aucune saisie n'est journalisée.
            (new AuditLogModel(Flight::db()))->record('login_failed', null, 'users', $user === null ? null : (int) $user['id']);
            form_error_redirect('/connexion', ['email' => $email], ['login' => 'E-mail ou mot de passe incorrect.'], 401);
            return;
        }

        login_user((int) $user['id']);
        forget_form_errors('/connexion');
        // Message dans la langue enregistrée pour ce compte (préférences en base).
        $locale = (new UserPreferenceModel(Flight::db()))->find((int) $user['id'])['locale'];
        flash('success', t('auth.logged_in', [], $locale));
        Flight::redirect('/clients', 303);
    }

    /** GET /mot-de-passe-oublie */
    public function showForgot(): void
    {
        $state = form_error_state('/mot-de-passe-oublie');
        render('auth/forgot', ['title' => 'Mot de passe oublié', 'email' => $state['data']['email'] ?? '', 'errors' => $state['errors'] ?? []]);
    }

    /** POST /mot-de-passe-oublie : envoie un lien de réinitialisation si le compte existe. */
    public function sendForgot(): void
    {
        csrf_check();

        $email = $this->input('email');
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > UserModel::EMAIL_MAX) {
            form_error_redirect('/mot-de-passe-oublie', ['email' => $email], ['email' => 'Veuillez saisir une adresse e-mail valide.']);
            return;
        }

        $user = $this->model()->findByEmailForLogin($email);
        $resets = new PasswordResetModel(Flight::db());
        // Limite atteinte : ni jeton ni e-mail, mais le même message (sinon la limite révélerait le compte).
        if ($user !== null && !$resets->tooManyRequests((int) $user['id'])) {
            $token = $resets->create((int) $user['id']);
            $link = Flight::get('app.url') . '/reinitialiser-mot-de-passe?jeton=' . $token;
            send_mail($email, 'VetCare : réinitialiser votre mot de passe',
                "Bonjour,\n\nPour choisir un nouveau mot de passe, ouvrez ce lien :\n$link\n\n"
                . 'Ce lien ne fonctionne qu\'une fois et expire dans ' . PasswordResetModel::LIFETIME_MINUTES . " minutes.\n"
                . "Si vous n'avez rien demandé, ignorez ce message : votre mot de passe ne change pas.");
        }

        // Même message, que le compte existe ou non : la page ne révèle pas qui est inscrit.
        forget_form_errors('/mot-de-passe-oublie');
        flash('success', 'Si un compte existe avec cette adresse, un lien de réinitialisation vient de lui être envoyé. Il expire dans ' . PasswordResetModel::LIFETIME_MINUTES . ' minutes.');
        Flight::redirect('/mot-de-passe-oublie', 303);
    }

    /** Messages affichés quand un lien de réinitialisation ne peut pas servir. */
    private const RESET_ERRORS = [
        'inconnu' => "Ce lien de réinitialisation n'est pas valide. Vérifiez que vous avez copié l'adresse en entier.",
        'expire'  => 'Ce lien de réinitialisation a expiré : il ne reste valable que ' . PasswordResetModel::LIFETIME_MINUTES . ' minutes.',
        'utilise' => 'Ce lien de réinitialisation a déjà servi : chaque lien ne fonctionne qu\'une fois.',
    ];

    /** GET /reinitialiser-mot-de-passe?jeton=… */
    public function showReset(): void
    {
        // L'adresse contient le jeton : le navigateur ne doit pas la transmettre aux autres sites.
        Flight::response()->header('Referrer-Policy', 'no-referrer');

        $state = form_error_state('/reinitialiser-mot-de-passe');
        $token = $state['data']['jeton'] ?? Flight::request()->query['jeton'] ?? '';
        $token = is_string($token) ? $token : '';
        $check = (new PasswordResetModel(Flight::db()))->check($token);

        if ($check['status'] !== 'ok') {
            Flight::response()->status(400);
            render('auth/reset', ['title' => 'Nouveau mot de passe', 'linkError' => self::RESET_ERRORS[$check['status']], 'token' => '', 'errors' => []]);
            return;
        }
        render('auth/reset', ['title' => 'Nouveau mot de passe', 'linkError' => null, 'token' => $token, 'errors' => $state['errors'] ?? []]);
    }

    /** POST /reinitialiser-mot-de-passe : enregistre le nouveau mot de passe. */
    public function reset(): void
    {
        csrf_check();
        Flight::response()->header('Referrer-Policy', 'no-referrer');

        $token = $this->input('jeton');
        $password = $this->input('password', false);
        $confirm = $this->input('password_confirm', false);
        $resets = new PasswordResetModel(Flight::db());
        $check = $resets->check($token);

        if ($check['status'] !== 'ok') {
            Flight::response()->status(400);
            render('auth/reset', ['title' => 'Nouveau mot de passe', 'linkError' => self::RESET_ERRORS[$check['status']], 'token' => '', 'errors' => []]);
            return;
        }

        $errors = $this->model()->validateNewPassword($password, $confirm);
        if ($errors !== []) {
            // Le jeton reste dans la session (jamais les mots de passe), pas dans l'adresse de redirection.
            form_error_redirect('/reinitialiser-mot-de-passe', ['jeton' => $token], $errors);
            return;
        }

        if (!$resets->resetPassword($check['reset'], $password)) {
            Flight::response()->status(400);
            render('auth/reset', ['title' => 'Nouveau mot de passe', 'linkError' => self::RESET_ERRORS['utilise'], 'token' => '', 'errors' => []]);
            return;
        }

        forget_form_errors('/reinitialiser-mot-de-passe');
        flash('success', 'Votre mot de passe a été changé. Vous pouvez maintenant vous connecter.');
        Flight::redirect('/connexion', 303);
    }

    /** GET /inscription */
    public function showRegister(): void
    {
        $state = form_error_state('/inscription');
        render('auth/register', ['title' => 'Inscription', 'data' => $state['data'] ?? [], 'errors' => $state['errors'] ?? []]);
    }

    /** POST /inscription */
    public function register(): void
    {
        csrf_check();

        // Seuls ces champs sont lus : un champ « role » envoyé par le navigateur est ignoré.
        $data = [
            'name'             => $this->input('name'),
            'email'            => $this->input('email'),
            'password'         => $this->input('password', false),
            'password_confirm' => $this->input('password_confirm', false),
        ];

        $model = $this->model();
        $errors = $model->validateRegistration($data);
        if ($errors !== []) {
            // On ne renvoie jamais les mots de passe dans la page.
            form_error_redirect('/inscription', ['name' => $data['name'], 'email' => $data['email']], $errors);
            return;
        }

        $id = $model->create($data['name'], $data['email'], $data['password']);
        self::sendVerificationLink($id, $data['email']);
        login_user($id);
        forget_form_errors('/inscription');
        flash('success', 'Votre compte a été créé. Un lien de vérification a été envoyé à ' . $data['email'] . ' : ouvrez-le pour confirmer votre adresse.');
        Flight::redirect('/verification-email', 303);
    }

    /** Crée un lien de vérification pour cette adresse et l'envoie (envoi simulé). */
    public static function sendVerificationLink(int $userId, string $email): void
    {
        $token = (new EmailVerificationModel(Flight::db()))->create($userId, $email);
        $link = Flight::get('app.url') . '/verifier-email?jeton=' . $token;
        send_mail($email, 'VetCare : confirmez votre adresse e-mail',
            "Bonjour,\n\nPour confirmer que cette adresse est bien la vôtre, ouvrez ce lien :\n$link\n\n"
            . 'Ce lien ne fonctionne qu\'une fois et expire dans ' . EmailVerificationModel::LIFETIME_HOURS . " heures.\n"
            . "Si vous n'avez pas créé de compte VetCare, ignorez ce message.");
    }

    /** GET /verification-email : page affichée tant que l'adresse n'est pas confirmée. */
    public function showVerificationNeeded(): void
    {
        if (email_verified()) {
            Flight::redirect('/clients', 303);
            return;
        }
        render('auth/verification-needed', ['title' => 'Vérifiez votre adresse e-mail', 'email' => current_user()['email']]);
    }

    /** POST /verification-email/renvoyer : envoie un nouveau lien (3 au plus par 15 minutes). */
    public function resendVerification(): void
    {
        csrf_check();
        $user = current_user();
        if (email_verified()) {
            Flight::redirect('/clients', 303);
            return;
        }
        if ((new EmailVerificationModel(Flight::db()))->tooManyRequests((int) $user['id'])) {
            flash('error', 'Vous avez déjà demandé ' . EmailVerificationModel::MAX_REQUESTS . ' liens en '
                . EmailVerificationModel::WINDOW_MINUTES . ' minutes. Attendez quelques minutes, puis réessayez.');
        } else {
            self::sendVerificationLink((int) $user['id'], $user['email']);
            flash('success', 'Un nouveau lien de vérification a été envoyé à ' . $user['email'] . '.');
        }
        Flight::redirect('/verification-email', 303);
    }

    /** Messages affichés quand un lien de vérification ne peut pas servir. */
    private const VERIFY_ERRORS = [
        'inconnu' => "Ce lien de vérification n'est pas valide. Vérifiez que vous avez copié l'adresse en entier.",
        'expire'  => 'Ce lien de vérification a expiré : il ne reste valable que ' . EmailVerificationModel::LIFETIME_HOURS . ' heures.',
        'utilise' => 'Ce lien de vérification a déjà servi.',
        'prise'   => 'Cette adresse e-mail est déjà utilisée par un autre compte.',
    ];

    /** GET /verifier-email?jeton=… : confirme l'adresse e-mail. */
    public function verifyEmail(): void
    {
        Flight::response()->header('Referrer-Policy', 'no-referrer');
        $token = Flight::request()->query['jeton'] ?? '';
        $verifications = new EmailVerificationModel(Flight::db());
        $check = $verifications->check(is_string($token) ? $token : '');
        $status = $check['status'] === 'ok' ? $verifications->confirm($check['verification']) : $check['status'];

        if ($status !== 'ok') {
            Flight::response()->status(400);
            render('auth/verify', ['title' => 'Vérification de l\'adresse e-mail', 'error' => self::VERIFY_ERRORS[$status]]);
            return;
        }
        flash('success', 'Votre adresse e-mail ' . $check['verification']['email'] . ' est confirmée.');
        Flight::redirect(current_user() !== null ? '/clients' : '/connexion', 303);
    }

    /** POST /deconnexion */
    public function logout(): void
    {
        csrf_check();
        logout_user();
        flash('success', 'Vous êtes déconnecté.');
        Flight::redirect('/connexion', 303);
    }
}
