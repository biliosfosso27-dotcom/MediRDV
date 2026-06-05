<?php
declare(strict_types=1);

class User
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function find(int $id): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE id = ?');
        $s->execute([$id]);
        return $s->fetch() ?: null;
    }

    public function findByEmail(string $email): ?array
    {
        $s = $this->db->prepare('SELECT * FROM users WHERE email = ?');
        $s->execute([$email]);
        return $s->fetch() ?: null;
    }

    public function create(array $data): int
    {
        $s = $this->db->prepare('
            INSERT INTO users (email, password, role, nom, prenom, telephone, actif)
            VALUES (:email, :password, :role, :nom, :prenom, :telephone, :actif)
        ');
        $s->execute([
            'email'     => $data['email'],
            'password'  => $data['password'],
            'role'      => $data['role'],
            'nom'       => $data['nom'],
            'prenom'    => $data['prenom'],
            'telephone' => $data['telephone'] ?? null,
            'actif'     => $data['actif'] ?? 1,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $allowed = ['nom', 'prenom', 'telephone', 'photo', 'actif'];
        $set = [];
        $params = [];
        foreach ($allowed as $col) {
            if (array_key_exists($col, $data)) {
                $set[]        = "$col = :$col";
                $params[$col] = $data[$col];
            }
        }
        if (!$set) return;
        $params['id'] = $id;
        $this->db->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE id = :id')
                 ->execute($params);
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash, $id]);
    }

    public function setActif(int $id, int $actif): void
    {
        $this->db->prepare('UPDATE users SET actif = ? WHERE id = ?')->execute([$actif, $id]);
    }

    public function countByRole(string $role): int
    {
        $s = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = ? AND actif = 1');
        $s->execute([$role]);
        return (int)$s->fetchColumn();
    }

    public function recent(string $role, int $limit = 5): array
    {
        $s = $this->db->prepare(
            'SELECT * FROM users WHERE role = ? ORDER BY created_at DESC LIMIT ?'
        );
        $s->execute([$role, $limit]);
        return $s->fetchAll();
    }

    public function listByRole(string $role, string $q = ''): array
    {
        $sql = 'SELECT * FROM users WHERE role = :role';
        $params = ['role' => $role];
        if ($q) {
            $sql .= ' AND (nom LIKE :q OR prenom LIKE :q OR email LIKE :q)';
            $params['q'] = '%' . $q . '%';
        }
        $sql .= ' ORDER BY nom, prenom';
        $s = $this->db->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    // ---- Reset password --------------------------------------------------

    public function createResetToken(int $userId, string $token, string $expiresAt): void
    {
        $this->db->prepare('
            INSERT INTO password_resets (user_id, token, expires_at)
            VALUES (?, ?, ?)
        ')->execute([$userId, $token, $expiresAt]);
    }

    public function validResetToken(string $token): bool
    {
        $s = $this->db->prepare(
            'SELECT id FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0'
        );
        $s->execute([$token]);
        return (bool)$s->fetch();
    }

    public function consumeResetToken(string $token): ?int
    {
        $s = $this->db->prepare(
            'SELECT user_id FROM password_resets WHERE token = ? AND expires_at > NOW() AND used = 0'
        );
        $s->execute([$token]);
        $row = $s->fetch();
        if (!$row) return null;

        $this->db->prepare('UPDATE password_resets SET used = 1 WHERE token = ?')->execute([$token]);
        return (int)$row['user_id'];
    }

    // ---- Brute-force protection ------------------------------------------

    public function isLockedOut(string $email, string $ip): bool
    {
        $s = $this->db->prepare('
            SELECT bloque_jusqu FROM login_attempts
            WHERE email = ? AND ip = ? AND bloque_jusqu > NOW()
        ');
        $s->execute([$email, $ip]);
        return (bool)$s->fetch();
    }

    public function recordFailedAttempt(string $email, string $ip): void
    {
        // On passe tout en named params pour éviter le mix positional/named
        $max     = LOGIN_MAX_ATTEMPTS;
        $minutes = LOGIN_LOCKOUT_MIN;
        $this->db->prepare("
            INSERT INTO login_attempts (email, ip, tentatives)
            VALUES (:email, :ip, 1)
            ON DUPLICATE KEY UPDATE
                tentatives    = tentatives + 1,
                bloque_jusqu  = IF(tentatives + 1 >= {$max},
                                   DATE_ADD(NOW(), INTERVAL {$minutes} MINUTE),
                                   bloque_jusqu),
                updated_at    = NOW()
        ")->execute(['email' => $email, 'ip' => $ip]);
    }

    public function resetAttempts(string $email, string $ip): void
    {
        $this->db->prepare(
            'DELETE FROM login_attempts WHERE email = ? AND ip = ?'
        )->execute([$email, $ip]);
    }
}
