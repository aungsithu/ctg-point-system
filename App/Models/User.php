<?php
namespace App\Models;

use App\Core\Database;

class User
{
    public static function findByUsernameOrEmail(string $value): ?array
    {
        return Database::fetch(
            'SELECT * FROM users WHERE (username = :u OR email = :e) LIMIT 1',
            [':u' => $value, ':e' => $value]
        );  
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM users WHERE id = :id', [':id' => $id]);
    }

    public static function all(): array
    {
        return Database::fetchAll('SELECT id, username, email, full_name, role, is_active, last_login_at, created_at FROM users ORDER BY id ASC');
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO users (username, email, password_hash, full_name, role, is_active)
             VALUES (:u, :e, :p, :n, :r, :a)',
            [
                ':u' => $data['username'],
                ':e' => $data['email'],
                ':p' => password_hash($data['password'], PASSWORD_DEFAULT),
                ':n' => $data['full_name'],
                ':r' => $data['role'],
                ':a' => $data['is_active'] ?? 1,
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        $fields = [];
        $params = [':id' => $id];
        foreach (['username', 'email', 'full_name', 'role', 'is_active'] as $f) {
            if (array_key_exists($f, $data)) {
                $fields[] = "$f = :$f";
                $params[":$f"] = $data[$f];
            }
        }
        if (!empty($data['password'])) {
            $fields[] = 'password_hash = :p';
            $params[':p'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }
        if (!$fields) return;
        Database::execute('UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id', $params);
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM users WHERE id = :id', [':id' => $id]);
    }

    public static function touchLastLogin(int $id): void
    {
        Database::execute('UPDATE users SET last_login_at = NOW() WHERE id = :id', [':id' => $id]);
    }

    public static function existsUsername(string $username, ?int $excludeId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE username = :u';
        $p = [':u' => $username];
        if ($excludeId) { $sql .= ' AND id != :id'; $p[':id'] = $excludeId; }
        return Database::fetch($sql, $p) !== null;
    }
}
