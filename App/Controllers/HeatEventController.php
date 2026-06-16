<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\HeatEvent;

class HeatEventController
{
    public function index(): string
    {
        if (!Auth::can('events.view')) { http_response_code(403); return View::render('errors/403'); }
        $year = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : null;
        return View::render('events.index', [
            'events'        => HeatEvent::all(false, $year),
            'years'         => HeatEvent::years(),
            'selectedYear'  => $year,
        ]);
    }

    public function create(): string
    {
        if (!Auth::can('events.create')) { http_response_code(403); return View::render('errors/403'); }
        $old = $_SESSION['old'] ?? [];
        unset($_SESSION['old']);
        return View::render('events.create', [
            'old'  => $old,
            'years'=> HeatEvent::years(),
        ]);
    }

    public function store(): void
    {
        if (!Auth::can('events.create')) { http_response_code(403); echo View::render('errors/403'); return; }

        $data = $this->validate($_POST);
        if (!empty($data['_errors'])) {
            $_SESSION['old'] = $_POST;
            flash('error', implode(' ', $data['_errors']));
            redirect('/catalog/new');
        }

        $data['created_by'] = (int)(auth()['id'] ?? 0);
        $id = HeatEvent::create($data);

        flash('success', 'Event "' . $data['name'] . '" created.');
        redirect('/catalog/' . $id);
    }

    public function show(int $id): string
    {
        if (!Auth::can('events.view')) { http_response_code(403); return View::render('errors/403'); }
        $event = HeatEvent::find($id);
        if (!$event) { http_response_code(404); return View::render('errors/404'); }
        return View::render('events.show', ['event' => $event]);
    }

    public function edit(int $id): string
    {
        if (!Auth::can('events.edit')) { http_response_code(403); return View::render('errors/403'); }
        $event = HeatEvent::find($id);
        if (!$event) { http_response_code(404); return View::render('errors/404'); }
        return View::render('events.edit', [
            'event' => $event,
            'years' => HeatEvent::years(),
        ]);
    }

    public function update(int $id): void
    {
        if (!Auth::can('events.edit')) { http_response_code(403); echo View::render('errors/403'); return; }
        $event = HeatEvent::find($id);
        if (!$event) { http_response_code(404); echo View::render('errors/404'); return; }

        $data = $this->validate($_POST, $id);
        if (!empty($data['_errors'])) {
            flash('error', implode(' ', $data['_errors']));
            redirect('/catalog/' . $id . '/edit');
        }

        HeatEvent::update($id, $data);
        flash('success', 'Event updated.');
        redirect('/catalog/' . $id);
    }

    public function destroy(int $id): void
    {
        if (!Auth::can('events.delete')) { http_response_code(403); echo View::render('errors/403'); return; }
        HeatEvent::delete($id);
        flash('success', 'Event removed.');
        redirect('/catalog');
    }

    /**
     * Show the bulk pricing page — table of all events × year with
     * inline editable points-per-day, duration, and active toggle.
     */
    public function pricing(): string
    {
        if (!Auth::can('events.edit')) { http_response_code(403); return View::render('errors/403'); }
        $year = isset($_GET['year']) && $_GET['year'] !== '' ? (int)$_GET['year'] : null;
        return View::render('events.pricing', [
            'grouped'       => HeatEvent::groupedByYearCategory($year),
            'years'         => HeatEvent::years(),
            'selectedYear'  => $year,
            'categories'    => HeatEvent::CATEGORIES,
        ]);
    }

    /** Save bulk pricing updates. */
    public function pricingUpdate(): void
    {
        if (!Auth::can('events.edit')) { http_response_code(403); echo View::render('errors/403'); return; }

        $updates = $_POST['events'] ?? [];
        if (!is_array($updates)) $updates = [];

        // Flatten the form structure into a list
        $list = [];
        foreach ($updates as $id => $row) {
            $list[] = [
                'id'             => (int)$id,
                'points_per_day' => (float)($row['points_per_day'] ?? 0),
                'duration_days'  => (int)($row['duration_days']  ?? 1),
                'is_active'      => !empty($row['is_active']),
            ];
        }

        $n = HeatEvent::bulkUpdatePricing($list);
        flash('success', "Updated pricing for $n event(s).");
        $back = '/catalog/pricing';
        if (!empty($_POST['year'])) $back .= '?year=' . (int)$_POST['year'];
        redirect($back);
    }

