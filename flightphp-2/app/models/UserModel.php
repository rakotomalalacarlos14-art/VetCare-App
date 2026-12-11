<?php
// Accès à la table users (comptes de connexion).

declare(strict_types=1);

class UserModel
{
    public function __construct(private PDO $db)
    {
    }

    /** Un utilisateur par son id (sans le hash du mot de passe), ou null. */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, role FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    /** Un utilisateur par son e-mail, avec le hash (utilisé uniquement pour la connexion). */
    public function findByEmailForLogin(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, password_hash FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    /** Vérifie le formulaire d'inscription. Retourne les erreurs par champ (vide = valide). */
    public function validateRegistration(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > 100) {
            $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($data['email'] === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        } elseif ($this->emailExists($data['email'])) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (mb_strlen($data['password']) < 8) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($data['password_confirm'] !== $data['password']) {
            $errors['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        return $errors;
    }

    /**
     * Vérifie le formulaire de profil (nom et e-mail).
     * L'e-mail peut rester le même ; il ne doit pas appartenir à un AUTRE compte.
     */
    public function validateProfile(int $id, array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > 100) {
            $errors['name'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($data['email'] === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        } else {
            $stmt = $this->db->prepare('SELECT 1 FROM users WHERE email = :email AND id <> :id');
            $stmt->execute([':email' => $data['email'], ':id' => $id]);
            if ($stmt->fetchColumn() !== false) {
                $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
            }
        }

        return $errors;
    }

    /**
     * Modifie le nom et l'e-mail d'un compte.
     * La requête ne touche JAMAIS à la colonne role : le profil ne peut pas changer le rôle.
     */
    public function updateProfile(int $id, string $name, string $email): void
    {
        $stmt = $this->db->prepare('UPDATE users SET name = :name, email = :email WHERE id = :id');
        $stmt->execute([':name' => $name, ':email' => $email, ':id' => $id]);
    }

    /**
     * Vérifie le formulaire de changement de mot de passe.
     * L'ancien mot de passe doit être correct : quelqu'un qui trouve une session
     * ouverte ne peut pas changer le mot de passe sans le connaître.
     */
    public function validatePasswordChange(int $id, array $data): array
    {
        $errors = [];

        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $hash = (string) $stmt->fetchColumn();

        if ($data['current_password'] === '' || !password_verify($data['current_password'], $hash)) {
            $errors['current_password'] = "L'ancien mot de passe est incorrect.";
        }

        if (mb_strlen($data['new_password']) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($data['new_password'] === $data['current_password']) {
            $errors['new_password'] = "Le nouveau mot de passe doit être différent de l'ancien.";
        }

        if ($data['new_password_confirm'] !== $data['new_password']) {
            $errors['new_password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }

        return $errors;
    }

    /** Enregistre un nouveau mot de passe (haché, jamais en clair). */
    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => password_hash($password, PASSWORD_DEFAULT), ':id' => $id]);
    }

    /**
     * Crée un compte. Le rôle est TOUJOURS « utilisateur » :
     * il n'est jamais lu dans le formulaire (seul un administrateur pourra le changer).
     */
    public function create(string $name, string $email, string $password): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO users (name, email, password_hash, role)
             VALUES (:name, :email, :hash, 'utilisateur')"
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':hash'  => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return (int) $this->db->lastInsertId();
    }
}
