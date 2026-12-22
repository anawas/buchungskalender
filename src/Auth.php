<?php

declare(strict_types=1);

final class Auth
{
    public static function findById(int $id): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $statement = Database::connection()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $statement->execute(['email' => strtolower(trim($email))]);
        $user = $statement->fetch();

        return $user ?: null;
    }

    public static function register(string $email, string $password): void
    {
        $email = strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Bitte geben Sie eine gültige E-Mail-Adresse ein.');
        }

        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Das Passwort muss mindestens 8 Zeichen lang sein.');
        }

        if (self::findByEmail($email) !== null) {
            throw new InvalidArgumentException('Für diese E-Mail-Adresse existiert bereits ein Konto.');
        }

        $statement = Database::connection()->prepare(
            'INSERT INTO users (email, password_hash, role, status) VALUES (:email, :password_hash, "user", "pending")'
        );
        $statement->execute([
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    }

    public static function login(string $email, string $password): array
    {
        $user = self::findByEmail($email);
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            throw new InvalidArgumentException('E-Mail-Adresse oder Passwort ist falsch.');
        }

        if ($user['status'] === 'pending') {
            throw new InvalidArgumentException('Ihr Konto wartet noch auf die Freigabe durch einen Administrator.');
        }

        if ($user['status'] === 'rejected') {
            throw new InvalidArgumentException('Ihr Konto wurde nicht freigegeben.');
        }

        $_SESSION['user_id'] = (int) $user['id'];
        session_regenerate_id(true);

        return $user;
    }

    public static function logout(): void
    {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
    }

    public static function pendingUsers(): array
    {
        return Database::connection()
            ->query('SELECT id, email, created_at FROM users WHERE status = "pending" ORDER BY created_at ASC')
            ->fetchAll();
    }

    public static function allUsers(): array
    {
        return Database::connection()
            ->query(
                'SELECT u.id, u.email, u.role, u.status, u.created_at, COUNT(b.id) AS booking_count
                 FROM users u
                 LEFT JOIN bookings b ON b.user_id = u.id
                 GROUP BY u.id, u.email, u.role, u.status, u.created_at
                 ORDER BY u.email ASC'
            )
            ->fetchAll();
    }

    /**
     * Deletes a user together with all of their bookings.
     *
     * @return array{email: string, bookings: int}
     */
    public static function deleteUser(int $userId, int $actingAdminId): array
    {
        if ($userId === $actingAdminId) {
            throw new InvalidArgumentException('Sie können Ihr eigenes Konto nicht löschen.');
        }

        $user = self::findById($userId);
        if ($user === null) {
            throw new InvalidArgumentException('Dieser Benutzer wurde nicht gefunden.');
        }

        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $bookings = $pdo->prepare('DELETE FROM bookings WHERE user_id = :user_id');
            $bookings->execute(['user_id' => $userId]);

            $pdo->prepare('DELETE FROM users WHERE id = :id')->execute(['id' => $userId]);

            $pdo->commit();
        } catch (Throwable $exception) {
            $pdo->rollBack();
            throw $exception;
        }

        return ['email' => (string) $user['email'], 'bookings' => $bookings->rowCount()];
    }

    public static function setApprovalStatus(int $userId, string $status): void
    {
        if (!in_array($status, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Ungültiger Freigabestatus.');
        }

        $approvedAtSql = $status === 'approved' ? ', approved_at = NOW()' : '';
        $statement = Database::connection()->prepare(
            'UPDATE users SET status = :status' . $approvedAtSql . ' WHERE id = :id AND role = "user"'
        );
        $statement->execute(['id' => $userId, 'status' => $status]);
    }
}
