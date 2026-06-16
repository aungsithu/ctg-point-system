<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');

// $grouped: [year => [category_slug => [event, ...]]]
krsort($grouped);  // newest year first
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('events.crumb') ?></p>
        <h1 class="page-title"><?= t('events.pricing_page_title') ?></h1>
        <p class="page-sub"><?= t('events.pricing_page_sub') ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/catalog') ?>" class="btn btn-ghost"><?= t('events.back_to_events') ?></a>
    </div>
</div>

<?php if (!empty($years)): ?>
<div class="toolbar mt-0" style="margin-bottom:16px;">
  <form method="get" action="<?= url('/catalog/pricing') ?>" class="filters" style="margin:0;">
    <div class="field">
      <label><?= t('events.pricing_filter_year') ?></label>
      <select name="year" onchange="this.form.submit()">
        <option value=""><?= t('events.pricing_filter_all') ?></option>
        <?php foreach ($years as $y): ?>
          <option value="<?= $y ?>" <?= ($selectedYear ?? null) == $y ? 'selected' : '' ?>><?= $y ?></option>
        <?php endforeach; ?>
      </select>
    </div>
  </form>
</div>
<?php endif; ?>

<?php if (empty($grouped)): ?>
    <div class="panel"><div class="panel-body">
        <div class="empty-state">
            <div class="icon">◈</div>
            <p><?= t('events.pricing_no_events') ?></p>
        </div>
    </div></div>
<?php else: ?>

<form method="POST" action="<?= url('/catalog/pricing') ?>" id="pricingForm">
    <?= csrf_field() ?>
    <?php if ($selectedYear): ?>
        <input type="hidden" name="year" value="<?= e($selectedYear) ?>">
    <?php endif; ?>

    <?php foreach ($grouped as $year => $byCat): ?>
    <div class="panel" style="margin-bottom: 18px;">
        <div class="panel-head">
            <h2 class="panel-title"><?= $year ?: t('common.unknown') ?></h2>
        </div>

        <?php foreach ($byCat as $catKey => $events): ?>
            <?php $catLabel = t('events.cat_' . $catKey); ?>
            <div class="pricing-cat-header">
                <span class="cat-label"><?= e($catLabel) ?></span>
                <span class="muted-text" style="font-size: 12px;"><?= count($events) ?> <?= t('events.th_event') ?></span>
            </div>

            <div class="pricing-table-wrap">
                <table class="pricing-table">
                    <thead>
                        <tr>
                            <th style="width: 40%;"><?= t('events.pricing_th_event') ?></th>
                            <th class="num" style="width: 90px;"><?= t('events.pricing_th_days') ?></th>
                            <th class="num" style="width: 150px;"><?= t('events.pricing_th_per_day') ?></th>
                            <th class="num" style="width: 140px;"><?= t('events.pricing_th_total') ?></th>
                            <th style="width: 180px;"><?= t('events.pricing_th_active') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($events as $ev):
                        $perDay = (float)($ev['points_per_day'] ?? 0);
                        $days   = max(1, (int)($ev['duration_days'] ?? 1));
                        $total  = $perDay * $days;
                    ?>
                        <tr class="pricing-row <?= $ev['is_active'] ? '' : 'is-inactive' ?>" data-event-id="<?= e($ev['id']) ?>">
                            <td>
                                <a href="<?= url('/catalog/' . $ev['id']) ?>" class="link"><?= e($ev['name']) ?></a>
                            </td>
                            <td class="num">
                                <input type="number"
                                       name="events[<?= e($ev['id']) ?>][duration_days]"
                                       value="<?= e($days) ?>"
                                       min="1" max="30" step="1"
                                       class="price-input price-days"
                                       data-row="<?= e($ev['id']) ?>">
                            </td>
                            <td class="num">
                                <input type="number"
                                       name="events[<?= e($ev['id']) ?>][points_per_day]"
                                       value="<?= e($perDay) ?>"
                                       min="0" step="100"
                                       class="price-input price-perday"
                                       data-row="<?= e($ev['id']) ?>">
                            </td>
                            <td class="num price-total" data-row="<?= e($ev['id']) ?>">
                                <strong><?= number_format($total) ?></strong>
                            </td>
                            <td>
                                <label class="toggle-pill">
                                    <input type="checkbox"
                                           name="events[<?= e($ev['id']) ?>][is_active]"
                                           value="1"
                                           <?= $ev['is_active'] ? 'checked' : '' ?>
                                           class="toggle-input"
                                           data-row="<?= e($ev['id']) ?>">
                                    <span class="toggle-track">
                                        <span class="toggle-knob"></span>
                                    </span>
                                    <span class="toggle-label-yes"><?= t('events.pricing_active_yes') ?></span>
                                    <span class="toggle-label-no"><?= t('events.pricing_active_no') ?></span>
                                </label>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>

    <div class="panel" style="position: sticky; bottom: 16px; z-index: 5;">
        <div class="panel-body" style="display: flex; justify-content: space-between; align-items: center; gap: 16px;">
            <p class="muted-text" style="margin: 0; font-size: 13px;" id="changeIndicator">
                &nbsp;
            </p>
            <button type="submit" class="btn btn-primary"><?= t('events.pricing_save_all') ?></button>
        </div>
    </div>
</form>

<?php endif; ?>

