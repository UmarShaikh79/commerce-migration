<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Service;

use CommerceMigration\StoreCredit\Service\BalanceService;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Tells a customer their store credit changed.
 */
class BalanceMailer
{
    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var \CommerceMigration\StoreCredit\Service\BalanceService */
    private BalanceService $balances;

    /** @var \Magento\Framework\Mail\Template\TransportBuilder */
    private TransportBuilder $transports;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customers
     * @param StoreManagerInterface $storeManager
     * @param BalanceService $balances
     * @param TransportBuilder $transports
     * @param LoggerInterface $logger
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        CustomerRepositoryInterface $customers,
        StoreManagerInterface $storeManager,
        BalanceService $balances,
        TransportBuilder $transports,
        LoggerInterface $logger,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->customers = $customers;
        $this->storeManager = $storeManager;
        $this->balances = $balances;
        $this->transports = $transports;
        $this->logger = $logger;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * A mail that cannot be sent does not undo the change.
     *
     * @param string $email
     * @param int $websiteId
     * @return bool Whether it was sent.
     */
    public function send(string $email, int $websiteId): bool
    {
        try {
            $customer = $this->customers->get($email, $websiteId);
            $website = $this->storeManager->getWebsite($websiteId);
            $storeId = (int) $customer->getStoreId() ?: (int) $website->getDefaultStore()->getId();
            $amount = $this->balances->get((int) $customer->getId(), $websiteId)->getAmount();
            $transport = $this->transports->setTemplateIdentifier($this->setting('email_template', $storeId))
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'store' => $this->storeManager->getStore($storeId),
                    'name' => trim($customer->getFirstname() . ' ' . $customer->getLastname()),
                    'balance' => $website->getBaseCurrency()->formatTxt($amount),
                ])
                ->setFromByScope($this->setting('email_identity', $storeId), $storeId)
                ->addTo($customer->getEmail())
                ->getTransport();
            $transport->sendMessage();
            $this->balances->markNotified((int) $customer->getId(), $websiteId);
        } catch (\Exception $exception) {
            $this->logger->error('Store credit mail not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }

    /**
     * A store credit setting of a store.
     *
     * @param string $field
     * @param int $storeId
     * @return string
     */
    private function setting(string $field, int $storeId): string
    {
        return (string) $this->scopeConfig->getValue(
            'customer/magento_customerbalance/' . $field,
            ScopeInterface::SCOPE_STORE,
            $storeId
        );
    }
}
