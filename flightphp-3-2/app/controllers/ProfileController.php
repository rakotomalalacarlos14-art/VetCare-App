<?php
// Page « Mon profil » : l'utilisateur connecté modifie SES informations.
// L'id du compte vient toujours de la session (current_user), jamais du formulaire :
// impossible de modifier le profil de quelqu'un d'autre.

declare(strict_types=1);

class ProfileController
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

    /** Affiche la page profil (avec d'éventuelles erreurs). */
    private function renderPage(array $profile, array $profileErrors = [], array $passwordErrors = []): void
    {
        $user = current_user();
        render('profile/edit', [
            'title'          => 'Mon profil',
            'pendingEmail'   => (new EmailVerificationModel(Flight::db()))->pendingChange((int) $user['id'], $user['email']),
            'profile'        => $profile,
            'profileErrors'  => $profileErrors,
            'passwordErrors' => $passwordErrors,
        ]);
    }

    /** GET /profil */
    public function show(): void
    {
        $state = form_error_state('/profil');
        $this->renderPage(($state['data'] ?? []) + current_user(), $state['errors']['profile'] ?? [], $state['errors']['password'] ?? []);
    }

    /**
     * POST /profil : modification du nom et de l'e-mail.
     * Le nom change tout de suite. Une nouvelle adresse e-mail demande le mot de passe actuel,
     * puis n'est enregistrée qu'après un clic sur le lien envoyé à cette adresse :
     * l'ancienne reste active jusque-là, et elle reçoit un avertissement.
     */
    public function update(): void
    {
        csrf_check();
        $user = current_user();
        $id = (int) $user['id'];

        // Seuls ces champs sont lus : un champ « role » envoyé par le navigateur est ignoré.
        $data = [
            'name'  => $this->input('name'),
            'email' => $this->input('email'),
        ];
        $currentPassword = $this->input('current_password_email', false);
        $emailChanged = mb_strtolower($data['email']) !== mb_strtolower($user['email']);

        $model = $this->model();
        $verifications = new EmailVerificationModel(Flight::db());
        $errors = $model->validateProfile($id, $data);
        if ($emailChanged && !isset($errors['email'])) {
            if (!$model->passwordMatches($id, $currentPassword)) {
                $errors['current_password_email'] = 'Pour changer d\'adresse e-mail, saisissez votre mot de passe actuel.';
            } elseif ($verifications->tooManyRequests($id)) {
                $errors['email'] = 'Vous avez déjà demandé ' . EmailVerificationModel::MAX_REQUESTS . ' liens en '
                    . EmailVerificationModel::WINDOW_MINUTES . ' minutes. Attendez quelques minutes, puis réessayez.';
            }
        }
        if ($errors !== []) {
            // Le mot de passe saisi n'est jamais renvoyé dans la page.
            form_error_redirect('/profil', $data, ['profile' => $errors]);
            return;
        }

        $model->updateName($id, $data['name']);
        forget_form_errors('/profil');
        if (!$emailChanged) {
            flash('success', 'Votre profil a été mis à jour.');
            Flight::redirect('/profil', 303);
            return;
        }

        AuthController::sendVerificationLink($id, $data['email']);
        send_mail($user['email'], 'VetCare : demande de changement d\'adresse e-mail',
            "Bonjour,\n\nUne demande a été faite pour remplacer l'adresse de votre compte VetCare par : {$data['email']}.\n"
            . "Votre adresse actuelle reste active tant que la nouvelle n'est pas confirmée.\n\n"
            . "Si ce n'est pas vous, connectez-vous et changez votre mot de passe.");
        flash('success', 'Un lien de confirmation a été envoyé à ' . $data['email'] . '. Votre adresse reste '
            . $user['email'] . ' tant que vous n\'avez pas ouvert ce lien.');
        Flight::redirect('/profil', 303);
    }

    /** POST /profil/mot-de-passe : changement du mot de passe avec saisie de l'ancien. */
    public function updatePassword(): void
    {
        csrf_check();
        $user = current_user();

        // Les mots de passe ne sont pas « nettoyés » (trim) : un espace peut en faire partie.
        $data = [
            'current_password'     => $this->input('current_password', false),
            'new_password'         => $this->input('new_password', false),
            'new_password_confirm' => $this->input('new_password_confirm', false),
        ];

        $model = $this->model();
        $errors = $model->validatePasswordChange((int) $user['id'], $data);
        if ($errors !== []) {
            // Les mots de passe ne sont jamais renvoyés dans la page.
            form_error_redirect('/profil', [], ['password' => $errors]);
            return;
        }

        $model->updatePassword((int) $user['id'], $data['new_password']);
        forget_form_errors('/profil');
        // Nouvel identifiant de session après un changement sensible.
        session_regenerate_id(true);
        flash('success', 'Votre mot de passe a été modifié.');
        Flight::redirect('/profil', 303);
    }

    /** GET /profil/preferences : langue et notifications, lues dans la base. */
    public function showPreferences(): void
    {
        $user = current_user();
        $state = form_error_state('/profil/preferences');
        render('profile/preferences', [
            'title'       => t('prefs.title'),
            'preferences' => ($state['data'] ?? []) + (new UserPreferenceModel(Flight::db()))->find((int) $user['id']),
            'errors'      => $state['errors'] ?? [],
        ]);
    }

    /**
     * POST /profil/preferences : enregistre les choix dans la base (pas dans un cookie),
     * pour les retrouver depuis un autre navigateur. Le compte vient de la session.
     */
    public function updatePreferences(): void
    {
        csrf_check();
        $user = current_user();
        $locale = $this->input('locale');
        // Case à cocher : envoyée avec la valeur « 1 » si cochée, absente sinon.
        // Les notifications (alertes du tableau de bord) ne concernent que le gestionnaire et l'administrateur :
        // pour un autre rôle, la valeur enregistrée est gardée telle quelle.
        $notifications = can('gestionnaire')
            ? ($_POST['notifications'] ?? '') === '1'
            : (new UserPreferenceModel(Flight::db()))->find((int) $user['id'])['notifications'];

        if (!isset(UserPreferenceModel::LOCALES[$locale])) {
            form_error_redirect('/profil/preferences', ['notifications' => $notifications],
                ['locale' => t('prefs.error_locale')]);
            return;
        }

        (new UserPreferenceModel(Flight::db()))->save((int) $user['id'], $locale, $notifications);
        forget_form_errors('/profil/preferences');
        // Message dans la langue qui vient d'être choisie.
        flash('success', t('prefs.saved', [], $locale));
        Flight::redirect('/profil/preferences', 303);
    }
}
