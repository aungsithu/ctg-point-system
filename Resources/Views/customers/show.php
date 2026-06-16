<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('customers.eyebrow') ?></p>
        <h1 class="page-title"><?= e($customer['name']) ?></h1>
        <p class="page-sub">
            <span class="muted-text"><?= t('customers.created_label') ?></span>
            <?= format_date_loc($customer['created_at']) ?>, <?= date('H:i', strtotime($customer['created_at'])) ?>
            <?php if (!empty($customer['email'])): ?>
                &nbsp;·&nbsp; <span class="muted-text"><?= t('customers.email_label') ?></span> <?= e($customer['email']) ?>
            <?php endif; ?>
            <?php if (!empty($customer['phone'])): ?>
                &nbsp;·&nbsp; <span class="muted-text"><?= t('customers.phone_label') ?></span> <?= e($customer['phone']) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="page-actions">
        <?php if (can('redemptions.create') && $active_all > 0): ?>
            <a href="<?= url('/redeem?customer_id=' . $customer['id']) ?>" class="btn btn-primary"><?= t('customers.redeem_points') ?></a>
        <?php endif; ?>
        <a href="<?= url('/ledger/customers/' . $customer['id'] . '/edit') ?>" class="btn btn-ghost"><?= t('customers.edit_btn') ?></a>
        <a href="<?= url('/ledger/customers') ?>" class="btn btn-ghost"><?= t('customers.all_customers') ?></a>
    </div>
</div>

<!-- Hero panel: active vs total points -->
<div class="hero-grid">
    <div class="hero-card hero-active">
        <p class="hero-label"><?= t('customers.hero_active') ?></p>
        <p class="hero-value"><?= format_points($active_all) ?></p>
        <p class="hero-meta"><?= t('customers.hero_active_sub') ?></p>
    </div>
    <div class="hero-card hero-total">
        <p class="hero-label"><?= t('customers.hero_total') ?></p>
        <p class="hero-value"><?= format_points($total_all) ?></p>
        <p class="hero-meta">
            <?php if ($expired_all > 0): ?>
                <span class="muted-text"><?= t('customers.hero_total_expired', ['n' => format_points($expired_all)]) ?></span>
            <?php else: ?>
                <span class="muted-text"><?= t('customers.hero_total_brands') ?></span>
            <?php endif; ?>
        </p>
    </div>
    <?php if (!empty($next_expiry['expires_on'])): ?>
        <?php
            $exDate = strtotime($next_expiry['expires_on']);
            $daysLeft = max(0, (int)(($exDate - time()) / 86400));
            $isUrgent = $daysLeft <= 30;
        ?>
        <div class="hero-card hero-expiry <?= $isUrgent ? 'is-urgent' : '' ?>">
            <p class="hero-label"><?= t('customers.hero_next_expiry') ?></p>
            <p class="hero-value"><?= format_points($next_expiry['points_in_window']) ?></p>
            <p class="hero-meta">
                <?= t_raw('customers.hero_expires_on', ['date' => '<strong>' . format_date_loc($exDate) . '</strong>']) ?>
                <?= t('customers.hero_days_paren', ['n' => $daysLeft]) ?>
            </p>
        </div>
    <?php endif; ?>
</div>

<!-- Per-brand active vs expired -->
<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('customers.panel_brand_title') ?></h2>
        <span class="muted-text"><?= t('customers.panel_brand_sub') ?></span>
    </div>
    <div class="panel-body">
        <div class="brand-cards">
            <?php foreach ($brand_totals as $bt): ?>
                <?php $hasPoints = $bt['total_points'] > 0; ?>
                <div class="brand-card <?= $hasPoints ? '' : 'is-empty' ?>">
                    <p class="brand-card-label brand-tag brand-<?= e($bt['code']) ?>">
                        <?= e($bt['name']) ?>
                    </p>
                    <p class="brand-card-active">
                        <?= $hasPoints ? format_points($bt['active_points']) : '—' ?>
                    </p>
                    <?php if ($bt['expired_points'] > 0): ?>
                        <p class="brand-card-expired">
                            <?= t('customers.expired_label', ['n' => format_points($bt['expired_points'])]) ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Import history — points earned per batch -->
