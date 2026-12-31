<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Block\Adminhtml;

use CommerceMigration\GiftCard\Model\ResourceModel\History as HistoryResource;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * The changes of the card on the form.
 */
class History extends Template
{
    /** @var string */
    protected $_template = 'CommerceMigration_GiftCard::history.phtml';

    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\History */
    private HistoryResource $history;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param HistoryResource $history
     * @param array $data
     */
    public function __construct(Context $context, HistoryResource $history, array $data = [])
    {
        parent::__construct($context, $data);
        $this->history = $history;
    }

    /**
     * Get rows.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRows(): array
    {
        $accountId = (int) $this->getRequest()->getParam('id');

        return $accountId > 0 ? $this->history->listFor($accountId) : [];
    }

    /**
     * Get action label.
     *
     * @param int $action
     * @return string
     */
    public function getActionLabel(int $action): string
    {
        $labels = [
            0 => __('Created'),
            1 => __('Used'),
            2 => __('Sent'),
            3 => __('Redeemed'),
            4 => __('Expired'),
            5 => __('Updated'),
        ];

        return (string) ($labels[$action] ?? $action);
    }
}
