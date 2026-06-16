<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\HeatEvent;
use App\Models\PointLot;
use App\Models\Redemption;
use App\Models\Transaction;

class RedemptionController
{
    public function index(): string
    {
        if (!Auth::can('redemptions.view')) { http_response_code(403); return View::render('errors/403'); }

        $filters = [];
        if (!empty($_GET['status']) && in_array($_GET['status'], ['pending','approved','cancelled'], true)) {
            $filters['status'] = $_GET['status'];
        }

        return View::render('redemptions.index', [
            'redemptions'   => Redemption::all($filters),
            'currentStatus' => $filters['status'] ?? 'all',
        ]);
    }

    /** Show the redeem form (staff side) */
    public function create(): string
    {
        if (!Auth::can('redemptions.create')) { http_response_code(403); return View::render('errors/403'); }

        $customerId = (int)($_GET['customer_id'] ?? 0);
        if (!$customerId) {
            flash('error', 'No customer specified for redemption.');
            redirect('/ledger/customers');
        }

        $profile = Customer::profile($customerId);
        if (empty($profile)) { http_response_code(404); return View::render('errors/404'); }

        $allEvents = HeatEvent::all(true);
        $events = array_values(array_filter($allEvents, function($ev) {
            $status = HeatEvent::computeStatus($ev);
            return $status !== 'past' && $status !== 'inactive';
        }));
        $pastEvents = array_values(array_filter($allEvents, function($ev) {
            return HeatEvent::computeStatus($ev) === 'past';
        }));

        return View::render('redemptions.create', [
            'customer'     => $profile['customer'],
            'brand_totals' => $profile['brand_totals'],
            'active_all'   => $profile['active_all'],
            'lots'         => $profile['lots'],
            'events'       => $events,
            'past_events'  => $pastEvents,
            'mode'         => 'staff',
        ]);
    }

    /** Customer self-redeem form */
    public function customerCreate(): string
    {
        $cid = (int)($_SESSION['customer_id'] ?? 0);
        if (!$cid) redirect('/login');

        $profile = Customer::profile($cid);
        if (empty($profile)) {
            unset($_SESSION['customer_id']);
            redirect('/login');
        }

        $events = array_values(array_filter(HeatEvent::all(true), function($ev) {
            $status = HeatEvent::computeStatus($ev);
            return $status !== 'past' && $status !== 'inactive';
        }));

        return View::render('redemptions.create', [
            'customer'     => $profile['customer'],
            'brand_totals' => $profile['brand_totals'],
            'active_all'   => $profile['active_all'],
            'lots'         => $profile['lots'],
            'events'       => $events,
            'past_events'  => [],
            'mode'         => 'customer',
        ]);
    }