<?php if (!empty($import_history)): ?>
<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('customers.import_history_title') ?></h2>
        <span class="muted-text"><?= t('customers.import_history_sub', ['n' => count($import_history)]) ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th><?= t('customers.th_batch') ?></th>
                    <th><?= t('customers.th_period') ?></th>
                    <th class="num">Celtac</th>
                    <th class="num">Celtac Lab</th>
                    <th class="num">Troya</th>
                    <th class="num">WURX</th>
                    <th class="num">HEAT</th>
                    <th class="num"><?= t('customers.th_total') ?></th>
                    <th><?= t('customers.th_expiry_date') ?></th>
                    <th><?= t('customers.th_imported') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                $grandTotal = 0;
                $grandCeltac = $grandCeltacLab = $grandTroya = $grandWurx = $grandHeat = 0;

                // Only the single most recent batch (highest created_at) gets the + prefix
                $latestTimestamp = !empty($import_history) ? $import_history[0]['imported_at'] : null;

                foreach ($import_history as $i => $row):
                    $grandTotal     += (float)$row['pts_total'];
                    $grandCeltac    += (float)$row['pts_celtac'];
                    $grandCeltacLab += (float)$row['pts_celtac_lab'];
                    $grandTroya     += (float)$row['pts_troya'];
                    $grandWurx      += (float)$row['pts_wurx'];
                    $grandHeat      += (float)$row['pts_heat'];

                    // Only the single latest batch gets +
                    $isLatest = ($latestTimestamp && $row['imported_at'] === $latestTimestamp);

                    // Period label
                    if ($row['period_month']) {
                        $period = thai_month((int)$row['period_month']) . ' ' . $row['period_year'];
                    } else {
                        $period = $row['period_year'];
                    }

                    // Expiry — show range if different dates
                    $earliest = $row['earliest_expiry'];
                    $latest   = $row['latest_expiry'];
                    if (!$earliest) {
                        $expiryLabel = '<em class="muted-text">' . t('common.never') . '</em>';
                    } elseif ($earliest === $latest) {
                        $isExpired = strtotime($earliest) < time();
                        $expiryLabel = '<span style="color:' . ($isExpired ? 'var(--danger)' : 'inherit') . '">'
                            . format_date_loc($earliest)
                            . ($isExpired ? ' <span class="status-badge badge-expired" style="font-size:10px;">' . t('common.expired') . '</span>' : '')
                            . '</span>';
                    } else {
                        $expiryLabel = format_date_loc($earliest) . ' – ' . format_date_loc($latest);
                    }
                ?>
                <tr>
                    <td class="muted-text" style="font-size:12px;"><?= $i + 1 ?></td>
                    <td>
                        <a href="<?= url('/intake/' . $row['batch_id']) ?>" class="link" style="font-weight:500;">
                            <?= e($row['batch_label']) ?>
                        </a>
                    </td>
                    <td><span class="muted-text" style="font-size:13px;"><?= e($period) ?></span></td>
                    <td class="num"><?= $row['pts_celtac'] > 0 ? '<strong' . ($isLatest ? ' style="color:var(--success)"' : '') . '>' . ($isLatest ? '+' : '') . number_format($row['pts_celtac']) . '</strong>' : '<span class="muted-text">—</span>' ?></td>
                    <td class="num"><?= $row['pts_celtac_lab'] > 0 ? '<strong' . ($isLatest ? ' style="color:var(--success)"' : '') . '>' . ($isLatest ? '+' : '') . number_format($row['pts_celtac_lab']) . '</strong>' : '<span class="muted-text">—</span>' ?></td>
                    <td class="num"><?= $row['pts_troya'] > 0 ? '<strong' . ($isLatest ? ' style="color:var(--success)"' : '') . '>' . ($isLatest ? '+' : '') . number_format($row['pts_troya']) . '</strong>' : '<span class="muted-text">—</span>' ?></td>
                    <td class="num"><?= $row['pts_wurx'] > 0 ? '<strong' . ($isLatest ? ' style="color:var(--success)"' : '') . '>' . ($isLatest ? '+' : '') . number_format($row['pts_wurx']) . '</strong>' : '<span class="muted-text">—</span>' ?></td>
                    <td class="num"><?= $row['pts_heat'] > 0 ? '<strong' . ($isLatest ? ' style="color:var(--success)"' : '') . '>' . ($isLatest ? '+' : '') . number_format($row['pts_heat']) . '</strong>' : '<span class="muted-text">—</span>' ?></td>
                    <td class="num" style="font-size:16px;font-weight:500;<?= $isLatest ? 'color:var(--success)' : 'color:var(--brand)' ?>;">
                        <?= number_format($row['pts_total']) ?>
                    </td>
                    <td style="font-size:13px;"><?= $expiryLabel ?></td>
                    <td class="muted-text" style="font-size:12px;">
                        <?= format_date_loc($row['imported_at']) ?>
                        <?php if (!empty($row['imported_by'])): ?>
                            <div style="font-size:11px;opacity:0.7;"><?= e($row['imported_by']) ?></div>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr style="background:var(--surface-2);font-weight:600;border-top:2px solid var(--line);">
                    <td colspan="3" style="padding:10px 14px;font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:var(--ink-mute);"><?= t('common.total') ?></td>
                    <td class="num"><?= $grandCeltac > 0 ? number_format($grandCeltac) : '—' ?></td>
                    <td class="num"><?= $grandCeltacLab > 0 ? number_format($grandCeltacLab) : '—' ?></td>
                    <td class="num"><?= $grandTroya > 0 ? number_format($grandTroya) : '—' ?></td>
                    <td class="num"><?= $grandWurx > 0 ? number_format($grandWurx) : '—' ?></td>
                    <td class="num"><?= $grandHeat > 0 ? number_format($grandHeat) : '—' ?></td>
                    <td class="num" style="font-size:18px;color:var(--brand);">
                        <?= number_format($grandTotal) ?>
                    </td>
                    <td colspan="2"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Redemptions -->
