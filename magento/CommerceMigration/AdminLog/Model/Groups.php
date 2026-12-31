<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Model;

/**
 * The parts of the admin that can be logged, under the codes Commerce stores in the log and in its setting.
 */
class Groups
{
    public const OTHER = 'other';

    private const GROUPS = [
        'admin_login' => ['Admin sign in', 'adminhtml_auth'],
        'catalog_products' => ['Products', 'catalog_product catalog_product_action_attribute'],
        'catalog_categories' => ['Categories', 'catalog_category'],
        'catalog_attributes' => ['Product attributes', 'catalog_product_attribute'],
        'catalog_attributesets' => ['Attribute sets', 'catalog_product_set'],
        'catalogrule' => ['Catalog price rules', 'catalog_rule_promo_catalog'],
        'salesrule' => ['Cart price rules', 'sales_rule_promo_quote catalog_promo_quote'],
        'catalogsearch' => ['Search terms', 'catalog_search adminhtml_index'],
        'customer' => ['Customers', 'customer_index customer_address'],
        'customer_groups' => ['Customer groups', 'customer_group'],
        'sales_orders' => ['Orders', 'sales_order sales_order_create sales_order_edit'],
        'sales_invoices' => ['Invoices', 'sales_invoice sales_order_invoice'],
        'sales_shipments' => ['Shipments', 'sales_shipment sales_order_shipment adminhtml_order_shipment'],
        'sales_creditmemos' => ['Credit memos', 'sales_creditmemo sales_order_creditmemo'],
        'sales_order_status' => ['Order statuses', 'sales_order_status'],
        'sales_agreement' => ['Terms and conditions', 'checkout_agreement'],
        'cms_blocks' => ['CMS blocks', 'cms_block'],
        'version_cms_pages' => ['CMS pages', 'cms_page adminhtml_cms_page'],
        'widget_instance' => ['Widgets', 'adminhtml_widget_instance'],
        'adminhtml_email_template' => ['Email templates', 'adminhtml_email_template'],
        'newsletter_templates' => ['Newsletter templates', 'newsletter_template'],
        'newsletter_queue' => ['Newsletter queue', 'newsletter_queue'],
        'newsletter_subscribers' => ['Newsletter subscribers', 'newsletter_subscriber'],
        'review' => ['Reviews', 'review_product'],
        'rating' => ['Ratings', 'review_rating rating'],
        'urlrewrites' => ['URL rewrites', 'adminhtml_url_rewrite'],
        'google_sitemap' => ['Sitemaps', 'adminhtml_sitemap'],
        'adminhtml_permission_users' => ['Admin users', 'adminhtml_user'],
        'adminhtml_permission_roles' => ['Admin roles', 'adminhtml_user_role'],
        'adminhtml_system_account' => ['Own account', 'adminhtml_system_account'],
        'adminhtml_system_config' => ['Configuration', 'adminhtml_system_config'],
        'adminhtml_system_currency' => ['Currency', 'adminhtml_system_currency'],
        'adminhtml_system_design' => ['Design', 'adminhtml_system_design'],
        'theme_design_config' => ['Theme settings', 'theme_design_config'],
        'adminhtml_system_variable' => ['Custom variables', 'adminhtml_system_variable'],
        'adminhtml_system_stores' => ['Stores', 'adminhtml_system_store'],
        'cache_management' => ['Cache', 'adminhtml_cache'],
        'index_managment' => ['Indexes', 'indexer_indexer'],
        'backups' => ['Backups', 'backup_index'],
        'tax_rules' => ['Tax rules', 'tax_rule'],
        'tax_rates' => ['Tax rates', 'tax_rate'],
        'tax_customer_tax_classes' => ['Tax classes', 'tax_tax'],
        'magento_salesarchive' => ['Order archive', 'archiveadmin_manage'],
        'reports' => ['Reports', 'reports_index reports_report_sales reports_report_customer '
            . 'reports_report_product reports_report_review reports_report_shopcart'],
        'other' => ['Other screens', ''],
    ];

    /**
     * @param string $screen Route and controller, such as "catalog_product".
     * @return string The group code.
     */
    public function codeFor(string $screen): string
    {
        foreach (self::GROUPS as $code => [, $screens]) {
            if (in_array($screen, explode(' ', $screens), true)) {
                return $code;
            }
        }

        return self::OTHER;
    }

    /**
     * @return array Label by group code.
     */
    public function labels(): array
    {
        return array_map(static fn (array $group): string => $group[0], self::GROUPS);
    }

    /**
     * @param string $code
     * @param string|null $selection The stored setting: JSON of code to 1 or 0; nothing stored logs everything.
     * @return bool
     */
    public function isLogged(string $code, ?string $selection): bool
    {
        $chosen = json_decode((string) $selection, true);
        if (!is_array($chosen)) {
            return true;
        }

        return !array_key_exists($code, $chosen) || !empty($chosen[$code]);
    }
}