    /** Handle redeem submission — works for both staff and customer side */
    public function store(): void
    {
        $isCustomer = !empty($_POST['_self']);

        if ($isCustomer) {
            $customerId = (int)($_SESSION['customer_id'] ?? 0);
            if (!$customerId) redirect('/login');
            $createdBy = null;
        } else {
            if (!Auth::can('redemptions.create')) { http_response_code(403); echo View::render('errors/403'); return; }
            $customerId = (int)($_POST['customer_id'] ?? 0);
            $createdBy = (int)(auth()['id'] ?? 0);
        }

        $eventId    = (int)($_POST['event_id'] ?? 0);
        $brandId    = (int)($_POST['brand_id'] ?? 0);  // 0 = all brands
        $quantity   = max(1, (int)($_POST['quantity'] ?? 1));
        $redeemFor  = $isCustomer ? 'self' :
                      (in_array($_POST['redeem_for'] ?? '', ['self','other'], true) ? $_POST['redeem_for'] : 'self');
        $notes      = trim($_POST['notes'] ?? '') ?: null;

        $redirectUrl = $isCustomer ? '/my/redeem' : ('/redeem?customer_id=' . $customerId);

        $customer = Customer::find($customerId);
        $event    = HeatEvent::find($eventId);

        // brand_id=0 means "all brands" — use a virtual brand entry
        $allBrandsMode = ($brandId === 0);
        if ($allBrandsMode) {
            $brand = ['id' => 0, 'name' => 'All Brands', 'code' => 'all'];
        } else {
            $brand = Database::fetch('SELECT * FROM brands WHERE id = :id', [':id' => $brandId]);
        }

        if (!$customer || !$event || !$brand) {
            flash('error', 'Invalid customer, event, or brand.');
            redirect($redirectUrl);
        }

        $eventStatus = HeatEvent::computeStatus($event);
        if (!$event['is_active'] && $eventStatus !== 'past') {
            flash('error', 'This event is not active for redemption.');
            redirect($redirectUrl);
        }
        if ($eventStatus === 'past' && $isCustomer) {
            flash('error', 'Past events cannot be redeemed from the customer portal. Please contact staff.');
            redirect($redirectUrl);
        }

        // Slot availability
        if ($event['total_slots'] !== null) {
            $slotsLeft = (int)$event['total_slots'] - (int)$event['slots_used'];
            if ($slotsLeft < $quantity) {
                flash('error', "Not enough slots available. Only {$slotsLeft} slot(s) left.");
                redirect($redirectUrl);
            }
        }

        $totalCost = (float)$event['point_cost'] * $quantity;

        // === LOT PICKING ===
        // Either user picked specific lots manually, or we FIFO automatically
        $manualPicks = $_POST['lots'] ?? null;  // [lot_id => points_to_take]
        $picks = [];

        if (is_array($manualPicks) && !empty($manualPicks)) {
            // Manual override: validate each
            $sum = 0.0;
            foreach ($manualPicks as $lotId => $pts) {
                $pts = (float)$pts;
                if ($pts <= 0) continue;
                $picks[(int)$lotId] = $pts;
                $sum += $pts;
            }
            if (abs($sum - $totalCost) > 0.01) {
                flash('error', sprintf('Selected lots total %s but redemption requires %s.',
                    number_format($sum), number_format($totalCost)));
                redirect($redirectUrl);
            }
            // Verify all picks are for the same customer + brand and have enough available
            foreach ($picks as $lotId => $pts) {
                $lot = Database::fetch(
                    'SELECT customer_id, brand_id FROM point_transactions WHERE id = :id',
                    [':id' => $lotId]
                );
                if (!$lot) {
                    flash('error', "Lot #{$lotId} not found.");
                    redirect($redirectUrl);
                }
                if ((int)$lot['customer_id'] !== $customerId) {
                    flash('error', "Lot #{$lotId} doesn't belong to this customer.");
                    redirect($redirectUrl);
                }
                // Only check brand match when NOT in all-brands mode
                if (!$allBrandsMode && (int)$lot['brand_id'] !== $brandId) {
                    flash('error', "Lot #{$lotId} is not for the selected brand.");
                    redirect($redirectUrl);
                }
            }
        } else {
            // Auto FIFO
            if ($allBrandsMode) {
                // Cross-brand FIFO — oldest expiring first regardless of brand
                $autoPicks = PointLot::pickFifoAllBrands($customerId, $totalCost);
                if ($autoPicks === null) {
                    $available = PointLot::activeBalance($customerId, null);
                    flash('error', sprintf('Insufficient points across all brands. Required: %s, available: %s.',
                        number_format($totalCost), number_format($available)));
                    redirect($redirectUrl);
                }
            } else {
                $autoPicks = PointLot::pickFifo($customerId, $brandId, $totalCost);
                if ($autoPicks === null) {
                    $available = PointLot::activeBalance($customerId, $brandId);
                    flash('error', sprintf('Insufficient %s points. Required: %s, available: %s.',
                        $brand['name'], number_format($totalCost), number_format($available)));
                    redirect($redirectUrl);
                }
            }
            $picks = $autoPicks;
        }

        // Recipient info (only relevant for staff "for other" path)
        $recipientName = $recipientEmail = $recipientPhone = $recipientLicense = null;
        if (!$isCustomer && $redeemFor === 'other') {
            $recipientName    = trim($_POST['recipient_name'] ?? '');
            $recipientPhone   = trim($_POST['recipient_phone'] ?? '') ?: null;
            $recipientEmail   = trim($_POST['recipient_email'] ?? '') ?: null;
            $recipientLicense = trim($_POST['recipient_license'] ?? '') ?: null;
            if ($recipientName === '') {
                flash('error', "Recipient name is required when redeeming for another person.");
                redirect($redirectUrl);
            }
        }

        // === Atomic transaction: create redemption, redeem-tx, consumption rows, slot increment ===
        Database::beginTransaction();
        try {
            $code = Redemption::generateCode();

            // For all-brands mode, determine real brand_id from the lots being consumed
            // (brand_id=0 is not a real DB row — we must resolve to a real brand)
            $storeBrandId = $brandId;
            if ($allBrandsMode || $brandId === 0) {
                // Find which brand contributes the most points in this redemption
                $brandTotals = [];
                foreach ($picks as $lotId => $pts) {
                    $lotBrand = Database::fetch(
                        'SELECT brand_id FROM point_transactions WHERE id = :id',
                        [':id' => $lotId]
                    );
                    $bid = (int)($lotBrand['brand_id'] ?? 0);
                    if ($bid > 0) {
                        $brandTotals[$bid] = ($brandTotals[$bid] ?? 0) + $pts;
                    }
                }
                arsort($brandTotals);
                $storeBrandId = (int)(array_key_first($brandTotals) ?? 0);

                // Fallback: if still 0, use first active brand
                if ($storeBrandId === 0) {
                    $firstBrand = Database::fetch('SELECT id FROM brands ORDER BY display_order LIMIT 1');
                    $storeBrandId = (int)($firstBrand['id'] ?? 1);
                }
            }

            $redemptionId = Redemption::create([
                'redemption_code'   => $code,
                'customer_id'       => $customerId,
                'event_id'          => $eventId,
                'brand_id'          => $storeBrandId,
                'points'            => $totalCost,
                'quantity'          => $quantity,
                'redeem_for'        => $redeemFor,
                'recipient_name'    => $recipientName,
                'recipient_email'   => $recipientEmail,
                'recipient_phone'   => $recipientPhone,
                'recipient_license' => $recipientLicense,
                'notes'             => ($allBrandsMode ? '[All Brands] ' : '') . ($notes ?? ''),
                'status'            => 'pending',
                'created_by'        => $createdBy,
            ]);

            // Create the negative redeem transaction
            $redeemTxId = Transaction::create([
                'customer_id'      => $customerId,
                'brand_id'         => $storeBrandId,
                'batch_id'         => null,
                'points'           => -$totalCost,
                'transaction_type' => 'redemption',
                'period_year'      => (int)date('Y'),
                'period_month'     => (int)date('n'),
                'period_date'      => date('Y-m-01'),
                'description'      => "Redemption {$code} — {$event['name']}" . ($allBrandsMode ? ' (All Brands)' : '') . ($redeemFor === 'other' ? " (for {$recipientName})" : ''),
                'created_by'       => $createdBy,
                'expires_at'       => null,
            ]);

            // Record consumption rows linking lots to this redemption
            PointLot::recordConsumption($picks, $redeemTxId, $redemptionId);

            // Increment slots used
            Database::execute(
                'UPDATE heat_events SET slots_used = slots_used + :q WHERE id = :id',
                [':q' => $quantity, ':id' => $eventId]
            );

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            flash('error', 'Redemption failed: ' . $e->getMessage());
            redirect($redirectUrl);
        }

        flash('success', "Redemption {$code} created — {$totalCost} {$brand['name']} points consumed across " . count($picks) . " lot(s).");

        ActivityLog::write(
            'redemption.created',
            "Redemption {$code} created for customer #{$customerId} — {$event['name']}, " . number_format($totalCost) . " pts ({$brand['name']})" . ($isCustomer ? ' [self-service]' : ''),
            $createdBy
        );

        if ($isCustomer) {
            redirect('/my');
        } else {
            redirect('/redemptions/' . $redemptionId);
        }
    }

