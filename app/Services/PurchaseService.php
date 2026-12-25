<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\BsDate;
use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;

final class PurchaseService
{
    public static function createPurchase(int $bizId, array $data): int
    {
        $supplierId = (int) ($data['supplier_id'] ?? 0);
        if ($supplierId <= 0) {
            throw new InvalidArgumentException('Please select a supplier.');
        }
        $items = $data['items'] ?? [];
        if (empty($items)) {
            throw new InvalidArgumentException('Add at least one item to the purchase.');
        }
        $purchaseDate = trim((string) ($data['purchase_date'] ?? date('Y-m-d'))) ?: date('Y-m-d');
        $supplierInvoice = trim((string) ($data['supplier_invoice_number'] ?? '')) ?: null;
        $discount = max(0, (float) ($data['discount'] ?? 0));
        $vatEnabled = !empty($data['vat_enabled']);
        $paidAmount = max(0, (float) ($data['paid_amount'] ?? 0));
        $method = (string) ($data['payment_method'] ?? 'cash');
        $notes = trim((string) ($data['notes'] ?? '')) ?: null;
        $fy = BsDate::currentFiscalYear($purchaseDate);

        return Database::transaction(function () use ($bizId, $supplierId, $items, $purchaseDate, $supplierInvoice, $discount, $vatEnabled, $paidAmount, $method, $notes, $fy) {
            $supplier = Database::fetchOne('SELECT id, name FROM suppliers WHERE id = ? AND business_id = ? FOR UPDATE', [$supplierId, $bizId]);
            if (!$supplier) {
                throw new RuntimeException('Supplier not found.');
            }

            $subtotal = 0.0;
            $prepared = [];
            foreach ($items as $it) {
                $pid = (int) ($it['product_id'] ?? 0);
                $q = (float) ($it['quantity'] ?? 0);
                $price = max(0, (float) ($it['purchase_price'] ?? 0));
                if ($pid <= 0 || $q <= 0) {
                    continue;
                }
                $product = Database::fetchOne('SELECT id, name FROM products WHERE id = ? AND business_id = ?', [$pid, $bizId]);
                if (!$product) {
                    continue;
                }
                $lineTotal = round($q * $price, 2);
                $subtotal += $lineTotal;
                $prepared[] = ['product' => $product, 'qty' => $q, 'price' => $price, 'total' => $lineTotal];
            }
            if (empty($prepared)) {
                throw new InvalidArgumentException('No valid purchase items provided.');
            }

            $taxable = max(0, $subtotal - $discount);
            $vat = $vatEnabled ? round($taxable * 0.13, 2) : 0.0;
            $total = round($taxable + $vat, 2);
            $appliedPaid = min($paidAmount, $total);
            $due = round(max(0, $total - $appliedPaid), 2);
            $purNum = Database::nextSequence($bizId, 'PURCHASE', $fy, 'PUR');

            $purchaseId = Database::insert(
                'INSERT INTO purchases (business_id, supplier_id, purchase_number, supplier_invoice_number, purchase_date, subtotal, discount, vat_amount, total, paid_amount, due_amount, payment_method, status, notes, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$bizId, $supplierId, $purNum, $supplierInvoice, $purchaseDate, $subtotal, $discount, $vat, $total, $appliedPaid, $due, $method, 'completed', $notes, Auth::userId() ?: null]
            );

            foreach ($prepared as $line) {
                Database::insert(
                    'INSERT INTO purchase_items (business_id, purchase_id, product_id, product_name_snapshot, quantity, purchase_price, total)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [$bizId, $purchaseId, $line['product']['id'], $line['product']['name'], $line['qty'], $line['price'], $line['total']]
                );
                ProductService::adjustStock($bizId, (int) $line['product']['id'], 'stock_in', $line['qty'], "Purchase {$purNum}", 'purchase', $purchaseId);
                // Update last purchase price
                Database::execute('UPDATE products SET purchase_price = ? WHERE id = ? AND business_id = ?', [$line['price'], $line['product']['id'], $bizId]);
            }

            Database::execute(
                'UPDATE suppliers SET total_purchases = total_purchases + ?, total_paid = total_paid + ?, outstanding_payable = outstanding_payable + ? WHERE id = ? AND business_id = ?',
                [$total, $appliedPaid, $due, $supplierId, $bizId]
            );

            if ($appliedPaid > 0) {
                $payMethod = $method === 'credit' ? 'cash' : $method;
                Database::insert(
                    'INSERT INTO supplier_payments (business_id, supplier_id, purchase_id, amount, payment_method, payment_date, notes, created_by)
                     VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)',
                    [$bizId, $supplierId, $purchaseId, $appliedPaid, $payMethod, "Payment for {$purNum}", Auth::userId() ?: null]
                );
            }

            Auth::audit('purchase', $purchaseId, $purNum, 'CREATE', ['supplier' => $supplier['name'], 'total' => $total, 'due' => $due]);
            return $purchaseId;
        });
    }

    public static function recordSupplierPayment(int $bizId, int $supplierId, float $amount, string $method = 'cash', string $ref = '', string $notes = ''): void
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }
        Database::transaction(function () use ($bizId, $supplierId, $amount, $method, $ref, $notes) {
            $sup = Database::fetchOne('SELECT id, name FROM suppliers WHERE id = ? AND business_id = ? FOR UPDATE', [$supplierId, $bizId]);
            if (!$sup) {
                throw new RuntimeException('Supplier not found.');
            }
            Database::execute(
                'UPDATE suppliers SET total_paid = total_paid + ?, outstanding_payable = GREATEST(0, outstanding_payable - ?) WHERE id = ? AND business_id = ?',
                [$amount, $amount, $supplierId, $bizId]
            );
            $pid = Database::insert(
                'INSERT INTO supplier_payments (business_id, supplier_id, amount, payment_method, payment_date, reference_number, notes, created_by)
                 VALUES (?, ?, ?, ?, NOW(), ?, ?, ?)',
                [$bizId, $supplierId, $amount, $method, $ref ?: null, $notes ?: 'Supplier settlement', Auth::userId() ?: null]
            );
            Auth::audit('supplier_payment', $pid, $ref ?: "SPAY-{$pid}", 'PAYMENT', ['supplier' => $sup['name'], 'amount' => $amount]);
        });
    }
}
