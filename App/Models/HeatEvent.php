<?php
namespace App\Models;

use App\Core\Database;

class HeatEvent
{
    /** Common categories — used for grouping in admin UI. Free-text in DB. */
    public const CATEGORIES = [
        'congress'     => 'Congress',
        'pre_congress' => 'Pre Congress Workshop',
        'workshop'     => 'Workshop',
        'course'       => 'Course',
        'other'        => 'Other',
    ];

    public static function all(bool $activeOnly = false, ?int $year = null): array
    {
        $sql = 'SELECT e.*, u.full_name AS creator_name
                FROM heat_events e
                LEFT JOIN users u ON u.id = e.created_by';
        $where = [];
        $params = [];
        if ($activeOnly) {
            $where[] = 'e.is_active = 1';
        }
        if ($year !== null) {
            $where[] = 'e.event_year = :yr';
            $params[':yr'] = $year;
        }
        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY e.event_year DESC,
                           e.category ASC,
                           e.display_order ASC,
                           e.event_starts_at IS NULL,
                           e.event_starts_at ASC,
                           e.name ASC';
        return Database::fetchAll($sql, $params);
    }

    /** Return distinct years that have events (for the year-filter dropdown). */
    public static function years(): array
    {
        $rows = Database::fetchAll(
            'SELECT DISTINCT event_year FROM heat_events
             WHERE event_year IS NOT NULL
             ORDER BY event_year DESC'
        );
        return array_map(fn ($r) => (int)$r['event_year'], $rows);
    }

