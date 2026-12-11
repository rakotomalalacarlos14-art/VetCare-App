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
        render('profile/edit', [
            'title'          => 'Mon profil',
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

    /** POST /profil : modification du nom et de l'e-mail. */
    public function update(): void
    {
        csrf_check();
        $user = current_user();

        // Seuls ces deux champs sont lus : un champ « role » envoyé par le navigateur est ignoré.
        $data = [
            'name'  => $this->input('name'),
            'email' => $this->input('email'),
        ];

        $model = $this->model();
        $errors = $model->validateProfile((int) $user['id'], $data);
        if ($errors !== []) {
            form_error_redirect('/profil', $data, ['profile' => $errors]);
            return;
        }

        $model->updateProfile((int) $user['id'], $data['name'], $data['email']);
        forget_form_errors('/profil');
        flash('success', 'Votre profil a été mis à jour.');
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
}
