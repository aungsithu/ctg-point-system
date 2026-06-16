<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('imports.show_eyebrow') ?></p>
        <h1 class="page-title"><?= e($batch['label'] ?: t('customers.batch_n', ['n' => $batch['id']])) ?></h1>
        <p class="page-sub">
            <?= t('imports.show_imported', [
                'date' => format_date_loc($batch['created_at']) . ', ' . date('H:i', strtotime($batch['created_at'])),
                'who'  => e($batch['imported_by_name'] ?? t('common.system')),
            ]) ?>
        </p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/intake') ?>" class="btn btn-ghost"><?= t('imports.all_batches') ?></a>
        <?php if (can('imports.delete')): ?>
            <form method="POST" action="<?= url('/intake/' . $batch['id'] . '/remove') ?>" style="display:inline" onsubmit="return confirm('<?= e(t('imports.remove_batch_confirm')) ?>')">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-danger"><?= t('imports.remove_batch_btn') ?></button>
            </form>
        <?php endif; ?>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card">
        <p class="stat-label"><?= t('common.period') ?></p>
        <p class="stat-value">
            <?php if ($batch['period_month']): ?>
                <?= e(thai_month($batch['period_month'])) ?> <?= e($batch['period_year']) ?>
            <?php else: ?>
                <?= t('imports.year_only', ['year' => e($batch['period_year'])]) ?>
            <?php endif; ?>
        </p>
    </div>
    <div class="stat-card">
        <p class="stat-label"><?= t('imports.rows_processed') ?></p>
        <p class="stat-value"><?= number_format($batch['rows_processed']) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label"><?= t('imports.customers_touched') ?></p>
        <p class="stat-value"><?= number_format($batch['customers_touched']) ?></p>
    </div>
    <div class="stat-card">
        <p class="stat-label"><?= t('imports.total_points_added') ?></p>
        <p class="stat-value"><?= format_points($batch['total_points']) ?></p>
    </div>
</div>

<?php if (!empty($batch['notes'])): ?>
<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('imports.notes_title') ?></h2>
    </div>
    <div class="panel-body">
        <p style="white-space: pre-wrap; color: var(--ink-soft);"><?= e($batch['notes']) ?></p>
    </div>
</div>
<?php endif; ?>

<div class="panel" style="margin-top: 24px;">
    <div class="panel-head">
        <h2 class="panel-title"><?= t('imports.tx_in_batch') ?></h2>
        <span class="muted-text">
            <?php if ($total > 0): ?>
                <?= t('common.showing_n_of_m', [
                    'start' => number_format(($page - 1) * $perPage + 1),
                    'end'   => number_format(min($page * $perPage, $total)),
                    'total' => number_format($total),
                ]) ?>
            <?php else: ?>
                <?= t('redemptions.count_entries', ['n' => 0]) ?>
            <?php endif; ?>
        </span>
    </div>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th><?= t('customers.th_name') ?></th>
                    <th><?= t('common.brand') ?></th>
                    <th class="num"><?= t('common.points') ?></th>
                    <th><?= t('customers.th_type') ?></th>
                    <th><?= t('imports.th_recorded') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="5" class="empty-cell"><?= t('imports.no_tx_in_batch') ?></td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td>
                                <a href="<?= url('/ledger/customers/' . $tx['customer_id']) ?>" class="link">
                                    <?= e($tx['customer_name']) ?>
                                </a>
                            </td>
                            <td>
                                <span class="brand-tag brand-<?= e($tx['brand_code']) ?>">
                                    <?= e($tx['brand_name']) ?>
                                </span>
                            </td>
                            <td class="num <?= $tx['points'] < 0 ? 'is-negative' : '' ?>">
                                <?= format_points($tx['points']) ?>
                            </td>
                            <td>
                                <span class="type-badge type-<?= e($tx['type']) ?>">
                                    <?= e(str_replace('_', ' ', $tx['type'])) ?>
                                </span>
                            </td>
                            <td class="muted-text">
                                <?= format_date_loc($tx['created_at']) ?>, <?= date('H:i', strtotime($tx['created_at'])) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <div class="pagination-info">
                <?= t('common.page_n_of_m', ['page' => $page, 'total' => $totalPages]) ?>
            </div>
            <div class="pagination-links">
                <?php if ($page > 1): ?>
                    <a href="?page=1" class="page-link"><?= t('common.first') ?></a>
                    <a href="?page=<?= $page - 1 ?>" class="page-link"><?= t('common.prev') ?></a>
                <?php else: ?>
                    <span class="page-link disabled"><?= t('common.first') ?></span>
                    <span class="page-link disabled"><?= t('common.prev') ?></span>
                <?php endif; ?>

                <?php
                $start = max(1, $page - 2);
                $end   = min($totalPages, $page + 2);
                if ($start > 1) echo '<span class="page-ellipsis">…</span>';
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i === $page): ?>
                        <span class="page-link is-current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>" class="page-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor;
                if ($end < $totalPages) echo '<span class="page-ellipsis">…</span>';
                ?>

                <?php if ($page < $totalPages): ?>
                    <a href="?page=<?= $page + 1 ?>" class="page-link"><?= t('common.next') ?></a>
                    <a href="?page=<?= $totalPages ?>" class="page-link"><?= t('common.last') ?></a>
                <?php else: ?>
                    <span class="page-link disabled"><?= t('common.next') ?></span>
                    <span class="page-link disabled"><?= t('common.last') ?></span>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php $this->endSection(); ?>