<style>
.pricing-cat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 20px;
    background: var(--surface-2, #faf8f3);
    border-bottom: 1px solid var(--line-soft, #ede8dd);
    border-top: 1px solid var(--line-soft, #ede8dd);
}
.pricing-cat-header .cat-label {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--ink-mute, #8a857f);
}
.pricing-table-wrap { overflow-x: auto; }
.pricing-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
}
.pricing-table th {
    text-align: left;
    padding: 10px 16px;
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--ink-mute, #8a857f);
    border-bottom: 1px solid var(--line, #e5e0d6);
    background: rgba(0,0,0,0.01);
}
.pricing-table th.num,
.pricing-table td.num { text-align: right; }
.pricing-table td {
    padding: 12px 16px;
    border-bottom: 1px solid var(--line-soft, #ede8dd);
    vertical-align: middle;
}
.pricing-table tbody tr:hover { background: rgba(0,0,0,0.02); }
.pricing-row.is-inactive a.link { opacity: 0.55; }

.price-input {
    width: 100%;
    max-width: 130px;
    padding: 7px 10px;
    border: 1px solid var(--line, #e5e0d6);
    border-radius: 6px;
    font-family: var(--font-mono, 'JetBrains Mono', monospace);
    font-size: 13px;
    text-align: right;
    background: var(--surface, #fff);
    font-variant-numeric: tabular-nums;
    transition: border-color 0.15s, box-shadow 0.15s;
}
.price-input:focus {
    border-color: var(--brand, #c8351c);
    outline: 0;
    box-shadow: 0 0 0 3px rgba(200, 53, 28, 0.1);
}
.price-input.is-changed {
    background: #fef9f7;
    border-color: #ead9b3;
}
.price-total {
    font-family: var(--font-display);
    font-size: 17px;
    color: var(--ink, #1a1817);
    font-variant-numeric: tabular-nums;
}
.price-total.is-changed strong { color: var(--brand-dk, #8a3a25); }

/* Toggle pill */
.toggle-pill {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
}
.toggle-pill .toggle-input { display: none; }
.toggle-track {
    display: inline-block;
    width: 38px;
    height: 22px;
    background: #d6d0c2;
    border-radius: 999px;
    position: relative;
    transition: background 0.2s;
    flex-shrink: 0;
}
.toggle-knob {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 18px;
    height: 18px;
    background: #fff;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    transition: transform 0.2s;
}
.toggle-input:checked + .toggle-track {
    background: var(--brand, #c8351c);
}
.toggle-input:checked + .toggle-track .toggle-knob {
    transform: translateX(16px);
}
.toggle-label-yes,
.toggle-label-no {
    font-size: 12px;
    color: var(--ink-soft, #4a4540);
}
.toggle-label-yes { display: none; }
.toggle-pill .toggle-input:checked ~ .toggle-label-yes { display: inline; }
.toggle-pill .toggle-input:checked ~ .toggle-label-no  { display: none; }
.toggle-pill .toggle-input:not(:checked) ~ .toggle-label-no { display: inline; color: var(--ink-mute, #8a857f); }
</style>

<script>
(function() {
    function fmt(n) { return Number(n).toLocaleString(undefined, { maximumFractionDigits: 0 }); }

    function recalcRow(rowId) {
        const daysInput   = document.querySelector('.price-days[data-row="' + rowId + '"]');
        const perdayInput = document.querySelector('.price-perday[data-row="' + rowId + '"]');
        const totalCell   = document.querySelector('.price-total[data-row="' + rowId + '"]');
        if (!daysInput || !perdayInput || !totalCell) return;

        const days   = Math.max(1, parseInt(daysInput.value, 10) || 1);
        const perday = Math.max(0, parseFloat(perdayInput.value) || 0);
        const total  = days * perday;

        totalCell.querySelector('strong').textContent = fmt(total);
    }

    // Capture initial values so we can mark changed inputs
    const initial = {};
    document.querySelectorAll('.price-input').forEach(function(inp) {
        initial[inp.name] = inp.value;
    });
    document.querySelectorAll('.toggle-input').forEach(function(inp) {
        initial[inp.name] = inp.checked ? '1' : '';
    });

    let changeCount = 0;
    const changeIndicator = document.getElementById('changeIndicator');

    function refreshChangeCount() {
        const changes = [];
        document.querySelectorAll('.price-input').forEach(function(inp) {
            if ((initial[inp.name] ?? '') !== inp.value) {
                changes.push(inp);
                inp.classList.add('is-changed');
            } else {
                inp.classList.remove('is-changed');
            }
        });
        document.querySelectorAll('.toggle-input').forEach(function(inp) {
            const cur = inp.checked ? '1' : '';
            if ((initial[inp.name] ?? '') !== cur) {
                changes.push(inp);
            }
        });

        changeCount = changes.length;
        if (changeCount === 0) {
            changeIndicator.innerHTML = '&nbsp;';
        } else {
            changeIndicator.textContent = changeCount + ' pending change' + (changeCount === 1 ? '' : 's');
        }
    }

    document.querySelectorAll('.price-input').forEach(function(inp) {
        inp.addEventListener('input', function() {
            recalcRow(this.dataset.row);
            refreshChangeCount();
        });
    });

    document.querySelectorAll('.toggle-input').forEach(function(inp) {
        inp.addEventListener('change', function() {
            this.closest('.pricing-row').classList.toggle('is-inactive', !this.checked);
            refreshChangeCount();
        });
    });

    // Warn if leaving with unsaved changes
    window.addEventListener('beforeunload', function(e) {
        if (changeCount > 0) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
    document.getElementById('pricingForm').addEventListener('submit', function() {
        // disable the beforeunload warning since user is saving
        changeCount = 0;
    });
})();
</script>

<?php View::endSection(); ?>