<?php
/**
 * @package CommerceMigration_AdminRoleLimits
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminRoleLimits\Service;

/**
 * Which admin pages a limited admin may open. Anything not listed here is refused.
 */
class AccessRule
{
    /** Pages without store data. */
    private const OPEN = [
        'adminhtml_auth_login', 'adminhtml_auth_logout', 'adminhtml_auth_forgotpassword',
        'adminhtml_auth_resetpassword',
        'adminhtml_auth_resetpasswordpost', 'adminhtml_system_account_index', 'adminhtml_system_account_save',
        'adminhtml_noroute_index', 'catalog_product_new', 'catalog_product_validate',
        'catalog_category_validate',
        'catalog_product_gallery_upload',
        'catalog_product_massdelete', 'catalog_category_index', 'catalog_category_categoriesjson',
        'catalog_category_suggestcategories', 'catalog_category_grid',
        'adminhtml_denied_index', 'mui_bookmark_save', 'mui_bookmark_delete',
    ];

    /** Grid pages. Their rows are filtered. */
    private const GRIDS = [
        'sales_order_index', 'sales_invoice_index', 'sales_shipment_index', 'sales_creditmemo_index',
        'customer_index_index', 'cms_page_index', 'cms_block_index', 'catalog_product_index',
    ];

    /** Grid data requests that are filtered. */
    public const LISTINGS = [
        'sales_order_grid' => 'store_id',
        'sales_order_invoice_grid' => 'store_id',
        'sales_order_shipment_grid' => 'store_id',
        'sales_order_creditmemo_grid' => 'store_id',
        'sales_order_view_invoice_grid' => 'store_id',
        'sales_order_view_shipment_grid' => 'store_id',
        'sales_order_view_creditmemo_grid' => 'store_id',
        'customer_listing' => 'website_id',
        'notification_area' => 'none',
        'related_product_listing' => 'product_website',
        'upsell_product_listing' => 'product_website',
        'crosssell_product_listing' => 'product_website',
        'grouped_product_listing' => 'product_website',
        'cms_page_listing' => 'cms_store',
        'cms_block_listing' => 'cms_store',
        'product_listing' => 'product_website',
    ];

    /** Pages about one record, and the request value that names it. */
    private const RECORDS = [
        'sales_order_view' => 'order_id',
        'sales_order_addcomment' => 'order_id',
        'sales_order_hold' => 'order_id',
        'sales_order_unhold' => 'order_id',
        'sales_order_cancel' => 'order_id',
        'sales_order_email' => 'order_id',
        'sales_order_invoice_start' => 'order_id',
        'sales_order_invoice_new' => 'order_id',
        'sales_order_invoice_save' => 'order_id',
        'sales_order_invoice_view' => 'invoice_id',
        'sales_order_shipment_start' => 'order_id',
        'sales_order_creditmemo_start' => 'order_id',
        'sales_order_creditmemo_new' => 'order_id',
        'sales_order_creditmemo_save' => 'order_id',
        'sales_order_creditmemo_view' => 'creditmemo_id',
        'sales_invoice_view' => 'invoice_id',
        'sales_shipment_view' => 'shipment_id',
        'sales_creditmemo_view' => 'creditmemo_id',
        'adminhtml_order_shipment_new' => 'order_id',
        'adminhtml_order_shipment_save' => 'order_id',
        'adminhtml_order_shipment_view' => 'shipment_id',
        'customer_index_edit' => 'id',
    ];

    /**
     * Whether the page needs no record check.
     *
     * @param string $action
     * @param string $listing
     * @return bool
     */
    public function isOpen(string $action, string $listing = ''): bool
    {
        if (in_array($action, ['mui_index_render', 'mui_export_gridtocsv', 'mui_export_gridtoxml'], true)) {
            return isset(self::LISTINGS[$listing]);
        }

        return in_array($action, self::OPEN, true) || in_array($action, self::GRIDS, true);
    }

    /**
     * The request value naming the record of a page, empty when the page is not about one record.
     *
     * @param string $action
     * @return string
     */
    public function recordParam(string $action): string
    {
        return self::RECORDS[$action] ?? '';
    }

    /** Saving and deleting are checked again by what is saved or deleted. */
    private const PRODUCT = [
        'catalog_product_edit', 'catalog_product_save', 'catalog_product_duplicate', 'catalog_product_reload',
    ];
    private const CATEGORY = [
        'catalog_category_edit', 'catalog_category_save', 'catalog_category_add', 'catalog_category_delete',
        'catalog_category_move',
    ];
    private const REPORTS = [
        'sales', 'tax', 'invoiced', 'shipping', 'refunded', 'coupons', 'bestsellers',
    ];

    /**
     * Tells whether it is product.
     *
     * @param string $action
     * @return bool
     */
    public function isProduct(string $action): bool
    {
        return in_array($action, self::PRODUCT, true);
    }

    /**
     * Tells whether it is category.
     *
     * @param string $action
     * @return bool
     */
    public function isCategory(string $action): bool
    {
        return in_array($action, self::CATEGORY, true);
    }

    /**
     * The sales reports and their exports.
     *
     * @param string $action
     * @return bool
     */
    public function isReport(string $action): bool
    {
        $reports = implode('|', self::REPORTS);

        return preg_match('/^reports_report_sales_(export)?(' . $reports . ')(csv|excel|grid)?$/', $action) === 1;
    }
}
