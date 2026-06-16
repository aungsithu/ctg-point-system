<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('settings.crumb') ?></p>
        <h1 class="page-title"><?= t('settings.page_title') ?></h1>
        <p class="page-sub"><?= t('settings.page_sub') ?></p>
    </div>
</div>

<?php
    $expiryMonths  = (int)($settings['point_expiry_months']['value'] ?? 12);
    $expiryEnabled = ($settings['point_expiry_enabled']['value'] ?? '1') === '1';
?>

<div class="settings-grid">
    <!-- Left: the form -->
    <div class="panel form-panel" style="max-width: none;">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('settings.point_expiry') ?></h2>
        </div>
        <div class="panel-body">
            <form method="POST" action="<?= url('/settings') ?>">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" name="point_expiry_enabled" value="1"
                               <?= $expiryEnabled ? 'checked' : '' ?>
                               id="expiryEnabled">
                        <span><strong><?= t('settings.enable_expiry') ?></strong></span>
                    </label>
                    <p class="form-hint"><?= t('settings.never_expire_hint') ?></p>
                </div>

                <div class="form-group" id="expiryDurationWrap">
                    <label class="form-label" for="point_expiry_months"><?= t('settings.expire_after') ?></label>
                    <div class="duration-picker">
                        <?php foreach ([3, 6, 12, 24] as $preset): ?>
                            <button type="button"
                                    class="duration-chip <?= $expiryMonths === $preset ? 'is-active' : '' ?>"
                                    data-months="<?= $preset ?>">
                                <?= t('settings.months_n', ['n' => $preset]) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px; margin-top: 12px;">
                        <input type="number" name="point_expiry_months" id="point_expiry_months"
                               class="form-input" style="max-width: 120px;"
                               value="<?= e($expiryMonths) ?>" min="1" max="120" required>
                        <span class="muted-text"><?= t('settings.months_from_earned') ?></span>
                    </div>
                    <p class="form-hint">
                        <?= t_raw('settings.example_msg', [
                            'today'  => format_date_loc(date('Y-m-d')),
                            'future' => '<span id="examplePreview">' . format_date_loc(date('Y-m-d', strtotime("+{$expiryMonths} months"))) . '</span>'
                        ]) ?>
                    </p>
                </div>

                <div class="form-divider"><span><?= t('settings.apply_existing') ?></span></div>

                <div class="form-group">
                    <label class="form-checkbox">
                        <input type="checkbox" name="recalculate_existing" value="1">
                        <span><?= t('settings.recalc_label') ?></span>
                    </label>
                    <p class="form-hint">
                        <?= t_raw('settings.recalc_hint') ?>
                    </p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= t('settings.save_settings') ?></button>
                </div>
            </form>
        </div>
    </div>

    <!-- Right: stats panel -->
    <div class="panel">
        <div class="panel-head">
            <h2 class="panel-title"><?= t('settings.current_state') ?></h2>
        </div>
        <div class="panel-body">
            <div class="state-row">
                <span class="state-label"><?= t('settings.total_earn_tx') ?></span>
                <span class="state-value"><?= number_format($stats['total_transactions'] ?? 0) ?></span>
            </div>
            <div class="state-row">
                <span class="state-label state-active"><?= t('settings.state_active') ?></span>
                <span class="state-value"><?= number_format($stats['active'] ?? 0) ?></span>
            </div>
            <div class="state-row">
                <span class="state-label state-expired"><?= t('settings.state_expired') ?></span>
                <span class="state-value"><?= number_format($stats['expired'] ?? 0) ?></span>
            </div>
            <div class="state-row">
                <span class="state-label state-never"><?= t('settings.state_never') ?></span>
                <span class="state-value"><?= number_format($stats['never_expire'] ?? 0) ?></span>
            </div>

            <?php if (!empty($settings['point_expiry_months']['updated_at'])): ?>
                <div class="state-meta">
                    <?= t('settings.last_updated_at', ['date' => format_date_loc($settings['point_expiry_months']['updated_at']) . ', ' . date('H:i', strtotime($settings['point_expiry_months']['updated_at']))]) ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.settings-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 24px;
    align-items: start;
}
@media (max-width: 980px) {
    .settings-grid { grid-template-columns: 1fr; }
}
.duration-picker {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.duration-chip {
    padding: 8px 16px;
    border: 1px solid var(--line);
    background: var(--surface);
    border-radius: 999px;
    font-size: 13px;
    color: var(--ink-soft);
    cursor: pointer;
    transition: all 0.15s;
    font-family: inherit;
    font-weight: 500;
}
.duration-chip:hover {
    border-color: var(--brand);
    color: var(--brand-dk);
}
.duration-chip.is-active {
    background: var(--brand);
    color: #fff;
    border-color: var(--brand);
}
.state-row {
    display: flex;
    justify-content: space-between;
    padding: 10px 0;
    border-bottom: 1px solid var(--line-soft);
    font-size: 14px;
}
.state-row:last-of-type { border-bottom: none; }
.state-label { color: var(--ink-soft); }
.state-value { color: var(--ink); font-weight: 600; font-variant-numeric: tabular-nums; }
.state-active  { color: var(--success); }
.state-expired { color: var(--danger); }
.state-never   { color: var(--ink-mute); }
.state-meta {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid var(--line-soft);
    color: var(--ink-mute);
    font-size: 12px;
}
</style>

<script>
(function() {
    var input  = document.getElementById('point_expiry_months');
    var preview = document.getElementById('examplePreview');
    var chips  = document.querySelectorAll('.duration-chip');
    var enabled = document.getElementById('expiryEnabled');
    var wrap = document.getElementById('expiryDurationWrap');
    var locale = document.documentElement.getAttribute('lang') || 'en';

    function updatePreview() {
        var months = parseInt(input.value, 10) || 12;
        var d = new Date();
        d.setMonth(d.getMonth() + months);
        // Format date in matching locale
        if (locale === 'th') {
            var thaiMonths = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
            preview.textContent = d.getDate() + ' ' + thaiMonths[d.getMonth()] + ' ' + (d.getFullYear() + 543);
        } else {
            preview.textContent = d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' });
        }

        // sync chip active state
        chips.forEach(function(c) {
            c.classList.toggle('is-active', parseInt(c.dataset.months, 10) === months);
        });
    }

    function updateEnabledState() {
        wrap.style.opacity = enabled.checked ? '1' : '0.4';
        wrap.style.pointerEvents = enabled.checked ? 'auto' : 'none';
    }

    chips.forEach(function(c) {
        c.addEventListener('click', function() {
            input.value = c.dataset.months;
            updatePreview();
        });
    });
    input.addEventListener('input', updatePreview);
    enabled.addEventListener('change', updateEnabledState);
    updateEnabledState();
})();
</script>

<?php if (($dangerCounts !== null) && (auth()['role'] ?? '') === 'superadmin'): ?>
<!-- ═══════════════════════════════════════════════════════════════════
     DANGER ZONE — superadmin only
     ═══════════════════════════════════════════════════════════════════ -->
<div class="panel" style="margin-top: 32px; border: 2px solid #e03a20; border-radius: 12px;">
    <div class="panel-head" style="background: #fdf0ed; border-bottom: 1px solid #f7c1b0;">
        <div>
            <h2 class="panel-title" style="color: #8a1c0a;">⚠ Danger Zone</h2>
            <p class="muted-text" style="margin: 4px 0 0; font-size: 13px; color: #a03020;">
                Superadmin only — these actions cannot be undone.
            </p>
        </div>
    </div>
    <div class="panel-body">

        <!-- Current data counts -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 12px; margin-bottom: 28px;">
            <?php
            $dangerStats = [
                'customers'    => ['label' => 'Customers',       'count' => $dangerCounts['customers']],
                'transactions' => ['label' => 'Transactions',    'count' => $dangerCounts['transactions']],
                'redemptions'  => ['label' => 'Redemptions',     'count' => $dangerCounts['redemptions']],
                'batches'      => ['label' => 'Import Batches',  'count' => $dangerCounts['batches']],
                'users'        => ['label' => 'Other Users',     'count' => $dangerCounts['other_users']],
            ];
            foreach ($dangerStats as $key => $item): ?>
            <div style="background: <?= $item['count'] > 0 ? '#fdf0ed' : 'var(--surface-2)' ?>; border: 1px solid <?= $item['count'] > 0 ? '#f0b8ad' : 'var(--line)' ?>; border-radius: 8px; padding: 12px 14px; text-align: center;">
                <div style="font-size: 26px; font-weight: 600; color: <?= $item['count'] > 0 ? '#8a1c0a' : 'var(--ink-mute)' ?>; font-variant-numeric: tabular-nums;">
                    <?= number_format((int)$item['count']) ?>
                </div>
                <div style="font-size: 11px; color: var(--ink-mute); margin-top: 2px; text-transform: uppercase; letter-spacing: 0.06em;">
                    <?= e($item['label']) ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <!-- Selective wipe action -->
        <div style="background: #fdf0ed; border: 1px solid #f0b8ad; border-radius: 10px; padding: 20px 22px;">
            <h3 style="margin: 0 0 4px; font-size: 15px; color: #8a1c0a;">Selective data wipe</h3>
            <p style="margin: 0 0 18px; font-size: 13px; color: #6a2010; line-height: 1.6;">
                Choose exactly which data to delete. <strong>Brands, HEAT Events, and app settings are always preserved.</strong>
                Dependencies are enforced automatically — wiping customers will also wipe their transactions, redemptions, and import batches.
            </p>

            <form method="POST" action="<?= url('/settings/wipe') ?>" id="wipeForm">
                <?= csrf_field() ?>

                <!-- Checkboxes -->
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 10px; margin-bottom: 20px;">
                    <?php
                    $wipeOptions = [
                        ['key' => 'wipe_redemptions',  'label' => 'Redemptions',               'sub' => 'All redemption records & lot consumption rows',     'count' => $dangerCounts['redemptions']],
                        ['key' => 'wipe_transactions', 'label' => 'Point Transactions',         'sub' => 'All earned & redeemed point transaction rows',       'count' => $dangerCounts['transactions']],
                        ['key' => 'wipe_batches',      'label' => 'Import Batches',             'sub' => 'All CSV import batch records',                       'count' => $dangerCounts['batches']],
                        ['key' => 'wipe_customers',    'label' => 'Customers',                  'sub' => 'All clinics/hospitals — also forces above 3',        'count' => $dangerCounts['customers']],
                        ['key' => 'wipe_users',        'label' => 'Non-superadmin Users',       'sub' => 'Removes all admin/staff/user accounts',              'count' => $dangerCounts['other_users']],
                        ['key' => 'wipe_logs',         'label' => 'Activity Logs',              'sub' => 'Clears the audit log',                               'count' => null],
                    ];
                    foreach ($wipeOptions as $opt): ?>
                    <label class="wipe-option" id="opt-<?= $opt['key'] ?>">
                        <input type="checkbox" name="<?= $opt['key'] ?>" value="1"
                               class="wipe-checkbox" data-key="<?= $opt['key'] ?>"
                               style="width:16px;height:16px;accent-color:#c8351c;margin-top:2px;flex-shrink:0;">
                        <div style="flex:1;">
                            <div style="font-weight:600;font-size:13px;color:#8a1c0a;display:flex;align-items:center;gap:8px;">
                                <?= e($opt['label']) ?>
                                <?php if ($opt['count'] !== null): ?>
                                    <span style="font-size:11px;font-weight:500;background:rgba(200,53,28,0.12);color:#8a1c0a;padding:1px 7px;border-radius:999px;">
                                        <?= number_format((int)$opt['count']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div style="font-size:11px;color:#a03020;margin-top:2px;line-height:1.4;"><?= e($opt['sub']) ?></div>
                        </div>
                    </label>
                    <?php endforeach; ?>
                </div>

                <!-- Dependency notice -->
                <div id="depNotice" style="display:none;margin-bottom:16px;padding:10px 14px;background:#fff3cd;border:1px solid #f5d87a;border-radius:7px;font-size:12px;color:#7a5c00;">
                    ⚠ <span id="depText"></span>
                </div>

                <!-- Confirm phrase + submit -->
                <div style="border-top:1px solid #f0b8ad;padding-top:18px;margin-top:4px;">
                    <div id="selectedSummary" style="margin-bottom:12px;font-size:13px;color:#6a2010;min-height:18px;"></div>
                    <div style="display: flex; gap: 12px; align-items: flex-end; flex-wrap: wrap;">
                        <div style="flex: 1; min-width: 240px;">
                            <label style="display: block; font-size: 12px; font-weight: 600; color: #8a1c0a; margin-bottom: 6px; text-transform: uppercase; letter-spacing: 0.08em;">
                                Type <code style="background: rgba(0,0,0,0.08); padding: 2px 6px; border-radius: 4px;">WIPE ALL DATA</code> to confirm
                            </label>
                            <input type="text" name="wipe_confirm" id="wipeConfirm"
                                   class="form-input"
                                   placeholder="WIPE ALL DATA"
                                   autocomplete="off"
                                   style="border-color: #e0a090; background: #fff5f3;">
                        </div>
                        <button type="button" id="wipeTriggerBtn"
                                class="btn"
                                style="background:#c8351c;color:#fff;border:none;opacity:0.4;cursor:not-allowed;white-space:nowrap;"
                                disabled>
                            🗑 Wipe selected
                        </button>
                    </div>
                    <p style="margin: 10px 0 0; font-size: 12px; color: #8a6050;">
                        After wiping, import your new customer CSV from the Imports page.
                    </p>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
.wipe-option {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 14px;
    border: 1px solid #f0b8ad;
    border-radius: 8px;
    background: #fff8f6;
    cursor: pointer;
    transition: border-color 0.15s, background 0.15s;
    user-select: none;
}
.wipe-option:hover { border-color: #c8351c; background: #fff0ed; }
.wipe-option:has(input:checked) {
    border-color: #c8351c;
    background: #fde8e4;
    box-shadow: 0 0 0 2px rgba(200,53,28,0.15);
}
.wipe-option.is-forced { opacity: 0.7; cursor: default; }
.wipe-option input { cursor: pointer; }
</style>

<script>
(function() {
    var confirmInput = document.getElementById('wipeConfirm');
    var triggerBtn   = document.getElementById('wipeTriggerBtn');
    var wipeForm     = document.getElementById('wipeForm');
    var depNotice    = document.getElementById('depNotice');
    var depText      = document.getElementById('depText');
    var summary      = document.getElementById('selectedSummary');

    var deps = {
        wipe_customers:    ['wipe_redemptions','wipe_transactions','wipe_batches'],
        wipe_transactions: ['wipe_redemptions'],
    };

    function getCheckbox(key) {
        return document.querySelector('input[data-key="' + key + '"]');
    }

    function updateDependencies() {
        var forced = {};
        var depMessages = [];

        // Customers force transactions+redemptions+batches
        if (getCheckbox('wipe_customers').checked) {
            ['wipe_redemptions','wipe_transactions','wipe_batches'].forEach(function(k) { forced[k] = true; });
            depMessages.push('Wiping Customers forces Transactions, Redemptions & Import Batches to also be wiped.');
        }
        // Transactions force redemptions
        if (getCheckbox('wipe_transactions').checked) {
            forced['wipe_redemptions'] = true;
            if (!getCheckbox('wipe_customers').checked) {
                depMessages.push('Wiping Transactions forces Redemptions to also be wiped.');
            }
        }

        // Apply forced state
        ['wipe_redemptions','wipe_transactions','wipe_batches'].forEach(function(k) {
            var cb = getCheckbox(k);
            var lbl = document.getElementById('opt-' + k);
            if (forced[k]) {
                cb.checked = true;
                cb.disabled = true;
                lbl.classList.add('is-forced');
            } else {
                cb.disabled = false;
                lbl.classList.remove('is-forced');
            }
        });

        if (depMessages.length) {
            depText.textContent = depMessages.join(' ');
            depNotice.style.display = '';
        } else {
            depNotice.style.display = 'none';
        }

        updateSummary();
    }

    function updateSummary() {
        var labels = {
            wipe_redemptions:  'Redemptions',
            wipe_transactions: 'Point Transactions',
            wipe_batches:      'Import Batches',
            wipe_customers:    'Customers',
            wipe_users:        'Non-superadmin Users',
            wipe_logs:         'Activity Logs',
        };
        var selected = [];
        Object.keys(labels).forEach(function(k) {
            if (getCheckbox(k) && getCheckbox(k).checked) selected.push(labels[k]);
        });
        if (selected.length) {
            summary.textContent = 'Will delete: ' + selected.join(', ') + '.';
            summary.style.color = '#8a1c0a';
        } else {
            summary.textContent = 'No categories selected.';
            summary.style.color = '#a0a0a0';
        }
        updateButton();
    }

    function updateButton() {
        var anyChecked = !!document.querySelector('.wipe-checkbox:checked');
        var confirmed  = confirmInput.value === 'WIPE ALL DATA';
        var ready = anyChecked && confirmed;
        triggerBtn.disabled = !ready;
        triggerBtn.style.opacity = ready ? '1' : '0.4';
        triggerBtn.style.cursor  = ready ? 'pointer' : 'not-allowed';
    }

    document.querySelectorAll('.wipe-checkbox').forEach(function(cb) {
        cb.addEventListener('change', updateDependencies);
    });

    confirmInput.addEventListener('input', updateButton);

    triggerBtn.addEventListener('click', function() {
        if (confirmInput.value !== 'WIPE ALL DATA') return;
        var lines = ['⚠ FINAL WARNING\n\nThis will permanently delete:'];
        document.querySelectorAll('.wipe-checkbox:checked').forEach(function(cb) {
            lines.push('• ' + cb.closest('.wipe-option').querySelector('div > div:first-child').textContent.trim().split('\n')[0].trim());
        });
        lines.push('\nThis CANNOT be undone.\n\nAre you absolutely sure?');
        if (!confirm(lines.join('\n'))) return;
        wipeForm.submit();
    });

    updateSummary();
})();
</script>
<?php endif; ?>

<?php $this->endSection(); ?>
