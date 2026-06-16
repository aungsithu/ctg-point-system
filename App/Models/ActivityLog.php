<?php
namespace App\Models;

use App\Core\Database;

class ActivityLog
{
    /**
     * Write a log entry. Silently swallows exceptions so a logging
     * failure never breaks the main action.
     */
    public static function write(string $action, string $description, ?int $userId = null): void
    {
        try {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR']
                ?? $_SERVER['REMOTE_ADDR']
                ?? null;
            // Take first IP if comma-separated
            if ($ip) $ip = trim(explode(',', $ip)[0]);

            Database::execute(
                'INSERT INTO activity_logs (user_id, action, description, ip_address)
                 VALUES (:uid, :action, :desc, :ip)',
                [
                    ':uid'    => $userId,
                    ':action' => $action,
                    ':desc'   => $description,
                    ':ip'     => $ip,
                ]
            );
        } catch (\Throwable $e) {
            // Never let logging crash the app
        }
    }

    /**
     * Paginated log entries with optional filters.
     */
    public static function paginate(array $filters = [], int $page = 1, int $perPage = 50): array
    {
        $where  = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[]           = 'l.action = :action';
            $params[':action'] = $filters['action'];
        }
        if (!empty($filters['user_id'])) {
            $where[]            = 'l.user_id = :uid';
            $params[':uid']     = (int)$filters['user_id'];
        }
        if (!empty($filters['q'])) {
            $where[]        = 'l.description LIKE :q';
            $params[':q']   = '%' . $filters['q'] . '%';
        }

        $whereStr = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $total = (int)(Database::fetch(
            "SELECT COUNT(*) AS c FROM activity_logs l $whereStr", $params
        )['c'] ?? 0);

        $offset   = ($page - 1) * $perPage;
        $lastPage = max(1, (int)ceil($total / $perPage));

        $rows = Database::fetchAll(
            "SELECT l.*, u.username, u.full_name
             FROM activity_logs l
             LEFT JOIN users u ON u.id = l.user_id
             $whereStr
             ORDER BY l.id DESC
             LIMIT :lim OFFSET :off",
            array_merge($params, [':lim' => $perPage, ':off' => $offset])
        );

        return [
            'data'         => $rows,
            'total'        => $total,
            'current_page' => $page,
            'last_page'    => $lastPage,
            'per_page'     => $perPage,
        ];
    }

    /** Distinct action types — for the filter dropdown. */
    public static function actions(): array
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT action FROM activity_logs ORDER BY action ASC'
        );
        return array_column($rows, 'action');
    }
}
