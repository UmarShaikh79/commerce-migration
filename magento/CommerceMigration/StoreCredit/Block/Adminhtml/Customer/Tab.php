<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Block\Adminhtml\Customer;

use CommerceMigration\StoreCredit\Model\ResourceModel\Balance;
use CommerceMigration\StoreCredit\Observer\SaveCustomerCredit;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Ui\Component\Layout\Tabs\TabInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The store credit of one customer, per website.
 */
class Tab extends Template implements TabInterface
{
    /** @var \CommerceMigration\StoreCredit\Model\ResourceModel\Balance */
    private Balance $balances;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Balance $balances
     * @param array<string,mixed> $data
     */
    public function __construct(
        Context $context,
        Balance $balances,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->balances = $balances;
    }

    /** @var string */
    protected $_template = 'CommerceMigration_StoreCredit::customer/balance.phtml';

    /**
     * Whether this admin may change the balance of the customer on the page.
     *
     * @return bool
     */
    public function canAdjust(): bool
    {
        return (int) $this->getRequest()->getParam('id') > 0
            && $this->_authorization->isAllowed(SaveCustomerCredit::RESOURCE);
    }

    /**
     * Where the orphan balances of this customer are deleted, or an empty string when there are none.
     *
     * @return string
     */
    public function getDeleteOrphansUrl(): string
    {
        $customerId = (int) $this->getRequest()->getParam('id');
        if (!$this->canAdjust()) {
            return '';
        }

        if ($this->balances->countOrphans($customerId) === 0) {
            return '';
        }

        return $this->getUrl('storecredit/balance/deleteOrphans', ['id' => $customerId]);
    }

    /**
     * Get website names.
     *
     * @return array<int, string> Website names by id.
     */
    public function getWebsiteNames(): array
    {
        $names = [];
        foreach ($this->_storeManager->getWebsites() as $website) {
            $names[(int) $website->getId()] = (string) $website->getName();
        }

        return $names;
    }

    /**
     * Action name.
     *
     * @param int $action
     * @return string
     */
    public function actionName(int $action): string
    {
        $names = [
            BalanceService::UPDATED => __('Updated'),
            BalanceService::CREATED => __('Created'),
            BalanceService::USED => __('Used'),
            BalanceService::REFUNDED => __('Refunded'),
            BalanceService::REVERTED => __('Reverted'),
        ];

        return (string) ($names[$action] ?? '');
    }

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
                'balance' => (string) $row['amount'],
                'history' => $this->balances->history((int) $row['balance_id'], 20),
            ];
        }

        return $accounts;
    }

    /**
     * @inheritdoc
     */
    public function getTabLabel()
    {
        return __('Store Credit');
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
