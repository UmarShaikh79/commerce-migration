<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\ResourceModel\CompanyNames;
use Magento\Customer\Model\ResourceModel\Grid\Collection as CustomerGrid;
use Magento\Framework\Data\Collection\AbstractDb;

/**
 * The order and customer grids name the company.
 */
class AddGridCompany
{
    /** @var CompanyNames */
    private CompanyNames $names;

    /**
     * Constructor.
     *
     * @param CompanyNames $names
     */
    public function __construct(
        CompanyNames $names
    ) {
        $this->names = $names;
    }

    /**
     * Runs before load().
     *
     * @param AbstractDb $subject
     * @param bool $printQuery
     * @param bool $logQuery
     * @return null
     */
    public function beforeLoad(AbstractDb $subject, $printQuery = false, $logQuery = false)
    {
        $this->join($subject);

        return null;
    }

    /**
     * Filters are turned into SQL as they are added, so the column must be known before that.
     *
     * @param AbstractDb $subject
     * @return null
     */
    public function beforeAddFieldToFilter(AbstractDb $subject)
    {
        $this->join($subject);

        return null;
    }

    /**
     * The count query needs the join too, so that filtering on the company works.
     *
     * @param AbstractDb $subject
     * @return null
     */
    public function beforeGetSelectCountSql(AbstractDb $subject)
    {
        $this->join($subject);

        return null;
    }

    /**
     * Join the add grid company.
     *
     * @param AbstractDb $collection
     * @return void
     */
    private function join(AbstractDb $collection): void
    {
        if ($collection->getFlag('commerce_company_joined')) {
            return;
        }

        $collection->setFlag('commerce_company_joined', true);
        $isCustomers = $collection instanceof CustomerGrid;
        $alias = $isCustomers ? 'commerce_company' : 'commerce_order_company';
        $collection->addFilterToMap('company_name', $alias . '.company_name');
        // The customer grid puts "main_table." in front of a bare field before mapping it.
        $collection->addFilterToMap('main_table.company_name', $alias . '.company_name');
        foreach (['entity_id', 'created_at', 'website_id', 'group_id', 'store_id', 'status'] as $column) {
            $collection->addFilterToMap($column, 'main_table.' . $column);
        }

        $isCustomers
            ? $this->names->joinCustomers($collection->getSelect())
            : $this->names->joinOrders($collection->getSelect());
    }
}
