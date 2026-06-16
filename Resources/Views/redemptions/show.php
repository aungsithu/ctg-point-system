<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');

$statusBadges = [
    'pending'   => [t('redemptions.rs_pending'),   'badge-warn'],
    'approved'  => [t('redemptions.rs_approved'),  'badge-active'],
    'fulfilled' => [t('redemptions.rs_fulfilled'), 'badge-active'],
    'cancelled' => [t('redemptions.rs_cancelled'), 'badge-expired'],
];
[$statusLabel, $statusCls] = $statusBadges[$r['status']] ?? ['—', 'badge-neutral'];
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('redemptions.show_eyebrow') ?> <span class="status-badge <?= $statusCls ?>"><?= $statusLabel ?></span></p>
        <h1 class="page-title"><code class="code-pill" style="font-size: 24px; padding: 6px 14px;"><?= e($r['redemption_code']) ?></code></h1>
        <p class="page-sub">
            <?= t('redemptions.show_created', ['date' => format_date_loc($r['created_at']) . ', ' . date('H:i', strtotime($r['created_at']))]) ?>
            <?php if (!empty($r['created_by_name'])): ?>
                <?= t('redemptions.show_created_by', ['who' => e($r['created_by_name'])]) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/redemptions') ?>" class="btn btn-ghost"><?= t('redemptions.all_redemptions') ?></a>
    </div>
</div>

