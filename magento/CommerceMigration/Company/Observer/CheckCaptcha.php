<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\RequestHandlerInterface;

/**
 * The registration form can be protected with reCAPTCHA like the store's other forms.
 */
class CheckCaptcha implements ObserverInterface
{
    private const FORM = 'company_create';

    /** @var IsCaptchaEnabledInterface */
    private IsCaptchaEnabledInterface $isEnabled;

    /** @var RequestHandlerInterface */
    private RequestHandlerInterface $handler;

    /** @var UrlInterface */
    private UrlInterface $url;

    /**
     * Constructor.
     *
     * @param IsCaptchaEnabledInterface $isEnabled
     * @param RequestHandlerInterface $handler
     * @param UrlInterface $url
     */
    public function __construct(
        IsCaptchaEnabledInterface $isEnabled,
        RequestHandlerInterface $handler,
        UrlInterface $url
    ) {
        $this->isEnabled = $isEnabled;
        $this->handler = $handler;
        $this->url = $url;
    }

    /**
     * React to the event.
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer): void
    {
        if (!$this->isEnabled->isCaptchaEnabledFor(self::FORM)) {
            return;
        }

        $controller = $observer->getEvent()->getData('controller_action');
        $this->handler->execute(
            self::FORM,
            $observer->getEvent()->getData('request'),
            $controller->getResponse(),
            $this->url->getUrl('company/account/create')
        );
    }
}
