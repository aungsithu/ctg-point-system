<?php
use App\Core\View;
use App\Models\HeatEvent;
View::extend('layouts.customer');
View::section('content');
?>

<style>
.cust-page-head {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 24px;
    margin-bottom: 28px;
    padding-bottom: 22px;
    border-bottom: 1px solid var(--line);
}
.cust-page-head .eyebrow {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--ink-mute);
    margin: 0 0 6px;
}
.cust-page-head h1 {
    font-family: var(--font-display);
    font-size: 32px;
    font-weight: 500;
    letter-spacing: -0.02em;
    margin: 0;
    line-height: 1.1;
}
.cust-page-head .sub {
    font-size: 14px;
    color: var(--ink-soft);
    margin: 6px 0 0;
}

/* HERO STAT TILES */
.cust-hero {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
}
.cust-hero-card {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 24px 26px;
    box-shadow: var(--shadow-sm);
    position: relative;
    overflow: hidden;
}
.cust-hero-card.is-active {
    background: linear-gradient(135deg, #fdfaf3 0%, #f9f4e8 100%);
    border-color: #ead9b3;
}
.cust-hero-card.is-urgent {
    background: linear-gradient(135deg, #fef0ed 0%, #fde0db 100%);
    border-color: #f0b8ad;
}
.cust-hero-card::after {
    content: '';
    position: absolute;
    top: 0; right: 0;
    width: 80px; height: 80px;
    background: linear-gradient(135deg, transparent 50%, rgba(200,53,28,0.06) 50%);
    pointer-events: none;
}
.cust-hero-card .label {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--ink-mute);
    margin: 0 0 12px;
}
.cust-hero-card .value {
    font-family: var(--font-display);
    font-size: 42px;
    font-weight: 500;
    color: var(--ink);
    line-height: 1;
    letter-spacing: -0.025em;
    font-variant-numeric: tabular-nums;
    margin: 0;
}
.cust-hero-card.is-active .value { color: #8a6a1c; }
.cust-hero-card.is-urgent .value { color: var(--brand-dk); }
.cust-hero-card .meta {
    margin: 12px 0 0;
    font-size: 13px;
    color: var(--ink-soft);
}
.cust-hero-card .meta strong { color: var(--ink); }

/* Section panels */
.cust-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 14px;
    box-shadow: var(--shadow-sm);
    overflow: hidden;
    margin-bottom: 24px;
}
.cust-panel-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding: 20px 24px;
    border-bottom: 1px solid var(--line-soft);
    background: linear-gradient(to bottom, #fafaf6, var(--surface));
}
.cust-panel-head h2 {
    font-family: var(--font-display);
    font-size: 18px;
    font-weight: 500;
    margin: 0;
    letter-spacing: -0.005em;
}
.cust-panel-head .meta {
    font-size: 12px;
    color: var(--ink-mute);
}
.cust-panel-body { padding: 22px 24px; }
.cust-panel-body.tight { padding: 0; }

/* Brand grid */
.cust-brands {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 12px;
}
.cust-brand-card {
    background: linear-gradient(180deg, #faf8f3 0%, #fdfcf8 100%);
    border: 1px solid var(--line-soft);
    border-radius: 10px;
    padding: 18px;
    transition: transform 0.15s, box-shadow 0.15s;
}
.cust-brand-card:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 14px rgba(60, 40, 25, 0.06);
}
.cust-brand-card.is-empty { opacity: 0.45; }
.cust-brand-card .pts {
    font-family: var(--font-display);
    font-size: 26px;
    font-weight: 500;
    color: var(--ink);
    line-height: 1;
    margin: 12px 0 4px;
    letter-spacing: -0.015em;
    font-variant-numeric: tabular-nums;
}
.cust-brand-card .lbl {
    font-size: 11px;
    color: var(--ink-mute);
    letter-spacing: 0.05em;
}

/* Lots list */
.cust-lots { display: flex; flex-direction: column; gap: 8px; padding: 18px 22px; }
.cust-lot {
    display: flex;
    gap: 14px;
    align-items: center;
    padding: 14px 16px;
    border: 1px solid var(--line);
    border-radius: 10px;
    background: var(--surface);
    transition: background 0.15s;
}
.cust-lot.is-urgent { background: #fef3f0; border-color: #f0b8ad; }
.cust-lot.is-soon { background: #fdf7e8; border-color: #ead9b3; }
.cust-lot .lot-main { flex: 1; min-width: 0; }
.cust-lot .lot-top {
    display: flex; justify-content: space-between; align-items: baseline;
    gap: 12px; font-weight: 500; font-size: 14px;
}
.cust-lot .lot-bot {
    display: flex; justify-content: space-between; gap: 12px;
    font-size: 12px; color: var(--ink-mute); margin-top: 4px;
}
.cust-lot .pts-num { font-family: var(--font-display); font-size: 20px; font-weight: 500; color: var(--ink); }
.cust-lot .urgency-pill {
    font-size: 11px; font-weight: 600;
    padding: 3px 10px; border-radius: 999px;
    letter-spacing: 0.02em;
}
.cust-lot.is-urgent .urgency-pill { background: #fce0d8; color: #8a3829; }
.cust-lot.is-soon .urgency-pill { background: #f5e9c4; color: #6b4d10; }
.cust-lot:not(.is-urgent):not(.is-soon) .urgency-pill { background: var(--success-bg); color: var(--success); }
.cust-lot .partial-note {
    font-size: 11px; color: var(--ink-mute); margin-top: 4px;
    padding-top: 4px; border-top: 1px dashed var(--line-soft);
}

/* Events grid */
.cust-events {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 16px;
}
.cust-event {
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 20px;
    background: var(--surface);
    display: flex; flex-direction: column;
    transition: all 0.15s;
}
.cust-event:hover { border-color: var(--brand); box-shadow: 0 4px 16px rgba(200,53,28,0.06); }
.cust-event-top {
    display: flex; justify-content: space-between;
    align-items: baseline; gap: 12px; margin-bottom: 8px;
}
.cust-event-name { font-weight: 600; font-size: 15px; line-height: 1.3; flex: 1; }
.cust-event-cost {
    font-family: var(--font-display);
    font-size: 24px; font-weight: 500;
    color: var(--brand);
    white-space: nowrap;
    line-height: 1;
}
.cust-event-meta {
    color: var(--ink-mute);
    font-size: 12px;
    margin-bottom: 10px;
}
.cust-event-desc {
    color: var(--ink-soft);
    font-size: 13px;
    margin: 0 0 14px;
    flex: 1;
    line-height: 1.5;
}
.cust-event-foot { margin-top: auto; }

/* Tables (history) */
.cust-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.cust-table th {
    text-align: left;
    padding: 14px 24px;
    background: #faf8f3;
    color: var(--ink-mute);
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.1em;
    text-transform: uppercase;
    border-bottom: 1px solid var(--line);
    white-space: nowrap;
}
.cust-table td {
    padding: 14px 24px;
    border-bottom: 1px solid var(--line-soft);
    vertical-align: middle;
}
.cust-table tbody tr:last-child td { border-bottom: none; }
.cust-table tbody tr:hover { background: #faf8f3; }
.cust-table .num { text-align: right; font-variant-numeric: tabular-nums; }
.cust-table .neg { color: var(--danger); }
.cust-table .row-faded { opacity: 0.5; }

/* Empty states */
.cust-empty {
    text-align: center;
    padding: 48px 20px;
    color: var(--ink-mute);
}
.cust-empty .icon { font-size: 28px; opacity: 0.3; margin-bottom: 10px; }

/* Brand tags */
.brand-pill {
    display: inline-block;
    padding: 3px 9px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 500;
    letter-spacing: 0.05em;
}
.brand-pill.brand-celtac     { background: #e3efe7; color: var(--emerald); }
.brand-pill.brand-celtac_lab { background: #e0eaed; color: var(--slate); }
.brand-pill.brand-troya      { background: #fbf0d6; color: var(--warn); }
.brand-pill.brand-wurx       { background: #f0e3ed; color: #6b3a5e; }
.brand-pill.brand-heat       { background: var(--brand-soft); color: var(--brand-dk); }

/* Status badges */
.s-badge { display: inline-block; padding: 3px 10px; border-radius: 4px; font-size: 11px; font-weight: 600; letter-spacing: 0.03em; }
.s-active   { background: var(--success-bg); color: var(--success); }
.s-pending  { background: var(--warn-bg); color: var(--warn); }
.s-fulfilled{ background: var(--success-bg); color: var(--success); }
.s-cancelled{ background: #f3e8e6; color: #8a3829; }
.s-neutral  { background: var(--line-soft); color: var(--ink-mute); }

.code-pill {
    display: inline-block;
    padding: 2px 8px;
    border-radius: 4px;
    background: var(--line-soft);
    color: var(--ink);
    font-family: var(--font-mono);
    font-size: 12px;
}

.cust-redeem-btn {
    background: var(--brand);
    color: #fff;
    padding: 11px 22px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 500;
    font-size: 14px;
    box-shadow: 0 1px 0 rgba(255,255,255,0.15) inset, 0 2px 6px rgba(158,40,24,0.2);
    transition: all 0.15s;
    display: inline-block;
}
.cust-redeem-btn:hover { background: var(--brand-dk); text-decoration: none; color: #fff; transform: translateY(-1px); }
</style>

<div class="cust-page-head">
    <div>
        <p class="eyebrow">Welcome back</p>
        <h1><?= e($customer['name']) ?></h1>
        <p class="sub">Your CTG Points balance, point lots, and recent activity.</p>
    </div>
    <?php if ($active_all > 0): ?>
        <a href="<?= url('/my/redeem') ?>" class="cust-redeem-btn">Redeem points →</a>
    <?php endif; ?>
</div>

<!-- HERO STATS -->
<div class="cust-hero">
    <div class="cust-hero-card is-active">
        <p class="label">Active points</p>
        <p class="value"><?= number_format($active_all) ?></p>
        <p class="meta">Available to redeem now</p>
    </div>
    <div class="cust-hero-card">
        <p class="label">All-time earned</p>
        <p class="value"><?= number_format($total_all) ?></p>
        <p class="meta">
            <?php if ($expired_all > 0): ?>
                <strong><?= number_format($expired_all) ?></strong> expired
            <?php else: ?>
                across all brands
            <?php endif; ?>
        </p>
    </div>
    <?php if (!empty($next_expiry['expires_on'])): ?>
        <?php
            $exDate = strtotime($next_expiry['expires_on']);
            $daysLeft = max(0, (int)(($exDate - time()) / 86400));
            $isUrgent = $daysLeft <= 30;
        ?>
        <div class="cust-hero-card <?= $isUrgent ? 'is-urgent' : '' ?>">
            <p class="label">Next expiry</p>
            <p class="value"><?= number_format($next_expiry['points_in_window']) ?></p>
            <p class="meta">
                expires <strong><?= date('j M Y', $exDate) ?></strong>
                · <?= $daysLeft ?> day<?= $daysLeft === 1 ? '' : 's' ?> left
            </p>
        </div>
    <?php endif; ?>
</div>

<!-- BRAND BREAKDOWN -->
<div class="cust-panel">
    <div class="cust-panel-head">
        <h2>Points by brand</h2>
    </div>
    <div class="cust-panel-body">
        <div class="cust-brands">
            <?php foreach ($brand_totals as $bt): ?>
                <div class="cust-brand-card <?= $bt['active_points'] <= 0 ? 'is-empty' : '' ?>">
                    <span class="brand-pill brand-<?= e($bt['code']) ?>"><?= e($bt['name']) ?></span>
                    <div class="pts"><?= number_format($bt['active_points']) ?></div>
                    <div class="lbl">active points</div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- POINT LOTS -->
<?php if (!empty($lots)): ?>
<div class="cust-panel">
    <div class="cust-panel-head">
        <h2>Your point lots</h2>
        <span class="meta">sorted by expiry · soonest first</span>
    </div>
    <div class="cust-panel-body tight">
        <div class="cust-lots">
            <?php foreach ($lots as $lot): ?>
                <?php
                    $days = $lot['days_to_expiry'] !== null ? (int)$lot['days_to_expiry'] : null;
                    $urgent = $days !== null && $days <= 30 && $days >= 0;
                    $soon = $days !== null && $days > 30 && $days <= 90;
                ?>
                <div class="cust-lot <?= $urgent ? 'is-urgent' : ($soon ? 'is-soon' : '') ?>">
                    <div class="lot-main">
                        <div class="lot-top">
                            <span>
                                <span class="brand-pill brand-<?= e($lot['brand_code']) ?>"><?= e($lot['brand_name']) ?></span>
                                <span class="pts-num" style="margin-left: 10px;"><?= number_format($lot['available_points']) ?></span>
                                <span style="font-size: 12px; color: var(--ink-mute);"> points</span>
                            </span>
                            <span class="urgency-pill">
                                <?php if ($days === null): ?>Never expires
                                <?php elseif ($days <= 0): ?>Expired
                                <?php else: ?>Expires in <?= $days ?> day<?= $days === 1 ? '' : 's' ?><?php if ($urgent): ?> ⚠<?php endif; ?>
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="lot-bot">
                            <span>Earned <?= $lot['earned_at'] ? date('j M Y', strtotime($lot['earned_at'])) : '—' ?></span>
                            <span>Expires <?= $lot['expires_at'] ? date('j M Y', strtotime($lot['expires_at'])) : 'never' ?></span>
                        </div>
                        <?php if ((float)$lot['consumed_points'] > 0): ?>
                            <div class="partial-note">
                                Originally <?= number_format($lot['original_points']) ?> · used <?= number_format($lot['consumed_points']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- AVAILABLE EVENTS -->
<?php if (!empty($events)): ?>
<div class="cust-panel">
    <div class="cust-panel-head">
        <h2>Available HEAT events</h2>
        <?php if ($active_all > 0): ?>
            <a href="<?= url('/my/redeem') ?>" style="font-size: 13px; color: var(--brand-dk); font-weight: 500; text-decoration: none;">Redeem points →</a>
        <?php endif; ?>
    </div>
    <div class="cust-panel-body">
        <div class="cust-events">
            <?php foreach ($events as $ev): ?>
                <?php
                    $slotsLeft = ($ev['total_slots'] !== null) ? (int)$ev['total_slots'] - (int)$ev['slots_used'] : null;
                    $canAfford = $active_all >= (float)$ev['point_cost'];
                ?>
                <div class="cust-event">
                    <div class="cust-event-top">
                        <div class="cust-event-name"><?= e($ev['name']) ?></div>
                        <div class="cust-event-cost"><?= number_format($ev['point_cost']) ?></div>
                    </div>
                    <?php if (!empty($ev['event_starts_at'])): ?>
                        <div class="cust-event-meta">
                            <?= date('j M Y', strtotime($ev['event_starts_at'])) ?>
                            <?php if (!empty($ev['location'])): ?> · <?= e($ev['location']) ?><?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($ev['description'])): ?>
                        <p class="cust-event-desc"><?= e(mb_substr($ev['description'], 0, 100)) ?><?= mb_strlen($ev['description']) > 100 ? '…' : '' ?></p>
                    <?php endif; ?>
                    <div class="cust-event-foot">
                        <?php if (!$canAfford): ?>
                            <span class="s-badge s-neutral">Need more points</span>
                        <?php elseif ($slotsLeft !== null && $slotsLeft <= 0): ?>
                            <span class="s-badge s-cancelled">Sold out</span>
                        <?php else: ?>
                            <span class="s-badge s-active">Available</span>
                            <?php if ($slotsLeft !== null && $slotsLeft <= 5): ?>
                                <span class="s-badge s-pending" style="margin-left: 6px;">Only <?= $slotsLeft ?> left</span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- REDEMPTION HISTORY -->
<?php if (!empty($redemptions)): ?>
<div class="cust-panel">
    <div class="cust-panel-head">
        <h2>Your redemptions</h2>
        <span class="meta"><?= count($redemptions) ?> total</span>
    </div>
    <div class="cust-panel-body tight">
        <table class="cust-table">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Event</th>
                    <th class="num">Points</th>
                    <th>Status</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php
                    $rsBadges = [
                        'pending'   => ['Pending', 's-pending'],
                        'approved'  => ['Approved', 's-active'],
                        'fulfilled' => ['Fulfilled', 's-fulfilled'],
                        'cancelled' => ['Cancelled', 's-cancelled'],
                    ];
                    foreach ($redemptions as $r):
                        [$lbl, $cls] = $rsBadges[$r['status']] ?? ['—', 's-neutral'];
                ?>
                    <tr>
                        <td><span class="code-pill"><?= e($r['redemption_code']) ?></span></td>
                        <td><?= e($r['event_name']) ?></td>
                        <td class="num neg">−<?= number_format($r['points']) ?></td>
                        <td><span class="s-badge <?= $cls ?>"><?= $lbl ?></span></td>
                        <td style="color: var(--ink-mute); font-size: 13px;"><?= date('j M Y', strtotime($r['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- RECENT ACTIVITY -->
<?php if (!empty($transactions)): ?>
<div class="cust-panel">
    <div class="cust-panel-head">
        <h2>Recent activity</h2>
        <span class="meta">last <?= min(10, count($transactions)) ?> entries</span>
    </div>
    <div class="cust-panel-body tight">
        <table class="cust-table">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Brand</th>
                    <th>Type</th>
                    <th class="num">Points</th>
                    <th>Expires</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (array_slice($transactions, 0, 10) as $tx): ?>
                    <tr class="<?= $tx['expiry_status'] === 'expired' ? 'row-faded' : '' ?>">
                        <td style="color: var(--ink-mute); font-size: 13px;">
                            <?= $tx['earned_at'] ? date('j M Y', strtotime($tx['earned_at'])) : '—' ?>
                        </td>
                        <td><span class="brand-pill brand-<?= e($tx['brand_code']) ?>"><?= e($tx['brand_name']) ?></span></td>
                        <td><span class="s-badge s-neutral"><?= e(str_replace('_', ' ', $tx['transaction_type'])) ?></span></td>
                        <td class="num <?= $tx['points'] < 0 ? 'neg' : '' ?>"><?= number_format($tx['points']) ?></td>
                        <td style="color: var(--ink-mute); font-size: 12px;">
                            <?= $tx['expires_at'] ? date('j M Y', strtotime($tx['expires_at'])) : '—' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- EMPTY STATE if nothing at all -->
<?php if (empty($events) && empty($redemptions) && empty($transactions) && empty($lots)): ?>
<div class="cust-panel">
    <div class="cust-empty">
        <div class="icon">◯</div>
        <p style="font-size: 16px; color: var(--ink); margin: 0 0 4px;">No activity yet</p>
        <p style="font-size: 13px; margin: 0;">Your account is set up. Once points are added by our team, they'll appear here.</p>
    </div>
</div>
<?php endif; ?>

<?php View::endSection(); ?>