    /** Clone an event to another year. */
    public function cloneEvent(int $id): void
    {
        if (!Auth::can('events.create')) { http_response_code(403); echo View::render('errors/403'); return; }
        $targetYear = (int)($_POST['target_year'] ?? 0);
        if ($targetYear < 2020 || $targetYear > 2100) {
            flash('error', 'Invalid target year.');
            redirect('/catalog/' . $id);
        }
        $newId = HeatEvent::cloneToYear($id, $targetYear, (int)(auth()['id'] ?? 0));
        if (!$newId) {
            flash('error', 'Could not clone event.');
            redirect('/catalog/' . $id);
        }
        flash('success', 'Cloned to ' . $targetYear . '. Review dates and activate when ready.');
        redirect('/catalog/' . $newId . '/edit');
    }

    private function validate(array $input, ?int $exceptId = null): array
    {
        $errors = [];
        $name = trim($input['name'] ?? '');
        if ($name === '') $errors[] = 'Event name is required.';
        if (mb_strlen($name) > 180) $errors[] = 'Event name is too long (180 chars max).';

        $perDay = (float)($input['points_per_day'] ?? 0);
        $days   = max(1, (int)($input['duration_days'] ?? 1));
        if ($perDay < 0) $errors[] = 'Points per day cannot be negative.';
        if ($days  < 1)  $errors[] = 'Duration must be at least 1 day.';

        $year = isset($input['event_year']) && $input['event_year'] !== ''
            ? (int)$input['event_year']
            : null;
        if ($year !== null && ($year < 2020 || $year > 2100)) {
            $errors[] = 'Event year must be between 2020 and 2100.';
        }

        $slug = trim($input['slug'] ?? '');
        if ($slug === '') $slug = HeatEvent::makeSlug($name);
        $slug = HeatEvent::makeSlug($slug);
        if (HeatEvent::slugExists($slug, $exceptId)) {
            $slug = $slug . '-' . substr((string)time(), -5);
        }

        $startsAt = $this->parseDateTime($input['event_starts_at'] ?? '');
        $endsAt   = $this->parseDateTime($input['event_ends_at']   ?? '');
        if ($startsAt && $endsAt && strtotime($endsAt) < strtotime($startsAt)) {
            $errors[] = 'Event end time must be after start time.';
        }

        $rOpen  = $this->parseDateTime($input['redemption_opens_at']  ?? '');
        $rClose = $this->parseDateTime($input['redemption_closes_at'] ?? '');
        if ($rOpen && $rClose && strtotime($rClose) < strtotime($rOpen)) {
            $errors[] = 'Redemption close time must be after open time.';
        }

        $totalSlots = $input['total_slots'] ?? '';
        $totalSlots = ($totalSlots === '' || $totalSlots === null) ? null : max(0, (int)$totalSlots);

        $category = trim($input['category'] ?? '') ?: null;
        if ($category && !array_key_exists($category, HeatEvent::CATEGORIES)) {
            $category = null;  // unknown category — store as null rather than reject
        }

        return [
            'name'                 => $name,
            'slug'                 => $slug,
            'description'          => trim($input['description'] ?? '') ?: null,
            'points_per_day'       => $perDay,
            'duration_days'        => $days,
            'event_year'           => $year,
            'category'             => $category,
            'display_order'        => (int)($input['display_order'] ?? 0),
            'event_starts_at'      => $startsAt,
            'event_ends_at'        => $endsAt,
            'location'             => trim($input['location'] ?? '') ?: null,
            'total_slots'          => $totalSlots,
            'image_url'            => trim($input['image_url'] ?? '') ?: null,
            'is_active'            => !empty($input['is_active']),
            'redemption_opens_at'  => $rOpen,
            'redemption_closes_at' => $rClose,
            'notes'                => trim($input['notes'] ?? '') ?: null,
            '_errors'              => $errors,
        ];
    }

    private function parseDateTime(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') return null;
        $ts = strtotime($value);
        if ($ts === false) return null;
        return date('Y-m-d H:i:s', $ts);
    }
}
