<?php
namespace App\Models;

use App\Core\Model;

class User extends Model
{
    private const PROFILE_COLUMNS = 'id, name, email, phone, alternate_phone, role, created_at';

    public function findByEmail(string $email): ?array
    {
        return $this->one(
            'SELECT id, name, email, password_hash, role FROM users WHERE email = ? LIMIT 1',
            [$email]
        );
    }

    public function findById(int $id): ?array
    {
        return $this->one(
            'SELECT ' . self::PROFILE_COLUMNS . ' FROM users WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /** Like findById but includes the password hash — for verifying a login. */
    public function findAuthById(int $id): ?array
    {
        return $this->one(
            'SELECT id, name, email, password_hash, role FROM users WHERE id = ? LIMIT 1',
            [$id]
        );
    }

    /** True if an account already uses this email (optionally excluding one user, for edits). */
    public function emailExists(string $email, int $excludeId = 0): bool
    {
        if ($excludeId > 0) {
            return $this->one('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1', [$email, $excludeId]) !== null;
        }
        return $this->one('SELECT id FROM users WHERE email = ? LIMIT 1', [$email]) !== null;
    }

    /** Create an admin account. */
    public function create(string $name, string $email, string $plainPassword, string $phone = ''): int
    {
        $this->run(
            "INSERT INTO users (name, email, password_hash, role, phone) VALUES (?, ?, ?, 'admin', ?)",
            [$name, $email, password_hash($plainPassword, PASSWORD_DEFAULT), $phone !== '' ? $phone : null]
        );
        return (int) $this->db->lastInsertId();
    }

    /** My Account page: only name, email and phone numbers; every other column is left untouched. */
    public function updateBasicProfile(int $id, array $p): void
    {
        $this->run(
            'UPDATE users SET name = ?, email = ?, phone = ?, alternate_phone = ? WHERE id = ?',
            [$p['name'] ?? '', $p['email'] ?? '', $p['phone'] ?? null, $p['alternate_phone'] ?? null, $id]
        );
    }

    /** Replace a user's password with a new securely hashed one. */
    public function updatePassword(int $id, string $plainPassword): void
    {
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);
        $this->run('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $id]);
    }
}
