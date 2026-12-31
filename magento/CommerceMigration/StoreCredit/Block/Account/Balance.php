<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Block\Account;

use CommerceMigration\StoreCredit\Model\Config;
use CommerceMigration\StoreCredit\Model\ResourceModel\Balance as BalanceResource;
use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Customer\Model\Session;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Template\Context;

/**
 * Balance and history of the signed in customer only.
 */
class Balance extends Template
{
    /** @var \Magento\Customer\Model\Session */
    private Session $customerSession;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balanceService;

    /** @var \CommerceMigration\StoreCredit\Model\ResourceModel\Balance */
    private BalanceResource $resource;

    /** @var \CommerceMigration\StoreCredit\Model\Config */
    private Config $config;

    /** @var \Magento\Framework\Pricing\PriceCurrencyInterface */
    private PriceCurrencyInterface $priceCurrency;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param BalanceService $balanceService
     * @param BalanceResource $resource
     * @param Config $config
     * @param PriceCurrencyInterface $priceCurrency
     * @param array $data
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        BalanceService $balanceService,
        BalanceResource $resource,
        Config $config,
        PriceCurrencyInterface $priceCurrency,
        array $data = []
    ) {
        parent::__construct($context, $data);
        $this->customerSession = $customerSession;
        $this->balanceService = $balanceService;
        $this->resource = $resource;
        $this->config = $config;
        $this->priceCurrency = $priceCurrency;
    }

    /**
     * Get the balance, formatted.
     *
     * @return string
     */
    public function getAmount(): string
    {
        return $this->price($this->balance()->getAmount());
    }

    /**
     * Get the history, empty when the store hides it.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHistory(): array
    {
        $balanceId = $this->balance()->getBalanceId();
        if ($balanceId === 0) {
            return [];
        }

        if (!$this->config->showHistory()) {
            return [];
        }

        return $this->resource->history($balanceId);
    }

    /**
     * What a history entry did, in words.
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
     * Format a base amount.
     *
     * @param float $amount
     * @return string
     */
    public function price(float $amount): string
    {
        return $this->priceCurrency->convertAndFormat($amount, false);
    }

    /**
     * Balance.
     *
     * @return \CommerceMigration\StoreCredit\Data\Balance
     */
    private function balance()
    {
        $websiteId = (int) $this->_storeManager->getStore()->getWebsiteId();

        return $this->balanceService->get((int) $this->customerSession->getCustomerId(), $websiteId);
    }
}
