<?php

declare(strict_types=1);

/**
 * STUDYBRIDGE - User & Profile Model
 * Handles user accounts, authentication verification, profiles, and password resets.
 */
class User extends Model
{
    protected string $table = 'users';

    /**
     * Find a user with their profile details by email address.
     */
    public function findByEmail(string $email): ?array
    {
        $sql = 'SELECT u.*, p.first_name, p.last_name, p.student_or_employee_id,
                       p.department, p.bio, p.phone, p.avatar_path
                FROM users u
                LEFT JOIN user_profiles p ON p.user_id = u.id
                WHERE u.email = :email
                LIMIT 1';

        return $this->db->fetch($sql, ['email' => strtolower(trim($email))]);
    }

    /**
     * Find a user with their profile details by user ID.
     */
    public function findWithProfile(int $userId): ?array
    {
        $sql = 'SELECT u.id, u.email, u.role, u.status, u.last_login_at, u.created_at, u.updated_at,
                       p.first_name, p.last_name, p.student_or_employee_id,
                       p.department, p.bio, p.phone, p.avatar_path
                FROM users u
                LEFT JOIN user_profiles p ON p.user_id = u.id
                WHERE u.id = :id
                LIMIT 1';

        return $this->db->fetch($sql, ['id' => $userId]);
    }

    /**
     * Check if an email address is already registered.
     */
    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        $sql = 'SELECT id FROM users WHERE email = :email';
        $params = ['email' => strtolower(trim($email))];

        if ($excludeUserId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params['exclude_id'] = $excludeUserId;
        }

