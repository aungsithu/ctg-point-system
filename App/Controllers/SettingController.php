<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\ActivityLog;
use App\Models\Setting;

class SettingController
{
    public function index(): string
    {
        if (!Auth::can('settings.manage')) {
            http_response_code(403);
            return View::render('errors/403');
        }

        $settings = Setting::all();

        // Counts for the "impact" preview
        $stats = Database::fetch(
            'SELECT
                COUNT(*) AS total_transactions,
                SUM(CASE WHEN expires_at IS NULL THEN 1 ELSE 0 END) AS never_expire,
                SUM(CASE WHEN expires_at IS NOT NULL AND expires_at > NOW() THEN 1 ELSE 0 END) AS active,
                SUM(CASE WHEN expires_at IS NOT NULL AND expires_at <= NOW() THEN 1 ELSE 0 END) AS expired
             FROM point_transactions
             WHERE points > 0'
        );

        $dangerCounts = null;
        if ((auth()['role'] ?? '') === 'superadmin') {
            $dangerCounts = Database::fetch(
                'SELECT
                    (SELECT COUNT(*) FROM customers)             AS customers,
                    (SELECT COUNT(*) FROM point_transactions)    AS transactions,
                    (SELECT COUNT(*) FROM redemptions)           AS redemptions,
                    (SELECT COUNT(*) FROM import_batches)        AS batches,
                    (SELECT COUNT(*) FROM users WHERE role != "superadmin") AS other_users'
            );
        }

        return View::render('settings.index', [
            'settings'     => $settings,
            'stats'        => $stats,
            'dangerCounts' => $dangerCounts,
        ]);
    }

    public function update(): void
    {
        if (!Auth::can('settings.manage')) {
            http_response_code(403);
            echo View::render('errors/403');
            return;
        }

        $userId = (int)(auth()['id'] ?? 0);
        $months  = max(1, min(120, (int)($_POST['point_expiry_months'] ?? 12)));
        $enabled = isset($_POST['point_expiry_enabled']) ? '1' : '0';

        Setting::set('point_expiry_months', $months, $userId);
        Setting::set('point_expiry_enabled', $enabled, $userId);

        $recalc = isset($_POST['recalculate_existing']);
        if ($recalc) {
            if ($enabled === '1') {
                Database::execute(
                    'UPDATE point_transactions
                     SET expires_at = DATE_ADD(earned_at, INTERVAL :m MONTH)
                     WHERE points > 0 AND earned_at IS NOT NULL',
                    [':m' => $months]
                );
                flash('success', "Saved. All existing earn transactions recalculated to expire {$months} months after earning.");
            } else {
                Database::execute(
                    'UPDATE point_transactions SET expires_at = NULL WHERE points > 0'
                );
                flash('success', 'Saved. Expiry disabled — all existing points are now non-expiring.');
            }
        } else {
            flash('success', 'Settings saved. New imports will use the updated expiry policy.');
        }

        redirect('/settings');
    }

    public function wipe(): void
    {
        if ((auth()['role'] ?? '') !== 'superadmin') {
            http_response_code(403);
            echo View::render('errors/403');
            return;
        }

        $confirm = trim($_POST['wipe_confirm'] ?? '');
        if ($confirm !== 'WIPE ALL DATA') {
            flash('error', 'Incorrect confirmation phrase. No data was deleted.');
            redirect('/settings');
        }

        // Which categories to wipe (at least one required)
        $wipeRedemptions  = !empty($_POST['wipe_redemptions']);
        $wipeTransactions = !empty($_POST['wipe_transactions']);
        $wipeBatches      = !empty($_POST['wipe_batches']);
        $wipeCustomers    = !empty($_POST['wipe_customers']);
        $wipeUsers        = !empty($_POST['wipe_users']);
        $wipeLogs         = !empty($_POST['wipe_logs']);

        // Enforce dependencies:
        // - Customers require transactions + redemptions + batches wiped too
        // - Transactions require redemptions (consumption rows) wiped too
        if ($wipeCustomers) {
            $wipeRedemptions = $wipeTransactions = $wipeBatches = true;
        }
        if ($wipeTransactions) {
            $wipeRedemptions = true;
        }

        if (!$wipeRedemptions && !$wipeTransactions && !$wipeBatches
            && !$wipeCustomers && !$wipeUsers && !$wipeLogs) {
            flash('error', 'No data categories selected. Nothing was deleted.');
            redirect('/settings');
        }

        $wiped = [];
        $inTransaction = false;
        try {
            Database::beginTransaction();
            $inTransaction = true;
            Database::execute('SET FOREIGN_KEY_CHECKS = 0');

            if ($wipeRedemptions) {
                Database::execute('TRUNCATE TABLE `transaction_consumption`');
                Database::execute('TRUNCATE TABLE `redemptions`');
                $wiped[] = 'redemptions';
            }
            if ($wipeTransactions) {
                Database::execute('TRUNCATE TABLE `point_transactions`');
                $wiped[] = 'point transactions';
            }
            if ($wipeBatches) {
                Database::execute('TRUNCATE TABLE `import_batches`');
                $wiped[] = 'import batches';
            }
            if ($wipeCustomers) {
                Database::execute('TRUNCATE TABLE `customers`');
                $wiped[] = 'customers';
            }
            if ($wipeUsers) {
                Database::execute("DELETE FROM `users` WHERE `role` != 'superadmin'");
                $wiped[] = 'non-superadmin users';
            }
            if ($wipeLogs) {
                Database::execute('TRUNCATE TABLE `activity_logs`');
                $wiped[] = 'activity logs';
            }

            // Reset auto-increment only on truncated tables
            $resetMap = [
                'redemptions'            => $wipeRedemptions,
                'transaction_consumption'=> $wipeRedemptions,
                'point_transactions'     => $wipeTransactions,
                'import_batches'         => $wipeBatches,
                'customers'              => $wipeCustomers,
                'activity_logs'          => $wipeLogs,
            ];
            foreach ($resetMap as $tbl => $shouldReset) {
                if ($shouldReset) {
                    Database::execute("ALTER TABLE `$tbl` AUTO_INCREMENT = 1");
                }
            }

            Database::execute('SET FOREIGN_KEY_CHECKS = 1');
            Database::commit();
            $inTransaction = false;

            flash('success', '✓ Wiped: ' . implode(', ', $wiped) . '. Done.');
            ActivityLog::write('wipe', 'Data wipe performed. Deleted: ' . implode(', ', $wiped) . '.', (int)(auth()['id'] ?? 0));
        } catch (\Throwable $e) {
            if ($inTransaction) {
                try { Database::rollBack(); } catch (\Throwable $rb) {}
            }
            try { Database::execute('SET FOREIGN_KEY_CHECKS = 1'); } catch (\Throwable $fk) {}
            flash('error', 'Wipe failed: ' . $e->getMessage());
        }

        redirect('/settings');
    }
}