<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Database;
use App\Core\View;

class ExportController
{
    /**
     * Export the SAME structure as the uploaded Excel:
     * ลำดับ | ลูกค้า | Celtac | Celtac Lab | Troya | WURX | HEAT | รวม
     * Optionally filtered by year/month.
     */
    public function customers(): void
    {
        if (!Auth::can('exports.run')) { http_response_code(403); echo View::render('errors/403'); return; }

        $year  = (int)($_GET['year']  ?? 0);
        $month = (int)($_GET['month'] ?? 0);

        $periodWhere = '';
        $params = [];
        if ($year)  { $periodWhere .= ' AND pt.period_year = :y';  $params[':y'] = $year; }
        if ($month) { $periodWhere .= ' AND pt.period_month = :m'; $params[':m'] = $month; }

        $sql = "
            SELECT
                c.id,
                c.name,
                COALESCE(SUM(CASE WHEN b.code = 'celtac'     THEN pt.points END), 0) AS pts_celtac,
                COALESCE(SUM(CASE WHEN b.code = 'celtac_lab' THEN pt.points END), 0) AS pts_celtac_lab,
                COALESCE(SUM(CASE WHEN b.code = 'troya'      THEN pt.points END), 0) AS pts_troya,
                COALESCE(SUM(CASE WHEN b.code = 'wurx'       THEN pt.points END), 0) AS pts_wurx,
                COALESCE(SUM(CASE WHEN b.code = 'heat'       THEN pt.points END), 0) AS pts_heat,
                COALESCE(SUM(pt.points), 0) AS pts_total
            FROM customers c
            LEFT JOIN point_transactions pt
              ON pt.customer_id = c.id $periodWhere
            LEFT JOIN brands b ON b.id = pt.brand_id
            GROUP BY c.id, c.name
            ORDER BY c.name ASC
        ";

        $rows = Database::fetchAll($sql, $params);

        $suffix = '';
        if ($year && $month) $suffix = "_{$year}-" . str_pad((string)$month, 2, '0', STR_PAD_LEFT);
        elseif ($year)       $suffix = "_$year";

        $filename = 'heat_points_customers' . $suffix . '_' . date('Ymd_His') . '.csv';

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        // UTF-8 BOM so Excel opens Thai text correctly
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'ลำดับ', 'ลูกค้า',
            'จำนวนคะแนน Celtac', 'จำนวนคะแนน Celtac Lab',
            'จำนวนคะแนน Troya', 'จำนวนคะแนน WURX',
            'จำนวนคะแนน HEAT', 'รวมจำนวนคะแนนทั้งหมด',
        ]);

        $i = 1;
        foreach ($rows as $r) {
            fputcsv($out, [
                $i++,
                $r['name'],
                self::fmt($r['pts_celtac']),
                self::fmt($r['pts_celtac_lab']),
                self::fmt($r['pts_troya']),
                self::fmt($r['pts_wurx']),
                self::fmt($r['pts_heat']),
                self::fmt($r['pts_total']),
            ]);
        }
        fclose($out);
        exit;
    }

    public function transactions(): void
    {
        if (!Auth::can('exports.run')) { http_response_code(403); echo View::render('errors/403'); return; }

        $rows = Database::fetchAll(
            'SELECT pt.id, c.name AS customer_name, b.name AS brand_name,
                    pt.points, pt.transaction_type,
                    pt.period_year, pt.period_month, pt.period_date,
                    pt.description, ib.batch_label,
                    u.full_name AS created_by_name, pt.created_at
             FROM point_transactions pt
             LEFT JOIN customers c ON c.id = pt.customer_id
             LEFT JOIN brands b ON b.id = pt.brand_id
             LEFT JOIN import_batches ib ON ib.id = pt.batch_id
             LEFT JOIN users u ON u.id = pt.created_by
             ORDER BY pt.id DESC'
        );

        $filename = 'heat_points_transactions_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['ID','Customer','Brand','Points','Type','Year','Month','Period Date','Description','Batch','Created By','Created At']);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['id'], $r['customer_name'], $r['brand_name'],
                self::fmt($r['points']), $r['transaction_type'],
                $r['period_year'], $r['period_month'], $r['period_date'],
                $r['description'], $r['batch_label'],
                $r['created_by_name'], $r['created_at'],
            ]);
        }
        fclose($out);
        exit;
    }

    public function redemptions(): void
    {
        if (!Auth::can('exports.run')) { http_response_code(403); echo View::render('errors/403'); return; }

        $rows = Database::fetchAll(
            "SELECT
                r.redemption_code,
                c.name          AS customer_name,
                e.name          AS event_name,
                e.event_starts_at,
                e.location,
                b.name          AS brand_name,
                r.points,
                r.quantity,
                r.status,
                r.redeem_for,
                r.recipient_name,
                r.recipient_email,
                r.recipient_phone,
                r.recipient_license,
                r.notes,
                u.full_name     AS created_by,
                r.created_at,
                r.approved_at
             FROM redemptions r
             LEFT JOIN customers c  ON c.id = r.customer_id
             LEFT JOIN heat_events e ON e.id = r.event_id
             LEFT JOIN brands b     ON b.id = r.brand_id
             LEFT JOIN users u      ON u.id = r.created_by
             ORDER BY r.created_at DESC"
        );

        $filename = 'ctg_redemptions_' . date('Ymd_His') . '.csv';
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel

        fputcsv($out, [
            'Code', 'Customer', 'Event', 'Event Date', 'Location',
            'Brand', 'Points Used', 'Quantity', 'Status',
            'Redeemed For', 'Recipient Name', 'Recipient Email',
            'Recipient Phone', 'Recipient License', 'Notes',
            'Created By', 'Created At', 'Approved At',
        ]);

        foreach ($rows as $r) {
            fputcsv($out, [
                $r['redemption_code'],
                $r['customer_name'],
                $r['event_name'],
                $r['event_starts_at'] ? date('d/m/Y', strtotime($r['event_starts_at'])) : '-',
                $r['location'] ?? '-',
                $r['brand_name'],
                self::fmt($r['points']),
                $r['quantity'],
                $r['status'],
                $r['redeem_for'],
                $r['recipient_name'] ?? '-',
                $r['recipient_email'] ?? '-',
                $r['recipient_phone'] ?? '-',
                $r['recipient_license'] ?? '-',
                $r['notes'] ?? '-',
                $r['created_by'],
                $r['created_at'] ? date('d/m/Y H:i', strtotime($r['created_at'])) : '-',
                $r['approved_at'] ? date('d/m/Y H:i', strtotime($r['approved_at'])) : '-',
            ]);
        }
        fclose($out);
        exit;
    }

    /**
     */
    public function template(): void
    {
        if (!Auth::can('exports.run')) { http_response_code(403); echo View::render('errors/403'); return; }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="heat_points_import_template.csv"');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, [
            'ลำดับ', 'ลูกค้า',
            'จำนวนคะแนน Celtac', 'จำนวนคะแนน Celtac Lab',
            'จำนวนคะแนน Troya', 'จำนวนคะแนน WURX',
            'จำนวนคะแนน HEAT', 'รวมจำนวนคะแนนทั้งหมด',
        ]);
        fputcsv($out, [1, 'Example Customer Co.', 1000, '-', '-', 500, '-', 1500]);
        fputcsv($out, [2, 'Sample Clinic',         '-', 2000, '-', '-', 800, 2800]);

        fclose($out);
        exit;
    }

    private static function fmt($v): string
    {
        if ($v === null) return '-';
        $f = (float)$v;
        if ($f == 0) return '-';
        return number_format($f, 0, '.', ',');
    }
}
