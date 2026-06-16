<?php
namespace App\Models;

use App\Core\Database;

/**
 * A "lot" is an earn-transaction (positive points) with a specific expiry date.
 * Lots are consumed by redemptions FIFO — soonest-expiring first.
 *
 * Active balance per lot = original points - SUM(consumption rows pointing to it)
 */
class PointLot
{
    /**
     * Get all available (non-fully-consumed) lots for a customer, optionally filtered by brand.
     * Sorted by expiry ASC (soonest first), then by earn date ASC.
     *
     * Each row includes:
     *   - id (the earn transaction id)
     *   - brand_id, brand_code, brand_name
     *   - original_points
     *   - consumed_points (total already consumed)
     *   - available_points (= original - consumed)
     *   - earned_at, expires_at
     *   - is_expired (bool)
     *   - days_to_expiry (int, negative if past)
     */
    public static function availableForCustomer(int $customerId, ?int $brandId = null, bool $includeExpired = false): array
    {
        $sql = "SELECT
                    pt.id,
                    pt.brand_id,
                    b.code  AS brand_code,
                    b.name  AS brand_name,
                    pt.points AS original_points,
                    COALESCE((
                        SELECT SUM(tc.points_consumed)
                        FROM transaction_consumption tc
                        WHERE tc.earn_transaction_id = pt.id
                    ), 0) AS consumed_points,
                    pt.earned_at,
                    pt.expires_at,
                    CASE WHEN pt.expires_at IS NOT NULL AND pt.expires_at <= NOW() THEN 1 ELSE 0 END AS is_expired,
                    CASE WHEN pt.expires_at IS NULL THEN NULL
                         ELSE DATEDIFF(pt.expires_at, NOW())
                    END AS days_to_expiry
                FROM point_transactions pt
                JOIN brands b ON b.id = pt.brand_id
                WHERE pt.customer_id = :cid
                  AND pt.points > 0";

        $params = [':cid' => $customerId];
        if ($brandId !== null) {
            $sql .= " AND pt.brand_id = :bid";
            $params[':bid'] = $brandId;
        }
        if (!$includeExpired) {
            $sql .= " AND (pt.expires_at IS NULL OR pt.expires_at > NOW())";
        }

        $sql .= " ORDER BY pt.expires_at IS NULL, pt.expires_at ASC, pt.earned_at ASC, pt.id ASC";

        $rows = Database::fetchAll($sql, $params);

        // Compute available_points and filter out fully-consumed ones
        $out = [];
        foreach ($rows as $r) {
            $available = (float)$r['original_points'] - (float)$r['consumed_points'];
            if ($available <= 0) continue;
            $r['available_points'] = $available;
            $out[] = $r;
        }
        return $out;
    }

    /**
     * Total active (non-expired, non-consumed) points for a customer, optionally per brand.
     */
    public static function activeBalance(int $customerId, ?int $brandId = null): float
    {
        $lots = self::availableForCustomer($customerId, $brandId, false);
        $total = 0.0;
        foreach ($lots as $lot) {
            $total += (float)$lot['available_points'];
        }
        return $total;
    }

    /**
     * Get expired-but-still-on-record lots (for showing in history with "expired" badge).
     */
    public static function expiredForCustomer(int $customerId, ?int $brandId = null): array
    {
        $sql = "SELECT
                    pt.id,
                    pt.brand_id,
                    b.code AS brand_code,
                    b.name AS brand_name,
                    pt.points AS original_points,
                    COALESCE((
                        SELECT SUM(tc.points_consumed)
                        FROM transaction_consumption tc
                        WHERE tc.earn_transaction_id = pt.id
                    ), 0) AS consumed_points,
                    pt.earned_at,
                    pt.expires_at
                FROM point_transactions pt
                JOIN brands b ON b.id = pt.brand_id
                WHERE pt.customer_id = :cid
                  AND pt.points > 0
                  AND pt.expires_at IS NOT NULL
                  AND pt.expires_at <= NOW()";

        $params = [':cid' => $customerId];
        if ($brandId !== null) {
            $sql .= " AND pt.brand_id = :bid";
            $params[':bid'] = $brandId;
        }
        $sql .= " ORDER BY pt.expires_at DESC";

        return Database::fetchAll($sql, $params);
    }

    /**
     * Auto-pick lots FIFO across ALL brands (for "use all brands" redemption).
     * Sorts by expiry date ascending (soonest-expiring first) regardless of brand.
     * Returns array of [lot_id => points_to_consume], or null if not enough.
     */
    public static function pickFifoAllBrands(int $customerId, float $needed): ?array
    {
        $lots = self::availableForCustomer($customerId, null, false);
        // already sorted by expires_at ASC from the query
        $picks = [];
        $remaining = $needed;

        foreach ($lots as $lot) {
            if ($remaining <= 0) break;
            $take = min($remaining, (float)$lot['available_points']);
            if ($take > 0) {
                $picks[(int)$lot['id']] = $take;
                $remaining -= $take;
            }
        }

        if ($remaining > 0.001) return null;
        return $picks;
    }

