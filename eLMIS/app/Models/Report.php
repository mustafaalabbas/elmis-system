<?php

require_once __DIR__ . '/../../core/Database.php';

class Report
{
    private static function buildScopeClause(array $filters, array $user, array &$params): string
    {
        $where = ["1=1"];

        if (!empty($filters['report_month'])) {
            $where[] = "report_month = ?";
            $params[] = $filters['report_month'];
        }

        if (!empty($filters['state_code'])) {
            $where[] = "state_code = ?";
            $params[] = $filters['state_code'];
        }

        if (!empty($filters['program'])) {
            $where[] = "program = ?";
            $params[] = $filters['program'];
        }

        if (!empty($filters['status'])) {
            $where[] = "entry_status = ?";
            $params[] = $filters['status'];
        }

        $role = strtolower((string)($user['role_name'] ?? ''));

        // reviewer يرى ولايته فقط
        if ($role === 'reviewer' && !empty($user['state_code'])) {
            $where[] = "state_code = ?";
            $params[] = $user['state_code'];
        }

        // user يرى مرفقه/بياناته فقط
        if ($role === 'user' && !empty($user['username'])) {
            $where[] = "username = ?";
            $params[] = $user['username'];
        }

        return implode(' AND ', $where);
    }

    public static function getSummaryCards(array $filters, array $user): array
    {
        $db = Database::connect();
        $params = [];
        $where = self::buildScopeClause($filters, $user, $params);

        $sql = "
            SELECT
                COUNT(*) AS total_records,
                SUM(CASE WHEN entry_status = 'draft' THEN 1 ELSE 0 END) AS total_draft,
                SUM(CASE WHEN entry_status = 'submitted' THEN 1 ELSE 0 END) AS total_submitted,
                SUM(CASE WHEN entry_status = 'approved' THEN 1 ELSE 0 END) AS total_approved,
                SUM(CASE WHEN entry_status = 'rejected' THEN 1 ELSE 0 END) AS total_rejected
            FROM temp_program_entry
            WHERE {$where}
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetch() ?: [
            'total_records'   => 0,
            'total_draft'     => 0,
            'total_submitted' => 0,
            'total_approved'  => 0,
            'total_rejected'  => 0,
        ];
    }

    public static function getSubmissionStatusReport(array $filters, array $user): array
    {
        $db = Database::connect();
        $params = [];
        $where = self::buildScopeClause($filters, $user, $params);

        $sql = "
            SELECT
                report_month,
                state_code,
                localityname,
                hfcode,
                hfname,
                program,
                entry_status,
                COUNT(*) AS total_entries,
                SUM(CAST(ISNULL(requested_qty, 0) AS DECIMAL(18,2))) AS total_requested_qty,
                MAX(entered_at) AS last_entry_at
            FROM temp_program_entry
            WHERE {$where}
            GROUP BY
                report_month,
                state_code,
                localityname,
                hfcode,
                hfname,
                program,
                entry_status
            ORDER BY
                report_month DESC,
                state_code ASC,
                hfname ASC,
                program ASC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function getFacilityPerformanceReport(array $filters, array $user): array
    {
        $db = Database::connect();
        $params = [];
        $where = self::buildScopeClause($filters, $user, $params);

        $sql = "
            SELECT
                state_code,
                localityname,
                hfcode,
                hfname,
                COUNT(*) AS total_entries,
                SUM(CASE WHEN entry_status = 'draft' THEN 1 ELSE 0 END) AS total_draft,
                SUM(CASE WHEN entry_status = 'submitted' THEN 1 ELSE 0 END) AS total_submitted,
                SUM(CASE WHEN entry_status = 'approved' THEN 1 ELSE 0 END) AS total_approved,
                SUM(CASE WHEN entry_status = 'rejected' THEN 1 ELSE 0 END) AS total_rejected,
                MAX(entered_at) AS last_activity_at
            FROM temp_program_entry
            WHERE {$where}
            GROUP BY
                state_code,
                localityname,
                hfcode,
                hfname
            ORDER BY
                state_code ASC,
                hfname ASC
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function getStates(array $user): array
    {
        $db = Database::connect();
        $role = strtolower((string)($user['role_name'] ?? ''));

        if ($role === 'reviewer' && !empty($user['state_code'])) {
            return [
                ['state_code' => $user['state_code']]
            ];
        }

        if ($role === 'user' && !empty($user['state_code'])) {
            return [
                ['state_code' => $user['state_code']]
            ];
        }

        $sql = "
            SELECT DISTINCT state_code
            FROM temp_program_entry
            WHERE state_code IS NOT NULL AND LTRIM(RTRIM(state_code)) <> ''
            ORDER BY state_code
        ";

        return $db->query($sql)->fetchAll();
    }

    public static function getPrograms(array $user): array
    {
        $db = Database::connect();
        $params = [];
        $where = ["program IS NOT NULL", "LTRIM(RTRIM(program)) <> ''"];

        $role = strtolower((string)($user['role_name'] ?? ''));

        if ($role === 'reviewer' && !empty($user['state_code'])) {
            $where[] = "state_code = ?";
            $params[] = $user['state_code'];
        }

        if ($role === 'user' && !empty($user['username'])) {
            $where[] = "username = ?";
            $params[] = $user['username'];
        }

        $sql = "
            SELECT DISTINCT program
            FROM temp_program_entry
            WHERE " . implode(' AND ', $where) . "
            ORDER BY program
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }
}