<?php if (!empty($redemptions)): ?>
<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('customers.redemptions_title') ?></h2>
        <span class="muted-text"><?= t('customers.redemptions_sub', ['n' => number_format(count($redemptions))]) ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('customers.th_code') ?></th>
                    <th><?= t('customers.th_event') ?></th>
                    <th><?= t('customers.th_brand') ?></th>
                    <th class="num"><?= t('customers.th_points') ?></th>
                    <th><?= t('customers.th_for') ?></th>
                    <th><?= t('customers.th_status') ?></th>
                    <th><?= t('customers.th_date') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $rStatusBadges = [
                        'pending'   => [t('redemptions.rs_pending'),   'badge-warn'],
                        'approved'  => [t('redemptions.rs_approved'),  'badge-active'],
                        'fulfilled' => [t('redemptions.rs_fulfilled'), 'badge-active'],
                        'cancelled' => [t('redemptions.rs_cancelled'), 'badge-expired'],
                    ];
                ?>
                <?php foreach ($redemptions as $r): ?>
                    <?php [$rlbl, $rcls] = $rStatusBadges[$r['status']] ?? ['—', 'badge-neutral']; ?>
                    <tr>
                        <td>
                            <a href="<?= url('/redemptions/' . $r['id']) ?>" class="link">
                                <code class="code-pill"><?= e($r['redemption_code']) ?></code>
                            </a>
                        </td>
                        <td><?= e($r['event_name']) ?></td>
                        <td><span class="brand-tag brand-<?= e($r['brand_code']) ?>"><?= e($r['brand_name']) ?></span></td>
                        <td class="num is-negative">−<?= number_format($r['points']) ?></td>
                        <td>
                            <?php if ($r['redeem_for'] === 'self'): ?>
                                <span class="muted-text"><?= t('common.self') ?></span>
                            <?php else: ?>
                                <span style="font-size: 13px;"><?= e($r['recipient_name']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="status-badge <?= $rcls ?>"><?= $rlbl ?></span></td>
                        <td class="muted-text" style="font-size: 13px;">
                            <?= format_date_loc($r['created_at']) ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Transaction history -->
<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('customers.tx_history_title') ?></h2>
        <span class="muted-text"><?= t('customers.tx_history_sub', ['n' => number_format(count($transactions))]) ?></span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('customers.th_earned') ?></th>
                    <th><?= t('customers.th_brand') ?></th>
                    <th><?= t('customers.th_type') ?></th>
                    <th><?= t('customers.th_source') ?></th>
                    <th class="num"><?= t('customers.th_points') ?></th>
                    <th><?= t('customers.th_expires') ?></th>
                    <th><?= t('customers.th_status') ?></th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr><td colspan="8" class="empty-cell"><?= t('customers.no_transactions') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <?php $isExpired = ($tx['expiry_status'] === 'expired'); ?>
                        <tr class="<?= $isExpired ? 'row-faded' : '' ?>">
                            <td>
                                <strong><?= $tx['earned_at'] ? format_date_loc($tx['earned_at']) : '—' ?></strong>
                                <div class="muted-text" style="font-size: 11px;">
                                    <?= $tx['earned_at'] ? date('H:i', strtotime($tx['earned_at'])) : '' ?>
                                </div>
                            </td>
                            <td>
                                <span class="brand-tag brand-<?= e($tx['brand_code']) ?>">
                                    <?= e($tx['brand_name']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="type-badge type-<?= e($tx['transaction_type']) ?>">
                                    <?= e(str_replace('_', ' ', $tx['transaction_type'])) ?>
                                </span>
                            </td>
                            <td class="muted-text" style="font-size: 12px;">
                                <?php if ($tx['batch_id']): ?>
                                    <a href="<?= url('/intake/' . $tx['batch_id']) ?>" class="link">
                                        <?= e($tx['batch_label'] ?: t('customers.batch_n', ['n' => $tx['batch_id']])) ?>
                                    </a>
                                <?php elseif (!empty($tx['description'])): ?>
                                    <?= e($tx['description']) ?>
                                <?php else: ?>
                                    <em>—</em>
                                <?php endif; ?>
                            </td>
                            <td class="num <?= $tx['points'] < 0 ? 'is-negative' : '' ?>">
                                <?= format_points($tx['points']) ?>
                            </td>
                            <td class="muted-text" style="font-size: 12px;">
                                <?= $tx['expires_at'] ? format_date_loc($tx['expires_at']) : '<em>' . t('common.never') . '</em>' ?>
                            </td>
                            <td>
                                <?php
                                    $labels = [
                                        'expired'       => [t('customers.tx_status_expired'),   'badge-expired'],
                                        'expiring_soon' => [t('customers.tx_status_expiring'),  'badge-warn'],
                                        'no_expiry'     => [t('customers.tx_status_no_expiry'), 'badge-neutral'],
                                        'active'        => [t('customers.tx_status_active'),    'badge-active'],
                                        'redeem'        => [t('customers.tx_status_redeem'),    'badge-neutral'],
                                    ];
                                    [$label, $cls] = $labels[$tx['expiry_status']] ?? ['—', 'badge-neutral'];
                                ?>
                                <span class="status-badge <?= $cls ?>"><?= $label ?></span>
                            </td>
                            <td class="num">
                                <?php if (can('transactions.delete')): ?>
                                    <form method="POST" action="<?= url('/ledger/transactions/' . $tx['id'] . '/remove') ?>"
                                          style="display:inline" onsubmit="return confirm('<?= e(t('customers.delete_tx_confirm')) ?>')">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-ghost btn-xs btn-danger-text">×</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Manual transaction form -->
<?php if (can('transactions.create')): ?>
<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('customers.add_manual_title') ?></h2>
    </div>
    <div class="panel-body">
        <form method="POST" action="<?= url('/ledger/transactions') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="customer_id" value="<?= e($customer['id']) ?>">

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label"><?= t('common.brand') ?></label>
                    <select name="brand_id" class="form-input" required>
                        <?php foreach ($brand_totals as $bt): ?>
                            <option value="<?= e($bt['id']) ?>"><?= e($bt['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('customers.tx_type_label') ?></label>
                    <select name="transaction_type" class="form-input" required>
                        <option value="manual_add"><?= t('customers.tx_type_add') ?></option>
                        <option value="manual_deduct"><?= t('customers.tx_type_deduct') ?></option>
                        <option value="adjustment"><?= t('customers.tx_type_adjust') ?></option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('customers.points_label') ?></label>
                    <input type="number" name="points" class="form-input" placeholder="<?= t('customers.points_eg') ?>" min="1" required>
                </div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label"><?= t('common.year') ?></label>
                    <select name="period_year" class="form-input" required>
                        <?php
                            $currentYear = (int)date('Y');
                            for ($y = $currentYear + 1; $y >= $currentYear - 3; $y--):
                        ?>
                            <option value="<?= $y ?>" <?= $y === $currentYear ? 'selected' : '' ?>><?= $y ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('common.month') ?></label>
                    <select name="period_month" class="form-input">
                        <option value=""><?= t('customers.full_year') ?></option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $m === (int)date('n') ? 'selected' : '' ?>>
                                <?= sprintf('%02d', $m) ?> — <?= e(thai_month($m)) ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label"><?= t('customers.desc_label') ?></label>
                    <input type="text" name="description" class="form-input" placeholder="<?= t('customers.desc_ph') ?>" maxlength="255">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= t('customers.add_tx_button') ?></button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<style>
.hero-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
}
.hero-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 22px 24px;
    position: relative;
    overflow: hidden;
}
.hero-card.hero-active {
    background: linear-gradient(135deg, #fdfaf3 0%, #f9f4e8 100%);
    border-color: #ead9b3;
}
.hero-card.hero-expiry.is-urgent {
    background: linear-gradient(135deg, #fef0ed 0%, #fde0db 100%);
    border-color: #f0b8ad;
}
.hero-label {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    color: var(--ink-mute);
    margin: 0 0 8px;
}
.hero-value {
    font-size: 38px;
    font-weight: 500;
    color: var(--brand);
    margin: 0;
    line-height: 1;
    letter-spacing: -0.02em;
}
.hero-active .hero-value { color: #8a6a1c; }
.hero-expiry.is-urgent .hero-value { color: var(--brand-dk); }
.hero-meta { margin: 10px 0 0; font-size: 13px; color: var(--ink-soft); }

.brand-cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
}
.brand-card {
    background: #faf8f3;
    border: 1px solid var(--line-soft);
    border-radius: 10px;
    padding: 16px;
}
.brand-card.is-empty { opacity: 0.5; }
.brand-card-label { display: inline-block; margin: 0 0 10px; }
.brand-card-active {
    font-size: 24px;
    font-weight: 500;
    color: var(--ink);
    margin: 0;
    line-height: 1;
}
.brand-card-expired {
    font-size: 11px;
    color: var(--danger);
    margin: 6px 0 0;
}

.status-badge {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.03em;
}
.badge-active   { background: var(--success-bg); color: var(--success); }
.badge-expired  { background: #f3e8e6; color: #8a3829; }
.badge-warn     { background: var(--warn-bg); color: var(--warn); }
.badge-neutral  { background: var(--line-soft); color: var(--ink-mute); }

.row-faded td { opacity: 0.55; }
.row-warning { background: #fdf7e8; }
.row-warning:hover { background: #fbf0d6; }
</style>

<?php View::endSection(); ?>