<?php

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/DataEntry.php';

class Approval
{
    public static function getPendingEntries(
        string $search = '',
        string $dateFrom = '',
        string $dateTo = '',
        int $page = 1,
        int $perPage = 10,
        ?array $reviewerUser = null
    ): array {
        $db = Database::connect();

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $where = "
            WHERE LOWER(LTRIM(RTRIM(ISNULL(t.entry_status, '')))) = 'submitted'
        ";

        $params = [];

        if ($reviewerUser && (($reviewerUser['role_name'] ?? '') === 'reviewer')) {
            if (!empty($reviewerUser['state_ouid'])) {
                $where .= " AND t.state_ouid = ?";
                $params[] = (int)$reviewerUser['state_ouid'];
            } elseif (!empty($reviewerUser['state_code'])) {
                $where .= " AND t.state_code = ?";
                $params[] = (string)$reviewerUser['state_code'];
            } else {
                $where .= " AND 1 = 0";
            }
        }

        if ($search !== '') {
            $where .= "
                AND (
                    t.username LIKE ?
                    OR ISNULL(u.full_name, '') LIKE ?
                    OR t.item_code LIKE ?
                    OR ISNULL(t.variant_code, '') LIKE ?
                    OR t.item_desc LIKE ?
                    OR ISNULL(t.hfname, '') LIKE ?
                    OR ISNULL(t.localityname, '') LIKE ?
                    OR ISNULL(t.state_code, '') LIKE ?
                    OR ISNULL(t.project, '') LIKE ?
                    OR ISNULL(t.program, '') LIKE ?
                )
            ";

            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        if ($dateFrom !== '') {
            $where .= " AND CAST(t.entered_at AS DATE) >= ?";
            $params[] = $dateFrom;
        }

        if ($dateTo !== '') {
            $where .= " AND CAST(t.entered_at AS DATE) <= ?";
            $params[] = $dateTo;
        }

        $countSql = "
            SELECT COUNT(*) AS total
            FROM dbo.temp_program_entry t
            LEFT JOIN dbo.elmis_users u
                ON u.username = t.username
            {$where}
        ";

        $stmtCount = $db->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)($stmtCount->fetch()['total'] ?? 0);

        $sql = "
            SELECT
                t.temp_id,
                t.report_month,
                t.username,
                ISNULL(u.full_name, t.username) AS entered_by_name,
                t.ou_id,
                t.state_ouid,
                t.state_code,
                t.localitycode,
                t.localityname,
                t.hfcode,
                t.hfname,
                t.project,
                t.program,
                t.subgroup,
                t.sub_subgroup,
                t.item_code,
                t.variant_code,
                t.item_desc,
                t.item_uom,
                t.opening_balance,
                t.received_qty,
                t.dispensed_qty,
                t.losses_qty,
                t.closing_balance,
                t.requested_qty,
                t.remarks,
                t.entry_status,
                t.entered_at,
                t.reviewed_by,
                t.reviewed_at,
                t.review_notes
            FROM dbo.temp_program_entry t
            LEFT JOIN dbo.elmis_users u
                ON u.username = t.username
            {$where}
            ORDER BY t.entered_at DESC, t.temp_id DESC
            OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total
        ];
    }

    public static function canReviewEntry(int $tempId, array $reviewerUser): bool
    {
        $db = Database::connect();

        $sql = "
            SELECT TOP 1
                temp_id,
                state_ouid,
                state_code,
                entry_status
            FROM dbo.temp_program_entry
            WHERE temp_id = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$tempId]);
        $row = $stmt->fetch();

        if (!$row) {
            return false;
        }

        $status = strtolower(trim((string)($row['entry_status'] ?? '')));
        if ($status !== 'submitted') {
            return false;
        }

        if (($reviewerUser['role_name'] ?? '') === 'admin') {
            return true;
        }

        if (($reviewerUser['role_name'] ?? '') !== 'reviewer') {
            return false;
        }

        if (!empty($reviewerUser['state_ouid'])) {
            return (int)$reviewerUser['state_ouid'] === (int)$row['state_ouid'];
        }

        if (!empty($reviewerUser['state_code'])) {
            return trim((string)$reviewerUser['state_code']) === trim((string)$row['state_code']);
        }

        return false;
    }

    public static function approve(int $tempId, string $reviewedBy, string $notes = ''): void
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            UPDATE dbo.temp_program_entry
            SET
                entry_status = 'approved',
                reviewed_by = ?,
                reviewed_at = GETDATE(),
                review_notes = ?
            WHERE temp_id = ?
              AND LOWER(LTRIM(RTRIM(ISNULL(entry_status, '')))) = 'submitted'
        ");

        $stmt->execute([
            $reviewedBy,
            $notes,
            $tempId
        ]);

        if ($stmt->rowCount() < 1) {
            throw new RuntimeException(Lang::get('flash.entry_already_reviewed'));
        }

        DataEntry::writeAudit(
            $reviewedBy,
            'APPROVE',
            'temp_program_entry',
            $tempId,
            'Approved temp_program_entry record'
        );
    }

    public static function reject(int $tempId, string $reviewedBy, string $notes): void
    {
        $db = Database::connect();

        $notes = trim($notes);
        if ($notes === '') {
            throw new RuntimeException(Lang::get('flash.rejection_notes_required'));
        }

        $stmt = $db->prepare("
            UPDATE dbo.temp_program_entry
            SET
                entry_status = 'rejected',
                reviewed_by = ?,
                reviewed_at = GETDATE(),
                review_notes = ?
            WHERE temp_id = ?
              AND LOWER(LTRIM(RTRIM(ISNULL(entry_status, '')))) = 'submitted'
        ");

        $stmt->execute([
            $reviewedBy,
            $notes,
            $tempId
        ]);

        if ($stmt->rowCount() < 1) {
            throw new RuntimeException(Lang::get('flash.entry_already_reviewed'));
        }

        DataEntry::writeAudit(
            $reviewedBy,
            'REJECT',
            'temp_program_entry',
            $tempId,
            'Rejected temp_program_entry record'
        );
    }

    public static function countPending(?array $reviewerUser = null): int
    {
        $db = Database::connect();

        $where = "WHERE LOWER(LTRIM(RTRIM(ISNULL(entry_status, '')))) = 'submitted'";
        $params = [];

        if ($reviewerUser && (($reviewerUser['role_name'] ?? '') === 'reviewer')) {
            if (!empty($reviewerUser['state_ouid'])) {
                $where .= " AND state_ouid = ?";
                $params[] = (int)$reviewerUser['state_ouid'];
            } elseif (!empty($reviewerUser['state_code'])) {
                $where .= " AND state_code = ?";
                $params[] = (string)$reviewerUser['state_code'];
            } else {
                return 0;
            }
        }

        $stmt = $db->prepare("
            SELECT COUNT(*) AS cnt
            FROM dbo.temp_program_entry
            {$where}
        ");
        $stmt->execute($params);

        return (int)($stmt->fetch()['cnt'] ?? 0);
    }

    public static function countApproved(?array $reviewerUser = null): int
    {
        $db = Database::connect();

        $where = "WHERE LOWER(LTRIM(RTRIM(ISNULL(entry_status, '')))) = 'approved'";
        $params = [];

        if ($reviewerUser && (($reviewerUser['role_name'] ?? '') === 'reviewer')) {
            if (!empty($reviewerUser['state_ouid'])) {
                $where .= " AND state_ouid = ?";
                $params[] = (int)$reviewerUser['state_ouid'];
            } elseif (!empty($reviewerUser['state_code'])) {
                $where .= " AND state_code = ?";
                $params[] = (string)$reviewerUser['state_code'];
            } else {
                return 0;
            }
        }

        $stmt = $db->prepare("
            SELECT COUNT(*) AS cnt
            FROM dbo.temp_program_entry
            {$where}
        ");
        $stmt->execute($params);

        return (int)($stmt->fetch()['cnt'] ?? 0);
    }

    public static function countRejected(?array $reviewerUser = null): int
    {
        $db = Database::connect();

        $where = "WHERE LOWER(LTRIM(RTRIM(ISNULL(entry_status, '')))) = 'rejected'";
        $params = [];

        if ($reviewerUser && (($reviewerUser['role_name'] ?? '') === 'reviewer')) {
            if (!empty($reviewerUser['state_ouid'])) {
                $where .= " AND state_ouid = ?";
                $params[] = (int)$reviewerUser['state_ouid'];
            } elseif (!empty($reviewerUser['state_code'])) {
                $where .= " AND state_code = ?";
                $params[] = (string)$reviewerUser['state_code'];
            } else {
                return 0;
            }
        }

        $stmt = $db->prepare("
            SELECT COUNT(*) AS cnt
            FROM dbo.temp_program_entry
            {$where}
        ");
        $stmt->execute($params);

        return (int)($stmt->fetch()['cnt'] ?? 0);
    }
}