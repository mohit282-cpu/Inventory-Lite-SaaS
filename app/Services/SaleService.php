<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\BsDate;
use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;

final class SaleService
{
    /**
     * Atomic POS sale creation with row-locked stock deduction, idempotency,
     * sequential FY numbering, VAT 13% calculation, invoice generation, and Udhaar ledger update.
     */
    public static function createSale(int $bizId, array $payload): array
    {
        $items = $payload['items'] ?? [];
        if (!is_array($items) || empty($items)) {
            throw new InvalidArgumentException('Cart cannot be empty. Add at least one product.');
        }

        $idempotencyKey = trim((string) ($payload['idempotency_key'] ?? '')) ?: null;
        if ($idempotencyKey !== null) {
            $dup = Database::fetchOne(
                'SELECT id, sale_number, total FROM sales WHERE business_id = ? AND idempotency_key = ? LIMIT 1',
                [$bizId, $idempotencyKey]
            );
            if ($dup) {
                return ['sale_id' => (int) $dup['id'], 'sale_number' => $dup['sale_number'], 'total' => (float) $dup['total'], 'duplicate' => true];
            }
        }

        $customerId = !empty($payload['customer_id']) ? (int) $payload['customer_id'] : null;
        $discountType = ($payload['discount_type'] ?? 'fixed') === 'percentage' ? 'percentage' : 'fixed';
        $discountValue = max(0, (float) ($payload['discount_value'] ?? 0));
        $vatEnabled = !empty($payload['vat_enabled']);
        $paymentMethod = (string) ($payload['payment_method'] ?? 'cash');
        $allowedMethods = ['cash', 'eSewa', 'Khalti', 'bank_transfer', 'card', 'credit', 'full_udhaar', 'other'];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = 'cash';
        }
        $notes = trim((string) ($payload['notes'] ?? '')) ?: null;
        $dueDate = trim((string) ($payload['due_date'] ?? '')) ?: null;
        $paidInput = isset($payload['paid_amount']) && $payload['paid_amount'] !== '' ? max(0, (float) $payload['paid_amount']) : null;

        $business = Database::fetchOne('SELECT * FROM businesses WHERE id = ? LIMIT 1', [$bizId]);
        $vatRate = $vatEnabled ? (float) ($business['vat_rate'] ?? 13.00) : 0.00;
        $fy = BsDate::currentFiscalYear();