<div class="profile-grid">
    <!-- Left: details -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('redemptions.details_panel') ?></h2>
        </div>
        <div class="panel-body">
            <dl class="kv">
                <dt><?= t('redemptions.customer_field') ?></dt>
                <dd>
                    <a href="<?= url('/ledger/customers/' . $r['customer_id']) ?>" class="link">
                        <?= e($r['customer_name']) ?>
                    </a>
                </dd>

                <dt><?= t('redemptions.event_field') ?></dt>
                <dd>
                    <a href="<?= url('/catalog/' . $r['event_id']) ?>" class="link">
                        <?= e($r['event_name']) ?>
                    </a>
                    <?php if (!empty($r['event_starts_at'])): ?>
                        <div class="muted-text" style="font-size: 12px; margin-top: 2px;">
                            <?= format_date_loc($r['event_starts_at']) ?>
                            <?php if (!empty($r['event_location'])): ?>
                                · <?= e($r['event_location']) ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </dd>

                <dt><?= t('redemptions.quantity_field') ?></dt>
                <dd><?= number_format($r['quantity']) ?></dd>

                <dt><?= t('redemptions.points_used') ?></dt>
                <dd>
                    <span class="brand-tag brand-<?= e($r['brand_code']) ?>"><?= e($r['brand_name']) ?></span>
                    <strong style="color: var(--danger); margin-left: 8px;">−<?= number_format($r['points']) ?></strong>
                </dd>

                <dt><?= t('redemptions.redeemed_for') ?></dt>
                <dd>
                    <?php if ($r['redeem_for'] === 'self'): ?>
                        <em><?= t('redemptions.self_holder') ?></em>
                    <?php else: ?>
                        <?= t('redemptions.another_person') ?>
                    <?php endif; ?>
                </dd>
            </dl>

            <?php if ($r['redeem_for'] === 'other'): ?>
                <div style="margin-top: 18px; padding: 14px; background: var(--surface-2); border-radius: 6px;">
                    <p style="margin: 0 0 8px; font-weight: 600; color: var(--ink-mute); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase;"><?= t('redemptions.recipient_label') ?></p>
                    <dl class="kv" style="margin: 0;">
                        <dt><?= t('common.name') ?></dt><dd><?= e($r['recipient_name']) ?></dd>
                        <?php if (!empty($r['recipient_phone'])): ?>
                            <dt><?= t('common.phone') ?></dt><dd><?= e($r['recipient_phone']) ?></dd>
                        <?php endif; ?>
                        <?php if (!empty($r['recipient_email'])): ?>
                            <dt><?= t('common.email') ?></dt><dd><?= e($r['recipient_email']) ?></dd>
                        <?php endif; ?>
                        <?php if (!empty($r['recipient_license'])): ?>
                            <dt><?= t('redemptions.license_field') ?></dt><dd><?= e($r['recipient_license']) ?></dd>
                        <?php endif; ?>
                    </dl>
                </div>
            <?php endif; ?>

            <?php if (!empty($r['notes'])): ?>
                <div style="margin-top: 18px; padding: 14px; background: var(--surface-2); border-radius: 6px;">
                    <p style="margin: 0 0 6px; font-weight: 600; color: var(--ink-mute); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase;"><?= t('common.notes') ?></p>
                    <p style="margin: 0; white-space: pre-wrap; font-size: 14px;"><?= e($r['notes']) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($r['status'] === 'cancelled' && !empty($r['cancelled_reason'])): ?>
                <div style="margin-top: 18px; padding: 14px; background: var(--danger-bg); border-radius: 6px;">
                    <p style="margin: 0 0 6px; font-weight: 600; color: var(--danger); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase;"><?= t('redemptions.cancel_reason') ?></p>
                    <p style="margin: 0; font-size: 14px;"><?= e($r['cancelled_reason']) ?></p>
                </div>
            <?php endif; ?>

            <?php if (!empty($consumption)): ?>
                <div style="margin-top: 18px;">
                    <p style="margin: 0 0 8px; font-weight: 600; color: var(--ink-mute); font-size: 11px; letter-spacing: 0.1em; text-transform: uppercase;"><?= t('redemptions.used_from_lots') ?></p>
                    <table class="data-table" style="font-size: 13px;">
                        <thead>
                            <tr>
                                <th><?= t('redemptions.th_earned') ?></th>
                                <th><?= t('common.expires') ?></th>
                                <th class="num"><?= t('redemptions.th_consumed') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($consumption as $c): ?>
                                <tr>
                                    <td><?= $c['earned_at'] ? format_date_loc($c['earned_at']) : '—' ?></td>
                                    <td class="muted-text"><?= $c['expires_at'] ? format_date_loc($c['expires_at']) : t('common.never') ?></td>
                                    <td class="num is-negative">−<?= number_format($c['points_consumed']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right: timeline + actions -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('redemptions.timeline_title') ?></h2>
        </div>
        <div class="panel-body">
            <ul style="list-style: none; padding: 0; margin: 0; font-size: 13px;">
                <li style="padding: 8px 0; border-bottom: 1px solid var(--line-soft);">
                    <strong><?= t('redemptions.timeline_created') ?></strong>
                    <div class="muted-text"><?= format_date_loc($r['created_at']) ?>, <?= date('H:i', strtotime($r['created_at'])) ?>
                    <?php if (!empty($r['created_by_name'])): ?><?= t('redemptions.show_created_by', ['who' => e($r['created_by_name'])]) ?><?php endif; ?></div>
                </li>
                <?php if ($r['approved_at']): ?>
                <li style="padding: 8px 0; border-bottom: 1px solid var(--line-soft);">
                    <strong style="color: var(--success);"><?= t('redemptions.timeline_approved') ?></strong>
                    <div class="muted-text"><?= format_date_loc($r['approved_at']) ?>, <?= date('H:i', strtotime($r['approved_at'])) ?>
                    <?php if (!empty($r['approved_by_name'])): ?><?= t('redemptions.show_created_by', ['who' => e($r['approved_by_name'])]) ?><?php endif; ?></div>
                </li>
                <?php endif; ?>
                <?php if ($r['fulfilled_at']): ?>
                <li style="padding: 8px 0; border-bottom: 1px solid var(--line-soft);">
                    <strong style="color: var(--success);"><?= t('redemptions.timeline_fulfilled') ?></strong>
                    <div class="muted-text"><?= format_date_loc($r['fulfilled_at']) ?>, <?= date('H:i', strtotime($r['fulfilled_at'])) ?>
                    <?php if (!empty($r['fulfilled_by_name'])): ?><?= t('redemptions.show_created_by', ['who' => e($r['fulfilled_by_name'])]) ?><?php endif; ?></div>
                </li>
                <?php endif; ?>
                <?php if ($r['cancelled_at']): ?>
                <li style="padding: 8px 0;">
                    <strong style="color: var(--danger);"><?= t('redemptions.timeline_cancelled') ?></strong>
                    <div class="muted-text"><?= format_date_loc($r['cancelled_at']) ?>, <?= date('H:i', strtotime($r['cancelled_at'])) ?>
                    <?php if (!empty($r['cancelled_by_name'])): ?><?= t('redemptions.show_created_by', ['who' => e($r['cancelled_by_name'])]) ?><?php endif; ?></div>
                </li>
                <?php endif; ?>
            </ul>

            <?php if (can('redemptions.manage') && $r['status'] !== 'cancelled'): ?>
                <div class="form-divider"><span><?= t('redemptions.actions_label') ?></span></div>
                <div style="display: flex; flex-direction: column; gap: 8px;">
                    <?php if ($r['status'] === 'pending'): ?>
                        <form method="POST" action="<?= url('/redemptions/' . $r['id'] . '/approve') ?>">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary" style="width: 100%;"><?= t('redemptions.approve_btn') ?></button>
                        </form>
                    <?php endif; ?>
                    <form method="POST" action="<?= url('/redemptions/' . $r['id'] . '/cancel') ?>"
                          onsubmit="return confirmCancel(this);">
                        <?= csrf_field() ?>
                        <input type="hidden" name="cancelled_reason" value="">
                        <button type="submit" class="btn btn-ghost btn-danger-text" style="width: 100%;"><?= t('redemptions.cancel_refund_btn') ?></button>
                    </form>
                </div>
                <p class="form-hint" style="text-align: center; margin-top: 10px;"><?= t('redemptions.cancel_hint') ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const CANCEL_PROMPT  = <?= json_encode(t('redemptions.cancel_prompt')) ?>;
const REFUND_CONFIRM = <?= json_encode(t('redemptions.refund_confirm')) ?>;
const REFUND_POINTS  = <?= json_encode((float)$r['points']) ?>;

function confirmCancel(form) {
    const reason = prompt(CANCEL_PROMPT);
    if (reason === null) return false;
    form.querySelector('[name="cancelled_reason"]').value = reason;
    return confirm(REFUND_CONFIRM.replace(':n', REFUND_POINTS.toLocaleString()));
}
</script>

<?php View::endSection(); ?>