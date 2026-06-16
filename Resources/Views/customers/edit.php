<?php
use App\Core\View;
View::extend('layouts.app');
View::section('content');
?>

<div class="page-head">
    <div>
        <p class="eyebrow"><?= t('customers.crumb') ?></p>
        <h1 class="page-title"><?= t('customers.edit_title') ?></h1>
        <p class="page-sub"><?= e($customer['name']) ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= url('/ledger/customers/' . $customer['id']) ?>" class="btn btn-ghost"><?= t('customers.back_to_profile') ?></a>
    </div>
</div>

<div class="panel form-panel">
    <div class="panel-body">
    <form method="POST" action="<?= url('/ledger/customers/' . $customer['id']) ?>">
        <?= csrf_field() ?>

        <!-- Customer name -->
        <div class="form-group">
            <label class="form-label" for="name"><?= t('customers.cust_name_label') ?> *</label>
            <input type="text" name="name" id="name" class="form-input" required maxlength="180"
                   value="<?= e($customer['name']) ?>">
        </div>

        <!-- Phone + Email -->
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="phone"><?= t('customers.phone_field') ?></label>
                <input type="text" name="phone" id="phone" class="form-input" maxlength="40"
                       value="<?= e($customer['phone'] ?? '') ?>" placeholder="+66...">
            </div>
            <div class="form-group">
                <label class="form-label" for="email"><?= t('customers.email_field') ?></label>
                <input type="email" name="email" id="email" class="form-input" maxlength="160"
                       value="<?= e($customer['email'] ?? '') ?>" placeholder="clinic@example.com">
            </div>
        </div>

        <!-- Billing address -->
        <div class="form-group">
            <label class="form-label" for="billing_address">Billing address</label>
            <textarea name="billing_address" id="billing_address" class="form-input" rows="2"
                      placeholder="Street, City, Postal Code, Country"><?= e($customer['billing_address'] ?? '') ?></textarea>
        </div>

        <!-- License number + License type -->
        <div class="form-row">
            <div class="form-group">
                <label class="form-label" for="medical_license">License number</label>
                <input type="text" name="medical_license" id="medical_license" class="form-input" maxlength="120"
                       value="<?= e($customer['medical_license'] ?? '') ?>" placeholder="License / permit number">
            </div>
            <div class="form-group">
                <label class="form-label" for="license_type">License type</label>
                <select name="license_type" id="license_type" class="form-input">
                    <option value="">— select —</option>
                    <option value="medical" <?= ($customer['license_type'] ?? '') === 'medical' ? 'selected' : '' ?>>Medical License</option>
                    <option value="clinic"  <?= ($customer['license_type'] ?? '') === 'clinic'  ? 'selected' : '' ?>>Clinic License</option>
                    <option value="other"   <?= ($customer['license_type'] ?? '') === 'other'   ? 'selected' : '' ?>>Other</option>
                </select>
            </div>
        </div>

        <div class="form-divider"><span><?= t('customers.notes_field') ?></span></div>

        <!-- Notes -->
        <div class="form-group">
            <textarea name="notes" class="form-input" rows="3"
                      placeholder="Internal notes about this customer..."><?= e($customer['notes'] ?? '') ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= t('common.save_changes') ?></button>
            <a href="<?= url('/ledger/customers/' . $customer['id']) ?>" class="btn btn-ghost"><?= t('common.cancel') ?></a>
        </div>
    </form>
    </div>
</div>

<?php View::endSection(); ?>
