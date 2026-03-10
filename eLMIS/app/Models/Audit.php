<?php

require_once __DIR__ . '/../../core/Database.php';

class Audit
{
    public static function getLogs(
        string $action = '',
        string $search = '',
        string $dateFrom = '',
        string $dateTo = '',
        int $page = 1,
        int $perPage = 10
    ): array {
        $db = Database::connect();

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $where = "WHERE 1=1";
        $params = [];

        if ($action !== '') {
            $where .= " AND a.action_type = ?";
            $params[] = $action;
        }

        if ($search !== '') {
            $where .= " AND (
                ISNULL(a.username, '') LIKE ?
                OR ISNULL(u.full_name, '') LIKE ?
                OR ISNULL(a.entity_name, '') LIKE ?
                OR ISNULL(a.action_details, '') LIKE ?
            )";
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($dateFrom !== '') {
            $where .= " AND CAST(a.created_at AS DATE) >= ?";
            $params[] = $dateFrom;
        }

        if ($dateTo !== '') {
            $where .= " AND CAST(a.created_at AS DATE) <= ?";
            $params[] = $dateTo;
        }

        $countSql = "
            SELECT COUNT(*) AS total
            FROM dbo.audit_log a
            LEFT JOIN dbo.users u
                ON u.username = a.username
            {$where}
        ";

        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)($stmtCount->fetch()['total'] ?? 0);

        $sql = "
            SELECT
                a.audit_id,
                a.username,
                ISNULL(u.full_name, a.username) AS full_name,
                a.action_type,
                a.entity_name,
                a.entity_id,
                a.action_details,
                a.created_at
            FROM dbo.audit_log a
            LEFT JOIN dbo.users u
                ON u.username = a.username
            {$where}
            ORDER BY a.created_at DESC, a.audit_id DESC
            OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total
        ];
    }
}