<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Block\Adminhtml\Customer;

use CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper;
use CommerceMigration\RewardPoints\Model\ResourceModel\Points;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Ui\Component\Layout\Tabs\TabInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The reward points of one customer, per website.
 */
class Tab extends Template implements TabInterface
{
    /** @var \CommerceMigration\RewardPoints\Model\ResourceModel\Points */
    private Points $balances;

    /** @var \CommerceMigration\RewardPoints\Mapper\HistoryMessageMapper */
    private HistoryMessageMapper $messages;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Points $balances
     * @param HistoryMessageMapper $messages
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Points $balances,
        HistoryMessageMapper $messages,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->balances = $balances;
        $this->messages = $messages;
    }

    /** @var string */
    protected $_template = 'CommerceMigration_RewardPoints::customer/balance.phtml';

    /**
     * One entry per website the customer has a balance on.
     *
     * @return array<int, array{website: string, balance: string, history: array<int, array<string, mixed>>}>
     */
    public function getAccounts(): array
    {
        $customerId = (int) $this->getRequest()->getParam('id');
        $accounts = [];
        foreach ($customerId ? $this->_storeManager->getWebsites() : [] as $website) {
            $row = $this->balances->find($customerId, (int) $website->getId());
            if ($row === []) {
                continue;
            }

            $accounts[] = [
                'website' => (string) $website->getName(),
                'balance' => (string) $row['points_balance'],
                'history' => $this->described($this->balances->history((int) $row['reward_id'], 20)),
            ];
        }

        return $accounts;
    }

    /**
     * History entries with the reason to show.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function described(array $rows): array
    {
        foreach ($rows as $key => $row) {
            $rows[$key]['message'] = $this->messages->message($row);
        }

        return $rows;
    }

    /**
     * @inheritdoc
     */
    public function getTabLabel()
    {
        return __('Reward Points');
    }

    /**
     * @inheritdoc
     */
    public function getTabTitle()
    {
        return $this->getTabLabel();
    }

    /**
     * @inheritdoc
     */
    public function getTabClass()
    {
        return '';
    }

    /**
     * @inheritdoc
     */
    public function getTabUrl()
    {
        return '';
    }

    /**
     * @inheritdoc
     */
    public function isAjaxLoaded()
    {
        return false;
    }

    /**
     * A customer being created has no balance yet.
     *
     * @return bool
     */
    public function canShowTab()
    {
        return (int) $this->getRequest()->getParam('id') > 0;
    }

    /**
     * @inheritdoc
     */
    public function isHidden()
    {
        return false;
    }
}
