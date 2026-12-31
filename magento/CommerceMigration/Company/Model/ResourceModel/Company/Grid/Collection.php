<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel\Company\Grid;

use Magento\Framework\View\Element\UiComponent\DataProvider\SearchResult;

/**
 * The company grid: one paged query with the administrator and sales representative joined in.
 */
class Collection extends SearchResult
{
    /**
     * Init select.
     *
     * @return $this
     */
    protected function _initSelect()
    {
        parent::_initSelect();
        $this->getSelect()->joinLeft(
            ['administrator' => $this->getTable('customer_entity')],
            'administrator.entity_id = main_table.super_user_id',
            ['administrator_email' => 'administrator.email']
        )->joinLeft(
            ['representative' => $this->getTable('admin_user')],
            'representative.user_id = main_table.sales_representative_id',
            ['representative_name' => 'representative.username']
        );
        foreach (['entity_id', 'status', 'company_name', 'telephone', 'city', 'country_id', 'customer_group_id',
            'sales_representative_id'] as $field) {
            $this->addFilterToMap($field, 'main_table.' . $field);
        }

        $this->addFilterToMap('company_email', 'main_table.company_email');
        $this->addFilterToMap('administrator_email', 'administrator.email');

        return $this;
    }
}
