<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\Transaction;

class ImportController
{
    public function index(): string
    {
        if (!Auth::can('imports.view')) { http_response_code(403); return View::render('errors/403'); }
        return View::render('imports.index', ['batches' => ImportBatch::all()]);
    }

    public function create(): string
    {
        if (!Auth::can('imports.create')) { http_response_code(403); return View::render('errors/403'); }

        $recentByPeriod = Database::fetchAll(
            'SELECT period_year, period_month, period_date,
                    COUNT(*) AS batch_count,
                    MAX(created_at) AS last_imported,
                    SUM(total_rows) AS rows_total,
                    SUM(total_points_added) AS points_total
             FROM import_batches
             GROUP BY period_year, period_month, period_date
             ORDER BY period_date DESC
             LIMIT 12'
        );

        return View::render('imports.create', [
            'recent_periods' => $recentByPeriod,
        ]);
    }

    public function show(int $id): string
    {
        if (!Auth::can('imports.view')) { http_response_code(403); return View::render('errors/403'); }
        $batch = ImportBatch::find($id);
        if (!$batch) { http_response_code(404); return View::render('errors/404'); }

        $perPage = 50;
        $page = max(1, (int)($_GET['page'] ?? 1));
        $offset = ($page - 1) * $perPage;

        $totalRow = Database::fetch(
            'SELECT COUNT(*) AS c FROM point_transactions WHERE batch_id = :id',
            [':id' => $id]
        );
        $total = (int)($totalRow['c'] ?? 0);
        $totalPages = max(1, (int)ceil($total / $perPage));

        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }

        $stmt = Database::pdo()->prepare(
            'SELECT pt.*, c.name AS customer_name, b.name AS brand_name, b.code AS brand_code
             FROM point_transactions pt
             JOIN customers c ON c.id = pt.customer_id
             JOIN brands b ON b.id = pt.brand_id
             WHERE pt.batch_id = :id
             ORDER BY c.name, b.display_order
             LIMIT :lim OFFSET :off'
        );
        $stmt->bindValue(':id', $id, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $perPage, \PDO::PARAM_INT);
        $stmt->bindValue(':off', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        $transactions = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return View::render('imports.show', [
            'batch'        => $batch,
            'transactions' => $transactions,
            'page'         => $page,
            'totalPages'   => $totalPages,
            'total'        => $total,
            'perPage'      => $perPage,
        ]);
    }

    public function destroy(int $id): void
    {
        // Restricted to superadmin only — removing an import wipes all related data
        // including any redemptions that consumed points from this batch.
        $user = auth();
        if (!$user || ($user['role'] ?? null) !== 'superadmin') {
            http_response_code(403);
            echo View::render('errors/403');
            return;
        }

        $result = ImportBatch::delete($id);
        $uid = (int)($user['id'] ?? 0);
        ActivityLog::write('import.deleted', "Import batch #{$id} deleted — {$result['transactions_deleted']} transactions, {$result['redemptions_deleted']} redemptions removed.", $uid);
        flash('success', sprintf(
            'Removed import batch — %d transaction(s), %d redemption(s) cleared.',
            $result['transactions_deleted'],
            $result['redemptions_deleted']
        ));
        redirect('/intake');
    }

