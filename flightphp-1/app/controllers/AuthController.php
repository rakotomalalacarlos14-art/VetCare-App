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
        render('auth/login', ['title' => 'Connexion', 'email' => '', 'error' => null]);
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
            Flight::response()->status(401);
            render('auth/login', [
                'title' => 'Connexion',
                'email' => $email,
                'error' => 'E-mail ou mot de passe incorrect.',
            ]);
            return;
        }

        login_user((int) $user['id']);
        flash('success', 'Vous êtes connecté.');
        Flight::redirect('/clients', 303);
    }

    /** GET /inscription */
    public function showRegister(): void
    {
        render('auth/register', ['title' => 'Inscription', 'data' => [], 'errors' => []]);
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
            Flight::response()->status(422);
            // On ne renvoie jamais les mots de passe dans la page.
            render('auth/register', [
                'title'  => 'Inscription',
                'data'   => ['name' => $data['name'], 'email' => $data['email']],
                'errors' => $errors,
            ]);
            return;
        }

        $id = $model->create($data['name'], $data['email'], $data['password']);
        login_user($id);
        flash('success', 'Votre compte a été créé. Bienvenue !');
        Flight::redirect('/clients', 303);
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
