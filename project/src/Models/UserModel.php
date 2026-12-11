<?php

declare(strict_types=1);

namespace App\Models;

use PDO;

class UserModel
{
    public function __construct(private PDO $pdo) {}

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, display_name, password_hash, created_at
            FROM users
            WHERE username = ?
            LIMIT 1
        ");
        $stmt->execute([trim($username)]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT id, username, display_name, password_hash, created_at
            FROM users
            WHERE id = ?
            LIMIT 1
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function validateRegistration(array $input): array
    {
        $errors = [];

        $username = trim((string) ($input['username'] ?? ''));
        $displayName = trim((string) ($input['display_name'] ?? ''));
        $password = (string) ($input['password'] ?? '');
        $passwordConfirm = (string) ($input['password_confirm'] ?? '');

        if ($username === '') {
            $errors['username'] = 'Username is required.';
        } elseif (strlen($username) < 3 || strlen($username) > 50) {
            $errors['username'] = 'Username must be between 3 and 50 characters.';
        }

        if ($displayName === '') {
            $errors['display_name'] = 'Display name is required.';
        } elseif (strlen($displayName) > 100) {
            $errors['display_name'] = 'Display name must be 100 characters or fewer.';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required.';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        }

        if ($passwordConfirm === '') {
            $errors['password_confirm'] = 'Please confirm your password.';
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }

        return $errors;
    }

    public function create(string $username, string $displayName, string $plainPassword): int
    {
        $passwordHash = password_hash($plainPassword, PASSWORD_DEFAULT);

        $stmt = $this->pdo->prepare("
            INSERT INTO users (username, display_name, password_hash)
            VALUES (?, ?, ?)
        ");
        $stmt->execute([
            trim($username),
            trim($displayName),
            $passwordHash,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    public function authenticate(string $username, string $plainPassword): ?array
    {
        $user = $this->findByUsername($username);
        if (!$user || empty($user['password_hash'])) {
            return null;
        }

        if (!password_verify($plainPassword, (string) $user['password_hash'])) {
            return null;
        }

        unset($user['password_hash']);
        return $user;
    }
}