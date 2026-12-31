<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model;

/**
 * The type names stored with existing segments and rules, and the class that reads each.
 */
class ConditionTypes
{
    public const PREFIX = 'Magento\\CustomerSegment\\Model\\Segment\\Condition\\';

    public const MAP = [
        self::PREFIX . 'Combine\\Root' =>
            Condition\Root::class,
        self::PREFIX . 'Combine' =>
            Condition\Combine::class,
        self::PREFIX . 'Customer\\Attributes' =>
            Condition\CustomerAttribute::class,
        self::PREFIX . 'Customer\\Newsletter' =>
            Condition\Newsletter::class,
        self::PREFIX . 'Customer\\Storecredit' =>
            Condition\StoreCreditAmount::class,
        self::PREFIX . 'Customer\\Address' =>
            Condition\Address::class,
        self::PREFIX . 'Customer\\Address\\Attributes' =>
            Condition\AddressAttribute::class,
        self::PREFIX . 'Customer\\Address\\DefaultAddress' =>
            Condition\DefaultAddress::class,
        self::PREFIX . 'Customer\\Address\\Region' =>
            Condition\HasRegion::class,
        self::PREFIX . 'Shoppingcart\\Amount' =>
            Condition\CartAmount::class,
        self::PREFIX . 'Shoppingcart\\Itemsquantity' =>
            Condition\CartLines::class,
        self::PREFIX . 'Shoppingcart\\Productsquantity' =>
            Condition\CartQuantity::class,
        self::PREFIX . 'Product\\Combine\\ListCombine' =>
            Condition\ProductList::class,
        self::PREFIX . 'Product\\Combine\\History' =>
            Condition\ProductHistory::class,
        self::PREFIX . 'Product\\Attributes' =>
            Condition\ProductAttribute::class,
        self::PREFIX . 'Order\\Address' =>
            Condition\OrderAddress::class,
        self::PREFIX . 'Order\\Address\\Type' =>
            Condition\OrderAddressType::class,
        self::PREFIX . 'Order\\Address\\Attributes' =>
            Condition\OrderAddressAttribute::class,
        self::PREFIX . 'Order\\Status' =>
            Condition\OrderStatus::class,
        self::PREFIX . 'Uptodate' =>
            Condition\Uptodate::class,
        self::PREFIX . 'Daterange' =>
            Condition\Daterange::class,
        self::PREFIX . 'Sales\\Salesamount' =>
            Condition\SalesAmount::class,
        self::PREFIX . 'Sales\\Ordersnumber' =>
            Condition\OrdersNumber::class,
        self::PREFIX . 'Sales\\Purchasedquantity' =>
            Condition\PurchasedQuantity::class,
        self::PREFIX . 'Segment' =>
            Condition\SegmentCondition::class,
    ];
}
