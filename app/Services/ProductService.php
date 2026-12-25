<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Database;
use InvalidArgumentException;
use RuntimeException;

final class ProductService
{
    public static function listCategories(int $bizId): array
    {
        return Database::fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.business_id = c.business_id) AS product_count
             FROM categories c
             WHERE c.business_id = ?
             ORDER BY c.name ASC',
            [$bizId]
        );
    }

    public static function listProducts(int $bizId, string $search = '', ?int $categoryId = null, bool $lowStockOnly = false, bool $activeOnly = false): array
    {
        $sql = 'SELECT p.*, c.name AS category_name
                FROM products p
                LEFT JOIN categories c ON c.id = p.category_id AND c.business_id = p.business_id
                WHERE p.business_id = ?';
        $params = [$bizId];

        if ($activeOnly) {
            $sql .= ' AND p.is_active = 1';
        }
        if ($categoryId !== null && $categoryId > 0) {
            $sql .= ' AND p.category_id = ?';
            $params[] = $categoryId;
        }
        if ($search !== '') {
            $like = '%' . $search . '%';
            $sql .= ' AND (p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';
            array_push($params, $like, $like, $like);
        }
        if ($lowStockOnly) {
            $sql .= ' AND p.stock_quantity <= p.low_stock_threshold';
        }
        $sql .= ' ORDER BY p.name ASC';
        return Database::fetchAll($sql, $params);
    }

    public static function createProduct(int $bizId, array $data): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Product name is required.');
        }
        $sku = strtoupper(trim((string) ($data['sku'] ?? '')));
        if ($sku === '') {
            $sku = 'SKU-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        }
        $barcode = trim((string) ($data['barcode'] ?? '')) ?: null;
        $categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
        $unit = trim((string) ($data['unit'] ?? 'pcs')) ?: 'pcs';
        $purchasePrice = max(0, (float) ($data['purchase_price'] ?? 0));
        $sellingPrice = max(0, (float) ($data['selling_price'] ?? 0));
        $stockQty = max(0, (float) ($data['stock_quantity'] ?? 0));
        $lowThreshold = max(0, (float) ($data['low_stock_threshold'] ?? 5));

        return Database::transaction(function () use ($bizId, $categoryId, $name, $sku, $barcode, $unit, $purchasePrice, $sellingPrice, $stockQty, $lowThreshold) {
            $productId = Database::insert(
                'INSERT INTO products (business_id, category_id, name, sku, barcode, unit, purchase_price, selling_price, stock_quantity, low_stock_threshold, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$bizId, $categoryId, $name, $sku, $barcode, $unit, $purchasePrice, $sellingPrice, $stockQty, $lowThreshold]
            );

            if ($stockQty > 0) {
                Database::insert(
                    'INSERT INTO stock_movements (business_id, product_id, type, quantity, previous_quantity, new_quantity, reason, reference_type, reference_id, created_by)
                     VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, ?)',
                    [$bizId, $productId, 'stock_in', $stockQty, $stockQty, 'Opening stock balance', 'opening', $productId, Auth::userId() ?: null]
                );
            }
            Auth::audit('product', $productId, $sku, 'CREATE', ['name' => $name, 'stock' => $stockQty]);
            return $productId;
        });
    }

    public static function updateProduct(int $bizId, int $productId, array $data): void
    {
        $existing = Database::fetchOne('SELECT * FROM products WHERE id = ? AND business_id = ? LIMIT 1', [$productId, $bizId]);
        if (!$existing) {
            throw new RuntimeException('Product not found.');
        }

        $name = trim((string) ($data['name'] ?? $existing['name']));
        $sku = strtoupper(trim((string) ($data['sku'] ?? $existing['sku'])));
        $barcode = trim((string) ($data['barcode'] ?? '')) ?: null;
        $categoryId = !empty($data['category_id']) ? (int) $data['category_id'] : null;
        $unit = trim((string) ($data['unit'] ?? $existing['unit'])) ?: 'pcs';
        $purchasePrice = max(0, (float) ($data['purchase_price'] ?? $existing['purchase_price']));
        $sellingPrice = max(0, (float) ($data['selling_price'] ?? $existing['selling_price']));
        $lowThreshold = max(0, (float) ($data['low_stock_threshold'] ?? $existing['low_stock_threshold']));
        $isActive = isset($data['is_active']) ? (int) (bool) $data['is_active'] : (int) $existing['is_active'];

        Database::execute(
            'UPDATE products SET category_id = ?, name = ?, sku = ?, barcode = ?, unit = ?, purchase_price = ?, selling_price = ?, low_stock_threshold = ?, is_active = ?
             WHERE id = ? AND business_id = ?',
            [$categoryId, $name, $sku, $barcode, $unit, $purchasePrice, $sellingPrice, $lowThreshold, $isActive, $productId, $bizId]
        );
        Auth::audit('product', $productId, $sku, 'UPDATE', ['name' => $name, 'selling_price' => $sellingPrice]);
    }

    /**
     * Atomic stock movement with row-level lock (SELECT ... FOR UPDATE).
     */
    public static function adjustStock(int $bizId, int $productId, string $type, float $quantity, string $reason = '', string $refType = 'manual', ?int $refId = null): array
    {
        if (!in_array($type, ['stock_in', 'stock_out', 'adjustment'], true)) {
            throw new InvalidArgumentException('Invalid stock movement type.');
        }
        if ($quantity < 0 || ($type !== 'adjustment' && $quantity <= 0)) {
            throw new InvalidArgumentException('Quantity must be greater than zero.');
        }

        return Database::transaction(function () use ($bizId, $productId, $type, $quantity, $reason, $refType, $refId) {
            $product = Database::fetchOne(
                'SELECT id, name, sku, stock_quantity FROM products WHERE id = ? AND business_id = ? FOR UPDATE',
                [$productId, $bizId]
            );
            if (!$product) {
                throw new RuntimeException('Product not found.');
            }

            $prev = (float) $product['stock_quantity'];
            $new = match ($type) {
                'stock_in' => $prev + $quantity,
                'stock_out' => $prev - $quantity,
                'adjustment' => $quantity,
            };

            if ($new < 0) {
                throw new RuntimeException(sprintf('Insufficient stock for "%s" (available: %s, requested: %s).', $product['name'], qty($prev), qty($quantity)));
            }

            $delta = abs($new - $prev);
            Database::execute(
                'UPDATE products SET stock_quantity = ? WHERE id = ? AND business_id = ?',
                [$new, $productId, $bizId]
            );

            $movementId = Database::insert(
                'INSERT INTO stock_movements (business_id, product_id, type, quantity, previous_quantity, new_quantity, reason, reference_type, reference_id, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$bizId, $productId, $type, $delta, $prev, $new, $reason ?: ucfirst(str_replace('_', ' ', $type)), $refType, $refId, Auth::userId() ?: null]
            );

            if ($refType === 'manual') {
                Auth::audit('stock', $productId, $product['sku'], 'STOCK', ['type' => $type, 'from' => $prev, 'to' => $new, 'reason' => $reason]);
            }

            return ['movement_id' => $movementId, 'previous' => $prev, 'new' => $new];
        });
    }
}
