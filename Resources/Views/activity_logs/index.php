<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Administration</p>
        <h1 class="page-title">Activity Log</h1>
        <p class="page-sub">All admin actions recorded by the system.</p>
    </div>
</div>

<!-- Filters -->
<form method="GET" action="<?= url('/logs') ?>" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;align-items:flex-end;">
    <div class="form-group" style="margin:0;flex:1;min-width:200px;">
        <label class="form-label">Search description</label>
        <input type="text" name="q" class="form-input" value="<?= e($filters['q'] ?? '') ?>" placeholder="Customer name, batch, code...">
    </div>
    <div class="form-group" style="margin:0;min-width:180px;">
        <label class="form-label">Action type</label>
        <select name="action" class="form-input">
            <option value="">— All actions —</option>
            <?php foreach ($actions as $act): ?>
                <option value="<?= e($act) ?>" <?= ($filters['action'] ?? '') === $act ? 'selected' : '' ?>>
                    <?= e($act) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div style="display:flex;gap:8px;padding-bottom:1px;">
        <button type="submit" class="btn btn-primary btn-sm">Filter</button>
        <a href="<?= url('/logs') ?>" class="btn btn-ghost btn-sm">Clear</a>
    </div>
</form>

<div class="panel">
    <div class="panel-head">
        <h2 class="panel-title">Log entries</h2>
        <span class="muted-text" style="font-size:13px;"><?= number_format($result['total']) ?> total</span>
    </div>

    <?php if (empty($result['data'])): ?>
        <div class="panel-body">
            <p class="muted-text" style="text-align:center;padding:30px 0;">No log entries found.</p>
        </div>
    <?php else: ?>
    <div class="panel-body p-0">
        <table class="data-table">
            <thead>
                <tr>
                    <th style="width:160px;">Time</th>
                    <th style="width:130px;">Action</th>
                    <th style="width:130px;">User</th>
                    <th>Description</th>
                    <th style="width:120px;">IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($result['data'] as $log): ?>
                <tr>
                    <td class="muted-text" style="font-size:12px;white-space:nowrap;">
                        <?= e(date('d M Y, H:i', strtotime($log['created_at']))) ?>
                    </td>
                    <td>
                        <span class="log-action-badge log-action-<?= e(str_replace(['.','_'], '-', $log['action'])) ?>">
                            <?= e($log['action']) ?>
                        </span>
                    </td>
                    <td style="font-size:13px;">
                        <?php if ($log['full_name'] || $log['username']): ?>
                            <div><?= e($log['full_name'] ?? $log['username']) ?></div>
                            <?php if ($log['full_name'] && $log['username']): ?>
                                <div class="muted-text" style="font-size:11px;">@<?= e($log['username']) ?></div>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="muted-text">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="font-size:13px;color:var(--ink-soft);"><?= e($log['description']) ?></td>
                    <td class="muted-text" style="font-size:12px;"><?= e($log['ip_address'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($result['last_page'] > 1): ?>
    <div class="panel-body" style="padding-top:0;">
        <div class="pagination">
            <span class="pagination-info">Page <?= $result['current_page'] ?> of <?= $result['last_page'] ?></span>
            <div class="pagination-links">
                <?php
                $base = url('/logs');
                $qs   = http_build_query(array_filter(['action' => $filters['action'] ?? '', 'q' => $filters['q'] ?? '']));
                $sep  = $qs ? '&' : '?';
                $base .= $qs ? ('?' . $qs) : '';
                $cp = $result['current_page'];
                $lp = $result['last_page'];
                ?>
                <?php if ($cp > 1): ?>
                    <a href="<?= $base ?><?= $sep ?>page=1" class="page-link">« First</a>
                    <a href="<?= $base ?><?= $sep ?>page=<?= $cp - 1 ?>" class="page-link">‹ Prev</a>
                <?php else: ?>
                    <span class="page-link disabled">« First</span>
                    <span class="page-link disabled">‹ Prev</span>
                <?php endif; ?>
                <?php
                $start = max(1, $cp - 2);
                $end   = min($lp, $cp + 2);
                if ($start > 1) echo '<span class="page-ellipsis">…</span>';
                for ($i = $start; $i <= $end; $i++):
                ?>
                    <?php if ($i === $cp): ?>
                        <span class="page-link is-current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= $base ?><?= $sep ?>page=<?= $i ?>" class="page-link"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor;
                if ($end < $lp) echo '<span class="page-ellipsis">…</span>';
                ?>
                <?php if ($cp < $lp): ?>
                    <a href="<?= $base ?><?= $sep ?>page=<?= $cp + 1 ?>" class="page-link">Next ›</a>
                    <a href="<?= $base ?><?= $sep ?>page=<?= $lp ?>" class="page-link">Last »</a>
                <?php else: ?>
                    <span class="page-link disabled">Next ›</span>
                    <span class="page-link disabled">Last »</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.log-action-badge {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 5px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.03em;
    white-space: nowrap;
    background: var(--surface-2);
    color: var(--ink-soft);
    border: 1px solid var(--line);
}
/* Colour-code by action category */
.log-action-badge[class*="login"]      { background:#e8f5e9; color:#2e7d32; border-color:#a5d6a7; }
.log-action-badge[class*="logout"]     { background:#f3f3f3; color:#555;    border-color:#ccc; }
.log-action-badge[class*="import"]     { background:#e3f2fd; color:#1565c0; border-color:#90caf9; }
.log-action-badge[class*="redemption"] { background:#fff3e0; color:#e65100; border-color:#ffcc80; }
.log-action-badge[class*="customer"]   { background:#f3e5f5; color:#6a1b9a; border-color:#ce93d8; }
.log-action-badge[class*="wipe"]       { background:#ffebee; color:#b71c1c; border-color:#ef9a9a; }
.log-action-badge[class*="settings"]   { background:#fce4ec; color:#880e4f; border-color:#f48fb1; }
.log-action-badge[class*="user"]       { background:#e0f7fa; color:#006064; border-color:#80deea; }
</style>

<?php View::endSection(); ?>
