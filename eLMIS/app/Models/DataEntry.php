<?php

require_once __DIR__ . '/../../core/Database.php';

class DataEntry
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

    private static function previousMonth(string $reportMonth): string
    {
        $normalized = self::normalizeReportMonth($reportMonth);
        return date('Y-m-01', strtotime($normalized . ' -1 month'));
    }

    public static function countVisibleRecords(array $user): int
    {
        $db = Database::connect();

        if (empty($user['ou_id'])) {
            return 0;
        }

        $sql = "
            SELECT COUNT(*) AS total_rows
            FROM SCMDB.dbo.cms_item_mapping_dtl
            WHERE ou_id = ?
              AND status = 'M'
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([(int)$user['ou_id']]);

        return (int)($stmt->fetch()['total_rows'] ?? 0);
    }

    public static function countIncompleteRecords(array $user): int
    {
        $db = Database::connect();

        if (empty($user['ou_id']) || empty($user['hfcode'])) {
            return 0;
        }

        $currentMonth = date('Y-m-01');

        $sql = "
            SELECT COUNT(*) AS total_rows
            FROM SCMDB.dbo.cms_item_mapping_dtl i
            WHERE i.ou_id = ?
              AND i.status = 'M'
              AND NOT EXISTS (
                    SELECT 1
                    FROM dbo.temp_program_entry t
                    WHERE t.report_month = ?
                      AND t.hfcode = ?
                      AND t.program = i.program
                      AND t.item_code = i.item_code
                      AND ISNULL(t.variant_code, '') = ISNULL(i.variant_code, '')
              )
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            (int)$user['ou_id'],
            $currentMonth,
            $user['hfcode']
        ]);

        return (int)($stmt->fetch()['total_rows'] ?? 0);
    }

    public static function countPendingForUser(array $user): int
    {
        $db = Database::connect();

        if (empty($user['hfcode'])) {
            return 0;
        }

        $sql = "
            SELECT COUNT(*) AS cnt
            FROM dbo.temp_program_entry
            WHERE hfcode = ?
              AND entry_status = 'Pending'
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$user['hfcode']]);

        return (int)($stmt->fetch()['cnt'] ?? 0);
    }

    public static function getProgramsForOu(int $ouId): array
    {
        $db = Database::connect();

        $sql = "
            SELECT DISTINCT
                project,
                program
            FROM SCMDB.dbo.cms_item_mapping_dtl
            WHERE ou_id = ?
              AND status = 'M'
            ORDER BY project, program
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$ouId]);

        return $stmt->fetchAll();
    }

    public static function getFacilityByCode(string $hfcode): ?array
    {
        $db = Database::connect();

        $sql = "
            SELECT TOP 1
                ou_id,
                localitycode,
                localityname,
                state_ouid,
                state_code,
                hfcode,
                hfname
            FROM SCMDB.dbo.cms_hfmst_dtl
            WHERE hfcode = ?
              AND status = 'ACT'
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$hfcode]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function countItemsForProgram(int $ouId, string $program, string $search = ''): int
    {
        $db = Database::connect();

        $sql = "
            SELECT COUNT(*) AS total_rows
            FROM SCMDB.dbo.cms_item_mapping_dtl
            WHERE ou_id = ?
              AND program = ?
              AND status = 'M'
        ";

        $params = [$ouId, $program];

        if ($search !== '') {
            $sql .= " AND (item_code LIKE ? OR item_desc LIKE ?)";
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (int)($stmt->fetch()['total_rows'] ?? 0);
    }

    public static function getItemsForProgramPaginated(int $ouId, string $program, string $search = '', int $page = 1, int $perPage = 10): array
    {
        $db = Database::connect();

        $offset = max(0, ($page - 1) * $perPage);
        $perPage = max(1, $perPage);

        $sql = "
            SELECT
                ou_id,
                project,
                program,
                subgroup,
                sub_subgroup,
                item_code,
                variant_code,
                item_desc,
                item_uom
            FROM SCMDB.dbo.cms_item_mapping_dtl
            WHERE ou_id = ?
              AND program = ?
              AND status = 'M'
        ";

        $params = [$ouId, $program];

        if ($search !== '') {
            $sql .= " AND (item_code LIKE ? OR item_desc LIKE ?)";
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }

        $sql .= "
            ORDER BY subgroup, sub_subgroup, item_desc
            OFFSET {$offset} ROWS FETCH NEXT {$perPage} ROWS ONLY
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function findItem(int $ouId, string $program, string $itemCode, ?string $variantCode): ?array
    {
        $db = Database::connect();

        $sql = "
            SELECT TOP 1
                ou_id,
                project,
                program,
                subgroup,
                sub_subgroup,
                item_code,
                variant_code,
                item_desc,
                item_uom
            FROM SCMDB.dbo.cms_item_mapping_dtl
            WHERE ou_id = ?
              AND program = ?
              AND item_code = ?
              AND ISNULL(variant_code, '') = ISNULL(?, '')
              AND status = 'M'
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$ouId, $program, $itemCode, $variantCode]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function getExistingPendingMap(string $hfcode, string $program, string $reportMonth): array
    {
        $db = Database::connect();
        $reportMonth = self::normalizeReportMonth($reportMonth);

        $sql = "
            SELECT *
            FROM dbo.temp_program_entry
            WHERE hfcode = ?
              AND program = ?
              AND report_month = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$hfcode, $program, $reportMonth]);

        $rows = $stmt->fetchAll();
        $map = [];

        foreach ($rows as $row) {
            $key = $row['item_code'] . '|' . ($row['variant_code'] ?? '');
            $map[$key] = $row;
        }

        return $map;
    }

    public static function getPreviousMonthClosingMap(string $hfcode, string $program, string $reportMonth): array
    {
        $db = Database::connect();
        $previousMonth = self::previousMonth($reportMonth);

        $sql = "
            SELECT
                item_code,
                variant_code,
                closing_balance
            FROM dbo.temp_program_entry
            WHERE hfcode = ?
              AND program = ?
              AND report_month = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([$hfcode, $program, $previousMonth]);

        $rows = $stmt->fetchAll();
        $map = [];

        foreach ($rows as $row) {
            $key = $row['item_code'] . '|' . ($row['variant_code'] ?? '');
            $map[$key] = $row['closing_balance'];
        }

        return $map;
    }

    public static function getPreviousClosingForItem(string $hfcode, string $program, string $itemCode, ?string $variantCode, string $reportMonth): ?float
    {
        $db = Database::connect();
        $previousMonth = self::previousMonth($reportMonth);

        $sql = "
            SELECT TOP 1 closing_balance
            FROM dbo.temp_program_entry
            WHERE hfcode = ?
              AND program = ?
              AND item_code = ?
              AND ISNULL(variant_code, '') = ISNULL(?, '')
              AND report_month = ?
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $hfcode,
            $program,
            $itemCode,
            $variantCode,
            $previousMonth
        ]);

        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        return (float)$row['closing_balance'];
    }

    public static function findExistingEntry(string $hfcode, string $program, string $itemCode, ?string $variantCode, string $reportMonth): ?array
    {
        $db = Database::connect();
        $reportMonth = self::normalizeReportMonth($reportMonth);

        $sql = "
            SELECT TOP 1 *
            FROM dbo.temp_program_entry
            WHERE report_month = ?
              AND hfcode = ?
              AND program = ?
              AND item_code = ?
              AND ISNULL(variant_code, '') = ISNULL(?, '')
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $reportMonth,
            $hfcode,
            $program,
            $itemCode,
            $variantCode
        ]);

        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function calculateClosing(float $opening, float $received, float $dispensed, float $losses): float
    {
        return $opening + $received - $dispensed + $losses;
    }

    public static function saveOrUpdatePending(array $user, array $facility, array $item, array $input): void
    {
        $db = Database::connect();
        $reportMonth = self::normalizeReportMonth($input['report_month']);

        $existing = self::findExistingEntry(
            $facility['hfcode'],
            $item['program'],
            $item['item_code'],
            $item['variant_code'],
            $reportMonth
        );

        if ($existing) {
            $status = strtolower(trim((string)($existing['entry_status'] ?? '')));

            if ($status !== 'pending') {
                throw new RuntimeException('This item has already been submitted or reviewed and cannot be edited by the user.');
            }

            $oldOpening = (float)($existing['opening_balance'] ?? 0);
            $newOpening = (float)$input['opening_balance'];

            if ($oldOpening !== $newOpening) {
                throw new RuntimeException('Opening balance can only be entered once and cannot be modified.');
            }

            $calculatedClosing = self::calculateClosing(
                $oldOpening,
                (float)$input['received_qty'],
                (float)$input['dispensed_qty'],
                (float)$input['losses_qty']
            );

            $updateSql = "
                UPDATE dbo.temp_program_entry
                SET
                    received_qty = ?,
                    dispensed_qty = ?,
                    losses_qty = ?,
                    closing_balance = ?,
                    requested_qty = ?,
                    remarks = ?,
                    entered_at = GETDATE()
                WHERE temp_id = ?
            ";

            $stmtUpdate = $db->prepare($updateSql);
            $stmtUpdate->execute([
                $input['received_qty'],
                $input['dispensed_qty'],
                $input['losses_qty'],
                $calculatedClosing,
                $input['requested_qty'],
                $input['remarks'],
                $existing['temp_id']
            ]);

            return;
        }

        $calculatedClosing = self::calculateClosing(
            (float)$input['opening_balance'],
            (float)$input['received_qty'],
            (float)$input['dispensed_qty'],
            (float)$input['losses_qty']
        );

        $insertSql = "
            INSERT INTO dbo.temp_program_entry (
                report_month,
                username,
                ou_id,
                state_ouid,
                state_code,
                localitycode,
                localityname,
                hfcode,
                hfname,
                project,
                program,
                subgroup,
                sub_subgroup,
                item_code,
                variant_code,
                item_desc,
                item_uom,
                opening_balance,
                received_qty,
                dispensed_qty,
                losses_qty,
                closing_balance,
                requested_qty,
                remarks,
                entry_status,
                entered_at
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', GETDATE())
        ";

        $stmtInsert = $db->prepare($insertSql);
        $stmtInsert->execute([
            $reportMonth,
            $user['username'],
            $facility['ou_id'],
            $facility['state_ouid'],
            $facility['state_code'],
            $facility['localitycode'],
            $facility['localityname'],
            $facility['hfcode'],
            $facility['hfname'],
            $item['project'],
            $item['program'],
            $item['subgroup'],
            $item['sub_subgroup'],
            $item['item_code'],
            $item['variant_code'],
            $item['item_desc'],
            $item['item_uom'],
            $input['opening_balance'],
            $input['received_qty'],
            $input['dispensed_qty'],
            $input['losses_qty'],
            $calculatedClosing,
            $input['requested_qty'],
            $input['remarks']
        ]);
    }

    public static function writeAudit(string $username, string $actionType, string $entityName, ?int $entityId, string $details): void
    {
        $db = Database::connect();

        $sql = "
            INSERT INTO dbo.audit_log (
                username,
                action_type,
                entity_name,
                entity_id,
                action_details,
                created_at
            )
            VALUES (?, ?, ?, ?, ?, GETDATE())
        ";

        $stmt = $db->prepare($sql);
        $stmt->execute([
            $username,
            $actionType,
            $entityName,
            $entityId,
            $details
        ]);
    }
}