    /**
     * Group events by year > category for the admin bulk-pricing page.
     * Returns: [year => [category_slug => [event, ...], ...], ...]
     */
    public static function groupedByYearCategory(?int $year = null): array
    {
        $events = self::all(false, $year);
        $grouped = [];
        foreach ($events as $ev) {
            $y   = (int)($ev['event_year'] ?? 0);
            $cat = $ev['category'] ?: 'other';
            $grouped[$y][$cat][] = $ev;
        }
        return $grouped;
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM heat_events WHERE id = :id', [':id' => $id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM heat_events WHERE slug = :s LIMIT 1', [':s' => $slug]);
    }

    public static function create(array $data): int
    {
        // Derived: point_cost = points_per_day × duration_days
        $perDay = (float)($data['points_per_day'] ?? 0);
        $days   = max(1, (int)($data['duration_days'] ?? 1));
        $cost   = $perDay * $days;
        if (isset($data['point_cost']) && (float)$data['point_cost'] > 0 && $perDay === 0.0) {
            // Backwards compat — if only point_cost given, treat as a 1-day flat cost
            $cost   = (float)$data['point_cost'];
            $perDay = $cost;
            $days   = 1;
        }

        return Database::insert(
            'INSERT INTO heat_events
                (name, slug, description, point_cost, points_per_day, duration_days,
                 event_year, category, display_order,
                 event_starts_at, event_ends_at, location, total_slots,
                 image_url, is_active, redemption_opens_at, redemption_closes_at,
                 notes, created_by)
             VALUES
                (:name, :slug, :desc, :cost, :perday, :days,
                 :year, :cat, :ord,
                 :starts, :ends, :loc, :slots,
                 :img, :active, :ropen, :rclose,
                 :notes, :uid)',
            [
                ':name'   => $data['name'],
                ':slug'   => $data['slug'],
                ':desc'   => $data['description'] ?? null,
                ':cost'   => $cost,
                ':perday' => $perDay,
                ':days'   => $days,
                ':year'   => $data['event_year'] ?? null,
                ':cat'    => $data['category'] ?? null,
                ':ord'    => (int)($data['display_order'] ?? 0),
                ':starts' => $data['event_starts_at'] ?? null,
                ':ends'   => $data['event_ends_at'] ?? null,
                ':loc'    => $data['location'] ?? null,
                ':slots'  => $data['total_slots'] ?? null,
                ':img'    => $data['image_url'] ?? null,
                ':active' => !empty($data['is_active']) ? 1 : 0,
                ':ropen'  => $data['redemption_opens_at'] ?? null,
                ':rclose' => $data['redemption_closes_at'] ?? null,
                ':notes'  => $data['notes'] ?? null,
                ':uid'    => $data['created_by'] ?? null,
            ]
        );
    }

    public static function update(int $id, array $data): void
    {
        $perDay = (float)($data['points_per_day'] ?? 0);
        $days   = max(1, (int)($data['duration_days'] ?? 1));
        $cost   = $perDay * $days;
        if (isset($data['point_cost']) && (float)$data['point_cost'] > 0 && $perDay === 0.0) {
            $cost   = (float)$data['point_cost'];
            $perDay = $cost;
            $days   = 1;
        }

        Database::execute(
            'UPDATE heat_events SET
                name = :name, slug = :slug, description = :desc,
                point_cost = :cost, points_per_day = :perday, duration_days = :days,
                event_year = :year, category = :cat, display_order = :ord,
                event_starts_at = :starts, event_ends_at = :ends, location = :loc,
                total_slots = :slots, image_url = :img, is_active = :active,
                redemption_opens_at = :ropen, redemption_closes_at = :rclose,
                notes = :notes
             WHERE id = :id',
            [
                ':name'   => $data['name'],
                ':slug'   => $data['slug'],
                ':desc'   => $data['description'] ?? null,
                ':cost'   => $cost,
                ':perday' => $perDay,
                ':days'   => $days,
                ':year'   => $data['event_year'] ?? null,
                ':cat'    => $data['category'] ?? null,
                ':ord'    => (int)($data['display_order'] ?? 0),
                ':starts' => $data['event_starts_at'] ?? null,
                ':ends'   => $data['event_ends_at'] ?? null,
                ':loc'    => $data['location'] ?? null,
                ':slots'  => $data['total_slots'] ?? null,
                ':img'    => $data['image_url'] ?? null,
                ':active' => !empty($data['is_active']) ? 1 : 0,
                ':ropen'  => $data['redemption_opens_at'] ?? null,
                ':rclose' => $data['redemption_closes_at'] ?? null,
                ':notes'  => $data['notes'] ?? null,
                ':id'     => $id,
            ]
        );
    }

    /**
     * Bulk-update just the pricing/availability for many events at once.
     * Used by the admin pricing page.
     *
     * @param array $updates  [['id' => 1, 'points_per_day' => 10000, 'duration_days' => 3, 'is_active' => 1], ...]
     */
    public static function bulkUpdatePricing(array $updates): int
    {
        $count = 0;
        foreach ($updates as $u) {
            $id = (int)($u['id'] ?? 0);
            if ($id <= 0) continue;
            $perDay = max(0, (float)($u['points_per_day'] ?? 0));
            $days   = max(1, (int)($u['duration_days'] ?? 1));
            $cost   = $perDay * $days;
            $active = !empty($u['is_active']) ? 1 : 0;

            Database::execute(
                'UPDATE heat_events
                 SET points_per_day = :pd, duration_days = :dd,
                     point_cost = :pc, is_active = :a
                 WHERE id = :id',
                [
                    ':pd' => $perDay,
                    ':dd' => $days,
                    ':pc' => $cost,
                    ':a'  => $active,
                    ':id' => $id,
                ]
            );
            $count++;
        }
        return $count;
    }

    /**
     * Clone an event to a new year. Copies pricing/category/name but
     * resets slots_used, dates (admin sets new dates), and bumps the year.
     */
    public static function cloneToYear(int $sourceId, int $targetYear, ?int $userId = null): ?int
    {
        $src = self::find($sourceId);
        if (!$src) return null;

        $sourceYear = (int)($src['event_year'] ?? 0);
        $newName = $src['name'];
        // Replace old year in name with new year, or append it if absent
        if ($sourceYear > 0 && strpos($newName, (string)$sourceYear) !== false) {
            $newName = str_replace((string)$sourceYear, (string)$targetYear, $newName);
        } else {
            $newName = $newName . ' ' . $targetYear;
        }

        $newSlug = self::makeSlug($newName);
        if (self::slugExists($newSlug)) {
            $newSlug .= '-' . substr((string)time(), -5);
        }

        return self::create([
            'name'                 => $newName,
            'slug'                 => $newSlug,
            'description'          => $src['description'],
            'points_per_day'       => $src['points_per_day'],
            'duration_days'        => $src['duration_days'],
            'event_year'           => $targetYear,
            'category'             => $src['category'],
            'display_order'        => $src['display_order'],
            'event_starts_at'      => null,    // admin sets new dates
            'event_ends_at'        => null,
            'location'             => $src['location'],
            'total_slots'          => $src['total_slots'],
            'image_url'            => $src['image_url'],
            'is_active'            => 0,       // start disabled until admin reviews
            'redemption_opens_at'  => null,
            'redemption_closes_at' => null,
            'notes'                => $src['notes'],
            'created_by'           => $userId,
        ]);
    }

    public static function delete(int $id): void
    {
        Database::execute('DELETE FROM heat_events WHERE id = :id', [':id' => $id]);
    }

    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $sql = 'SELECT id FROM heat_events WHERE slug = :s';
        $params = [':s' => $slug];
        if ($exceptId !== null) {
            $sql .= ' AND id != :id';
            $params[':id'] = $exceptId;
        }
        $sql .= ' LIMIT 1';
        return Database::fetch($sql, $params) !== null;
    }

    /** Generate a URL-safe slug from a name */
    public static function makeSlug(string $name): string
    {
        $slug = mb_strtolower(trim($name), 'UTF-8');
        $slug = preg_replace('/[\/\\\\\s]+/u', '-', $slug);
        $slug = preg_replace('/[^\p{L}\p{N}\-]/u', '', $slug);
        $slug = preg_replace('/-+/', '-', $slug);
        $slug = trim($slug, '-');
        return $slug ?: 'event-' . time();
    }

    /** Compute event status: upcoming / ongoing / past / inactive / open */
    public static function computeStatus(array $event): string
    {
        if (!$event['is_active']) return 'inactive';

        $now   = time();
        $start = $event['event_starts_at'] ? strtotime($event['event_starts_at']) : null;
        $end   = $event['event_ends_at']   ? strtotime($event['event_ends_at'])   : null;

        if ($start === null) return 'open';
        if ($now < $start) return 'upcoming';
        if ($end !== null && $now <= $end) return 'ongoing';
        if ($end === null && $now < $start + 86400) return 'ongoing';
        return 'past';
    }
}
