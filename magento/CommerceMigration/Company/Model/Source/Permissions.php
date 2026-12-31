<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\Source;

/**
 * The rights of a company role as the role form shows them, in Commerce's order and words.
 */
class Permissions
{
    /** Resource id => [label, depth]. */
    private const ROWS = [
        'Magento_Company::index' => ['All', 0],
        'Magento_NegotiableQuote::all' => ['Quotes', 1],
        'Magento_NegotiableQuote::view_quotes' => ['Quotes (View)', 2],
        'Magento_NegotiableQuote::manage' => ['Request, Edit, Delete', 3],
        'Magento_NegotiableQuote::checkout' => ['Checkout with quote', 3],
        'Magento_NegotiableQuote::view_quotes_sub' => ['View quotes of subordinate users', 3],
        'Magento_PurchaseOrder::all' => ['Order Approvals', 1],
        'Magento_PurchaseOrder::view_purchase_orders' => ['View My Purchase Orders', 2],
        'Magento_PurchaseOrder::view_purchase_orders_for_subordinates' => ['View for subordinates', 3],
        'Magento_PurchaseOrder::view_purchase_orders_for_company' => ['View for all company', 3],
        'Magento_PurchaseOrder::autoapprove_purchase_order' => ['Auto-approve POs created within this role', 2],
        'Magento_PurchaseOrderRule::super_approve_purchase_order' => ['Approve POs without other approvals', 2],
        'Magento_PurchaseOrderRule::view_approval_rules' => ['View Approval Rules', 2],
        'Magento_PurchaseOrderRule::manage_approval_rules' => ['Create, Edit and Delete', 3],
        'Magento_Sales::all' => ['Sales', 1],
        'Magento_Sales::place_order' => ['Allow Checkout', 2],
        'Magento_Sales::payment_account' => ['Use Pay On Account method', 3],
        'Magento_Sales::view_orders' => ['View orders', 2],
        'Magento_Sales::view_orders_sub' => ['View orders of subordinate users', 3],
        'Magento_Sales::view_all_orders' => ['View all orders', 3],
        'Magento_Company::view' => ['Company Profile', 1],
        'Magento_Company::view_account' => ['Account Information (View)', 2],
        'Magento_Company::edit_account' => ['Edit', 3],
        'Magento_Company::view_address' => ['Legal Address (View)', 2],
        'Magento_Company::edit_address' => ['Edit', 3],
        'Magento_Company::contacts' => ['Contacts (View)', 2],
        'Magento_Company::payment_information' => ['Payment Information (View)', 2],
        'Magento_Company::shipping_information' => ['Shipping Information (View)', 2],
        'Magento_Company::user_management' => ['Company User Management', 1],
        'Magento_Company::roles_view' => ['View roles and permissions', 2],
        'Magento_Company::roles_edit' => ['Manage roles and permissions', 3],
        'Magento_Company::users_view' => ['View users and teams', 2],
        'Magento_Company::users_edit' => ['Manage users and teams', 3],
        'Magento_Company::credit' => ['Company Credit', 1],
        'Magento_Company::credit_history' => ['View', 2],
    ];

    /**
     * Rows the permissions.
     *
     * @param string[] $resources The rights this store has.
     * @return array<string, array{0: string, 1: int}>
     */
    public function rows(array $resources): array
    {
        $rows = array_intersect_key(self::ROWS, array_flip($resources));
        foreach (array_diff($resources, array_keys(self::ROWS)) as $resource) {
            $rows[$resource] = [$resource, 0];
        }

        return $rows;
    }
}
