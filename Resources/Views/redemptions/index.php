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
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('redemptions.crumb') ?></p>
        <h1 class="page-title"><?= t('redemptions.page_title') ?></h1>
        <p class="page-sub"><?= t('redemptions.page_sub') ?></p>
    </div>
</div>

<!-- Status filter tabs -->
<div style="display: flex; gap: 4px; margin-bottom: 20px; border-bottom: 1px solid var(--line);">
    <?php
        $tabs = [
            'all'       => t('redemptions.tab_all'),
            'pending'   => t('redemptions.tab_pending'),
            'approved'  => t('redemptions.tab_approved'),
            'cancelled' => t('redemptions.tab_cancelled'),
        ];
        foreach ($tabs as $key => $label):
            $isActive = ($currentStatus ?? 'all') === $key;
            $href = $key === 'all' ? url('/redemptions') : url('/redemptions?status=' . $key);
    ?>
        <a href="<?= $href ?>"
           style="padding: 10px 16px;
                  font-size: 13px;
                  font-weight: 500;
                  color: <?= $isActive ? 'var(--brand)' : 'var(--ink-soft)' ?>;
                  border-bottom: 2px solid <?= $isActive ? 'var(--brand)' : 'transparent' ?>;
                  text-decoration: none;
                  margin-bottom: -1px;">
            <?= $label ?>
        </a>
    <?php endforeach; ?>
</div>

<?php
    $statusLabel = $tabs[$currentStatus] ?? $tabs['all'];
?>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">
            <?= t('redemptions.count_label', ['status' => $statusLabel]) ?>
        </h2>
        <span class="muted-text"><?= t('redemptions.count_entries', ['n' => number_format(count($redemptions))]) ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('redemptions.th_code') ?></th>
                    <th><?= t('redemptions.th_customer') ?></th>
                    <th><?= t('redemptions.th_event') ?></th>
                    <th><?= t('redemptions.th_brand') ?></th>
                    <th class="num"><?= t('redemptions.th_points') ?></th>
                    <th><?= t('redemptions.th_for') ?></th>
                    <th><?= t('redemptions.th_status') ?></th>
                    <th><?= t('redemptions.th_created') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($redemptions)): ?>
                    <tr><td colspan="8" class="empty-cell"><?= t('redemptions.no_redemptions') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($redemptions as $r): ?>
                        <?php [$lbl, $cls] = $statusBadges[$r['status']] ?? ['—', 'badge-neutral']; ?>
                        <tr>
                            <td>
                                <a href="<?= url('/redemptions/' . $r['id']) ?>" class="link">
                                    <code class="code-pill"><?= e($r['redemption_code']) ?></code>
                                </a>
                            </td>
                            <td>
                                <a href="<?= url('/ledger/customers/' . $r['customer_id']) ?>" class="link">
                                    <?= e($r['customer_name']) ?>
                                </a>
                            </td>
                            <td><?= e($r['event_name']) ?></td>
                            <td>
                                <span class="brand-tag brand-<?= e($r['brand_code']) ?>"><?= e($r['brand_name']) ?></span>
                            </td>
                            <td class="num is-negative">−<?= number_format($r['points']) ?></td>
                            <td>
                                <?php if ($r['redeem_for'] === 'self'): ?>
                                    <span class="muted-text"><?= t('common.self') ?></span>
                                <?php else: ?>
                                    <span style="font-size: 13px;"><?= e($r['recipient_name']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="status-badge <?= $cls ?>"><?= $lbl ?></span></td>
                            <td class="muted-text" style="font-size: 13px;">
                                <?= format_date_loc($r['created_at']) ?>, <?= date('H:i', strtotime($r['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php View::endSection(); ?>
