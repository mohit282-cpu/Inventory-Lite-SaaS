<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

final class ReportService
{
    public static function dashboardMetrics(int $bizId): array
    {
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');

        $todaySales = Database::fetchOne(
            'SELECT COALESCE(SUM(total), 0) AS total, COUNT(*) AS cnt
             FROM sales WHERE business_id = ? AND status != ? AND DATE(created_at) = ?',
            [$bizId, 'cancelled', $today]
        );
        $monthSales = Database::fetchOne(
            'SELECT COALESCE(SUM(total), 0) AS total, COALESCE(SUM(vat_amount), 0) AS vat, COUNT(*) AS cnt
             FROM sales WHERE business_id = ? AND status != ? AND DATE(created_at) >= ?',
            [$bizId, 'cancelled', $monthStart]
        );
        $udhaar = Database::fetchOne(
            'SELECT COALESCE(SUM(total_due), 0) AS total, COUNT(*) AS cnt
             FROM customers WHERE business_id = ? AND total_due > 0',
            [$bizId]
        );
        $allCust = Database::fetchOne(
            'SELECT COUNT(*) AS cnt FROM customers WHERE business_id = ?',
            [$bizId]
        );
        $prodStats = Database::fetchOne(
            'SELECT COUNT(*) AS sku_count,
                    SUM(CASE WHEN stock_quantity <= low_stock_threshold AND stock_quantity > 0 THEN 1 ELSE 0 END) AS low_count,
                    SUM(CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END) AS out_count,
                    COALESCE(SUM(stock_quantity * purchase_price), 0) AS cost_val,
                    COALESCE(SUM(stock_quantity * selling_price), 0) AS retail_val
             FROM products WHERE business_id = ? AND is_active = 1',
            [$bizId]
        );
        $todayExpenses = Database::fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS total, COUNT(*) AS cnt FROM expenses WHERE business_id = ? AND expense_date = ?',
            [$bizId, $today]
        );
        $monthExpenses = Database::fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE business_id = ? AND expense_date >= ?',
            [$bizId, $monthStart]
        );
        $payable = Database::fetchOne(
            'SELECT COALESCE(SUM(outstanding_payable), 0) AS total FROM suppliers WHERE business_id = ?',
            [$bizId]
        );

        // Last 7 days sales trend
        $trendRows = Database::fetchAll(
            'SELECT DATE(created_at) AS d, COALESCE(SUM(total), 0) AS total
             FROM sales
             WHERE business_id = ? AND status != ? AND created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
             GROUP BY DATE(created_at)
             ORDER BY d ASC',
            [$bizId, 'cancelled']
        );
        $map = [];
        foreach ($trendRows as $r) {
            $map[$r['d']] = (float) $r['total'];
        }
        $labels = [];
        $series = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('M d', strtotime($d));
            $series[] = $map[$d] ?? 0.0;
        }

        // Payment Methods breakdown (all non-cancelled sales)
        $pmRows = Database::fetchAll(
            'SELECT payment_method, COALESCE(SUM(total), 0) AS total, COUNT(*) AS cnt
             FROM sales
             WHERE business_id = ? AND status != ?
             GROUP BY payment_method
             ORDER BY total DESC',
            [$bizId, 'cancelled']
        );
        $pmTotal = array_sum(array_map(fn($r) => (float) $r['total'], $pmRows));
        $paymentChannels = [];
        foreach ($pmRows as $r) {
            $amt = (float) $r['total'];
            $paymentChannels[] = [
                'method' => $r['payment_method'],
                'label' => match ($r['payment_method']) {
                    'cash' => 'Cash',
                    'bank_transfer' => 'Bank Transfer / Fonepay',
                    'eSewa' => 'eSewa',
                    'Khalti' => 'Khalti',
                    'card' => 'Card',
                    'credit' => 'Partial Udhaar',
                    'full_udhaar' => 'Full Udhaar',
                    default => ucfirst(str_replace('_', ' ', $r['payment_method'])),
                },
                'total' => $amt,
                'count' => (int) $r['cnt'],
                'pct' => $pmTotal > 0 ? round(($amt / $pmTotal) * 100, 1) : 0.0,
            ];
        }

        // Top-selling products
        $topProducts = Database::fetchAll(
            'SELECT si.product_name_snapshot AS name,
                    COALESCE(SUM(si.quantity), 0) AS units,
                    COALESCE(SUM(si.total), 0) AS revenue
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE si.business_id = ? AND s.status != ?
             GROUP BY si.product_id, si.product_name_snapshot
             ORDER BY revenue DESC
             LIMIT 5',
            [$bizId, 'cancelled']
        );

        return [
            'today_sales' => (float) ($todaySales['total'] ?? 0),
            'today_count' => (int) ($todaySales['cnt'] ?? 0),
            'month_sales' => (float) ($monthSales['total'] ?? 0),
            'month_vat' => (float) ($monthSales['vat'] ?? 0),
            'month_count' => (int) ($monthSales['cnt'] ?? 0),
            'total_udhaar' => (float) ($udhaar['total'] ?? 0),
            'debtor_count' => (int) ($udhaar['cnt'] ?? 0),
            'customer_count' => (int) ($allCust['cnt'] ?? 0),
            'low_stock_count' => (int) ($prodStats['low_count'] ?? 0),
            'out_of_stock_count' => (int) ($prodStats['out_count'] ?? 0),
            'inventory_cost' => (float) ($prodStats['cost_val'] ?? 0),
            'inventory_retail' => (float) ($prodStats['retail_val'] ?? 0),
            'sku_count' => (int) ($prodStats['sku_count'] ?? 0),
            'today_expenses' => (float) ($todayExpenses['total'] ?? 0),
            'today_expense_count' => (int) ($todayExpenses['cnt'] ?? 0),
            'month_expenses' => (float) ($monthExpenses['total'] ?? 0),
            'total_payable' => (float) ($payable['total'] ?? 0),
            'trend_labels' => $labels,
            'trend_series' => $series,
            'payment_channels' => $paymentChannels,
            'top_products' => $topProducts,
        ];
    }

    public static function auditSummary(int $bizId, array $filters = []): array
    {
        $saleWhere = ['business_id = ?'];
        $saleParams = [$bizId];
        $purWhere = ['business_id = ?'];
        $purParams = [$bizId];

        if (!empty($filters['fiscal_year'])) {
            $saleWhere[] = 'fiscal_year = ?';
            $saleParams[] = $filters['fiscal_year'];
        }
        if (!empty($filters['date_from'])) {
            $saleWhere[] = 'DATE(created_at) >= ?';
            $saleParams[] = $filters['date_from'];
            $purWhere[] = 'purchase_date >= ?';
            $purParams[] = $filters['date_from'];
        }
        if (!empty($filters['date_to'])) {
            $saleWhere[] = 'DATE(created_at) <= ?';
            $saleParams[] = $filters['date_to'];
            $purWhere[] = 'purchase_date <= ?';
            $purParams[] = $filters['date_to'];
        }
        if (!empty($filters['customer_id'])) {
            $saleWhere[] = 'customer_id = ?';
            $saleParams[] = (int) $filters['customer_id'];
        }
        if (!empty($filters['supplier_id'])) {
            $purWhere[] = 'supplier_id = ?';
            $purParams[] = (int) $filters['supplier_id'];
        }
        if (!empty($filters['payment_method'])) {
            $saleWhere[] = 'payment_method = ?';
            $saleParams[] = $filters['payment_method'];
        }

        $sw = implode(' AND ', $saleWhere);
        $pw = implode(' AND ', $purWhere);

        $sales = Database::fetchOne(
            "SELECT COUNT(*) AS total_bills,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_bills,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN taxable_amount ELSE 0 END), 0) AS taxable_sales,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN vat_amount ELSE 0 END), 0) AS output_vat,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS gross_sales,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN paid_amount ELSE 0 END), 0) AS paid_sales,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN due_amount ELSE 0 END), 0) AS due_sales
             FROM sales WHERE {$sw}",
            $saleParams
        );
        $purchases = Database::fetchOne(
            "SELECT COUNT(*) AS total_bills,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN subtotal - discount ELSE 0 END), 0) AS taxable_purchases,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN vat_amount ELSE 0 END), 0) AS input_vat,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS gross_purchases
             FROM purchases WHERE {$pw}",
            $purParams
        );
        $cogs = Database::fetchOne(
            'SELECT COALESCE(SUM(si.quantity * si.unit_cost_snapshot), 0) AS cogs
             FROM sale_items si
             INNER JOIN sales s ON s.id = si.sale_id
             WHERE si.business_id = ? AND s.status != ?',
            [$bizId, 'cancelled']
        );
        $expenses = Database::fetchOne(
            'SELECT COALESCE(SUM(amount), 0) AS total FROM expenses WHERE business_id = ?',
            [$bizId]
        );
        $returns = Database::fetchOne(
            'SELECT COUNT(*) AS cnt, COALESCE(SUM(total_refund), 0) AS total FROM sales_returns WHERE business_id = ?',
            [$bizId]
        );

        $grossSales = (float) ($sales['gross_sales'] ?? 0);
        $taxableSales = (float) ($sales['taxable_sales'] ?? 0);
        $outputVat = (float) ($sales['output_vat'] ?? 0);
        $inputVat = (float) ($purchases['input_vat'] ?? 0);
        $totalCogs = (float) ($cogs['cogs'] ?? 0);
        $totalExp = (float) ($expenses['total'] ?? 0);
        $totalRet = (float) ($returns['total'] ?? 0);

        return [
            'total_bills' => (int) ($sales['total_bills'] ?? 0),
            'cancelled_bills' => (int) ($sales['cancelled_bills'] ?? 0),
            'taxable_sales' => $taxableSales,
            'output_vat' => $outputVat,
            'gross_sales' => $grossSales,
            'paid_sales' => (float) ($sales['paid_sales'] ?? 0),
            'due_sales' => (float) ($sales['due_sales'] ?? 0),
            'total_purchases' => (int) ($purchases['total_bills'] ?? 0),
            'taxable_purchases' => (float) ($purchases['taxable_purchases'] ?? 0),
            'input_vat' => $inputVat,
            'net_vat_payable' => round($outputVat - $inputVat, 2),
            'gross_purchases' => (float) ($purchases['gross_purchases'] ?? 0),
            'cogs' => $totalCogs,
            'gross_profit' => round($taxableSales - $totalCogs, 2),
            'expenses' => $totalExp,
            'return_count' => (int) ($returns['cnt'] ?? 0),
            'return_total' => $totalRet,
            'net_profit' => round($taxableSales - $totalCogs - $totalExp - $totalRet, 2),
        ];
    }

    public static function sequenceAudit(int $bizId): array
    {
        $rows = Database::fetchAll(
            'SELECT invoice_number, fiscal_year, status FROM invoices WHERE business_id = ? ORDER BY fiscal_year ASC, id ASC',
            [$bizId]
        );
        $byFy = [];
        $seen = [];
        $duplicates = [];
        foreach ($rows as $r) {
            $num = $r['invoice_number'];
            if (isset($seen[$num])) {
                $duplicates[] = $num;
            }
            $seen[$num] = true;
            $byFy[$r['fiscal_year']][] = $r;
        }
        $gaps = [];
        foreach ($byFy as $fy => $list) {
            $nums = [];
            foreach ($list as $item) {
                if (preg_match('/(\d+)$/', $item['invoice_number'], $m)) {
                    $nums[] = (int) $m[1];
                }
            }
            sort($nums);
            for ($i = 1; $i < count($nums); $i++) {
                for ($missing = $nums[$i - 1] + 1; $missing < $nums[$i]; $missing++) {
                    $gaps[] = sprintf('FY %s missing #%04d', $fy, $missing);
                }
            }
        }
        return [
            'total_issued' => count($rows),
            'total_voided' => count(array_filter($rows, fn($r) => $r['status'] === 'VOIDED')),
            'first_number' => $rows[0]['invoice_number'] ?? null,
            'last_number' => !empty($rows) ? $rows[count($rows) - 1]['invoice_number'] : null,
            'gaps' => $gaps,
            'duplicates' => $duplicates,
            'intact' => empty($gaps) && empty($duplicates),
        ];
    }
}
