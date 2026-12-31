<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Observer;

use CommerceMigration\AdminLog\Service\Recorder;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Records a refused login.
 */
class LoginFailed implements ObserverInterface
{
    /** @var \CommerceMigration\AdminLog\Service\Recorder */
    private Recorder $recorder;

    /**
     * Constructor.
     *
     * @param Recorder $recorder
     */
    public function __construct(
        Recorder $recorder
    ) {
        $this->recorder = $recorder;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        $this->recorder->record(
            'admin_login',
            'login',
            'adminhtml_auth_login',
            false,
            (string) $observer->getEvent()->getUserName(),
            null
        );
    }
}
