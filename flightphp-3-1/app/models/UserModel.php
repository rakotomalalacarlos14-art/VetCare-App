<?php
// Accès à la table users (comptes de connexion).

declare(strict_types=1);

require_once __DIR__ . '/AuditLogModel.php';

class UserModel
{
    /**
     * Limites communes au serveur et aux formulaires (attributs minlength / maxlength).
     * PASSWORD_MAX : l'algorithme bcrypt (password_hash) n'utilise que les 72 premiers octets.
     * Au-delà, la fin du mot de passe serait ignorée sans prévenir : on refuse plutôt.
     */
    public const NAME_MAX = 100;
    public const EMAIL_MAX = 254;
    public const PASSWORD_MIN = 8;
    public const PASSWORD_MAX = 72;

    public function __construct(private PDO $db)
    {
    }

    /** Change un rôle depuis un outil d'administration ; le profil n'appelle jamais cette méthode. */
    public function changeRole(int $targetId, string $role, int $actorId): bool
    {
        if (!in_array($role, ['utilisateur', 'gestionnaire', 'administrateur'], true)) {
            throw new RuntimeException('Rôle invalide.', 422);
        }
        $this->db->beginTransaction();
        try {
            // Le rôle de l'acteur est relu en base, pas reçu comme une valeur de formulaire.
            $actor = $this->findById($actorId);
            if ($actor === null || $actor['role'] !== 'administrateur') {
                throw new RuntimeException('Changement de rôle réservé à l’administrateur.', 403);
            }
            $target = $this->findById($targetId);
            if ($target === null) throw new RuntimeException('Compte introuvable.', 404);
            if ($target['role'] === $role) {
                $this->db->commit();
                return false;
            }
            if ($target['role'] === 'administrateur' && (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'administrateur'")->fetchColumn() <= 1) {
                throw new RuntimeException('Le dernier administrateur doit conserver son rôle.', 409);
            }
            $this->db->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$role, $targetId]);
            (new AuditLogModel($this->db))->record('role_changed', $actorId, 'users', $targetId);
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /** Un utilisateur par son id (sans le hash du mot de passe), ou null. */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, name, email, role, email_verified_at FROM users WHERE id = :id');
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

    /** Règles communes à tout nouveau mot de passe : au moins 8 caractères, au plus 72 octets. */
    private function passwordRules(string $field, string $password): array
    {
        if (mb_strlen($password) < self::PASSWORD_MIN) {
            return [$field => 'Le mot de passe doit contenir au moins ' . self::PASSWORD_MIN . ' caractères.'];
        }
        if (strlen($password) > self::PASSWORD_MAX) {
            return [$field => 'Le mot de passe ne doit pas dépasser ' . self::PASSWORD_MAX . ' caractères.'];
        }
        return [];
    }

    /** Nouveau mot de passe saisi deux fois (page « mot de passe oublié »). */
    public function validateNewPassword(string $password, string $confirm): array
    {
        $errors = $this->passwordRules('password', $password);
        if ($confirm !== $password) {
            $errors['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
        }
        return $errors;
    }

    /** Vérifie le formulaire d'inscription. Retourne les erreurs par champ (vide = valide). */
    public function validateRegistration(array $data): array
    {
        $errors = [];

        if ($data['name'] === '') {
            $errors['name'] = 'Le nom est obligatoire.';
        } elseif (mb_strlen($data['name']) > self::NAME_MAX) {
            $errors['name'] = 'Le nom ne doit pas dépasser ' . self::NAME_MAX . ' caractères.';
        }

        if ($data['email'] === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (mb_strlen($data['email']) > self::EMAIL_MAX) {
            $errors['email'] = "L'adresse e-mail ne doit pas dépasser " . self::EMAIL_MAX . ' caractères.';
        } elseif (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Veuillez saisir une adresse e-mail valide.';
        } elseif ($this->emailExists($data['email'])) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        $errors += $this->passwordRules('password', $data['password']);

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
        } elseif (mb_strlen($data['name']) > self::NAME_MAX) {
            $errors['name'] = 'Le nom ne doit pas dépasser ' . self::NAME_MAX . ' caractères.';
        }

        if ($data['email'] === '') {
            $errors['email'] = "L'adresse e-mail est obligatoire.";
        } elseif (mb_strlen($data['email']) > self::EMAIL_MAX) {
            $errors['email'] = "L'adresse e-mail ne doit pas dépasser " . self::EMAIL_MAX . ' caractères.';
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

    /** Vrai si $password est le mot de passe actuel du compte. */
    public function passwordMatches(int $id, string $password): bool
    {
        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $password !== '' && password_verify($password, (string) $stmt->fetchColumn());
    }

    /** Modifie seulement le nom (l'adresse e-mail change après confirmation, voir EmailVerificationModel). */
    public function updateName(int $id, string $name): void
    {
        $stmt = $this->db->prepare('UPDATE users SET name = :name WHERE id = :id');
        $stmt->execute([':name' => $name, ':id' => $id]);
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

        $errors += $this->passwordRules('new_password', $data['new_password']);
        if (!isset($errors['new_password']) && $data['new_password'] === $data['current_password']) {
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
