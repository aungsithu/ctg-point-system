<?php
namespace App\Models;

use App\Core\Database;

class Transaction
{
    public static function create(array $data): int
    {
        // Default earned_at to now (or use what was passed in for backdated imports)
        $earnedAt = $data['earned_at'] ?? date('Y-m-d H:i:s');

        // Calculate expiry — only for positive (earned) transactions, unless caller overrode
        $expiresAt = $data['expires_at'] ?? null;
        if ($expiresAt === null && (int)$data['points'] > 0) {
            $expiresAt = Setting::calculateExpiry($earnedAt);
        }

        return Database::insert(
            'INSERT INTO point_transactions
                (customer_id, brand_id, batch_id, points, transaction_type,
                 period_year, period_month, period_date, description, created_by,
                 earned_at, expires_at)
             VALUES
                (:cid, :bid, :batch, :pts, :ttype, :py, :pm, :pd, :desc, :uid,
                 :earned, :expires)',
            [
                ':cid'     => $data['customer_id'],
                ':bid'     => $data['brand_id'],
                ':batch'   => $data['batch_id'] ?? null,
                ':pts'     => $data['points'],
                ':ttype'   => $data['transaction_type'] ?? 'import',
                ':py'      => $data['period_year'],
                ':pm'      => $data['period_month'] ?? null,
                ':pd'      => $data['period_date'],
                ':desc'    => $data['description'] ?? null,
                ':uid'     => $data['created_by'] ?? null,
                ':earned'  => $earnedAt,
                ':expires' => $expiresAt,
            ]
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM point_transactions WHERE id = :id', [':id' => $id]);
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM point_transactions WHERE id = :id', [':id' => $id]);
    }
}
