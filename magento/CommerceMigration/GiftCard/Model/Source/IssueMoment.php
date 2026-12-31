<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model\Source;

use CommerceMigration\GiftCard\Service\CardIssueService;
use Magento\Framework\Data\OptionSourceInterface;

/**
 * When a sold gift card gets its code.
 */
class IssueMoment implements OptionSourceInterface
{
    /**
     * To option array.
     *
     * @return array<int, array<string, mixed>>
     */
    public function toOptionArray()
    {
        return [
            ['value' => CardIssueService::ON_INVOICE, 'label' => __('When invoiced')],
            ['value' => CardIssueService::ON_ORDER, 'label' => __('When ordered')],
        ];
    }
}