        $sql .= ' LIMIT 1';
        return $this->db->fetch($sql, $params) !== null;
    }

    /**
     * Check if a student or employee ID number is already registered.
     */
    public function idNumberExists(string $idNumber, ?int $excludeUserId = null): bool
    {
        $trimmed = trim($idNumber);
        if ($trimmed === '') {
            return false;
        }

        $sql = 'SELECT id FROM user_profiles WHERE student_or_employee_id = :id_number';
        $params = ['id_number' => $trimmed];

        if ($excludeUserId !== null) {
            $sql .= ' AND user_id != :exclude_user_id';
            $params['exclude_user_id'] = $excludeUserId;
        }

        $sql .= ' LIMIT 1';
        return $this->db->fetch($sql, $params) !== null;
    }

    /**
     * Create a new user account and linked user_profiles record atomically.
     */
    public function createWithProfile(array $data): int
    {
        $this->beginTransaction();

        try {
            $passwordHash = password_hash((string) $data['password'], PASSWORD_DEFAULT);

            $this->db->execute(
                'INSERT INTO users (email, password_hash, role, status)
                 VALUES (:email, :password_hash, :role, :status)',
                [
                    'email'         => strtolower(trim((string) $data['email'])),
                    'password_hash' => $passwordHash,
                    'role'          => $data['role'] ?? 'student',
                    'status'        => $data['status'] ?? 'active',
                ]
            );

            $userId = (int) $this->db->lastInsertId();

            $idNumber = trim((string) ($data['student_or_employee_id'] ?? ''));

            $this->db->execute(
                'INSERT INTO user_profiles
                 (user_id, first_name, last_name, student_or_employee_id, department, bio, phone)
                 VALUES (:user_id, :first_name, :last_name, :id_number, :department, :bio, :phone)',
                [
                    'user_id'    => $userId,
                    'first_name' => trim((string) $data['first_name']),
                    'last_name'  => trim((string) $data['last_name']),
                    'id_number'  => $idNumber !== '' ? $idNumber : null,
                    'department' => trim((string) ($data['department'] ?? '')) ?: null,
                    'bio'        => trim((string) ($data['bio'] ?? '')) ?: null,
                    'phone'      => trim((string) ($data['phone'] ?? '')) ?: null,
                ]
            );

            $this->commit();
            return $userId;
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Verify login credentials and transparently rehash password if needed.
     */
    public function verifyCredentials(string $email, string $password): ?array
    {
        $user = $this->findByEmail($email);
        if ($user === null) {
            return null;
        }

        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }

        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);
            $this->db->execute(
                'UPDATE users SET password_hash = :hash WHERE id = :id',
                ['hash' => $newHash, 'id' => (int) $user['id']]
            );
        }

        return $user;
    }

    /**
     * Record the user's most recent login timestamp.
     */
    public function updateLastLogin(int $userId): void
    {
        $this->db->execute(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id',
            ['id' => $userId]
        );
    }

    /**
     * Update a user's profile fields.
     */
    public function updateProfile(int $userId, array $data): bool
    {
        $idNumber = trim((string) ($data['student_or_employee_id'] ?? ''));

        $affected = $this->db->execute(
            'UPDATE user_profiles
             SET first_name = :first_name,
                 last_name = :last_name,
                 student_or_employee_id = :id_number,
                 department = :department,
                 bio = :bio,
                 phone = :phone
             WHERE user_id = :user_id',
            [
                'first_name' => trim((string) $data['first_name']),
                'last_name'  => trim((string) $data['last_name']),
                'id_number'  => $idNumber !== '' ? $idNumber : null,
                'department' => trim((string) ($data['department'] ?? '')) ?: null,
                'bio'        => trim((string) ($data['bio'] ?? '')) ?: null,
                'phone'      => trim((string) ($data['phone'] ?? '')) ?: null,
                'user_id'    => $userId,
            ]
        );

        return $affected >= 0;
    }

    /**
     * Update a user's avatar file path.
     */
    public function updateAvatar(int $userId, ?string $avatarPath): bool
    {
        $affected = $this->db->execute(
            'UPDATE user_profiles SET avatar_path = :avatar_path WHERE user_id = :user_id',
            ['avatar_path' => $avatarPath, 'user_id' => $userId]
        );

        return $affected >= 0;
    }

    /**
     * Change a user's password hash.
     */
    public function updatePassword(int $userId, string $newPassword): bool
    {
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->execute(
            'UPDATE users SET password_hash = :hash WHERE id = :id',
            ['hash' => $newHash, 'id' => $userId]
        );

        return true;
    }

    /**
     * Store a hashed password reset token with expiration.
     */
    public function createPasswordReset(int $userId, string $rawToken, int $expiryMinutes = 60): void
    {
        // Invalidate previous unused tokens for this user
        $this->db->execute(
            'UPDATE password_resets SET used_at = NOW() WHERE user_id = :user_id AND used_at IS NULL',
            ['user_id' => $userId]
        );

        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

        $this->db->execute(
            'INSERT INTO password_resets (user_id, token_hash, expires_at)
             VALUES (:user_id, :token_hash, :expires_at)',
            [
                'user_id'    => $userId,
                'token_hash' => $tokenHash,
                'expires_at' => $expiresAt,
            ]
        );
    }

    /**
     * Find a valid, unexpired, unused password reset token record.
     */
    public function findValidPasswordReset(string $rawToken): ?array
    {
        $tokenHash = hash('sha256', $rawToken);

        return $this->db->fetch(
            'SELECT pr.*, u.email, u.status
             FROM password_resets pr
             INNER JOIN users u ON u.id = pr.user_id
             WHERE pr.token_hash = :token_hash
               AND pr.used_at IS NULL
               AND pr.expires_at > NOW()
             LIMIT 1',
            ['token_hash' => $tokenHash]
        );
    }

    /**
     * Reset the user's password and mark the reset token as consumed.
     */
    public function consumePasswordReset(int $resetId, int $userId, string $newPassword): void
    {
        $this->beginTransaction();

        try {
            $this->updatePassword($userId, $newPassword);

            $this->db->execute(
                'UPDATE password_resets SET used_at = NOW() WHERE id = :id',
                ['id' => $resetId]
            );

            $this->commit();
        } catch (Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    /**
     * Fetch active teachers with their profiles and published course counts for public display.
     */
    public function getPublicTeachers(int $limit = 50): array
    {
        $sql = 'SELECT u.id, u.email, p.first_name, p.last_name, p.department, p.bio, p.avatar_path,
                       COUNT(c.id) AS published_courses_count
                FROM users u
                INNER JOIN user_profiles p ON p.user_id = u.id
                LEFT JOIN courses c ON c.teacher_id = u.id AND c.status = \'published\'
                WHERE u.role = \'teacher\' AND u.status = \'active\'
                GROUP BY u.id, u.email, p.first_name, p.last_name, p.department, p.bio, p.avatar_path
                ORDER BY p.last_name ASC, p.first_name ASC
                LIMIT :limit';

        $stmt = $this->db->getConnection()->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}