<?php
use App\Core\View;
View::extend('layouts.app');
$pageTitle = 'Imports';
$crumb = 'Data Movement';
$title = 'Imports — CTG Points';
View::section('content');
?>

<div class="toolbar mt-0" style="margin-bottom:16px;">
  <p class="muted" style="margin:0;flex:1;">Each import appends a new period of points — previous totals are preserved.</p>
  <a class="btn btn-ghost" href="<?= url('/payload/template') ?>">⬚ CSV Template</a>
  <?php if (can('imports.create')): ?>
    <a class="btn btn-primary" href="<?= url('/intake/new') ?>">+ New Import</a>
  <?php endif; ?>
</div>

<?php if (!$batches): ?>
  <div class="card"><div class="empty-state">
    <div class="icon">↧</div>
    <p>No imports yet. Upload your first CSV to get started.</p>
    <?php if (can('imports.create')): ?>
      <a class="btn btn-primary mt-2" href="<?= url('/intake/new') ?>">Start an import</a>
    <?php endif; ?>
  </div></div>
<?php else: ?>
<div class="tbl-wrap">
  <table class="tbl">
    <thead>
      <tr>
        <th>Batch</th>
        <th>Period</th>
        <th>Source File</th>
        <th class="num">Rows</th>
        <th class="num">Points</th>
        <th>Imported By</th>
        <th>Created</th>
        <th class="actions"></th>
      </tr>
    </thead>
    <tbody>
    <?php foreach ($batches as $b):
      $period = $b['period_month']
        ? thai_month((int)$b['period_month']) . ' ' . $b['period_year']
        : ($b['period_type'] === 'year' ? 'FY ' . $b['period_year'] : $b['period_year']);
    ?>
      <tr>
        <td><a href="<?= url('/intake/' . $b['id']) ?>"><?= e($b['batch_label']) ?></a></td>
        <td><span class="badge info"><?= e($period) ?></span></td>
        <td class="muted"><?= e($b['source_filename'] ?? '—') ?></td>
        <td class="num"><?= number_format((int)$b['total_rows']) ?></td>
        <td class="num"><?= number_format((float)$b['total_points_added']) ?></td>
        <td class="muted"><?= e($b['imported_by_name'] ?? '—') ?></td>
        <td class="muted"><?= format_datetime($b['created_at']) ?></td>
        <td class="actions">
          <a class="btn btn-ghost btn-sm" href="<?= url('/intake/' . $b['id']) ?>">Inspect</a>
          <?php if (auth() && (auth()['role'] ?? null) === 'superadmin'): ?>
            <form method="post" action="<?= url('/intake/' . $b['id'] . '/destroy') ?>"
                  id="rmform-<?= e($b['id']) ?>"
                  style="display:inline;margin:0;">
              <?= csrf_field() ?>
              <button type="button"
                      class="btn btn-danger btn-sm hp-remove-btn"
                      data-form-id="rmform-<?= e($b['id']) ?>"
                      data-batch-label="<?= e($b['batch_label']) ?>"
                      data-period="<?= e($period) ?>"
                      data-rows="<?= e((int)$b['total_rows']) ?>"
                      data-points="<?= e((float)$b['total_points_added']) ?>"
                      data-file="<?= e($b['source_filename'] ?? '—') ?>">Remove</button>
            </form>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<!-- ============ Custom remove confirmation modal ============ -->
<div id="hpRemoveModal" class="hp-modal-backdrop" hidden>
  <div class="hp-modal" role="dialog" aria-modal="true" aria-labelledby="hpModalTitle">
    <header class="hp-modal-head">
      <div class="hp-modal-icon">⚠</div>
      <div>
        <p class="hp-modal-eyebrow">Destructive action — superadmin only</p>
        <h2 id="hpModalTitle" class="hp-modal-title">Remove import batch?</h2>
      </div>
    </header>

    <div class="hp-modal-body">
      <p class="hp-modal-lead">You're about to permanently delete <strong id="hpBatchLabel"></strong>.</p>

      <dl class="hp-modal-summary">
        <dt>Period</dt><dd id="hpPeriod">—</dd>
        <dt>Source file</dt><dd id="hpFile">—</dd>
        <dt>Rows</dt><dd id="hpRows">—</dd>
        <dt>Total points</dt><dd id="hpPoints">—</dd>
      </dl>

      <div class="hp-modal-warning">
        <p style="margin:0 0 8px;font-weight:600;color:var(--ink);">This will permanently remove:</p>
        <ul style="margin:0;padding-left:18px;font-size:13px;color:var(--ink-soft);line-height:1.8;">
          <li><strong id="hpRowsDetail">—</strong> import transactions in this batch</li>
          <li>Any redemptions that used points from this batch</li>
          <li>Their consumption tracking + HEAT event slot bookings</li>
        </ul>
      </div>

      <p class="hp-modal-undo">This action <strong>cannot be undone</strong>.</p>
    </div>

    <footer class="hp-modal-foot">
      <button type="button" class="btn btn-ghost">Cancel</button>
      <button type="button" class="btn btn-danger" id="hpConfirmBtn">
        Yes, remove batch
      </button>
    </footer>
  </div>
</div>

