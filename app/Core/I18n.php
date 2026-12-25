<?php
declare(strict_types=1);

namespace App\Core;

final class I18n
{
    private const DICT = [
        'en' => [
            // Groups
            'grp_workspace' => 'WORKSPACE',
            'grp_sales' => 'SALES',
            'grp_purchasing' => 'PURCHASING',
            'grp_inventory' => 'INVENTORY',
            'grp_finance' => 'FINANCE',
            'grp_office' => 'OFFICE',
            'grp_admin' => 'ADMINISTRATION',

            // Sidebar & Nav
            'dashboard' => 'Dashboard',
            'pos_terminal' => 'POS Terminal',
            'quotations' => 'Quotations / Estimates',
            'sales_invoices' => 'Sales & Invoices',
            'customers' => 'Customers',
            'party_ledger' => 'Party Ledger',
            'udhaar' => 'Receivables / Udhar',
            'purchases' => 'Purchases',
            'suppliers' => 'Suppliers',
            'products' => 'Products',
            'categories' => 'Categories',
            'stock_management' => 'Stock Management',
            'income_expense' => 'Income & Expense',
            'vouchers' => 'Vouchers & Cash/Bank',
            'recurring' => 'Recurring',
            'payroll' => 'Payroll',
            'other_income' => 'Other Income',
            'expenses' => 'Expenses',
            'tax_invoices' => 'Tax Invoices',
            'assets' => 'Store Assets',
            'report_center' => 'Report Center',
            'proposal_writer' => 'Proposal Writer',
            'letterhead' => 'Official Letterhead',
            'memos' => 'Memo & Notice',
            'team_access' => 'Team & Access',
            'audit_compliance' => 'Audit & Compliance',
            'settings' => 'Settings',
            'logout' => 'Sign Out',
            'brand_sub' => 'Nepal Accounting',
            'fy_short' => 'FY',
            'new_sale' => 'New POS Sale',

            // Dashboard
            'dash_eyebrow' => 'DASHBOARD OVERVIEW',
            'welcome_back' => 'Welcome back',
            'dash_sub' => "Here's what's happening with",
            'today_label' => 'today',
            'add_product' => 'Add Product',
            'open_pos' => 'Open POS Terminal',
            'today_sales' => "Today's Sales",
            'month_sales' => "This Month's Sales",
            'cataloged_products' => 'Cataloged Products',
            'today_expenses' => "Today's Expenses",
            'monthly_expenses' => 'Monthly Expenses',
            'total_udhaar' => 'Outstanding Dues (Udhar)',
            'low_stock' => 'Low Stock',
            'out_of_stock' => 'Out of Stock',
            'view_receivables' => 'View Receivables',
            'notice_label' => 'Notice:',
            'dash_notice' => 'Dashboard profit is an estimate based on sales, COGS, and expenses. For detailed financial records, open Audit & Compliance.',
            'view_financial_details' => 'View Financial Details',
            'sales_trend' => 'Sales Revenue Trend',
            'sales_trend_sub' => 'Daily sales breakdown · Last 7 Days',
            'payment_methods' => 'Payment Methods',
            'payment_methods_sub' => 'Sales volume by payment channel',
            'top_products' => 'Top-Selling Products',
            'top_products_sub' => 'Highest revenue catalog items',
            'low_stock_alerts' => 'Low Stock Alerts',
            'recent_sales' => 'Recent Sales Activity',
            'recent_sales_sub' => 'Latest orders recorded at the POS counter',
            'top_debtors' => 'Top Udhaar Balances',
            'view_all' => 'View All',
            'collect' => 'Collect',
            'catalog' => 'Catalog',

            // Public Nav
            'nav_screenshots' => 'Screenshots',
            'nav_features' => 'Features',
            'nav_pricing' => 'Pricing',
            'nav_faq' => 'FAQ',
            'nav_demo' => 'Live Demo',
            'nav_open_app' => 'Open App',
            'nav_signin' => 'Sign In',
            'nav_start_free' => 'Start Free',
        ],
        'ne' => [
            // Groups
            'grp_workspace' => 'कार्यक्षेत्र',
            'grp_sales' => 'बिक्री',
            'grp_purchasing' => 'खरिद',
            'grp_inventory' => 'स्टक तथा सामान',
            'grp_finance' => 'लेखा तथा वित्त',
            'grp_office' => 'कार्यालय',
            'grp_admin' => 'प्रशासन',

            // Sidebar & Nav
            'dashboard' => 'ड्यासबोर्ड',
            'pos_terminal' => 'पीओएस टर्मिनल',
            'quotations' => 'कोटेशन / अनुमानित बिल',
            'sales_invoices' => 'बिक्री र बिलहरू',
            'customers' => 'ग्राहकहरू',
            'party_ledger' => 'पार्टी खाता (लेजर)',
            'udhaar' => 'उधारो / बाँकी रकम',
            'purchases' => 'खरिद',
            'suppliers' => 'आपूर्तिकर्ताहरू',
            'products' => 'सामानहरू',
            'categories' => 'श्रेणीहरू',
            'stock_management' => 'स्टक व्यवस्थापन',
            'income_expense' => 'आम्दानी र खर्च',
            'vouchers' => 'भौचर र नगद/बैंक',
            'recurring' => 'नियमित कारोबार',
            'payroll' => 'तलब (Payroll)',
            'other_income' => 'अन्य आम्दानी',
            'expenses' => 'खर्चहरू',
            'tax_invoices' => 'कर बीजक (VAT)',
            'assets' => 'पसल सम्पत्ति',
            'report_center' => 'रिपोर्ट केन्द्र',
            'proposal_writer' => 'प्रस्ताव लेखन',
            'letterhead' => 'आधिकारिक लेटरहेड',
            'memos' => 'मेमो र सूचना',
            'team_access' => 'टिम र पहुँच',
            'audit_compliance' => 'लेखापरीक्षण र कर',
            'settings' => 'सेटिङहरू',
            'logout' => 'बाहिर निस्कनुहोस्',
            'brand_sub' => 'नेपाल लेखा प्रणाली',
            'fy_short' => 'आ.व.',
            'new_sale' => 'नयाँ बिक्री (POS)',

            // Dashboard
            'dash_eyebrow' => 'ड्यासबोर्ड सारांश',
            'welcome_back' => 'स्वागत छ',
            'dash_sub' => 'तपाईंको पसलको आजको विवरण —',
            'today_label' => 'आज',
            'add_product' => 'सामान थप्नुहोस्',
            'open_pos' => 'POS टर्मिनल खोल्नुहोस्',
            'today_sales' => 'आजको बिक्री',
            'month_sales' => 'यस महिनाको बिक्री',
            'cataloged_products' => 'कुल सूचीकृत सामान',
            'today_expenses' => 'आजको खर्च',
            'monthly_expenses' => 'मासिक खर्च',
            'total_udhaar' => 'जम्मा उधारो बाँकी',
            'low_stock' => 'कम स्टक',
            'out_of_stock' => 'स्टक सकिएको',
            'view_receivables' => 'उधारो हेर्नुहोस्',
            'notice_label' => 'सूचना:',
            'dash_notice' => 'ड्यासबोर्डको नाफा बिक्री, लागत र खर्चको अनुमान हो। विस्तृत लेखा विवरणका लागि लेखापरीक्षण र कर केन्द्र खोल्नुहोस्।',
            'view_financial_details' => 'वित्तीय विवरण हेर्नुहोस्',
            'sales_trend' => 'बिक्री आम्दानी प्रवृत्ति',
            'sales_trend_sub' => 'दैनिक बिक्री विवरण · पछिल्लो ७ दिन',
            'payment_methods' => 'भुक्तानी माध्यमहरू',
            'payment_methods_sub' => 'भुक्तानी च्यानल अनुसार बिक्री हिस्सा',
            'top_products' => 'धेरै बिक्री हुने सामानहरू',
            'top_products_sub' => 'सबैभन्दा बढी आम्दानी दिने सामान',
            'low_stock_alerts' => 'कम स्टक चेतावनी',
            'recent_sales' => 'पछिल्ला बिक्रीहरू',
            'recent_sales_sub' => 'POS काउन्टरमा भएका नवीनतम बिलहरू',
            'top_debtors' => 'प्रमुख उधारो बाँकी',
            'view_all' => 'सबै हेर्नुहोस्',
            'collect' => 'असुली',
            'catalog' => 'सूची',

            // Public Nav
            'nav_screenshots' => 'स्क्रिनसट',
            'nav_features' => 'विशेषताहरू',
            'nav_pricing' => 'मूल्य',
            'nav_faq' => 'प्रश्नोत्तर',
            'nav_demo' => 'लाइभ डेमो',
            'nav_open_app' => 'एप खोल्नुहोस्',
            'nav_signin' => 'लगइन',
            'nav_start_free' => 'नि:शुल्क सुरु गर्नुहोस्',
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
