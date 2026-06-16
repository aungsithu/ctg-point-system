<?php
use App\Core\View;
use App\Models\HeatEvent;

// $mode is 'staff' or 'customer'
$isCustomer = ($mode ?? 'staff') === 'customer';
$past_events = $past_events ?? [];

if ($isCustomer) {
    View::extend('layouts.customer');
} else {
    View::extend('layouts.app');
}
View::section('content');

// Group lots by brand for the picker
$lotsByBrand = [];
foreach ($lots as $lot) {
    $bid = (int)$lot['brand_id'];
    if (!isset($lotsByBrand[$bid])) $lotsByBrand[$bid] = [];
    $lotsByBrand[$bid][] = $lot;
}

$cancelUrl = $isCustomer ? url('/my') : url('/ledger/customers/' . $customer['id']);
$postUrl   = $isCustomer ? url('/my/redeem') : url('/redemptions');
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('redemptions.eyebrow_redeem') ?></p>
        <h1 class="page-title">
            <?= $isCustomer ? t('redemptions.redeem_your') : t('redemptions.redeem_for_x', ['name' => e($customer['name'])]) ?>
        </h1>
        <p class="page-sub"><?= t_raw('redemptions.active_points_n', ['n' => '<strong>' . number_format($active_all) . '</strong>']) ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= $cancelUrl ?>" class="btn btn-ghost"><?= t('redemptions.cancel_back') ?></a>
    </div>
</div>

<?php if (empty($events)): ?>
    <div class="flash warn">
        <span><?= t_raw('redemptions.no_active_events') ?>
        <?php if (!$isCustomer): ?>
            <?= t_raw('redemptions.goto_catalog', ['url' => url('/catalog')]) ?>
        <?php else: ?>
            <?= t('redemptions.contact_team') ?>
        <?php endif; ?>
        </span>
    </div>
<?php else: ?>

