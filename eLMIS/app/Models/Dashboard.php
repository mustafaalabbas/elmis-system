<?php

require_once __DIR__ . '/../../core/Database.php';

class Dashboard
{
    private static function normalizeReportMonth(string $reportMonth): string
    {
        $reportMonth = trim($reportMonth);

        if (preg_match('/^\d{4}-\d{2}$/', $reportMonth)) {
            return $reportMonth . '-01';
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportMonth)) {
            return $reportMonth;
        }

        return date('Y-m-01');
    }

    public static function getWorkflowStats(string $reportMonth, array $user): array
    {
        $db = Database::connect();
        $reportMonth = self::normalizeReportMonth($reportMonth);

        $role = (string)($user['role_name'] ?? 'user');
        $where = 'WHERE report_month = ?';
        $params = [$reportMonth];

        if ($role === 'user') {
            $where .= ' AND username = ?';
            $params[] = (string)($user['username'] ?? '');
        } elseif ($role === 'reviewer') {
            if (!empty($user['state_ouid'])) {
                $where .= ' AND state_ouid = ?';
                $params[] = (int)$user['state_ouid'];
            } elseif (!empty($user['state_code'])) {
                $where .= ' AND state_code = ?';
                $params[] = (string)$user['state_code'];
            } else {
                return [
                    'draft_count' => 0,
                    'submitted_count' => 0,
                    'approved_count' => 0,
                    'rejected_count' => 0,
                    'total_count' => 0
                ];
            }
        }

        $sql = "
            SELECT
                SUM(CASE WHEN LOWER(LTRIM(RTRIM(ISNULL(entry_status,'')))) IN ('pending', 'draft') THEN 1 ELSE 0 END) AS draft_count,
                SUM(CASE WHEN LOWER(LTRIM(RTRIM(ISNULL(entry_status,'')))) = 'submitted' THEN 1 ELSE 0 END) AS submitted_count,
                SUM(CASE WHEN LOWER(LTRIM(RTRIM(ISNULL(entry_status,'')))) = 'approved' THEN 1 ELSE 0 END) AS approved_count,
                SUM(CASE WHEN LOWER(LTRIM(RTRIM(ISNULL(entry_status,'')))) = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
                COUNT(*) AS total_count
            FROM dbo.temp_program_entry
            {$where}
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ?: [
            'draft_count' => 0,
            'submitted_count' => 0,
            'approved_count' => 0,
            'rejected_count' => 0,
            'total_count' => 0
        ];
    }
}
