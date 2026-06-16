<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');

$brandNames = [
    'celtac'     => 'Celtac',
    'celtac_lab' => 'Celtac Lab',
    'troya'      => 'Troya',
    'wurx'       => 'WURX',
    'heat'       => 'HEAT',
];

$buckets = $parsed['bucket_counts'] ?? ['new' => 0, 'updated' => 0, 'unchanged' => 0, 'decreased' => 0];

$hasWarnings = !empty($parsed['duplicate_in_csv'])
    || !empty($parsed['large_values'])
    || !empty($parsed['missing_brands'])
    || !empty($existing)
    || $buckets['decreased'] > 0;

// Collect rows by bucket for the section tables
$updatedRows = [];
$newRows = [];
$unchangedRows = [];
foreach ($parsed['rows'] as $r) {
    $b = $r['bucket'] ?? 'updated';
    if ($b === 'updated') $updatedRows[] = $r;
    elseif ($b === 'new') $newRows[] = $r;
    elseif ($b === 'unchanged') $unchangedRows[] = $r;
}
$decreasedRowsList = $parsed['decreased_rows'] ?? [];
$redemptionRowsList = $parsed['redemption_rows'] ?? [];
?>

<style>
.bucket-tile { padding: 18px 20px; border-radius: 10px; border: 1px solid var(--line); }
.bucket-tile .label { font-size: 11px; font-weight: 600; letter-spacing: 0.1em; text-transform: uppercase; color: var(--ink-mute); margin: 0 0 6px; }
.bucket-tile .value { font-family: var(--font-display); font-size: 28px; font-weight: 500; line-height: 1; margin: 0; font-variant-numeric: tabular-nums; }
.bucket-tile.is-new { background: #f3f8eb; border-color: #c0dd97; }
.bucket-tile.is-new .value { color: #27500A; }
.bucket-tile.is-updated { background: #fdf6e6; border-color: #ead9b3; }
.bucket-tile.is-updated .value { color: #6b4d10; }
.bucket-tile.is-unchanged { background: var(--surface-2); }
.bucket-tile.is-unchanged .value { color: var(--ink-mute); }
.bucket-tile.is-decreased { background: #fcebeb; border-color: #f7c1c1; }
.bucket-tile.is-decreased .value { color: #791f1f; }

.bucket-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 22px; }

.delta-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.delta-table th { text-align: left; padding: 10px 14px; background: var(--surface-2); font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: var(--ink-mute); border-bottom: 1px solid var(--line); }
.delta-table td { padding: 10px 14px; border-bottom: 1px solid var(--line-soft); vertical-align: middle; }
.delta-table .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
.delta-table .neg { color: #a32d2d; font-weight: 500; }
.delta-table .pos { color: #27500A; font-weight: 500; }
.delta-table .was-cell { color: var(--ink-mute); }
.delta-table tbody tr:hover { background: var(--surface-2); }

.collapse-toggle { background: none; border: none; padding: 0; cursor: pointer; color: var(--brand-dk); font-size: 13px; font-weight: 500; }
.collapse-toggle:hover { text-decoration: underline; }

details.bucket-details > summary { cursor: pointer; padding: 14px 24px; background: var(--surface-2); border-bottom: 1px solid var(--line-soft); list-style: none; display: flex; justify-content: space-between; align-items: center; }
details.bucket-details > summary::-webkit-details-marker { display: none; }
details.bucket-details > summary::after { content: "<?= e(t('imports.click_expand')) ?>"; font-size: 12px; color: var(--ink-mute); }
details.bucket-details[open] > summary::after { content: "<?= e(t('imports.click_collapse')) ?>"; }

.dec-action-group { display: flex; gap: 4px; flex-wrap: wrap; }
.dec-action-group input[type="radio"] { position: absolute; opacity: 0; pointer-events: none; }
.dec-action-group label {
    padding: 5px 10px; font-size: 11px; font-weight: 600;
    border: 1px solid var(--line); border-radius: 5px;
    cursor: pointer; background: var(--surface);
    user-select: none;
}
.dec-action-group label:hover { background: var(--surface-2); }
.dec-action-group input[type="radio"]:checked + label.skip-label {
    background: var(--ink); color: #fff; border-color: var(--ink);
}
.dec-action-group input[type="radio"]:checked + label.apply-label {
    background: #791f1f; color: #fff; border-color: #791f1f;
}
.dec-action-group input[type="radio"]:checked + label.append-label {
    background: #27500A; color: #fff; border-color: #27500A;
}

.brand-cell { display: flex; flex-direction: column; gap: 3px; padding: 4px 8px; border-radius: 4px; background: var(--surface-2); margin: 1px; font-size: 11px; }
.brand-cell-name { color: var(--ink-mute); font-weight: 600; letter-spacing: 0.04em; }
.brand-cell-vals { font-variant-numeric: tabular-nums; }
</style>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('imports.review_eyebrow') ?></p>
        <h1 class="page-title"><?= t('imports.review_title') ?></h1>
        <p class="page-sub"><?= t('imports.review_sub') ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/intake/new') ?>" class="btn btn-ghost"><?= t('common.back') ?></a>
    </div>
</div>

<form method="POST" action="<?= url('/intake/confirm') ?>" id="importForm">
    <?= csrf_field() ?>
    <input type="hidden" name="file_hash"    value="<?= e($file_hash) ?>">
    <input type="hidden" name="filename"     value="<?= e($filename) ?>">
    <input type="hidden" name="batch_label"  value="<?= e($batch_label) ?>">
    <input type="hidden" name="period_type"  value="<?= e($period_type) ?>">
    <input type="hidden" name="period_year"  value="<?= e($period_year) ?>">
    <?php if ($period_month !== null): ?>
        <input type="hidden" name="period_month" value="<?= e($period_month) ?>">
    <?php endif; ?>
    <input type="hidden" name="notes" value="<?= e($notes ?? '') ?>">

    <!-- TOP SUMMARY -->
    <div class="stat-grid">
        <div class="stat-card">
            <p class="stat-label"><?= t('imports.sum_period') ?></p>
            <p class="stat-value" style="font-size: 22px;"><?= e($period_label) ?></p>
        </div>
        <div class="stat-card">
            <p class="stat-label"><?= t('imports.sum_total_rows') ?></p>
            <p class="stat-value"><?= number_format($parsed['row_count']) ?></p>
        </div>
        <div class="stat-card">
            <p class="stat-label"><?= t('imports.sum_to_add') ?></p>
            <p class="stat-value" style="color: var(--brand-dk);"><?= number_format($parsed['total_delta'] ?? 0) ?></p>
            <p class="muted-text" style="font-size: 11px; margin: 4px 0 0;"><?= t('imports.sum_csv_total', ['n' => number_format($parsed['total_points'])]) ?></p>
        </div>
        <div class="stat-card">
            <p class="stat-label"><?= t('imports.sum_new') ?></p>
            <p class="stat-value"><?= number_format($parsed['new_customer_count']) ?></p>
        </div>
    </div>

    <!-- BUCKET TILES -->
    <div class="bucket-grid">
        <div class="bucket-tile is-new">
            <p class="label"><?= t('imports.tile_new') ?></p>
            <p class="value"><?= number_format($buckets['new']) ?></p>
        </div>
        <div class="bucket-tile is-updated">
            <p class="label"><?= t('imports.tile_updated') ?></p>
            <p class="value"><?= number_format($buckets['updated']) ?></p>
        </div>
        <div class="bucket-tile is-unchanged">
            <p class="label"><?= t('imports.tile_unchanged') ?></p>
            <p class="value"><?= number_format($buckets['unchanged']) ?></p>
        </div>
        <div class="bucket-tile is-decreased">
            <p class="label"><?= t('imports.tile_decreased') ?></p>
            <p class="value"><?= number_format($buckets['decreased']) ?></p>
        </div>
    </div>

    <!-- WARNINGS -->
    <?php if ($hasWarnings): ?>
        <?php if ($existing): ?>
            <div class="flash warn">
                <span>
                    <strong><?= t('imports.period_already') ?></strong>
                    <?= t_raw('imports.period_already_msg', [
                        'label'  => e($existing['batch_label']),
                        'period' => e($period_label),
                        'date'   => format_date_loc($existing['created_at']) . ', ' . date('H:i', strtotime($existing['created_at'])),
                        'rows'   => number_format($existing['total_rows']),
                        'points' => number_format($existing['total_points_added']),
                    ]) ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if (!empty($parsed['missing_brands'])): ?>
            <div class="flash info">
                <span>
                    <strong><?= t('imports.note_label') ?></strong>
                    <?= t('imports.missing_brands_msg', [
                        'brands' => e(implode(', ', array_map(fn($b) => $brandNames[$b] ?? $b, $parsed['missing_brands'])))
                    ]) ?>
                </span>
            </div>
        <?php endif; ?>

        <?php if (!empty($parsed['duplicate_in_csv'])): ?>
            <details class="bucket-details panel" style="margin: 14px 0; border-color: #ead9b3;" open>
                <summary style="background: #fdf6e6; border-bottom-color: #ead9b3;">
                    <div>
                        <h2 class="panel-title" style="margin: 0; color: #6b4d10;">
                            ⚠ <?= t('imports.dup_in_csv_title', ['n' => count($parsed['duplicate_in_csv'])]) ?>
                        </h2>
                        <p class="muted-text" style="margin: 4px 0 0; font-size: 12px; color: #854F0B;">
                            <?= t_raw('imports.dup_in_csv_sub') ?>
                        </p>
                    </div>
                </summary>
                <div class="panel-body p-0">
                    <table class="delta-table">
                        <thead>
                            <tr>
                                <th><?= t('customers.th_name') ?></th>
                                <th><?= t('imports.th_rows_in_csv') ?></th>
                                <th><?= t('imports.th_per_row') ?></th>
                                <th class="num"><?= t('imports.th_merged_total') ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($parsed['duplicate_in_csv'] as $dup): ?>
                                <tr>
                                    <td><strong><?= e($dup['name']) ?></strong></td>
                                    <td>
                                        <span class="muted-text" style="font-family: var(--font-mono); font-size: 12px;">
                                            <?= e(implode(', ', $dup['rows'])) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div style="display: flex; flex-direction: column; gap: 4px;">
                                        <?php foreach ($dup['per_row'] as $rNum => $rData): ?>
                                            <div style="display: flex; gap: 6px; align-items: center; font-size: 12px;">
                                                <span class="muted-text" style="font-family: var(--font-mono); min-width: 40px;">#<?= e($rNum) ?></span>
                                                <?php
                                                    $hasAny = false;
                                                    foreach ($rData['brands'] as $code => $val):
                                                        if ($val == 0) continue;
                                                        $hasAny = true;
                                                ?>
                                                    <span class="brand-tag brand-<?= e($code) ?>" style="font-size: 10px;">
                                                        <?= e($brandNames[$code] ?? $code) ?>: <?= number_format($val) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                                <?php if (!$hasAny): ?>
                                                    <span class="muted-text" style="font-size: 11px; font-style: italic;"><?= t('imports.all_zeros') ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                        </div>
                                    </td>
                                    <td class="num">
                                        <div style="display: flex; flex-direction: column; gap: 2px; align-items: flex-end; font-size: 12px;">
                                        <?php foreach ($dup['merged'] as $code => $val): ?>
                                            <?php if ($val == 0) continue; ?>
                                            <span><strong><?= number_format($val) ?></strong> <span class="muted-text"><?= e($brandNames[$code] ?? $code) ?></span></span>
                                        <?php endforeach; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </details>
        <?php endif; ?>

        <?php if (!empty($parsed['large_values'])): ?>
            <div class="flash warn">
                <span>
                    <strong><?= t('imports.large_values') ?></strong>
                    <?= t('imports.large_values_msg', ['n' => count($parsed['large_values'])]) ?>
                    <?php foreach ($parsed['large_values'] as $lv): ?>
                        <br>&nbsp;&nbsp;• <?= t('imports.row_n', ['n' => e($lv['row'])]) ?>: <?= e($lv['name']) ?>
                        — <?= e($brandNames[$lv['brand']] ?? $lv['brand']) ?> <?= number_format($lv['points']) ?>
                    <?php endforeach; ?>
                </span>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <div class="flash success">
            <span><?= t_raw('imports.looks_clean') ?></span>
        </div>
    <?php endif; ?>

    <!-- DECREASED ROWS — needs user attention -->
    <?php if (!empty($decreasedRowsList)): ?>
        <div class="panel" style="margin-top: 22px; border-color: #f7c1c1;">
            <div class="panel-head" style="background: #fcebeb;">
                <div>
                    <h2 class="panel-title" style="color: #791f1f;">
                        ⚠ <?= t('imports.decreased_title', ['n' => count($decreasedRowsList)]) ?>
                    </h2>
                    <p class="muted-text" style="margin: 6px 0 0; font-size: 12px;">
                        <?= t_raw('imports.decreased_sub') ?>
                    </p>
                </div>
                <button type="button" class="btn btn-ghost btn-sm" onclick="document.querySelectorAll('.dec-skip').forEach(r => r.checked = true)"><?= t('imports.all_skip') ?></button>
                <button type="button" class="btn btn-ghost btn-sm" style="color: #27500A; border-color: #27500A;" onclick="document.querySelectorAll('.dec-append').forEach(r => r.checked = true)"><?= t('imports.all_append') ?></button>
            </div>
            <div class="panel-body p-0">
                <table class="delta-table">
                    <thead>
                        <tr>
                            <th><?= t('customers.th_name') ?></th>
                            <th><?= t('imports.th_brand_changes') ?></th>
                            <th class="num"><?= t('imports.th_decision') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($decreasedRowsList as $dr): ?>
                            <?php
                                $hasRedemption = false;
                                foreach (($dr['redeemed'] ?? []) as $rv) {
                                    if ($rv > 0) { $hasRedemption = true; break; }
                                }
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e($dr['name']) ?></strong>
                                    <div class="muted-text" style="font-size: 11px;">
                                        <?php if (count($dr['rows'] ?? [$dr['row']]) > 1): ?>
                                            <?= t('imports.rows_n', ['n' => e(implode(', ', $dr['rows']))]) ?> <span style="color: #6b4d10;"><?= t('imports.merged_duplicate') ?></span>
                                        <?php else: ?>
                                            <?= t('imports.row_n', ['n' => e($dr['row'])]) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($hasRedemption): ?>
                                        <div style="margin-top: 6px; padding: 4px 8px; background: #fef0ed; border-radius: 4px; font-size: 11px; color: #791f1f;">
                                            <strong><?= t('imports.note_label') ?></strong> <?= t('imports.prior_redemptions') ?>
                                            <?php
                                                $redeemBits = [];
                                                foreach ($dr['redeemed'] ?? [] as $rcode => $rv) {
                                                    if ($rv > 0) $redeemBits[] = number_format($rv) . ' ' . ($brandNames[$rcode] ?? $rcode);
                                                }
                                                echo '(' . implode(', ', $redeemBits) . ')';
                                            ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                    <?php foreach ($dr['status'] as $code => $st): ?>
                                        <?php if ($st === 'decreased'): ?>
                                            <div class="brand-cell" style="background: #fcebeb;">
                                                <span class="brand-cell-name" style="color: #791f1f;"><?= e($brandNames[$code] ?? $code) ?></span>
                                                <span class="brand-cell-vals">
                                                    <span class="was-cell"><?= number_format($dr['prev'][$code]) ?></span>
                                                    →
                                                    <strong><?= number_format($dr['csv'][$code]) ?></strong>
                                                    <span class="neg">(<?= number_format($dr['delta'][$code]) ?>)</span>
                                                </span>
                                            </div>
                                        <?php elseif ($st === 'updated'): ?>
                                            <div class="brand-cell" style="background: #fdf6e6;">
                                                <span class="brand-cell-name" style="color: #6b4d10;"><?= e($brandNames[$code] ?? $code) ?></span>
                                                <span class="brand-cell-vals">
                                                    <span class="was-cell"><?= number_format($dr['prev'][$code]) ?></span>
                                                    →
                                                    <strong><?= number_format($dr['csv'][$code]) ?></strong>
                                                    <span class="pos">(+<?= number_format($dr['delta'][$code]) ?>)</span>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="num">
                                    <div class="dec-action-group">
                                        <input type="radio" id="skip_<?= e($dr['row']) ?>"
                                               name="decreased_action[<?= e($dr['name']) ?>]" value="skip"
                                               class="dec-skip" checked>
                                        <label for="skip_<?= e($dr['row']) ?>" class="skip-label"><?= t('imports.skip_btn') ?></label>

                                        <input type="radio" id="append_<?= e($dr['row']) ?>"
                                               name="decreased_action[<?= e($dr['name']) ?>]" value="append"
                                               class="dec-append">
                                        <label for="append_<?= e($dr['row']) ?>" class="append-label"><?= t('imports.append_add') ?></label>

                                        <input type="radio" id="apply_<?= e($dr['row']) ?>"
                                               name="decreased_action[<?= e($dr['name']) ?>]" value="apply">
                                        <label for="apply_<?= e($dr['row']) ?>" class="apply-label"><?= t('imports.apply_deduct') ?></label>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- UPDATED ROWS — most common when re-importing -->
    <?php if (!empty($updatedRows)): ?>
        <details class="bucket-details panel" style="margin-top: 22px;" open>
            <summary>
                <div>
                    <h2 class="panel-title" style="margin: 0; color: #6b4d10;">
                        <?= t('imports.updated_title', ['n' => count($updatedRows)]) ?>
                    </h2>
                    <p class="muted-text" style="margin: 4px 0 0; font-size: 12px;">
                        <?= t('imports.updated_sub') ?>
                    </p>
                </div>
            </summary>
            <div class="panel-body p-0">
                <table class="delta-table">
                    <thead>
                        <tr>
                            <th><?= t('customers.th_name') ?></th>
                            <th><?= t('imports.th_whats_changing') ?></th>
                            <th class="num"><?= t('imports.th_will_add') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($updatedRows as $r): ?>
                            <tr>
                                <td><?= e($r['name']) ?></td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                    <?php foreach ($r['status_brands'] as $code => $st): ?>
                                        <?php if ($st === 'updated' || $st === 'new'): ?>
                                            <div class="brand-cell">
                                                <span class="brand-cell-name"><?= e($brandNames[$code] ?? $code) ?></span>
                                                <span class="brand-cell-vals">
                                                    <?php if ($st === 'new'): ?>
                                                        <strong>+<?= number_format($r['delta_brands'][$code]) ?></strong> <span class="muted-text" style="font-size: 10px;"><?= t('imports.new_label') ?></span>
                                                    <?php else: ?>
                                                        <span class="was-cell"><?= number_format($r['prev_brands'][$code]) ?></span> →
                                                        <strong><?= number_format($r['brands'][$code]) ?></strong>
                                                        <span class="pos">(+<?= number_format($r['delta_brands'][$code]) ?>)</span>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="num pos"><strong>+<?= number_format($r['total_delta']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endif; ?>

    <!-- NEW CUSTOMERS -->
    <?php if (!empty($newRows)): ?>
        <details class="bucket-details panel" style="margin-top: 22px;">
            <summary>
                <div>
                    <h2 class="panel-title" style="margin: 0; color: #27500A;">
                        <?= t('imports.new_customers_title', ['n' => count($newRows)]) ?>
                    </h2>
                    <p class="muted-text" style="margin: 4px 0 0; font-size: 12px;">
                        <?= t('imports.new_customers_sub') ?>
                    </p>
                </div>
            </summary>
            <div class="panel-body p-0">
                <table class="delta-table">
                    <thead>
                        <tr>
                            <th><?= t('customers.th_name') ?></th>
                            <th><?= t('imports.th_brands') ?></th>
                            <th class="num"><?= t('imports.th_total_points') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($newRows as $r): ?>
                            <tr>
                                <td><?= e($r['name']) ?></td>
                                <td>
                                    <div style="display: flex; flex-wrap: wrap; gap: 4px;">
                                    <?php foreach ($r['brands'] as $code => $val): ?>
                                        <?php if ($val > 0): ?>
                                            <span class="brand-tag brand-<?= e($code) ?>" style="font-size: 11px;">
                                                <?= e($brandNames[$code] ?? $code) ?>: <?= number_format($val) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td class="num pos"><strong><?= number_format($r['total']) ?></strong></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endif; ?>

    <!-- UNCHANGED — collapsible -->
    <?php if (!empty($unchangedRows)): ?>
        <details class="bucket-details panel" style="margin-top: 22px;">
            <summary>
                <div>
                    <h2 class="panel-title" style="margin: 0; color: var(--ink-mute);">
                        <?= t('imports.unchanged_title', ['n' => count($unchangedRows)]) ?>
                    </h2>
                    <p class="muted-text" style="margin: 4px 0 0; font-size: 12px;">
                        <?= t('imports.unchanged_sub') ?>
                    </p>
                </div>
            </summary>
            <div class="panel-body p-0">
                <table class="delta-table">
                    <thead>
                        <tr>
                            <th><?= t('customers.th_name') ?></th>
                            <th class="num"><?= t('imports.th_current_total') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($unchangedRows as $r): ?>
                            <tr>
                                <td><?= e($r['name']) ?></td>
                                <td class="num was-cell"><?= number_format($r['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endif; ?>

    <!-- CUSTOMERS WITH PRIOR REDEMPTIONS — informational -->
    <?php if (!empty($redemptionRowsList)): ?>
        <details class="bucket-details panel" style="margin-top: 22px;">
            <summary>
                <div>
                    <h2 class="panel-title" style="margin: 0; color: #6b3a5e;">
                        ◐ <?= t('imports.redemption_activity_title', ['n' => count($redemptionRowsList)]) ?>
                    </h2>
                    <p class="muted-text" style="margin: 4px 0 0; font-size: 12px;">
                        <?= t('imports.redemption_activity_sub') ?>
                    </p>
                </div>
            </summary>
            <div class="panel-body p-0">
                <table class="delta-table">
                    <thead>
                        <tr>
                            <th><?= t('customers.th_name') ?></th>
                            <th><?= t('imports.th_csv_value') ?></th>
                            <th><?= t('imports.th_db_earned') ?></th>
                            <th><?= t('imports.th_db_redeemed') ?></th>
                            <th><?= t('imports.th_active_balance') ?></th>
                            <th><?= t('common.status') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($redemptionRowsList as $r): ?>
                            <tr>
                                <td><strong><?= e($r['name']) ?></strong></td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 2px; font-size: 12px;">
                                    <?php foreach ($r['brands'] as $code => $val): if ($val == 0) continue; ?>
                                        <span><strong><?= number_format($val) ?></strong> <span class="muted-text" style="font-size: 10px;"><?= e($brandNames[$code] ?? $code) ?></span></span>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 2px; font-size: 12px;">
                                    <?php foreach ($r['prev_brands'] as $code => $val): if ($val == 0) continue; ?>
                                        <span class="was-cell"><?= number_format($val) ?> <span style="font-size: 10px;"><?= e($brandNames[$code] ?? $code) ?></span></span>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 2px; font-size: 12px;">
                                    <?php foreach (($r['redeemed_brands'] ?? []) as $code => $val): if ($val == 0) continue; ?>
                                        <span style="color: #6b3a5e;">−<?= number_format($val) ?> <span class="muted-text" style="font-size: 10px;"><?= e($brandNames[$code] ?? $code) ?></span></span>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <div style="display: flex; flex-direction: column; gap: 2px; font-size: 12px;">
                                    <?php foreach ($r['prev_brands'] as $code => $earned):
                                        $redeemed = (float)($r['redeemed_brands'][$code] ?? 0);
                                        $active = $earned - $redeemed;
                                        if ($earned == 0 && $redeemed == 0) continue;
                                    ?>
                                        <span><strong><?= number_format($active) ?></strong> <span class="muted-text" style="font-size: 10px;"><?= e($brandNames[$code] ?? $code) ?></span></span>
                                    <?php endforeach; ?>
                                    </div>
                                </td>
                                <td>
                                    <?php
                                        $bucketCls = [
                                            'unchanged' => [t('imports.bucket_unchanged'), 'badge-neutral'],
                                            'updated'   => [t('imports.bucket_updated'),   'badge-warn'],
                                            'decreased' => [t('imports.bucket_decreased'), 'badge-expired'],
                                            'new'       => [t('imports.bucket_new'),       'badge-active'],
                                        ];
                                        [$lbl, $cls] = $bucketCls[$r['bucket']] ?? ['—', 'badge-neutral'];
                                    ?>
                                    <span class="status-badge <?= $cls ?>"><?= $lbl ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endif; ?>

    <!-- BRAND BREAKDOWN — DELTA -->
    <div class="panel" style="margin-top: 22px;">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('imports.brand_breakdown_title') ?></h2>
            <span class="muted-text"><?= t('imports.brand_breakdown_sub') ?></span>
        </div>
        <div class="panel-body p-0">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= t('common.brand') ?></th>
                        <th class="num"><?= t('imports.th_csv_total') ?></th>
                        <th class="num"><?= t('imports.th_already_db') ?></th>
                        <th class="num"><?= t('imports.th_will_add_2') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parsed['brand_totals'] as $code => $csvAmount): ?>
                        <?php
                            $deltaAmount = $parsed['brand_deltas'][$code] ?? 0;
                            $alreadyInDb = $csvAmount - $deltaAmount;
                            $hasData = $csvAmount > 0;
                        ?>
                        <tr style="<?= !$hasData ? 'opacity:0.5;' : '' ?>">
                            <td>
                                <span class="brand-tag brand-<?= e($code) ?>"><?= e($brandNames[$code] ?? $code) ?></span>
                            </td>
                            <td class="num was-cell"><?= $hasData ? number_format($csvAmount) : '—' ?></td>
                            <td class="num was-cell"><?= number_format($alreadyInDb) ?></td>
                            <td class="num"><strong style="color: <?= $deltaAmount > 0 ? '#27500A' : 'var(--ink-mute)' ?>;">
                                <?= $deltaAmount > 0 ? '+' . number_format($deltaAmount) : '0' ?>
                            </strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- CONFIRM ACTION -->
    <div class="panel" style="margin-top: 22px;">
        <div class="panel-body" style="display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
            <div>
                <p style="margin:0; font-weight:600; color:var(--ink); font-size:15px;"><?= t('imports.ready_title') ?></p>
                <p class="muted-text" style="margin:4px 0 0; font-size:13px;">
                    <?= t_raw('imports.ready_msg', [
                        'delta'     => '<strong style="color: var(--brand-dk);">' . number_format($parsed['total_delta'] ?? 0) . '</strong>',
                        'customers' => number_format($buckets['new'] + $buckets['updated']),
                    ]) ?>
                    <?php if ($buckets['unchanged'] > 0): ?>
                        <?= t('imports.unchanged_skip', ['n' => number_format($buckets['unchanged'])]) ?>
                    <?php endif; ?>
                </p>
            </div>
            <div style="display:flex; gap:10px; align-items:center;">
                <a href="<?= url('/intake/new') ?>" class="btn btn-ghost"><?= t('common.cancel') ?></a>
                <button type="submit" class="btn btn-primary"><?= t('imports.confirm_import') ?></button>
            </div>
        </div>
    </div>
</form>

<?php View::endSection(); ?>
