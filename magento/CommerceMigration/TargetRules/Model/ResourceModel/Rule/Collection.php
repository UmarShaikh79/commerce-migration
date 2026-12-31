<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model\ResourceModel\Rule;

use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use CommerceMigration\TargetRules\Model\Rule;
use Magento\Framework\Model\ResourceModel\Db\Collection\AbstractCollection;

/**
 * A list of rules.
 */
class Collection extends AbstractCollection
{
    /**
     * Set up the model.
     *
     * @return void
     */
    protected function _construct()
    {
        $this->_init(Rule::class, RuleResource::class);
    }
}