    /**
     * Auto-pick lots FIFO style. Returns array of [lot_id => points_to_consume].
     * Returns null if not enough available.
     * If brandId is null, picks across ALL brands (cross-brand FIFO).
     */
    public static function pickFifo(int $customerId, int $brandId, float $needed): ?array
    {
        $lots = self::availableForCustomer($customerId, $brandId, false);
        $picks = [];
        $remaining = $needed;

        foreach ($lots as $lot) {
            if ($remaining <= 0) break;
            $take = min($remaining, (float)$lot['available_points']);
            if ($take > 0) {
                $picks[(int)$lot['id']] = $take;
                $remaining -= $take;
            }
        }

        if ($remaining > 0.001) return null;  // not enough points

        return $picks;
    }

    /**
     * Record consumption rows linking earn transactions to a redeem transaction.
     * $picks is [earn_tx_id => points_consumed].
     * Validates each lot has enough remaining before inserting.
     */
    public static function recordConsumption(array $picks, int $redeemTxId, int $redemptionId): void
    {
        foreach ($picks as $earnTxId => $pts) {
            // Verify lot has enough remaining (defense in depth)
            $row = Database::fetch(
                "SELECT pt.points AS original,
                        COALESCE((SELECT SUM(tc.points_consumed) FROM transaction_consumption tc
                                  WHERE tc.earn_transaction_id = pt.id), 0) AS consumed
                 FROM point_transactions pt WHERE pt.id = :id",
                [':id' => $earnTxId]
            );
            if (!$row) {
                throw new \RuntimeException("Earn transaction {$earnTxId} not found.");
            }
            $available = (float)$row['original'] - (float)$row['consumed'];
            if ($available + 0.001 < (float)$pts) {
                throw new \RuntimeException("Lot #{$earnTxId} has only {$available} points available, cannot consume {$pts}.");
            }

            Database::insert(
                'INSERT INTO transaction_consumption
                    (earn_transaction_id, redeem_transaction_id, redemption_id, points_consumed)
                 VALUES (:eid, :rid, :red, :pts)',
                [
                    ':eid' => $earnTxId,
                    ':rid' => $redeemTxId,
                    ':red' => $redemptionId,
                    ':pts' => $pts,
                ]
            );
        }
    }

    /**
     * For a cancelled redemption, remove the consumption rows so points go back to their lots.
     */
    public static function reverseConsumption(int $redemptionId): void
    {
        Database::execute(
            'DELETE FROM transaction_consumption WHERE redemption_id = :rid',
            [':rid' => $redemptionId]
        );
    }

    /**
     * Get the consumption breakdown for a specific redemption — which lots fed it.
     */
    public static function consumptionForRedemption(int $redemptionId): array
    {
        return Database::fetchAll(
            "SELECT tc.*,
                    pt.earned_at, pt.expires_at, pt.points AS lot_original_points,
                    b.name AS brand_name, b.code AS brand_code
             FROM transaction_consumption tc
             JOIN point_transactions pt ON pt.id = tc.earn_transaction_id
             JOIN brands b ON b.id = pt.brand_id
             WHERE tc.redemption_id = :rid
             ORDER BY pt.expires_at ASC",
            [':rid' => $redemptionId]
        );
    }

    /**
     * Per-brand active balance for a customer using lot accounting.
     * Returns array keyed by brand_id with: brand info + active_points + expired_points.
     */
    public static function balancesByBrand(int $customerId): array
    {
        $brands = Database::fetchAll(
            'SELECT id, code, name, display_order FROM brands ORDER BY display_order'
        );

        $out = [];
        foreach ($brands as $b) {
            $active = self::activeBalance($customerId, (int)$b['id']);

            // Sum expired points for this brand
            $expiredRow = Database::fetch(
                "SELECT COALESCE(SUM(pt.points -
                    COALESCE((SELECT SUM(tc.points_consumed) FROM transaction_consumption tc
                              WHERE tc.earn_transaction_id = pt.id), 0)
                ), 0) AS expired_total
                 FROM point_transactions pt
                 WHERE pt.customer_id = :cid
                   AND pt.brand_id = :bid
                   AND pt.points > 0
                   AND pt.expires_at IS NOT NULL
                   AND pt.expires_at <= NOW()",
                [':cid' => $customerId, ':bid' => (int)$b['id']]
            );

            $out[(int)$b['id']] = [
                'id'              => (int)$b['id'],
                'code'            => $b['code'],
                'name'            => $b['name'],
                'active_points'   => $active,
                'expired_points'  => (float)($expiredRow['expired_total'] ?? 0),
                'total_points'    => $active + (float)($expiredRow['expired_total'] ?? 0),
            ];
        }
        return $out;
    }
}