<form method="POST" action="<?= $postUrl ?>" id="redeemForm">
    <?= csrf_field() ?>
    <?php if ($isCustomer): ?>
        <input type="hidden" name="_self" value="1">
    <?php else: ?>
        <input type="hidden" name="customer_id" value="<?= e($customer['id']) ?>">
    <?php endif; ?>

    <!-- Step 1 — Pick event -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('redemptions.step_1_title') ?></h2>
        </div>
        <div class="panel-body">
            <div class="event-picker">
                <?php foreach ($events as $ev): ?>
                    <?php
                        $slotsLeft = ($ev['total_slots'] !== null) ? (int)$ev['total_slots'] - (int)$ev['slots_used'] : null;
                        $isFull = $slotsLeft !== null && $slotsLeft <= 0;
                    ?>
                    <label class="event-option <?= $isFull ? 'is-disabled' : '' ?>">
                        <input type="radio" name="event_id"
                               value="<?= e($ev['id']) ?>"
                               data-cost="<?= e($ev['point_cost']) ?>"
                               data-name="<?= e($ev['name']) ?>"
                               data-is-past="0"
                               <?= $isFull ? 'disabled' : 'required' ?>>
                        <div class="event-option-body">
                            <div style="display: flex; justify-content: space-between; align-items: start; gap: 12px;">
                                <div style="flex: 1;">
                                    <strong><?= e($ev['name']) ?></strong>
                                    <?php if (!empty($ev['location'])): ?>
                                        <div class="muted-text" style="font-size: 12px; margin-top: 2px;"><?= e($ev['location']) ?></div>
                                    <?php endif; ?>
                                    <?php if (!empty($ev['event_starts_at'])): ?>
                                        <div class="muted-text" style="font-size: 12px;">
                                            <?= format_date_loc($ev['event_starts_at']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div style="text-align: right;">
                                    <div style="font-family: var(--font-display); font-size: 22px; font-weight: 500; color: var(--brand);">
                                        <?= number_format($ev['point_cost']) ?>
                                    </div>
                                    <div class="muted-text" style="font-size: 11px;"><?= t('redemptions.points_per_slot') ?></div>
                                </div>
                            </div>
                            <?php if ($slotsLeft !== null): ?>
                                <div style="margin-top: 8px; font-size: 12px;">
                                    <?php if ($isFull): ?>
                                        <span class="status-badge badge-expired"><?= t('redemptions.all_slots_filled_b') ?></span>
                                    <?php elseif ($slotsLeft <= 5): ?>
                                        <span class="status-badge badge-warn"><?= t('redemptions.only_n_left', ['n' => $slotsLeft]) ?></span>
                                    <?php else: ?>
                                        <span class="muted-text"><?= t('redemptions.n_slots_avail', ['n' => number_format($slotsLeft)]) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </label>
                <?php endforeach; ?>

                <?php if (!$isCustomer && !empty($past_events)): ?>
                    <div class="past-events-divider" style="grid-column: 1 / -1; margin: 8px 0 4px; display: flex; align-items: center; gap: 10px;">
                        <span style="font-size: 11px; font-weight: 600; letter-spacing: 0.08em; text-transform: uppercase; color: var(--ink-mute); white-space: nowrap;">⚠ Past Events — Late Registration</span>
                        <div style="flex: 1; height: 1px; background: var(--line);"></div>
                    </div>
                    <?php foreach ($past_events as $ev): ?>
                        <?php
                            $slotsLeft = ($ev['total_slots'] !== null) ? (int)$ev['total_slots'] - (int)$ev['slots_used'] : null;
                            $isFull = $slotsLeft !== null && $slotsLeft <= 0;
                        ?>
                        <label class="event-option event-option-past <?= $isFull ? 'is-disabled' : '' ?>">
                            <input type="radio" name="event_id"
                                   value="<?= e($ev['id']) ?>"
                                   data-cost="<?= e($ev['point_cost']) ?>"
                                   data-name="<?= e($ev['name']) ?>"
                                   data-is-past="1"
                                   <?= $isFull ? 'disabled' : '' ?>>
                            <div class="event-option-body">
                                <div style="display: flex; justify-content: space-between; align-items: start; gap: 12px;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                                            <strong><?= e($ev['name']) ?></strong>
                                            <span class="status-badge badge-expired" style="font-size: 10px;">Past</span>
                                        </div>
                                        <?php if (!empty($ev['location'])): ?>
                                            <div class="muted-text" style="font-size: 12px; margin-top: 2px;"><?= e($ev['location']) ?></div>
                                        <?php endif; ?>
                                        <?php if (!empty($ev['event_starts_at'])): ?>
                                            <div class="muted-text" style="font-size: 12px;">
                                                <?= format_date_loc($ev['event_starts_at']) ?>
                                                <?php if (!empty($ev['event_ends_at'])): ?>
                                                    → <?= format_date_loc($ev['event_ends_at']) ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div style="text-align: right;">
                                        <div style="font-family: var(--font-display); font-size: 22px; font-weight: 500; color: var(--ink-soft);">
                                            <?= number_format($ev['point_cost']) ?>
                                        </div>
                                        <div class="muted-text" style="font-size: 11px;"><?= t('redemptions.points_per_slot') ?></div>
                                    </div>
                                </div>
                                <?php if ($slotsLeft !== null): ?>
                                    <div style="margin-top: 8px; font-size: 12px;">
                                        <?php if ($isFull): ?>
                                            <span class="status-badge badge-expired"><?= t('redemptions.all_slots_filled_b') ?></span>
                                        <?php else: ?>
                                            <span class="muted-text"><?= t('redemptions.n_slots_avail', ['n' => number_format($slotsLeft)]) ?></span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="form-group" style="margin-top: 18px;">
                <label class="form-label"><?= t('redemptions.quantity_label') ?></label>
                <input type="number" name="quantity" id="quantityInput" class="form-input" value="1" min="1" step="1" style="max-width: 120px;">
            </div>
        </div>
    </div>

    <!-- Step 2 — Pick brand -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('redemptions.step_2_title') ?></h2>
        </div>
        <div class="panel-body">
            <div class="brand-picker">
                <?php foreach ($brand_totals as $bt): ?>
                    <?php $hasEnough = (float)$bt['active_points'] > 0; ?>
                    <label class="brand-option <?= !$hasEnough ? 'is-disabled' : '' ?>">
                        <input type="radio" name="brand_id"
                               value="<?= e($bt['id']) ?>"
                               data-balance="<?= e($bt['active_points']) ?>"
                               data-name="<?= e($bt['name']) ?>"
                               data-brand-mode="single"
                               <?= !$hasEnough ? 'disabled' : 'required' ?>>
                        <div>
                            <span class="brand-tag brand-<?= e($bt['code']) ?>"><?= e($bt['name']) ?></span>
                            <div style="font-family: var(--font-display); font-size: 20px; font-weight: 500; margin-top: 6px;">
                                <?= number_format($bt['active_points']) ?>
                            </div>
                            <div class="muted-text" style="font-size: 11px;"><?= t('redemptions.active_pts_lbl') ?></div>
                        </div>
                    </label>
                <?php endforeach; ?>

                <?php
                    // All Brands card — sum of all active points
                    $allBrandsTotal = array_sum(array_column($brand_totals, 'active_points'));

                    // Find soonest expiring lot across all brands
                    $allLotsSorted = $lots;
                    usort($allLotsSorted, function($a, $b) {
                        if (!$a['expires_at'] && !$b['expires_at']) return 0;
                        if (!$a['expires_at']) return 1;
                        if (!$b['expires_at']) return -1;
                        return strtotime($a['expires_at']) - strtotime($b['expires_at']);
                    });
                    $soonestLot = !empty($allLotsSorted) ? $allLotsSorted[0] : null;
                    $hasAllBrands = $allBrandsTotal > 0;
                ?>
                <label class="brand-option all-brands-option <?= !$hasAllBrands ? 'is-disabled' : '' ?>"
                       style="border: 2px dashed var(--line); position: relative;">
                    <input type="radio" name="brand_id"
                           value="0"
                           data-balance="<?= e($allBrandsTotal) ?>"
                           data-name="All Brands"
                           data-brand-mode="all"
                           <?= !$hasAllBrands ? 'disabled' : '' ?>>
                    <div>
                        <span class="brand-tag" style="background: linear-gradient(90deg, #c8351c 0%, #2563eb 50%, #27500A 100%); color: #fff; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 600;">
                            ✦ <?= t('redemptions.all_brands') ?>
                        </span>
                        <div style="font-family: var(--font-display); font-size: 20px; font-weight: 500; margin-top: 6px;">
                            <?= number_format($allBrandsTotal) ?>
                        </div>
                        <div class="muted-text" style="font-size: 11px;"><?= t('redemptions.active_pts_lbl') ?></div>
                        <?php if ($soonestLot && $soonestLot['expires_at']): ?>
                            <?php
                                $daysLeft = (int)($soonestLot['days_to_expiry'] ?? 0);
                                $urgent = $daysLeft <= 30;
                            ?>
                            <div style="margin-top: 8px; font-size: 11px; color: <?= $urgent ? '#c8351c' : 'var(--ink-mute)' ?>; font-weight: <?= $urgent ? '600' : '400' ?>;">
                                ⏳ <?= t('redemptions.next_expiry_hint') ?>:
                                <strong><?= e($soonestLot['brand_name']) ?></strong>
                                <?= format_date_loc($soonestLot['expires_at']) ?>
                                <?php if ($daysLeft <= 90): ?>
                                    (<?= $daysLeft ?> <?= t('common.days') ?>)
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($hasAllBrands): ?>
                            <div style="margin-top: 6px; font-size: 10px; color: var(--ink-mute); line-height: 1.4;">
                                <?= t('redemptions.all_brands_hint') ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </label>
            </div>
        </div>
    </div>

    <!-- Step 3 — Lot picker (FIFO with manual override) -->
    <div class="panel" id="lotPickerPanel" style="display: none;">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('redemptions.step_3_title') ?></h2>
            <span class="muted-text" id="lotPickerSubtitle"><?= t('redemptions.step_3_sub_auto') ?></span>
        </div>
        <div class="panel-body">
            <div style="display: flex; gap: 10px; margin-bottom: 14px; flex-wrap: wrap;">
                <button type="button" id="autoFifoBtn" class="btn btn-ghost btn-sm"><?= t('redemptions.auto_fifo') ?></button>
                <button type="button" id="manualBtn" class="btn btn-ghost btn-sm"><?= t('redemptions.manual_selection') ?></button>
                <span id="modeIndicator" class="muted-text" style="margin-left: auto; font-size: 12px; align-self: center;"><?= t('redemptions.mode_label') ?> <strong id="modeText"><?= t('redemptions.mode_auto') ?></strong></span>
            </div>

            <div id="lotList"></div>

            <div id="lotSummary" style="margin-top: 14px; padding: 12px 16px; background: var(--surface-2); border-radius: 8px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
                <div>
                    <div class="muted-text" style="font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase;"><?= t('redemptions.selected_total') ?></div>
                    <div id="selectedTotal" style="font-family: var(--font-display); font-size: 22px; font-weight: 500;">—</div>
                </div>
                <div>
                    <div class="muted-text" style="font-size: 11px; letter-spacing: 0.08em; text-transform: uppercase;"><?= t('redemptions.required_total') ?></div>
                    <div id="requiredTotal" style="font-family: var(--font-display); font-size: 22px; font-weight: 500;">—</div>
                </div>
                <div id="lotMatchBadge"></div>
            </div>
        </div>
    </div>

    <!-- Step 4 — Recipient (staff only) -->
    <?php if (!$isCustomer): ?>
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('redemptions.step_4_title') ?></h2>
        </div>
        <div class="panel-body">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 18px;">
                <label class="brand-option">
                    <input type="radio" name="redeem_for" value="self" checked>
                    <div>
                        <strong><?= t('redemptions.for_self', ['name' => e($customer['name'])]) ?></strong>
                        <p class="muted-text" style="margin: 4px 0 0; font-size: 12px;"><?= t('redemptions.for_self_sub') ?></p>
                    </div>
                </label>
                <label class="brand-option">
                    <input type="radio" name="redeem_for" value="other">
                    <div>
                        <strong><?= t('redemptions.for_other') ?></strong>
                        <p class="muted-text" style="margin: 4px 0 0; font-size: 12px;"><?= t('redemptions.for_other_sub') ?></p>
                    </div>
                </label>
            </div>

            <div id="recipientFields" style="display: none; padding: 18px; background: var(--surface-2); border-radius: 8px; border: 1px solid var(--line);">
                <p style="margin: 0 0 14px; font-weight: 600; font-size: 13px; color: var(--ink);"><?= t('redemptions.recipient_details') ?></p>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label"><?= t('redemptions.recipient_name') ?></label>
                        <input type="text" name="recipient_name" class="form-input" maxlength="180">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= t('redemptions.recipient_phone') ?></label>
                        <input type="text" name="recipient_phone" class="form-input" maxlength="40">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label"><?= t('redemptions.recipient_email') ?></label>
                        <input type="email" name="recipient_email" class="form-input" maxlength="160">
                    </div>
                    <div class="form-group">
                        <label class="form-label"><?= t('redemptions.recipient_license') ?></label>
                        <input type="text" name="recipient_license" class="form-input" maxlength="120">
                    </div>
                </div>
            </div>

            <div class="form-group" style="margin-top: 18px;">
                <label class="form-label"><?= t('common.notes') ?></label>
                <textarea name="notes" class="form-input" rows="2" placeholder="<?= t('redemptions.staff_notes_ph') ?>"></textarea>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div id="pastEventWarning" class="flash warn" style="display: none; margin-bottom: 0;">
        <span>⚠ <strong>Late Registration — Past Event.</strong> You are creating a backdated redemption for an event that has already ended. This is only allowed for customers who were unable to redeem at the time. Please ensure this is authorised.</span>
    </div>

    <div id="submitPanel" class="panel" style="display: none; background: var(--success-bg); border-color: var(--success);">
        <div class="panel-body">
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
                <div>
                    <p style="margin: 0; font-weight: 600; font-size: 15px;"><?= t('redemptions.ready') ?></p>
                    <p class="muted-text" style="margin: 4px 0 0; font-size: 13px;" id="summaryText">—</p>
                </div>
                <button type="submit" class="btn btn-primary"><?= t('redemptions.confirm_redemption') ?></button>
            </div>
        </div>
    </div>

    <div id="insufficientWarning" class="flash error" style="display: none;">
        <span><?= t_raw('redemptions.not_enough') ?> <span id="insufficientText"></span></span>
    </div>
</form>

<style>
.event-picker, .brand-picker {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
    gap: 12px;
}
.event-option, .brand-option {
    display: block;
    padding: 16px;
    border: 1px solid var(--line);
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.15s;
    background: var(--surface);
    position: relative;
}
.event-option:hover:not(.is-disabled),
.brand-option:hover:not(.is-disabled) {
    border-color: var(--brand);
    background: var(--brand-soft);
}
.event-option:has(input:checked),
.brand-option:has(input:checked) {
    border-color: var(--brand);
    background: var(--brand-soft);
    box-shadow: 0 0 0 2px var(--brand-soft);
}
.event-option input, .brand-option input { position: absolute; opacity: 0; }
.event-option.is-disabled, .brand-option.is-disabled { opacity: 0.5; cursor: not-allowed; }
.event-option-past { border-style: dashed; background: #fafaf8; }
.event-option-past:hover:not(.is-disabled) { border-color: #c8a87a; background: #fdf6ec; }
.event-option-past:has(input:checked) { border-color: #c8a87a; background: #fdf6ec; box-shadow: 0 0 0 2px #fdf6ec; }

.lot-row {
    display: flex; align-items: center; gap: 12px;
    padding: 12px 14px;
    border: 1px solid var(--line);
    border-radius: 8px;
    margin-bottom: 8px;
    background: var(--surface);
    transition: all 0.15s;
}
.lot-row.is-urgent { background: #fef0ed; border-color: #f0b8ad; }
.lot-row.is-soon   { background: #fdf7e8; border-color: #ead9b3; }
.lot-row.is-selected { box-shadow: 0 0 0 2px var(--brand-soft); border-color: var(--brand); }

.lot-row .lot-info { flex: 1; min-width: 0; }
.lot-row .lot-info-top {
    display: flex; justify-content: space-between; gap: 8px;
    font-size: 14px; font-weight: 500;
}
.lot-row .lot-info-bottom {
    display: flex; justify-content: space-between; gap: 8px;
    font-size: 12px; color: var(--ink-mute); margin-top: 2px;
}
.lot-row .lot-input {
    width: 100px;
    text-align: right;
    padding: 6px 8px;
    border: 1px solid var(--line);
    border-radius: 5px;
    font-family: var(--font-mono); font-size: 13px;
    background: var(--surface);
}
.lot-row .lot-input:disabled { background: var(--line-soft); color: var(--ink-mute); }
.lot-row .lot-checkbox { width: 18px; height: 18px; accent-color: var(--brand); }

.lot-pill { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; }
.lot-pill-urgent { background: #fce0d8; color: #8a3829; }
.lot-pill-soon   { background: #fbf0d6; color: #6b4d10; }
.lot-pill-ok     { background: var(--success-bg); color: var(--success); }
</style>

<script>
(function() {
    const lotsByBrand = <?= json_encode($lotsByBrand) ?>;
    const locale = document.documentElement.getAttribute('lang') || 'en';

    // Translation strings injected from PHP — reads current locale
    const STR = {
        autoSubtitle:   <?= json_encode(t('redemptions.step_3_sub_auto')) ?>,
        manualSubtitle: <?= json_encode(t('redemptions.step_3_sub_manual')) ?>,
        modeAuto:       <?= json_encode(t('redemptions.mode_auto')) ?>,
        modeManual:     <?= json_encode(t('redemptions.mode_manual')) ?>,
        ptsShort:       <?= json_encode(t('redemptions.pts_short')) ?>,
        matches:        <?= json_encode(t('redemptions.matches_ok')) ?>,
        earned:         <?= json_encode(t('common.earned_at')) ?>,    // ":date" placeholder
        expires:        <?= json_encode(t('common.expires_at')) ?>,
        neverExpires:   <?= json_encode(t('common.never_expires')) ?>,
        expiresInDays:  <?= json_encode(t('common.expires_in_days')) ?>, // ":days"
        pointsAvail:    <?= json_encode(t('redemptions.points_avail')) ?>, // ":n"
        notEnoughMsg:   <?= json_encode(t('redemptions.not_enough_msg')) ?>, // :need :brand :have
        summaryMsg:     <?= json_encode(t('redemptions.summary_msg')) ?>, // :points :brand :n :event
        shortN:         <?= json_encode(t('redemptions.short_n')) ?>,
        overByN:        <?= json_encode(t('redemptions.over_by_n')) ?>,
    };

    function applyVars(template, vars) {
        let out = template;
        for (const k in vars) out = out.replace(new RegExp(':' + k, 'g'), vars[k]);
        return out;
    }

    function fmtDate(dateStr) {
        if (!dateStr) return '—';
        const d = new Date(dateStr);
        if (locale === 'th') {
            const months = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
            return d.getDate() + ' ' + months[d.getMonth()] + ' ' + (d.getFullYear() + 543);
        }
        return d.toLocaleDateString('en-GB', {day:'numeric',month:'short',year:'numeric'});
    }

    const form = document.getElementById('redeemForm');
    const lotPickerPanel = document.getElementById('lotPickerPanel');
    const lotList = document.getElementById('lotList');
    const submitPanel = document.getElementById('submitPanel');
    const insufficient = document.getElementById('insufficientWarning');
    const insufficientText = document.getElementById('insufficientText');
    const summaryText = document.getElementById('summaryText');
    const selectedTotalEl = document.getElementById('selectedTotal');
    const requiredTotalEl = document.getElementById('requiredTotal');
    const lotMatchBadge = document.getElementById('lotMatchBadge');
    const autoBtn = document.getElementById('autoFifoBtn');
    const manualBtn = document.getElementById('manualBtn');
    const modeText = document.getElementById('modeText');
    const subtitle = document.getElementById('lotPickerSubtitle');
    const recipientFields = document.getElementById('recipientFields');
    const recipientNameInput = recipientFields ? recipientFields.querySelector('input[name="recipient_name"]') : null;

    let mode = 'auto';

    function fmt(n) { return Number(n).toLocaleString(undefined, {maximumFractionDigits: 0}); }

    function getRequired() {
        const ev = form.querySelector('input[name="event_id"]:checked');
        const qty = parseInt(document.getElementById('quantityInput').value, 10) || 1;
        if (!ev) return 0;
        return parseFloat(ev.dataset.cost) * qty;
    }

    function getCurrentBrandLots() {
        const br = form.querySelector('input[name="brand_id"]:checked');
        if (!br) return [];
        const isAllBrands = br.dataset.brandMode === 'all' || br.value === '0';
        if (isAllBrands) {
            // Merge all lots from all brands, sorted by expiry (soonest first)
            let all = [];
            for (const bid in lotsByBrand) {
                all = all.concat(lotsByBrand[bid]);
            }
            all.sort((a, b) => {
                const ax = a.expires_at || '9999-12-31';
                const bx = b.expires_at || '9999-12-31';
                return ax.localeCompare(bx);
            });
            return all;
        }
        const bid = parseInt(br.value, 10);
        return lotsByBrand[bid] || [];
    }

    function renderLots() {
        const lots = getCurrentBrandLots();
        const required = getRequired();

        if (lots.length === 0 || !required) {
            lotPickerPanel.style.display = 'none';
            return;
        }

        lotPickerPanel.style.display = '';

        const sorted = [...lots].sort((a, b) => {
            const ax = a.expires_at || '9999-12-31';
            const bx = b.expires_at || '9999-12-31';
            return ax.localeCompare(bx);
        });

        const picks = {};
        if (mode === 'auto') {
            let remaining = required;
            for (const lot of sorted) {
                if (remaining <= 0) break;
                const take = Math.min(remaining, parseFloat(lot.available_points));
                if (take > 0) {
                    picks[lot.id] = take;
                    remaining -= take;
                }
            }
        }

        lotList.innerHTML = sorted.map(lot => {
            const days = lot.days_to_expiry !== null ? parseInt(lot.days_to_expiry, 10) : null;
            const urgent = days !== null && days <= 30;
            const soon = days !== null && days > 30 && days <= 90;
            const rowClass = urgent ? 'is-urgent' : (soon ? 'is-soon' : '');

            const earnedStr  = applyVars(STR.earned,  {date: fmtDate(lot.earned_at)});
            const expiresStr = lot.expires_at ? applyVars(STR.expires, {date: fmtDate(lot.expires_at)}) : STR.neverExpires;
            const expiryLabel = days !== null
                ? applyVars(STR.expiresInDays, {days: days}) + (urgent ? ' ⚠' : '')
                : STR.neverExpires;
            const availLabel = applyVars(STR.pointsAvail, {n: fmt(lot.available_points)});

            const initialValue = picks[lot.id] || 0;
            const isSelected = initialValue > 0;
            const isManual = mode === 'manual';

            return `
                <div class="lot-row ${rowClass} ${isSelected ? 'is-selected' : ''}" data-lot-id="${lot.id}" data-available="${lot.available_points}">
                    <input type="checkbox" class="lot-checkbox" ${isSelected ? 'checked' : ''} ${!isManual ? 'disabled' : ''}>
                    <div class="lot-info">
                        <div class="lot-info-top">
                            <span>${availLabel}</span>
                            <span class="${urgent ? 'lot-pill lot-pill-urgent' : (soon ? 'lot-pill lot-pill-soon' : 'lot-pill lot-pill-ok')}">${expiryLabel}</span>
                        </div>
                        <div class="lot-info-bottom">
                            <span>${earnedStr}</span>
                            <span>${expiresStr}</span>
                        </div>
                    </div>
                    <input type="number" name="lots[${lot.id}]" class="lot-input"
                           value="${initialValue}" min="0" max="${lot.available_points}" step="1"
                           ${!isManual ? 'readonly' : ''} ${initialValue === 0 ? 'data-zero="1"' : ''}>
                </div>
            `;
        }).join('');

        if (mode === 'manual') {
            lotList.querySelectorAll('.lot-row').forEach(row => {
                const checkbox = row.querySelector('.lot-checkbox');
                const input = row.querySelector('.lot-input');
                const max = parseFloat(row.dataset.available);

                checkbox.addEventListener('change', () => {
                    if (checkbox.checked) {
                        const stillNeeded = getRequired() - currentSelectedTotal({ excludeLot: row.dataset.lotId });
                        input.value = Math.min(Math.max(stillNeeded, 0), max).toString();
                    } else {
                        input.value = '0';
                    }
                    row.classList.toggle('is-selected', parseFloat(input.value) > 0);
                    updateSummary();
                });

                input.addEventListener('input', () => {
                    let v = parseFloat(input.value) || 0;
                    if (v < 0) v = 0;
                    if (v > max) v = max;
                    input.value = v.toString();
                    checkbox.checked = v > 0;
                    row.classList.toggle('is-selected', v > 0);
                    updateSummary();
                });
            });
        }

        updateSummary();
    }

    function currentSelectedTotal(opts = {}) {
        let sum = 0;
        lotList.querySelectorAll('.lot-input').forEach(inp => {
            if (opts.excludeLot && inp.name === `lots[${opts.excludeLot}]`) return;
            sum += parseFloat(inp.value) || 0;
        });
        return sum;
    }

    function updateSummary() {
        const required = getRequired();
        const selected = currentSelectedTotal();
        const ev = form.querySelector('input[name="event_id"]:checked');
        const br = form.querySelector('input[name="brand_id"]:checked');

        if (!ev || !br) {
            submitPanel.style.display = 'none';
            insufficient.style.display = 'none';
            return;
        }

        selectedTotalEl.textContent = fmt(selected) + ' ' + STR.ptsShort;
        requiredTotalEl.textContent = fmt(required) + ' ' + STR.ptsShort;

        const balance = parseFloat(br.dataset.balance);

        if (required > balance) {
            insufficient.style.display = '';
            insufficientText.textContent = applyVars(STR.notEnoughMsg, {
                need: fmt(required), brand: br.dataset.name, have: fmt(balance)
            });
            submitPanel.style.display = 'none';
            lotMatchBadge.innerHTML = '';
            return;
        }
        insufficient.style.display = 'none';

        const matches = Math.abs(selected - required) < 0.01;
        if (matches) {
            lotMatchBadge.innerHTML = '<span class="status-badge badge-active">' + STR.matches + '</span>';
            submitPanel.style.display = '';
            const nLots = Array.from(lotList.querySelectorAll('.lot-input')).filter(i => parseFloat(i.value) > 0).length;
            summaryText.textContent = applyVars(STR.summaryMsg, {
                points: fmt(required), brand: br.dataset.name, n: nLots, event: ev.dataset.name
            });
        } else if (selected < required) {
            lotMatchBadge.innerHTML = '<span class="status-badge badge-warn">' + applyVars(STR.shortN, {n: fmt(required - selected)}) + '</span>';
            submitPanel.style.display = 'none';
        } else {
            lotMatchBadge.innerHTML = '<span class="status-badge badge-expired">' + applyVars(STR.overByN, {n: fmt(selected - required)}) + '</span>';
            submitPanel.style.display = 'none';
        }
    }

    function setMode(newMode) {
        mode = newMode;
        modeText.textContent = newMode === 'auto' ? STR.modeAuto : STR.modeManual;
        subtitle.textContent = newMode === 'auto' ? STR.autoSubtitle : STR.manualSubtitle;
        autoBtn.classList.toggle('btn-primary', newMode === 'auto');
        autoBtn.classList.toggle('btn-ghost', newMode !== 'auto');
        manualBtn.classList.toggle('btn-primary', newMode === 'manual');
        manualBtn.classList.toggle('btn-ghost', newMode !== 'manual');
        renderLots();
    }

    autoBtn.addEventListener('click', () => setMode('auto'));
    manualBtn.addEventListener('click', () => setMode('manual'));

    function toggleRecipientFields() {
        if (!recipientFields) return;
        const radio = form.querySelector('input[name="redeem_for"]:checked');
        const isOther = radio && radio.value === 'other';
        recipientFields.style.display = isOther ? '' : 'none';
        if (recipientNameInput) recipientNameInput.required = isOther;
    }

    form.addEventListener('change', (e) => {
        if (e.target.name === 'event_id' || e.target.name === 'brand_id' || e.target.name === 'redeem_for') {
            renderLots();
            toggleRecipientFields();
            // Show past event warning if a past event is selected
            if (e.target.name === 'event_id') {
                const pastWarning = document.getElementById('pastEventWarning');
                if (pastWarning) {
                    pastWarning.style.display = e.target.dataset.isPast === '1' ? '' : 'none';
                }
            }
        }
    });
    document.getElementById('quantityInput').addEventListener('input', renderLots);

    setMode('auto');
    toggleRecipientFields();
})();
</script>

<?php endif; ?>

<?php View::endSection(); ?>