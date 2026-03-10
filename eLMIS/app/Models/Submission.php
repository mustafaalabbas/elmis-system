<?php

require_once __DIR__ . '/../../core/Database.php';
require_once __DIR__ . '/DataEntry.php';

class Submission
{
    /**
     * Backward-compatible method used by SubmissionController
     */
    public static function getByUser(
        string $username,
        int $page = 1,
        int $perPage = 10
    ): array {
        return self::getUserSubmissions($username, $page, $perPage);
    }

    /**
     * Main method to fetch a user's submissions
     */
    public static function getUserSubmissions(
        string $username,
        int $page = 1,
        int $perPage = 10
    ): array {
        $db = Database::connect();

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $stmtCount = $db->prepare("
            SELECT COUNT(*) AS total
            FROM temp_program_entry
            WHERE username = ?
        ");
        $stmtCount->execute([$username]);

        $total = (int)($stmtCount->fetch()['total'] ?? 0);

        $sql = "
            SELECT
                temp_id,
                report_month,
                project,
                program,
                item_code,
                variant_code,
                item_desc,
                item_uom,
                requested_qty,
                entry_status,
                entered_at,
                reviewed_by,
                reviewed_at,
                review_notes
            FROM temp_program_entry
            WHERE username = ?
            ORDER BY entered_at DESC, temp_id DESC
            OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$username]);

        return [
            'data' => $stmt->fetchAll(),
            'total' => $total
        ];
    }

    /**
     * Submit all pending/draft entries for the current user
     */
    public static function submitPending(string $username): void
    {
        $db = Database::connect();

        $stmt = $db->prepare("
            UPDATE temp_program_entry
            SET entry_status = 'submitted'
            WHERE username = ?
              AND LOWER(LTRIM(RTRIM(ISNULL(entry_status, '')))) IN ('pending', 'draft')
        ");

        $stmt->execute([$username]);

        if ($stmt->rowCount() < 1) {
            throw new RuntimeException('No pending entries found to submit.');
        }

        DataEntry::writeAudit(
            $username,
            'SUBMIT',
            'temp_program_entry',
            null,
            'Submitted pending entries for review'
        );
    }
}