<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\UrlInterface;
use Magento\ReCaptchaUi\Model\IsCaptchaEnabledInterface;
use Magento\ReCaptchaUi\Model\RequestHandlerInterface;

/**
 * Asks for a solved reCAPTCHA before a gift card code is tried, when the store turned it on.
 */
class CheckCaptcha implements ObserverInterface
{
    private const CAPTCHA = 'giftcard';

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
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        if (!$this->isEnabled->isCaptchaEnabledFor(self::CAPTCHA)) {
            return;
        }

        $action = $observer->getData('controller_action');
        $back = $this->url->getUrl('checkout/cart');
        $this->handler->execute(self::CAPTCHA, $action->getRequest(), $action->getResponse(), $back);
    }
}
