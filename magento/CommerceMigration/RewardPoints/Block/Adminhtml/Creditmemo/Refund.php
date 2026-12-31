<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Adminhtml\Creditmemo;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;

/**
 * The choice to return spent points on the credit memo screen.
 */
class Refund extends Template
{
    /** @var Registry */
    private Registry $registry;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param array $data
     */
    public function __construct(Context $context, Registry $registry, array $data = [])
    {
        parent::__construct($context, $data);
        $this->registry = $registry;
    }

    /**
     * Get points.
     *
     * @return int Points spent on what is being refunded.
     */
    public function getPoints(): int
    {
        return (int) $this->registry->registry('current_creditmemo')->getData('reward_points_balance');
    }
}
