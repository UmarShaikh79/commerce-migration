<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Company notices. A mail that fails never stops the change.
 */
class Mailer
{
    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var \Magento\Framework\Mail\Template\TransportBuilder */
    private TransportBuilder $transports;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /** @var UrlInterface */
    private UrlInterface $urls;

    /**
     * A mail to the store itself: the chosen identity, and copies where asked for.
     *
     * @param string $template
     * @param int $storeId
     * @param array $values
     * @return bool
     */
    public function sendToStore(string $template, int $storeId, array $values): bool
    {
        try {
            $identity = $this->identity($storeId);
            $recipient = (string) $this->scopeConfig->getValue(
                'trans_email/ident_' . $identity . '/email',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
            $this->transports->setTemplateIdentifier($template)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($values)
                ->setFromByScope($identity, $storeId)
                ->addTo($recipient);
            $copies = (string) $this->scopeConfig->getValue(
                'company/email/company_registration_copy',
                ScopeInterface::SCOPE_STORE,
                $storeId
            );
            foreach (array_filter(array_map('trim', explode(',', $copies))) as $copy) {
                $this->transports->addBcc($copy);
            }

            $this->transports->getTransport()->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Notice not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }

    /**
     * Identity the mailer.
     *
     * @param int $storeId
     * @return string
     */
    private function identity(int $storeId): string
    {
        return (string) $this->scopeConfig->getValue(
            'company/email/company_registration',
            ScopeInterface::SCOPE_STORE,
            $storeId
        ) ?: 'general';
    }

    /**
     * An address of the storefront, for use in a mail.
     *
     * @param string $path
     * @param array $query
     * @return string
     */
    public function link(string $path, array $query = []): string
    {
        return $this->urls->getUrl($path, ['_query' => $query, '_nosid' => true]);
    }

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customers
     * @param TransportBuilder $transports
     * @param LoggerInterface $logger
     * @param UrlInterface $urls
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        CustomerRepositoryInterface $customers,
        TransportBuilder $transports,
        LoggerInterface $logger,
        UrlInterface $urls,
        ScopeConfigInterface $scopeConfig
    ) {
        $this->customers = $customers;
        $this->transports = $transports;
        $this->logger = $logger;
        $this->urls = $urls;
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Send the mailer.
     *
     * @param string $template
     * @param int $customerId
     * @param array<string,string> $values
     * @return bool
     */
    public function send(string $template, int $customerId, array $values): bool
    {
        try {
            $customer = $this->customers->getById($customerId);
            $storeId = (int) $customer->getStoreId();
            $values['name'] = trim($customer->getFirstname() . ' ' . $customer->getLastname());
            $this->transports->setTemplateIdentifier($template)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars($values)
                ->setFromByScope($this->identity($storeId), $storeId)
                ->addTo($customer->getEmail())
                ->getTransport()
                ->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Notice not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }
}
