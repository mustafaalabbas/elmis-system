<?php

require_once __DIR__ . '/../../core/Database.php';

class User
{
    public static function findByUsername(string $username)
    {
        $db = Database::connect();

        $sql = "
            SELECT *
            FROM dbo.elmis_users
            WHERE username = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$username]);

        return $stmt->fetch();
    }

    public static function verifyLogin(string $username, string $password)
    {
        $user = self::findByUsername($username);

        if (!$user) {
            return null;
        }

        if ((int)$user['is_active'] !== 1) {
            return null;
        }

        if (empty($user['local_password_hash'])) {
            return null;
        }

        if (!password_verify($password, $user['local_password_hash'])) {
            return null;
        }

        return $user;
    }

    public static function updatePassword(int $userId, string $hash): void
    {
        $db = Database::connect();

        $sql = "
            UPDATE dbo.elmis_users
            SET
                local_password_hash = ?,
                must_change_password = 0,
                updated_at = GETDATE()
            WHERE user_id = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$hash, $userId]);
    }

    public static function getPaged(string $search = '', int $page = 1, int $perPage = 10): array
    {
        $db = Database::connect();
        $offset = max(0, ($page - 1) * $perPage);

        $where = " WHERE 1 = 1 ";
        $params = [];

        if ($search !== '') {
            $where .= " AND (username LIKE ? OR full_name LIKE ? OR hfname LIKE ?)";
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $countSql = "
            SELECT COUNT(*) AS total_rows
            FROM dbo.elmis_users
            {$where}
        ";

        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $totalRows = (int)($stmtCount->fetch()['total_rows'] ?? 0);

        $sql = "
            SELECT *
            FROM dbo.elmis_users
            {$where}
            ORDER BY username
            OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return [
            'rows' => $stmt->fetchAll(),
            'totalRows' => $totalRows
        ];
    }

    public static function findById(int $userId)
    {
        $db = Database::connect();

        $sql = "
            SELECT *
            FROM dbo.elmis_users
            WHERE user_id = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$userId]);

        return $stmt->fetch();
    }

    public static function getStates(): array
    {
        $db = Database::connect();

        $sql = "
            SELECT DISTINCT
                state_ouid,
                state_code
            FROM SCMDB.dbo.cms_hfmst_dtl
            WHERE status = 'ACT'
              AND state_ouid IS NOT NULL
              AND state_code IS NOT NULL
            ORDER BY state_code
        ";

        return $db->query($sql)->fetchAll();
    }

    public static function getLocalitiesByState(int $stateOuid): array
    {
        $db = Database::connect();

        $sql = "
            SELECT DISTINCT
                localitycode,
                localityname
            FROM SCMDB.dbo.cms_hfmst_dtl
            WHERE status = 'ACT'
              AND state_ouid = ?
              AND localitycode IS NOT NULL
              AND localityname IS NOT NULL
            ORDER BY localityname
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$stateOuid]);

        return $stmt->fetchAll();
    }

    public static function getFacilitiesByLocality(int $stateOuid, string $localitycode): array
    {
        $db = Database::connect();

        $sql = "
            SELECT
                ou_id,
                localitycode,
                localityname,
                state_ouid,
                state_code,
                hfcode,
                hfname
            FROM SCMDB.dbo.cms_hfmst_dtl
            WHERE status = 'ACT'
              AND state_ouid = ?
              AND localitycode = ?
            ORDER BY hfname
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$stateOuid, $localitycode]);

        return $stmt->fetchAll();
    }

    public static function updateUserAdmin(array $data): void
    {
        $db = Database::connect();

        $sql = "
            UPDATE dbo.elmis_users
            SET
                ou_id = ?,
                state_ouid = ?,
                state_code = ?,
                localitycode = ?,
                localityname = ?,
                hfcode = ?,
                hfname = ?,
                role_name = ?,
                is_active = ?,
                updated_at = GETDATE()
            WHERE user_id = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $data['ou_id'],
            $data['state_ouid'],
            $data['state_code'],
            $data['localitycode'],
            $data['localityname'],
            $data['hfcode'],
            $data['hfname'],
            $data['role_name'],
            $data['is_active'],
            $data['user_id']
        ]);
    }

    public static function resetPasswordByAdmin(int $userId, string $newPassword): void
    {
        $db = Database::connect();

        $sql = "
            UPDATE dbo.elmis_users
            SET
                local_password_hash = ?,
                must_change_password = 1,
                updated_at = GETDATE()
            WHERE user_id = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            password_hash($newPassword, PASSWORD_BCRYPT),
            $userId
        ]);
    }

    public static function existsByUsername(string $username): bool
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            SELECT COUNT(*) AS cnt
            FROM dbo.elmis_users
            WHERE username = ?
        ");
        $stmt->execute([$username]);

        return (int)($stmt->fetch()['cnt'] ?? 0) > 0;
    }

    public static function createUserAdmin(array $data): int
    {
        $db = Database::connect();

        $hashedPassword = password_hash($data['password'], PASSWORD_BCRYPT);

        $stmt = $db->prepare("
            INSERT INTO dbo.elmis_users (
                username,
                full_name,
                email,
                local_password_hash,
                must_change_password,
                role_name,
                is_active,
                ou_id,
                state_ouid,
                state_code,
                localitycode,
                localityname,
                hfcode,
                hfname,
                created_at,
                updated_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, GETDATE(), GETDATE())
        ");

        $stmt->execute([
            $data['username'],
            $data['full_name'],
            $data['email'],
            $hashedPassword,
            $data['must_change_password'],
            $data['role_name'],
            $data['is_active'],
            $data['ou_id'],
            $data['state_ouid'],
            $data['state_code'],
            $data['localitycode'],
            $data['localityname'],
            $data['hfcode'],
            $data['hfname']
        ]);

        $idStmt = $db->query("SELECT CAST(SCOPE_IDENTITY() AS INT) AS new_id");
        return (int)($idStmt->fetch()['new_id'] ?? 0);
    }
}