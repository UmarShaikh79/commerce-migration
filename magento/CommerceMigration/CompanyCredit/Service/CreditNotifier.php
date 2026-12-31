<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\DataObject;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Emails the company administrator about a change of the credit, with the settings and variables Commerce uses.
 */
class CreditNotifier
{
    private const PATH = 'company/email/';

    private const ACTIVE = 1;

    private const TEMPLATES = [
        CreditService::ALLOCATE => 'credit_allocated_email_template',
        CreditService::UPDATE => 'credit_updated_email_template',
        CreditService::REIMBURSE => 'credit_reimbursed_email_template',
        CreditService::REFUND => 'credit_refunded_email_template',
        CreditService::REVERT => 'credit_reverted_email_template',
    ];

    /** @var CreditResource */
    private CreditResource $resource;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var CustomerNameGenerationInterface */
    private CustomerNameGenerationInterface $customerNames;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var TransportBuilder */
    private TransportBuilder $transports;

    /** @var PriceCurrencyInterface */
    private PriceCurrencyInterface $prices;

    /** @var Json */
    private Json $json;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param CreditResource $resource
     * @param CompanyRepositoryInterface $companies
     * @param CustomerRepositoryInterface $customers
     * @param CustomerNameGenerationInterface $customerNames
     * @param ScopeConfigInterface $scopeConfig
     * @param TransportBuilder $transports
     * @param PriceCurrencyInterface $prices
     * @param Json $json
     * @param LoggerInterface $logger
     */
    public function __construct(
        CreditResource $resource,
        CompanyRepositoryInterface $companies,
        CustomerRepositoryInterface $customers,
        CustomerNameGenerationInterface $customerNames,
        ScopeConfigInterface $scopeConfig,
        TransportBuilder $transports,
        PriceCurrencyInterface $prices,
        Json $json,
        LoggerInterface $logger
    ) {
        $this->resource = $resource;
        $this->companies = $companies;
        $this->customers = $customers;
        $this->customerNames = $customerNames;
        $this->scopeConfig = $scopeConfig;
        $this->transports = $transports;
        $this->prices = $prices;
        $this->json = $json;
        $this->logger = $logger;
    }

    /**
     * Send the email for a history entry. A failure is logged, never thrown: the change is already made.
     *
     * @param int $historyId
     * @return void
     */
    public function notify(int $historyId): void
    {
        try {
            $this->send($this->resource->entry($historyId));
        } catch (\Exception $exception) {
            $this->logger->error('Company credit mail not sent.', ['exception' => $exception]);
        }
    }

    /**
     * Build and send.
     *
     * @param array $entry
     * @return void
     */
    private function send(array $entry): void
    {
        $key = self::TEMPLATES[(int) ($entry['type'] ?? 0)] ?? '';
        if ($key === '') {
            return;
        }

        $account = $this->resource->account((int) $entry['company_credit_id']);
        $company = $this->companies->get((int) $account['company_id']);
        // Commerce writes only to an active company.
        if ((int) $company->getStatus() !== self::ACTIVE) {
            return;
        }

        $customer = $this->customers->getById((int) $company->getAdministratorId());
        $storeId = (int) $customer->getStoreId();
        $template = $this->config($key, $storeId);
        if ($template === '') {
            return;
        }

        $copies = array_filter(array_map('trim', explode(',', $this->config('company_credit_change_copy', $storeId))));
        $hidden = $this->config('company_credit_copy_method', $storeId) === 'bcc';
        $recipients = array_merge([$customer->getEmail()], $hidden ? [] : $copies);
        $data = $this->variables($entry, $account, $storeId);
        $data->setData('companyName', $company->getCompanyName());
        $data->setData('customerName', $this->customerNames->getCustomerName($customer));
        foreach ($recipients as $recipient) {
            $this->transports->setTemplateIdentifier($template)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars(['companyCredit' => $data])
                ->setFromByScope($this->config('company_credit_change', $storeId) ?: 'sales', $storeId)
                ->addTo($recipient, $data->getData('customerName'));
            if ($hidden) {
                if ($copies !== []) {
                    $this->transports->addBcc($copies);
                }
            }

            $this->transports->getTransport()->sendMessage();
        }
    }

    /**
     * The values a template can show, under the names Commerce gives them.
     *
     * @param array $entry
     * @param array $account
     * @param int $storeId
     * @return DataObject
     */
    private function variables(array $entry, array $account, int $storeId): DataObject
    {
        $currency = (string) $entry['currency_credit'];
        $money = fn ($amount): string => (string) $this->prices->format((float) $amount, false, 2, $storeId, $currency);
        $comment = $entry['comment'] ? $this->json->unserialize($entry['comment']) : [];
        $rate = (float) $entry['rate_credit'];
        if ($rate === 0.0) {
            $rate = $entry['currency_operation'] === $currency ? 1.0 : 1 / ((float) $entry['rate'] ?: 1.0);
        }

        $exceed = $comment['system']['exceed_limit']['value'] ?? $account['exceed_limit'];
        $data = new DataObject($entry);
        // Commerce puts the credit limit in the variable named availableCredit; templates made there expect it.
        $data->addData([
            'availableCredit' => $money($entry['credit_limit']),
            'outStandingBalance' => $money($entry['balance']),
            'operationAmount' => $money((float) $entry['amount'] * $rate),
            'exceedLimit' => $exceed ? 'allowed' : 'not allowed',
            'orderId' => $comment['system']['order'] ?? null,
        ]);

        return $data;
    }

    /**
     * A company email setting.
     *
     * @param string $key
     * @param int $storeId
     * @return string
     */
    private function config(string $key, int $storeId): string
    {
        return (string) $this->scopeConfig->getValue(self::PATH . $key, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
