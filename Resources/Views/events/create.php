<?php
use App\Core\View;
use App\Models\HeatEvent;
View::extend('layouts.app');
View::section('content');
$old = $old ?? [];
$currentYear = (int)date('Y');
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('events.crumb') ?></p>
        <h1 class="page-title"><?= t('events.new_title') ?></h1>
        <p class="page-sub"><?= t('events.new_sub') ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/catalog') ?>" class="btn btn-ghost"><?= t('events.back_to_events') ?></a>
    </div>
</div>

<div class="panel form-panel">
    <div class="panel-body">
        <form method="POST" action="<?= url('/catalog') ?>" id="eventForm">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label" for="name"><?= t('events.event_name') ?></label>
                    <input type="text" name="name" id="name" class="form-input"
                           value="<?= e($old['name'] ?? '') ?>" required maxlength="180" placeholder="<?= t('events.event_name_ph') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="category"><?= t('events.category_label') ?></label>
                    <select name="category" id="category" class="form-input">
                        <option value=""><?= t('events.category_select') ?></option>
                        <?php foreach (HeatEvent::CATEGORIES as $key => $label): ?>
                            <option value="<?= e($key) ?>" <?= ($old['category'] ?? '') === $key ? 'selected' : '' ?>>
                                <?= e(t('events.cat_' . $key)) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label" for="event_year"><?= t('events.event_year') ?></label>
                    <input type="number" name="event_year" id="event_year" class="form-input"
                           value="<?= e($old['event_year'] ?? $currentYear) ?>" min="2020" max="2100" placeholder="<?= t('events.event_year_ph') ?>">
                    <p class="form-hint"><?= t('events.event_year_hint') ?></p>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="description"><?= t('events.description_label') ?></label>
                <textarea name="description" id="description" class="form-input" rows="3"
                          placeholder="<?= t('events.description_ph') ?>"><?= e($old['description'] ?? '') ?></textarea>
            </div>

            <div class="form-divider"><span><?= t('events.point_cost') ?></span></div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="points_per_day"><?= t('events.points_per_day') ?></label>
                    <input type="number" name="points_per_day" id="points_per_day" class="form-input"
                           value="<?= e($old['points_per_day'] ?? '') ?>" min="0" step="100" required placeholder="<?= t('events.point_cost_ph') ?>">
                    <p class="form-hint"><?= t('events.points_per_day_hint') ?></p>
                </div>
                <div class="form-group">
                    <label class="form-label" for="duration_days"><?= t('events.duration_days') ?></label>
                    <input type="number" name="duration_days" id="duration_days" class="form-input"
                           value="<?= e($old['duration_days'] ?? 1) ?>" min="1" max="30" step="1" required>
                    <p class="form-hint"><?= t('events.duration_days_hint') ?></p>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('events.computed_total') ?></label>
                    <div id="computedTotal" style="
                        font-family: var(--font-display);
                        font-size: 28px;
                        font-weight: 500;
                        color: var(--brand, #c8351c);
                        padding: 6px 0;
                        font-variant-numeric: tabular-nums;
                    ">0</div>
                    <p class="form-hint"><?= t('common.points') ?></p>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="total_slots"><?= t('events.available_slots') ?></label>
                    <input type="number" name="total_slots" id="total_slots" class="form-input"
                           value="<?= e($old['total_slots'] ?? '') ?>" min="0" step="1" placeholder="<?= t('events.available_slots_ph') ?>">
                    <p class="form-hint"><?= t('events.available_slots_hint') ?></p>
                </div>
                <div class="form-group">
                    <label class="form-label" for="display_order"><?= t('events.display_order_label') ?></label>
                    <input type="number" name="display_order" id="display_order" class="form-input"
                           value="<?= e($old['display_order'] ?? 0) ?>" step="1">
                    <p class="form-hint"><?= t('events.display_order_hint') ?></p>
                </div>
            </div>

            <div class="form-divider"><span><?= t('events.event_schedule') ?></span></div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="event_starts_at"><?= t('events.event_starts') ?></label>
                    <input type="datetime-local" name="event_starts_at" id="event_starts_at" class="form-input"
                           value="<?= e($old['event_starts_at'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="event_ends_at"><?= t('events.event_ends') ?></label>
                    <input type="datetime-local" name="event_ends_at" id="event_ends_at" class="form-input"
                           value="<?= e($old['event_ends_at'] ?? '') ?>">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="location"><?= t('events.location_label') ?></label>
                    <input type="text" name="location" id="location" class="form-input"
                           value="<?= e($old['location'] ?? '') ?>" maxlength="255" placeholder="<?= t('events.location_ph') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="image_url"><?= t('events.image_url') ?> <span class="muted-text"><?= t('common.optional') ?></span></label>
                    <input type="url" name="image_url" id="image_url" class="form-input"
                           value="<?= e($old['image_url'] ?? '') ?>" maxlength="500" placeholder="https://...">
                </div>
            </div>

            <div class="form-divider"><span><?= t('events.redemption_window') ?></span></div>
            <p class="form-hint" style="margin-top:-12px;"><?= t('events.redemption_window_hint') ?></p>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label" for="redemption_opens_at"><?= t('events.redemption_opens') ?></label>
                    <input type="datetime-local" name="redemption_opens_at" id="redemption_opens_at" class="form-input"
                           value="<?= e($old['redemption_opens_at'] ?? '') ?>">
                </div>
                <div class="form-group">
                    <label class="form-label" for="redemption_closes_at"><?= t('events.redemption_closes') ?></label>
                    <input type="datetime-local" name="redemption_closes_at" id="redemption_closes_at" class="form-input"
                           value="<?= e($old['redemption_closes_at'] ?? '') ?>">
                </div>
            </div>

            <div class="form-divider"><span><?= t('events.settings') ?></span></div>

            <div class="form-group">
                <label class="form-label" for="notes"><?= t('events.internal_notes') ?> <span class="muted-text"><?= t('events.staff_only') ?></span></label>
                <textarea name="notes" id="notes" class="form-input" rows="2"
                          placeholder="<?= t('events.internal_notes_ph') ?>"><?= e($old['notes'] ?? '') ?></textarea>
            </div>

            <div class="form-group">
                <label class="form-checkbox">
                    <input type="checkbox" name="is_active" value="1"
                           <?= !isset($old['name']) || !empty($old['is_active']) ? 'checked' : '' ?>>
                    <span><?= t_raw('events.active_label') ?></span>
                </label>
                <p class="form-hint"><?= t('events.active_hint') ?></p>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= t('events.create_event_btn') ?></button>
                <a href="<?= url('/catalog') ?>" class="btn btn-ghost"><?= t('common.cancel') ?></a>
            </div>
        </form>
    </div>
</div>

<script>
(function() {
    var pdInp = document.getElementById('points_per_day');
    var ddInp = document.getElementById('duration_days');
    var out   = document.getElementById('computedTotal');
    function recalc() {
        var pd = parseFloat(pdInp.value) || 0;
        var dd = Math.max(1, parseInt(ddInp.value, 10) || 1);
        out.textContent = (pd * dd).toLocaleString(undefined, {maximumFractionDigits: 0});
    }
    pdInp.addEventListener('input', recalc);
    ddInp.addEventListener('input', recalc);
    recalc();
})();
</script>

<?php View::endSection(); ?>