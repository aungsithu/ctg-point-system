<?php
namespace App\Models;

use App\Core\Database;

class Redemption
{
    /** Generate a unique short code like RDM-2026-A4F2 */
    public static function generateCode(): string
    {
        do {
            $code = 'RDM-' . date('Y') . '-' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 4));
            $exists = Database::fetch('SELECT id FROM redemptions WHERE redemption_code = :c', [':c' => $code]);
        } while ($exists);
        return $code;
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO redemptions
                (redemption_code, customer_id, event_id, brand_id, points, quantity,
                 redeem_for, recipient_name, recipient_email, recipient_phone, recipient_license,
                 notes, status, created_by)
             VALUES
                (:code, :cid, :eid, :bid, :pts, :qty,
                 :rfor, :rname, :remail, :rphone, :rlicense,
                 :notes, :status, :uid)',
            [
                ':code'     => $data['redemption_code'],
                ':cid'      => $data['customer_id'],
                ':eid'      => $data['event_id'],
                ':bid'      => $data['brand_id'],
                ':pts'      => $data['points'],
                ':qty'      => $data['quantity'] ?? 1,
                ':rfor'     => $data['redeem_for'] ?? 'self',
                ':rname'    => $data['recipient_name'] ?? null,
                ':remail'   => $data['recipient_email'] ?? null,
                ':rphone'   => $data['recipient_phone'] ?? null,
                ':rlicense' => $data['recipient_license'] ?? null,
                ':notes'    => $data['notes'] ?? null,
                ':status'   => $data['status'] ?? 'pending',
                ':uid'      => $data['created_by'] ?? null,
            ]
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT r.*,
                    c.name AS customer_name,
                    e.name AS event_name, e.slug AS event_slug,
                    e.event_starts_at, e.location AS event_location,
                    b.name AS brand_name, b.code AS brand_code,
                    cu.full_name AS created_by_name,
                    au.full_name AS approved_by_name,
                    fu.full_name AS fulfilled_by_name,
                    xu.full_name AS cancelled_by_name
             FROM redemptions r
             JOIN customers c ON c.id = r.customer_id
             JOIN heat_events e ON e.id = r.event_id
             JOIN brands b ON b.id = r.brand_id
             LEFT JOIN users cu ON cu.id = r.created_by
             LEFT JOIN users au ON au.id = r.approved_by
             LEFT JOIN users fu ON fu.id = r.fulfilled_by
             LEFT JOIN users xu ON xu.id = r.cancelled_by
             WHERE r.id = :id LIMIT 1',
            [':id' => $id]
        );
    }

    public static function all(array $filters = []): array
    {
        $sql = 'SELECT r.*, c.name AS customer_name, e.name AS event_name,
                       b.name AS brand_name, b.code AS brand_code
                FROM redemptions r
                JOIN customers c ON c.id = r.customer_id
                JOIN heat_events e ON e.id = r.event_id
                JOIN brands b ON b.id = r.brand_id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['status'])) {
            $sql .= ' AND r.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['customer_id'])) {
            $sql .= ' AND r.customer_id = :cid';
            $params[':cid'] = (int)$filters['customer_id'];
        }
        if (!empty($filters['event_id'])) {
            $sql .= ' AND r.event_id = :eid';
            $params[':eid'] = (int)$filters['event_id'];
        }

        $sql .= ' ORDER BY r.created_at DESC';
        return Database::fetchAll($sql, $params);
    }

    public static function forCustomer(int $customerId): array
    {
        return Database::fetchAll(
            'SELECT r.*, e.name AS event_name, e.event_starts_at,
                    b.name AS brand_name, b.code AS brand_code
             FROM redemptions r
             JOIN heat_events e ON e.id = r.event_id
             JOIN brands b ON b.id = r.brand_id
             WHERE r.customer_id = :cid
             ORDER BY r.created_at DESC',
            [':cid' => $customerId]
        );
    }

    public static function approve(int $id, int $userId): void
    {
        Database::execute(
            'UPDATE redemptions
             SET status = "approved", approved_by = :u, approved_at = NOW()
             WHERE id = :id AND status = "pending"',
            [':u' => $userId, ':id' => $id]
        );
    }

    public static function fulfill(int $id, int $userId): void
    {
        Database::execute(
            'UPDATE redemptions
             SET status = "fulfilled", fulfilled_by = :u, fulfilled_at = NOW()
             WHERE id = :id AND status IN ("pending","approved")',
            [':u' => $userId, ':id' => $id]
        );
    }

    public static function cancel(int $id, int $userId, ?string $reason = null): void
    {
        Database::execute(
            'UPDATE redemptions
             SET status = "cancelled", cancelled_by = :u, cancelled_at = NOW(), cancelled_reason = :r
             WHERE id = :id',
            [':u' => $userId, ':id' => $id, ':r' => $reason]
        );
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM redemptions WHERE id = :id', [':id' => $id]);
    }
}
