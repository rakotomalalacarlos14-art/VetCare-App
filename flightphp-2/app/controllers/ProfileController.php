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
    private function renderPage(array $profile, array $profileErrors = []): void
    {
        render('profile/edit', [
            'title'         => 'Mon profil',
            'profile'       => $profile,
            'profileErrors' => $profileErrors,
        ]);
    }

    /** GET /profil */
    public function show(): void
    {
        $this->renderPage(current_user());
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
            Flight::response()->status(422);
            $this->renderPage($data + $user, $errors);
            return;
        }

        $model->updateProfile((int) $user['id'], $data['name'], $data['email']);
        flash('success', 'Votre profil a été mis à jour.');
        Flight::redirect('/profil', 303);
    }
}
