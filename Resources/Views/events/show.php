<?php
use App\Core\View;
use App\Models\HeatEvent;
View::extend('layouts.app');
View::section('content');

$status = HeatEvent::computeStatus($event);
$statusBadges = [
    'inactive' => [t('events.st_inactive'), 'badge-neutral'],
    'upcoming' => [t('events.st_upcoming'), 'badge-active'],
    'ongoing'  => [t('events.st_ongoing'),  'badge-warn'],
    'past'     => [t('events.st_past'),     'badge-neutral'],
    'open'     => [t('events.st_open'),     'badge-active'],
];
[$statusLabel, $statusCls] = $statusBadges[$status] ?? ['—', 'badge-neutral'];
$slotsLeft = ($event['total_slots'] !== null) ? (int)$event['total_slots'] - (int)$event['slots_used'] : null;
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('events.show_event_label') ?> <span class="status-badge <?= $statusCls ?>"><?= $statusLabel ?></span></p>
        <h1 class="page-title"><?= e($event['name']) ?></h1>
        <?php if (!empty($event['location'])): ?>
            <p class="page-sub"><?= e($event['location']) ?></p>
        <?php endif; ?>
    </div>
    <div class="page-actions">
        <?php if (can('events.edit')): ?>
            <a href="<?= url('/catalog/' . $event['id'] . '/edit') ?>" class="btn btn-ghost"><?= t('common.edit') ?></a>
        <?php endif; ?>
        <a href="<?= url('/catalog') ?>" class="btn btn-ghost"><?= t('events.all_events_back') ?></a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-label"><?= t('events.point_cost') ?></p>
        <p class="stat-value"><?= number_format($event['point_cost']) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label"><?= t('events.slots_used') ?></p>
        <p class="stat-value">
            <?php if ($event['total_slots'] !== null): ?>
                <?= number_format($event['slots_used']) ?> / <?= number_format($event['total_slots']) ?>
            <?php else: ?>
                <?= number_format($event['slots_used']) ?>
                <span style="font-size: 14px; color: var(--ink-mute);">/ <?= t('common.unlimited') ?></span>
            <?php endif; ?>
        </p>
        <?php if ($slotsLeft !== null && $slotsLeft <= 0): ?>
            <p class="muted-text" style="margin: 6px 0 0; color: var(--danger); font-size: 13px;"><?= t('events.all_slots_filled') ?></p>
        <?php elseif ($slotsLeft !== null && $slotsLeft <= 5): ?>
            <p class="muted-text" style="margin: 6px 0 0; color: var(--warn); font-size: 13px;"><?= t('events.n_slots_left', ['n' => $slotsLeft]) ?></p>
        <?php endif; ?>
    </div>
    <?php if ($event['event_starts_at']): ?>
        <div class="stat-card">
            <p class="stat-label"><?= t('events.event_date') ?></p>
            <p class="stat-value" style="font-size: 18px;"><?= format_date_loc($event['event_starts_at']) ?></p>
            <p class="muted-text" style="margin: 6px 0 0; font-size: 13px;">
                <?= date('H:i', strtotime($event['event_starts_at'])) ?>
                <?php if ($event['event_ends_at']): ?>
                    – <?= date('H:i', strtotime($event['event_ends_at'])) ?>
                <?php endif; ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<div class="profile-grid">
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('events.description_label') ?></h2>
        </div>
        <div class="panel-body">
            <?php if (!empty($event['description'])): ?>
                <p style="margin: 0; white-space: pre-wrap;"><?= e($event['description']) ?></p>
            <?php else: ?>
                <p class="muted-text" style="margin: 0; font-style: italic;"><?= t('events.no_description') ?></p>
            <?php endif; ?>

            <?php if (!empty($event['image_url'])): ?>
                <div style="margin-top: 16px;">
                    <img src="<?= e($event['image_url']) ?>" alt="<?= e($event['name']) ?>"
                         style="max-width: 100%; border-radius: 8px; border: 1px solid var(--line);">
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('events.details') ?></h2>
        </div>
        <div class="panel-body">
            <dl class="kv">
                <dt><?= t('events.slug') ?></dt><dd><code class="code-pill"><?= e($event['slug']) ?></code></dd>

                <?php if ($event['redemption_opens_at']): ?>
                    <dt><?= t('events.redemption_opens') ?></dt>
                    <dd><?= format_date_loc($event['redemption_opens_at']) ?>, <?= date('H:i', strtotime($event['redemption_opens_at'])) ?></dd>
                <?php endif; ?>

                <?php if ($event['redemption_closes_at']): ?>
                    <dt><?= t('events.redemption_closes') ?></dt>
                    <dd><?= format_date_loc($event['redemption_closes_at']) ?>, <?= date('H:i', strtotime($event['redemption_closes_at'])) ?></dd>
                <?php endif; ?>

                <dt><?= t('common.created') ?></dt>
                <dd><?= format_date_loc($event['created_at']) ?>, <?= date('H:i', strtotime($event['created_at'])) ?></dd>

                <dt><?= t('common.last_updated') ?></dt>
                <dd><?= format_date_loc($event['updated_at']) ?>, <?= date('H:i', strtotime($event['updated_at'])) ?></dd>
            </dl>

            <?php if (!empty($event['notes'])): ?>
                <div style="margin-top: 18px; padding: 12px; background: var(--surface-2); border-radius: 6px; font-size: 13px;">
                    <p style="margin: 0 0 6px; font-weight: 600; color: var(--ink-mute); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase;"><?= t('events.internal_notes') ?></p>
                    <p style="margin: 0; white-space: pre-wrap;"><?= e($event['notes']) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="panel" style="margin-top: 24px; background: var(--info-bg); border-color: var(--info);">
    <div class="panel-body">
        <p style="margin: 0; color: var(--info); font-size: 14px;">
            <?= t_raw('events.phase_b_msg') ?>
        </p>
    </div>
</div>

<?php View::endSection(); ?>
