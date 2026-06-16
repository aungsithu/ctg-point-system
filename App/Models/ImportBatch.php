<?php
namespace App\Models;

use App\Core\Database;

class ImportBatch
{
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO import_batches
                (batch_label, period_type, period_year, period_month, period_date,
                 source_filename, file_hash, total_rows, total_points_added, imported_by, notes)
             VALUES
                (:label, :ptype, :py, :pm, :pd, :file, :hash, :rows, :pts, :uid, :notes)',
            [
                ':label' => $data['batch_label'],
                ':ptype' => $data['period_type'],
                ':py'    => $data['period_year'],
                ':pm'    => $data['period_month'],
                ':pd'    => $data['period_date'],
                ':file'  => $data['source_filename'] ?? null,
                ':hash'  => $data['file_hash'] ?? null,
                ':rows'  => $data['total_rows'] ?? 0,
                ':pts'   => $data['total_points_added'] ?? 0,
                ':uid'   => $data['imported_by'] ?? null,
                ':notes' => $data['notes'] ?? null,
            ]
        );
    }

    public static function updateStats(int $id, int $rows, float $points): void
    {
        Database::execute(
            'UPDATE import_batches SET total_rows = :r, total_points_added = :p WHERE id = :id',
            [':r' => $rows, ':p' => $points, ':id' => $id]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT ib.*, u.full_name AS imported_by_name
             FROM import_batches ib
             LEFT JOIN users u ON u.id = ib.imported_by
             WHERE ib.id = :id',
            [':id' => $id]
        );
    }

    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT ib.*, u.full_name AS imported_by_name
             FROM import_batches ib
             LEFT JOIN users u ON u.id = ib.imported_by
             ORDER BY ib.period_date DESC, ib.id DESC'
        );
    }

    public static function delete(int $id): array
    {
        // Full cascade: removing an import batch also wipes any redemptions whose
        // points came from this batch's lots, plus their consumption tracking
        // and the negative redeem transactions.
        Database::beginTransaction();
        try {
            // 1. Find redemption IDs tied to this batch (via consumption -> earn transactions)
            $redemptionRows = Database::fetchAll(
                'SELECT DISTINCT tc.redemption_id
                 FROM transaction_consumption tc
                 JOIN point_transactions pt ON pt.id = tc.earn_transaction_id
                 WHERE pt.batch_id = :id AND tc.redemption_id IS NOT NULL',
                [':id' => $id]
            );
            $redemptionIds = array_filter(array_column($redemptionRows, 'redemption_id'));

            $redemptionsDeleted = 0;
            if (!empty($redemptionIds)) {
                // Build named placeholders :r0, :r1, :r2...
                $placeholders = [];
                $params = [];
                foreach ($redemptionIds as $i => $rid) {
                    $key = ':r' . $i;
                    $placeholders[] = $key;
                    $params[$key] = (int)$rid;
                }
                $inList = implode(',', $placeholders);

                // 2. Delete consumption rows for those redemptions
                Database::execute(
                    "DELETE FROM transaction_consumption WHERE redemption_id IN ($inList)",
                    $params
                );

                // 3. Delete the negative redeem transactions tied to those redemptions
                $rcodes = Database::fetchAll(
                    "SELECT redemption_code FROM redemptions WHERE id IN ($inList)",
                    $params
                );
                foreach ($rcodes as $rc) {
                    Database::execute(
                        'DELETE FROM point_transactions
                         WHERE transaction_type = "redemption"
                           AND description LIKE :pat',
                        [':pat' => 'Redemption ' . $rc['redemption_code'] . '%']
                    );
                }

                // 4. Decrement event slot counts for these redemptions
                Database::execute(
                    "UPDATE heat_events e
                     JOIN redemptions r ON r.event_id = e.id
                     SET e.slots_used = GREATEST(e.slots_used - r.quantity, 0)
                     WHERE r.id IN ($inList)",
                    $params
                );

                // 5. Delete the redemption records themselves
                Database::execute(
                    "DELETE FROM redemptions WHERE id IN ($inList)",
                    $params
                );
                $redemptionsDeleted = count($redemptionIds);
            }

            // 6. Also delete any orphan consumption rows pointing to this batch's transactions
            Database::execute(
                'DELETE tc FROM transaction_consumption tc
                 JOIN point_transactions pt ON pt.id = tc.earn_transaction_id
                 WHERE pt.batch_id = :id',
                [':id' => $id]
            );

            // 7. Count and delete the import transactions
            $txCount = Database::fetch(
                'SELECT COUNT(*) AS c FROM point_transactions WHERE batch_id = :id',
                [':id' => $id]
            );
            $transactionsDeleted = (int)($txCount['c'] ?? 0);

            Database::execute('DELETE FROM point_transactions WHERE batch_id = :id', [':id' => $id]);

            // 8. Delete the batch record
            Database::execute('DELETE FROM import_batches WHERE id = :id', [':id' => $id]);

            Database::commit();

            return [
                'transactions_deleted' => $transactionsDeleted,
                'redemptions_deleted'  => $redemptionsDeleted,
            ];
        } catch (\Throwable $e) {
            Database::rollBack();
            throw $e;
        }
    }
}