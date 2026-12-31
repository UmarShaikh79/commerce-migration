<?php
/**
 * @package CommerceMigration_Invitations
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Invitations\Service;

use Magento\Framework\App\Area;
use Magento\Framework\Mail\Template\TransportBuilder;
use Psr\Log\LoggerInterface;

/**
 * Sends the invitation. A mail that fails never stops the request.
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
     * @param string $email
     * @param string $link
     * @param string $message
     * @param string $inviter
     * @param int $storeId
     * @return bool
     */
    public function send(string $email, string $link, string $message, string $inviter, int $storeId): bool
    {
        try {
            $this->transports->setTemplateIdentifier('commerce_invitation')
                ->setTemplateOptions(['area' => Area::AREA_FRONTEND, 'store' => $storeId])
                ->setTemplateVars(['link' => $link, 'message' => $message, 'inviter' => $inviter])
                ->setFromByScope('general', $storeId)
                ->addTo($email)
                ->getTransport()
                ->sendMessage();
        } catch (\Exception $exception) {
            $this->logger->error('Invitation not sent.', ['exception' => $exception]);

            return false;
        }

        return true;
    }
}