        return Database::transaction(function () use (
            $bizId, $items, $customerId, $discountType, $discountValue, $vatEnabled, $vatRate,
            $paymentMethod, $notes, $dueDate, $paidInput, $idempotencyKey, $fy
        ) {
            // Verify customer belongs to tenant
            if ($customerId !== null) {
                $cust = Database::fetchOne('SELECT id, name, total_due FROM customers WHERE id = ? AND business_id = ? FOR UPDATE', [$customerId, $bizId]);
                if (!$cust) {
                    throw new RuntimeException('Selected customer not found.');
                }
            } elseif (in_array($paymentMethod, ['credit', 'full_udhaar'], true)) {
                throw new InvalidArgumentException('Please select a customer for Udhaar / Credit sales.');
            }

            // Validate & calculate line items with locked product rows
            $subtotal = 0.0;
            $preparedLines = [];
            foreach ($items as $line) {
                $pid = (int) ($line['product_id'] ?? 0);
                $lineQty = (float) ($line['quantity'] ?? 0);
                if ($pid <= 0 || $lineQty <= 0) {
                    continue;
                }
                $product = Database::fetchOne(
                    'SELECT id, name, unit, purchase_price, selling_price, stock_quantity FROM products WHERE id = ? AND business_id = ? FOR UPDATE',
                    [$pid, $bizId]
                );
                if (!$product) {
                    throw new RuntimeException('One of the products in your cart no longer exists.');
                }
                if ((float) $product['stock_quantity'] < $lineQty) {
                    throw new RuntimeException(sprintf('Insufficient stock for "%s" (available: %s).', $product['name'], qty($product['stock_quantity'])));
                }

                $unitPrice = isset($line['unit_price']) && $line['unit_price'] !== ''
                    ? max(0, (float) $line['unit_price'])
                    : (float) $product['selling_price'];
                $lineDiscount = max(0, (float) ($line['discount'] ?? 0));
                $lineTotal = max(0, round(($unitPrice * $lineQty) - $lineDiscount, 2));
                $subtotal += $lineTotal;

                $preparedLines[] = [
                    'product' => $product,
                    'quantity' => $lineQty,
                    'unit_price' => $unitPrice,
                    'discount' => $lineDiscount,
                    'total' => $lineTotal,
                ];
            }

            if (empty($preparedLines)) {
                throw new InvalidArgumentException('No valid line items provided.');
            }

            $discountAmount = $discountType === 'percentage'
                ? round($subtotal * min(100, $discountValue) / 100, 2)
                : round(min($subtotal, $discountValue), 2);

            $taxable = round(max(0, $subtotal - $discountAmount), 2);
            $vatAmount = $vatEnabled ? round($taxable * ($vatRate / 100), 2) : 0.00;
            $total = round($taxable + $vatAmount, 2);

            // Payment & Udhaar calculation
            if ($paymentMethod === 'full_udhaar') {
                $paidAmount = 0.00;
            } elseif ($paidInput === null) {
                $paidAmount = $paymentMethod === 'credit' ? 0.00 : $total;
            } else {
                $paidAmount = $paidInput;
            }

            $changeAmount = $paidAmount > $total ? round($paidAmount - $total, 2) : 0.00;
            $appliedPaid = min($paidAmount, $total);
            $dueAmount = round(max(0, $total - $appliedPaid), 2);

            if ($dueAmount > 0 && $customerId === null) {
                throw new InvalidArgumentException('Please select a customer to record a due (Udhaar) balance of ' . money($dueAmount) . '.');
            }

            $saleNumber = Database::nextSequence($bizId, 'SALE', $fy, 'SALE');
            $invoiceNumber = Database::nextSequence($bizId, 'INVOICE', $fy, 'INV');

            $saleId = Database::insert(
                'INSERT INTO sales (
                    business_id, customer_id, sale_number, fiscal_year, idempotency_key,
                    subtotal, discount_type, discount_value, discount_amount, taxable_amount,
                    vat_enabled, vat_rate, vat_amount, total, paid_amount, due_amount, change_amount,
                    payment_method, status, notes, due_date, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $bizId, $customerId, $saleNumber, $fy, $idempotencyKey,
                    $subtotal, $discountType, $discountValue, $discountAmount, $taxable,
                    $vatEnabled ? 1 : 0, $vatRate, $vatAmount, $total, $appliedPaid, $dueAmount, $changeAmount,
                    $paymentMethod, 'completed', $notes, $dueDate, Auth::userId() ?: null,
                ]
            );

            // Insert sale items & deduct stock atomically
            foreach ($preparedLines as $line) {
                $p = $line['product'];
                Database::insert(
                    'INSERT INTO sale_items (business_id, sale_id, product_id, product_name_snapshot, unit_snapshot, quantity, unit_cost_snapshot, unit_price, discount, total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$bizId, $saleId, $p['id'], $p['name'], $p['unit'], $line['quantity'], $p['purchase_price'], $line['unit_price'], $line['discount'], $line['total']]
                );

                ProductService::adjustStock($bizId, (int) $p['id'], 'stock_out', $line['quantity'], "Sold on {$saleNumber}", 'sale', $saleId);
            }

            // Generate Tax Invoice
            $invoiceId = Database::insert(
                'INSERT INTO invoices (business_id, sale_id, invoice_number, fiscal_year, status, issue_date, due_date)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?)',
                [$bizId, $saleId, $invoiceNumber, $fy, 'ISSUED', $dueDate]
            );

            // Record Payment if paid > 0
            if ($appliedPaid > 0) {
                $payMethod = in_array($paymentMethod, ['credit', 'full_udhaar'], true) ? 'cash' : $paymentMethod;
                Database::insert(
                    'INSERT INTO payments (business_id, customer_id, sale_id, amount, payment_method, payment_date, notes, created_by)
                     VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)',
                    [$bizId, $customerId, $saleId, $appliedPaid, $payMethod, "Payment for {$saleNumber}", Auth::userId() ?: null]
                );
            }

            // Increase customer Udhaar balance if due > 0
            if ($dueAmount > 0 && $customerId !== null) {
                Database::execute(
                    'UPDATE customers SET total_due = total_due + ? WHERE id = ? AND business_id = ?',
                    [$dueAmount, $customerId, $bizId]
                );
            }

            Auth::audit('sale', $saleId, $saleNumber, 'CREATE', [
                'invoice' => $invoiceNumber,
                'total' => $total,
                'paid' => $appliedPaid,
                'due' => $dueAmount,
                'method' => $paymentMethod,
            ]);

