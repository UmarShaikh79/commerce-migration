<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\ScopeInterface;
use Psr\Log\LoggerInterface;

/**
 * Quote mails to the buyer and to the sales representative.
 */
class Mailer
{
    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var TransportBuilder */
    private TransportBuilder $transports;

    /** @var Config */
    private Config $config;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param CustomerRepositoryInterface $customers
     * @param TransportBuilder $transports
     * @param Config $config
     * @param Quotes $quotes
     * @param ScopeConfigInterface $scopeConfig
     * @param LoggerInterface $logger
     */
    public function __construct(
        CustomerRepositoryInterface $customers,
        TransportBuilder $transports,
        Config $config,
        Quotes $quotes,
        ScopeConfigInterface $scopeConfig,
        LoggerInterface $logger
    ) {
        $this->customers = $customers;
        $this->transports = $transports;
        $this->config = $config;
        $this->quotes = $quotes;
        $this->scopeConfig = $scopeConfig;
        $this->logger = $logger;
    }

    /**
     * To buyer.
     *
     * @param array<string,mixed> $quote
     * @param string $field The template setting under sales_email/quote.
     * @param string $subject
     * @return void
     */
    public function toBuyer(array $quote, string $field, string $subject): void
    {
        try {
            $customer = $this->customers->getById((int) $quote['customer_id']);
            $name = trim($customer->getFirstname() . ' ' . $customer->getLastname());
            $this->send($quote, $field, $subject, $customer->getEmail(), $name);
        } catch (\Exception $exception) {
            $this->logger->error('Quote notice not sent.', ['exception' => $exception]);
        }
    }

    /**
     * To the sales representative, or the general contact when the company has none.
     *
     * @param array<string,mixed> $quote
     * @param string $field
     * @param string $subject
     * @return void
     */
    public function toSeller(array $quote, string $field, string $subject): void
    {
        try {
            $person = $this->quotes->salesRepresentative((int) $quote['company_id']);
            $email = $person['email'] ?? (string) $this->scopeConfig->getValue(
                'trans_email/ident_general/email',
                ScopeInterface::SCOPE_STORE,
                (int) $quote['store_id']
            );
            $this->send($quote, $field, $subject, $email, $person['name'] ?? '');
        } catch (\Exception $exception) {
            $this->logger->error('Quote notice not sent.', ['exception' => $exception]);
        }
    }

    /**
     * Send the mailer.
     *
     * @param array<string,mixed> $quote
     * @param string $field
     * @param string $subject
     * @param string $email
     * @param string $name
     * @return void
     */
    private function send(array $quote, string $field, string $subject, string $email, string $name): void
    {
        $storeId = (int) $quote['store_id'];
        $template = $this->config->mailSetting($field, $storeId);
        if (!$this->config->sendsMail($storeId)) {
            return;
        }

        if ($template === '') {
            return;
        }

        if ($email === '') {
            return;
        }

        $copies = array_filter(array_map('trim', explode(',', $this->config->mailSetting('copy_to', $storeId))));
        $blind = $this->config->mailSetting('copy_method', $storeId) === 'bcc';
        foreach (array_merge([$email], $blind ? [] : $copies) as $index => $recipient) {
            $this->transports->setTemplateIdentifier($template)
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'name' => $name,
                    'reference' => (string) $quote['quote_name'],
                    'subject' => $subject,
                    'expires' => (string) $quote['expiration_period'],
                ])
                ->setFromByScope('general', $storeId)
                ->addTo($recipient);
            foreach ($blind && $index === 0 ? $copies : [] as $copy) {
                $this->transports->addBcc($copy);
            }

            $this->transports->getTransport()->sendMessage();
        }
    }
}
