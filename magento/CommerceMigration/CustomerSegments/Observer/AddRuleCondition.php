<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Observer;

use CommerceMigration\CustomerSegments\Model\Condition\SegmentCondition;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Offers the segment condition to cart price rules.
 */
class AddRuleCondition implements ObserverInterface
{
    /**
     * When the menu of rule conditions is built.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        $additional = $observer->getEvent()->getData('additional');
        $conditions = (array) $additional->getConditions();
        $conditions[] = ['label' => __('Customer Segment'), 'value' => SegmentCondition::TYPE];
        $additional->setConditions($conditions);
    }
}