    /**
     * STEP 1 — User uploaded the CSV. Parse it, run duplicate checks, show preview.
     */
    public function preview(): string
    {
        if (!Auth::can('imports.create')) { http_response_code(403); return View::render('errors/403'); }

        // Validate file
        if (empty($_FILES['csv_file']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash('error', 'Please upload a CSV file.');
            redirect('/intake/new');
        }

        $tmpPath  = $_FILES['csv_file']['tmp_name'];
        $origName = $_FILES['csv_file']['name'];
        $ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'txt'], true)) {
            flash('error', 'Only .csv files are accepted. Export your Excel file as CSV first.');
            redirect('/intake/new');
        }

        $fileHash = hash_file('sha256', $tmpPath);

        // LAYER 1: exact same file?
        $existingByHash = Database::fetch(
            'SELECT id, batch_label, period_year, period_month, created_at
             FROM import_batches WHERE file_hash = :h LIMIT 1',
            [':h' => $fileHash]
        );
        if ($existingByHash) {
            $when = date('j M Y, H:i', strtotime($existingByHash['created_at']));
            flash('error',
                'This exact CSV file was already imported as "' . $existingByHash['batch_label'] .
                '" on ' . $when . '. Importing it again would duplicate every transaction. ' .
                'Delete the existing batch first if you really need to re-import.'
            );
            redirect('/intake/new');
        }

        // Read the form fields
        $label  = trim($_POST['batch_label'] ?? '') ?: ('Import ' . date('Y-m-d H:i'));
        $ptype  = in_array($_POST['period_type'] ?? '', ['month','year','custom'], true) ? $_POST['period_type'] : 'month';
        $year   = (int)($_POST['period_year'] ?? date('Y'));
        $month  = $ptype === 'month' ? (int)($_POST['period_month'] ?? date('n')) : null;
        $notes  = trim($_POST['notes'] ?? '') ?: null;

        if ($year < 2000 || $year > 2100) {
            flash('error', 'Invalid year.');
            redirect('/intake/new');
        }
        if ($ptype === 'month' && ($month < 1 || $month > 12)) {
            flash('error', 'Invalid month.');
            redirect('/intake/new');
        }

        // Save file to pending so it survives across the preview step
        $tempDir = STORAGE_PATH . '/uploads/pending';
        if (!is_dir($tempDir)) mkdir($tempDir, 0775, true);
        $tempStored = $tempDir . '/' . $fileHash . '.csv';
        move_uploaded_file($tmpPath, $tempStored);

        // Parse the CSV (no DB writes)
        $parseResult = $this->parseCsv($tempStored);

        if (!empty($parseResult['error'])) {
            @unlink($tempStored);
            flash('error', $parseResult['error']);
            redirect('/intake/new');
        }

        // LAYER 2: same period already imported?
        $existingPeriod = Database::fetch(
            'SELECT id, batch_label, total_rows, total_points_added, created_at
             FROM import_batches
             WHERE period_year = :y AND ' . ($month !== null ? 'period_month = :m' : 'period_month IS NULL') . '
             ORDER BY created_at DESC LIMIT 1',
            $month !== null ? [':y' => $year, ':m' => $month] : [':y' => $year]
        );

        $periodLabel = $month !== null ? thai_month($month) . ' ' . $year : 'Year ' . $year;

        return View::render('imports.preview', [
            'parsed'         => $parseResult,
            'existing'       => $existingPeriod,
            'period_label'   => $periodLabel,
            'file_hash'      => $fileHash,
            'filename'       => $origName,
            'batch_label'    => $label,
            'period_type'    => $ptype,
            'period_year'    => $year,
            'period_month'   => $month,
            'notes'          => $notes,
        ]);
    }

    /**
     * STEP 2 — User clicked "Confirm and Import" on the preview page.
     */
    public function store(): void
    {
        if (!Auth::can('imports.create')) { http_response_code(403); echo View::render('errors/403'); return; }

        $fileHash = preg_replace('/[^a-f0-9]/', '', $_POST['file_hash'] ?? '');
        if (strlen($fileHash) !== 64) {
            flash('error', 'Invalid import session. Please re-upload your CSV.');
            redirect('/intake/new');
        }

        $tempStored = STORAGE_PATH . '/uploads/pending/' . $fileHash . '.csv';
        if (!is_file($tempStored)) {
            flash('error', 'The pending upload expired. Please upload the file again.');
            redirect('/intake/new');
        }

        // Re-verify hash (defense against tampering)
        $actualHash = hash_file('sha256', $tempStored);
        if ($actualHash !== $fileHash) {
            @unlink($tempStored);
            flash('error', 'File integrity check failed. Please upload the file again.');
            redirect('/intake/new');
        }

        $origName = $_POST['filename'] ?? 'unknown.csv';
        $label    = trim($_POST['batch_label'] ?? '') ?: ('Import ' . date('Y-m-d H:i'));
        $ptype    = in_array($_POST['period_type'] ?? '', ['month','year','custom'], true) ? $_POST['period_type'] : 'month';
        $year     = (int)($_POST['period_year'] ?? date('Y'));
        $month    = $ptype === 'month' ? (int)($_POST['period_month'] ?? date('n')) : null;
        $notes    = trim($_POST['notes'] ?? '') ?: null;

        $periodDate = $ptype === 'month'
            ? sprintf('%04d-%02d-01', $year, $month)
            : sprintf('%04d-01-01', $year);

        // Move file from pending to permanent storage
        $storedName = date('YmdHis') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '_', $origName);
        $storedPath = STORAGE_PATH . '/uploads/' . $storedName;
        if (!is_dir(dirname($storedPath))) mkdir(dirname($storedPath), 0775, true);
        rename($tempStored, $storedPath);

        // Parse again (this time we'll be inserting)
        $parseResult = $this->parseCsv($storedPath);
        if (!empty($parseResult['error'])) {
            @unlink($storedPath);
            flash('error', $parseResult['error']);
            redirect('/intake/new');
        }

        $brands = Brand::map();

        // Create batch
        $batchId = ImportBatch::create([
            'batch_label'     => $label,
            'period_type'     => $ptype,
            'period_year'     => $year,
            'period_month'    => $month,
            'period_date'     => $periodDate,
            'source_filename' => $origName,
            'file_hash'       => $fileHash,
            'imported_by'     => (int)(auth()['id'] ?? 0),
            'notes'           => $notes,
        ]);

        Database::beginTransaction();
        try {
            $totalRows = 0;
            $totalPoints = 0.0;

            // Read user's per-row decisions for decreased rows from POST
            // Format: $_POST['decreased_action'][$rowNum] = 'skip' | 'apply' | 'append'
            $decreasedActions = $_POST['decreased_action'] ?? [];
            if (!is_array($decreasedActions)) $decreasedActions = [];

            foreach ($parseResult['rows'] as $row) {
                $bucket = $row['bucket'] ?? 'updated';

                // Skip unchanged rows entirely — nothing to add
                if ($bucket === 'unchanged') continue;

                $customerId = Customer::firstOrCreate($row['name']);
                $rowAddedPoints = 0.0;
                $rowAddedAny = false;

                foreach ($row['brands'] as $code => $csvVal) {
                    $brandId = (int)($brands[$code]['id'] ?? 0);
                    if (!$brandId) continue;

                    $status = $row['status_brands'][$code] ?? 'empty';
                    $delta  = (float)($row['delta_brands'][$code] ?? 0);

                    // Determine what to insert based on per-brand status
                    $insertPoints = 0.0;
                    $txType = 'import';
                    $description = null;

                    if ($status === 'new' || $status === 'updated') {
                        // Add the delta as a new earn lot
                        $insertPoints = $delta;
                    } elseif ($status === 'decreased') {
                        $rowKey = (string)($row['name']);
                        $action = $decreasedActions[$rowKey] ?? 'skip';
                        if ($action === 'apply') {
                            // Negative adjustment — reduce balance to match CSV
                            $insertPoints = $delta;  // delta is negative
                            $txType = 'adjustment';
                            $description = 'Import correction: balance reduced to match CSV';
                        } elseif ($action === 'append') {
                            // Add the CSV value as NEW points on top of existing balance
                            $csvVal = (float)($row['brands'][$code] ?? 0);
                            $insertPoints = $csvVal;  // add the full CSV amount
                            $txType = 'import';
                            $description = 'Appended from older period import';
                        }
                        // else 'skip' — leave existing balance untouched
                    }
                    // 'unchanged' and 'empty' fall through with insertPoints = 0.0

                    if ($insertPoints !== 0.0) {
                        Transaction::create([
                            'customer_id'      => $customerId,
                            'brand_id'         => $brandId,
                            'batch_id'         => $batchId,
                            'points'           => $insertPoints,
                            'transaction_type' => $txType,
                            'period_year'      => $year,
                            'period_month'     => $month,
                            'period_date'      => $periodDate,
                            'description'     => $description,
                            'created_by'       => (int)(auth()['id'] ?? 0),
                        ]);
                        $rowAddedPoints += $insertPoints;
                        $rowAddedAny = true;
                    }
                }

                if ($rowAddedAny) {
                    $totalPoints += $rowAddedPoints;
                    $totalRows++;
                }
            }

            ImportBatch::updateStats($batchId, $totalRows, $totalPoints);
            Database::commit();
        } catch (\Throwable $e) {
            Database::rollBack();
            ImportBatch::delete($batchId);
            flash('error', 'Import failed: ' . $e->getMessage());
            redirect('/intake/new');
        }

        flash('success', 'Imported ' . number_format($totalRows) . ' customer rows, adding ' . number_format($totalPoints) . ' new points.');
        $uid = (int)(auth()['id'] ?? 0);
        ActivityLog::write('import.created', "Import batch #{$batchId} '{$label}' — {$totalRows} rows, " . number_format($totalPoints) . " points added.", $uid);
        redirect('/intake/' . $batchId);
    }

    /**
     * Parse a CSV file and return structured data + warnings.
     * Does NOT write anything to the database.
     */
    private function parseCsv(string $path): array
    {
        $brands = Brand::map();
        $headerMap = [
            'celtac'      => ['celtac', 'จำนวนคะแนน celtac'],
            'celtac_lab'  => ['celtac lab', 'celtaclab', 'จำนวนคะแนน celtac lab'],
            'troya'       => ['troya', 'จำนวนคะแนน troya'],
            'wurx'        => ['wurx', 'จำนวนคะแนน wurx'],
            'heat'        => ['heat', 'จำนวนคะแนน heat'],
        ];

        $fh = @fopen($path, 'r');
        if (!$fh) {
            return ['error' => 'Could not read uploaded file.'];
        }

        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") rewind($fh);

        $header = fgetcsv($fh);
        if (!$header) {
            fclose($fh);
            return ['error' => 'CSV is empty or unreadable.'];
        }

        $headerLower = array_map(fn($h) => mb_strtolower(trim((string)$h), 'UTF-8'), $header);

        $colName = null;
        $colBrand = [];
        foreach ($headerLower as $i => $h) {
            if ($h === 'ลูกค้า' || $h === 'customer' || $h === 'name' || $h === 'ชื่อ') {
                $colName = $i;
            }
            foreach ($headerMap as $code => $aliases) {
                if (in_array($h, $aliases, true) || in_array(str_replace('จำนวนคะแนน ', '', $h), $aliases, true)) {
                    $colBrand[$code] = $i;
                }
            }
        }

        if ($colName === null) {
            fclose($fh);
            return ['error' => 'No customer name column found. Header must contain "ลูกค้า" or "Customer".'];
        }
        if (empty($colBrand)) {
            fclose($fh);
            return ['error' => 'No brand point columns found in the CSV.'];
        }

        $missingBrands = array_diff(array_keys($brands), array_keys($colBrand));

        // Build map: name_normalized -> [id, name]
        $existingCustomers = [];
        $allCustomers = Database::fetchAll('SELECT id, name, name_normalized FROM customers');
        foreach ($allCustomers as $c) {
            $existingCustomers[$c['name_normalized']] = [
                'id'   => (int)$c['id'],
                'name' => $c['name'],
            ];
        }

        // Build map of current balances: customer_id => brand_code => [earned, redeemed, active]
        // CSV represents customer's TOTAL earned (lifetime). We compare against "earned" only.
        // Redeemed shown for context so the user sees redemption activity in the preview.
        $existingBalances = [];          // [cid][code] => earned (used for comparison)
        $existingRedeemed = [];          // [cid][code] => redeemed (for display)
        if (!empty($existingCustomers)) {
            $balanceRows = Database::fetchAll(
                "SELECT pt.customer_id, b.code AS brand_code,
                        COALESCE(SUM(CASE WHEN pt.points > 0 THEN pt.points ELSE 0 END), 0) AS total_earned,
                        COALESCE(SUM(CASE WHEN pt.points < 0 THEN -pt.points ELSE 0 END), 0) AS total_redeemed
                 FROM point_transactions pt
                 JOIN brands b ON b.id = pt.brand_id
                 GROUP BY pt.customer_id, b.code"
            );
            foreach ($balanceRows as $br) {
                $existingBalances[(int)$br['customer_id']][$br['brand_code']]  = (float)$br['total_earned'];
                $existingRedeemed[(int)$br['customer_id']][$br['brand_code']] = (float)$br['total_redeemed'];
            }
        }

        // ===========================================================
        // PASS 1 — Read all rows, aggregate by normalized name
        // (sum brand values across duplicate rows; track duplicate row metadata)
        // ===========================================================
        $aggByName = [];           // normalized => ['name' => display, 'brands' => [code => sum], 'rows' => [rowNum, ...]]
        $duplicateInCsv = [];      // [['name' => display, 'rows' => [...row nums...], 'per_row' => [rowNum => brandSum]]]
        $skippedEmpty = 0;
        $rowNum = 1;

        while (($row = fgetcsv($fh)) !== false) {
            $rowNum++;
            $name = trim((string)($row[$colName] ?? ''));
            if ($name === '') {
                $skippedEmpty++;
                continue;
            }

            $normalized = $this->normalizeCustomerName($name);

            // Capture per-row brand values
            $thisRowBrands = [];
            $thisRowTotal = 0.0;
            foreach ($colBrand as $code => $idx) {
                $val = $this->parsePoints($row[$idx] ?? null);
                $thisRowBrands[$code] = $val;
                $thisRowTotal += $val;
            }

            if (!isset($aggByName[$normalized])) {
                $aggByName[$normalized] = [
                    'name'     => $name,
                    'brands'   => array_fill_keys(array_keys($colBrand), 0.0),
                    'rows'     => [],
                    'per_row'  => [],
                ];
            }
            foreach ($thisRowBrands as $code => $val) {
                $aggByName[$normalized]['brands'][$code] += $val;
            }
            $aggByName[$normalized]['rows'][] = $rowNum;
            $aggByName[$normalized]['per_row'][$rowNum] = [
                'brands' => $thisRowBrands,
                'total'  => $thisRowTotal,
            ];
        }
        fclose($fh);

        // Detect duplicates after aggregation
        foreach ($aggByName as $norm => $info) {
            if (count($info['rows']) > 1) {
                $duplicateInCsv[] = [
                    'name'    => $info['name'],
                    'rows'    => $info['rows'],
                    'per_row' => $info['per_row'],
                    'merged'  => $info['brands'],
                ];
            }
        }

        // ===========================================================
        // PASS 2 — Compare aggregated values to DB balances, categorize
        // ===========================================================
        $rows = [];
        $brandTotals = array_fill_keys(array_keys($brands), 0.0);
        $brandDeltas = array_fill_keys(array_keys($brands), 0.0);
        $newCustomers = [];
        $largeValues = [];
        $warnThreshold = 100000;
        $totalPoints = 0.0;
        $totalDelta = 0.0;

        $bucketCounts = ['new' => 0, 'updated' => 0, 'unchanged' => 0, 'decreased' => 0];
        $decreasedRows = [];

        foreach ($aggByName as $normalized => $info) {
            $name = $info['name'];
            $existing = $existingCustomers[$normalized] ?? null;
            $isNew = ($existing === null);
            if ($isNew) {
                $newCustomers[] = $name;
            }

            $brandPoints = [];
            $brandPrev   = [];
            $brandRedeemed = [];   // for display only
            $brandDelta  = [];
            $brandStatus = [];
            $rowTotalCsv = 0.0;
            $rowTotalDelta = 0.0;
            $rowTotalRedeemed = 0.0;
            $rowHasUpdate = false;
            $rowHasDecrease = false;
            $rowHasUnchanged = false;
            $rowHasNew = false;
            $rowHasRedemption = false;

            foreach ($colBrand as $code => $idx) {
                $csvVal      = (float)($info['brands'][$code] ?? 0);
                $prevVal     = ($existing !== null) ? (float)($existingBalances[$existing['id']][$code] ?? 0) : 0.0;
                $redeemedVal = ($existing !== null) ? (float)($existingRedeemed[$existing['id']][$code] ?? 0) : 0.0;
                $delta       = $csvVal - $prevVal;

                if ($redeemedVal > 0) $rowHasRedemption = true;
                $rowTotalRedeemed += $redeemedVal;

                $status = 'empty';
                if ($csvVal === 0.0 && $prevVal === 0.0) {
                    $status = 'empty';
                    $delta = 0.0;
                } elseif ($isNew && $csvVal !== 0.0) {
                    $status = 'new';
                    $delta = $csvVal;
                    $rowHasNew = true;
                } elseif (abs($delta) < 0.01) {
                    $status = 'unchanged';
                    $delta = 0.0;
                    $rowHasUnchanged = true;
                } elseif ($delta > 0) {
                    $status = 'updated';
                    $rowHasUpdate = true;
                } else {
                    $status = 'decreased';
                    $rowHasDecrease = true;
                }

                $brandPoints[$code]   = $csvVal;
                $brandPrev[$code]     = $prevVal;
                $brandRedeemed[$code] = $redeemedVal;
                $brandDelta[$code]  = $delta;
                $brandStatus[$code] = $status;

                if ($csvVal !== 0.0) {
                    $brandTotals[$code] += $csvVal;
                    $rowTotalCsv += $csvVal;
                    if (abs($csvVal) >= $warnThreshold) {
                        $largeValues[] = [
                            'name'   => $name,
                            'brand'  => $code,
                            'points' => $csvVal,
                            'row'    => $info['rows'][0],
                        ];
                    }
                }
                if ($delta > 0) {
                    $brandDeltas[$code] += $delta;
                    $rowTotalDelta += $delta;
                }
            }

            if ($rowHasDecrease) {
                $rowBucket = 'decreased';
                $bucketCounts['decreased']++;
                $decreasedRows[] = [
                    'row'      => $info['rows'][0],
                    'rows'     => $info['rows'],
                    'name'     => $name,
                    'csv'      => $brandPoints,
                    'prev'     => $brandPrev,
                    'redeemed' => $brandRedeemed,
                    'delta'    => $brandDelta,
                    'status'   => $brandStatus,
                ];
            } elseif ($rowHasUpdate) {
                $rowBucket = 'updated';
                $bucketCounts['updated']++;
            } elseif ($rowHasNew) {
                $rowBucket = 'new';
                $bucketCounts['new']++;
            } else {
                $rowBucket = 'unchanged';
                $bucketCounts['unchanged']++;
            }

            $rows[] = [
                'name'             => $name,
                'rows_in_csv'      => $info['rows'],
                'is_new'           => $isNew,
                'existing_id'      => $existing['id'] ?? null,
                'brands'           => $brandPoints,
                'prev_brands'      => $brandPrev,
                'redeemed_brands'  => $brandRedeemed,
                'delta_brands'     => $brandDelta,
                'status_brands'    => $brandStatus,
                'bucket'           => $rowBucket,
                'total'            => $rowTotalCsv,
                'total_delta'      => $rowTotalDelta,
                'total_redeemed'   => $rowTotalRedeemed,
                'has_redemption'   => $rowHasRedemption,
            ];
            $totalPoints += $rowTotalCsv;
            $totalDelta  += $rowTotalDelta;
        }

        $topEarners = $rows;
        usort($topEarners, fn($a, $b) => $b['total_delta'] <=> $a['total_delta']);
        $topEarners = array_slice($topEarners, 0, 10);

        // Collect customers with prior redemption activity (for context section)
        $customersWithRedemptions = array_filter($rows, fn($r) => !empty($r['has_redemption']));

        return [
            'rows'                     => $rows,
            'row_count'                => count($rows),
            'csv_row_count'            => array_sum(array_map(fn($r) => count($r['rows_in_csv']), $rows)),
            'total_points'             => $totalPoints,
            'total_delta'              => $totalDelta,
            'brand_totals'             => $brandTotals,
            'brand_deltas'             => $brandDeltas,
            'new_customers'            => $newCustomers,
            'new_customer_count'       => count($newCustomers),
            'duplicate_in_csv'         => $duplicateInCsv,
            'large_values'             => $largeValues,
            'missing_brands'           => $missingBrands,
            'skipped_empty'            => $skippedEmpty,
            'top_earners'              => $topEarners,
            'columns_detected'         => array_keys($colBrand),
            'bucket_counts'            => $bucketCounts,
            'decreased_rows'           => $decreasedRows,
            'redemption_rows'          => array_values($customersWithRedemptions),
            'redemption_count'         => count($customersWithRedemptions),
        ];
    }

    private function normalizeCustomerName(string $name): string
    {
        $s = mb_strtolower(trim($name), 'UTF-8');
        $s = preg_replace('/\s+/u', ' ', $s);
        return $s;
    }

    private function parsePoints($raw): float
    {
        if ($raw === null) return 0.0;
        $s = trim((string)$raw);
        if ($s === '' || $s === '-' || $s === '—' || $s === '–') return 0.0;
        $s = str_replace([',', ' ', "\xE2\x80\xAF"], '', $s);
        if (!is_numeric($s)) return 0.0;
        return (float)$s;
    }
}