            return [
                'sale_id' => $saleId,
                'invoice_id' => $invoiceId,
                'sale_number' => $saleNumber,
                'invoice_number' => $invoiceNumber,
                'total' => $total,
                'change' => $changeAmount,
                'due' => $dueAmount,
                'duplicate' => false,
            ];
        });
    }

    /**
     * Records a Udhaar / customer payment and settles customer balance & optional sale due.
     */
    public static function recordCustomerPayment(int $bizId, int $customerId, float $amount, string $method = 'cash', ?int $saleId = null, string $ref = '', string $notes = ''): int
    {
        if ($amount <= 0) {
            throw new InvalidArgumentException('Payment amount must be greater than zero.');
        }
        $allowed = ['cash', 'eSewa', 'Khalti', 'bank_transfer', 'card', 'other'];
        if (!in_array($method, $allowed, true)) {
            $method = 'cash';
        }

        return Database::transaction(function () use ($bizId, $customerId, $amount, $method, $saleId, $ref, $notes) {
            $customer = Database::fetchOne(
                'SELECT id, name, total_due FROM customers WHERE id = ? AND business_id = ? FOR UPDATE',
                [$customerId, $bizId]
            );
            if (!$customer) {
                throw new RuntimeException('Customer not found.');
            }

            if ($saleId !== null && $saleId > 0) {
                $sale = Database::fetchOne(
                    'SELECT id, sale_number, paid_amount, due_amount FROM sales WHERE id = ? AND business_id = ? FOR UPDATE',
                    [$saleId, $bizId]
                );
                if ($sale && (float) $sale['due_amount'] > 0) {
                    $apply = min($amount, (float) $sale['due_amount']);
                    Database::execute(
                        'UPDATE sales SET paid_amount = paid_amount + ?, due_amount = GREATEST(0, due_amount - ?) WHERE id = ? AND business_id = ?',
                        [$apply, $apply, $saleId, $bizId]
                    );
                }
            } else {
                // FIFO allocation across oldest unpaid sales for this customer
                $unpaidSales = Database::fetchAll(
                    'SELECT id, due_amount FROM sales WHERE business_id = ? AND customer_id = ? AND due_amount > 0 AND status != ? ORDER BY created_at ASC FOR UPDATE',
                    [$bizId, $customerId, 'cancelled']
                );
                $remaining = $amount;
                foreach ($unpaidSales as $s) {
                    if ($remaining <= 0) {
                        break;
                    }
                    $apply = min($remaining, (float) $s['due_amount']);
                    Database::execute(
                        'UPDATE sales SET paid_amount = paid_amount + ?, due_amount = GREATEST(0, due_amount - ?) WHERE id = ? AND business_id = ?',
                        [$apply, $apply, $s['id'], $bizId]
                    );
                    $remaining -= $apply;
                }
            }

            Database::execute(
                'UPDATE customers SET total_due = GREATEST(0, total_due - ?) WHERE id = ? AND business_id = ?',
                [$amount, $customerId, $bizId]
            );

            $paymentId = Database::insert(
                'INSERT INTO payments (business_id, customer_id, sale_id, amount, payment_method, payment_date, reference_number, notes, status, created_by)
                 VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?, ?)',
                [$bizId, $customerId, $saleId ?: null, $amount, $method, $ref ?: null, $notes ?: 'Udhaar payment received', 'POSTED', Auth::userId() ?: null]
            );

            Auth::audit('payment', $paymentId, $ref ?: "PAY-{$paymentId}", 'PAYMENT', [
                'customer' => $customer['name'],
                'amount' => $amount,
                'method' => $method,
            ]);

            return $paymentId;
        });
    }

    /**
     * Cancels a sale atomically: voids invoice, restores stock, reverses customer due.
     */
    public static function cancelSale(int $bizId, int $saleId, string $reason): void
    {
        $reason = trim($reason) ?: 'Cancelled by user';
        Database::transaction(function () use ($bizId, $saleId, $reason) {
            $sale = Database::fetchOne('SELECT * FROM sales WHERE id = ? AND business_id = ? FOR UPDATE', [$saleId, $bizId]);
            if (!$sale) {
                throw new RuntimeException('Sale not found.');
            }
            if ($sale['status'] === 'cancelled') {
                throw new RuntimeException('Sale is already cancelled.');
            }

            $items = Database::fetchAll('SELECT * FROM sale_items WHERE sale_id = ? AND business_id = ?', [$saleId, $bizId]);
            foreach ($items as $item) {
                if (!empty($item['product_id'])) {
                    ProductService::adjustStock($bizId, (int) $item['product_id'], 'stock_in', (float) $item['quantity'], "Cancelled {$sale['sale_number']}: {$reason}", 'sale_cancel', $saleId);
                }
            }

            if ((float) $sale['due_amount'] > 0 && !empty($sale['customer_id'])) {
                Database::execute(
                    'UPDATE customers SET total_due = GREATEST(0, total_due - ?) WHERE id = ? AND business_id = ?',
                    [$sale['due_amount'], $sale['customer_id'], $bizId]
                );
            }

            Database::execute(
                'UPDATE sales SET status = ?, due_amount = 0, cancelled_at = NOW(), cancel_reason = ? WHERE id = ? AND business_id = ?',
                ['cancelled', $reason, $saleId, $bizId]
            );
            Database::execute(
                'UPDATE invoices SET status = ?, voided_at = NOW(), void_reason = ? WHERE sale_id = ? AND business_id = ?',
                ['VOIDED', $reason, $saleId, $bizId]
            );

            Auth::audit('sale', $saleId, $sale['sale_number'], 'VOID', ['reason' => $reason]);
        });
    }

    /**
     * Records a sales return: restores stock, creates sales_return + items, and adjusts customer Udhaar if credit_adjustment.
     */
    public static function createReturn(int $bizId, int $saleId, float $refundAmount, string $refundMethod, string $reason, array $returnItems = []): int
    {
        $reason = trim($reason) ?: 'Customer return';
        $allowed = ['cash', 'credit_adjustment', 'bank_transfer', 'digital_wallet', 'other'];
        if (!in_array($refundMethod, $allowed, true)) {
            $refundMethod = 'cash';
        }

        return Database::transaction(function () use ($bizId, $saleId, $refundAmount, $refundMethod, $reason, $returnItems) {
            $sale = Database::fetchOne('SELECT * FROM sales WHERE id = ? AND business_id = ? FOR UPDATE', [$saleId, $bizId]);
            if (!$sale) {
                throw new RuntimeException('Sale not found.');
            }
            if ($sale['status'] === 'cancelled') {
                throw new RuntimeException('Cannot return a cancelled sale.');
            }

            $fy = BsDate::currentFiscalYear();
            $retNum = Database::nextSequence($bizId, 'SALES_RETURN', $fy, 'RET');
            $computedTotal = 0.0;
            $prepared = [];

            foreach ($returnItems as $ri) {
                $itemId = (int) ($ri['sale_item_id'] ?? 0);
                $retQty = (float) ($ri['quantity'] ?? 0);
                if ($itemId <= 0 || $retQty <= 0) {
                    continue;
                }
                $si = Database::fetchOne('SELECT * FROM sale_items WHERE id = ? AND sale_id = ? AND business_id = ?', [$itemId, $saleId, $bizId]);
                if (!$si) {
                    continue;
                }
                $retQty = min($retQty, (float) $si['quantity']);
                $lineTotal = round($retQty * (float) $si['unit_price'], 2);
                $computedTotal += $lineTotal;
                $prepared[] = ['si' => $si, 'qty' => $retQty, 'total' => $lineTotal];
            }

            $finalRefund = $computedTotal > 0 ? $computedTotal : max(0.01, $refundAmount);
            $returnId = Database::insert(
                'INSERT INTO sales_returns (business_id, return_number, sale_id, customer_id, total_refund, refund_method, reason, return_date, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?)',
                [$bizId, $retNum, $saleId, $sale['customer_id'] ?: null, $finalRefund, $refundMethod, $reason, Auth::userId() ?: null]
            );

            foreach ($prepared as $line) {
                $si = $line['si'];
                Database::insert(
                    'INSERT INTO sales_return_items (business_id, sales_return_id, sale_item_id, product_id, product_name_snapshot, quantity, unit_price, total)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [$bizId, $returnId, $si['id'], $si['product_id'], $si['product_name_snapshot'], $line['qty'], $si['unit_price'], $line['total']]
                );
                if (!empty($si['product_id'])) {
                    ProductService::adjustStock($bizId, (int) $si['product_id'], 'stock_in', $line['qty'], "Return {$retNum}: {$reason}", 'sales_return', $returnId);
                }
            }

            if ($refundMethod === 'credit_adjustment' && !empty($sale['customer_id'])) {
                Database::execute(
                    'UPDATE customers SET total_due = GREATEST(0, total_due - ?) WHERE id = ? AND business_id = ?',
                    [$finalRefund, $sale['customer_id'], $bizId]
                );
                Database::execute(
                    'UPDATE sales SET due_amount = GREATEST(0, due_amount - ?), status = ? WHERE id = ? AND business_id = ?',
                    [$finalRefund, 'partial_return', $saleId, $bizId]
                );
            } else {
                Database::execute('UPDATE sales SET status = ? WHERE id = ? AND business_id = ?', ['partial_return', $saleId, $bizId]);
            }

            Auth::audit('sales_return', $returnId, $retNum, 'REVERSE', ['sale' => $sale['sale_number'], 'refund' => $finalRefund, 'method' => $refundMethod]);
            return $returnId;
        });
    }
}
