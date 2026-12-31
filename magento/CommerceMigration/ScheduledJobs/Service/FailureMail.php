<?php
/**
 * @package CommerceMigration_ScheduledJobs
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledJobs\Service;

use Magento\Framework\App\Area;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Mail\Template\TransportBuilder;
use Magento\Store\Model\Store;
use Psr\Log\LoggerInterface;

/**
 * Tells the job's receiver that it failed, as Commerce does.
 */
class FailureMail
{
    private TransportBuilder $transports;

    private ScopeConfigInterface $config;

    private LoggerInterface $logger;

    public function __construct(TransportBuilder $transports, ScopeConfigInterface $config, LoggerInterface $logger)
    {
        $this->transports = $transports;
        $this->config = $config;
        $this->logger = $logger;
    }

    /**
     * @param array $job The stored job.
     * @param string $reason
     * @return void
     */
    public function send(array $job, string $reason): void
    {
        $receiver = (string) ($job['email_receiver'] ?? '');
        $email = $receiver === '' ? '' : (string) $this->config->getValue('trans_email/ident_' . $receiver . '/email');
        if ($email === '') {
            return;
        }

        $template = (string) ($job['email_template'] ?? '');
        $copies = array_filter(array_map('trim', explode(',', (string) ($job['email_copy'] ?? ''))));
        try {
            $this->transports->setTemplateIdentifier(ctype_digit($template) ? $template : 'commerce_job_failed')
                ->setTemplateOptions(['area' => Area::AREA_ADMINHTML, 'store' => Store::DEFAULT_STORE_ID])
                ->setTemplateVars([
                    'operationName' => $job['name'],
                    'entity' => $job['entity_type'],
                    'dateAndTime' => gmdate('Y-m-d H:i:s') . ' UTC',
                    'trace' => $reason,
                ])
                ->setFromByScope((string) ($job['email_sender'] ?? '') ?: 'general')
                ->addTo($email);
            foreach ($copies as $copy) {
                $this->transports->addBcc($copy);
            }

            $this->transports->getTransport()->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Scheduled job email not sent.', ['exception' => $exception]);
        }
    }
}
