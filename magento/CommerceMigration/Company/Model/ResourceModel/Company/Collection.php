<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Model\ResourceModel\Company;

use CommerceMigration\Company\Model\Company;
use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * Companies.
 */
class Collection extends AbstractCollection
{
    /** @var string */
    protected $_idFieldName = 'entity_id';

    /**
     * Construct.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Company::class, CompanyResource::class);
    }
}