<style>
.hp-modal-backdrop {
  position: fixed; inset: 0;
  background: rgba(20, 16, 12, 0.55);
  backdrop-filter: blur(2px);
  display: flex; align-items: center; justify-content: center;
  z-index: 9999; padding: 20px;
  animation: hpFadeIn 0.15s ease;
}
.hp-modal-backdrop[hidden] { display: none !important; }
@keyframes hpFadeIn { from { opacity: 0; } to { opacity: 1; } }
@keyframes hpSlideIn { from { transform: translateY(-20px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }

.hp-modal {
  background: var(--surface, #fff);
  border-radius: 14px;
  max-width: 520px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(20, 16, 12, 0.3), 0 4px 12px rgba(20, 16, 12, 0.1);
  overflow: hidden;
  animation: hpSlideIn 0.2s ease;
  border: 1px solid var(--line, #e5e0d6);
}

.hp-modal-head {
  display: flex; gap: 14px; align-items: flex-start;
  padding: 22px 24px 18px;
  border-bottom: 1px solid var(--line-soft, #ede8dd);
  background: linear-gradient(180deg, #fdf6f3 0%, var(--surface, #fff) 100%);
}
.hp-modal-icon {
  font-size: 24px;
  width: 44px; height: 44px;
  display: flex; align-items: center; justify-content: center;
  background: #fcebeb; color: #791f1f;
  border-radius: 50%;
  flex-shrink: 0;
}
.hp-modal-eyebrow {
  font-size: 10px; font-weight: 600;
  letter-spacing: 0.15em; text-transform: uppercase;
  color: #791f1f;
  margin: 0 0 4px;
}
.hp-modal-title {
  font-family: var(--font-display, Georgia, serif);
  font-size: 22px;
  font-weight: 500;
  margin: 0;
  letter-spacing: -0.01em;
  color: var(--ink, #1a1817);
  line-height: 1.2;
}

.hp-modal-body { padding: 22px 24px; }
.hp-modal-lead {
  margin: 0 0 18px;
  font-size: 14px;
  color: var(--ink-soft, #4a4540);
  line-height: 1.5;
}
.hp-modal-lead strong { color: var(--ink, #1a1817); }

.hp-modal-summary {
  display: grid;
  grid-template-columns: auto 1fr;
  gap: 8px 20px;
  margin: 0 0 18px;
  padding: 14px 16px;
  background: var(--surface-2, #faf8f3);
  border-radius: 8px;
  font-size: 13px;
}
.hp-modal-summary dt {
  font-weight: 500;
  color: var(--ink-mute, #8a857f);
  letter-spacing: 0.02em;
}
.hp-modal-summary dd {
  margin: 0;
  color: var(--ink, #1a1817);
  font-variant-numeric: tabular-nums;
  font-weight: 500;
}

.hp-modal-warning {
  background: #fef9f7;
  border: 1px solid #f5d4ca;
  border-radius: 8px;
  padding: 14px 16px;
  margin: 0 0 16px;
}

.hp-modal-undo {
  margin: 0;
  font-size: 13px;
  color: #791f1f;
  text-align: center;
  font-weight: 500;
}

.hp-modal-foot {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  padding: 16px 24px 20px;
  background: var(--surface-2, #faf8f3);
  border-top: 1px solid var(--line-soft, #ede8dd);
}

@media (max-width: 540px) {
  .hp-modal-head { padding: 18px 18px 14px; }
  .hp-modal-body { padding: 18px; }
  .hp-modal-foot { padding: 14px 18px; flex-direction: column-reverse; }
  .hp-modal-foot .btn { width: 100%; }
}
</style>

<script>
(function() {
  let pendingFormId = null;

  function openModal(opts) {
    pendingFormId = opts.formId;
    document.getElementById('hpBatchLabel').textContent = opts.batchLabel;
    document.getElementById('hpPeriod').textContent     = opts.period;
    document.getElementById('hpFile').textContent       = opts.file;
    document.getElementById('hpRows').textContent       = Number(opts.rows).toLocaleString();
    document.getElementById('hpPoints').textContent     = Number(opts.points).toLocaleString();
    document.getElementById('hpRowsDetail').textContent = Number(opts.rows).toLocaleString();

    const modal = document.getElementById('hpRemoveModal');
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.getElementById('hpConfirmBtn').focus(), 50);
  }

  function closeModal() {
    document.getElementById('hpRemoveModal').hidden = true;
    document.body.style.overflow = '';
    pendingFormId = null;
  }

  function doRemove() {
    if (!pendingFormId) return;
    const form = document.getElementById(pendingFormId);
    const btn = document.getElementById('hpConfirmBtn');
    btn.disabled = true;
    btn.textContent = 'Removing…';
    if (form) form.submit();
  }

  // Wire up all Remove buttons via data attributes
  document.querySelectorAll('.hp-remove-btn').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
      e.preventDefault();
      openModal({
        formId:     btn.dataset.formId,
        batchLabel: btn.dataset.batchLabel,
        period:     btn.dataset.period,
        rows:       btn.dataset.rows,
        points:     btn.dataset.points,
        file:       btn.dataset.file
      });
    });
  });

  // Wire up modal buttons
  document.getElementById('hpConfirmBtn').addEventListener('click', doRemove);
  document.querySelector('#hpRemoveModal .btn-ghost').addEventListener('click', closeModal);

  // Close on backdrop click
  document.getElementById('hpRemoveModal').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
  });

  // Close on Escape key
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !document.getElementById('hpRemoveModal').hidden) {
      closeModal();
    }
  });
})();
</script>

<?php View::endSection(); ?>