    public function show(int $id): string
    {
        if (!Auth::can('redemptions.view')) { http_response_code(403); return View::render('errors/403'); }
        $redemption = Redemption::find($id);
        if (!$redemption) { http_response_code(404); return View::render('errors/404'); }

        $consumption = PointLot::consumptionForRedemption($id);

        return View::render('redemptions.show', [
            'r'           => $redemption,
            'consumption' => $consumption,
        ]);
    }

    public function approve(int $id): void
    {
        if (!Auth::can('redemptions.manage')) { http_response_code(403); echo View::render('errors/403'); return; }
        Redemption::approve($id, (int)(auth()['id'] ?? 0));
        ActivityLog::write('redemption.approved', "Redemption #{$id} approved.", (int)(auth()['id'] ?? 0));
        flash('success', 'Redemption approved.');
        redirect('/redemptions/' . $id);
    }

    public function fulfill(int $id): void
    {
        if (!Auth::can('redemptions.manage')) { http_response_code(403); echo View::render('errors/403'); return; }
        Redemption::fulfill($id, (int)(auth()['id'] ?? 0));
        flash('success', 'Redemption marked as fulfilled.');
        redirect('/redemptions/' . $id);
    }

    public function cancel(int $id): void
    {
        if (!Auth::can('redemptions.manage')) { http_response_code(403); echo View::render('errors/403'); return; }

        $redemption = Redemption::find($id);
        if (!$redemption) { http_response_code(404); echo View::render('errors/404'); return; }

        if ($redemption['status'] === 'cancelled') {
            flash('error', 'Redemption already cancelled.');
            redirect('/redemptions/' . $id);
        }

        $reason = trim($_POST['cancelled_reason'] ?? '') ?: null;

        Database::beginTransaction();
        try {
            // Restore lots: simply remove the consumption rows.
            // The original earn-transactions still exist with their original expiry,
            // and removing consumption makes their available_points go back up.
            PointLot::reverseConsumption($id);

            // Delete the negative redeem transaction (we're undoing the redemption entirely)
            Database::execute(
                'DELETE FROM point_transactions
                 WHERE customer_id = :cid
                   AND transaction_type = "redemption"
                   AND description LIKE :desc
                 LIMIT 1',
                [
                    ':cid'  => (int)$redemption['customer_id'],
                    ':desc' => 'Redemption ' . $redemption['redemption_code'] . '%',
                ]
            );

            // Decrement slots
            Database::execute(
                'UPDATE heat_events SET slots_used = GREATEST(slots_used - :q, 0) WHERE id = :id',
                [':q' => (int)$redemption['quantity'], ':id' => (int)$redemption['event_id']]
            );

            Redemption::cancel($id, (int)(auth()['id'] ?? 0), $reason);

            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            flash('error', 'Cancellation failed: ' . $e->getMessage());
            redirect('/redemptions/' . $id);
        }

        flash('success', "Redemption cancelled. {$redemption['points']} points restored to their original lots.");
        ActivityLog::write('redemption.cancelled', "Redemption #{$id} ({$redemption['redemption_code']}) cancelled — {$redemption['points']} pts restored." . ($reason ? " Reason: {$reason}" : ''), (int)(auth()['id'] ?? 0));
        redirect('/redemptions/' . $id);
    }
}
