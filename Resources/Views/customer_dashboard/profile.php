<?php
use App\Core\View;
View::extend('layouts.customer');
View::section('content');
?>

<style>
.cust-page-head {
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

.profile-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr;
    gap: 24px;
    align-items: start;
}
@media (max-width: 900px) {
    .profile-grid { grid-template-columns: 1fr; }
}

.cust-panel {
    background: var(--surface);
    border: 1px solid var(--line);
    border-radius: 14px;
    box-shadow: var(--shadow-sm);
    overflow: hidden;
}
.cust-panel-head {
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
.cust-panel-head .sub {
    font-size: 12px;
    color: var(--ink-mute);
    margin: 4px 0 0;
}
.cust-panel-body { padding: 24px; }

.field-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
    margin-bottom: 18px;
}
.field-group label {
    font-size: 12px;
    font-weight: 600;
    color: var(--ink);
    letter-spacing: 0.02em;
}
.field-group input,
.field-group textarea {
    padding: 11px 14px;
    border: 1px solid var(--line);
    border-radius: 8px;
    font-size: 14px;
    font-family: inherit;
    color: var(--ink);
    background: var(--surface);
    transition: border-color 0.15s, box-shadow 0.15s;
}
.field-group input:focus,
.field-group textarea:focus {
    outline: none;
    border-color: var(--brand);
    box-shadow: 0 0 0 3px rgba(200, 53, 28, 0.10);
}
.field-group input:disabled {
    background: #faf8f3;
    color: var(--ink-mute);
    cursor: not-allowed;
    border-style: dashed;
}
.field-group textarea { resize: vertical; min-height: 76px; }
.field-group .hint {
    font-size: 11.5px;
    color: var(--ink-mute);
    margin-top: 2px;
}
.field-group .hint a { color: var(--brand-dk); }

.field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
}
@media (max-width: 600px) {
    .field-row { grid-template-columns: 1fr; }
}

.actions {
    display: flex;
    gap: 10px;
    margin-top: 24px;
    padding-top: 20px;
    border-top: 1px solid var(--line-soft);
}
.btn-save {
    background: var(--brand);
    color: #fff;
    border: 1px solid var(--brand);
    padding: 10px 22px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 500;
    cursor: pointer;
    transition: background 0.15s, transform 0.05s;
}
.btn-save:hover { background: var(--brand-dk); }
.btn-save:active { transform: translateY(1px); }

/* Sidebar info card */
.info-card {
    background: linear-gradient(180deg, #faf8f3 0%, #fdfcf8 100%);
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 22px 24px;
}
.info-card h3 {
    font-family: var(--font-display);
    font-size: 16px;
    font-weight: 500;
    margin: 0 0 14px;
    color: var(--ink);
}
.info-card dl { margin: 0; }
.info-card dt {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: var(--ink-mute);
    margin: 14px 0 4px;
}
.info-card dt:first-child { margin-top: 0; }
.info-card dd {
    margin: 0 0 0 0;
    font-size: 14px;
    color: var(--ink);
    word-break: break-word;
}
.info-card dd.muted { color: var(--ink-mute); font-style: italic; }

.status-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    background: var(--success-bg);
    color: var(--success);
    letter-spacing: 0.03em;
}
</style>

<div class="cust-page-head">
    <p class="eyebrow">Account</p>
    <h1>My profile</h1>
    <p class="sub">Update your contact and license information.</p>
</div>

<div class="profile-grid">
    <!-- Edit form -->
    <div class="cust-panel">
        <div class="cust-panel-head">
            <h2>Editable fields</h2>
            <p class="sub">Changes save immediately when you click "Save changes".</p>
        </div>
        <div class="cust-panel-body">
            <form method="POST" action="<?= url('/my/profile') ?>">
                <?= csrf_field() ?>

                <div class="field-row">
                    <div class="field-group">
                        <label>Full name</label>
                        <input type="text" value="<?= e($customer['name']) ?>" disabled>
                        <div class="hint">Contact support to change your name.</div>
                    </div>
                    <div class="field-group">
                        <label>Email address</label>
                        <input type="email" value="<?= e($customer['email']) ?>" disabled>
                        <div class="hint">Contact support to change your email.</div>
                    </div>
                </div>

                <div class="field-group">
                    <label for="phone">Phone</label>
                    <input type="text" name="phone" id="phone" maxlength="40"
                           value="<?= e($customer['phone']) ?>" placeholder="+66...">
                </div>

                <div class="field-group">
                    <label for="billing_address">Billing address</label>
                    <textarea name="billing_address" id="billing_address" rows="3"
                              placeholder="Street, City, Postal Code, Country"><?= e($customer['billing_address']) ?></textarea>
                </div>

                <div class="field-row">
                    <div class="field-group">
                        <label for="medical_license">License number</label>
                        <input type="text" name="medical_license" id="medical_license" maxlength="120"
                               value="<?= e($customer['medical_license']) ?>" placeholder="Medical/clinic license">
                    </div>
                    <div class="field-group">
                        <label>License type</label>
                        <input type="text" value="<?= e(ucfirst($customer['license_type'] ?? '—')) ?>" disabled>
                        <div class="hint">Contact support to change license type.</div>
                    </div>
                </div>

                <div class="actions">
                    <button type="submit" class="btn-save">Save changes</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Side info -->
    <div class="info-card">
        <h3>Account details</h3>
        <dl>
            <dt>Account status</dt>
            <dd><span class="status-pill"><?= e(ucfirst($customer['account_status'] ?? '—')) ?></span></dd>

            <?php if (!empty($customer['registered_at'])): ?>
                <dt>Registered</dt>
                <dd><?= date('j M Y, H:i', strtotime($customer['registered_at'])) ?></dd>
            <?php endif; ?>

            <?php if (!empty($customer['approved_at'])): ?>
                <dt>Approved</dt>
                <dd><?= date('j M Y, H:i', strtotime($customer['approved_at'])) ?></dd>
            <?php endif; ?>

            <?php if (!empty($customer['last_login_at'])): ?>
                <dt>Last sign-in</dt>
                <dd><?= date('j M Y, H:i', strtotime($customer['last_login_at'])) ?></dd>
            <?php endif; ?>

            <dt>Account ID</dt>
            <dd style="font-family: var(--font-mono); font-size: 13px; color: var(--ink-mute);">
                #<?= e($customer['id']) ?>
            </dd>
        </dl>

        <div style="margin-top: 22px; padding-top: 18px; border-top: 1px solid var(--line-soft); font-size: 12px; color: var(--ink-mute);">
            Need help? Contact our team and reference your account ID.
        </div>
    </div>
</div>

<?php View::endSection(); ?>
