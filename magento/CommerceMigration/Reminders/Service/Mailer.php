<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\Service;

use Magento\Framework\App\Area;
use Magento\Framework\DataObject;
use Magento\Framework\Mail\Template\TransportBuilder;
use Psr\Log\LoggerInterface;

/**
 * Sends one reminder. A mail that fails never stops the others.
 */
class Mailer
{
    /** @var \Magento\Framework\Mail\Template\TransportBuilder */
    private TransportBuilder $transports;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param TransportBuilder $transports
     * @param LoggerInterface $logger
     */
    public function __construct(
        TransportBuilder $transports,
        LoggerInterface $logger
    ) {
        $this->transports = $transports;
        $this->logger = $logger;
    }

    /**
     * Send the mailer.
     *
     * @param array<string,mixed> $customer
     * @param string $label
     * @param string $description
     * @return bool
     */
    public function send(array $customer, string $label, string $description, array $extra = []): bool
    {
        $storeId = (int) $customer['store_id'] ?: 1;
        try {
            $this->transports->setTemplateIdentifier(($extra['template_id'] ?? '') ?: 'commerce_reminder')
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars([
                    'name' => (string) $customer['firstname'],
                    'label' => $label,
                    'description' => $description,
                    'promotion_name' => $label,
                    'promotion_description' => $description,
                    'customer_data' => ['name' => trim($customer['firstname'] . ' ' . ($customer['lastname'] ?? ''))],
                    'coupon' => new DataObject(['code' => $extra['code'] ?? '']),
                    'coupon_code' => $extra['code'] ?? '',
                ])
                ->setFromByScope(($extra['identity'] ?? '') ?: 'general', $storeId)
                ->addTo((string) $customer['email'])
                ->getTransport()
                ->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Reminder not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }
}
