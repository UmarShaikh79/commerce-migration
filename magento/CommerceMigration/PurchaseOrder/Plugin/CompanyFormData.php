<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Plugin;

use CommerceMigration\Company\Ui\DataProvider\CompanyFormDataProvider;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;

/**
 * Adds the purchase order switch to the company form.
 */
class CompanyFormData
{
    /** @var Orders */
    private Orders $orders;

    /**
     * Constructor.
     *
     * @param Orders $orders
     */
    public function __construct(
        Orders $orders
    ) {
        $this->orders = $orders;
    }

    /**
     * Runs after getData().
     *
     * @param CompanyFormDataProvider $subject
     * @param array<int|string,array<string,mixed>> $result
     * @return array<int|string, array<string, mixed>>
     */
    public function afterGetData(CompanyFormDataProvider $subject, $result)
    {
        foreach ($result as $companyId => &$values) {
            if (array_key_exists('is_purchase_order_enabled', $values)) {
                continue;
            }

            $values['is_purchase_order_enabled'] = (int) $this->orders->isCompanyEnabled((int) $companyId);
        }

        return $result;
    }
}
