<?php
namespace App\Models;

use App\Core\Database;

class Customer
{
    public static function normalize(string $name): string
    {
        $n = trim($name);
        $n = preg_replace('/\s+/u', ' ', $n);
        return mb_strtolower($n, 'UTF-8');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM customers WHERE id = :id', [':id' => $id]);
    }

    public static function findByName(string $name): ?array
    {
        return Database::fetch(
            'SELECT * FROM customers WHERE name_normalized = :n LIMIT 1',
            [':n' => self::normalize($name)]
        );
    }

    public static function firstOrCreate(string $name): int
    {
        $existing = self::findByName($name);
        if ($existing) return (int)$existing['id'];
        return Database::insert(
            'INSERT INTO customers (name, name_normalized) VALUES (:n, :nn)',
            [':n' => trim($name), ':nn' => self::normalize($name)]
        );
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO customers (name, name_normalized, phone, email, notes,
                billing_address, medical_license, license_type, account_status)
             VALUES (:n, :nn, :p, :e, :note, :addr, :lic, :ltype, :status)',
            [
                ':n'      => $data['name'],
                ':nn'     => self::normalize($data['name']),
                ':p'      => $data['phone']           ?? null,
                ':e'      => $data['email']           ?? null,
                ':note'   => $data['notes']           ?? null,
                ':addr'   => $data['billing_address'] ?? null,
                ':lic'    => $data['medical_license'] ?? null,
                ':ltype'  => $data['license_type']    ?? null,
                ':status' => $data['account_status']  ?? 'imported',
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        Database::execute(
            'UPDATE customers SET name=:n, name_normalized=:nn, phone=:p, email=:e, notes=:note,
                billing_address=:addr, medical_license=:lic, license_type=:ltype
             WHERE id=:id',
            [
                ':id'    => $id,
                ':n'     => $data['name'],
                ':nn'    => self::normalize($data['name']),
                ':p'     => $data['phone']           ?? null,
                ':e'     => $data['email']           ?? null,
                ':note'  => $data['notes']           ?? null,
                ':addr'  => $data['billing_address'] ?? null,
                ':lic'   => $data['medical_license'] ?? null,
                ':ltype' => $data['license_type']    ?? null,
            ]
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM customers WHERE id = :id', [':id' => $id]);
    }

    /** Get customers awaiting admin approval (registered but not yet active). */
    public static function pendingApprovals(): array
    {
        return Database::fetchAll(
            'SELECT * FROM customers
             WHERE account_status = "pending_approval"
             ORDER BY registered_at DESC, id DESC'
        );
    }

    /** Count of pending approvals (for sidebar badge). */
    public static function pendingApprovalCount(): int
    {
        $row = Database::fetch(
            'SELECT COUNT(*) AS c FROM customers WHERE account_status = "pending_approval"'
        );
        return (int)($row['c'] ?? 0);
    }

    /** Approve a registered customer. */
    public static function approve(int $id, int $approvedBy): void
    {
        Database::execute(
            'UPDATE customers
             SET account_status = "active", approved_by = :u, approved_at = NOW()
             WHERE id = :id AND account_status = "pending_approval"',
            [':u' => $approvedBy, ':id' => $id]
        );
    }

    /** Reject a registered customer (suspend their account). */
    public static function reject(int $id, int $rejectedBy): void
    {
        Database::execute(
            'UPDATE customers
             SET account_status = "suspended", approved_by = :u, approved_at = NOW()
             WHERE id = :id',
            [':u' => $rejectedBy, ':id' => $id]
        );
    }

    /** Suspend an active customer. */
    public static function suspend(int $id): void
    {
        Database::execute(
            'UPDATE customers SET account_status = "suspended" WHERE id = :id',
            [':id' => $id]
        );
    }

    /** Reactivate a suspended customer. */
    public static function reactivate(int $id): void
    {
        Database::execute(
            'UPDATE customers SET account_status = "active" WHERE id = :id',
            [':id' => $id]
        );
    }

    /**
     * Paginated list with search and current totals per brand.
     */
    public static function paginate(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $page = max(1, $page);
        $offset = ($page - 1) * $perPage;

        $where = [];
        $params = [];
        if (!empty($filters['q'])) {
            $where[] = 'c.name LIKE :q';
            $params[':q'] = '%' . $filters['q'] . '%';
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $periodJoin = '';
        $periodParams = [];
        if (!empty($filters['year'])) {
            $periodJoin = ' AND pt.period_year = :year';
            $periodParams[':year'] = (int)$filters['year'];
        }
        if (!empty($filters['month'])) {
            $periodJoin .= ' AND pt.period_month = :month';
            $periodParams[':month'] = (int)$filters['month'];
        }

        $total = (int)Database::fetch("SELECT COUNT(*) AS c FROM customers c $whereSql", $params)['c'];

        $sql = "
            SELECT
                c.id,
                c.name,
                COALESCE(SUM(CASE WHEN b.code = 'celtac'     THEN pt.points END), 0) AS pts_celtac,
                COALESCE(SUM(CASE WHEN b.code = 'celtac_lab' THEN pt.points END), 0) AS pts_celtac_lab,
                COALESCE(SUM(CASE WHEN b.code = 'troya'      THEN pt.points END), 0) AS pts_troya,
                COALESCE(SUM(CASE WHEN b.code = 'wurx'       THEN pt.points END), 0) AS pts_wurx,
                COALESCE(SUM(CASE WHEN b.code = 'heat'       THEN pt.points END), 0) AS pts_heat,
                COALESCE(SUM(pt.points), 0) AS pts_total
            FROM customers c
            LEFT JOIN point_transactions pt
              ON pt.customer_id = c.id $periodJoin
            LEFT JOIN brands b ON b.id = pt.brand_id
            $whereSql
            GROUP BY c.id, c.name
            ORDER BY c.name ASC
            LIMIT $perPage OFFSET $offset
        ";

        $rows = Database::fetchAll($sql, array_merge($params, $periodParams));

        return [
            'data'        => $rows,
            'total'       => $total,
            'per_page'    => $perPage,
            'current_page'=> $page,
            'last_page'   => max(1, (int)ceil($total / $perPage)),
        ];
    }

    /**
     * Get full customer profile with per-brand totals + transaction list.
     */
    public static function profile(int $id): array
    {
        $customer = self::find($id);
        if (!$customer) return [];

        // Per-brand balances using lot accounting (consumed lots subtract correctly)
        $brandBalances = PointLot::balancesByBrand($id);
        $brandTotals = array_values($brandBalances);

        // Overall totals from brand balances
        $activeAll = 0.0;
        $expiredAll = 0.0;
        $totalAll = 0.0;
        foreach ($brandBalances as $b) {
            $activeAll  += (float)$b['active_points'];
            $expiredAll += (float)$b['expired_points'];
            $totalAll   += (float)$b['total_points'];
        }

        // All available lots (across brands), sorted by expiry — used by upcoming-expiry panel
        $allLots = PointLot::availableForCustomer($id, null, false);

        // Next expiry (soonest-expiring lot)
        $nextExpiry = null;
        foreach ($allLots as $lot) {
            if ($lot['expires_at'] === null) continue;
            $nextExpiry = [
                'expires_on'      => $lot['expires_at'],
                'points_in_window' => 0,
            ];
            $earliestDate = date('Y-m-d', strtotime($lot['expires_at']));
            // Sum all points expiring on the same day
            foreach ($allLots as $l) {
                if ($l['expires_at'] && date('Y-m-d', strtotime($l['expires_at'])) === $earliestDate) {
                    $nextExpiry['points_in_window'] += (float)$l['available_points'];
                }
            }
            break;
        }

        // Expiry buckets — next 12 months grouped
        $bucketMap = [];
        foreach ($allLots as $lot) {
            if ($lot['expires_at'] === null) continue;
            $monthKey = date('Y-m', strtotime($lot['expires_at']));
            if (!isset($bucketMap[$monthKey])) {
                $bucketMap[$monthKey] = [
                    'expiry_month'  => $monthKey,
                    'tx_count'      => 0,
                    'points_total'  => 0,
                    'earliest'      => $lot['expires_at'],
                ];
            }
            $bucketMap[$monthKey]['tx_count']++;
            $bucketMap[$monthKey]['points_total'] += (float)$lot['available_points'];
            if ($lot['expires_at'] < $bucketMap[$monthKey]['earliest']) {
                $bucketMap[$monthKey]['earliest'] = $lot['expires_at'];
            }
        }
        ksort($bucketMap);
        $expiryBuckets = array_slice(array_values($bucketMap), 0, 12);

        // Full transaction history (all positive earn lots and negative redeem entries)
        $transactions = Database::fetchAll(
            "SELECT pt.*, b.name AS brand_name, b.code AS brand_code,
                    ib.batch_label, ib.period_year AS batch_year, ib.period_month AS batch_month,
                    u.full_name AS created_by_name,
                    COALESCE((SELECT SUM(tc.points_consumed) FROM transaction_consumption tc
                              WHERE tc.earn_transaction_id = pt.id), 0) AS consumed_amount,
                    CASE
                        WHEN pt.points > 0 AND pt.expires_at IS NOT NULL AND pt.expires_at <= NOW() THEN 'expired'
                        WHEN pt.points > 0 AND pt.expires_at IS NOT NULL AND pt.expires_at <= DATE_ADD(NOW(), INTERVAL 30 DAY) THEN 'expiring_soon'
                        WHEN pt.points > 0 AND pt.expires_at IS NULL THEN 'no_expiry'
                        WHEN pt.points > 0 THEN 'active'
                        ELSE 'redeem'
                    END AS expiry_status
             FROM point_transactions pt
             LEFT JOIN brands b ON b.id = pt.brand_id
             LEFT JOIN import_batches ib ON ib.id = pt.batch_id
             LEFT JOIN users u ON u.id = pt.created_by
             WHERE pt.customer_id = :id
             ORDER BY pt.earned_at DESC, pt.id DESC",
            [':id' => $id]
        );

        // Import history — points earned per batch, grouped by batch, with per-brand breakdown
        $importHistory = Database::fetchAll(
            "SELECT
                ib.id              AS batch_id,
                ib.batch_label,
                ib.period_year,
                ib.period_month,
                ib.created_at      AS imported_at,
                u.full_name        AS imported_by,
                SUM(CASE WHEN b.code = 'celtac'     THEN pt.points ELSE 0 END) AS pts_celtac,
                SUM(CASE WHEN b.code = 'celtac_lab' THEN pt.points ELSE 0 END) AS pts_celtac_lab,
                SUM(CASE WHEN b.code = 'troya'      THEN pt.points ELSE 0 END) AS pts_troya,
                SUM(CASE WHEN b.code = 'wurx'       THEN pt.points ELSE 0 END) AS pts_wurx,
                SUM(CASE WHEN b.code = 'heat'       THEN pt.points ELSE 0 END) AS pts_heat,
                SUM(pt.points)     AS pts_total,
                MIN(pt.expires_at) AS earliest_expiry,
                MAX(pt.expires_at) AS latest_expiry
             FROM point_transactions pt
             JOIN import_batches ib ON ib.id = pt.batch_id
             JOIN brands b ON b.id = pt.brand_id
             LEFT JOIN users u ON u.id = ib.imported_by
             WHERE pt.customer_id = :id
               AND pt.transaction_type = 'import'
               AND pt.points > 0
             GROUP BY ib.id, ib.batch_label, ib.period_year, ib.period_month,
                      ib.created_at, u.full_name
             ORDER BY ib.created_at DESC",
            [':id' => $id]
        );

        return [
            'customer'        => $customer,
            'brand_totals'    => $brandTotals,
            'total_all'       => $totalAll,
            'active_all'      => $activeAll,
            'expired_all'     => $expiredAll,
            'next_expiry'     => $nextExpiry,
            'expiry_buckets'  => $expiryBuckets,
            'transactions'    => $transactions,
            'redemptions'     => \App\Models\Redemption::forCustomer($id),
            'lots'            => $allLots,
            'import_history'  => $importHistory,
        ];
    }

}
