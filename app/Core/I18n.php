<?php
declare(strict_types=1);

namespace App\Core;

final class I18n
{
    private const DICT = [
        'en' => [
            'dashboard' => 'Dashboard',
            'pos_terminal' => 'POS Terminal',
            'sales_invoices' => 'Sales & Invoices',
            'customers' => 'Customers',
            'udhaar' => 'Receivables / Udhar',
            'purchases' => 'Purchases',
            'suppliers' => 'Suppliers',
            'products' => 'Products',
            'categories' => 'Categories',
            'stock_management' => 'Stock Management',
            'expenses' => 'Expenses',
            'tax_invoices' => 'Tax Invoices',
            'assets' => 'Store Assets',
            'audit_compliance' => 'Audit & Compliance',
            'settings' => 'Settings',
            'logout' => 'Sign Out',
            'today_sales' => "Today's Sales",
            'total_udhaar' => 'Total Udhaar Due',
            'low_stock' => 'Low Stock Items',
            'monthly_expenses' => 'Monthly Expenses',
            'new_sale' => 'New POS Sale',
        ],
        'ne' => [
            'dashboard' => 'ड्यासबोर्ड',
            'pos_terminal' => 'पीओएस टर्मिनल',
            'sales_invoices' => 'बिक्री र बिल',
            'customers' => 'ग्राहकहरू',
            'udhaar' => 'उधारो / बाँकी',
            'purchases' => 'खरिद',
            'suppliers' => 'आपूर्तिकर्ताहरू',
            'products' => 'सामानहरू',
            'categories' => 'श्रेणीहरू',
            'stock_management' => 'स्टक व्यवस्थापन',
            'expenses' => 'खर्चहरू',
            'tax_invoices' => 'कर बीजक (VAT)',
            'assets' => 'पसल सम्पत्ति',
            'audit_compliance' => 'लेखापरीक्षण र कर',
            'settings' => 'सेटिङहरू',
            'logout' => 'बाहिर निस्कनुहोस्',
            'today_sales' => 'आजको बिक्री',
            'total_udhaar' => 'जम्मा उधारो बाँकी',
            'low_stock' => 'कम स्टक सामान',
            'monthly_expenses' => 'मासिक खर्च',
            'new_sale' => 'नयाँ बिक्री (POS)',
        ],
    ];

    public static function locale(): string
    {
        $lang = $_SESSION['lang'] ?? 'en';
        return in_array($lang, ['en', 'ne'], true) ? $lang : 'en';
    }

    public static function setLocale(string $lang): void
    {
        $_SESSION['lang'] = in_array($lang, ['en', 'ne'], true) ? $lang : 'en';
    }

    public static function t(string $key, ?string $fallback = null): string
    {
        $loc = self::locale();
        return self::DICT[$loc][$key] ?? self::DICT['en'][$key] ?? ($fallback ?? $key);
    }
}
